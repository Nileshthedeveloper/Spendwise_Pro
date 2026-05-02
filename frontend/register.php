<?php
// ============================================================
// FILE: register.php
// PURPOSE: User Registration Page
// DESCRIPTION: This page allows new users to create an account.
//              It collects name, email, and password, then stores
//              them in the 'users' table after hashing the password.
//
// KEY CONCEPTS USED:
//   1. Form Handling ($_POST)
//   2. Password Hashing (password_hash)
//   3. SQL Injection Prevention (real_escape_string)
//   4. Duplicate Email Check (SELECT query before INSERT)
// ============================================================

// Include database connection
include __DIR__ . '/../backend/db.php';

// Variables to hold error/success messages
$error = "";
$success = "";

// --- Handle Form Submission ---
// $_SERVER['REQUEST_METHOD'] tells us if the form was submitted via POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Step 1: Get and sanitize user input
    // real_escape_string() prevents SQL injection attacks
    // trim() removes extra spaces from the beginning and end
    $full_name = $conn->real_escape_string(trim($_POST['full_name']));
    $email     = $conn->real_escape_string(trim($_POST['email']));

    // Step 2: Hash the password for security
    // password_hash() converts "test123" into something like "$2y$10$abc..."
    // This way, even if database is hacked, passwords are safe
    $password  = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Step 3: Check if email is already registered
    // We run a SELECT query to see if this email exists
    $check = $conn->query("SELECT id FROM users WHERE email='$email'");

    if ($check->num_rows > 0) {
        // Email already exists, show error
        $error = "This email is already registered!";
    } else {
        // Step 4: Insert new user into the database
        $sql = "INSERT INTO users (full_name, email, password) 
                VALUES ('$full_name', '$email', '$password')";

        if ($conn->query($sql)) {
            // Registration successful
            $success = "Account created successfully! <a href='login.php'>Login here</a>";
        } else {
            // Database error
            $error = "Something went wrong. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | SpendWise Pro</title>

    <!-- Bootstrap 5 CSS - For responsive grid and components -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome - For icons (eye icon, user icon, etc.) -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

    <!-- Our custom stylesheet -->
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">

    <!-- 
        AUTH CARD: A centered glass-effect card for the registration form
        - 'glass-card' gives it the frosted glass effect (defined in style.css)
        - 'animate-slide-up' adds a smooth entrance animation
    -->
    <div class="auth-card glass-card animate-slide-up">

        <!-- Page Title with gradient text effect -->
        <h2 class="text-center mb-2 text-gradient">Create Account</h2>
        <p class="text-center text-muted mb-4">Join SpendWise to track your expenses</p>

        <!-- Show error message if any (red alert box) -->
        <?php if ($error): ?>
            <div class="alert alert-danger p-2 text-center small"><?= $error ?></div>
        <?php endif; ?>

        <!-- Show success message if any (green alert box) -->
        <?php if ($success): ?>
            <div class="alert alert-success p-2 text-center small"><?= $success ?></div>
        <?php endif; ?>

        <!-- 
            REGISTRATION FORM
            method="POST" means data is sent securely (not visible in URL)
            'required' attribute makes the browser validate before submitting
        -->
        <form method="POST">
            <!-- Full Name Input -->
            <div class="mb-3">
                <label class="form-label text-muted small">Full Name</label>
                <input type="text" name="full_name" class="form-control glass-input" 
                       placeholder="Enter your full name" required>
            </div>

            <!-- Email Input -->
            <div class="mb-3">
                <label class="form-label text-muted small">Email Address</label>
                <input type="email" name="email" class="form-control glass-input" 
                       placeholder="Enter your email" required>
            </div>

            <!-- Password Input with Toggle Visibility -->
            <div class="mb-4 position-relative">
                <label class="form-label text-muted small">Password</label>
                <input type="password" name="password" id="reg-password" 
                       class="form-control glass-input" placeholder="Create a strong password" required>
                <!-- Eye icon to toggle password visibility -->
                <i class="fas fa-eye toggle-password" id="togglePassword"></i>
            </div>

            <!-- Submit Button with neon gradient effect -->
            <button type="submit" class="btn btn-neon w-100">Create Account</button>
        </form>

        <!-- Link to Login page for existing users -->
        <p class="text-center mt-4 mb-0">
            Already have an account? 
            <a href="login.php" class="text-info text-decoration-none">Login here</a>
        </p>
    </div>

    <!-- 
        JAVASCRIPT: Toggle Password Visibility
        When the eye icon is clicked, it changes the input type 
        from 'password' (dots) to 'text' (visible) and vice versa
    -->
    <script>
        // Get references to the eye icon and password input
        const togglePassword = document.querySelector('#togglePassword');
        const passwordInput = document.querySelector('#reg-password');

        // Add click event listener to the eye icon
        togglePassword.addEventListener('click', function () {
            // Check current type and toggle it
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);

            // Toggle the icon between open eye and closed eye
            this.classList.toggle('fa-eye-slash');
        });
    </script>
</body>
</html>

