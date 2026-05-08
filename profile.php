<?php
require_once 'config.php';
requireAdmin();

$admin = [
    'nama' => $_SESSION['admin_name'] ?? 'AdminArohaCateringg',
    'email' => $_SESSION['admin_email'] ?? 'aroha.cateringg@gmail.com',
    'telepon' => $_SESSION['admin_telepon'] ?? '087859889780',
    'role' => 'Administrator',
    'status' => 'aktif',
    'tanggal_bergabung' => '2024-01-01',
    'alamat' => 'Jl. Melati Raya No. 5, Congkop, Keboansikep, Kec. Gedangan, Kabupaten Sidoarjo, Jawa Timur 61254'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Admin - Aroha Catering</title>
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
        <h1 class="text-3xl font-bold text-gray-800 mb-2">Profile</h1>
        <p class="text-gray-600 mb-6">Admin / Profile</p>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Profile Card -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow-md p-6 text-center">
                    <div class="w-24 h-24 bg-orange-600 rounded-full mx-auto flex items-center justify-center text-white text-4xl font-bold mb-4">
                        <?= strtoupper(substr($admin['nama'], 0, 1)) ?>
                    </div>
                    <h2 class="text-xl font-bold text-gray-800"><?= htmlspecialchars($admin['nama']) ?></h2>
                    <p class="text-gray-600 mb-1"><?= htmlspecialchars($admin['role']) ?></p>
                    <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold">
                        <?= ucfirst($admin['status']) ?>
                    </span>
                    
                    <div class="mt-6 pt-6 border-t text-left">
                        <div class="flex items-center space-x-2 mb-3">
                            <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                            </svg>
                            <span class="text-sm text-gray-700"><?= htmlspecialchars($admin['email']) ?></span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path>
                            </svg>
                            <span class="text-sm text-gray-700"><?= htmlspecialchars($admin['telepon']) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Information Details -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Informasi Kontak -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="text-lg font-bold text-gray-800 mb-4">Informasi Kontak</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <p class="text-sm text-gray-600 mb-1">Nama</p>
                            <p class="font-semibold text-gray-800"><?= htmlspecialchars($admin['nama']) ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600 mb-1">Email</p>
                            <p class="font-semibold text-gray-800"><?= htmlspecialchars($admin['email']) ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600 mb-1">Nomor Telepon</p>
                            <p class="font-semibold text-gray-800"><?= htmlspecialchars($admin['telepon']) ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600 mb-1">Tanggal Bergabung</p>
                            <p class="font-semibold text-gray-800"><?= date('d F Y', strtotime($admin['tanggal_bergabung'])) ?></p>
                        </div>
                        <div class="md:col-span-2">
                            <p class="text-sm text-gray-600 mb-1">Alamat Usaha</p>
                            <p class="font-semibold text-gray-800"><?= htmlspecialchars($admin['alamat']) ?></p>
                        </div>
                    </div>
                </div>

                <!-- Informasi Usaha -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="text-lg font-bold text-gray-800 mb-4">Informasi Usaha</h3>
                    <div class="space-y-3">
                        <div class="flex justify-between items-center p-3 bg-gray-50 rounded">
                            <span class="text-gray-700">Nama Usaha</span>
                            <span class="font-semibold text-gray-800">Aroha Catering</span>
                        </div>
                        <div class="flex justify-between items-center p-3 bg-gray-50 rounded">
                            <span class="text-gray-700">Jam Operasional</span>
                            <span class="font-semibold text-gray-800">Setiap Hari</span>
                        </div>
                        <div class="flex justify-between items-center p-3 bg-gray-50 rounded">
                            <span class="text-gray-700">Tagline</span>
                            <span class="font-semibold text-orange-600">#enakhalalberkah</span>
                        </div>
                        <div class="flex justify-between items-center p-3 bg-gray-50 rounded">
                            <span class="text-gray-700">Lokasi</span>
                            <span class="font-semibold text-gray-800">Sidoarjo, Jawa Timur</span>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="text-lg font-bold text-gray-800 mb-4">Quick Actions</h3>
                    <div class="grid grid-cols-2 gap-4">
                        <a href="dashboard.php" class="flex items-center space-x-3 p-3 bg-blue-50 hover:bg-blue-100 rounded-lg transition">
                            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                            </svg>
                            <span class="font-semibold text-gray-700">Dashboard</span>
                        </a>
                        <a href="pesanan.php" class="flex items-center space-x-3 p-3 bg-green-50 hover:bg-green-100 rounded-lg transition">
                            <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                            </svg>
                            <span class="font-semibold text-gray-700">Pesanan</span>
                        </a>
                        <a href="laporan.php" class="flex items-center space-x-3 p-3 bg-purple-50 hover:bg-purple-100 rounded-lg transition">
                            <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                            </svg>
                            <span class="font-semibold text-gray-700">Laporan</span>
                        </a>
                        <a href="login.php?logout=1" class="flex items-center space-x-3 p-3 bg-red-50 hover:bg-red-100 rounded-lg transition">
                            <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                            </svg>
                            <span class="font-semibold text-gray-700">Logout</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
