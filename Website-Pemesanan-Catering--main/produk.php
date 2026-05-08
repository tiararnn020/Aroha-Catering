<?php
require_once 'config.php';
requireAdmin();

// Proses hapus produk
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    
    // Ambil data produk untuk hapus gambar
    $stmt = $conn->prepare("SELECT gambar FROM produk WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $produk = $result->fetch_assoc();
    $stmt->close();
    
    if ($produk && file_exists("uploads/" . $produk['gambar'])) {
        unlink("uploads/" . $produk['gambar']);
    }
    
    // Hapus dari database
    $stmt = $conn->prepare("DELETE FROM produk WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    
    header("Location: produk.php?msg=deleted");
    exit;
}

// Ambil semua produk
$query = "SELECT * FROM produk ORDER BY created_at DESC";
$result = $conn->query($query);
$produk_list = $result->fetch_all(MYSQLI_ASSOC);

$success_msg = '';
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'deleted') $success_msg = 'Produk berhasil dihapus!';
    if ($_GET['msg'] === 'added') $success_msg = 'Produk berhasil ditambahkan!';
    if ($_GET['msg'] === 'updated') $success_msg = 'Produk berhasil diupdate!';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk - Aroha Catering</title>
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
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-800 mb-2">Kelola Produk</h1>
                <p class="text-gray-600">Admin / Kelola Produk</p>
            </div>
            <a href="tambahproduk.php" class="bg-orange-600 hover:bg-orange-700 text-white px-6 py-3 rounded-lg font-semibold shadow-md transition">
                + Tambah Produk
            </a>
        </div>

        <!-- Alert -->
        <?php if ($success_msg): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4">
            <?= htmlspecialchars($success_msg) ?>
        </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="bg-white rounded-lg shadow-md p-6">
                <p class="text-gray-600 text-sm">Total Produk</p>
                <p class="text-3xl font-bold text-gray-800"><?= count($produk_list) ?></p>
            </div>
            <div class="bg-white rounded-lg shadow-md p-6">
                <p class="text-gray-600 text-sm">Produk Aktif</p>
                <p class="text-3xl font-bold text-green-600">
                    <?= count(array_filter($produk_list, fn($p) => $p['status'] === 'Publish')) ?>
                </p>
            </div>
            <div class="bg-white rounded-lg shadow-md p-6">
                <p class="text-gray-600 text-sm">Produk Draft</p>
                <p class="text-3xl font-bold text-yellow-600">
                    <?= count(array_filter($produk_list, fn($p) => $p['status'] === 'Draft')) ?>
                </p>
            </div>
        </div>

        <!-- Table -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Gambar</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Deskripsi</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Harga</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kategori</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (count($produk_list) > 0): ?>
                            <?php $no = 1; foreach ($produk_list as $row): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= $no++ ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php if ($row['gambar']): ?>
                                        <img src="uploads/<?= htmlspecialchars($row['gambar']) ?>" 
                                             alt="<?= htmlspecialchars($row['nama']) ?>" 
                                             class="w-16 h-16 object-cover rounded-lg shadow">
                                    <?php else: ?>
                                        <div class="w-16 h-16 bg-gray-200 rounded-lg flex items-center justify-center">
                                            <span class="text-gray-400 text-xs">No Image</span>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">
                                    <?= htmlspecialchars($row['nama']) ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?= htmlspecialchars(substr($row['deskripsi'], 0, 50)) ?><?= strlen($row['deskripsi']) > 50 ? '...' : '' ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900">
                                    <?= rupiah($row['harga']) ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?= htmlspecialchars($row['kategori']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= $row['status'] === 'Publish' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' ?>">
                                        <?= $row['status'] ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm space-x-2">
                                    <a href="updateproduk.php?id=<?= $row['id'] ?>" 
                                       class="text-blue-600 hover:text-blue-800 font-semibold">
                                        Edit
                                    </a>
                                    <a href="produk.php?hapus=<?= $row['id'] ?>" 
                                       onclick="return confirm('Yakin hapus produk ini?')"
                                       class="text-red-600 hover:text-red-800 font-semibold">
                                        Hapus
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="px-6 py-8 text-center text-gray-500">
                                    Belum ada data produk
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
