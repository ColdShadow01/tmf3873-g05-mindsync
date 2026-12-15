# MindSync Web Application — TMF3973 Project Prototype (Group G05)

**"Short notes. Big marks."**  
Hybrid SPM (Form 4 & 5) KSSM revision notes web application built with **PHP, MySQL, HTML5, CSS3, and Vanilla JavaScript** for TMF3973 Web Application Development (UNIMAS, Sem 1 2026/2027).

---

## 1. Local Setup (XAMPP)

1. **Clone the repository** into your XAMPP `htdocs` folder:
   ```bash
   cd C:\xampp\htdocs   # (or F:\xampp\htdocs)
   git clone [https://github.com/coldshadow01/tmf3873-g05-mindsync.git](https://github.com/coldshadow01/tmf3873-g05-mindsync.git)
   cd tmf3873-g05-mindsync
   ```

2. **Install PHPMailer** via Composer:
   ```bash
   composer install
   ```

3. **Configure local credentials:**
   * Copy `config/db.example.php` to `config/db.php` and set your local MySQL credentials (`host = localhost`, `db = mindsync_db`, `user = root`, `pass = ''`).
   * Copy `config/mail.example.php` to `config/mail.php` and fill in your SMTP / Gmail App Password credentials.

4. **Import the database:**
   * Start **Apache** and **MySQL** in XAMPP.
   * Import `database/mindsync.sql` via phpMyAdmin or XAMPP Shell:
     ```bash
     mysql -u root < database/mindsync.sql
     ```

5. **Open in browser:**
   ```text
   http://localhost/tmf3873-g05-mindsync/
   ```

---

## 2. Live Hosting Deployment

1. **Create a MySQL database** in your hosting control panel (cPanel / InfinityFree / etc.) and note down the DB Host, DB Name, DB User, and DB Password.
2. **Import the database:** Make a temporary copy of `database/mindsync.sql`, remove the `CREATE DATABASE` and `USE mindsync_db;` lines, select your live database in phpMyAdmin, and import the file.
3. **Upload project files:** Upload all project files—including your local `vendor/` folder and `.htaccess`—directly into the server's web root (`htdocs/` or `public_html/`).
4. **Update `.htaccess` on the live server** so custom error pages resolve from the root:
   ```apache
   Options -Indexes

   ErrorDocument 403 /403.php
   ErrorDocument 404 /404.php
   ```
5. **Configure live credentials:** Create `config/db.php` and `config/mail.php` on the server with your live database and SMTP credentials.