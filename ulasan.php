<?php
require_once 'config.php';
requireAdmin();

// Ambil semua ulasan
$query = "SELECT * FROM ulasan ORDER BY tanggal DESC";
$result = $conn->query($query);
$ulasan_list = $result->fetch_all(MYSQLI_ASSOC);

// Hitung statistik
$total_ulasan = count($ulasan_list);
$rata_rating = 0;
if ($total_ulasan > 0) {
    $sum_rating = array_sum(array_column($ulasan_list, 'rating'));
    $rata_rating = $sum_rating / $total_ulasan;
}

// Produk paling populer
$query_populer = "SELECT nama_produk, COUNT(*) as jumlah 
                  FROM ulasan 
                  GROUP BY nama_produk 
                  ORDER BY jumlah DESC 
                  LIMIT 1";
$produk_populer = $conn->query($query_populer)->fetch_assoc();

// Distribusi rating
$distribusi_rating = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
foreach ($ulasan_list as $ulasan) {
    $rating = (int)$ulasan['rating'];
    if ($rating >= 1 && $rating <= 5) $distribusi_rating[$rating]++;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Ulasan - Aroha Catering</title>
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
        <h1 class="text-3xl font-bold text-gray-800 mb-2">Rekap Ulasan</h1>
        <p class="text-gray-600 mb-6">Admin / Rekap Ulasan</p>

        <!-- Statistik Ulasan -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
            <div class="bg-white rounded-lg shadow-md p-6">
                <p class="text-gray-600 text-sm">Total Ulasan</p>
                <p class="text-3xl font-bold text-gray-800"><?= $total_ulasan ?></p>
            </div>
            <div class="bg-white rounded-lg shadow-md p-6">
                <p class="text-gray-600 text-sm">Rata-rata Rating</p>
                <div class="flex items-center space-x-2 mt-1">
                    <p class="text-3xl font-bold text-yellow-500"><?= number_format($rata_rating, 1) ?></p>
                    <div class="text-yellow-500 text-xl">
                        <?= str_repeat('★', floor($rata_rating)) ?><?= str_repeat('☆', 5 - floor($rata_rating)) ?>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow-md p-6 col-span-2">
                <p class="text-gray-600 text-sm mb-2">Produk Terpopuler</p>
                <p class="text-xl font-bold text-gray-800">
                    <?= $produk_populer ? htmlspecialchars($produk_populer['nama_produk']) : '-' ?>
                </p>
                <p class="text-sm text-gray-500">
                    <?= $produk_populer ? $produk_populer['jumlah'] . ' ulasan' : 'Belum ada data' ?>
                </p>
            </div>
        </div>

        <!-- Distribusi Rating -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-800 mb-4">Distribusi Rating</h2>
            <div class="space-y-3">
                <?php for ($i = 5; $i >= 1; $i--):
                    $count = $distribusi_rating[$i];
                    $percentage = $total_ulasan > 0 ? ($count / $total_ulasan) * 100 : 0;
                ?>
                <div class="flex items-center space-x-3">
                    <span class="text-sm font-medium text-gray-700 w-12"><?= $i ?> ★</span>
                    <div class="flex-1 bg-gray-200 rounded-full h-6">
                        <div class="bg-yellow-500 h-6 rounded-full flex items-center justify-center text-xs text-white font-semibold"
                             style="width: <?= $percentage ?>%">
                            <?= $count > 0 ? $count : '' ?>
                        </div>
                    </div>
                    <span class="text-sm text-gray-600 w-12 text-right"><?= number_format($percentage, 0) ?>%</span>
                </div>
                <?php endfor; ?>
            </div>
        </div>

        <!-- Tabel Ulasan -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <h2 class="text-xl font-bold text-gray-800 p-6 pb-4">Ulasan Produk</h2>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Produk</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rating</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Review</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (count($ulasan_list) > 0): ?>
                            <?php $no = 1; foreach ($ulasan_list as $row): ?>
                            <?php
                                $nama_produk = htmlspecialchars($row['nama_produk']);
                                $tanggal = date('d F Y', strtotime($row['tanggal']));
                                $rating = (int)$row['rating'];
                                $review_full_safe = htmlspecialchars($row['review']);
                                $review_short = htmlspecialchars(substr($row['review'], 0, 100)) . (strlen($row['review']) > 100 ? '...' : '');
                            ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= $no++ ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= $nama_produk ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?= $tanggal ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <span class="text-yellow-500 text-lg">
                                        <?= str_repeat('★', $rating) ?><?= str_repeat('☆', 5 - $rating) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900"><?= $review_short ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <!-- GANTI alert -> modal -->
                                    <button
                                        type="button"
                                        class="text-blue-600 hover:text-blue-800 font-semibold"
                                        onclick="openReviewModal(
                                            '<?= $nama_produk ?>',
                                            '<?= $tanggal ?>',
                                            <?= $rating ?>,
                                            '<?= $review_full_safe ?>'
                                        )"
                                    >
                                        Lihat
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                    Belum ada ulasan produk
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- MODAL DETAIL ULASAN (TAMBAHAN, TIDAK MERUSAK STRUKTUR) -->
    <div id="reviewModal" class="fixed inset-0 z-50 hidden">
        <div class="absolute inset-0 bg-black/50" onclick="closeReviewModal()"></div>

        <div class="relative mx-auto mt-20 w-[92%] max-w-2xl bg-white rounded-2xl shadow-xl overflow-hidden">
            <div class="flex items-start justify-between px-6 py-4 border-b">
                <div>
                    <h3 class="text-lg font-bold text-gray-800" id="modalTitle">Detail Ulasan</h3>
                    <p class="text-sm text-gray-500" id="modalMeta">-</p>
                </div>
                <button class="text-gray-400 hover:text-gray-700 text-2xl leading-none" onclick="closeReviewModal()" aria-label="Tutup">
                    &times;
                </button>
            </div>

            <div class="px-6 py-5">
                <div class="flex items-center justify-between mb-4">
                    <div class="text-sm text-gray-600">
                        Rating:
                        <span class="text-yellow-500 text-lg font-semibold" id="modalStars">★★★★★</span>
                    </div>
                </div>

                <div class="bg-gray-50 border rounded-xl p-4">
                    <p class="text-gray-800 leading-relaxed whitespace-pre-line" id="modalReview"></p>
                </div>
            </div>

            <div class="px-6 py-4 border-t flex justify-end">
                <button onclick="closeReviewModal()" class="px-4 py-2 rounded-lg bg-gray-900 text-white hover:bg-gray-800">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <script>
        function makeStars(rating) {
            rating = parseInt(rating || 0, 10);
            if (rating < 0) rating = 0;
            if (rating > 5) rating = 5;
            return "★".repeat(rating) + "☆".repeat(5 - rating);
        }

        function openReviewModal(namaProduk, tanggal, rating, review) {
            document.getElementById("modalTitle").textContent = "Detail Ulasan";
            document.getElementById("modalMeta").textContent = `${namaProduk} • ${tanggal}`;
            document.getElementById("modalStars").textContent = makeStars(rating);
            document.getElementById("modalReview").textContent = review;

            document.getElementById("reviewModal").classList.remove("hidden");
            document.body.classList.add("overflow-hidden");
        }

        function closeReviewModal() {
            document.getElementById("reviewModal").classList.add("hidden");
            document.body.classList.remove("overflow-hidden");
        }

        // ESC untuk tutup modal
        document.addEventListener("keydown", (e) => {
            if (e.key === "Escape") closeReviewModal();
        });
    </script>
</body>
</html>
