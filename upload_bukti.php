<?php
require_once 'config.php';

// Start session jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Validasi login
if (!isUserLoggedIn()) {
    header("Location: login.php");
    exit;
}

// Cek POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Method tidak valid.");
}

// 1) Ambil data form
$order_id = (int)($_POST['order_id'] ?? 0);
$jenis = trim($_POST['jenis'] ?? '');
$deskripsi = trim($_POST['deskripsi'] ?? '');

if ($order_id <= 0) {
    die("Order ID tidak valid.");
}

// Ambil data order
$stmt = $conn->prepare("SELECT * FROM pemesanan_user WHERE id=? LIMIT 1");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$res = $stmt->get_result();
$order = $res ? $res->fetch_assoc() : null;
$stmt->close();

if (!$order) {
    die("Order tidak ditemukan.");
}

// Validasi jenis
if ($jenis !== 'DP' && $jenis !== 'PELUNASAN') {
    die("Jenis pembayaran tidak valid.");
}

// 2) Validasi file
if (!isset($_FILES['bukti'])) {
    die("File bukti belum dipilih.");
}

$fileError = $_FILES['bukti']['error'];

// Cek error upload
if ($fileError !== UPLOAD_ERR_OK) {
    switch ($fileError) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            die("Ukuran file terlalu besar. Maksimal 5MB.");
        case UPLOAD_ERR_PARTIAL:
            die("File hanya terupload sebagian. Silakan coba lagi.");
        case UPLOAD_ERR_NO_FILE:
            die("Tidak ada file yang diupload.");
        default:
            die("Gagal upload file. Error code: " . $fileError);
    }
}

$fileTmp = $_FILES['bukti']['tmp_name'];
$fileName = $_FILES['bukti']['name'];
$fileSize = (int)$_FILES['bukti']['size'];
$ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
$allowed = ['jpg','jpeg','png','webp','gif'];

if (!in_array($ext, $allowed, true)) {
    die("Format file harus JPG/JPEG/PNG/WEBP/GIF.");
}

// Validasi ukuran file (5MB = 5 * 1024 * 1024 bytes)
$maxSize = 5 * 1024 * 1024;
if ($fileSize > $maxSize) {
    $fileSizeMB = round($fileSize / (1024 * 1024), 2);
    die("Ukuran file terlalu besar ({$fileSizeMB}MB). Maksimal 5MB.");
}

// Validasi apakah benar-benar gambar
$imageInfo = @getimagesize($fileTmp);
if ($imageInfo === false) {
    die("File yang diupload bukan gambar valid.");
}

// 3) Simpan file ke folder uploads/bukti_pembayaran/
$uploadDir = __DIR__ . "/uploads/bukti_pembayaran";
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0777, true)) {
        die("Gagal membuat folder upload.");
    }
}

$newFileName = "bukti_{$jenis}_order{$order_id}_" . time() . "." . $ext;
$targetPath = $uploadDir . "/" . $newFileName;

if (!move_uploaded_file($fileTmp, $targetPath)) {
    die("Gagal menyimpan file ke server.");
}

// Path yang disimpan ke DB (RELATIF dari root)
$dbFilePath = "uploads/bukti_pembayaran/" . $newFileName;

// 4) Simpan ke tabel pembayaran
$catatan = $jenis . " - Order #" . $order_id;
if (!empty($deskripsi)) {
    $catatan .= " - " . $deskripsi;
}
$status_bukti = "pending";

$stmt = $conn->prepare("
    INSERT INTO pembayaran (nama, email, telepon, alamat, catatan, tanggal, bukti, status, order_id) 
    VALUES (?, ?, ?, ?, ?, NOW(), ?, ?, ?)
");

if (!$stmt) {
    // Hapus file yang sudah diupload jika gagal insert
    @unlink($targetPath);
    die("Prepare pembayaran gagal: " . $conn->error);
}

$stmt->bind_param(
    "sssssssi",
    $order['nama_pemesan'],
    $order['email'],
    $order['telepon'],
    $order['alamat'],
    $catatan,
    $dbFilePath,
    $status_bukti,
    $order_id
);

if (!$stmt->execute()) {
    // Hapus file yang sudah diupload jika gagal insert
    @unlink($targetPath);
    $stmt->close();
    die("Gagal menyimpan pembayaran: " . $conn->error);
}

$stmt->close();

// 5) Update status order
if ($jenis === 'DP') {
    $newStatus = "menunggu_verifikasi_dp";
} else {
    $newStatus = "menunggu_verifikasi_pelunasan";
}

$stmt = $conn->prepare("UPDATE pemesanan_user SET status=? WHERE id=?");
$stmt->bind_param("si", $newStatus, $order_id);
$stmt->execute();
$stmt->close();

// 6) Redirect
header("Location: status_pesanan.php?id={$order_id}&upload=success");
exit;
?>
