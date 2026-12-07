# Online Bus & Train Ticket Booking and Reservation System

A beginner-friendly, database-driven web application built with **Core PHP (PDO)**, **MySQL**, **HTML5**, **CSS3**, **JavaScript (Fetch JSON API)**, and **Bootstrap 5**.

## Technologies & Concepts Used
- **Frontend Framework:** Bootstrap 5.3 + Bootstrap Icons (responsive UI) + custom CSS & Vanilla JS
- **Backend:** PHP 8+ with PDO prepared statements (SQL injection protection)
- **Database:** Relational MySQL/MariaDB schema (`database/schema.sql`) with foreign keys & unique seat constraints (`booked_seats`)
- **Security:** `password_hash()` / `password_verify()` (bcrypt), PHP Sessions (`session_regenerate_id`), CSRF tokens, HTML escaping (`htmlspecialchars`), Regex validation (`preg_match`)
- **JSON API:** `booking/seats-api.php` returns booked seats as JSON for live seat map updates

## Setup Instructions (XAMPP)
1. Copy or move the `online-ticket-booking` folder into XAMPP's `htdocs` directory (`/Applications/XAMPP/xamppfiles/htdocs/` on macOS or `C:\xampp\htdocs\` on Windows).
2. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
3. Open `http://localhost/phpmyadmin` in your browser.
4. Click **Import**, choose `database/schema.sql`, and click **Go** to create the `ticket_booking` database and sample data.
5. Visit `http://localhost/online-ticket-booking/` in your browser.

*(Optional: If your MySQL user/password differs from XAMPP's default `root` / empty password, update `config/db.php`.)*

## Demo Login Accounts
- **Customer:** `user@ticket.com` / `user123`
- **Admin:** `admin@ticket.com` / `admin123`

## Folder Structure
- `config/` — Database connection (`db.php`) and helper/security functions (`helpers.php`)
- `database/` — SQL schema and sample seed data (`schema.sql`)
- `includes/` — Shared Bootstrap header, footer, admin navbar, and search view
- `auth/` — Registration, login, and logout
- `bus/` & `train/` — Bus and train schedule search pages
- `booking/` — Interactive seat selection, JSON seats API, booking history, and printable e-ticket
- `payment/` — Simulated checkout with regex validation
- `user/` — Customer profile and password update
- `admin/` — Dashboard, CRUD for routes/buses/trains/schedules, booking/payment/user management, and reports
- `assets/` — Custom CSS and JavaScript
