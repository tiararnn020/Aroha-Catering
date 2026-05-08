<?php
require_once 'config.php';

$error = '';
$success = '';

// Redirect jika sudah login
if (isUserLoggedIn()) {
    header("Location: riwayat_pemesanan.php");
    exit;
}

// Proses register
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telepon = trim($_POST['telepon'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $password_confirm = trim($_POST['password_confirm'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    
    // Validasi input
    if (empty($nama) || empty($email) || empty($telepon) || empty($password)) {
        $error = "Semua field wajib diisi!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid!";
    } elseif (strlen($telepon) < 10 || strlen($telepon) > 15) {
        $error = "Nomor telepon harus 10-15 digit!";
    } elseif (!preg_match('/^[0-9]+$/', $telepon)) {
        $error = "Nomor telepon hanya boleh angka!";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter!";
    } elseif ($password !== $password_confirm) {
        $error = "Password dan konfirmasi password tidak cocok!";
    } else {
        // Cek apakah email sudah terdaftar
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = "Email sudah terdaftar! Silakan login atau gunakan email lain.";
            $stmt->close();
        } else {
            $stmt->close();
            
            // Cek apakah telepon sudah terdaftar
            $stmt = $conn->prepare("SELECT id FROM users WHERE telepon = ?");
            $stmt->bind_param("s", $telepon);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $error = "Nomor telepon sudah terdaftar! Silakan gunakan nomor lain.";
                $stmt->close();
            } else {
                $stmt->close();
                
                // Hash password
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert user baru
                $stmt = $conn->prepare("INSERT INTO users (nama, email, telepon, password, alamat, tanggal_daftar) VALUES (?, ?, ?, ?, ?, NOW())");
                $stmt->bind_param("sssss", $nama, $email, $telepon, $password_hash, $alamat);
                
                if ($stmt->execute()) {
                    $user_id = $stmt->insert_id;
                    $stmt->close();
                    
                    // Auto login setelah register
                    $_SESSION['user_logged_in'] = true;
                    $_SESSION['user_id'] = $user_id;
                    $_SESSION['user_email'] = $email;
                    $_SESSION['user_name'] = $nama;
                    $_SESSION['user_telepon'] = $telepon;
                    $_SESSION['user_type'] = 'customer';
                    
                    // Redirect ke form pemesanan atau riwayat
                    header("Location: form_pemesanan.php?registered=1");
                    exit;
                } else {
                    $error = "Gagal mendaftar: " . $stmt->error;
                    $stmt->close();
                }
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
    <title>Register - Aroha Catering</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #FEF5E7 0%, #F9E6B3 50%, #FEF5E7 100%);
        }
        
        .card-shadow {
            box-shadow: 0 20px 60px rgba(122, 32, 33, 0.2);
        }
        
        .input-maroon:focus {
            border-color: #7A2021;
            box-shadow: 0 0 0 3px rgba(122, 32, 33, 0.1);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl card-shadow max-w-2xl w-full p-8 border-2" style="border-color: #C99C8A;">
        <!-- Logo/Header -->
        <div class="text-center mb-8">
            <div class="w-20 h-20 mx-auto mb-4 rounded-full flex items-center justify-center text-4xl" style="background: linear-gradient(135deg, #7A2021, #C47A42);">
                <img src="logo.png" alt="Aroha Catering" class="logo-header">
            </div>
            <h1 class="text-4xl font-bold mb-2" style="color: #7A2021;">Daftar Akun</h1>
            <p class="text-gray-600">Aroha Catering - <span style="color: #C47A42; font-weight: 600;">#enakhalalberkah</span></p>
        </div>

        <!-- Alert Error -->
        <?php if ($error): ?>
        <div class="border-l-4 px-4 py-3 rounded-lg mb-4" style="background-color: #fee; border-color: #7A2021; color: #7A2021;">
            <div class="flex items-center">
                <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                </svg>
                <span class="font-semibold"><?= htmlspecialchars($error) ?></span>
            </div>
        </div>
        <?php endif; ?>

        <!-- Alert Success -->
        <?php if ($success): ?>
        <div class="border-l-4 px-4 py-3 rounded-lg mb-4" style="background-color: #E8F5E9; border-color: #388E3C; color: #388E3C;">
            <div class="flex items-center">
                <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                </svg>
                <span class="font-semibold"><?= htmlspecialchars($success) ?></span>
            </div>
        </div>
        <?php endif; ?>

        <!-- Register Form -->
        <form method="POST" class="space-y-5">
            <!-- Nama Lengkap -->
            <div>
                <label class="block font-medium mb-2" style="color: #7A2021;">Nama Lengkap *</label>
                <input type="text" name="nama" required 
                       value="<?= isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : '' ?>"
                       class="input-maroon w-full px-4 py-3 border-2 rounded-lg outline-none transition"
                       style="border-color: #C99C8A;"
                       placeholder="Masukkan nama lengkap">
            </div>

            <!-- Email & Telepon -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block font-medium mb-2" style="color: #7A2021;">Email *</label>
                    <input type="email" name="email" required 
                           value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>"
                           class="input-maroon w-full px-4 py-3 border-2 rounded-lg outline-none transition"
                           style="border-color: #C99C8A;"
                           placeholder="email@contoh.com">
                </div>
                <div>
                    <label class="block font-medium mb-2" style="color: #7A2021;">Nomor Telepon *</label>
                    <input type="tel" name="telepon" required 
                           value="<?= isset($_POST['telepon']) ? htmlspecialchars($_POST['telepon']) : '' ?>"
                           class="input-maroon w-full px-4 py-3 border-2 rounded-lg outline-none transition"
                           style="border-color: #C99C8A;"
                           placeholder="08xxxxxxxxxx"
                           pattern="[0-9]{10,15}">
                </div>
            </div>

            <!-- Password & Confirm -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block font-medium mb-2" style="color: #7A2021;">Password *</label>
                    <input type="password" name="password" required 
                           class="input-maroon w-full px-4 py-3 border-2 rounded-lg outline-none transition"
                           style="border-color: #C99C8A;"
                           placeholder="Minimal 6 karakter"
                           minlength="6">
                </div>
                <div>
                    <label class="block font-medium mb-2" style="color: #7A2021;">Konfirmasi Password *</label>
                    <input type="password" name="password_confirm" required 
                           class="input-maroon w-full px-4 py-3 border-2 rounded-lg outline-none transition"
                           style="border-color: #C99C8A;"
                           placeholder="Ketik ulang password"
                           minlength="6">
                </div>
            </div>

            <!-- Alamat -->
            <div>
                <label class="block font-medium mb-2" style="color: #7A2021;">Alamat Lengkap (Opsional)</label>
                <textarea name="alamat" rows="3"
                          class="input-maroon w-full px-4 py-3 border-2 rounded-lg outline-none transition"
                          style="border-color: #C99C8A;"
                          placeholder="Masukkan alamat lengkap untuk pengiriman (dapat diisi nanti)"><?= isset($_POST['alamat']) ? htmlspecialchars($_POST['alamat']) : '' ?></textarea>
                <p class="text-xs mt-1" style="color: #C47A42;">💡 Alamat akan mempercepat proses pemesanan Anda</p>
            </div>

            <!-- Submit Button -->
            <button type="submit" name="register" 
                    class="w-full text-white font-bold py-3 rounded-lg transition duration-300 transform hover:scale-105 shadow-lg"
                    style="background: linear-gradient(135deg, #7A2021, #5a1819);">
                🚀 Daftar Sekarang
            </button>
        </form>

        <!-- Divider -->
        <div class="relative my-6">
            <div class="absolute inset-0 flex items-center">
                <div class="w-full border-t" style="border-color: #C99C8A;"></div>
            </div>
            <div class="relative flex justify-center text-sm">
                <span class="px-4 bg-white text-gray-500 font-medium">Atau</span>
            </div>
        </div>

        <!-- Login Link -->
        <div class="text-center text-sm text-gray-600 space-y-2">
            <p>Sudah punya akun? <a href="login.php" class="font-bold hover:underline" style="color: #7A2021;">Login di sini</a></p>
            <p><a href="index.php" class="font-semibold hover:underline" style="color: #C47A42;">← Kembali ke Beranda</a></p>
        </div>

        <!-- Info -->
        <div class="mt-6 p-4 rounded-lg text-sm" style="background: #FEF5E7; border: 2px solid #F9E6B3;">
            <p class="font-bold mb-3" style="color: #7A2021;">✨ Keuntungan Mendaftar:</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2 text-gray-700">
                <div class="flex items-start">
                    <span style="color: #C47A42;" class="mr-2">✓</span>
                    <span>Proses pemesanan lebih cepat</span>
                </div>
                <div class="flex items-start">
                    <span style="color: #C47A42;" class="mr-2">✓</span>
                    <span>Tracking pesanan dengan mudah</span>
                </div>
                <div class="flex items-start">
                    <span style="color: #C47A42;" class="mr-2">✓</span>
                    <span>Riwayat pemesanan tersimpan</span>
                </div>
                <div class="flex items-start">
                    <span style="color: #C47A42;" class="mr-2">✓</span>
                    <span>Notifikasi status pesanan</span>
                </div>
                <div class="flex items-start">
                    <span style="color: #C47A42;" class="mr-2">✓</span>
                    <span>Penawaran khusus member</span>
                </div>
                <div class="flex items-start">
                    <span style="color: #C47A42;" class="mr-2">✓</span>
                    <span>Reorder dengan 1 klik</span>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
