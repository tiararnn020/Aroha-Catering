<?php
require_once 'config.php';
session_start();

// Cek login admin
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'verify') {
    $id = (int)$_POST['id'];
    
    // Update status pembayaran jadi verified
    $stmt = $conn->prepare("UPDATE pembayaran SET status='verified' WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    
    // Ambil order_id untuk update status pesanan
    $stmt = $conn->prepare("SELECT order_id, catatan FROM pembayaran WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $payment = $result->fetch_assoc();
    $stmt->close();
    
    if ($payment && !empty($payment['order_id'])) {
        $order_id = $payment['order_id'];
        $catatan = $payment['catatan'];
        
        // Cek jenis pembayaran dari catatan
        if (strpos($catatan, 'DP') !== false) {
            $newStatus = 'diproses';
        } else {
            $newStatus = 'selesai';
        }
        
        $stmt = $conn->prepare("UPDATE pemesanan_user SET status=? WHERE id=?");
        $stmt->bind_param("si", $newStatus, $order_id);
        $stmt->execute();
        $stmt->close();
    }
    
    header("Location: verivikasi.php?msg=verified");
    exit;
}

header("Location: verivikasi.php");
exit;
?>
