# HostelHub — College Hostel & Student Services Management System

## Local Deployment (XAMPP)

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy the `HostelHub` folder into your `xampp/htdocs/` directory.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`).
4. Import `database/hostelhub.sql` (this creates `hostelhub_db`, all 8 tables, and initial room inventory).
5. Verify database credentials in `config/database.php` (defaults: host `127.0.0.1`, user `root`, password empty, database `hostelhub_db`).
6. Open `http://localhost/HostelHub/` in your browser.

## Demo Accounts

On first load, HostelHub automatically seeds demo accounts using PHP `password_hash()`:
- **Student:** `student@hostelhub.edu` / `Student@123`
- **Warden:** `warden@hostelhub.edu` / `Warden@123`
- **Administrator:** `admin@hostelhub.edu` / `Admin@123`
