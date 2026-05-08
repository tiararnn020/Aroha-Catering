<?php
require_once 'config.php';
requireAdmin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$success = '';
$error = '';

// Ambil data produk
$stmt = $conn->prepare("SELECT * FROM produk WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$produk = $result->fetch_assoc();
$stmt->close();

if (!$produk) {
    header("Location: produk.php?msg=not_found");
    exit;
}

// Proses update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_produk'])) {
    $nama = trim($_POST['nama']);
    $deskripsi = trim($_POST['deskripsi']);
    $harga = (float)$_POST['harga'];
    $kategori = trim($_POST['kategori']);
    $status = $_POST['status'];
    $gambarLama = $produk['gambar'];
    
    // Validasi
    if (empty($nama) || empty($deskripsi) || $harga <= 0 || empty($kategori)) {
        $error = "Semua field harus diisi dengan benar!";
    } else {
        // Upload gambar baru jika ada
        $gambarBaru = $gambarLama;
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
            $targetDir = "uploads/";
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            
            $fileExt = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
            $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (!in_array($fileExt, $allowedExt)) {
                $error = "Format gambar tidak valid!";
            } else {
                // Hapus gambar lama
                if ($gambarLama && file_exists($targetDir . $gambarLama)) {
                    unlink($targetDir . $gambarLama);
                }
                
                $gambarBaru = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "_", basename($_FILES['gambar']['name']));
                $targetFile = $targetDir . $gambarBaru;
                
                if (!move_uploaded_file($_FILES['gambar']['tmp_name'], $targetFile)) {
                    $error = "Gagal upload gambar!";
                    $gambarBaru = $gambarLama;
                }
            }
        }
        
        // Update database jika tidak ada error
        if (empty($error)) {
            $stmt = $conn->prepare("UPDATE produk SET nama=?, deskripsi=?, harga=?, kategori=?, gambar=?, status=? WHERE id=?");
            $stmt->bind_param("ssdsssi", $nama, $deskripsi, $harga, $kategori, $gambarBaru, $status, $id);
            
            if ($stmt->execute()) {
                $stmt->close();
                header("Location: produk.php?msg=updated");
                exit;
            } else {
                $error = "Gagal update produk: " . $stmt->error;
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
    <title>Edit Produk - Aroha Catering</title>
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
            <h1 class="text-3xl font-bold text-gray-800 mt-2">Edit Produk</h1>
            <p class="text-gray-600">Admin / Kelola Produk / Edit Produk</p>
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
                    <input type="text" name="nama" required value="<?= htmlspecialchars($produk['nama']) ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                </div>

                <!-- Deskripsi -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Deskripsi *</label>
                    <textarea name="deskripsi" required rows="4"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent"><?= htmlspecialchars($produk['deskripsi']) ?></textarea>
                </div>

                <!-- Harga -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Harga *</label>
                    <input type="number" name="harga" required min="0" step="1000" value="<?= $produk['harga'] ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                </div>

                <!-- Kategori -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Kategori *</label>
                    <select name="kategori" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                        <option value="">-- Pilih Kategori --</option>
                        <?php 
                        $categories = ['Nusantara', 'Timur Tengah', 'Tumpeng', 'Prasmanan', 'Nasi Kotak', 'Snack Box', 'Lainnya'];
                        foreach ($categories as $cat): ?>
                            <option value="<?= $cat ?>" <?= $produk['kategori'] === $cat ? 'selected' : '' ?>><?= $cat ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Gambar Saat Ini -->
                <?php if ($produk['gambar']): ?>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Gambar Saat Ini</label>
                    <img src="uploads/<?= htmlspecialchars($produk['gambar']) ?>" alt="Gambar Produk" class="w-48 h-48 object-cover rounded-lg shadow">
                </div>
                <?php endif; ?>

                <!-- Gambar Baru -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Ganti Gambar (Opsional)</label>
                    <input type="file" name="gambar" accept="image/*"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                    <p class="text-xs text-gray-500 mt-1">Biarkan kosong jika tidak ingin mengganti gambar</p>
                </div>

                <!-- Status -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Status *</label>
                    <select name="status" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                        <option value="Publish" <?= $produk['status'] === 'Publish' ? 'selected' : '' ?>>Publish</option>
                        <option value="Draft" <?= $produk['status'] === 'Draft' ? 'selected' : '' ?>>Draft</option>
                    </select>
                </div>

                <!-- Buttons -->
                <div class="flex space-x-4">
                    <button type="submit" name="update_produk"
                            class="flex-1 bg-orange-600 hover:bg-orange-700 text-white font-semibold py-3 rounded-lg transition">
                        Update Produk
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
