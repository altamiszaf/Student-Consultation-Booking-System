## Project Evidence
# Student Consultation Booking System (SCBS)

A PHP/MySQL web application for students to request lecturer consultation sessions and lecturers to manage availability and booking requests.

## Requirements
- XAMPP (Apache, MySQL, PHP 8+ recommended)
- Modern browser.
- phpMyAdmin

## Installation
1. Copy the `SCBS` folder into `C:\xampp\htdocs\`.
2. Start Apache and MySQL in XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin/`.
4. Import `database/scbs_db.sql`.
5. Check `config/database.php`. Default XAMPP settings are host `localhost`, user `root`, blank password, database `scbs_db`.
6. Open `http://localhost/SCBS/`.

## Create a lecturer account
Public registration creates Student accounts only. For a local classroom/demo lecturer account, register a student first or create a lecturer directly using a PHP password hash:
- Generate a hash with PHP: `echo password_hash('Lecturer123!', PASSWORD_DEFAULT);`
- Insert the lecturer in phpMyAdmin SQL (replace HASH with the generated hash):

```sql
INSERT INTO users (full_name,email,password,role,staff_id)
VALUES ('Demo Lecturer','lecturer@scbs.local','HASH','Lecturer','STF001');
```

Never use a plain-text password in the database.

## Main features
- Student registration and login
- Lecturer login (lecturer accounts provisioned by authorized project staff)
- Lecturer consultation slot management
- Student consultation booking and cancellation
- Pending, Approved, Rejected, Completed and Cancelled booking states
- Unique active booking constraint to prevent double booking
- Face-to-Face location and Online meeting URL
- In-app notifications
- Role-based page access, prepared statements, password hashing and CSRF tokens

## Important notes
- The database unique key on `bookings.active_slot_id` prevents more than one active booking for a slot. Rejected and Cancelled bookings release the slot.
- Completed bookings remain associated with their original slot as historical records.
- This is an educational project starter. Before public deployment, add HTTPS, stronger account provisioning, rate limiting, audit logging, backups, and a formal security review.
- External Bootstrap and Google Fonts CDNs require internet access. Bootstrap styling will be limited if offline unless you download and serve the assets locally.

## Suggested Git workflow
Create one repository for the group. Each member should work on a feature branch, commit meaningful changes, open pull requests, review changes, and merge after testing. Do not fabricate commits or testing evidence.
