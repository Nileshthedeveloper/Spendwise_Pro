-- ============================================================
-- SpendWise Pro (Simple) - Database Setup
-- ============================================================
-- HOW TO RUN:
--   1. Open phpMyAdmin (http://localhost/phpmyadmin)
--   2. Click "SQL" tab at the top
--   3. Paste this entire file and click "Go"
-- ============================================================

-- Step 1: Create the database
CREATE DATABASE IF NOT EXISTS spendwise_simple;
USE spendwise_simple;

-- ============================================================
-- TABLE 1: users
-- PURPOSE: Stores registered user accounts
-- COLUMNS:
--   id         -> Auto-incrementing unique ID for each user
--   full_name  -> The user's display name
--   email      -> Unique email used for login
--   password   -> Hashed password (never stored in plain text)
--   created_at -> Timestamp when the account was created
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    reset_token VARCHAR(255) DEFAULT NULL,
    reset_token_expiry DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE 2: expenses
-- PURPOSE: Stores all expense/transaction records for each user
-- COLUMNS:
--   id           -> Auto-incrementing unique ID for each expense
--   user_id      -> Links this expense to a specific user (Foreign Key)
--   description  -> What the money was spent on
--   amount       -> How much was spent (in Rupees)
--   category     -> Expense category (Food, Travel, Bills, etc.)
--   expense_date -> The date of the expense
--   created_at   -> Timestamp when the record was created
-- FOREIGN KEY:
--   user_id references users(id) with ON DELETE CASCADE
--   This means: if a user is deleted, all their expenses are also deleted
-- ============================================================
CREATE TABLE IF NOT EXISTS expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    description VARCHAR(255) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    category VARCHAR(50) DEFAULT 'Other',
    expense_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE 3: reminders
-- PURPOSE: Track bill due dates and payment status
-- ============================================================
CREATE TABLE IF NOT EXISTS reminders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    due_date DATE NOT NULL,
    amount DECIMAL(12,2) DEFAULT 0.00,
    status ENUM('pending','paid','overdue') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- SAMPLE DATA: A test user for quick testing
-- Email: test@email.com | Password: test123
-- ============================================================
INSERT INTO users (full_name, email, password) VALUES
('Test User', 'test@email.com', '$2y$10$WbNorh63.l0E52cT7vn8fe7/EVSchL/QOV8EoHEi7Xjg3f/V6U5Hi')
ON DUPLICATE KEY UPDATE email=email;

-- Insert sample expenses for the test user
SET @uid = (SELECT id FROM users WHERE email='test@email.com' LIMIT 1);

INSERT INTO expenses (user_id, description, amount, category, expense_date) VALUES
(@uid, 'Grocery Shopping at DMart',     2345.00, 'Groceries',     CURDATE()),
(@uid, 'Monthly Electricity Bill',      1800.00, 'Bills',         CURDATE()),
(@uid, 'Lunch at Cafe Coffee Day',       450.00, 'Food',          DATE_SUB(CURDATE(), INTERVAL 1 DAY)),
(@uid, 'Uber Ride to College',           280.00, 'Travel',        DATE_SUB(CURDATE(), INTERVAL 2 DAY)),
(@uid, 'Netflix Subscription',           649.00, 'Entertainment', DATE_SUB(CURDATE(), INTERVAL 3 DAY)),
(@uid, 'Mobile Recharge',                599.00, 'Bills',         DATE_SUB(CURDATE(), INTERVAL 5 DAY)),
(@uid, 'T-Shirt from Myntra',            999.00, 'Shopping',      DATE_SUB(CURDATE(), INTERVAL 7 DAY)),
(@uid, 'Petrol Fill',                    1500.00, 'Travel',        DATE_SUB(CURDATE(), INTERVAL 10 DAY)),
(@uid, 'Books from Amazon',              750.00, 'Education',     DATE_SUB(CURDATE(), INTERVAL 15 DAY)),
(@uid, 'Medicine from Apollo',           320.00, 'Health',        DATE_SUB(CURDATE(), INTERVAL 20 DAY));
