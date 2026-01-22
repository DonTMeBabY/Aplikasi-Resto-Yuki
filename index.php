<?php
session_start();
// Jika user sudah login 
if (isset($_SESSION['LOGGED_IN']) && $_SESSION['LOGGED_IN'] === true) {
    header('Location: dashboard.php');
    exit; 
}

// Jika user belum login
header('Location: login.php');
exit;
