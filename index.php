<?php
session_start();

// Kalo udah login, redirect ke dashboard
if (isset($_SESSION['user_id'])) {
  header("Location: dashboard.php");
  exit();
}

// Kalo belum login, redirect ke login page
header("Location: login.php");
exit();
