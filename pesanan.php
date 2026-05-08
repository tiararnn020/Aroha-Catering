<?php
require_once 'config.php';
requireAdmin();

// Ambil semua pesanan
$query = "SELECT * FROM pemesanan_user ORDER BY tanggal_pesan DESC";
$result = $conn->query($query);
$pesanan_list = $result->fetch_all(MYSQLI_ASSOC);

// Status mapping
$statusLabels = [
    'belum_bayar' => ['label' => 'Belum Bayar', 'color' => 'bg-red-400 text-white'],
    'menunggu_verifikasi_dp' => ['label' => 'Verifikasi DP', 'color' => 'bg-yellow-400 text-gray-800'],
    'diproses' => ['label' => 'Sedang Diproses', 'color' => 'bg-blue-400 text-white'],
    'dikirim' => ['label' => 'Dikirim', 'color' => 'bg-green-400 text-white'],
    'menunggu_pelunasan' => ['label' => 'Menunggu Pelunasan', 'color' => 'bg-purple-400 text-white'],
    'menunggu_verifikasi_pelunasan' => ['label' => 'Verifikasi Pelunasan', 'color' => 'bg-orange-400 text-white'],
    'selesai' => ['label' => 'Selesai', 'color' => 'bg-gray-400 text-white'],
    'review' => ['label' => 'Review', 'color' => 'bg-pink-400 text-white'],
    'dibatalkan' => ['label' => 'Dibatalkan', 'color' => 'bg-red-600 text-white'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pesanan - Aroha Catering</title>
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
                <h1 class="text-3xl font-bold text-gray-800 mb-2">Kelola Pesanan</h1>
                <p class="text-gray-600">Admin / Kelola Pesanan</p>
            </div>
            <a href="tambahpesanan.php" class="bg-orange-600 hover:bg-orange-700 text-white px-6 py-3 rounded-lg font-semibold shadow-md transition">
                + Tambah Pesanan
            </a>
        </div>

        <!-- Stats Mini -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-gray-600 text-sm">Total Pesanan</p>
                <p class="text-2xl font-bold text-gray-800"><?= count($pesanan_list) ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-gray-600 text-sm">Belum Bayar</p>
                <p class="text-2xl font-bold text-red-600">
                    <?= count(array_filter($pesanan_list, fn($p) => $p['status'] === 'belum_bayar')) ?>
                </p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-gray-600 text-sm">Sedang Diproses</p>
                <p class="text-2xl font-bold text-blue-600">
                    <?= count(array_filter($pesanan_list, fn($p) => $p['status'] === 'diproses')) ?>
                </p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-gray-600 text-sm">Selesai</p>
                <p class="text-2xl font-bold text-green-600">
                    <?= count(array_filter($pesanan_list, fn($p) => $p['status'] === 'selesai')) ?>
                </p>
            </div>
        </div>

        <!-- Table -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pemesan</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pesanan</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Detail</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jumlah</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (count($pesanan_list) > 0): ?>
                            <?php foreach ($pesanan_list as $pesanan): 
                                $total = $pesanan['harga'] * $pesanan['jumlah'];
                                $statusMeta = $statusLabels[$pesanan['status']] ?? ['label' => 'Unknown', 'color' => 'bg-gray-300'];
                            ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    #<?= $pesanan['id'] ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <div class="font-medium"><?= htmlspecialchars($pesanan['nama_pemesan']) ?></div>
                                    <div class="text-xs text-gray-500"><?= htmlspecialchars($pesanan['email']) ?></div>
                                    <div class="text-xs text-gray-500"><?= htmlspecialchars($pesanan['telepon']) ?></div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    <?= htmlspecialchars($pesanan['nama_pesanan']) ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?= htmlspecialchars(substr($pesanan['detail_pesanan'], 0, 50)) ?><?= strlen($pesanan['detail_pesanan']) > 50 ? '...' : '' ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?= $pesanan['jumlah'] ?> porsi
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900">
                                    <?= rupiah($total) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    <?= date('d/m/Y', strtotime($pesanan['tanggal_pesan'])) ?>
                                    <div class="text-xs text-gray-500"><?= date('H:i', strtotime($pesanan['tanggal_pesan'])) ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= $statusMeta['color'] ?>">
                                        <?= $statusMeta['label'] ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <a href="lihat_pesanan.php?id=<?= $pesanan['id'] ?>" 
                                       class="text-blue-600 hover:text-blue-800 font-semibold">
                                        Lihat
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="px-6 py-8 text-center text-gray-500">
                                    Belum ada data pesanan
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
