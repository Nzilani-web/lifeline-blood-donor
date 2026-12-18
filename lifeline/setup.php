<?php
// ONE-TIME setup page: creates the donors table on the live server.
// deploy.ps1 uploads this, you open it once, then deploy.ps1 deletes it.
require_once __DIR__ . '/config.php';

$sql = "CREATE TABLE IF NOT EXISTS donors (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    date_of_birth DATE NOT NULL,
    gender ENUM('Male','Female','Other') NOT NULL,
    blood_group ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-','Unknown') NOT NULL,
    weight_kg DECIMAL(5,1) NOT NULL,
    county VARCHAR(50) NOT NULL,
    donation_centre VARCHAR(100) NOT NULL,
    preferred_date DATE NOT NULL,
    last_donation DATE NULL,
    contact_methods VARCHAR(100) NOT NULL,
    notes TEXT NULL,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

try {
    $pdo = get_db();
    $pdo->exec($sql);
    $count = $pdo->query('SELECT COUNT(*) FROM donors')->fetchColumn();
    echo "<h2 style='color:green;font-family:sans-serif'>&#10004; Database connected and 'donors' table is ready ($count rows).</h2>";
    echo "<p style='font-family:sans-serif'>Go back to PowerShell and press Enter.</p>";
} catch (PDOException $e) {
    echo "<h2 style='color:red;font-family:sans-serif'>&#10006; Database error</h2>";
    echo '<pre>' . htmlspecialchars($e->getMessage()) . '</pre>';
    echo "<p style='font-family:sans-serif'>Check DB_HOST, DB_NAME, DB_USER and DB_PASS in config.php.</p>";
}
