# SpendWise Pro — Personal Expense Tracker

> A full-stack PHP web application for managing personal finances with secure authentication, interactive charts, and bill reminders.

**Author:** Nilesh Chaudhari &nbsp;|&nbsp; **Stack:** PHP · MySQL · Bootstrap 5 · Chart.js &nbsp;|&nbsp; **Runtime:** XAMPP + Composer

---

## Table of Contents

1. [Overview](#1-overview)
2. [Features](#2-features)
3. [Requirements](#3-requirements)
4. [Installation & Quick Start](#4-installation--quick-start)
5. [Configuration](#5-configuration)
6. [Project Structure](#6-project-structure)
7. [Database Schema](#7-database-schema)
8. [Security Notes](#8-security-notes)
9. [Version Control](#9-version-control)
10. [License](#10-license)

---

## 1. Overview

SpendWise Pro lets users register, log in, record and categorise expenses, visualise spending trends, and manage upcoming bill reminders — all through a responsive, glassmorphism-styled interface.

### Technology Stack

| Layer | Technology | Purpose |
|---|---|---|
| Backend | PHP (sessions, MySQLi) | Server-side logic & authentication |
| Database | MySQL via XAMPP | Persistent data storage |
| Frontend | HTML5, CSS3, JavaScript | UI structure & interactivity |
| UI Framework | Bootstrap 5 | Responsive layout |
| Charts | Chart.js | Bar & doughnut visualisations |
| Email | PHPMailer + SMTP | Password-reset flow |

---

## 2. Features

### Authentication

- Secure registration using `password_hash()` (bcrypt); verification via `password_verify()`
- PHP session management with session checks enforced on all protected routes
- Full forgot-password / reset-password flow using signed tokens and optional SMTP email delivery

### Expense Management

- Add, view, and delete expenses with description, amount, category, and date
- Category-based filtering on the dashboard
- AJAX / Fetch API calls for seamless add and delete operations without full page reload

### Data Visualisation

- **Bar chart** — monthly spending trend over time
- **Doughnut chart** — category breakdown of expenses
- Dashboard overview cards displaying key totals at a glance

### Bill Reminders

- CRUD-style reminders with title, due date, and amount
- Status workflow: `pending` → `paid` / `overdue`
- Visual indicators to highlight overdue obligations

### UI & Responsiveness

- Glassmorphism aesthetic implemented in `style.css`
- Fully responsive layout via Bootstrap 5 grid system

---

## 3. Requirements

| Requirement | Details |
|---|---|
| XAMPP (or equivalent) | Apache, PHP 7.4+, MySQL — any OS |
| Composer | Dependency manager — [getcomposer.org](https://getcomposer.org) |
| Browser | Any modern browser (Chrome, Firefox, Edge, Safari) |
| PHPMailer _(optional)_ | Installed automatically via `composer install` |

---

## 4. Installation & Quick Start

### Step 1 — Clone / Copy the Project

Copy or clone the project into your XAMPP web root:

```
C:\xampp\htdocs\spendwise_pro
```

### Step 2 — Start Apache & MySQL

Open the XAMPP Control Panel and start both the **Apache** and **MySQL** services.

### Step 3 — Import the Database

1. Open phpMyAdmin: [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
2. Go to the **SQL** tab
3. Paste the full contents of `database/database_setup.sql` and click **Go**

This creates the database `spendwise_simple` along with the `users`, `expenses`, and `reminders` tables, and inserts sample data.

### Step 4 — Configure Database Connection

If your MySQL credentials differ from the defaults, edit `backend/db.php`:

```php
$host     = 'localhost';
$username = 'root';           // your MySQL user
$password = 'root';           // your MySQL password
$dbname   = 'spendwise_simple';
```

### Step 5 — Install PHP Dependencies

From the project root, run:

```bash
composer install
```

### Step 6 — Launch the Application

```
http://localhost/spendwise_pro/frontend/
```

Adjust the path if your folder name differs.

### Test Account

| Field | Value |
|---|---|
| Email | `test@email.com` |
| Password | `test123` |

---

## 5. Configuration

### Email / Password Reset (`.env`)

To enable the email-based password reset flow:

1. Copy `.env.example` to `.env` in the project root
2. Populate the following variables:

| Variable | Description |
|---|---|
| `APP_ENV` | `production` for real SMTP; `local` for dev/test behaviour |
| `SMTP_HOST` | Your SMTP server hostname (e.g. `smtp.gmail.com`) |
| `SMTP_PORT` | SMTP port — typically `587` for TLS |
| `SMTP_ENCRYPTION` | `tls` or `ssl` |
| `SMTP_USERNAME` | Your SMTP account email address |
| `SMTP_PASSWORD` | App Password (Gmail) or SMTP account password |
| `MAIL_FROM_EMAIL` | Sender address shown in outgoing emails |
| `MAIL_FROM_NAME` | Sender display name |

> **Gmail:** Generate an App Password at [myaccount.google.com/apppasswords](https://myaccount.google.com/apppasswords). Do **not** use your standard Gmail password.

> **Security:** Never commit `.env` or any file containing real credentials to a public repository.

---

## 6. Project Structure

```
spendwise_pro/
├── frontend/
│   ├── index.php               # Entry point — routing to login
│   ├── register.php            # New user registration
│   ├── login.php               # User sign-in
│   ├── logout.php              # Session termination
│   ├── dashboard.php           # Main expense UI, charts, AJAX add/delete
│   ├── reminders.php           # Bill reminders — CRUD-style actions
│   ├── forgot_password.php     # Request / verify password reset
│   ├── reset_password.php      # Set new password from token
│   └── style.css               # Global styles (glassmorphism)
├── backend/
│   ├── db.php                  # DB connection, session start, app constants
│   └── mail_config.php         # SMTP settings loaded from .env
├── database/
│   └── database_setup.sql      # Schema + seed data
├── vendor/                     # Composer-installed libraries
├── composer.json
├── composer.lock
└── .env.example                # Template for secrets — copy to .env
```

---

## 7. Database Schema

**Database name:** `spendwise_simple`

### `users`

| Column | Description |
|---|---|
| `id` | Primary key (auto-increment) |
| `full_name` | User's display name |
| `email` | Unique login identifier |
| `password` | bcrypt hash — never stored in plaintext |
| `reset_token` | One-time token for password reset |
| `reset_token_expiry` | Expiry timestamp for reset token |
| `created_at` | Account creation timestamp |

### `expenses`

| Column | Description |
|---|---|
| `id` | Primary key |
| `user_id` | Foreign key → `users.id` (`ON DELETE CASCADE`) |
| `description` | Short expense description |
| `amount` | Expense amount (decimal) |
| `category` | Category label (e.g. Food, Transport) |
| `expense_date` | Date of the expense |
| `created_at` | Record creation timestamp |

### `reminders`

| Column | Description |
|---|---|
| `id` | Primary key |
| `user_id` | Foreign key → `users.id` |
| `title` | Bill or reminder name |
| `due_date` | Date the payment is due |
| `amount` | Amount due |
| `status` | `pending` / `paid` / `overdue` |
| `created_at` | Record creation timestamp |

**Relationships:** One user → many expenses, one user → many reminders.

---

## 8. Security Notes

| Area | Implementation |
|---|---|
| Password storage | bcrypt via `password_hash()`; verified with `password_verify()` |
| Output escaping | `htmlspecialchars()` applied to all user-supplied output |
| SQL injection | Prepared statements with bound parameters preferred; `real_escape_string()` used in legacy paths |
| Session security | Session checks on all protected pages; destroyed on logout |
| Secrets management | `.env` excluded from version control; `.env.example` committed instead |
| Token expiry | Reset tokens carry an expiry timestamp; expired tokens are rejected |

> **Recommendation:** For any new code paths, always prefer `$conn->prepare()` with bound parameters over `real_escape_string()`.

> **Production:** Serve over HTTPS and set the session cookie `secure` and `httponly` flags.

---

## 9. Version Control

After making changes, push to your remote repository:

```bash
git add .
git commit -m "Describe your changes here"
git push
```

> Ensure `.env`, `vendor/`, and any files containing real credentials are listed in `.gitignore` before pushing to a public repository.

---

## 10. License

No license file is included by default. To define terms for third-party use, add a `LICENSE` file to the project root. Common choices:

- **MIT** — permissive, minimal restrictions
- **GPL-3.0** — copyleft, derivatives must remain open source
- **Proprietary** — all rights reserved
