# ContentDesk — Web-Based Social Media Content Management System

Final year project system built from Chapters One to Four: **HTML, CSS, JavaScript, PHP and MySQL, run on XAMPP.**

## Setup on XAMPP (5 minutes)

1. Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.
2. Copy this whole folder (`smcms`) into `C:\xampp\htdocs\`.
3. Open **http://localhost/smcms/** in your browser. It sends you to the installer automatically.
4. On the setup page, enter your admin name, email and password, then click **Install system**.
   This creates the database `smcms_db`, the three tables and your administrator account.
5. **Delete `install.php`** from the folder, then log in.

If your MySQL has a password or a different port, edit `config.php` first.
No-MySQL demo mode: set `'driver' => 'sqlite'` in `config.php`.

## How it maps to your chapters

| Chapter requirement | Where it lives |
|---|---|
| Registration, login, logout (3.7, 4.3.1) | `register.php`, `login.php`, `logout.php` |
| Dashboard with counts from the database (4.3.2) | `dashboard.php` |
| Create / view / edit / delete content (4.3.3) | `content_form.php`, `contents.php`, `content_delete.php` |
| Status tracking: Planned, Pending, Published | `content_status.php` (change from the list or the form) |
| Content pillars (4.3.4) | `pillars.php` |
| Content calendar (4.3.5) | `calendar.php` |
| Search and filter by title, pillar, platform, date, status (4.3.6) | `contents.php` |
| Basic administration (3.7) | `admin.php` (admin role only) |
| Database: USERS, CONTENT_PILLARS, CONTENTS (3.10) | `sql/schema.mysql.sql` |
| Security (3.8, 3.14) | `includes/bootstrap.php` and every page |

Security measures: `password_hash()` / `password_verify()`; PDO prepared statements everywhere;
session check on every protected page; every query includes `user_id` so users cannot open,
edit, change or delete another user's records (the record is reported as "not found");
CSRF token on every form; output escaped against XSS; session ID regenerated at login;
redirect targets whitelisted; `.htaccess` blocks direct access to `includes/`, `sql/` and `data/`.

## Design decisions to mention in your write-up

- **Planned date is optional**, so a user can store an unscheduled idea. Unscheduled items are counted on the dashboard and calendar.
- Deleting a pillar keeps its content and leaves it unassigned.
- Admins see account details and counts only, not other users' content.
- The caption counter shows each platform's recommended length as guidance only.
- The system plans and tracks content. It does not publish to social platforms (as stated in your scope).

## Chapter 4 test record

Use this to fill your Section 4.7.2 table from **your own runs** on XAMPP. Take the Figure 4.1–4.6 screenshots yourself from the running system.

| # | Test | How to run it |
|---|---|---|
| 1 | Registration | Register with a new email |
| 2 | Duplicate email | Register the same email again |
| 3 | Valid login | Log in with the account |
| 4 | Invalid login | Log in with a wrong password |
| 5 | Add content | New content, save, check it is in All content |
| 6 | Edit content | Open an item, change the caption or date, save |
| 7 | Delete content | Delete an item and confirm the pop-up |
| 8 | Assign pillar | Create a pillar, select it on an item |
| 9 | Update status | Change status from the list drop-down |
| 10 | Search | Type part of a title in the search box |
| 11 | Filter | Filter by status, pillar, platform or dates |
| 12 | Access control | Log out, then open `contents.php` directly |
| 13 | Record ownership | Log in as user B and open `content_form.php?id=` using user A's ID |
| 14 | Logout | Log out, press Back, try to open a protected page |
