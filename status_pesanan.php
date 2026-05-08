<?php
require_once 'config.php';
requireUserLogin(); // Wajib login

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$email_session = getUserEmail();

// Fungsi mapping status ke step
function mapStatusToStep($status) {
    $map = [
        "belum_bayar" => 1,
        "menunggu_verifikasi_dp" => 2,
        "diproses" => 3,
        "dikirim" => 4,
        "menunggu_pelunasan" => 5,
        "menunggu_verifikasi_pelunasan" => 6,
        "selesai" => 7,
        "review" => 8,
    ];
    return $map[$status] ?? 1;
}

// Fungsi untuk class step
function stepClass($i, $current) {
    if ($i < $current) return "completed";
    if ($i === $current) return "active";
    return "pending";
}

// Fungsi untuk icon step
function stepIcon($i, $current) {
    if ($i < $current) return "✓";
    if ($i === $current) return $i;
    return $i;
}

// Cek apakah sudah upload bukti DP
function hasUploadedDP($conn, $email) {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM pembayaran WHERE email = ? AND catatan LIKE '%DP:%'");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $result['total'] > 0;
}

// Cek apakah sudah upload bukti pelunasan
function hasUploadedPelunasan($conn, $email) {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM pembayaran WHERE email = ? AND catatan LIKE '%PELUNASAN:%'");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $result['total'] > 0;
}

// Ambil data pesanan
$order = null;
if ($order_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM pemesanan_user WHERE id = ? AND email = ? LIMIT 1");
    $stmt->bind_param("is", $order_id, $email_session);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $res->num_rows > 0) $order = $res->fetch_assoc();
    $stmt->close();
} else {
    // Tampilkan pesanan terakhir user
    $stmt = $conn->prepare("SELECT * FROM pemesanan_user WHERE email = ? ORDER BY tanggal_pesan DESC LIMIT 1");
    $stmt->bind_param("s", $email_session);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $res->num_rows > 0) $order = $res->fetch_assoc();
    $stmt->close();
}

if (!$order) {
    header("Location: riwayat_pemesanan.php?msg=no_order");
    exit;
}

$status_step = mapStatusToStep($order['status'] ?? 'belum_bayar');
$total_harga = ((float)$order['harga']) * ((int)$order['jumlah']);

// Data rekening
$no_rek = "054906453826";
$bank = "BCA";
$nama_rek = "Aroha Catering";

// Kondisi alert
$need_dp_upload = ($status_step <= 1);
$need_dp_verify = ($status_step == 2);
$need_lunas_upload = ($status_step == 5);
$need_lunas_verify = ($status_step == 6);

// Cek apakah sudah upload
$has_uploaded_dp = hasUploadedDP($conn, $order['email']);
$has_uploaded_pelunasan = hasUploadedPelunasan($conn, $order['email']);

// Success message
$success_msg = isset($_GET['upload']) && $_GET['upload'] === 'success' ? 'Bukti pembayaran berhasil diupload! Menunggu verifikasi admin.' : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Pesanan #<?= $order['id'] ?> - Aroha Catering</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #FEF5E7 0%, #FFFFFF 100%);
        }
        
        .logo-header { height: 52px; }
        
        /* Timeline Styles */
        .timeline-container {
            position: relative;
            padding: 20px 0;
        }
        
        .timeline-line {
            position: absolute;
            top: 45px;
            left: 0;
            right: 0;
            height: 4px;
            background: #E5E5E5;
            z-index: 0;
        }
        
        .timeline-progress {
            position: absolute;
            top: 45px;
            left: 0;
            height: 4px;
            background: linear-gradient(to right, #C47A42, #F9E6B3);
            z-index: 1;
            transition: width 0.5s ease;
        }
        
        .timeline-step {
            position: relative;
            z-index: 2;
            text-align: center;
        }
        
        .timeline-circle {
            width: 50px;
            height: 50px;
            margin: 0 auto 10px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 20px;
            transition: all 0.3s ease;
            border: 4px solid transparent;
        }
        
        .timeline-step.completed .timeline-circle {
            background: linear-gradient(135deg, #388E3C, #66BB6A);
            color: white;
            box-shadow: 0 4px 10px rgba(56, 142, 60, 0.4);
            animation: pulse 2s infinite;
        }
        
        .timeline-step.active .timeline-circle {
            background: linear-gradient(135deg, #7A2021, #5a1819);
            color: #F9E6B3;
            border-color: #C47A42;
            box-shadow: 0 4px 20px rgba(122, 32, 33, 0.6);
            animation: bounce 1s infinite;
        }
        
        .timeline-step.pending .timeline-circle {
            background: #E5E5E5;
            color: #999;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }
        
        .timeline-label {
            font-size: 11px;
            font-weight: 600;
            color: #6b7280;
        }
        
        .timeline-step.completed .timeline-label,
        .timeline-step.active .timeline-label {
            color: #7A2021;
            font-weight: 700;
        }

        /* ===== Modal Animations (BARU) ===== */
        .modal-fade-in { animation: modalFadeIn .18s ease-out; }
        .modal-scale-in { animation: modalScaleIn .18s ease-out; }
        @keyframes modalFadeIn { from {opacity:0} to {opacity:1} }
        @keyframes modalScaleIn { from {transform:translateY(6px) scale(.98); opacity:0} to {transform:translateY(0) scale(1); opacity:1} }
    </style>
</head>
<body class="min-h-screen">
    <!-- Navbar dengan Logo (Sama seperti riwayat_pemesanan.php) -->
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
                    
                    <a href="riwayat_pemesanan.php" class="font-semibold px-4 py-2 rounded-lg transition hover:bg-opacity-90" style="background: #F9E6B3; color: #7A2021;">
                        Riwayat
                    </a>
                    
                    <a href="form_pemesanan.php" class="font-semibold px-4 py-2 rounded-lg transition hover:bg-opacity-90" style="background: #F9E6B3; color: #7A2021;">
                        Pesan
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
                <a href="riwayat_pemesanan.php" class="block text-center font-semibold px-4 py-2 rounded-lg" style="background: #F9E6B3; color: #7A2021;">
                    Riwayat
                </a>
                <a href="form_pemesanan.php" class="block text-center font-semibold px-4 py-2 rounded-lg" style="background: #F9E6B3; color: #7A2021;">
                    Pesan
                </a>
                <a href="index.php" class="block text-center font-semibold px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg">
                    Beranda
                </a>

                <!-- PERUBAHAN: Logout mobile pakai modal -->
                <a href="javascript:void(0)" id="btnLogoutOpenMobile"
                   class="block text-center bg-red-600 text-white font-semibold px-4 py-2 rounded-lg">
                    Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mx-auto px-4 py-8">
        <!-- Back Button -->
        <a href="riwayat_pemesanan.php" class="inline-flex items-center font-bold mb-6 hover:opacity-80 transition" style="color: #7A2021;">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
            </svg>
            ← Kembali ke Riwayat Pesanan
        </a>

        <!-- Header -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-6" style="border: 2px solid #C99C8A;">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                <div>
                    <h1 class="text-4xl font-bold mb-2" style="color: #7A2021;">Status Pesanan</h1>
                    <p class="text-gray-600">Cek status pesanan Anda disini!</p>
                    <p class="mt-1" style="color: #C47A42; font-weight: 600;">#enakhalalberkah</p>
                </div>
                <div class="mt-4 md:mt-0 text-right">
                    <p class="text-sm font-medium" style="color: #C47A42;">Order ID</p>
                    <p class="text-3xl font-bold" style="color: #7A2021;">#<?= $order['id'] ?></p>
                </div>
            </div>
        </div>

        <!-- Success Alert -->
        <?php if ($success_msg): ?>
        <div class="border-l-4 p-4 rounded-lg mb-6 flex items-center" style="background: #E8F5E9; border-color: #388E3C;">
            <svg class="w-6 h-6 mr-3" style="color: #388E3C;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <p class="font-bold" style="color: #388E3C;">✓ <?= htmlspecialchars($success_msg) ?></p>
        </div>
        <?php endif; ?>

        <!-- Timeline Progress -->
        <div class="bg-white rounded-xl shadow-lg p-8 mb-6" style="border: 2px solid #C99C8A;">
            <h2 class="text-2xl font-bold mb-6 text-center" style="color: #7A2021;">Progress Pesanan</h2>
            
            <div class="timeline-container">
                <!-- Progress Line -->
                <div class="timeline-line"></div>
                <div class="timeline-progress" style="width: <?= (($status_step - 1) / 7) * 100 ?>%"></div>
                
                <!-- Steps -->
                <div class="grid grid-cols-4 md:grid-cols-8 gap-2">
                    <?php 
                    $steps = [
                        1 => ['label' => 'Belum Bayar', 'icon' => '1'],
                        2 => ['label' => 'Verif DP', 'icon' => $has_uploaded_dp ? '✓' : '2'],
                        3 => ['label' => 'Diproses', 'icon' => '3'],
                        4 => ['label' => 'Dikirim', 'icon' => '4'],
                        5 => ['label' => 'Pelunasan', 'icon' => '5'],
                        6 => ['label' => 'Verif Lunas', 'icon' => $has_uploaded_pelunasan ? '✓' : '6'],
                        7 => ['label' => 'Selesai', 'icon' => '7'],
                        8 => ['label' => 'Review', 'icon' => '8']
                    ];
                    
                    foreach ($steps as $step_num => $step_data):
                        $class = stepClass($step_num, $status_step);
                        // Override icon jika sudah upload bukti
                        if ($step_num == 2 && $has_uploaded_dp) {
                            $icon = '✓';
                        } elseif ($step_num == 6 && $has_uploaded_pelunasan) {
                            $icon = '✓';
                        } else {
                            $icon = stepIcon($step_num, $status_step);
                        }
                    ?>
                    <div class="timeline-step <?= $class ?>">
                        <div class="timeline-circle">
                            <?= $icon ?>
                        </div>
                        <p class="timeline-label"><?= $step_data['label'] ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Detail Pesanan -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Info Pesanan -->
                <div class="bg-white rounded-xl shadow-lg p-6" style="border: 2px solid #C99C8A;">
                    <h3 class="text-xl font-bold mb-4 flex items-center" style="color: #7A2021;">
                        <svg class="w-6 h-6 mr-2" style="color: #C47A42;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                        </svg>
                        Informasi Pesanan
                    </h3>
                    
                    <div class="space-y-3">
                        <div class="flex justify-between items-center py-3" style="border-bottom: 2px dashed #C99C8A;">
                            <span class="text-gray-600 font-medium">Nama Pemesan</span>
                            <span class="font-bold text-gray-800"><?= htmlspecialchars($order['nama_pemesan']) ?></span>
                        </div>
                        <div class="flex justify-between items-center py-3" style="border-bottom: 2px dashed #C99C8A;">
                            <span class="text-gray-600 font-medium">Pesanan</span>
                            <span class="font-bold text-gray-800"><?= htmlspecialchars($order['nama_pesanan']) ?></span>
                        </div>
                        <?php if ($order['detail_pesanan']): ?>
                        <div class="py-3" style="border-bottom: 2px dashed #C99C8A;">
                            <p class="text-gray-600 font-medium mb-2">Detail Pesanan</p>
                            <p class="text-sm text-gray-800 p-3 rounded-lg" style="background: #FEF5E7;"><?= nl2br(htmlspecialchars($order['detail_pesanan'])) ?></p>
                        </div>
                        <?php endif; ?>
                        <div class="flex justify-between items-center py-3" style="border-bottom: 2px dashed #C99C8A;">
                            <span class="text-gray-600 font-medium">Jumlah</span>
                            <span class="font-bold text-gray-800"><?= (int)$order['jumlah'] ?> porsi</span>
                        </div>
                        <div class="flex justify-between items-center py-3" style="border-bottom: 2px dashed #C99C8A;">
                            <span class="text-gray-600 font-medium">Harga per Porsi</span>
                            <span class="font-bold text-gray-800"><?= rupiah($order['harga']) ?></span>
                        </div>
                        <div class="flex justify-between items-center py-4 px-5 rounded-lg" style="background: linear-gradient(135deg, #FEF5E7, #F9E6B3);">
                            <span class="font-bold text-lg" style="color: #7A2021;">Total Harga</span>
                            <span class="font-bold text-3xl" style="color: #7A2021;"><?= rupiah($total_harga) ?></span>
                        </div>
                    </div>
                </div>

                <!-- Alamat Pengiriman -->
                <div class="bg-white rounded-xl shadow-lg p-6" style="border: 2px solid #C99C8A;">
                    <h3 class="text-xl font-bold mb-4 flex items-center" style="color: #7A2021;">
                        <svg class="w-6 h-6 mr-2" style="color: #C47A42;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                        Alamat Pengiriman
                    </h3>
                    <p class="text-gray-700 font-medium"><?= nl2br(htmlspecialchars($order['alamat'])) ?></p>
                    <div class="mt-4 pt-4" style="border-top: 2px dashed #C99C8A;">
                        <p class="text-sm text-gray-600 mb-1">Telepon: <span class="font-bold text-gray-800"><?= htmlspecialchars($order['telepon']) ?></span></p>
                        <p class="text-sm text-gray-600">Email: <span class="font-bold text-gray-800"><?= htmlspecialchars($order['email']) ?></span></p>
                    </div>
                </div>
            </div>

            <!-- Action Panel -->
            <div class="lg:col-span-1 space-y-6">
                <!-- Status Saat Ini -->
                <div class="rounded-xl shadow-lg p-6 text-white" style="background: linear-gradient(135deg, #7A2021, #5a1819);">
                    <h3 class="text-lg font-bold mb-3" style="color: #F9E6B3;">Status Saat Ini</h3>
                    <div class="flex items-center space-x-3">
                        <div class="w-14 h-14 bg-white rounded-full flex items-center justify-center text-3xl shadow-lg">
                            <?php 
                            $statusIcons = [
                                'belum_bayar' => '⏳',
                                'menunggu_verifikasi_dp' => '⏰',
                                'diproses' => '🔄',
                                'dikirim' => '🚚',
                                'menunggu_pelunasan' => '💰',
                                'menunggu_verifikasi_pelunasan' => '⏰',
                                'selesai' => '✅',
                                'review' => '⭐'
                            ];
                            echo $statusIcons[$order['status']] ?? '❓';
                            ?>
                        </div>
                        <div>
                            <p class="font-bold text-lg"><?= ucfirst(str_replace('_', ' ', $order['status'])) ?></p>
                            <p class="text-xs" style="color: #F9E6B3;">Step <?= $status_step ?> dari 8</p>
                        </div>
                    </div>
                </div>

                <!-- Informasi Rekening -->
                <?php if ($need_dp_upload || $need_lunas_upload): ?>
                <div class="bg-white rounded-xl shadow-lg p-6" style="border: 2px solid #C99C8A;">
                    <h3 class="text-lg font-bold mb-4 flex items-center" style="color: #7A2021;">
                        <svg class="w-5 h-5 mr-2" style="color: #C47A42;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                        </svg>
                        Informasi Pembayaran
                    </h3>
                    
                    <div class="space-y-2 mb-4 p-4 rounded-lg" style="background: #FEF5E7;">
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600 font-medium">Bank</span>
                            <span class="font-bold text-gray-800"><?= $bank ?></span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600 font-medium">No. Rekening</span>
                            <span class="font-bold" style="color: #7A2021;"><?= $no_rek ?></span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600 font-medium">Atas Nama</span>
                            <span class="font-bold text-gray-800"><?= $nama_rek ?></span>
                        </div>
                    </div>

                    <?php if ($need_dp_upload): ?>
                    <div class="border-2 rounded-lg p-3 mb-3" style="background: #FFF3E0; border-color: #F57C00;">
                        <p class="text-xs font-bold" style="color: #F57C00;">Bayar DP 30%</p>
                        <p class="text-lg font-bold" style="color: #E65100;"><?= rupiah($total_harga * 0.3) ?></p>
                    </div>
                    <?php endif; ?>

                    <?php if ($need_lunas_upload): ?>
                    <div class="border-2 rounded-lg p-3 mb-3" style="background: #E3F2FD; border-color: #1976D2;">
                        <p class="text-xs font-bold" style="color: #1976D2;">Pelunasan 70%</p>
                        <p class="text-lg font-bold" style="color: #0D47A1;"><?= rupiah($total_harga * 0.7) ?></p>
                    </div>
                    <?php endif; ?>

                    <!-- Upload Form -->
                    <?php if ($need_dp_upload && !$has_uploaded_dp): ?>
                    <form action="upload_bukti.php" method="POST" enctype="multipart/form-data" class="space-y-3">
                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                        <input type="hidden" name="jenis" value="DP">
                        
                        <div>
                            <label class="block text-sm font-bold mb-2" style="color: #7A2021;">Upload Bukti DP *</label>
                            <input type="file" name="bukti" required accept="image/*"
                                   class="w-full text-sm border-2 rounded-lg p-2 outline-none"
                                   style="border-color: #C99C8A;">
                        </div>
                        
                        <textarea name="deskripsi" rows="2" placeholder="Keterangan (opsional)"
                                  class="w-full text-sm border-2 rounded-lg p-2 outline-none"
                                  style="border-color: #C99C8A;"></textarea>
                        
                        <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3 rounded-lg transition shadow-lg">
                            Upload Bukti DP
                        </button>
                    </form>
                    <?php elseif ($need_dp_upload && $has_uploaded_dp): ?>
                    <div class="border-2 rounded-lg p-4 text-center" style="background: #E8F5E9; border-color: #388E3C;">
                        <p class="font-bold" style="color: #388E3C;">✓ Bukti DP sudah diupload</p>
                        <p class="text-xs mt-1" style="color: #2E7D32;">Menunggu verifikasi admin</p>
                    </div>
                    <?php endif; ?>

                    <?php if ($need_lunas_upload && !$has_uploaded_pelunasan): ?>
                    <form action="upload_bukti.php" method="POST" enctype="multipart/form-data" class="space-y-3">
                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                        <input type="hidden" name="jenis" value="PELUNASAN">
                        
                        <div>
                            <label class="block text-sm font-bold mb-2" style="color: #7A2021;">Upload Bukti Pelunasan *</label>
                            <input type="file" name="bukti" required accept="image/*"
                                   class="w-full text-sm border-2 rounded-lg p-2 outline-none"
                                   style="border-color: #C99C8A;">
                        </div>
                        
                        <textarea name="deskripsi" rows="2" placeholder="Keterangan (opsional)"
                                  class="w-full text-sm border-2 rounded-lg p-2 outline-none"
                                  style="border-color: #C99C8A;"></textarea>
                        
                        <button type="submit" class="w-full text-white font-bold py-3 rounded-lg transition shadow-lg"
                                style="background: linear-gradient(135deg, #7A2021, #5a1819);">
                            Upload Bukti Pelunasan
                        </button>
                    </form>
                    <?php elseif ($need_lunas_upload && $has_uploaded_pelunasan): ?>
                    <div class="border-2 rounded-lg p-4 text-center" style="background: #E8F5E9; border-color: #388E3C;">
                        <p class="font-bold" style="color: #388E3C;">✓ Bukti Pelunasan sudah diupload</p>
                        <p class="text-xs mt-1" style="color: #2E7D32;">Menunggu verifikasi admin</p>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Status Info -->
                <?php if ($need_dp_verify): ?>
                <div class="border-l-4 p-4 rounded-lg" style="background: #FFF3E0; border-color: #F57C00;">
                    <p class="text-sm font-bold" style="color: #E65100;">Menunggu Verifikasi</p>
                    <p class="text-xs mt-1" style="color: #F57C00;">Bukti DP Anda sedang diverifikasi oleh admin. Mohon tunggu.</p>
                </div>
                <?php endif; ?>

                <?php if ($need_lunas_verify): ?>
                <div class="border-l-4 p-4 rounded-lg" style="background: #E3F2FD; border-color: #1976D2;">
                    <p class="text-sm font-bold" style="color: #0D47A1;">Menunggu Verifikasi</p>
                    <p class="text-xs mt-1" style="color: #1976D2;">Bukti pelunasan Anda sedang diverifikasi oleh admin.</p>
                </div>
                <?php endif; ?>

                <?php if ($status_step >= 7): ?>
                <div class="border-l-4 p-4 rounded-lg" style="background: #E8F5E9; border-color: #388E3C;">
                    <p class="text-sm font-bold" style="color: #2E7D32;">✅ Pesanan Selesai</p>
                    <p class="text-xs mt-1" style="color: #388E3C;">Terima kasih telah mempercayai Aroha Catering!</p>
                </div>
                <?php endif; ?>

                <!-- Quick Action Buttons -->
                <div class="bg-white rounded-xl shadow-lg p-6 space-y-3" style="border: 2px solid #C99C8A;">
                    <h3 class="text-lg font-bold mb-4" style="color: #7A2021;">Quick Actions</h3>
                    
                    <a href="form_pemesanan.php?reorder=<?= $order['id'] ?>" 
                       class="flex items-center justify-center space-x-2 text-white px-4 py-3 rounded-lg transition transform hover:scale-105 shadow-lg font-bold"
                       style="background: linear-gradient(135deg, #C47A42, #F9E6B3); color: #7A2021;">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                        </svg>
                        <span>Pesan Lagi</span>
                    </a>
                    
                    <a href="riwayat_pemesanan.php" 
                       class="flex items-center justify-center space-x-2 px-4 py-3 rounded-lg transition font-bold"
                       style="background: #F9E6B3; color: #7A2021;">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                        </svg>
                        <span>Lihat Semua Pesanan</span>
                    </a>
                </div>

                <!-- Contact Support -->
                <div class="rounded-lg p-4" style="background: #FEF5E7; border: 2px solid #F9E6B3;">
                    <p class="text-sm font-bold mb-3" style="color: #7A2021;">Butuh bantuan?</p>
                    <a href="https://wa.me/6287859889780?text=Halo, saya butuh bantuan untuk order %23<?= $order['id'] ?>" 
                       target="_blank"
                       class="flex items-center justify-center space-x-2 bg-green-500 hover:bg-green-600 text-white px-4 py-3 rounded-lg transition shadow-lg font-bold">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                        </svg>
                        <span>Hubungi Admin</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- ===== MODAL LOGOUT (BARU) ===== -->
    <div id="logoutModal" class="fixed inset-0 hidden z-[999]">
        <div id="logoutOverlay" class="absolute inset-0 bg-black bg-opacity-60 modal-fade-in"></div>

        <div class="relative flex items-center justify-center min-h-screen px-4">
            <div class="w-full max-w-md rounded-2xl shadow-2xl border modal-scale-in"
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
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <div class="px-6 py-5">
                    <p class="text-sm text-white leading-relaxed">
                        Kamu akan keluar dari akun dan harus login lagi untuk melanjutkan.
                    </p>
                    <div class="mt-3 p-3 rounded-xl"
                         style="background: rgba(0,0,0,0.18); border: 1px solid rgba(249, 230, 179, 0.18);">
                        <p class="text-xs" style="color: rgba(249, 230, 179, 0.92);">
                            Pastikan semua proses pembayaran/upload sudah selesai sebelum logout.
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
            document.body.style.overflow = '';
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
    </script>
</body>
</html>
