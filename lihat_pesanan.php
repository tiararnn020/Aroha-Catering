<?php
require_once 'config.php';
requireAdmin();

// Cek login admin
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

// Ambil id dari URL
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    die("ID pesanan tidak valid.");
}

// ====== HANDLE UPDATE STATUS ======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $newStatus = $_POST['status'] ?? '';

    // Daftar status yang diizinkan
    $allowed = [
        'belum_bayar',
        'menunggu_verifikasi_dp',
        'diproses',
        'dikirim',
        'menunggu_pelunasan',
        'menunggu_verifikasi_pelunasan',
        'selesai',
        'dibatalkan'
    ];

    if (!in_array($newStatus, $allowed, true)) {
        die("Status tidak valid.");
    }

    $stmt = $conn->prepare("UPDATE pemesanan_user SET status=? WHERE id=?");
    $stmt->bind_param("si", $newStatus, $id);
    $stmt->execute();
    $stmt->close();

    header("Location: lihat_pesanan.php?id=".$id."&msg=updated");
    exit;
}

// ====== HANDLE DELETE PESANAN ======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $stmt = $conn->prepare("DELETE FROM pemesanan_user WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    header("Location: pesanan.php?msg=deleted");
    exit;
}

// ====== AMBIL DATA PESANAN ======
$stmt = $conn->prepare("SELECT * FROM pemesanan_user WHERE id=? LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
$pesanan = $res->fetch_assoc();
$stmt->close();

if (!$pesanan) {
    die("Data pesanan tidak ditemukan.");
}

// Ambil data produk jika ada produk_id
$produk = null;
if (!empty($pesanan['produk_id'])) {
    $stmt_produk = $conn->prepare("SELECT * FROM produk WHERE id=? LIMIT 1");
    $stmt_produk->bind_param("i", $pesanan['produk_id']);
    $stmt_produk->execute();
    $res_produk = $stmt_produk->get_result();
    $produk = $res_produk->fetch_assoc();
    $stmt_produk->close();
}

// Hitung total
$harga  = (float)($pesanan['harga'] ?? 0);
$jumlah = (int)($pesanan['jumlah'] ?? 0);
$total  = $harga * $jumlah;

// Label status untuk tampilan
$statusText = [
    'belum_bayar'                      => 'Belum Bayar',
    'menunggu_verifikasi_dp'           => 'Menunggu Verifikasi DP',
    'diproses'                         => 'Sedang Diproses',
    'dikirim'                          => 'Dikirim',
    'menunggu_pelunasan'               => 'Menunggu Pelunasan',
    'menunggu_verifikasi_pelunasan'    => 'Menunggu Verifikasi Pelunasan',
    'selesai'                          => 'Selesai',
    'dibatalkan'                       => 'Dibatalkan'
];

$currentStatus = $pesanan['status'] ?? 'belum_bayar';
$currentLabel  = $statusText[$currentStatus] ?? $currentStatus;

// Warna badge status
$statusColor = [
    'belum_bayar'                      => '#E53E3E',
    'menunggu_verifikasi_dp'           => '#F59E0B',
    'diproses'                         => '#3B82F6',
    'dikirim'                          => '#8B5CF6',
    'menunggu_pelunasan'               => '#EC4899',
    'menunggu_verifikasi_pelunasan'    => '#F97316',
    'selesai'                          => '#10B981',
    'dibatalkan'                       => '#6B7280'
];
$badgeColor = $statusColor[$currentStatus] ?? '#7A2021';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan #<?= $id ?> - Aroha Catering Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body { 
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #FEF5E7 0%, #FFFFFF 100%);
        }
        
        .main-content {
            margin-left: 256px;
            padding: 30px;
            min-height: 100vh;
        }
        
        .detail-card {
            background: white;
            border: 2px solid #C99C8A;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(122, 32, 33, 0.1);
        }
        
        .product-image {
            width: 100%;
            height: 250px;
            object-fit: cover;
            border-radius: 12px;
        }
        
        .status-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            color: white;
            font-weight: 600;
            font-size: 14px;
        }
        
        .info-label {
            color: #7A2021;
            font-weight: 600;
            min-width: 180px;
        }
        
        .info-value {
            color: #333;
            font-weight: 500;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #7A2021, #5a1819);
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(122, 32, 33, 0.3);
        }
        
        .btn-danger {
            background: #DC2626;
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-danger:hover {
            background: #B91C1C;
            transform: translateY(-2px);
        }
        
        select {
            border: 2px solid #C99C8A;
            border-radius: 8px;
            padding: 12px;
            outline: none;
            transition: all 0.3s;
        }
        
        select:focus {
            border-color: #7A2021;
            box-shadow: 0 0 0 3px rgba(122, 32, 33, 0.1);
        }
    </style>
</head>
<body>

<?php include 'sidebar_admin.php'; ?>

<!-- Main Content -->
<div class="main-content">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h1 class="text-4xl font-bold mb-2" style="color: #7A2021;">Detail Pesanan</h1>
                <p class="text-gray-600">Admin / Kelola Pesanan / Detail Pesanan #<?= $id ?></p>
            </div>
            <a href="pesanan.php" class="inline-flex items-center font-semibold hover:opacity-80 transition" style="color: #7A2021;">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg>
                Kembali ke Daftar Pesanan
            </a>
        </div>
    </div>

    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'updated'): ?>
    <div class="border-l-4 p-4 rounded-lg mb-6" style="background: #E8F5E9; border-color: #388E3C;">
        <p class="font-bold" style="color: #388E3C;">✓ Status pesanan berhasil diupdate!</p>
    </div>
    <?php endif; ?>

    <!-- Main Content Card -->
    <div class="detail-card p-8 mb-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Kolom Kiri: Produk -->
            <div>
                <div class="rounded-xl p-4" style="background: #FEF5E7; border: 2px solid #F9E6B3;">
                    <?php if ($produk && !empty($produk['gambar'])): ?>
                        <img src="uploads/<?= htmlspecialchars($produk['gambar']) ?>" 
                             alt="<?= htmlspecialchars($pesanan['nama_pesanan']) ?>"
                             class="product-image">
                    <?php else: ?>
                        <div class="product-image flex items-center justify-center" style="background: linear-gradient(135deg, #FEF5E7, #F9E6B3);">
                            <span class="text-7xl">🍽️</span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="mt-4">
                        <h3 class="text-xl font-bold mb-2" style="color: #7A2021;">
                            <?= htmlspecialchars($pesanan['nama_pesanan'] ?? '-') ?>
                        </h3>
                        
                        <div class="space-y-2">
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Harga Satuan:</span>
                                <span class="font-bold" style="color: #7A2021;">
                                    Rp <?= number_format($harga, 0, ',', '.') ?>
                                </span>
                            </div>
                            
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Jumlah:</span>
                                <span class="font-bold" style="color: #7A2021;">
                                    <?= $jumlah ?> porsi
                                </span>
                            </div>
                            
                            <div class="pt-2 border-t-2" style="border-color: #F9E6B3;">
                                <div class="flex justify-between">
                                    <span class="font-bold" style="color: #7A2021;">Total:</span>
                                    <span class="text-2xl font-bold" style="color: #7A2021;">
                                        Rp <?= number_format($total, 0, ',', '.') ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php if (!empty($pesanan['detail_pesanan'])): ?>
                <div class="mt-4 p-4 rounded-lg" style="background: #E3F2FD; border: 2px solid #1976D2;">
                    <p class="text-sm font-bold mb-2" style="color: #0D47A1;">Detail/Catatan Pesanan:</p>
                    <p class="text-sm text-gray-700"><?= nl2br(htmlspecialchars($pesanan['detail_pesanan'])) ?></p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Kolom Kanan: Informasi Pesanan -->
            <div class="lg:col-span-2">
                <h3 class="text-2xl font-bold mb-6" style="color: #7A2021;">Informasi Pesanan</h3>
                
                <div class="space-y-4 mb-8">
                    <div class="flex pb-3" style="border-bottom: 2px dashed #C99C8A;">
                        <span class="info-label">Nomor Pesanan:</span>
                        <span class="info-value font-bold">#<?= $id ?></span>
                    </div>
                    
                    <div class="flex pb-3" style="border-bottom: 2px dashed #C99C8A;">
                        <span class="info-label">Tanggal Pemesanan:</span>
                        <span class="info-value">
                            <?= date('d M Y, H:i', strtotime($pesanan['tanggal_pesan'])) ?> WIB
                        </span>
                    </div>
                    
                    <?php if (!empty($pesanan['tanggal_acara'])): ?>
                    <div class="flex pb-3" style="border-bottom: 2px dashed #C99C8A;">
                        <span class="info-label">Tanggal Acara:</span>
                        <span class="info-value">
                            <?= date('d M Y', strtotime($pesanan['tanggal_acara'])) ?>
                        </span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="flex pb-3" style="border-bottom: 2px dashed #C99C8A;">
                        <span class="info-label">Status Pesanan:</span>
                        <span class="status-badge" style="background: <?= htmlspecialchars($badgeColor) ?>;">
                            <?= htmlspecialchars($currentLabel) ?>
                        </span>
                    </div>
                </div>

                <h3 class="text-2xl font-bold mb-6" style="color: #7A2021;">Data Pemesan</h3>
                
                <div class="space-y-4">
                    <div class="flex pb-3" style="border-bottom: 2px dashed #C99C8A;">
                        <span class="info-label">Nama Pemesan:</span>
                        <span class="info-value"><?= htmlspecialchars($pesanan['nama_pemesan'] ?? '-') ?></span>
                    </div>
                    
                    <div class="flex pb-3" style="border-bottom: 2px dashed #C99C8A;">
                        <span class="info-label">Email:</span>
                        <span class="info-value"><?= htmlspecialchars($pesanan['email'] ?? '-') ?></span>
                    </div>
                    
                    <div class="flex pb-3" style="border-bottom: 2px dashed #C99C8A;">
                        <span class="info-label">No. Telepon:</span>
                        <span class="info-value">
                            <a href="tel:<?= htmlspecialchars($pesanan['telepon']) ?>" 
                               class="hover:underline" style="color: #7A2021;">
                                <?= htmlspecialchars($pesanan['telepon'] ?? '-') ?>
                            </a>
                        </span>
                    </div>
                    
                    <div class="flex pb-3" style="border-bottom: 2px dashed #C99C8A;">
                        <span class="info-label">Alamat Pengiriman:</span>
                        <span class="info-value"><?= nl2br(htmlspecialchars($pesanan['alamat'] ?? '-')) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Update Status Card -->
    <div class="detail-card p-8">
        <h3 class="text-2xl font-bold mb-6" style="color: #7A2021;">Ubah Status Pesanan</h3>
        
        <form method="POST" onsubmit="return confirm('Yakin ingin mengubah status pesanan ini?');">
            <input type="hidden" name="action" value="update_status">
            
            <div class="mb-6">
                <label class="block text-sm font-bold mb-3" style="color: #7A2021;">
                    Status Saat Ini:
                </label>
                <span class="status-badge" style="background: <?= htmlspecialchars($badgeColor) ?>;">
                    <?= htmlspecialchars($currentLabel) ?>
                </span>
            </div>
            
            <div class="mb-6">
                <label class="block text-sm font-bold mb-3" style="color: #7A2021;">
                    Ubah Status Ke: *
                </label>
                <select name="status" required class="w-full">
                    <option value="">-- Pilih Status Pesanan --</option>
                    <?php foreach ($statusText as $key => $label): ?>
                        <option value="<?= $key ?>" <?= ($key === $currentStatus) ? 'selected' : '' ?>>
                            <?= $label ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="p-4 rounded-lg mb-6" style="background: #FFF3E0; border: 2px solid #F57C00;">
                <p class="text-sm font-semibold" style="color: #E65100;">
                    <strong>Catatan:</strong> Pastikan status yang dipilih sudah sesuai dengan kondisi pesanan saat ini.
                </p>
            </div>
            
            <div class="flex gap-4">
                <button type="submit" class="btn-primary">
                    Simpan Perubahan Status
                </button>
                
                <button type="button" 
                        onclick="if(confirm('⚠️ PERHATIAN!\n\nHapus pesanan ini akan menghapus semua data terkait secara permanen.\n\nYakin ingin melanjutkan?')) { 
                            document.getElementById('formDelete').submit(); 
                        }"
                        class="btn-danger">
                    Hapus Pesanan
                </button>
            </div>
        </form>
        
        <!-- Form Delete Terpisah -->
        <form id="formDelete" method="POST" style="display: none;">
            <input type="hidden" name="action" value="delete">
        </form>
    </div>

    <!-- Quick Actions -->
    <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-4">
        <a href="https://wa.me/62<?= ltrim($pesanan['telepon'], '0') ?>?text=Halo%20<?= urlencode($pesanan['nama_pemesan']) ?>,%20ini%20admin%20Aroha%20Catering" 
           target="_blank"
           class="flex items-center justify-center p-4 rounded-lg transition hover:opacity-90"
           style="background: #25D366; color: white;">
            <svg class="w-6 h-6 mr-2" fill="currentColor" viewBox="0 0 24 24">
                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
            </svg>
            <span class="font-bold">Hubungi Customer</span>
        </a>
        
        <a href="verivikasi.php" 
           class="flex items-center justify-center p-4 rounded-lg transition hover:opacity-90"
           style="background: linear-gradient(135deg, #C47A42, #F9E6B3); color: #7A2021;">
            <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <span class="font-bold">Verifikasi Pembayaran</span>
        </a>
        
        <a href="pesanan.php" 
           class="flex items-center justify-center p-4 rounded-lg transition hover:opacity-90"
           style="background: #F9E6B3; color: #7A2021;">
            <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
            </svg>
            <span class="font-bold">Lihat Semua Pesanan</span>
        </a>
    </div>
</div>

</body>
</html>
