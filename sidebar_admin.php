<?php
// sidebar_admin.php - Sidebar Component untuk Admin dengan Tema Maroon & Logo
$current_page = basename($_SERVER['PHP_SELF']);

// Hitung notifikasi
$notif_verifikasi = 0;
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM pembayaran WHERE status = 'pending'");
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    $notif_verifikasi = $result->fetch_assoc()['total'];
}
$stmt->close();

$notif_pesanan_baru = 0;
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM pemesanan_user WHERE status = 'belum_bayar'");
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    $notif_pesanan_baru = $result->fetch_assoc()['total'];
}
$stmt->close();
?>
<!DOCTYPE html>
<style>
    body { 
        font-family: 'Poppins', sans-serif; 
    }
    
    .logo-sidebar { 
        height: 48px;
        width: auto;
    }
    
    .sidebar-menu {
        position: relative;
    }
    
    .sidebar-menu .badge {
        position: absolute;
        right: 20px;
        top: 50%;
        transform: translateY(-50%);
        background: #C47A42;
        color: white;
        font-size: 10px;
        font-weight: bold;
        padding: 3px 8px;
        border-radius: 12px;
        min-width: 22px;
        text-align: center;
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
        0%, 100% { transform: translateY(-50%) scale(1); }
        50% { transform: translateY(-50%) scale(1.1); }
    }
    
    .sidebar-menu:hover .badge {
        background: #F9E6B3;
        color: #7A2021;
    }
    
    .sidebar-menu.active {
        background: rgba(255, 255, 255, 0.15);
        border-left: 4px solid #F9E6B3;
    }
    
    .sidebar-scrollbar::-webkit-scrollbar {
        width: 6px;
    }
    
    .sidebar-scrollbar::-webkit-scrollbar-track {
        background: rgba(0, 0, 0, 0.2);
    }
    
    .sidebar-scrollbar::-webkit-scrollbar-thumb {
        background: rgba(249, 230, 179, 0.5);
        border-radius: 3px;
    }
    
    .sidebar-scrollbar::-webkit-scrollbar-thumb:hover {
        background: #F9E6B3;
    }

    /* ===== Modal Animations (baru) ===== */
    .modal-fade-in {
        animation: modalFadeIn .18s ease-out;
    }
    .modal-scale-in {
        animation: modalScaleIn .18s ease-out;
    }
    @keyframes modalFadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    @keyframes modalScaleIn {
        from { transform: translateY(6px) scale(0.98); opacity: 0; }
        to { transform: translateY(0) scale(1); opacity: 1; }
    }
</style>

<div class="fixed left-0 top-0 h-full w-64 text-white shadow-2xl z-50 overflow-y-auto sidebar-scrollbar" style="background: linear-gradient(180deg, #7A2021 0%, #5a1819 100%);">
    <!-- Logo Header -->
    <div class="p-5 border-b-2" style="border-color: rgba(249, 230, 179, 0.3);">
        <div class="flex items-center justify-center mb-3">
            <img src="logo.png" alt="Aroha Catering" class="logo-sidebar">
        </div>
        <div class="text-center">
            <p class="text-sm font-semibold" style="color: #F9E6B3;">#enakhalalberkah</p>
        </div>
    </div>

    <!-- Menu Navigation -->
    <nav class="mt-4 pb-24">
        <!-- Dashboard -->
        <a href="dashboard.php" class="sidebar-menu flex items-center px-6 py-3 <?= $current_page === 'dashboard.php' ? 'active' : '' ?> hover:bg-white hover:bg-opacity-10 transition duration-200">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
            </svg>
            <span class="font-semibold">Dashboard</span>
        </a>

        <!-- Kelola Pesanan -->
        <a href="pesanan.php" class="sidebar-menu flex items-center px-6 py-3 <?= in_array($current_page, ['pesanan.php', 'lihat_pesanan.php', 'tambahpesanan.php']) ? 'active' : '' ?> hover:bg-white hover:bg-opacity-10 transition duration-200">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
            </svg>
            <span class="font-semibold">Kelola Pesanan</span>
            <?php if ($notif_pesanan_baru > 0): ?>
                <span class="badge"><?= $notif_pesanan_baru ?></span>
            <?php endif; ?>
        </a>

        <!-- Verifikasi Pembayaran -->
        <a href="verivikasi.php" class="sidebar-menu flex items-center px-6 py-3 <?= $current_page === 'verivikasi.php' ? 'active' : '' ?> hover:bg-white hover:bg-opacity-10 transition duration-200">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <span class="font-semibold">Verifikasi Pembayaran</span>
            <?php if ($notif_verifikasi > 0): ?>
                <span class="badge"><?= $notif_verifikasi ?></span>
            <?php endif; ?>
        </a>

        <!-- Kelola Produk -->
        <a href="produk.php" class="sidebar-menu flex items-center px-6 py-3 <?= in_array($current_page, ['produk.php', 'tambahproduk.php', 'updateproduk.php']) ? 'active' : '' ?> hover:bg-white hover:bg-opacity-10 transition duration-200">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
            </svg>
            <span class="font-semibold">Kelola Produk</span>
        </a>

        <!-- Rekap Ulasan -->
        <a href="ulasan.php" class="sidebar-menu flex items-center px-6 py-3 <?= $current_page === 'ulasan.php' ? 'active' : '' ?> hover:bg-white hover:bg-opacity-10 transition duration-200">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path>
            </svg>
            <span class="font-semibold">Rekap Ulasan</span>
        </a>

        <!-- Laporan Penjualan -->
        <a href="laporan.php" class="sidebar-menu flex items-center px-6 py-3 <?= $current_page === 'laporan.php' ? 'active' : '' ?> hover:bg-white hover:bg-opacity-10 transition duration-200">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
            </svg>
            <span class="font-semibold">Laporan Penjualan</span>
        </a>

        <!-- Divider -->
        <div class="mx-6 my-4 opacity-50" style="border-top: 2px dashed rgba(249, 230, 179, 0.3);"></div>

        <!-- Profile -->
        <a href="profile.php" class="sidebar-menu flex items-center px-6 py-3 <?= $current_page === 'profile.php' ? 'active' : '' ?> hover:bg-white hover:bg-opacity-10 transition duration-200">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
            </svg>
            <span class="font-semibold">Profile Admin</span>
        </a>

        <!-- Kembali ke Website -->
        <a href="index.php" target="_blank" class="sidebar-menu flex items-center px-6 py-3 hover:bg-white hover:bg-opacity-10 transition duration-200">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
            </svg>
            <span class="font-semibold">Lihat Website</span>
            <svg class="w-4 h-4 ml-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
            </svg>
        </a>
    </nav>

    <!-- Logout Button (Fixed at bottom) -->
    <div class="fixed bottom-0 left-0 w-64 p-4 border-t-2" style="background: #7A2021; border-color: rgba(249, 230, 179, 0.3);">
        <!-- Perubahan: onclick confirm() diganti modal -->
        <a href="javascript:void(0)" id="btnLogoutOpen"
           class="flex items-center justify-center px-4 py-3 rounded-lg font-bold transition hover:shadow-lg transform hover:scale-105"
           style="background: linear-gradient(135deg, #C47A42, #F9E6B3); color: #7A2021;">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
            </svg>
            <span>Logout Admin</span>
        </a>
    </div>
</div>

<!-- ===== Modal Logout (baru) ===== -->
<div id="logoutModal" class="fixed inset-0 hidden z-[999]">
    <!-- overlay -->
    <div id="logoutOverlay" class="absolute inset-0 bg-black bg-opacity-60 modal-fade-in"></div>

    <!-- modal box -->
    <div class="relative flex items-center justify-center min-h-screen px-4">
        <div class="w-full max-w-md rounded-2xl shadow-2xl border modal-scale-in"
             style="background: linear-gradient(180deg, #7A2021 0%, #5a1819 100%); border-color: rgba(249, 230, 179, 0.35);">
            
            <!-- header -->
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
                        <p class="text-white font-bold text-lg leading-tight">Konfirmasi Logout</p>
                        <p class="text-xs" style="color: rgba(249, 230, 179, 0.85);">Admin Panel</p>
                    </div>
                </div>

                <button id="btnLogoutClose" class="p-2 rounded-lg hover:bg-white hover:bg-opacity-10 transition" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="#F9E6B3" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <!-- content -->
            <div class="px-6 py-5">
                <p class="text-sm text-white leading-relaxed">
                    Kamu yakin ingin keluar dari admin panel?
                </p>
                <div class="mt-3 p-3 rounded-xl"
                     style="background: rgba(0,0,0,0.18); border: 1px solid rgba(249, 230, 179, 0.18);">
                    <p class="text-xs" style="color: rgba(249, 230, 179, 0.92);">
                        Setelah logout, kamu perlu login lagi untuk mengakses fitur admin.
                    </p>
                </div>
            </div>

            <!-- actions -->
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
    // ===== Modal Logout Script (baru) =====
    const logoutModal   = document.getElementById('logoutModal');
    const btnOpen       = document.getElementById('btnLogoutOpen');
    const btnClose      = document.getElementById('btnLogoutClose');
    const btnCancel     = document.getElementById('btnLogoutCancel');
    const logoutOverlay = document.getElementById('logoutOverlay');

    function openLogoutModal() {
        logoutModal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function closeLogoutModal() {
        logoutModal.classList.add('hidden');
        document.body.style.overflow = '';
    }

    btnOpen.addEventListener('click', openLogoutModal);
    btnClose.addEventListener('click', closeLogoutModal);
    btnCancel.addEventListener('click', closeLogoutModal);
    logoutOverlay.addEventListener('click', closeLogoutModal);

    // Tutup modal pakai ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && !logoutModal.classList.contains('hidden')) {
            closeLogoutModal();
        }
    });
</script>
