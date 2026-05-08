<?php
require_once 'config.php';

// Start session jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek login admin
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

// Ambil SEMUA data pembayaran untuk debug
$sql_all = "SELECT * FROM pembayaran ORDER BY id DESC";
$result_all = $conn->query($sql_all);
$total_all = $result_all ? $result_all->num_rows : 0;

// Ambil data pembayaran yang pending
$sql_pending = "SELECT * FROM pembayaran WHERE status='pending' ORDER BY tanggal DESC";
$result_pending = $conn->query($sql_pending);
$total_pending = $result_pending ? $result_pending->num_rows : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Pembayaran - Aroha Catering Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body { 
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #FEF5E7 0%, #FFFFFF 100%);
        }
        
        .main-content {
            margin-left: 256px;
            padding: 30px;
            min-height: 100vh;
        }
        
        .table-container {
            background: white;
            border: 2px solid #C99C8A;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(122, 32, 33, 0.1);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        thead {
            background: linear-gradient(135deg, #7A2021, #5a1819);
            color: white;
        }
        
        th {
            padding: 16px;
            text-align: left;
            font-weight: 600;
            font-size: 14px;
        }
        
        td {
            padding: 16px;
            border-bottom: 1px solid #E5E7EB;
        }
        
        tbody tr:hover {
            background: #FEF5E7;
        }
        
        .btn-view {
            background: #3B82F6;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s;
            cursor: pointer;
            border: none;
        }
        
        .btn-view:hover {
            background: #2563EB;
        }
        
        .btn-verify {
            background: #10B981;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            margin-right: 8px;
            transition: all 0.3s;
            cursor: pointer;
            border: none;
        }
        
        .btn-verify:hover {
            background: #059669;
        }
        
        .btn-reject {
            background: #DC2626;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s;
            cursor: pointer;
            border: none;
        }
        
        .btn-reject:hover {
            background: #B91C1C;
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
        }
        
        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 16px;
            max-width: 800px;
            border: 3px solid #C99C8A;
        }
        
        .modal-image {
            max-width: 100%;
            height: auto;
            border-radius: 12px;
            border: 2px solid #C99C8A;
        }
        
        .close {
            color: #7A2021;
            float: right;
            font-size: 32px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: #DC2626;
        }
        
        .debug-info {
            background: #FFF3E0;
            border: 2px solid #F57C00;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<?php include 'sidebar_admin.php'; ?>

<div class="main-content">
    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-4xl font-bold mb-2" style="color: #7A2021;">Verifikasi Pembayaran</h1>
        <p class="text-gray-600">Admin / Verifikasi Pembayaran</p>
    </div>

    <!-- DEBUG INFO -->
    <div class="debug-info">
        <h3 class="font-bold mb-2" style="color: #E65100;">Debug Info:</h3>
        <p class="text-sm">Total data pembayaran: <strong><?= $total_all ?></strong></p>
        <p class="text-sm">Data dengan status 'pending': <strong><?= $total_pending ?></strong></p>
        
        <?php if ($result_all && $total_all > 0): ?>
        <details class="mt-2">
            <summary class="cursor-pointer text-sm font-bold" style="color: #7A2021;">Lihat Semua Data (Debug)</summary>
            <table class="w-full mt-2 text-xs">
                <thead>
                    <tr style="background: #FEF5E7;">
                        <th class="border p-2">ID</th>
                        <th class="border p-2">Order ID</th>
                        <th class="border p-2">Nama</th>
                        <th class="border p-2">Catatan</th>
                        <th class="border p-2">Status</th>
                        <th class="border p-2">Bukti</th>
                        <th class="border p-2">Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result_all->fetch_assoc()): ?>
                    <tr>
                        <td class="border p-2"><?= $row['id'] ?></td>
                        <td class="border p-2"><?= $row['order_id'] ?? 'NULL' ?></td>
                        <td class="border p-2"><?= htmlspecialchars($row['nama']) ?></td>
                        <td class="border p-2"><?= htmlspecialchars($row['catatan']) ?></td>
                        <td class="border p-2">
                            <span style="color: <?= $row['status'] === 'pending' ? '#F59E0B' : ($row['status'] === 'verified' ? '#10B981' : '#DC2626') ?>;">
                                <strong><?= $row['status'] ?></strong>
                            </span>
                        </td>
                        <td class="border p-2 text-xs"><?= htmlspecialchars($row['bukti']) ?></td>
                        <td class="border p-2"><?= $row['tanggal'] ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </details>
        <?php endif; ?>
    </div>

    <?php if (isset($_GET['msg'])): ?>
        <?php if ($_GET['msg'] === 'verified'): ?>
        <div class="border-l-4 p-4 rounded-lg mb-6" style="background: #E8F5E9; border-color: #388E3C;">
            <p class="font-bold" style="color: #388E3C;">✓ Pembayaran berhasil diverifikasi!</p>
        </div>
        <?php elseif ($_GET['msg'] === 'rejected'): ?>
        <div class="border-l-4 p-4 rounded-lg mb-6" style="background: #FFEBEE; border-color: #C62828;">
            <p class="font-bold" style="color: #C62828;">✗ Pembayaran ditolak!</p>
        </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Table -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Order ID</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Telepon</th>
                    <th>Catatan</th>
                    <th>Tanggal</th>
                    <th>Bukti</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result_pending && $total_pending > 0): ?>
                    <?php $no = 1; ?>
                    <?php while ($row = $result_pending->fetch_assoc()): ?>
                    <tr>
                        <td><?= $no++ ?>.</td>
                        <td class="font-bold" style="color: #3B82F6;">
                            #<?= $row['order_id'] ?? '-' ?>
                        </td>
                        <td class="font-semibold" style="color: #7A2021;">
                            <?= htmlspecialchars($row['nama'] ?? '-') ?>
                        </td>
                        <td><?= htmlspecialchars($row['email'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($row['telepon'] ?? '-') ?></td>
                        <td>
                            <div class="max-w-xs">
                                <?= htmlspecialchars($row['catatan'] ?? '-') ?>
                            </div>
                        </td>
                        <td><?= date('d M Y, H:i', strtotime($row['tanggal'])) ?></td>
                        <td>
                            <button onclick="showImage('<?= htmlspecialchars($row['bukti'] ?? '') ?>')" 
                                    class="btn-view">
                                👁️ Lihat Bukti
                            </button>
                        </td>
                        <td>
                            <form method="POST" action="prosesverivikasi.php" style="display: inline;">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <button type="submit" name="action" value="verify" 
                                        class="btn-verify"
                                        onclick="return confirm('Verifikasi pembayaran Order #<?= $row['order_id'] ?? $row['id'] ?>?')">
                                    ✓ Verify
                                </button>
                            </form>
                            
                            <form method="POST" action="prosestolak.php" style="display: inline;">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <button type="submit" name="action" value="reject" 
                                        class="btn-reject"
                                        onclick="return confirm('Tolak pembayaran Order #<?= $row['order_id'] ?? $row['id'] ?>?')">
                                    ✗ Tolak
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="text-center py-12">
                            <div class="text-6xl mb-4"></div>
                            <p class="text-gray-500 font-semibold">Tidak ada pembayaran yang perlu diverifikasi.</p>
                            <p class="text-sm text-gray-400 mt-2">Status pembayaran harus "pending"</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal untuk tampilkan gambar -->
<div id="imageModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal()">&times;</span>
        <h2 class="text-2xl font-bold mb-4" style="color: #7A2021;">Bukti Pembayaran</h2>
        <img id="modalImage" src="" alt="Bukti Pembayaran" class="modal-image">
        <p id="imagePath" class="text-sm text-gray-500 mt-2"></p>
    </div>
</div>

<script>
function showImage(path) {
    const modal = document.getElementById('imageModal');
    const img = document.getElementById('modalImage');
    const pathText = document.getElementById('imagePath');
    
    // Set image source dengan path lengkap
    img.src = path;
    pathText.textContent = 'Path: ' + path;
    
    // Tampilkan modal
    modal.style.display = 'block';
    
    // Handle error jika gambar tidak ditemukan
    img.onerror = function() {
        img.src = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="400" height="300"%3E%3Crect fill="%23FEF5E7" width="400" height="300"/%3E%3Ctext x="50%25" y="50%25" dominant-baseline="middle" text-anchor="middle" font-family="Arial" font-size="20" fill="%237A2021"%3EGambar tidak ditemukan%3C/text%3E%3C/svg%3E';
        pathText.innerHTML = '<span style="color: #DC2626; font-weight: bold;">⚠️ File tidak ditemukan: ' + path + '</span>';
    };
}

function closeModal() {
    document.getElementById('imageModal').style.display = 'none';
}

// Close modal jika klik di luar gambar
window.onclick = function(event) {
    const modal = document.getElementById('imageModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}
</script>

</body>
</html>
