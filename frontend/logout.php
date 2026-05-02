<?php
// ============================================================
// FILE: logout.php
// PURPOSE: Logout the current user
// DESCRIPTION: Destroys the PHP session (removes all session data)
//              and redirects user back to the login page.
//
// KEY CONCEPT: session_destroy() removes all session variables,
//              effectively logging the user out.
// ============================================================

// Include db.php to start the session (so we can destroy it)
include __DIR__ . '/../backend/db.php';

// Destroy the session - clears $_SESSION['user'], etc.
session_destroy();

// Redirect to login page
header("Location: login.php");
exit;
?>

