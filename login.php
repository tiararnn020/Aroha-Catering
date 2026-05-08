<?php
require_once 'config.php';

$error = '';
$success = '';

// PROSES LOGOUT - HARUS DI PALING ATAS!
if (isset($_GET['logout']) || isset($_POST['logout'])) {
    // Hapus semua session
    $_SESSION = array();
    
    // Hapus cookie session jika ada
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destroy session
    session_destroy();
    
    // Start session baru untuk message
    session_start();
    $_SESSION['logout_success'] = true;
    
    header("Location: login.php");
    exit;
}

// Redirect jika sudah login
if (isUserLoggedIn() || isAdmin()) {
    $redirect = isAdmin() ? 'dashboard.php' : 'riwayat_pemesanan.php';
    header("Location: $redirect");
    exit;
}

// Pesan logout success
if (isset($_SESSION['logout_success'])) {
    $success = "Logout berhasil! Terima kasih telah menggunakan layanan kami.";
    unset($_SESSION['logout_success']);
}

// Proses login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    // Validasi input
    if (empty($email) || empty($password)) {
        $error = "Email dan password harus diisi!";
    } else {
        // Cek admin khusus
        if ($email === 'aroha.cateringg@gmail.com' && $password === 'khususadminsajaoke') {
            // Login sebagai admin
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = 1;
            $_SESSION['admin_name'] = 'Admin Aroha Catering';
            $_SESSION['admin_email'] = 'aroha.cateringg@gmail.com';
            $_SESSION['admin_telepon'] = '087859889780';
            $_SESSION['user_type'] = 'admin';
            
            header("Location: dashboard.php");
            exit;
        } else {
            // Login sebagai user (cek di tabel users)
            $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND status = 'active' LIMIT 1");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                
                // Verifikasi password
                if (password_verify($password, $user['password'])) {
                    // Set session user
                    $_SESSION['user_logged_in'] = true;
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_name'] = $user['nama'];
                    $_SESSION['user_telepon'] = $user['telepon'];
                    $_SESSION['user_type'] = 'customer';
                    
                    // Update last login
                    $stmt_update = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                    $stmt_update->bind_param("i", $user['id']);
                    $stmt_update->execute();
                    $stmt_update->close();
                    
                    // Redirect ke halaman yang dituju atau riwayat pesanan
                    if (isset($_SESSION['redirect_after_login'])) {
                        $redirect = $_SESSION['redirect_after_login'];
                        unset($_SESSION['redirect_after_login']);
                        header("Location: $redirect");
                    } else {
                        header("Location: riwayat_pemesanan.php");
                    }
                    exit;
                } else {
                    $error = "Email atau password salah!";
                }
            } else {
                $error = "Email atau password salah!";
            }
            $stmt->close();
        }
    }
}

// Pesan dari parameter
if (isset($_GET['msg'])) {
    switch ($_GET['msg']) {
        case 'require_login':
            $error = "Silakan login terlebih dahulu untuk mengakses halaman tersebut!";
            break;
        case 'require_admin':
            $error = "Halaman ini hanya untuk admin!";
            break;
        case 'registered':
            $success = "Pendaftaran berhasil! Silakan login.";
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Aroha Catering</title>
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
        
        .btn-maroon {
            background: linear-gradient(135deg, #7A2021, #5a1819);
        }
        
        .btn-maroon:hover {
            background: linear-gradient(135deg, #5a1819, #7A2021);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(122, 32, 33, 0.3);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl card-shadow max-w-md w-full p-8 border-2" style="border-color: #C99C8A;">
        <!-- Logo/Header -->
        <div class="text-center mb-8">
            <div class="w-24 h-24 mx-auto mb-4 rounded-full flex items-center justify-center text-5xl" style="background: linear-gradient(135deg, #7A2021, #C47A42);">
                <img src="logo.png" alt="Aroha Catering" class="logo-header">
            </div>
            <h1 class="text-4xl font-bold mb-2" style="color: #7A2021;">Selamat Datang</h1>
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

        <!-- Login Form -->
        <form method="POST" class="space-y-6">
            <div>
                <label class="block font-medium mb-2" style="color: #7A2021;">Email *</label>
                <input type="email" name="email" required 
                       class="input-maroon w-full px-4 py-3 border-2 rounded-lg outline-none transition"
                       style="border-color: #C99C8A;"
                       placeholder="Masukkan email Anda"
                       value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
            </div>

            <div>
                <label class="block font-medium mb-2" style="color: #7A2021;">Password *</label>
                <input type="password" name="password" required 
                       class="input-maroon w-full px-4 py-3 border-2 rounded-lg outline-none transition"
                       style="border-color: #C99C8A;"
                       placeholder="Masukkan password Anda">
            </div>

            <button type="submit" name="login" 
                    class="btn-maroon w-full text-white font-bold py-3 rounded-lg transition duration-300 shadow-lg">
                Login Sekarang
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

        <!-- Register & Home Links -->
        <div class="text-center text-sm text-gray-600 space-y-3">
            <p>Belum punya akun? <a href="register.php" class="font-bold hover:underline" style="color: #7A2021;">Daftar Sekarang</a></p>
            <p><a href="form_pemesanan.php" class="font-bold hover:underline" style="color: #C47A42;">Langsung Pesan Tanpa Daftar →</a></p>
            <p><a href="index.php" class="font-semibold hover:underline text-gray-500">← Kembali ke Beranda</a></p>
        </div>
</body>
</html>
