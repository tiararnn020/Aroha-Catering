<?php
require_once 'config.php';
session_start();

// Cek login admin
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reject') {
    $id = (int)$_POST['id'];
    
    // Update status pembayaran jadi rejected
    $stmt = $conn->prepare("UPDATE pembayaran SET status='rejected' WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    
    // Ambil order_id untuk update status pesanan kembali
    $stmt = $conn->prepare("SELECT order_id, catatan FROM pembayaran WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $payment = $result->fetch_assoc();
    $stmt->close();
    
    if ($payment && !empty($payment['order_id'])) {
        $order_id = $payment['order_id'];
        $catatan = $payment['catatan'];
        
        // Kembalikan status ke belum bayar
        if (strpos($catatan, 'DP') !== false) {
            $newStatus = 'belum_bayar';
        } else {
            $newStatus = 'menunggu_pelunasan';
        }
        
        $stmt = $conn->prepare("UPDATE pemesanan_user SET status=? WHERE id=?");
        $stmt->bind_param("si", $newStatus, $order_id);
        $stmt->execute();
        $stmt->close();
    }
    
    header("Location: verivikasi.php?msg=rejected");
    exit;
}

header("Location: verivikasi.php");
exit;
?>
