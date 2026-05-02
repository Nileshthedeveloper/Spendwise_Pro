<?php
// ============================================================
// FILE: index.php
// PURPOSE: Landing page / Entry point of the application
// DESCRIPTION: When someone opens http://localhost/spendwise_pro/
//              this file loads first. It simply redirects users
//              to the login page.
// ============================================================

// header("Location: ...") sends the browser to another page
// It's like clicking a link automatically
header("Location: login.php");

// exit stops the script from running any further code
exit;
?>

