<?php
require_once 'config.php';
requireAdmin();

$success = '';
$error = '';

// Proses tambah produk
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_produk'])) {
    $nama = trim($_POST['nama']);
    $deskripsi = trim($_POST['deskripsi']);
    $harga = (float)$_POST['harga'];
    $kategori = trim($_POST['kategori']);
    $status = $_POST['status'];
    
    // Validasi
    if (empty($nama) || empty($deskripsi) || $harga <= 0 || empty($kategori)) {
        $error = "Semua field harus diisi dengan benar!";
    } else {
        // Upload gambar
        $gambar = '';
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
            $targetDir = "uploads/";
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            
            $fileExt = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
            $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (!in_array($fileExt, $allowedExt)) {
                $error = "Format gambar tidak valid! (Hanya JPG, JPEG, PNG, GIF, WEBP)";
            } else {
                $gambar = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "_", basename($_FILES['gambar']['name']));
                $targetFile = $targetDir . $gambar;
                
                if (!move_uploaded_file($_FILES['gambar']['tmp_name'], $targetFile)) {
                    $error = "Gagal upload gambar!";
                    $gambar = '';
                }
            }
        }
        
        // Insert ke database jika tidak ada error
        if (empty($error)) {
            $stmt = $conn->prepare("INSERT INTO produk (nama, deskripsi, harga, kategori, gambar, status, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param("ssdsss", $nama, $deskripsi, $harga, $kategori, $gambar, $status);
            
            if ($stmt->execute()) {
                $stmt->close();
                header("Location: produk.php?msg=added");
                exit;
            } else {
                $error = "Gagal menambahkan produk: " . $stmt->error;
                $stmt->close();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Produk - Aroha Catering</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-gray-100">
    <!-- Sidebar -->
    <?php include 'sidebar_admin.php'; ?>

    <!-- Main Content -->
    <div class="ml-64 p-8">
        <div class="mb-6">
            <a href="produk.php" class="text-orange-600 hover:text-orange-700 font-semibold">← Kembali ke Kelola Produk</a>
            <h1 class="text-3xl font-bold text-gray-800 mt-2">Tambah Produk</h1>
            <p class="text-gray-600">Admin / Kelola Produk / Tambah Produk</p>
        </div>

        <!-- Alert -->
        <?php if ($error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <!-- Form -->
        <div class="bg-white rounded-lg shadow-md p-6 max-w-3xl">
            <form method="POST" enctype="multipart/form-data" class="space-y-6">
                <!-- Nama Produk -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Nama Produk *</label>
                    <input type="text" name="nama" required 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                           placeholder="Contoh: Nasi Kotak Premium">
                </div>

                <!-- Deskripsi -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Deskripsi *</label>
                    <textarea name="deskripsi" required rows="4"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                              placeholder="Masukkan deskripsi produk..."></textarea>
                </div>

                <!-- Harga -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Harga *</label>
                    <input type="number" name="harga" required min="0" step="1000"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                           placeholder="Contoh: 25000">
                </div>

                <!-- Kategori -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Kategori *</label>
                    <select name="kategori" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                        <option value="">-- Pilih Kategori --</option>
                        <option value="Nusantara">Nusantara</option>
                        <option value="Timur Tengah">Timur Tengah</option>
                        <option value="Tumpeng">Tumpeng</option>
                        <option value="Prasmanan">Prasmanan</option>
                        <option value="Nasi Kotak">Nasi Kotak</option>
                        <option value="Snack Box">Snack Box</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                </div>

                <!-- Gambar -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Gambar Produk</label>
                    <input type="file" name="gambar" accept="image/*"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                    <p class="text-xs text-gray-500 mt-1">Format: JPG, JPEG, PNG, GIF, WEBP. Max 2MB</p>
                </div>

                <!-- Status -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Status *</label>
                    <select name="status" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                        <option value="Publish">Publish (Tampil di website)</option>
                        <option value="Draft">Draft (Tidak tampil)</option>
                    </select>
                </div>

                <!-- Buttons -->
                <div class="flex space-x-4">
                    <button type="submit" name="tambah_produk"
                            class="flex-1 bg-orange-600 hover:bg-orange-700 text-white font-semibold py-3 rounded-lg transition">
                        Tambah Produk
                    </button>
                    <a href="produk.php"
                       class="flex-1 bg-gray-500 hover:bg-gray-600 text-white font-semibold py-3 rounded-lg transition text-center">
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
