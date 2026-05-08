<?php
require_once 'config.php';
requireAdmin();

// Filter tanggal
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Total Penjualan
$query_total = "SELECT SUM(harga * jumlah) as total FROM pemesanan_user WHERE status = 'selesai'";
if ($start_date && $end_date) {
    $query_total .= " AND DATE(tanggal_pesan) BETWEEN '$start_date' AND '$end_date'";
}
$total_penjualan = $conn->query($query_total)->fetch_assoc()['total'] ?? 0;

// Jumlah Transaksi
$query_count = "SELECT COUNT(*) as total FROM pemesanan_user WHERE status = 'selesai'";
if ($start_date && $end_date) {
    $query_count .= " AND DATE(tanggal_pesan) BETWEEN '$start_date' AND '$end_date'";
}
$jumlah_transaksi = $conn->query($query_count)->fetch_assoc()['total'];

// Produk Terlaris
$query_terlaris = "SELECT nama_pesanan, COUNT(*) as jumlah_order, SUM(harga * jumlah) as total_penjualan 
                   FROM pemesanan_user 
                   WHERE status = 'selesai'";
if ($start_date && $end_date) {
    $query_terlaris .= " AND DATE(tanggal_pesan) BETWEEN '$start_date' AND '$end_date'";
}
$query_terlaris .= " GROUP BY nama_pesanan ORDER BY jumlah_order DESC LIMIT 5";
$produk_terlaris = $conn->query($query_terlaris)->fetch_all(MYSQLI_ASSOC);

// Data untuk grafik penjualan per bulan
$query_grafik = "SELECT DATE_FORMAT(tanggal_pesan, '%Y-%m') as bulan, 
                        SUM(harga * jumlah) as total 
                 FROM pemesanan_user 
                 WHERE status = 'selesai'
                 GROUP BY bulan 
                 ORDER BY bulan ASC 
                 LIMIT 12";
$grafik_data = $conn->query($query_grafik)->fetch_all(MYSQLI_ASSOC);

// Penjualan per hari (7 hari terakhir)
$query_harian = "SELECT DATE(tanggal_pesan) as tanggal, 
                        COUNT(*) as jumlah_order, 
                        SUM(harga * jumlah) as total 
                 FROM pemesanan_user 
                 WHERE status = 'selesai' 
                 AND tanggal_pesan >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                 GROUP BY tanggal 
                 ORDER BY tanggal DESC";
$penjualan_harian = $conn->query($query_harian)->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan - Aroha Catering</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        <h1 class="text-3xl font-bold text-gray-800 mb-2">Laporan Penjualan</h1>
        <p class="text-gray-600 mb-6">Admin / Laporan Penjualan</p>

        <!-- Filter Tanggal -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <form method="GET" class="flex items-end gap-4">
                <div class="flex-1">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tanggal Mulai</label>
                    <input type="date" name="start_date" value="<?= htmlspecialchars($start_date) ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500">
                </div>
                <div class="flex-1">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tanggal Akhir</label>
                    <input type="date" name="end_date" value="<?= htmlspecialchars($end_date) ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500">
                </div>
                <button type="submit" class="bg-orange-600 hover:bg-orange-700 text-white px-6 py-2 rounded-lg font-semibold transition">
                    Filter
                </button>
                <a href="laporan.php" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-2 rounded-lg font-semibold transition">
                    Reset
                </a>
            </form>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <!-- Total Penjualan -->
            <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-lg shadow-md p-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100 text-sm">Total Penjualan</p>
                        <p class="text-3xl font-bold mt-1"><?= rupiah($total_penjualan) ?></p>
                        <p class="text-xs text-green-100 mt-1">
                            Periode: <?= date('d/m/Y', strtotime($start_date)) ?> - <?= date('d/m/Y', strtotime($end_date)) ?>
                        </p>
                    </div>
                    <div class="bg-white bg-opacity-20 p-3 rounded-full">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Jumlah Transaksi -->
            <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg shadow-md p-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100 text-sm">Jumlah Transaksi</p>
                        <p class="text-3xl font-bold mt-1"><?= $jumlah_transaksi ?></p>
                        <p class="text-xs text-blue-100 mt-1">Total pesanan tercatat</p>
                    </div>
                    <div class="bg-white bg-opacity-20 p-3 rounded-full">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Rata-rata Transaksi -->
            <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-lg shadow-md p-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-100 text-sm">Rata-rata Transaksi</p>
                        <p class="text-3xl font-bold mt-1"><?= rupiah($jumlah_transaksi > 0 ? $total_penjualan / $jumlah_transaksi : 0) ?></p>
                        <p class="text-xs text-purple-100 mt-1">Per pesanan</p>
                    </div>
                    <div class="bg-white bg-opacity-20 p-3 rounded-full">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"></path>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- Grafik Penjualan -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Grafik Penjualan Bulanan</h2>
                <canvas id="chartPenjualan" height="200"></canvas>
            </div>

            <!-- Produk Terlaris -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Produk Terlaris</h2>
                <div class="space-y-3">
                    <?php if (count($produk_terlaris) > 0): ?>
                        <?php foreach ($produk_terlaris as $index => $produk): ?>
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                            <div class="flex items-center space-x-3">
                                <div class="w-8 h-8 bg-orange-100 text-orange-600 rounded-full flex items-center justify-center font-bold text-sm">
                                    <?= $index + 1 ?>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-800"><?= htmlspecialchars($produk['nama_pesanan']) ?></p>
                                    <p class="text-xs text-gray-500"><?= $produk['jumlah_order'] ?> pesanan</p>
                                </div>
                            </div>
                            <p class="font-bold text-orange-600"><?= rupiah($produk['total_penjualan']) ?></p>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-gray-500 text-center py-4">Belum ada data produk terlaris</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Penjualan Harian (7 Hari Terakhir) -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-xl font-bold text-gray-800 mb-4">Penjualan 7 Hari Terakhir</h2>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jumlah Order</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total Penjualan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php if (count($penjualan_harian) > 0): ?>
                            <?php foreach ($penjualan_harian as $row): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    <?= date('d F Y', strtotime($row['tanggal'])) ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full font-semibold">
                                        <?= $row['jumlah_order'] ?> order
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm font-bold text-green-600">
                                    <?= rupiah($row['total']) ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="px-6 py-8 text-center text-gray-500">
                                    Belum ada data penjualan
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // Data untuk chart
        const bulanLabels = <?= json_encode(array_column($grafik_data, 'bulan')) ?>;
        const totalData = <?= json_encode(array_column($grafik_data, 'total')) ?>;

        // Chart Penjualan
        const ctx = document.getElementById('chartPenjualan').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: bulanLabels,
                datasets: [{
                    label: 'Penjualan (Rp)',
                    data: totalData,
                    borderColor: 'rgb(249, 115, 22)',
                    backgroundColor: 'rgba(249, 115, 22, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + value.toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>
