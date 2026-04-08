# National Passport Application Tracking System (NPATS)

NPATS is a PHP/MySQL web system for digitizing and tracking passport applications in a local XAMPP environment.

## Requirements
- XAMPP (Apache + MySQL)
- PHP 8.x (via XAMPP)

## Setup (XAMPP)
1. Start **Apache** and **MySQL** in XAMPP Control Panel.
2. Create a database named `EndAssessment2437605`.
3. Import the SQL file: `database/npats.sql` (phpMyAdmin → Import).
4. (Optional) Configure SMTP in `includes/config.php` (so email notifications actually send from localhost).
5. Ensure the project is placed at `C:\xampp\htdocs\EndAssessment` (or update `APP_BASE` in `includes/config.php` if you use a different folder name).
6. Open in browser:
   - `http://localhost/EndAssessment/` — guests are sent to the public `index.html` experience; signed-in users are routed to the correct PHP dashboard.
   - Direct sign-in: `http://localhost/EndAssessment/login.php`
7. **Static HTML** (`*.html`) is an interactive **UI demo** (localStorage / sample data). **PHP pages** (`login.php`, `admin/`, `officer/`, `applicant/`) are the **live MySQL-backed** application.

## Demo accounts
- **Admin**
  - Username: `admin`
  - Password: `Admin@12345`
- **Passport Officer**
  - Username: `officer`
  - Password: `Officer@12345`
- **Applicant**
  - Username: `applicant`
  - Password: `Applicant@12345`

> Change these after first login (or update via DB) for real deployments.

## Project structure
- `css/` styles
- `js/` client scripts
- `includes/` shared PHP includes (db, auth guards, layout)
- `admin/` admin-only pages
- `officer/` officer-only pages
- `applicant/` applicant-only pages
- `uploads/` applicant photos (restricted via `.htaccess`)
- `database/` SQL export

