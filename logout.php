<?php
// logout.php - File khusus untuk logout
session_start();

// Hapus semua session variables
$_SESSION = array();

// Hapus cookie session jika ada
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destroy session
session_destroy();

// Start session baru untuk message
session_start();
$_SESSION['logout_message'] = 'Anda telah berhasil logout!';

// Redirect ke login
header("Location: login.php");
exit;
?>
