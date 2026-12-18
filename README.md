# LifeLine – Blood Donor Registration System

**Live website:** https://blooddonor.great-site.net  
**Source code:** https://github.com/Nzilani-web/lifeline-blood-donor

Hospitals in Kenya regularly face blood shortages, yet many willing donors are never contacted because there is no simple way to record who they are, their blood group and where they can donate. **LifeLine** lets members of the public register as voluntary blood donors. It collects personal details, health information and donation preferences, validates them in the browser and on the server, and stores them securely in a MySQL database so blood transfusion centres can contact and schedule donors.

A full description is in [`lifeline/README.doc`](lifeline/README.doc).

## Features

- **HTML form** – 13 inputs using text, email, tel, date, number, radio buttons, checkboxes, drop-down lists, textarea and range sliders.
- **CSS design** – blood-red / cream / navy theme, slanted hero banner, card layout, pill-style controls, fully responsive.
- **JavaScript validation** – every field is checked before submission with inline error messages and red/green highlighting.
- **Interactive features** – eligibility checker (age & weight sliders), live progress bar, county → donation-centre dependent drop-down, blood-group compatibility hint, next-eligible-donation-date calculator, character counter.
- **PHP + MySQL** – server-side validation, PDO connection, **prepared statements** for inserts, success page with donor ID, duplicate-email detection.

## Technologies

HTML5 · CSS3 · JavaScript (ES6) · PHP 8 · MySQL · hosted on InfinityFree

## Project structure

| File | Purpose |
|---|---|
| `lifeline/index.html` | Registration page and form |
| `lifeline/style.css` | Styling |
| `lifeline/script.js` | Client-side validation and interactive features |
| `lifeline/config.php` | Database connection (loads private `config.local.php`) |
| `lifeline/config.local.example.php` | Template for database credentials |
| `lifeline/submit.php` | Server-side validation, database insert, result page |
| `lifeline/setup.php` | One-time page that creates the `donors` table |
| `lifeline/database.sql` | SQL schema |
| `deploy.ps1` | PowerShell script that uploads the site to InfinityFree via FTP |

## Run locally (XAMPP)

1. Copy the `lifeline` folder to `C:\xampp\htdocs\`.
2. Start Apache and MySQL, open `http://localhost/phpmyadmin` and import `database.sql`.
3. Visit `http://localhost/lifeline`.

Database credentials are kept out of this repository. To use your own, copy `config.local.example.php` to `config.local.php` and fill it in.
