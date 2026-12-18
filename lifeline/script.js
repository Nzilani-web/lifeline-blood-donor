// LifeLine - client-side validation and interactivity
document.addEventListener('DOMContentLoaded', () => {

    const form = document.getElementById('donorForm');
    const $ = (id) => document.getElementById(id);

    const MIN_AGE = 16, MAX_AGE = 65, MIN_WEIGHT = 50, GAP_DAYS = 56;

    // ---------- Helpers ----------
    const today = () => { const d = new Date(); d.setHours(0, 0, 0, 0); return d; };
    const parseDate = (v) => v ? new Date(v + 'T00:00:00') : null;
    const addDays = (d, n) => { const r = new Date(d); r.setDate(r.getDate() + n); return r; };
    const fmt = (d) => d.toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' });

    function ageFrom(dob) {
        const t = today();
        let age = t.getFullYear() - dob.getFullYear();
        const m = t.getMonth() - dob.getMonth();
        if (m < 0 || (m === 0 && t.getDate() < dob.getDate())) age--;
        return age;
    }

    function setError(name, message) {
        const err = $('err_' + name);
        const field = err ? err.closest('.field') : null;
        if (err) err.textContent = message;
        if (field) {
            field.classList.toggle('invalid', !!message);
            field.classList.toggle('valid', !message);
        }
        return !message;
    }

    // ---------- Validation rules (one per field) ----------
    const rules = {
        full_name() {
            const v = $('full_name').value.trim();
            if (!v) return 'Please enter your full name.';
            if (!/^[A-Za-z][A-Za-z' .-]{2,99}$/.test(v)) return 'Use letters only (at least 3 characters).';
            if (v.split(/\s+/).length < 2) return 'Please enter both first and last name.';
            return '';
        },
        email() {
            const v = $('email').value.trim();
            if (!v) return 'Email is required.';
            if (!/^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i.test(v)) return 'Enter a valid email, e.g. name@mail.com.';
            return '';
        },
        phone() {
            const v = $('phone').value.replace(/\s+/g, '');
            if (!v) return 'Phone number is required.';
            if (!/^(\+254|0)[17]\d{8}$/.test(v)) return 'Use a Kenyan number like 0712345678 or +254712345678.';
            return '';
        },
        date_of_birth() {
            const d = parseDate($('date_of_birth').value);
            if (!d) return 'Please select your date of birth.';
            if (d >= today()) return 'Date of birth must be in the past.';
            const age = ageFrom(d);
            if (age < MIN_AGE) return `Donors must be at least ${MIN_AGE} years old (you are ${age}).`;
            if (age > MAX_AGE) return `First-time donors must be ${MAX_AGE} or younger.`;
            return '';
        },
        gender() {
            return form.querySelector('input[name="gender"]:checked') ? '' : 'Please select a gender.';
        },
        blood_group() {
            return $('blood_group').value ? '' : 'Select your blood group (or "I don\'t know").';
        },
        weight_kg() {
            const v = parseFloat($('weight_kg').value);
            if (isNaN(v)) return 'Please enter your weight.';
            if (v < MIN_WEIGHT) return `Donors must weigh at least ${MIN_WEIGHT} kg.`;
            if (v > 250) return 'Please enter a realistic weight.';
            return '';
        },
        last_donation() {
            const d = parseDate($('last_donation').value);
            if (!d) return '';
            if (d > today()) return 'Last donation date cannot be in the future.';
            return '';
        },
        county() {
            return $('county').value ? '' : 'Please select your county.';
        },
        donation_centre() {
            return $('donation_centre').value ? '' : 'Please choose a donation centre.';
        },
        preferred_date() {
            const d = parseDate($('preferred_date').value);
            if (!d) return 'Choose a preferred donation date.';
            if (d < today()) return 'Preferred date cannot be in the past.';
            if (d > addDays(today(), 180)) return 'Please pick a date within the next 6 months.';
            if (d.getDay() === 0) return 'Centres are closed on Sundays - pick another day.';
            const last = parseDate($('last_donation').value);
            if (last && d < addDays(last, GAP_DAYS)) {
                return `You can only donate again from ${fmt(addDays(last, GAP_DAYS))}.`;
            }
            return '';
        },
        contact_methods() {
            return form.querySelectorAll('input[name="contact_methods[]"]:checked').length
                ? '' : 'Pick at least one way for us to contact you.';
        },
        consent() {
            return $('consent').checked ? '' : 'You must confirm before registering.';
        }
    };

    const validate = (name) => setError(name, rules[name]());

    // Validate a field when the user leaves it / changes it
    Object.keys(rules).forEach((name) => {
        const els = form.querySelectorAll(`[name="${name}"], [name="${name}[]"]`);
        els.forEach((el) => {
            el.addEventListener('blur', () => validate(name));
            el.addEventListener('change', () => validate(name));
        });
    });

    // ---------- Submit ----------
    form.addEventListener('submit', (e) => {
        let ok = true;
        Object.keys(rules).forEach((name) => { if (!validate(name)) ok = false; });
        if (!ok) {
            e.preventDefault();
            const first = form.querySelector('.field.invalid');
            if (first) first.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    form.addEventListener('reset', () => {
        setTimeout(() => {
            form.querySelectorAll('.field').forEach((f) => f.classList.remove('invalid', 'valid'));
            form.querySelectorAll('.error').forEach((e) => (e.textContent = ''));
            $('bloodInfo').textContent = '';
            $('nextEligible').textContent = '';
            loadCentres();
            updateProgress();
            $('notesCount').textContent = '0';
        });
    });

    // ---------- Feature: dependent dropdown (county -> centre) ----------
    const centres = {
        'Nairobi': ['KNBTS Headquarters - Upper Hill', 'Kenyatta National Hospital', 'Mama Lucy Kibaki Hospital'],
        'Mombasa': ['Coast General Hospital', 'Mombasa Regional Blood Centre'],
        'Kisumu': ['Jaramogi Oginga Odinga Hospital', 'Kisumu Regional Blood Centre'],
        'Nakuru': ['Nakuru Level 5 Hospital', 'Nakuru Regional Blood Centre'],
        'Uasin Gishu': ['Moi Teaching & Referral Hospital', 'Eldoret Regional Blood Centre'],
        'Kisii': ['Kisii Teaching & Referral Hospital']
    };

    function loadCentres() {
        const sel = $('donation_centre');
        const list = centres[$('county').value] || [];
        sel.innerHTML = list.length
            ? '<option value="">-- Select centre --</option>' + list.map((c) => `<option>${c}</option>`).join('')
            : '<option value="">-- Choose a county first --</option>';
        sel.disabled = !list.length;
    }
    $('county').addEventListener('change', loadCentres);

    // ---------- Feature: blood group compatibility info ----------
    const donateTo = {
        'O-': 'everyone - you are a universal donor!',
        'O+': 'O+, A+, B+ and AB+',
        'A-': 'A-, A+, AB- and AB+',
        'A+': 'A+ and AB+',
        'B-': 'B-, B+, AB- and AB+',
        'B+': 'B+ and AB+',
        'AB-': 'AB- and AB+',
        'AB+': 'AB+ only (but you can receive from everyone)'
    };
    $('blood_group').addEventListener('change', (e) => {
        const g = e.target.value;
        $('bloodInfo').textContent = donateTo[g] ? `Your blood can help patients with ${donateTo[g]}`
            : g === 'Unknown' ? 'No problem - we will test your blood group for free.' : '';
    });

    // ---------- Feature: next eligible donation date ----------
    $('last_donation').addEventListener('change', () => {
        const d = parseDate($('last_donation').value);
        if (!d || d > today()) { $('nextEligible').textContent = ''; return; }
        const next = addDays(d, GAP_DAYS);
        $('nextEligible').textContent = next <= today()
            ? 'Great - you are eligible to donate now.'
            : `You will be eligible again from ${fmt(next)}.`;
        if ($('preferred_date').value) validate('preferred_date');
    });

    // Restrict the date pickers
    const pad = (n) => String(n).padStart(2, '0');
    const iso = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    $('preferred_date').min = iso(today());
    $('preferred_date').max = iso(addDays(today(), 180));
    $('last_donation').max = iso(today());
    $('date_of_birth').max = iso(today());

    // ---------- Feature: character counter ----------
    $('notes').addEventListener('input', (e) => { $('notesCount').textContent = e.target.value.length; });

    // ---------- Feature: live progress bar ----------
    const required = Object.keys(rules).filter((n) => n !== 'last_donation');
    function updateProgress() {
        const done = required.filter((n) => rules[n]() === '').length;
        const pct = Math.round((done / required.length) * 100);
        $('progressBar').style.width = pct + '%';
        $('progressText').textContent = pct;
    }
    form.addEventListener('input', updateProgress);
    form.addEventListener('change', updateProgress);

    // ---------- Feature: quick eligibility checker ----------
    function runChecker() {
        const age = +$('chkAge').value, kg = +$('chkWeight').value;
        $('chkAgeOut').textContent = age;
        $('chkWeightOut').textContent = kg;
        const out = $('chkResult');
        let msg = '', ok = true;
        if (age < MIN_AGE) { ok = false; msg = `Almost! You need to be at least ${MIN_AGE}. Come back in ${MIN_AGE - age} year(s).`; }
        else if (age > MAX_AGE) { ok = false; msg = `Over ${MAX_AGE}? Please consult a doctor before donating.`; }
        else if (kg < MIN_WEIGHT) { ok = false; msg = `You need to weigh at least ${MIN_WEIGHT} kg to donate safely.`; }
        else msg = 'You look eligible! Fill in the form below to register.';
        out.textContent = (ok ? '✔ ' : '✖ ') + msg;
        out.className = 'chk-result ' + (ok ? 'yes' : 'no');
    }
    $('chkAge').addEventListener('input', runChecker);
    $('chkWeight').addEventListener('input', runChecker);
    runChecker();
});
