<?php
require_once 'config.php';
requireUserLogin(); // Wajib login

$email_session = getUserEmail();

// Ambil pesanan berdasarkan email user yang login
$stmt = $conn->prepare("SELECT * FROM pemesanan_user WHERE email = ? ORDER BY tanggal_pesan DESC");
$stmt->bind_param("s", $email_session);
$stmt->execute();
$res = $stmt->get_result();
$orders = [];
while ($res && ($row = $res->fetch_assoc())) {
    $orders[] = $row;
}
$stmt->close();

// Status label dengan warna maroon/gold
$statusLabels = [
    'belum_bayar' => ['label' => 'Belum Bayar', 'bg' => '#fee', 'text' => '#7A2021', 'icon' => '⏳'],
    'menunggu_verifikasi_dp' => ['label' => 'Verifikasi DP', 'bg' => '#FEF5E7', 'text' => '#C47A42', 'icon' => '⏰'],
    'diproses' => ['label' => 'Diproses', 'bg' => '#E3F2FD', 'text' => '#1976D2', 'icon' => '🔄'],
    'dikirim' => ['label' => 'Dikirim', 'bg' => '#E8EAF6', 'text' => '#5E35B1', 'icon' => '🚚'],
    'menunggu_pelunasan' => ['label' => 'Menunggu Pelunasan', 'bg' => '#F3E5F5', 'text' => '#8E24AA', 'icon' => '💰'],
    'menunggu_verifikasi_pelunasan' => ['label' => 'Verifikasi Pelunasan', 'bg' => '#FFF3E0', 'text' => '#F57C00', 'icon' => '⏰'],
    'selesai' => ['label' => 'Selesai', 'bg' => '#E8F5E9', 'text' => '#388E3C', 'icon' => '✅'],
    'review' => ['label' => 'Review', 'bg' => '#FCE4EC', 'text' => '#C2185B', 'icon' => '⭐'],
    'dibatalkan' => ['label' => 'Dibatalkan', 'bg' => '#ECEFF1', 'text' => '#616161', 'icon' => '❌']
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pemesanan - Aroha Catering</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #FEF5E7 0%, #FFFFFF 100%);
        }
        
        .logo-header { height: 52px; }
        
        .order-card {
            transition: all 0.3s ease;
            border: 2px solid #C99C8A;
        }
        
        .order-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(122, 32, 33, 0.15);
            border-color: #7A2021;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 50;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(122, 32, 33, 0.5);
            animation: fadeIn 0.3s;
        }
        
        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            animation: slideIn 0.3s;
            border: 3px solid #C99C8A;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideIn {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .stat-card {
            transition: all 0.3s ease;
            border: 2px solid #C99C8A;
        }
        
        .stat-card:hover {
            transform: scale(1.05);
            border-color: #7A2021;
        }

        /* ===== Modal logout (BARU) ===== */
        .modal-logout-fade { animation: fadeIn .18s ease-out; }
        .modal-logout-scale { animation: scaleIn .18s ease-out; }
        @keyframes scaleIn {
            from { transform: translateY(8px) scale(.98); opacity: 0; }
            to   { transform: translateY(0) scale(1); opacity: 1; }
        }
    </style>
</head>
<body class="min-h-screen">
    <!-- Navbar dengan Logo -->
    <nav class="bg-white shadow-lg sticky top-0 z-40" style="border-bottom: 3px solid #C99C8A;">
        <div class="container mx-auto px-4 py-3">
            <div class="flex justify-between items-center">
                <!-- Logo -->
                <a href="index.php" class="flex items-center">
                    <img src="logo.png" alt="Aroha Catering" class="logo-header">
                </a>
                
                <!-- Desktop Menu -->
                <div class="hidden md:flex items-center space-x-6">
                    <span class="text-gray-700">Halo, <strong style="color: #7A2021;"><?= htmlspecialchars(getUserName()) ?></strong></span>
                    
                    <a href="riwayat_pemesanan.php" class="font-bold px-4 py-2 rounded-lg transition" style="background: linear-gradient(135deg, #7A2021, #5a1819); color: white;">
                        Riwayat
                    </a>
                    
                    <a href="form_pemesanan.php" class="font-semibold px-4 py-2 rounded-lg transition hover:bg-opacity-90" style="background: #F9E6B3; color: #7A2021;">
                        Pesan Lagi
                    </a>
                    
                    <a href="index.php" class="font-semibold hover:opacity-80 transition" style="color: #C47A42;">
                        Beranda
                    </a>
                    
                    <!-- PERUBAHAN: Logout pakai modal -->
                    <a href="javascript:void(0)" id="btnLogoutOpenDesktop"
                       class="bg-red-600 hover:bg-red-700 text-white font-semibold px-4 py-2 rounded-lg transition">
                        Logout
                    </a>
                </div>
                
                <!-- Mobile Menu Button -->
                <button id="mobile-menu-btn" class="md:hidden text-gray-700">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>
            </div>
            
            <!-- Mobile Menu -->
            <div id="mobile-menu" class="hidden md:hidden mt-4 space-y-3 pb-4">
                <a href="riwayat_pemesanan.php" class="block text-center font-bold px-4 py-2 rounded-lg" style="background: linear-gradient(135deg, #7A2021, #5a1819); color: white;">
                    Riwayat
                </a>
                <a href="form_pemesanan.php" class="block text-center font-semibold px-4 py-2 rounded-lg" style="background: #F9E6B3; color: #7A2021;">
                    Pesan Lagi
                </a>
                <a href="index.php" class="block text-center font-semibold px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg">
                    Beranda
                </a>

                <!-- PERUBAHAN: Logout pakai modal -->
                <a href="javascript:void(0)" id="btnLogoutOpenMobile"
                   class="block text-center bg-red-600 text-white font-semibold px-4 py-2 rounded-lg">
                    Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="mb-8 text-center">
            <h1 class="text-4xl font-bold mb-3" style="color: #7A2021;">Riwayat Pemesanan</h1>
            <p class="text-gray-600">Lihat semua pesanan Anda. Klik detail pesanan untuk melihat status dan informasi lengkap.</p>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <div class="stat-card bg-white rounded-xl shadow-md p-5">
                <p class="text-gray-600 text-sm font-medium">Total Pesanan</p>
                <p class="text-3xl font-bold mt-2" style="color: #7A2021;"><?= count($orders) ?></p>
                <p class="text-xs text-gray-500 mt-1">Semua waktu</p>
            </div>
            <div class="stat-card bg-white rounded-xl shadow-md p-5">
                <p class="text-gray-600 text-sm font-medium">Sedang Proses</p>
                <p class="text-3xl font-bold mt-2" style="color: #1976D2;">
                    <?= count(array_filter($orders, fn($o) => in_array($o['status'], ['diproses', 'dikirim']))) ?>
                </p>
                <p class="text-xs text-gray-500 mt-1">Dalam pengerjaan</p>
            </div>
            <div class="stat-card bg-white rounded-xl shadow-md p-5">
                <p class="text-gray-600 text-sm font-medium">Selesai</p>
                <p class="text-3xl font-bold mt-2 text-green-600">
                    <?= count(array_filter($orders, fn($o) => $o['status'] === 'selesai')) ?>
                </p>
                <p class="text-xs text-gray-500 mt-1">Telah diterima</p>
            </div>
            <div class="stat-card bg-white rounded-xl shadow-md p-5">
                <p class="text-gray-600 text-sm font-medium">Perlu Tindakan</p>
                <p class="text-3xl font-bold mt-2" style="color: #7A2021;">
                    <?= count(array_filter($orders, fn($o) => in_array($o['status'], ['belum_bayar', 'menunggu_pelunasan']))) ?>
                </p>
                <p class="text-xs text-gray-500 mt-1">Menunggu pembayaran</p>
            </div>
        </div>

        <?php if (count($orders) > 0): ?>
            <!-- List Pesanan -->
            <div class="space-y-4">
                <?php foreach ($orders as $order): 
                    $total = $order['harga'] * $order['jumlah'];
                    $statusMeta = $statusLabels[$order['status']] ?? ['label' => 'Unknown', 'bg' => '#f5f5f5', 'text' => '#666', 'icon' => '❓'];
                    
                    // Tentukan jenis pembayaran yang perlu diupload
                    $jenis_bayar = '';
                    if ($order['status'] === 'belum_bayar') {
                        $jenis_bayar = 'DP';
                    } elseif ($order['status'] === 'menunggu_pelunasan') {
                        $jenis_bayar = 'PELUNASAN';
                    }
                ?>
                <div class="order-card bg-white rounded-xl shadow-md overflow-hidden">
                    <div class="p-6">
                        <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-4">
                            <div class="mb-4 md:mb-0">
                                <div class="flex items-center space-x-3 mb-2">
                                    <span class="text-3xl"><?= $statusMeta['icon'] ?></span>
                                    <h3 class="text-2xl font-bold" style="color: #7A2021;"><?= htmlspecialchars($order['nama_pesanan']) ?></h3>
                                </div>
                                <p class="text-sm font-medium" style="color: #C47A42;">
                                    Order #<?= $order['id'] ?> • <?= date('d M Y, H:i', strtotime($order['tanggal_pesan'])) ?> WIB
                                </p>
                            </div>
                            <div class="flex items-center space-x-4">
                                <span class="px-5 py-2 rounded-full text-sm font-bold shadow-md" style="background: <?= $statusMeta['bg'] ?>; color: <?= $statusMeta['text'] ?>;">
                                    <?= $statusMeta['label'] ?>
                                </span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4 pb-4" style="border-bottom: 2px dashed #C99C8A;">
                            <div>
                                <p class="text-xs font-medium" style="color: #C47A42;">Jumlah</p>
                                <p class="font-bold text-lg text-gray-800"><?= $order['jumlah'] ?> porsi</p>
                            </div>
                            <div>
                                <p class="text-xs font-medium" style="color: #C47A42;">Harga Satuan</p>
                                <p class="font-bold text-lg text-gray-800"><?= rupiah($order['harga']) ?></p>
                            </div>
                            <div>
                                <p class="text-xs font-medium" style="color: #C47A42;">Total Harga</p>
                                <p class="font-bold text-2xl" style="color: #7A2021;"><?= rupiah($total) ?></p>
                            </div>
                        </div>

                        <?php if ($order['detail_pesanan']): ?>
                        <div class="mb-4 p-3 rounded-lg" style="background: #FEF5E7;">
                            <p class="text-xs font-semibold mb-1" style="color: #C47A42;">📝 Detail Pesanan</p>
                            <p class="text-sm text-gray-700"><?= htmlspecialchars(substr($order['detail_pesanan'], 0, 120)) ?><?= strlen($order['detail_pesanan']) > 120 ? '...' : '' ?></p>
                        </div>
                        <?php endif; ?>

                        <div class="flex flex-wrap gap-3">
                            <a href="status_pesanan.php?id=<?= $order['id'] ?>" 
                               class="flex-1 min-w-[120px] text-center font-bold py-3 rounded-lg transition text-white shadow-lg hover:shadow-xl transform hover:scale-105"
                               style="background: linear-gradient(135deg, #C47A42, #F9E6B3); color: #7A2021;">
                                Lihat Detail
                            </a>
                            
                            <a href="form_pemesanan.php?reorder=<?= $order['id'] ?>" 
                               class="flex-1 min-w-[120px] text-center font-bold py-3 rounded-lg transition shadow-lg hover:shadow-xl transform hover:scale-105"
                               style="background: #F9E6B3; color: #7A2021;">
                                Pesan Lagi
                            </a>
                            
                            <?php if ($jenis_bayar): ?>
                            <button onclick="openUploadModal(<?= $order['id'] ?>, '<?= $jenis_bayar ?>', '<?= htmlspecialchars($order['nama_pesanan']) ?>', <?= $total ?>)" 
                                    class="flex-1 min-w-[120px] text-center text-white font-bold py-3 rounded-lg transition shadow-lg hover:shadow-xl transform hover:scale-105"
                                    style="background: linear-gradient(135deg, #7A2021, #5a1819);">
                                Upload Bukti <?= $jenis_bayar ?>
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <!-- Empty State -->
            <div class="bg-white rounded-2xl shadow-xl p-12 text-center" style="border: 3px solid #C99C8A;">
                <div class="w-32 h-32 mx-auto mb-6 rounded-full flex items-center justify-center" style="background: linear-gradient(135deg, #FEF5E7, #F9E6B3);">
                    <svg class="w-16 h-16" style="color: #7A2021;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                </div>
                <h3 class="text-2xl font-bold mb-3" style="color: #7A2021;">Belum Ada Pesanan</h3>
                <p class="text-gray-600 mb-6">Anda belum memiliki riwayat pesanan. Yuk mulai pesan sekarang dan nikmati hidangan lezat dari Aroha Catering!</p>
                <a href="form_pemesanan.php" class="inline-block text-white font-bold px-10 py-4 rounded-lg transition shadow-lg hover:shadow-xl transform hover:scale-105"
                   style="background: linear-gradient(135deg, #7A2021, #5a1819);">
                    Pesan Sekarang
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal Upload Bukti -->
    <div id="uploadModal" class="modal">
        <div class="modal-content bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 p-6">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold" style="color: #7A2021;">Upload Bukti Pembayaran</h3>
                <button onclick="closeUploadModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <!-- Info Pesanan -->
            <div class="rounded-lg p-4 mb-6" style="background: #FEF5E7; border: 2px solid #F9E6B3;">
                <p class="text-sm font-medium mb-1" style="color: #C47A42;">Pesanan</p>
                <p class="font-bold text-lg" style="color: #7A2021;" id="modalNamaPesanan">-</p>
                <p class="text-sm font-medium mt-3" style="color: #C47A42;">Jumlah Pembayaran</p>
                <p class="text-3xl font-bold" style="color: #7A2021;" id="modalJumlahBayar">Rp 0</p>
            </div>

            <!-- Info Rekening -->
            <div class="bg-gray-50 rounded-lg p-4 mb-6 border-2" style="border-color: #C99C8A;">
                <p class="text-sm font-bold mb-2" style="color: #7A2021;">Transfer ke:</p>
                <div class="space-y-1 text-sm text-gray-700">
                    <p><strong>Bank:</strong> BRI</p>
                    <p><strong>No. Rekening:</strong> 811101006874535</p>
                    <p><strong>Atas Nama:</strong> Fahrin Naiyah H.</p>
                </div>
            </div>

            <!-- Form Upload -->
            <form id="formUploadBukti" action="upload_bukti.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="order_id" id="modalOrderId">
                <input type="hidden" name="jenis" id="modalJenis">

                <div class="mb-4">
                    <label class="block text-sm font-bold mb-2" style="color: #7A2021;">Upload Bukti Transfer *</label>
                    <input type="file" name="bukti" id="inputBukti" required accept="image/*"
                           class="w-full px-4 py-3 border-2 rounded-lg outline-none transition"
                           style="border-color: #C99C8A;">
                    <p class="text-xs mt-1" style="color: #C47A42;">📷 Format: JPG, PNG, GIF (Max 5MB)</p>
                </div>

                <!-- Preview Image -->
                <div id="previewContainer" class="hidden mb-4">
                    <p class="text-sm font-bold mb-2" style="color: #7A2021;">Preview:</p>
                    <img id="previewImage" src="" alt="Preview" class="w-full h-48 object-cover rounded-lg border-2" style="border-color: #C99C8A;">
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-bold mb-2" style="color: #7A2021;">Keterangan (Opsional)</label>
                    <textarea name="deskripsi" rows="3"
                              class="w-full px-4 py-3 border-2 rounded-lg outline-none transition"
                              style="border-color: #C99C8A;"
                              placeholder="Contoh: Transfer dari rekening BCA a.n. John Doe"></textarea>
                </div>

                <div class="flex space-x-3">
                    <button type="submit" 
                            class="flex-1 text-white font-bold py-3 rounded-lg transition transform hover:scale-105 shadow-lg"
                            style="background: linear-gradient(135deg, #7A2021, #5a1819);">
                        Upload Sekarang
                    </button>
                    <button type="button" onclick="closeUploadModal()" 
                            class="flex-1 bg-gray-500 hover:bg-gray-600 text-white font-bold py-3 rounded-lg transition">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ===== MODAL LOGOUT (BARU) ===== -->
    <div id="logoutModal" class="fixed inset-0 hidden z-[999]">
        <div id="logoutOverlay" class="absolute inset-0 bg-black bg-opacity-60 modal-logout-fade"></div>

        <div class="relative flex items-center justify-center min-h-screen px-4">
            <div class="w-full max-w-md rounded-2xl shadow-2xl border modal-logout-scale"
                 style="background: linear-gradient(180deg, #7A2021 0%, #5a1819 100%); border-color: rgba(249, 230, 179, 0.35);">
                
                <div class="flex items-center justify-between px-6 py-4 border-b"
                     style="border-color: rgba(249, 230, 179, 0.25);">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 flex items-center justify-center rounded-xl"
                             style="background: rgba(249, 230, 179, 0.15);">
                            <svg class="w-6 h-6" fill="none" stroke="#F9E6B3" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                        </div>
                        <div>
                            <p class="text-white font-bold text-lg leading-tight">Yakin ingin logout?</p>
                            <p class="text-xs" style="color: rgba(249, 230, 179, 0.85);">Aroha Catering</p>
                        </div>
                    </div>

                    <button id="btnLogoutClose" class="p-2 rounded-lg hover:bg-white hover:bg-opacity-10 transition" aria-label="Tutup">
                        <svg class="w-5 h-5" fill="none" stroke="#F9E6B3" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <div class="px-6 py-5">
                    <p class="text-sm text-white leading-relaxed">
                        Kamu akan keluar dari akun dan perlu login lagi untuk melanjutkan.
                    </p>
                    <div class="mt-3 p-3 rounded-xl"
                         style="background: rgba(0,0,0,0.18); border: 1px solid rgba(249, 230, 179, 0.18);">
                        <p class="text-xs" style="color: rgba(249, 230, 179, 0.92);">
                            Pastikan proses upload bukti sudah selesai sebelum logout.
                        </p>
                    </div>
                </div>

                <div class="px-6 pb-6 flex gap-3">
                    <button id="btnLogoutCancel"
                            class="w-1/2 px-4 py-3 rounded-xl font-semibold transition hover:shadow"
                            style="background: rgba(255,255,255,0.10); color: #F9E6B3; border: 1px solid rgba(249,230,179,0.25);">
                        Batal
                    </button>

                    <a href="logout.php"
                       class="w-1/2 text-center px-4 py-3 rounded-xl font-bold transition hover:shadow-lg transform hover:scale-[1.01]"
                       style="background: linear-gradient(135deg, #C47A42, #F9E6B3); color: #7A2021;">
                        Ya, Logout
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Toggle mobile menu
        document.getElementById('mobile-menu-btn')?.addEventListener('click', function() {
            document.getElementById('mobile-menu').classList.toggle('hidden');
        });

        // ===== Logout Modal Script (BARU) =====
        const logoutModal   = document.getElementById('logoutModal');
        const logoutOverlay = document.getElementById('logoutOverlay');

        const btnOpenDesktop = document.getElementById('btnLogoutOpenDesktop');
        const btnOpenMobile  = document.getElementById('btnLogoutOpenMobile');

        const btnClose   = document.getElementById('btnLogoutClose');
        const btnCancel  = document.getElementById('btnLogoutCancel');

        function openLogoutModal() {
            logoutModal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeLogoutModal() {
            logoutModal.classList.add('hidden');
            document.body.style.overflow = 'auto';
        }

        btnOpenDesktop?.addEventListener('click', openLogoutModal);
        btnOpenMobile?.addEventListener('click', openLogoutModal);

        btnClose?.addEventListener('click', closeLogoutModal);
        btnCancel?.addEventListener('click', closeLogoutModal);
        logoutOverlay?.addEventListener('click', closeLogoutModal);

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !logoutModal.classList.contains('hidden')) {
                closeLogoutModal();
            }
        });

        // Fungsi buka modal upload
        function openUploadModal(orderId, jenis, namaPesanan, totalHarga) {
            document.getElementById('modalOrderId').value = orderId;
            document.getElementById('modalJenis').value = jenis;
            document.getElementById('modalNamaPesanan').textContent = namaPesanan;
            
            let jumlahBayar = 0;
            if (jenis === 'DP') {
                jumlahBayar = totalHarga * 0.3;
            } else {
                jumlahBayar = totalHarga * 0.7;
            }
            
            document.getElementById('modalJumlahBayar').textContent = 'Rp ' + jumlahBayar.toLocaleString('id-ID');
            document.getElementById('uploadModal').classList.add('show');
            document.body.style.overflow = 'hidden';
        }

        function closeUploadModal() {
            document.getElementById('uploadModal').classList.remove('show');
            document.body.style.overflow = 'auto';
            document.getElementById('formUploadBukti').reset();
            document.getElementById('previewContainer').classList.add('hidden');
        }

        document.getElementById('inputBukti')?.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('previewImage').src = e.target.result;
                    document.getElementById('previewContainer').classList.remove('hidden');
                }
                reader.readAsDataURL(file);
            }
        });

        document.getElementById('uploadModal')?.addEventListener('click', function(e) {
            if (e.target === this) closeUploadModal();
        });

        document.getElementById('formUploadBukti')?.addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '⏳ Mengupload...';
        });
    </script>
</body>
</html>
