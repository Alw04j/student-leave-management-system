# Student Leave Management System (Complete)

Tailwind-based frontend (HTML templates) separated from PHP backend (PDO). Includes SQL schema, PHP handlers, and PHPMailer-ready helper.

## Quick setup (local)
1. Extract this zip on your PC.
2. Place the `public/` folder into your webserver document root (e.g., XAMPP `htdocs/student_leave_system/public`). Alternatively point your webroot to the `public/` folder.
3. Create a MySQL database and import `sql/schema.sql` (via phpMyAdmin or CLI).
4. Edit `config/app.php` and `config/db.php` with your DB & SMTP credentials.
5. Run `composer install` in the project root to install PHPMailer.
6. Create an admin user by generating a password hash with PHP's `password_hash()` and running an INSERT into `users`.

## Upload to Google Drive
1. Download the zip file to your PC from this chat.
2. Go to drive.google.com and sign in.
3. Click New → File upload → select this zip.
4. After upload, right-click the file → Get link → change to "Anyone with the link" → Copy link.
5. Open that link on your phone to download anywhere.
 