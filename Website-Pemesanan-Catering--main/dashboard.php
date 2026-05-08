<?php
require_once 'config.php';
requireAdmin();

// Hitung statistik pesanan berdasarkan status
$stats = [];
$status_list = [
    'belum_bayar' => 'Baru',
    'menunggu_verifikasi_dp' => 'Verifikasi DP',
    'diproses' => 'Sedang Diproses',
    'dikirim' => 'Dikirim',
    'menunggu_pelunasan' => 'Pembayaran Lunas',
    'menunggu_verifikasi_pelunasan' => 'Verifikasi Pelunasan',
    'selesai' => 'Selesai',
    'review' => 'Review',
    'dibatalkan' => 'Dibatalkan'
];

foreach ($status_list as $status_key => $status_label) {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM pemesanan_user WHERE status = ?");
    $stmt->bind_param("s", $status_key);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stats[$status_key] = [
        'label' => $status_label,
        'count' => $result['total']
    ];
    $stmt->close();
}

// Total pesanan
$total_pesanan = $conn->query("SELECT COUNT(*) as total FROM pemesanan_user")->fetch_assoc()['total'];

// Pesanan sedang diproses
$pesanan_diproses = $conn->query("SELECT COUNT(*) as total FROM pemesanan_user WHERE status IN ('diproses', 'dikirim')")->fetch_assoc()['total'];

// Total ulasan
$total_ulasan = $conn->query("SELECT COUNT(*) as total FROM ulasan")->fetch_assoc()['total'];

// Total pendapatan (hanya pesanan selesai)
$pendapatan = $conn->query("SELECT SUM(harga * jumlah) as total FROM pemesanan_user WHERE status = 'selesai'")->fetch_assoc()['total'] ?? 0;

// Pesanan terbaru (5 terakhir)
$pesanan_terbaru = $conn->query("SELECT * FROM pemesanan_user ORDER BY tanggal_pesan DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

// Pembayaran yang perlu diverifikasi
$verif_dp = $conn->query("SELECT COUNT(*) as total FROM pembayaran WHERE status = 'pending' AND catatan LIKE '%DP:%'")->fetch_assoc()['total'];
$verif_lunas = $conn->query("SELECT COUNT(*) as total FROM pembayaran WHERE status = 'pending' AND catatan LIKE '%PELUNASAN:%'")->fetch_assoc()['total'];

// Bulan Indonesia
$bulan_indo = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$hari_indo = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Aroha Catering Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }
        
        .stat-card {
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(122, 32, 33, 0.2);
        }
        
        .status-badge {
            transition: all 0.2s ease;
        }
        
        .status-badge:hover {
            transform: scale(1.05);
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Sidebar -->
    <?php include 'sidebar_admin.php'; ?>

    <!-- Main Content -->
    <div class="ml-64 p-8">
        <!-- Header -->
        <div class="flex justify-between items-center mb-8">
            <div>
                <h1 class="text-4xl font-bold" style="color: #7A2021;">Dashboard Admin</h1>
                <p class="text-gray-600 mt-1">Selamat datang kembali, <strong style="color: #C47A42;"><?= htmlspecialchars($_SESSION['admin_name']) ?></strong>!</p>
            </div>
            <div class="text-right bg-white px-6 py-3 rounded-lg shadow-md border-2" style="border-color: #C99C8A;">
                <p class="text-sm font-semibold" style="color: #7A2021;">
                    <?= $hari_indo[date('w')] ?>, <?= date('d') ?> <?= $bulan_indo[(int)date('m')] ?> <?= date('Y') ?>
                </p>
                <p class="text-2xl font-bold" style="color: #C47A42;"><?= date('H:i') ?> <span class="text-sm">WIB</span></p>
            </div>
        </div>

        <!-- Alert Verifikasi -->
        <?php if ($verif_dp > 0 || $verif_lunas > 0): ?>
        <div class="border-l-4 p-4 mb-6 rounded-lg shadow-md" style="background-color: #FEF5E7; border-color: #C47A42;">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <svg class="w-8 h-8" style="color: #C47A42;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                </div>
                <div class="ml-3">
                    <p class="font-bold" style="color: #7A2021;">⚠️ Perlu Perhatian!</p>
                    <p style="color: #C47A42;">
                        Ada <strong><?= $verif_dp ?></strong> pembayaran DP dan <strong><?= $verif_lunas ?></strong> pembayaran pelunasan yang menunggu verifikasi.
                    </p>
                    <a href="verivikasi.php" class="inline-block mt-2 px-4 py-2 rounded-lg text-white font-semibold hover:shadow-lg transition" style="background: linear-gradient(135deg, #7A2021, #5a1819);">
                        Verifikasi Sekarang →
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Stats Cards dengan Tema Maroon & Gold -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Total Pesanan -->
            <div class="stat-card bg-white rounded-xl shadow-lg p-6 border-l-4" style="border-color: #7A2021;">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm font-medium">Total Pesanan</p>
                        <p class="text-4xl font-bold mt-2" style="color: #7A2021;"><?= $total_pesanan ?></p>
                        <p class="text-xs text-gray-500 mt-1">Semua waktu</p>
                    </div>
                    <div class="w-16 h-16 rounded-full flex items-center justify-center shadow-lg" style="background: linear-gradient(135deg, #7A2021, #5a1819);">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Sedang Diproses -->
            <div class="stat-card bg-white rounded-xl shadow-lg p-6 border-l-4" style="border-color: #C47A42;">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm font-medium">Sedang Diproses</p>
                        <p class="text-4xl font-bold mt-2" style="color: #C47A42;"><?= $pesanan_diproses ?></p>
                        <p class="text-xs text-gray-500 mt-1">Butuh tindakan</p>
                    </div>
                    <div class="w-16 h-16 rounded-full flex items-center justify-center shadow-lg" style="background: linear-gradient(135deg, #C47A42, #F9E6B3);">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Total Pendapatan -->
            <div class="stat-card bg-white rounded-xl shadow-lg p-6 border-l-4 border-green-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm font-medium">Total Pendapatan</p>
                        <p class="text-2xl font-bold mt-2 text-green-600"><?= rupiah($pendapatan) ?></p>
                        <p class="text-xs text-gray-500 mt-1">Pesanan selesai</p>
                    </div>
                    <div class="w-16 h-16 bg-gradient-to-br from-green-400 to-green-600 rounded-full flex items-center justify-center shadow-lg">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Total Ulasan -->
            <div class="stat-card bg-white rounded-xl shadow-lg p-6 border-l-4" style="border-color: #F9E6B3;">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm font-medium">Total Ulasan</p>
                        <p class="text-4xl font-bold mt-2" style="color: #C47A42;"><?= $total_ulasan ?></p>
                        <p class="text-xs text-gray-500 mt-1">Feedback customer</p>
                    </div>
                    <div class="w-16 h-16 rounded-full flex items-center justify-center shadow-lg" style="background: linear-gradient(135deg, #F9E6B3, #C47A42);">
                        <svg class="w-8 h-8" style="color: #7A2021;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- Status Pesanan Grid -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-8 border-2" style="border-color: #C99C8A;">
            <h2 class="text-2xl font-bold mb-6" style="color: #7A2021;">📊 Status Pesanan</h2>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
                <?php 
                $status_colors = [
                    'belum_bayar' => ['bg' => '#fee', 'text' => '#7A2021', 'icon' => '⏳'],
                    'menunggu_verifikasi_dp' => ['bg' => '#FEF5E7', 'text' => '#C47A42', 'icon' => '⏰'],
                    'diproses' => ['bg' => '#E3F2FD', 'text' => '#1976D2', 'icon' => '🔄'],
                    'dikirim' => ['bg' => '#E8EAF6', 'text' => '#5E35B1', 'icon' => '🚚'],
                    'menunggu_pelunasan' => ['bg' => '#F3E5F5', 'text' => '#8E24AA', 'icon' => '💰'],
                    'menunggu_verifikasi_pelunasan' => ['bg' => '#FFF3E0', 'text' => '#F57C00', 'icon' => '⏰'],
                    'selesai' => ['bg' => '#E8F5E9', 'text' => '#388E3C', 'icon' => '✅'],
                    'review' => ['bg' => '#FCE4EC', 'text' => '#C2185B', 'icon' => '⭐'],
                    'dibatalkan' => ['bg' => '#ECEFF1', 'text' => '#616161', 'icon' => '❌']
                ];
                
                foreach ($stats as $key => $stat): 
                    $colors = $status_colors[$key];
                ?>
                <div class="status-badge rounded-xl p-5 text-center shadow-md hover:shadow-xl transition" style="background: <?= $colors['bg'] ?>;">
                    <div class="text-4xl mb-2"><?= $colors['icon'] ?></div>
                    <p class="text-3xl font-bold" style="color: <?= $colors['text'] ?>;"><?= $stat['count'] ?></p>
                    <p class="text-xs mt-2 font-medium" style="color: <?= $colors['text'] ?>;"><?= $stat['label'] ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Pesanan Terbaru -->
        <div class="bg-white rounded-xl shadow-lg p-6 border-2" style="border-color: #C99C8A;">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold" style="color: #7A2021;">📋 Pesanan Terbaru</h2>
                <a href="pesanan.php" class="px-6 py-2 rounded-lg text-white font-semibold hover:shadow-lg transition" style="background: linear-gradient(135deg, #C47A42, #F9E6B3); color: #7A2021;">
                    Lihat Semua →
                </a>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b-2" style="border-color: #C99C8A; background: #FEF5E7;">
                            <th class="text-left py-4 px-4 font-bold" style="color: #7A2021;">ID</th>
                            <th class="text-left py-4 px-4 font-bold" style="color: #7A2021;">Pemesan</th>
                            <th class="text-left py-4 px-4 font-bold" style="color: #7A2021;">Pesanan</th>
                            <th class="text-left py-4 px-4 font-bold" style="color: #7A2021;">Total</th>
                            <th class="text-left py-4 px-4 font-bold" style="color: #7A2021;">Status</th>
                            <th class="text-left py-4 px-4 font-bold" style="color: #7A2021;">Tanggal</th>
                            <th class="text-center py-4 px-4 font-bold" style="color: #7A2021;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($pesanan_terbaru) > 0): ?>
                            <?php foreach ($pesanan_terbaru as $pesanan): 
                                $total = $pesanan['harga'] * $pesanan['jumlah'];
                                $status_badge = $status_colors[$pesanan['status']] ?? ['bg' => '#f5f5f5', 'text' => '#666', 'icon' => '❓'];
                            ?>
                            <tr class="border-b hover:bg-gray-50 transition">
                                <td class="py-4 px-4 font-bold" style="color: #7A2021;">#<?= $pesanan['id'] ?></td>
                                <td class="py-4 px-4">
                                    <div>
                                        <p class="font-semibold text-gray-800"><?= htmlspecialchars($pesanan['nama_pemesan']) ?></p>
                                        <p class="text-xs text-gray-500"><?= htmlspecialchars($pesanan['email']) ?></p>
                                    </div>
                                </td>
                                <td class="py-4 px-4">
                                    <p class="font-semibold text-gray-800"><?= htmlspecialchars($pesanan['nama_pesanan']) ?></p>
                                    <p class="text-xs" style="color: #C47A42;"><?= $pesanan['jumlah'] ?> porsi</p>
                                </td>
                                <td class="py-4 px-4 font-bold" style="color: #388E3C;"><?= rupiah($total) ?></td>
                                <td class="py-4 px-4">
                                    <span class="px-3 py-2 rounded-full text-xs font-semibold inline-flex items-center" style="background: <?= $status_badge['bg'] ?>; color: <?= $status_badge['text'] ?>;">
                                        <?= $status_badge['icon'] ?> <?= ucfirst(str_replace('_', ' ', $pesanan['status'])) ?>
                                    </span>
                                </td>
                                <td class="py-4 px-4 text-sm text-gray-600">
                                    <?= date('d/m/Y', strtotime($pesanan['tanggal_pesan'])) ?><br>
                                    <span class="text-xs text-gray-400"><?= date('H:i', strtotime($pesanan['tanggal_pesan'])) ?> WIB</span>
                                </td>
                                <td class="py-4 px-4 text-center">
                                    <a href="lihat_pesanan.php?id=<?= $pesanan['id'] ?>" class="inline-block px-4 py-2 rounded-lg text-white text-sm font-semibold hover:shadow-lg transition" style="background: linear-gradient(135deg, #7A2021, #5a1819);">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="py-8 text-center text-gray-500">
                                    <svg class="w-16 h-16 mx-auto mb-4 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                                    </svg>
                                    <p class="font-semibold">Belum ada pesanan</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
