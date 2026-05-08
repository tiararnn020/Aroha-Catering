<?php
// config.php - Konfigurasi Database
$host = "localhost";
$username = "root";
$password = "";
$database = "aroha_catering";

// Koneksi database
$conn = new mysqli($host, $username, $password, $database);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

// Set charset
$conn->set_charset("utf8mb4");

// Start session jika belum
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ====================================
// HELPER FUNCTIONS
// ====================================

// Fungsi helper untuk format rupiah
function rupiah($angka) {
    return "Rp" . number_format($angka, 0, ',', '.');
}

// Fungsi helper untuk format tanggal Indonesia
function tanggal_indo($tanggal) {
    if (!$tanggal || $tanggal === '0000-00-00 00:00:00') return '-';
    $bulan = array(
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    );
    $timestamp = strtotime($tanggal);
    $hari = date('d', $timestamp);
    $bulan_idx = date('n', $timestamp);
    $tahun = date('Y', $timestamp);
    $jam = date('H:i', $timestamp);
    return $hari . ' ' . $bulan[$bulan_idx] . ' ' . $tahun . ' ' . $jam;
}

// ====================================
// AUTHENTICATION FUNCTIONS
// ====================================

// Fungsi cek login admin
function isAdmin() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

// Fungsi cek login user
function isUserLoggedIn() {
    return isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true;
}

// Fungsi redirect jika bukan admin
function requireAdmin() {
    if (!isAdmin()) {
        header("Location: login.php?msg=require_admin");
        exit;
    }
}

// Fungsi redirect jika user belum login
function requireUserLogin() {
    if (!isUserLoggedIn()) {
        // Simpan URL yang ingin diakses
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header("Location: login.php?msg=require_login");
        exit;
    }
}

// ====================================
// USER DATA FUNCTIONS
// ====================================

// Fungsi get user ID
function getUserId() {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

// Fungsi get user email (untuk filter pesanan)
function getUserEmail() {
    return $_SESSION['user_email'] ?? null;
}

// Fungsi get user name
function getUserName() {
    return $_SESSION['user_name'] ?? 'User';
}

// Fungsi get user telepon
function getUserTelepon() {
    return $_SESSION['user_telepon'] ?? null;
}

// Fungsi get user type (admin/customer)
function getUserType() {
    return $_SESSION['user_type'] ?? 'guest';
}

// Fungsi get admin email
function getAdminEmail() {
    return $_SESSION['admin_email'] ?? null;
}

// Fungsi get admin name
function getAdminName() {
    return $_SESSION['admin_name'] ?? 'Admin';
}

// ====================================
// LOGOUT FUNCTIONS
// ====================================

// Fungsi logout user
function logoutUser() {
    // Hapus semua session variables
    $_SESSION = array();
    
    // Hapus cookie session jika ada
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destroy session
    session_destroy();
    
    // Redirect ke login
    header("Location: login.php");
    exit;
}

// Fungsi logout admin
function logoutAdmin() {
    // Hapus semua session variables
    $_SESSION = array();
    
    // Hapus cookie session jika ada
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destroy session
    session_destroy();
    
    // Redirect ke login
    header("Location: login.php");
    exit;
}

// ====================================
// DATABASE HELPER FUNCTIONS
// ====================================

// Fungsi get user data by ID
function getUserData($conn, $user_id) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $data = $result->fetch_assoc();
        $stmt->close();
        return $data;
    }
    
    $stmt->close();
    return null;
}

// Fungsi get user data by email
function getUserDataByEmail($conn, $email) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $data = $result->fetch_assoc();
        $stmt->close();
        return $data;
    }
    
    $stmt->close();
    return null;
}

// Fungsi count pesanan user
function countUserOrders($conn, $email) {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM pemesanan_user WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    return (int)$row['total'];
}

// Fungsi get total belanja user
function getTotalBelanja($conn, $email) {
    $stmt = $conn->prepare("SELECT SUM(harga * jumlah) as total FROM pemesanan_user WHERE email = ? AND status = 'selesai'");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    return (float)($row['total'] ?? 0);
}

// ====================================
// NOTIFICATION FUNCTIONS
// ====================================

// Fungsi create notification
function createNotification($conn, $user_id, $order_id, $title, $message, $type = 'info') {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, order_id, title, message, type, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param("iisss", $user_id, $order_id, $title, $message, $type);
    $result = $stmt->execute();
    $stmt->close();
    return $result;
}

// Fungsi count unread notifications
function countUnreadNotifications($conn, $user_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    return (int)$row['total'];
}

// ====================================
// VALIDATION FUNCTIONS
// ====================================

// Fungsi validasi email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Fungsi validasi telepon
function isValidPhone($phone) {
    // Remove spaces and dashes
    $phone = preg_replace('/[\s\-]/', '', $phone);
    // Check if only numbers and length between 10-15
    return preg_match('/^[0-9]{10,15}$/', $phone);
}

// Fungsi sanitize string
function sanitizeString($str) {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

// ====================================
// FILE UPLOAD FUNCTIONS
// ====================================

// Fungsi upload image
function uploadImage($file, $target_dir = "uploads/", $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp']) {
    // Cek apakah ada file yang diupload
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Tidak ada file yang diupload atau terjadi error'];
    }
    
    // Buat folder jika belum ada
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    // Get file extension
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    // Validasi extension
    if (!in_array($file_ext, $allowed_ext)) {
        return ['success' => false, 'message' => 'Format file tidak valid'];
    }
    
    // Validasi file size (max 5MB)
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['success' => false, 'message' => 'Ukuran file terlalu besar (max 5MB)'];
    }
    
    // Generate unique filename
    $filename = time() . "_" . uniqid() . "." . $file_ext;
    $target_file = $target_dir . $filename;
    
    // Upload file
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        return ['success' => true, 'filename' => $filename, 'path' => $target_file];
    } else {
        return ['success' => false, 'message' => 'Gagal upload file'];
    }
}

// Fungsi delete file
function deleteFile($filepath) {
    if (file_exists($filepath)) {
        return unlink($filepath);
    }
    return false;
}

// ====================================
// SETTINGS FUNCTIONS
// ====================================

// Fungsi get setting by key
function getSetting($conn, $key, $default = null) {
    $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $stmt->close();
        return $row['setting_value'];
    }
    
    $stmt->close();
    return $default;
}

// Fungsi update setting
function updateSetting($conn, $key, $value) {
    $stmt = $conn->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
    $stmt->bind_param("ss", $value, $key);
    $result = $stmt->execute();
    $stmt->close();
    return $result;
}

// ====================================
// ADMIN LOG FUNCTIONS
// ====================================

// Fungsi create admin log
function createAdminLog($conn, $admin_email, $action, $description = null) {
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
    
    $stmt = $conn->prepare("INSERT INTO admin_logs (admin_email, action, description, ip_address, user_agent, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param("sssss", $admin_email, $action, $description, $ip_address, $user_agent);
    $result = $stmt->execute();
    $stmt->close();
    return $result;
}

// ====================================
// SECURITY FUNCTIONS
// ====================================

// Fungsi prevent SQL injection
function escapeString($conn, $str) {
    return $conn->real_escape_string($str);
}

// Fungsi generate random token
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

// Fungsi hash password
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Fungsi verify password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// ====================================
// DEBUG FUNCTIONS (ONLY FOR DEVELOPMENT)
// ====================================

// Fungsi debug print (hanya untuk development)
function debug($data, $die = false) {
    echo '<pre>';
    print_r($data);
    echo '</pre>';
    if ($die) die();
}

// Fungsi check if development mode
function isDevelopment() {
    return $_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_NAME'] === '127.0.0.1';
}
?>
