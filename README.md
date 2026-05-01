# SpendWise Pro — Personal Expense Tracker

**Author:** Nilesh Chaudhari  
**Stack:** PHP, MySQL, HTML5, CSS3, JavaScript, Bootstrap 5, Chart.js  
**Runtime:** XAMPP (Apache + MySQL), Composer (PHPMailer)

SpendWise Pro is a web app for tracking personal expenses: register, log in, add and delete expenses, filter by category, view totals, and explore trends with Chart.js (bar + doughnut). It includes optional **email-based password reset** (PHPMailer + `.env`) and a **reminders** area for bills due dates.

---

## Features

- User registration with `password_hash()`; login with `password_verify()` and PHP sessions
- Dashboard with overview cards, category filter, add/delete expenses (AJAX / `fetch` where implemented)
- Bar chart (e.g. monthly trend) and doughnut chart (category breakdown) using Chart.js
- Responsive UI (Bootstrap + custom glassmorphism styling in `style.css`)
- Logout and session checks on protected pages
- **Forgot / reset password** flow (token fields on `users` table; email via SMTP when configured)
- **Reminders** (`reminders.php`): bills / due dates with pending / paid / overdue style workflow

---

## Requirements

- Windows (or any OS) with **XAMPP** or equivalent: **Apache**, **PHP**, **MySQL**
- **Composer** ([getcomposer.org](https://getcomposer.org/)) for dependencies
- Modern browser

---

## Quick start

1. Clone or copy the project into your web root, e.g. `C:\xampp\htdocs\spendwise_pro`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open **phpMyAdmin**: [http://localhost/phpmyadmin](http://localhost/phpmyadmin).
4. Open the **SQL** tab, paste the full contents of **`database_setup.sql`**, then click **Go**.  
   This creates the database **`spendwise_simple`**, tables **`users`**, **`expenses`**, **`reminders`**, and sample data.
5. Edit **`db.php`** if your MySQL user, password, or database name differs from the defaults (`root` / `root` / `spendwise_simple`).
6. Install PHP dependencies from the project folder:

   ```bash
   composer install
   ```

7. In the browser open: [http://localhost/spendwise_pro/](http://localhost/spendwise_pro/) (adjust the path if your folder name differs).

### Test account (from sample SQL)

| Field    | Value            |
|----------|------------------|
| Email    | `test@email.com` |
| Password | `test123`        |

---

## Configuration

### Database (`db.php`)

- Uses **MySQLi** (`new mysqli(...)`) and starts the session when needed.
- Ensure **`$dbname`** matches the database created by `database_setup.sql` (`spendwise_simple` by default).

### Email / forgot password (`.env`)

1. Copy **`.env.example`** to **`.env`** in the project root.
2. Set variables (see `.env.example`):

   - `APP_ENV` — use `production` for real SMTP; `local` can help with local testing behavior described in app code.
   - `SMTP_HOST`, `SMTP_PORT`, `SMTP_ENCRYPTION`
   - `SMTP_USERNAME`, `SMTP_PASSWORD` (for Gmail, use an [App Password](https://support.google.com/accounts/answer/185833), not your normal Gmail password)
   - `MAIL_FROM_EMAIL`, `MAIL_FROM_NAME`

3. `mail_config.php` loads these values for PHPMailer.

---

## Project structure

| Path | Role |
|------|------|
| `index.php` | Entry / routing to login |
| `db.php` | DB connection, session start, app constants |
| `register.php` | Sign up |
| `login.php` | Sign in |
| `logout.php` | End session |
| `dashboard.php` | Main expense UI, charts, AJAX add/delete |
| `reminders.php` | Bill reminders CRUD-style actions |
| `forgot_password.php` | Request / verify reset (email or local flow per env) |
| `reset_password.php` | Set new password from token |
| `mail_config.php` | SMTP settings from `.env` |
| `style.css` | Global styles |
| `database_setup.sql` | Schema + seed data |
| `composer.json` / `composer.lock` | Dependency: **phpmailer/phpmailer** |
| `vendor/` | Composer-installed libraries (run `composer install` if missing) |
| `.env.example` | Template for secrets (copy to `.env`; `.env` is not committed if ignored) |

---

## Database overview

**Database name:** `spendwise_simple` (default)

- **`users`** — `id`, `full_name`, `email`, `password` (hash), `reset_token`, `reset_token_expiry`, `created_at`
- **`expenses`** — `id`, `user_id` (FK → `users.id`, `ON DELETE CASCADE`), `description`, `amount`, `category`, `expense_date`, `created_at`
- **`reminders`** — `id`, `user_id` (FK), `title`, `due_date`, `amount`, `status` (`pending` / `paid` / `overdue`), `created_at`

Relationship: one user, many expenses and many reminders.

---

## Security notes (viva / production)

- Passwords stored as bcrypt hashes; verify with `password_verify()`.
- Output escaped with `htmlspecialchars()` where user data is shown.
- Queries use **`$conn->prepare()`** with bound parameters in several flows; some legacy paths also use **`real_escape_string()`** — prefer prepared statements for new code.
- **Do not** commit real `.env` or production DB passwords. For a **public** GitHub repo, avoid committing real credentials in `db.php`; use local-only values or environment-based config for production.

---

## GitHub

After changes:

```bash
git add .
git commit -m "Your message"
git push
```

---

## License

No license file is included by default. Add a `LICENSE` file if you want to specify terms for others using your code.
