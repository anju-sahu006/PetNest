# PetNest — A Little Place for a Lot of Love

PetNest is a colorful, responsive, pastel-themed **Pet Adoption & Animal Healthcare** web application built with **PHP 8.4-compatible code, PDO, MySQL/MariaDB, HTML5, CSS3, JavaScript, jQuery, and Bootstrap 5**. It is designed specifically for **shared PHP hosting (such as InfinityFree)** with **no local server (XAMPP/WAMP/Laragon/WSL2/Docker), no Node.js, no Composer, and no SSH required**.

---

## Features

- **Public Website:** Pastel hero homepage, quick search & filters, featured pets, How Adoption Works, Why Choose PetNest, pet care guides & vaccination reference table, approved testimonials, About page, and validated Contact page.
- **Authentication & RBAC:** Registration, login, CSRF-protected POST logout, `password_hash()` / `password_verify()`, duplicate email prevention, session ID regeneration, hardened session cookie flags, and strict `user` / `admin` access control.
- **Pet Adoption System:** Filterable pet catalog (search, category, age group, gender, size, status), rich individual pet profiles with vaccination histories, adoption application form, transactional duplicate active application prevention, live status tracking, withdrawal of pending apps, and automatic pet status updates (`Available` → `Pending` → `Adopted`) upon approval.
- **Healthcare Module:** Veterinary appointment booking (date/time, service selection, vet preference, notes, cancellation), vaccination records viewer, and medical history & treatment viewer.
- **User Dashboard (`user/`):** Overview metrics, profile & password settings, adoption tracker, vet appointments, health & vaccine logs, and interactive star-rating reviews.
- **Administrator Dashboard (`admin/`):** Responsive sidebar dashboard with live statistics, full pet CRUD with secure image upload validation (extension + MIME + `getimagesize()` + 2 MB limit), adoption review queue, appointment management, user role/status management, vaccination & medical records CRUD, and review moderation.

---

## Project Structure

```text
PetNest/
├── index.php                  # Public homepage
├── adopt.php                  # Searchable & filterable pet directory
├── pet-details.php            # Pet profile + adoption application form
├── pet-care.php               # Care guides & vaccination schedule table
├── about.php                  # About PetNest & veterinary team
├── contact.php                # Contact details & validated form
├── login.php                  # Login (role-based redirect)
├── register.php               # User registration
├── logout.php                 # CSRF-protected logout handler
├── .htaccess                  # Root hosting rules & security headers
├── .gitignore                 # Protects private config files from Git
├── config/
│   ├── .htaccess              # Blocks direct web access
│   ├── config.example.php     # Credential placeholders template
│   └── db.php                 # PDO loader (checks ../petnest_config.php or config/config.php)
├── includes/
│   ├── .htaccess
│   ├── auth.php               # Session & role guards
│   ├── functions.php          # XSS escaping, CSRF, upload & helper functions
│   ├── header.php             # Shared public/user navbar & flash alerts
│   ├── footer.php             # Shared footer + jQuery/Bootstrap/JS
│   ├── user_nav.php           # User dashboard pill navigation
│   ├── admin_header.php       # Admin sidebar & topbar
│   └── admin_footer.php       # Admin footer & scripts
├── user/
│   ├── dashboard.php
│   ├── profile.php
│   ├── my-adoptions.php
│   ├── appointments.php
│   ├── healthcare.php
│   └── reviews.php
├── admin/
│   ├── dashboard.php
│   ├── manage-pets.php
│   ├── manage-adoptions.php
│   ├── manage-appointments.php
│   ├── manage-users.php
│   ├── manage-health.php
│   └── manage-reviews.php
├── css/
│   ├── style.css              # Pastel theme system & responsive styling
│   └── admin.css              # Admin sidebar layout
├── js/
│   └── script.js              # jQuery interactions, previews, validation
├── images/
│   ├── hero-pets.jpg          # Hero banner photograph
│   └── pets/                  # Pet portraits + upload directory (.htaccess protected)
│       ├── .htaccess          # Blocks script execution in uploads
│       ├── default-pet.svg    # Safe fallback image
│       └── *.jpg              # Sample pet portraits
└── database/
    ├── .htaccess
    └── petnest_db.sql         # 7 relational tables + sample demonstration data
```

---

## Database Schema (`petnest_db.sql`)

Includes **7 relational InnoDB tables** (`utf8mb4_unicode_ci`) with primary keys, foreign keys, indexes, constraints, and timestamps:

1. `users`
2. `pets`
3. `adoption_applications`
4. `appointments`
5. `vaccinations`
6. `medical_records`
7. `reviews`

---

## Step-by-Step Deployment Guide (InfinityFree)

### 1. Upload Website Files
1. Log in to your InfinityFree account and open your hosting **File Manager** (or connect via FTP using FileZilla with the FTP credentials shown in your account panel).
2. Open the **`htdocs/`** folder.
3. Upload all contents of this `PetNest/` folder directly into `htdocs/` so that `htdocs/index.php` sits at the root (or into a subfolder like `htdocs/petnest/` — relative links work in both locations).
4. Ensure `images/pets/` is writable (usually `755` on InfinityFree) so admin photo uploads work.

### 2. Create the Cloud MySQL Database
1. Open the InfinityFree **Control Panel** → **MySQL Databases**.
2. Create a new database (e.g., `petnest_db`). InfinityFree will prefix it automatically (for example: `if0_12345678_petnest_db`).
3. Carefully note all four values shown in the panel:
   - **MySQL Hostname** (e.g., `sqlXXX.infinityfree.com` — **NOT** `localhost`!)
   - **MySQL Database Name**
   - **MySQL Username**
   - **MySQL Password** (your hosting account/vPanel password)

### 3. Import `petnest_db.sql` via phpMyAdmin
1. In the InfinityFree Control Panel, click **phpMyAdmin** next to your newly created database.
2. Select your database on the left sidebar.
3. **Important:** Open `database/petnest_db.sql` in a text editor and **comment out or remove** these two lines (InfinityFree blocks `CREATE DATABASE` inside phpMyAdmin):
   ```sql
   CREATE DATABASE IF NOT EXISTS `petnest_db` ...;
   USE `petnest_db`;
   ```
4. Click the **Import** tab in phpMyAdmin, choose your edited `petnest_db.sql`, and click **Import / Go**.
5. Verify all 7 tables appear on the left side (`users`, `pets`, `adoption_applications`, `appointments`, `vaccinations`, `medical_records`, `reviews`).

### 4. Configure Database Credentials Securely
1. Copy `config/config.example.php` to **`config/config.php`**.
2. *(Recommended extra safety if your host permits writing one level above `htdocs/`)*: You can alternatively save the file as **`petnest_config.php`** directly outside `htdocs/`. `config/db.php` checks there first automatically!
3. Replace the placeholders with your actual InfinityFree MySQL details:
   ```php
   return [
       'db_host' => 'sqlXXX.infinityfree.com',
       'db_port' => '3306',
       'db_name' => 'if0_XXXXXXXX_petnest_db',
       'db_user' => 'if0_XXXXXXXX',
       'db_pass' => 'YOUR_REAL_PASSWORD',
       'db_charset' => 'utf8mb4',
       'app_name' => 'PetNest',
       'app_env' => 'production',
       'timezone' => 'Asia/Kolkata',
       'max_upload_bytes' => 2 * 1024 * 1024,
   ];
   ```
4. Save the file. **Never commit `config/config.php` or `petnest_config.php` to GitHub.** (`.gitignore` already excludes both.)

### 5. Set Up the Administrator Account Securely
No real passwords are stored anywhere in the SQL file or source code. Demo user accounts in `petnest_db.sql` use intentionally disabled placeholder hashes.

To create your secure administrator account:
1. Visit your live website and click **Join PetNest** (`register.php`).
2. Register with your real email address and a strong password (this hashes your password securely with `password_hash()`).
3. Open **phpMyAdmin**, select your database, click the **SQL** tab, and run:
   ```sql
   UPDATE users SET role = 'admin' WHERE email = 'your-real-email@example.com';
   ```
4. Log out and log back in on `login.php`. You will now be redirected automatically to the **PetNest Admin Studio** (`admin/dashboard.php`).

### 6. Test the Live Website Checklist
After deploying, verify each flow on your live InfinityFree URL:
- [ ] Homepage loads with hero photo, featured pets, testimonials, and zero PHP warnings.
- [ ] `adopt.php` search and category/age/gender/size filters return expected pets.
- [ ] Register a test user account (`register.php`) and confirm duplicate email registration is rejected.
- [ ] Log in (`login.php`), edit profile & password (`user/profile.php`), and submit a review (`user/reviews.php`).
- [ ] Submit an adoption application (`pet-details.php?id=1`), verify duplicate active application is blocked, and confirm it shows in `user/my-adoptions.php`.
- [ ] Book and cancel a veterinary appointment (`user/appointments.php`).
- [ ] Log in as Admin (`admin/dashboard.php`), add/edit a pet with a photo upload, approve an adoption application (confirming the pet switches to `Adopted`), add a vaccine/medical record, and approve a review so it appears on the homepage.
- [ ] Confirm regular users cannot access `admin/dashboard.php` (redirected to user dashboard).
- [ ] Confirm `config/config.php` and `database/petnest_db.sql` are blocked (`403 Forbidden`) when visited directly in the browser.

---

## Notes on Free Shared Hosting
- **Contact form (`contact.php`):** InfinityFree restricts PHP `mail()` on free plans. The contact form validates input and logs submissions server-side cleanly without faking email delivery. Connect an external SMTP API later if email forwarding is desired.
- **Session & CSRF protection:** All state-changing actions (login, register, logout, adoption applications, withdrawals, vet bookings, admin actions) use `POST` requests with `verify_csrf()`.
