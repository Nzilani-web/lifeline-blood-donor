<?php
// LifeLine - server-side processing of the donor registration form
require_once __DIR__ . '/config.php';

// Only accept POST submissions
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html');
    exit;
}

// ---------- 1. Retrieve and clean input ----------
function clean(string $key): string
{
    return trim($_POST[$key] ?? '');
}

$full_name       = preg_replace('/\s+/', ' ', clean('full_name'));
$email           = strtolower(clean('email'));
$phone           = preg_replace('/\s+/', '', clean('phone'));
$date_of_birth   = clean('date_of_birth');
$gender          = clean('gender');
$blood_group     = clean('blood_group');
$weight_kg       = clean('weight_kg');
$last_donation   = clean('last_donation');
$county          = clean('county');
$donation_centre = clean('donation_centre');
$preferred_date  = clean('preferred_date');
$notes           = clean('notes');
$consent         = clean('consent');
$contact_methods = isset($_POST['contact_methods']) && is_array($_POST['contact_methods'])
    ? $_POST['contact_methods'] : [];

// ---------- 2. Server-side validation ----------
$errors = [];
$today  = new DateTime('today');

function valid_date(string $value): ?DateTime
{
    $d = DateTime::createFromFormat('!Y-m-d', $value);
    return ($d && $d->format('Y-m-d') === $value) ? $d : null;
}

if (!preg_match("/^[A-Za-z][A-Za-z' .-]{2,99}$/", $full_name) || str_word_count($full_name) < 2) {
    $errors[] = 'Full name must contain first and last name using letters only.';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
    $errors[] = 'A valid email address is required.';
}

if (!preg_match('/^(\+254|0)[17]\d{8}$/', $phone)) {
    $errors[] = 'Phone must be a valid Kenyan number (e.g. 0712345678).';
}

$dob = valid_date($date_of_birth);
if (!$dob) {
    $errors[] = 'A valid date of birth is required.';
} else {
    $age = $dob->diff($today)->y;
    if ($dob >= $today || $age < 16 || $age > 65) {
        $errors[] = 'Donors must be between 16 and 65 years old.';
    }
}

if (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
    $errors[] = 'Please select a valid gender.';
}

$groups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'Unknown'];
if (!in_array($blood_group, $groups, true)) {
    $errors[] = 'Please select a valid blood group.';
}

if (!is_numeric($weight_kg) || $weight_kg < 50 || $weight_kg > 250) {
    $errors[] = 'Weight must be between 50 and 250 kg.';
}

$centres = [
    'Nairobi'     => ['KNBTS Headquarters - Upper Hill', 'Kenyatta National Hospital', 'Mama Lucy Kibaki Hospital'],
    'Mombasa'     => ['Coast General Hospital', 'Mombasa Regional Blood Centre'],
    'Kisumu'      => ['Jaramogi Oginga Odinga Hospital', 'Kisumu Regional Blood Centre'],
    'Nakuru'      => ['Nakuru Level 5 Hospital', 'Nakuru Regional Blood Centre'],
    'Uasin Gishu' => ['Moi Teaching & Referral Hospital', 'Eldoret Regional Blood Centre'],
    'Kisii'       => ['Kisii Teaching & Referral Hospital'],
];
if (!isset($centres[$county])) {
    $errors[] = 'Please select a valid county.';
} elseif (!in_array($donation_centre, $centres[$county], true)) {
    $errors[] = 'Please select a donation centre in your county.';
}

$last = null;
if ($last_donation !== '') {
    $last = valid_date($last_donation);
    if (!$last || $last > $today) {
        $errors[] = 'Last donation date must be a valid past date.';
        $last = null;
    }
}

$pref = valid_date($preferred_date);
if (!$pref) {
    $errors[] = 'A valid preferred donation date is required.';
} else {
    $maxDate = (clone $today)->modify('+180 days');
    if ($pref < $today || $pref > $maxDate) {
        $errors[] = 'Preferred date must be within the next 6 months.';
    } elseif ($pref->format('w') === '0') {
        $errors[] = 'Donation centres are closed on Sundays.';
    } elseif ($last && $pref < (clone $last)->modify('+56 days')) {
        $errors[] = 'You must wait 56 days after your last donation.';
    }
}

$allowedContacts = ['SMS', 'Email', 'Phone call', 'WhatsApp'];
$contact_methods = array_values(array_intersect($contact_methods, $allowedContacts));
if (count($contact_methods) === 0) {
    $errors[] = 'Select at least one contact method.';
}

if (mb_strlen($notes) > 300) {
    $errors[] = 'Notes must be 300 characters or less.';
}

if ($consent !== 'yes') {
    $errors[] = 'You must confirm the declaration.';
}

// ---------- 3 & 4. Connect to MySQL and store with a prepared statement ----------
$success = false;
$dbError = '';

if (empty($errors)) {
    try {
        $pdo = get_db();

        $sql = 'INSERT INTO donors
                (full_name, email, phone, date_of_birth, gender, blood_group, weight_kg,
                 county, donation_centre, preferred_date, last_donation, contact_methods, notes)
                VALUES
                (:full_name, :email, :phone, :dob, :gender, :blood_group, :weight,
                 :county, :centre, :preferred, :last_donation, :contacts, :notes)';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':full_name'     => $full_name,
            ':email'         => $email,
            ':phone'         => $phone,
            ':dob'           => $date_of_birth,
            ':gender'        => $gender,
            ':blood_group'   => $blood_group,
            ':weight'        => $weight_kg,
            ':county'        => $county,
            ':centre'        => $donation_centre,
            ':preferred'     => $preferred_date,
            ':last_donation' => $last ? $last_donation : null,
            ':contacts'      => implode(', ', $contact_methods),
            ':notes'         => $notes !== '' ? $notes : null,
        ]);

        $donorId = $pdo->lastInsertId();
        $success = true;
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            $dbError = 'This email address is already registered as a donor.';
        } else {
            error_log('LifeLine DB error: ' . $e->getMessage());
            $dbError = 'We could not save your registration right now. Please try again later.';
        }
    }
}

// ---------- 5. Show success or error message ----------
function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LifeLine | <?= $success ? 'Registration successful' : 'Registration failed' ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Nunito:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<main class="container">
<?php if ($success): ?>
    <section class="card result success">
        <div class="icon">&#10084;&#65039;</div>
        <h2>Thank you, <?= e(explode(' ', $full_name)[0]) ?>!</h2>
        <p>You are now registered as donor <strong>#LL-<?= str_pad((string)$donorId, 5, '0', STR_PAD_LEFT) ?></strong>.
           We will contact you via <?= e(implode(', ', $contact_methods)) ?> to confirm your appointment.</p>
        <table>
            <tr><td>Blood group</td><td><?= e($blood_group) ?></td></tr>
            <tr><td>Donation centre</td><td><?= e($donation_centre) ?>, <?= e($county) ?></td></tr>
            <tr><td>Preferred date</td><td><?= e($pref->format('l, j F Y')) ?></td></tr>
        </table>
        <a href="index.html" class="btn btn-primary">Register another donor</a>
    </section>
<?php else: ?>
    <section class="card result">
        <div class="icon">&#9888;&#65039;</div>
        <h2>Registration not completed</h2>
        <?php if ($dbError): ?>
            <p><?= e($dbError) ?></p>
        <?php else: ?>
            <p>Please fix the following and try again:</p>
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <a href="javascript:history.back()" class="btn btn-ghost">&larr; Back to form</a>
    </section>
<?php endif; ?>
</main>
</body>
</html>
