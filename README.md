# 💰 SpendWise Pro - Personal Expense Tracker

**Author:** Nilesh Chaudhari  
**Technology:** PHP, MySQL, HTML5, CSS3, JavaScript, Bootstrap 5, Chart.js  
**Server:** XAMPP (Apache + MySQL)

---

## 📋 Project Overview

SpendWise Pro is a **web-based personal expense tracking application** that helps users manage their daily spending. Users can register, login, add/delete expenses, view category-wise breakdowns, and analyze spending trends through interactive charts.

---

## 🗂️ File Structure (6 files only)

| File | Purpose |
|------|---------|
| `db.php` | Database connection + session start |
| `index.php` | Entry point → redirects to login |
| `register.php` | New user registration (password hashing) |
| `login.php` | User authentication (password verify) |
| `dashboard.php` | Main page - CRUD operations + charts |
| `logout.php` | Destroy session + redirect |
| `style.css` | Complete styling (glassmorphism theme) |
| `database_setup.sql` | SQL to create database + tables |

---

## 🛠️ How to Run

1. Start **XAMPP** (Apache + MySQL)
2. Open **phpMyAdmin** → `http://localhost/phpmyadmin`
3. Click **SQL tab** → Paste contents of `database_setup.sql` → Click **Go**
4. Open browser → `http://localhost/spendwise_pro/`
5. **Test Login:** `test@email.com` / `test123`

---

## 📧 SMTP Setup (Forgot Password Emails)

1. Run `composer install` in `spendwise_pro` (PHPMailer dependency)
2. Copy `.env.example` to `.env`
3. Fill SMTP values in `.env`:
   - `SMTP_HOST`, `SMTP_PORT`, `SMTP_ENCRYPTION`
   - `SMTP_USERNAME`, `SMTP_PASSWORD`
   - `MAIL_FROM_EMAIL`, `MAIL_FROM_NAME`
4. For Gmail, use an **App Password** (not your normal account password)
5. Keep `APP_ENV=production` for real email behavior

If `APP_ENV=local`, forgot-password can show a local test reset link when SMTP is missing.

---

## 🔑 Key Concepts to Explain in Viva

### 1. Database Connection (`db.php`)
- **MySQLi** (MySQL Improved) extension used to connect PHP with MySQL
- `new mysqli()` creates the connection
- `session_start()` initializes PHP sessions for login tracking

### 2. Password Security (`register.php` + `login.php`)
- **`password_hash()`** - converts plain text to a secure hash (one-way encryption)
- **`password_verify()`** - compares entered password with stored hash
- Passwords are NEVER stored in plain text

### 3. Session Management
- `$_SESSION` is a superglobal array that persists data across pages
- On login: `$_SESSION['user'] = $user['id']` stores the user ID
- On logout: `session_destroy()` clears all session data
- Every page checks `if(!isset($_SESSION['user']))` for authentication

### 4. CRUD Operations (`dashboard.php`)
- **Create:** INSERT query adds new expenses
- **Read:** SELECT queries fetch expenses, totals, and chart data
- **Delete:** DELETE query removes expenses
- (Update is not implemented to keep it simple)

### 5. AJAX (Fetch API)
- Expenses are added/deleted WITHOUT page reload
- JavaScript `fetch()` sends data to PHP in background
- PHP returns JSON response → JS handles success/failure

### 6. SQL Aggregate Functions
- `SUM(amount)` → calculates total expenses
- `COUNT(*)` → counts total transactions
- `GROUP BY category` → groups expenses by category for pie chart

### 7. Chart.js (Data Visualization)
- Bar Chart → Monthly spending trend (last 6 months)
- Doughnut Chart → Category-wise expense breakdown
- Data is passed from PHP to JavaScript using `json_encode()`

### 8. CSS Glassmorphism
- Semi-transparent backgrounds: `rgba(20, 30, 48, 0.6)`
- `backdrop-filter: blur(20px)` creates frosted glass effect
- CSS Variables (`:root { --accent-cyan: #00f2fe }`) for consistent theming

### 9. Responsive Design
- Bootstrap grid: `col-md-3 col-6` → 4 columns on desktop, 2 on mobile
- `@media (max-width: 768px)` → changes layout for smaller screens
- Sidebar slides in/out on mobile with CSS transform

### 10. Security
- `real_escape_string()` prevents SQL injection
- `htmlspecialchars()` prevents XSS (Cross-Site Scripting)
- Prepared statements (`$conn->prepare()`) for parameterized queries

---

## 📊 Database Schema

```
Database: spendwise_simple

┌─────────────┐         ┌─────────────────┐
│   users      │         │   expenses       │
├─────────────┤         ├─────────────────┤
│ id (PK)      │◄────────│ user_id (FK)     │
│ full_name    │         │ id (PK)          │
│ email        │         │ description      │
│ password     │         │ amount           │
│ created_at   │         │ category         │
└─────────────┘         │ expense_date     │
                         │ created_at       │
                         └─────────────────┘

Relationship: One user → Many expenses (1:N)
Foreign Key: expenses.user_id → users.id (ON DELETE CASCADE)
```

---

## 🎨 Features Summary

- ✅ User Registration with password hashing
- ✅ User Login with session-based authentication
- ✅ Add/Delete expenses (AJAX - no page reload)
- ✅ Overview cards (total, monthly, today's expenses)
- ✅ Interactive Charts (Bar + Doughnut)
- ✅ Category-wise filtering
- ✅ Responsive design (works on mobile)
- ✅ Modern glassmorphism UI theme
- ✅ Logout functionality
