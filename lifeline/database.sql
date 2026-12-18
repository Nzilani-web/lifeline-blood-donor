-- LifeLine Blood Donor Registry - database schema
-- Import this file in phpMyAdmin (or run it in the MySQL console).
-- On free hosts (e.g. InfinityFree) the database is created for you in the
-- control panel, so skip the CREATE DATABASE / USE lines and just run the CREATE TABLE.

CREATE DATABASE IF NOT EXISTS lifeline_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lifeline_db;

CREATE TABLE IF NOT EXISTS donors (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name        VARCHAR(100)  NOT NULL,
    email            VARCHAR(150)  NOT NULL,
    phone            VARCHAR(20)   NOT NULL,
    date_of_birth    DATE          NOT NULL,
    gender           ENUM('Male','Female','Other') NOT NULL,
    blood_group      ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-','Unknown') NOT NULL,
    weight_kg        DECIMAL(5,1)  NOT NULL,
    county           VARCHAR(50)   NOT NULL,
    donation_centre  VARCHAR(100)  NOT NULL,
    preferred_date   DATE          NOT NULL,
    last_donation    DATE          NULL,
    contact_methods  VARCHAR(100)  NOT NULL,
    notes            TEXT          NULL,
    registered_at    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
