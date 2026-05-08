<?php
require_once 'config.php';
requireAdmin();

$success = '';
$error = '';

// Proses tambah pesanan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_pesanan'])) {
    $nama_pemesan = trim($_POST['nama_pemesan']);
    $email = trim($_POST['email']);
    $telepon = trim($_POST['telepon']);
    $alamat = trim($_POST['alamat']);
    $nama_pesanan = trim($_POST['nama_pesanan']);
    $detail_pesanan = trim($_POST['detail_pesanan']);
    $jumlah = (int)$_POST['jumlah'];
    $harga = (float)$_POST['harga'];
    $status = $_POST['status'];
    
    // Validasi
    if (empty($nama_pemesan) || empty($email) || empty($telepon) || empty($alamat) || 
        empty($nama_pesanan) || $jumlah <= 0 || $harga <= 0) {
        $error = "Semua field harus diisi dengan benar!";
    } else {
        $stmt = $conn->prepare("INSERT INTO pemesanan_user (nama_pemesan, email, telepon, alamat, nama_pesanan, detail_pesanan, jumlah, harga, status, tanggal_pesan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssssssids", $nama_pemesan, $email, $telepon, $alamat, $nama_pesanan, $detail_pesanan, $jumlah, $harga, $status);
        
        if ($stmt->execute()) {
            $stmt->close();
            header("Location: pesanan.php?msg=added");
            exit;
        } else {
            $error = "Gagal menambahkan pesanan: " . $stmt->error;
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Pesanan - Aroha Catering</title>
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
            <a href="pesanan.php" class="text-orange-600 hover:text-orange-700 font-semibold">← Kembali ke Kelola Pesanan</a>
            <h1 class="text-3xl font-bold text-gray-800 mt-2">Tambah Pesanan Manual</h1>
            <p class="text-gray-600">Admin / Kelola Pesanan / Tambah Pesanan</p>
        </div>

        <!-- Alert -->
        <?php if ($error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <!-- Form -->
        <div class="bg-white rounded-lg shadow-md p-6 max-w-3xl">
            <form method="POST" class="space-y-6">
                <!-- Data Pemesan -->
                <div class="border-b pb-4">
                    <h2 class="text-lg font-bold text-gray-800 mb-4">Data Pemesan</h2>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nama Pemesan *</label>
                            <input type="text" name="nama_pemesan" required
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                                <input type="email" name="email" required
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Telepon *</label>
                                <input type="tel" name="telepon" required
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Alamat Lengkap *</label>
                            <textarea name="alamat" required rows="3"
                                      class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent"></textarea>
                        </div>
                    </div>
                </div>

                <!-- Detail Pesanan -->
                <div class="border-b pb-4">
                    <h2 class="text-lg font-bold text-gray-800 mb-4">Detail Pesanan</h2>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nama Pesanan *</label>
                            <input type="text" name="nama_pesanan" required
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                   placeholder="Contoh: Nasi Kotak Premium">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Detail Pesanan</label>
                            <textarea name="detail_pesanan" rows="3"
                                      class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                      placeholder="Catatan tambahan atau detail pesanan..."></textarea>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Jumlah (Porsi) *</label>
                                <input type="number" name="jumlah" required min="1"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Harga per Porsi *</label>
                                <input type="number" name="harga" required min="0" step="1000"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Status -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Status Pesanan *</label>
                    <select name="status" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                        <option value="belum_bayar">Belum Bayar</option>
                        <option value="menunggu_verifikasi_dp">Menunggu Verifikasi DP</option>
                        <option value="diproses">Sedang Diproses</option>
                        <option value="dikirim">Dikirim</option>
                        <option value="menunggu_pelunasan">Menunggu Pelunasan</option>
                        <option value="menunggu_verifikasi_pelunasan">Menunggu Verifikasi Pelunasan</option>
                        <option value="selesai">Selesai</option>
                    </select>
                </div>

                <!-- Buttons -->
                <div class="flex space-x-4">
                    <button type="submit" name="tambah_pesanan"
                            class="flex-1 bg-orange-600 hover:bg-orange-700 text-white font-semibold py-3 rounded-lg transition">
                        Tambah Pesanan
                    </button>
                    <a href="pesanan.php"
                       class="flex-1 bg-gray-500 hover:bg-gray-600 text-white font-semibold py-3 rounded-lg transition text-center">
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
