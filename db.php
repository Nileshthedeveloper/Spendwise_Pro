<?php
// ============================================================
// FILE: db.php
// PURPOSE: Database connection file
// DESCRIPTION: This file is included (using 'include') in every
//              other PHP file to establish a connection with MySQL.
//              It also starts the PHP session for login tracking.
// ============================================================

// --- Step 1: Database credentials ---
// These match the default XAMPP MySQL settings
$host   = "localhost";       // Server name (localhost for XAMPP)
$user   = "root";            // MySQL username (default: root)
$pass   = "root";            // MySQL password (set to "root" in this XAMPP setup)
$dbname = "spendwise_simple"; // Our database name

// --- Step 2: Create a connection using MySQLi ---
// MySQLi = MySQL Improved, it's a PHP extension to interact with MySQL
$conn = new mysqli($host, $user, $pass, $dbname);

// --- Step 3: Check if connection was successful ---
// If there's an error, stop everything and show a message
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// --- Step 4: Start a session ---
// Sessions are used to remember who is logged in across pages
// session_status() checks if a session is already running
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- Step 5: Define application constants ---
// These can be used anywhere in the project
define('APP_NAME', 'SpendWise Pro');
define('AUTHOR', 'Nilesh Chaudhari');
?>
