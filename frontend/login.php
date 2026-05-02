<?php
// ============================================================
// FILE: login.php
// PURPOSE: User Login Page
// DESCRIPTION: This page authenticates users by comparing the
//              entered email/password with our database records.
//              On success, it creates a session and redirects
//              to the dashboard.
//
// KEY CONCEPTS USED:
//   1. Session Management ($_SESSION)
//   2. Password Verification (password_verify)
//   3. POST Form Handling
//   4. Redirect using header()
// ============================================================

// Include database connection (also starts session)
include __DIR__ . '/../backend/db.php';

// If user is already logged in, send them to dashboard directly
if (isset($_SESSION['user'])) {
    header("Location: dashboard.php");
    exit;
}

// Variable to hold login error message
$error = "";

// --- Handle Login Form Submission ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Step 1: Get email and password from form
    $email    = $conn->real_escape_string(trim($_POST['email']));
    $password = $_POST['password'];

    // Step 2: Find user with this email in the database
    $result = $conn->query("SELECT * FROM users WHERE email='$email'");

    if ($result->num_rows > 0) {
        // User found! Fetch their data as an associative array
        $user = $result->fetch_assoc();

        // Step 3: Verify the password
        // password_verify() compares plain text with the hashed version
        // It returns TRUE if they match, FALSE otherwise
        if (password_verify($password, $user['password'])) {

            // Step 4: Password matches! Create session variables
            // These session variables persist across pages until logout
            $_SESSION['user']      = $user['id'];        // User ID
            $_SESSION['email']     = $user['email'];     // User Email
            $_SESSION['full_name'] = $user['full_name']; // User Name

            // Step 5: Redirect to dashboard
            header("Location: dashboard.php");
            exit;

        } else {
            $error = "Incorrect password!";
        }
    } else {
        $error = "Email not found! Please register first.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | SpendWise Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">

    <!-- LOGIN CARD -->
    <div class="auth-card glass-card animate-slide-up">

        <!-- App Logo/Title -->
        <div class="text-center mb-4">
            <i class="fas fa-wallet fa-2x text-gradient-icon"></i>
            <h2 class="text-gradient mt-2 mb-1">Welcome Back</h2>
            <p class="text-muted small">Login to manage your expenses</p>
        </div>

        <!-- Error Alert -->
        <?php if ($error): ?>
            <div class="alert alert-danger p-2 text-center small"><?= $error ?></div>
        <?php endif; ?>

        <!-- LOGIN FORM -->
        <form method="POST">
            <!-- Email Field -->
            <div class="mb-3">
                <label class="form-label text-muted small">Email Address</label>
                <input type="email" name="email" class="form-control glass-input" 
                       placeholder="Enter your email" required>
            </div>

            <!-- Password Field with Toggle -->
            <div class="mb-4 position-relative">
                <label class="form-label text-muted small">Password</label>
                <input type="password" name="password" id="login-password" 
                       class="form-control glass-input" placeholder="Enter your password" required>
                <i class="fas fa-eye toggle-password" id="toggleLoginPassword"></i>
            </div>

            <!-- Login Button -->
            <button type="submit" class="btn btn-neon w-100">Login</button>
        </form>

        <!-- Registration Link -->
        <p class="text-center mt-4 mb-0">
            New here? 
            <a href="register.php" class="text-info text-decoration-none">Create an account</a>
        </p>
        <p class="text-center mt-2 mb-0">
            <a href="forgot_password.php" class="text-warning text-decoration-none">Forgot password?</a>
        </p>
    </div>

    <!-- Toggle Password Visibility Script -->
    <script>
        const toggleLoginPassword = document.querySelector('#toggleLoginPassword');
        const loginPassword = document.querySelector('#login-password');

        toggleLoginPassword.addEventListener('click', function () {
            const type = loginPassword.getAttribute('type') === 'password' ? 'text' : 'password';
            loginPassword.setAttribute('type', type);
            this.classList.toggle('fa-eye-slash');
        });
    </script>
</body>
</html>

