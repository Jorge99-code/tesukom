<?php
session_start();

// Destroy semua session
session_unset();
session_destroy();

// Redirect ke login
header("Location: login.php");
exit();
?>
