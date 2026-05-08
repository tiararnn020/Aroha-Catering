<?php
require_once 'config.php';

// Cek apakah ada parameter reorder (untuk copy pesanan lama)
$reorder_data = null;
if (isset($_GET['reorder']) && isUserLoggedIn()) {
    $order_id = (int)$_GET['reorder'];
    $user_email = getUserEmail();
    
    $stmt = $conn->prepare("SELECT * FROM pemesanan_user WHERE id = ? AND email = ? LIMIT 1");
    $stmt->bind_param("is", $order_id, $user_email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $reorder_data = $result->fetch_assoc();
    }
    $stmt->close();
}

// Auto-fill data user jika sudah login
$user_data = null;
if (isUserLoggedIn()) {
    $user_id = getUserId();
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user_data = $result->fetch_assoc();
    }
    $stmt->close();
}

// ===== AMBIL PRODUK DARI DATABASE =====
$produk_list = [];
$stmt = $conn->prepare("SELECT * FROM produk WHERE status = 'Publish' ORDER BY nama ASC");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $produk_list[] = $row;
}
$stmt->close();

// Proses POST dari form (AJAX atau regular)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    try {
        $nama_pemesan = trim($_POST['nama_pemesan'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telepon = trim($_POST['telepon'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');
        $produk_id = (int)($_POST['produk_id'] ?? 0);
        $detail_pesanan = trim($_POST['detail_pesanan'] ?? '');
        $jumlah = (int)($_POST['jumlah'] ?? 0);
        $tanggal_acara = trim($_POST['tanggal_acara'] ?? '');
        
        if ($nama_pemesan === '' || $email === '' || $telepon === '' || $alamat === '' || $produk_id <= 0 || $jumlah <= 0) {
            http_response_code(400);
            echo json_encode(["status" => "ERR", "message" => "Data belum lengkap / tidak valid"]);
            exit;
        }
        
        // Ambil data produk dari database
        $stmt = $conn->prepare("SELECT * FROM produk WHERE id = ? AND status = 'Publish' LIMIT 1");
        $stmt->bind_param("i", $produk_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 0) {
            http_response_code(400);
            echo json_encode(["status" => "ERR", "message" => "Produk tidak tersedia atau tidak ditemukan"]);
            exit;
        }
        
        $produk = $result->fetch_assoc();
        $stmt->close();
        
        $nama_pesanan = $produk['nama'];
        
        // Gunakan harga diskon jika ada
        if (!empty($produk['harga_diskon']) && $produk['harga_diskon'] > 0) {
            $harga = (float)$produk['harga_diskon'];
        } else {
            $harga = (float)$produk['harga'];
        }
        
        // Cek minimal order
        if (isset($produk['minimal_order']) && $jumlah < $produk['minimal_order']) {
            http_response_code(400);
            echo json_encode(["status" => "ERR", "message" => "Minimal order: " . $produk['minimal_order'] . " porsi"]);
            exit;
        }
        
        // Cek stok jika ada
        if (isset($produk['stok']) && $produk['stok'] > 0 && $jumlah > $produk['stok']) {
            http_response_code(400);
            echo json_encode(["status" => "ERR", "message" => "Stok tidak mencukupi. Stok tersedia: " . $produk['stok']]);
            exit;
        }
        
        $status = "belum_bayar";
        $user_id = isUserLoggedIn() ? getUserId() : null;
        
        $sql = "INSERT INTO pemesanan_user (user_id, nama_pemesan, email, telepon, alamat, nama_pesanan, detail_pesanan, jumlah, harga, status, tanggal_pesan, tanggal_acara, produk_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?)";
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
            http_response_code(500);
            echo json_encode(["status" => "ERR", "message" => "Prepare gagal: " . $conn->error]);
            exit;
        }
        
        $stmt->bind_param("isssssidsssi", $user_id, $nama_pemesan, $email, $telepon, $alamat, $nama_pesanan, $detail_pesanan, $jumlah, $harga, $status, $tanggal_acara, $produk_id);
        
        if (!$stmt->execute()) {
            http_response_code(500);
            echo json_encode(["status" => "ERR", "message" => "Execute gagal: " . $stmt->error]);
            exit;
        }
        
        $order_id = $stmt->insert_id;
        $stmt->close();
        
        // Update stok produk (kurangi stok) jika stok > 0
        if (isset($produk['stok']) && $produk['stok'] > 0) {
            $new_stok = $produk['stok'] - $jumlah;
            $stmt_update = $conn->prepare("UPDATE produk SET stok = ? WHERE id = ?");
            $stmt_update->bind_param("ii", $new_stok, $produk_id);
            $stmt_update->execute();
            $stmt_update->close();
        }
        
        // Auto-create user jika belum ada
        $stmt_check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt_check->bind_param("s", $email);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        
        if ($result_check->num_rows == 0) {
            $password_default = password_hash($telepon, PASSWORD_DEFAULT);
            $stmt_create = $conn->prepare("INSERT INTO users (nama, email, telepon, password, alamat, tanggal_daftar) VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt_create->bind_param("sssss", $nama_pemesan, $email, $telepon, $password_default, $alamat);
            $stmt_create->execute();
            $stmt_create->close();
        }
        $stmt_check->close();
        
        // WhatsApp link
        $no_wa = "6287859889780";
        $total = $harga * $jumlah;
        $msg = "Halo Admin Aroha Catering, saya sudah kirim pesanan:\n\n" .
               "ID Pesanan: #$order_id\n" .
               "Nama: $nama_pemesan\n" .
               "Email: $email\n" .
               "Telepon: $telepon\n" .
               "Alamat: $alamat\n" .
               "Pesanan: $nama_pesanan\n" .
               "Detail: $detail_pesanan\n" .
               "Jumlah: $jumlah porsi\n" .
               "Harga: Rp" . number_format($harga, 0, ',', '.') . "\n" .
               "Total: Rp" . number_format($total, 0, ',', '.') . "\n" .
               ($tanggal_acara ? "Tanggal Acara: $tanggal_acara\n" : "");
        
        $wa_link = "https://wa.me/$no_wa?text=" . urlencode($msg);
        
        echo json_encode([
            "status" => "OK",
            "order_id" => $order_id,
            "wa_link" => $wa_link,
            "is_logged_in" => isUserLoggedIn()
        ]);
        exit;
        
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(["status" => "ERR", "message" => "Server error: " . $e->getMessage()]);
        exit;
    }
}

// Nilai default untuk form
$default_nama = $reorder_data['nama_pemesan'] ?? ($user_data['nama'] ?? '');
$default_email = $reorder_data['email'] ?? ($user_data['email'] ?? '');
$default_telepon = $reorder_data['telepon'] ?? ($user_data['telepon'] ?? '');
$default_alamat = $reorder_data['alamat'] ?? ($user_data['alamat'] ?? '');
$default_produk_id = $reorder_data['produk_id'] ?? 0;
$default_detail = $reorder_data['detail_pesanan'] ?? '';
$default_jumlah = $reorder_data['jumlah'] ?? 1;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Pemesanan - Aroha Catering</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #FEF5E7 0%, #FFFFFF 100%);
        }
        
        .logo-header { height: 52px; }
        
        .form-card {
            border: 3px solid #C99C8A;
            box-shadow: 0 20px 60px rgba(122, 32, 33, 0.15);
        }
        
        .input-maroon:focus {
            border-color: #7A2021 !important;
            box-shadow: 0 0 0 3px rgba(122, 32, 33, 0.1) !important;
        }
        
        .produk-card {
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .produk-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(122, 32, 33, 0.2);
        }
        
        .produk-card.selected {
            border-color: #7A2021 !important;
            background: #FEF5E7;
        }
        
        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
    </style>
</head>
<body class="min-h-screen">
    <!-- Navbar dengan Logo -->
    <?php if (isUserLoggedIn()): ?>
    <nav class="bg-white shadow-lg sticky top-0 z-40" style="border-bottom: 3px solid #C99C8A;">
        <div class="container mx-auto px-4 py-3">
            <div class="flex justify-between items-center">
                <a href="index.php" class="flex items-center">
                    <img src="logo.png" alt="Aroha Catering" class="logo-header">
                </a>
                
                <div class="hidden md:flex items-center space-x-6">
                    <span class="text-gray-700">Halo, <strong style="color: #7A2021;"><?= htmlspecialchars(getUserName()) ?></strong></span>
                    
                    <a href="riwayat_pemesanan.php" class="font-semibold px-4 py-2 rounded-lg transition hover:bg-opacity-90" style="background: #F9E6B3; color: #7A2021;">
                        Riwayat
                    </a>
                    
                    <a href="form_pemesanan.php" class="font-bold px-4 py-2 rounded-lg transition" style="background: linear-gradient(135deg, #7A2021, #5a1819); color: white;">
                        Pesan
                    </a>
                    
                    <a href="index.php" class="font-semibold hover:opacity-80 transition" style="color: #C47A42;">
                        Beranda
                    </a>
                    
                    <a href="logout.php" onclick="return confirm('Yakin ingin logout?')" class="bg-red-600 hover:bg-red-700 text-white font-semibold px-4 py-2 rounded-lg transition">
                        Logout
                    </a>
                </div>
                
                <button id="mobile-menu-btn" class="md:hidden text-gray-700">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>
            </div>
            
            <div id="mobile-menu" class="hidden md:hidden mt-4 space-y-3 pb-4">
                <a href="riwayat_pemesanan.php" class="block text-center font-semibold px-4 py-2 rounded-lg" style="background: #F9E6B3; color: #7A2021;">
                    Riwayat
                </a>
                <a href="form_pemesanan.php" class="block text-center font-bold px-4 py-2 rounded-lg" style="background: linear-gradient(135deg, #7A2021, #5a1819); color: white;">
                    Pesan
                </a>
                <a href="index.php" class="block text-center font-semibold px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-lg">
                    Beranda
                </a>
                <a href="logout.php" onclick="return confirm('Yakin ingin logout?')" class="block text-center bg-red-600 text-white font-semibold px-4 py-2 rounded-lg">
                    Logout
                </a>
            </div>
        </div>
    </nav>
    <?php else: ?>
    <nav class="bg-white shadow-lg" style="border-bottom: 3px solid #C99C8A;">
        <div class="container mx-auto px-4 py-3">
            <div class="flex justify-between items-center">
                <a href="index.php" class="flex items-center">
                    <img src="logo.png" alt="Aroha Catering" class="logo-header">
                </a>
                <div class="hidden md:flex space-x-4">
                    <a href="index.php" class="font-semibold hover:opacity-80" style="color: #7A2021;">Beranda</a>
                    <a href="menu.php" class="font-semibold hover:opacity-80" style="color: #C47A42;">Menu</a>
                    <a href="tentang_kami.php" class="font-semibold hover:opacity-80" style="color: #C47A42;">Tentang Kami</a>
                    <a href="register.php" class="font-bold px-4 py-2 rounded-lg" style="background: #F9E6B3; color: #7A2021;">Daftar</a>
                    <a href="login.php" class="text-white font-bold px-4 py-2 rounded-lg" style="background: linear-gradient(135deg, #7A2021, #5a1819);">Login</a>
                </div>
            </div>
        </div>
    </nav>
    <?php endif; ?>

    <!-- Main Content -->
    <div class="container mx-auto px-4 py-12">
        <div class="max-w-5xl mx-auto">
            <!-- Header -->
            <div class="text-center mb-8">
                <h1 class="text-5xl font-bold mb-3" style="color: #7A2021;">
                    <?= $reorder_data ? 'Pesan Lagi' : 'Form Pemesanan' ?>
                </h1>
                <p class="text-gray-600 text-lg">
                    <?= $reorder_data ? 'Pesan ulang dengan data sebelumnya (bisa diubah)' : 'Pilih produk yang tersedia dan lengkapi data pemesanan.' ?>
                </p>
                <p class="mt-2" style="color: #C47A42; font-weight: 600;">#enakhalalberkah</p>
            </div>

            <?php if ($reorder_data): ?>
            <div class="border-l-4 p-4 rounded mb-6" style="background: #E3F2FD; border-color: #1976D2;">
                <div class="flex items-center">
                    <svg class="w-6 h-6 mr-3" style="color: #1976D2;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div>
                        <p class="font-bold" style="color: #1976D2;">Pesan Lagi dari Order #<?= $reorder_data['id'] ?></p>
                        <p class="text-sm text-gray-700">Data sudah diisi otomatis, Anda bisa mengubahnya sebelum submit</p>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Alert -->
            <div id="alert" class="hidden mb-6"></div>

            <!-- Pilih Produk Section -->
            <div class="form-card bg-white rounded-2xl p-8 mb-6">
                <h2 class="text-2xl font-bold mb-4" style="color: #7A2021;">Pilih Produk</h2>
                
                <?php if (count($produk_list) > 0): ?>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <?php foreach ($produk_list as $produk): 
                        $harga_tampil = (!empty($produk['harga_diskon']) && $produk['harga_diskon'] > 0) ? $produk['harga_diskon'] : $produk['harga'];
                    ?>
                    <div class="produk-card border-2 rounded-xl p-4 <?= ($default_produk_id == $produk['id']) ? 'selected' : '' ?>" 
                         style="border-color: #C99C8A;"
                         data-produk-id="<?= $produk['id'] ?>"
                         data-produk-nama="<?= htmlspecialchars($produk['nama']) ?>"
                         data-produk-harga="<?= $harga_tampil ?>"
                         data-produk-stok="<?= $produk['stok'] ?? 0 ?>"
                         data-produk-minimal="<?= $produk['minimal_order'] ?? 1 ?>"
                         onclick="selectProduk(this)">
                        
                        <?php if (!empty($produk['gambar'])): ?>
                        <img src="uploads/<?= htmlspecialchars($produk['gambar']) ?>" 
                             alt="<?= htmlspecialchars($produk['nama']) ?>"
                             class="w-full h-40 object-cover rounded-lg mb-3">
                        <?php else: ?>
                        <div class="w-full h-40 flex items-center justify-center rounded-lg mb-3" style="background: #FEF5E7;">
                            <span class="text-5xl"></span>
                        </div>
                        <?php endif; ?>
                        
                        <h3 class="font-bold text-lg mb-2" style="color: #7A2021;">
                            <?= htmlspecialchars($produk['nama']) ?>
                        </h3>
                        
                        <p class="text-sm text-gray-600 mb-3 line-clamp-2">
                            <?= htmlspecialchars($produk['deskripsi'] ?? 'Produk berkualitas dari Aroha Catering') ?>
                        </p>
                        
                        <div class="space-y-2">
                            <div class="flex justify-between items-center">
                                <?php if (!empty($produk['harga_diskon']) && $produk['harga_diskon'] > 0 && $produk['harga_diskon'] < $produk['harga']): ?>
                                <div>
                                    <span class="text-sm line-through text-gray-400">
                                        Rp <?= number_format($produk['harga'], 0, ',', '.') ?>
                                    </span>
                                    <span class="block text-xl font-bold" style="color: #7A2021;">
                                        Rp <?= number_format($produk['harga_diskon'], 0, ',', '.') ?>
                                    </span>
                                </div>
                                <span class="text-xs px-2 py-1 rounded-full font-bold" style="background: #E8F5E9; color: #388E3C;">
                                    DISKON!
                                </span>
                                <?php else: ?>
                                <span class="text-xl font-bold" style="color: #7A2021;">
                                    Rp <?= number_format($produk['harga'], 0, ',', '.') ?>
                                </span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="flex justify-between items-center text-xs">
                                <?php if (isset($produk['stok']) && $produk['stok'] > 0): ?>
                                <span class="px-2 py-1 rounded-full" style="background: #E8F5E9; color: #388E3C;">
                                     Stok: <?= $produk['stok'] ?>
                                </span>
                                <?php endif; ?>
                                
                                <?php if (isset($produk['minimal_order']) && $produk['minimal_order'] > 1): ?>
                                <span class="px-2 py-1 rounded-full" style="background: #FFF3E0; color: #F57C00;">
                                    Min: <?= $produk['minimal_order'] ?>
                                </span>
                                <?php endif; ?>
                            </div>
                            
                            <?php if (!empty($produk['kategori'])): ?>
                            <div class="text-xs" style="color: #C47A42;">
                                 <?= htmlspecialchars($produk['kategori']) ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="text-center py-12">
                    <div class="text-6xl mb-4"></div>
                    <p class="text-gray-500 text-lg font-semibold">Belum ada produk tersedia.</p>
                    <p class="text-gray-400 text-sm mt-2">Silahkan hubungi admin untuk informasi lebih lanjut.</p>
                    <a href="https://wa.me/6287859889780" target="_blank" 
                       class="inline-block mt-4 bg-green-500 hover:bg-green-600 text-white font-bold px-6 py-3 rounded-lg transition">
                        📱 Hubungi Admin
                    </a>
                </div>
                <?php endif; ?>
            </div>

            <!-- Form Pemesanan -->
            <div class="form-card bg-white rounded-2xl p-8">
                <form id="formPemesanan" class="space-y-6">
                    <input type="hidden" name="produk_id" id="selectedProdukId" value="<?= $default_produk_id ?>">
                    
                    <!-- Produk Terpilih -->
                    <div id="selectedProdukInfo" class="<?= $default_produk_id > 0 ? '' : 'hidden' ?> p-4 rounded-lg border-2" style="background: #FEF5E7; border-color: #F9E6B3;">
                        <p class="text-sm font-bold mb-1" style="color: #C47A42;">Produk Terpilih:</p>
                        <p class="text-lg font-bold" style="color: #7A2021;" id="selectedProdukNama">-</p>
                        <p class="text-sm" style="color: #C47A42;">Harga: <span id="selectedProdukHarga" class="font-bold">Rp 0</span> / porsi</p>
                    </div>

                    <!-- Data Pemesan -->
                    <div class="pb-6" style="border-bottom: 2px dashed #C99C8A;">
                        <h2 class="text-2xl font-bold mb-4" style="color: #7A2021;">Data Pemesan</h2>
                        
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-bold mb-2" style="color: #7A2021;">Nama Lengkap *</label>
                                <input type="text" name="nama_pemesan" required
                                       value="<?= htmlspecialchars($default_nama) ?>"
                                       class="input-maroon w-full px-4 py-3 border-2 rounded-lg outline-none transition"
                                       style="border-color: #C99C8A;"
                                       placeholder="Masukkan nama lengkap">
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-bold mb-2" style="color: #7A2021;">Email *</label>
                                    <input type="email" name="email" required
                                           value="<?= htmlspecialchars($default_email) ?>"
                                           class="input-maroon w-full px-4 py-3 border-2 rounded-lg outline-none transition"
                                           style="border-color: #C99C8A;"
                                           placeholder="email@contoh.com">
                                </div>
                                <div>
                                    <label class="block text-sm font-bold mb-2" style="color: #7A2021;">Nomor Telepon *</label>
                                    <input type="tel" name="telepon" required
                                           value="<?= htmlspecialchars($default_telepon) ?>"
                                           class="input-maroon w-full px-4 py-3 border-2 rounded-lg outline-none transition"
                                           style="border-color: #C99C8A;"
                                           placeholder="08xxxxxxxxxx">
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-bold mb-2" style="color: #7A2021;">Alamat Lengkap *</label>
                                <textarea name="alamat" required rows="3"
                                          class="input-maroon w-full px-4 py-3 border-2 rounded-lg outline-none transition"
                                          style="border-color: #C99C8A;"
                                          placeholder="Masukkan alamat lengkap untuk pengiriman"><?= htmlspecialchars($default_alamat) ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Detail Pesanan -->
                    <div class="pb-6" style="border-bottom: 2px dashed #C99C8A;">
                        <h2 class="text-2xl font-bold mb-4" style="color: #7A2021;">Detail Pesanan</h2>
                        
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-bold mb-2" style="color: #7A2021;">Tanggal Acara (Opsional)</label>
                                <input type="date" name="tanggal_acara"
                                       class="input-maroon w-full px-4 py-3 border-2 rounded-lg outline-none transition"
                                       style="border-color: #C99C8A;"
                                       min="<?= date('Y-m-d', strtotime('+2 days')) ?>">
                            </div>

                            <div>
                                <label class="block text-sm font-bold mb-2" style="color: #7A2021;">Detail / Catatan Pesanan</label>
                                <textarea name="detail_pesanan" rows="3"
                                          class="input-maroon w-full px-4 py-3 border-2 rounded-lg outline-none transition"
                                          style="border-color: #C99C8A;"
                                          placeholder="Contoh: Untuk acara pernikahan tanggal 20 Januari, kirim pukul 10.00 WIB"><?= htmlspecialchars($default_detail) ?></textarea>
                            </div>

                            <div>
                                <label class="block text-sm font-bold mb-2" style="color: #7A2021;">Jumlah Porsi *</label>
                                <input type="number" name="jumlah" id="inputJumlah" required min="1" value="<?= $default_jumlah ?>"
                                       class="input-maroon w-full px-4 py-3 border-2 rounded-lg outline-none transition"
                                       style="border-color: #C99C8A;">
                                <p id="stokInfo" class="text-xs mt-1" style="color: #C47A42;"></p>
                            </div>

                            <!-- Total Preview -->
                            <div class="rounded-lg p-5 border-2" style="background: #FEF5E7; border-color: #F9E6B3;">
                                <div class="flex justify-between items-center">
                                    <span class="font-bold text-lg" style="color: #7A2021;">Estimasi Total:</span>
                                    <span id="totalPreview" class="text-3xl font-bold" style="color: #7A2021;">Rp 0</span>
                                </div>
                            </div>

                            <div class="border-2 rounded-lg p-4" style="background: #E3F2FD; border-color: #1976D2;">
                                <p class="text-sm font-semibold" style="color: #1976D2;">
                                    <strong>Catatan:</strong> Setelah submit, Anda akan diarahkan ke WhatsApp untuk konfirmasi pesanan kepada admin.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Buttons -->
                    <div class="flex space-x-4">
                        <button type="submit" id="btnSubmit"
                                class="flex-1 text-white font-bold py-4 rounded-lg transition transform hover:scale-105 shadow-lg"
                                style="background: linear-gradient(135deg, #7A2021, #5a1819);">
                             Kirim Pesanan
                        </button>
                        <a href="<?= isUserLoggedIn() ? 'riwayat_pemesanan.php' : 'index.php' ?>"
                           class="flex-1 bg-gray-500 hover:bg-gray-600 text-white font-bold py-4 rounded-lg transition text-center">
                            ← Batal
                        </a>
                    </div>
                </form>
            </div>

            <!-- Info Tambahan -->
            <div class="mt-8 text-center p-4 rounded-lg" style="background: #FEF5E7; border: 2px solid #F9E6B3;">
                <p class="text-sm font-semibold" style="color: #7A2021;">
                    Butuh bantuan? Hubungi kami di 
                    <a href="https://wa.me/6287859889780" class="font-bold hover:underline" style="color: #C47A42;">087859889780</a>
                </p>
            </div>
        </div>
    </div>

    <!-- Modal Success -->
    <div id="modalSuccess" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-8 transform transition-all border-4" style="border-color: #C99C8A;">
            <div class="text-center">
                <div class="mx-auto flex items-center justify-center h-24 w-24 rounded-full mb-4" style="background: linear-gradient(135deg, #388E3C, #66BB6A);">
                    <svg class="h-14 w-14 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                    </svg>
                </div>
                <h3 class="text-3xl font-bold mb-3" style="color: #7A2021;">Pesanan Berhasil!</h3>
                <p class="text-gray-600 mb-6">Pesanan Anda telah dikirim. Anda akan diarahkan ke WhatsApp untuk konfirmasi.</p>
                
                <div class="space-y-3">
                    <button id="btnWhatsApp" class="w-full bg-green-500 hover:bg-green-600 text-white font-bold py-3 rounded-lg transition shadow-lg">
                        Lanjut ke WhatsApp
                    </button>
                    
                    <?php if (isUserLoggedIn()): ?>
                    <div class="grid grid-cols-2 gap-3">
                        <button onclick="window.location.href='riwayat_pemesanan.php'" class="font-bold py-2 rounded-lg transition text-sm text-white shadow-lg"
                                style="background: linear-gradient(135deg, #C47A42, #F9E6B3); color: #7A2021;">
                            Lihat Riwayat
                        </button>
                        <button onclick="pesanLagi()" class="font-bold py-2 rounded-lg transition text-sm shadow-lg"
                                style="background: #F9E6B3; color: #7A2021;">
                            Pesan Lagi
                        </button>
                    </div>
                    <?php else: ?>
                    <button onclick="window.location.href='index.php'" class="w-full bg-gray-500 hover:bg-gray-600 text-white font-bold py-3 rounded-lg transition shadow-lg">
                        Kembali ke Beranda
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Toggle mobile menu
        document.getElementById('mobile-menu-btn')?.addEventListener('click', function() {
            document.getElementById('mobile-menu').classList.toggle('hidden');
        });

        let waLink = '';
        let selectedProdukData = {
            id: <?= $default_produk_id ?>,
            nama: '',
            harga: 0,
            stok: 0,
            minimal: 1
        };

        // Fungsi select produk
        function selectProduk(element) {
            // Remove selected class from all
            document.querySelectorAll('.produk-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            // Add selected class to clicked
            element.classList.add('selected');
            
            // Get data
            selectedProdukData.id = parseInt(element.getAttribute('data-produk-id'));
            selectedProdukData.nama = element.getAttribute('data-produk-nama');
            selectedProdukData.harga = parseFloat(element.getAttribute('data-produk-harga'));
            selectedProdukData.stok = parseInt(element.getAttribute('data-produk-stok'));
            selectedProdukData.minimal = parseInt(element.getAttribute('data-produk-minimal'));
            
            // Update form
            document.getElementById('selectedProdukId').value = selectedProdukData.id;
            document.getElementById('selectedProdukNama').textContent = selectedProdukData.nama;
            document.getElementById('selectedProdukHarga').textContent = 'Rp ' + selectedProdukData.harga.toLocaleString('id-ID');
            
            // Show selected info
            document.getElementById('selectedProdukInfo').classList.remove('hidden');
            
            // Update minimal order
            document.getElementById('inputJumlah').min = selectedProdukData.minimal;
            
            // Update stok info
            let stokInfoText = '';
            if (selectedProdukData.stok > 0) {
                stokInfoText = 'Stok tersedia: ' + selectedProdukData.stok + ' porsi';
                document.getElementById('inputJumlah').max = selectedProdukData.stok;
            } else {
                stokInfoText = 'Stok tersedia (unlimited)';
                document.getElementById('inputJumlah').removeAttribute('max');
            }
            
            if (selectedProdukData.minimal > 1) {
                stokInfoText += ' | Min. Order: ' + selectedProdukData.minimal + ' porsi';
            }
            
            document.getElementById('stokInfo').textContent = stokInfoText;
            
            // Update jumlah ke minimal jika kurang
            if (parseInt(document.getElementById('inputJumlah').value) < selectedProdukData.minimal) {
                document.getElementById('inputJumlah').value = selectedProdukData.minimal;
            }
            
            // Update total
            updateTotal();
            
            // Scroll to form
            document.getElementById('formPemesanan').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        // Update total saat jumlah berubah
        document.getElementById('inputJumlah').addEventListener('input', updateTotal);

        function updateTotal() {
            const jumlah = parseInt(document.getElementById('inputJumlah').value) || 0;
            const harga = selectedProdukData.harga || 0;
            const total = jumlah * harga;
            document.getElementById('totalPreview').textContent = 'Rp ' + total.toLocaleString('id-ID');
        }

        // Handle form submission
        document.getElementById('formPemesanan').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            // Validasi produk sudah dipilih
            if (selectedProdukData.id === 0) {
                alert('⚠️ Silahkan pilih produk terlebih dahulu!');
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }
            
            // Validasi minimal order
            const jumlah = parseInt(document.getElementById('inputJumlah').value);
            if (jumlah < selectedProdukData.minimal) {
                alert('⚠️ Minimal order untuk produk ini adalah ' + selectedProdukData.minimal + ' porsi!');
                return;
            }
            
            // Validasi stok
            if (selectedProdukData.stok > 0 && jumlah > selectedProdukData.stok) {
                alert('⚠️ Stok tidak mencukupi! Stok tersedia: ' + selectedProdukData.stok + ' porsi');
                return;
            }
            
            const btnSubmit = document.getElementById('btnSubmit');
            const alertDiv = document.getElementById('alert');
            
            // Disable button
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = 'Mengirim...';
            
            const formData = new FormData(this);
            
            try {
                const response = await fetch('form_pemesanan.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.status === 'OK') {
                    // Success
                    waLink = result.wa_link;
                    
                    // Show modal
                    document.getElementById('modalSuccess').classList.remove('hidden');
                    
                } else {
                    // Error
                    alertDiv.className = 'border-l-4 px-4 py-3 rounded-lg';
                    alertDiv.style.background = '#fee';
                    alertDiv.style.borderColor = '#7A2021';
                    alertDiv.style.color = '#7A2021';
                    alertDiv.innerHTML = '<strong>✗ ' + result.message + '</strong>';
                    alertDiv.classList.remove('hidden');
                    
                    btnSubmit.disabled = false;
                    btnSubmit.innerHTML = '🛒 Kirim Pesanan';
                    
                    // Scroll to alert
                    alertDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            } catch (error) {
                alertDiv.className = 'border-l-4 px-4 py-3 rounded-lg';
                alertDiv.style.background = '#fee';
                alertDiv.style.borderColor = '#7A2021';
                alertDiv.style.color = '#7A2021';
                alertDiv.innerHTML = '<strong>✗ Terjadi kesalahan: ' + error.message + '</strong>';
                alertDiv.classList.remove('hidden');
                
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = 'Kirim Pesanan';
            }
        });

        // WhatsApp button di modal
        document.getElementById('btnWhatsApp').addEventListener('click', function() {
            window.location.href = waLink;
        });

        // Fungsi pesan lagi
        function pesanLagi() {
            document.getElementById('modalSuccess').classList.add('hidden');
            document.getElementById('formPemesanan').reset();
            document.getElementById('btnSubmit').disabled = false;
            document.getElementById('btnSubmit').innerHTML = 'Kirim Pesanan';
            
            // Reset selected produk
            selectedProdukData = { id: 0, nama: '', harga: 0, stok: 0, minimal: 1 };
            document.querySelectorAll('.produk-card').forEach(card => {
                card.classList.remove('selected');
            });
            document.getElementById('selectedProdukInfo').classList.add('hidden');
            
            updateTotal();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
        
        // Auto-select produk jika reorder
        <?php if ($default_produk_id > 0): ?>
        window.addEventListener('load', function() {
            const produkCard = document.querySelector('[data-produk-id="<?= $default_produk_id ?>"]');
            if (produkCard) {
                selectProduk(produkCard);
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>
