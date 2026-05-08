<?php
include "config.php";

// =========================
// PROSES INSERT HANYA JIKA ADA POST
// =========================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama      = $_POST['nama'] ?? '';
    $nama_menu = $_POST['nama_menu'] ?? '';
    $rating    = $_POST['rating'] ?? '';
    $komentar  = $_POST['komentar'] ?? '';

    $nama      = trim($nama);
    $nama_menu = trim($nama_menu);
    $rating    = trim($rating);
    $komentar  = trim($komentar);

    if ($nama === '' || $nama_menu === '' || $komentar === '' || $rating === '' || $rating === '0') {
        echo "ERROR: Data tidak lengkap";
        exit;
    }

    $stmt = mysqli_prepare($conn, "INSERT INTO testimoni (nama, nama_menu, rating, komentar) VALUES (?, ?, ?, ?)");
    if (!$stmt) {
        echo "ERROR: " . mysqli_error($conn);
        exit;
    }

    mysqli_stmt_bind_param($stmt, "ssis", $nama, $nama_menu, $rating, $komentar);

    if (mysqli_stmt_execute($stmt)) {

    // =========================
    // INTEGRASI: SIMPAN JUGA KE TABEL ULASAN
    // (tanpa ubah struktur tabel & tanpa ubah struktur halaman)
    // =========================
    $stmt2 = mysqli_prepare($conn, "INSERT INTO ulasan (nama_produk, rating, review, nama_reviewer) VALUES (?, ?, ?, ?)");
    if (!$stmt2) {
        echo "ERROR: " . mysqli_error($conn);
        exit;
    }

    $nama_produk   = $nama_menu;      // testimoni.nama_menu -> ulasan.nama_produk
    $review        = $komentar;       // testimoni.komentar -> ulasan.review
    $nama_reviewer = $nama;           // testimoni.nama -> ulasan.nama_reviewer
    $rating_int    = (int)$rating;    // pastikan int

    mysqli_stmt_bind_param($stmt2, "siss", $nama_produk, $rating_int, $review, $nama_reviewer);

    if (!mysqli_stmt_execute($stmt2)) {
        echo "ERROR: " . mysqli_stmt_error($stmt2);
        exit;
    }

    echo "OK";
} else {
    echo "ERROR: " . mysqli_stmt_error($stmt);
}
exit;
}

// =========================
// AMBIL TESTIMONI DARI DB (UNTUK DITAMPILKAN DI KANAN)
// =========================
$testimoni_rows = [];
$q = mysqli_query($conn, "SELECT nama, nama_menu, rating, komentar FROM testimoni ORDER BY id DESC");
if ($q) {
    while ($row = mysqli_fetch_assoc($q)) {
        $testimoni_rows[] = $row;
    }
}

// =========================
// DATA MENU UNTUK DROPDOWN (FIX: harga pakai key 'harga' saja)
// =========================
// 'harga' harus angka (integer). 'label' untuk teks tampilan.
$menus = [
    ["nama" => "Nasi Biryani",        "harga" => 25000,   "label" => "start from Rp.25.000",                 "qty" => 1, "img" => "nasi_biryani.png"],
    ["nama" => "Nasi Kuning",         "harga" => 20000,   "label" => "start from Rp.20.000",                 "qty" => 1, "img" => "nasi_kuning2.png"],
    ["nama" => "Nasi Lemak",          "harga" => 20000,   "label" => "start from Rp.20.000",                 "qty" => 1, "img" => "nasi_lemak1.png"],
    ["nama" => "Nasi Bakar",          "harga" => 22000,   "label" => "start from Rp.22.000",                 "qty" => 1, "img" => "ayam_bakar1.png"],
    ["nama" => "Nasi Kotak Mix Lauk", "harga" => 15000,   "label" => "start from Rp.15.000",                 "qty" => 1, "img" => "nasi_kotak2.png"],
    ["nama" => "Nasi Sambelan",       "harga" => 15000,   "label" => "start from Rp.15.000",                 "qty" => 1, "img" => "nasi_sambelan1.png"],
    ["nama" => "Nasi Kabsah",         "harga" => 25000,   "label" => "start from Rp.25.000",                 "qty" => 1, "img" => "nasi_kabsah.png"],
    ["nama" => "Nasi Kebuli",         "harga" => 25000,   "label" => "start from Rp.25.000",                 "qty" => 1, "img" => "nasi_kebuli.png"],
    ["nama" => "Tumpengan",           "harga" => 400000,  "label" => "start from Rp.400.000",                "qty" => 1, "img" => "tumpeng1.png"],
    ["nama" => "Prasmanan",           "harga" => 3000000, "label" => "start from Rp.3.000.000 (50 porsi)",   "qty" => 1, "img" => "prasmanan.png"],
];

$defaultMenu = $menus[0];

// helper aman untuk label (kalau kosong)
if (!isset($defaultMenu['label']) || trim($defaultMenu['label']) === '') {
    $defaultMenu['label'] = 'Rp.' . number_format((int)$defaultMenu['harga'], 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Testimoni - Aroha Catering</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body { font-family: "Poppins", sans-serif; }

        .custom-navbar {
            background-color: #ffffff;
            padding-top: 12px;
            padding-bottom: 12px;
            transition: 0.3s ease-in-out;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .logo-header { height: 52px; }

        .menu-header .nav-link {
            font-weight: 600;
            font-size: 14px;
            margin-left: 18px;
            letter-spacing: 0.5px;
            color: #7A2021 !important;
            position: relative;
        }

        .header-offset { padding-top: 140px !important; }

        .section-title { color: #d4a017; font-weight: 700; font-size: 13px; }
        .big-title { font-size: 32px; font-weight: 700; }

        .testi-card {
            border: 1px solid #c7a598;
            padding: 20px;
            border-radius: 5px;
            background: #fff;
        }

        #testimoni { padding-top: 0px; }

        footer {
            background: #7A2021;
            color: white;
            padding: 50px 0;
        }
        footer a { color: white; }

        .footer-social {
            margin-top: 12px;
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .footer-social a {
            display: inline-flex;
            width: 30px;
            height: 30px;
            border: 1px solid rgba(255,255,255,0.7);
            border-radius: 4px;
            align-items: center;
            justify-content: center;
            transition: 0.2s ease;
        }
        .footer-social a:hover { transform: translateY(-2px); border-color: #fff; }
        .footer-social img { width: 16px; height: 16px; object-fit: contain; }

        .comment-box {
            background: #faece8;
            padding: 25px;
            border-radius: 5px;
            border: 1px solid #e0bcae;
        }
        .btn-submit { background: #6f2c2c; color: white; border: none; }
        .product-img { width: 70px; height: 70px; border-radius: 5px; object-fit: cover; }

        @media (max-width: 768px) {
            .menu-header .nav-link { margin-left: 0; margin-bottom: 5px; }
            .bg-maroon { padding-top: 100px; }
        }

        .menu-header .nav-link.active,
        .menu-header .nav-link:focus,
        .menu-header .nav-link:active { color: #B30000 !important; }

        .menu-header .nav-link.active {
            background-color: #7A2021;
            color: #ffffff !important;
            border-radius: 4px;
            padding: 8px 14px !important;
        }

        .menu-header .nav-link:hover { color: #7A2021 !important; }

        .menu-header .dropdown-toggle::after {
            display: inline-block !important;
            position: static !important;
            margin-left: 6px !important;
            margin-top: 0 !important;
            vertical-align: middle !important;
            border-top: 5px solid #7A2021;
            border-right: 5px solid transparent;
            border-left: 5px solid transparent;
        }
        .menu-header .nav-link.active.dropdown-toggle::after { border-top-color: #fff !important; }

        .bg-maroon { background-color: #6f2c2c !important; }

        #ratingStars span { color: #ccc; transition: 0.2s; }
        #ratingStars span.active { color: #d4a017; }

        /* KOTAK PANAH POJOK KANAN ATAS (BOOTSTRAP DROPDOWN) */
        .menu-switch {
            position: absolute;
            top: 14px;
            right: 14px;
        }
        .menu-switch .menu-btn {
            width: 42px;
            height: 38px;
            border: 1px solid #e0bcae;
            background: #fff;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            padding: 0;
        }
        .menu-switch .menu-btn:focus { box-shadow: none; }
        .menu-switch .arrow {
            font-size: 16px;
            color: #7A2021;
            line-height: 1;
            user-select: none;
        }

        /* Optional: biar dropdown ga kepanjangan */
        .menu-switch .dropdown-menu{
            max-height: 320px;
            overflow-y: auto;
        }

        /* HILANGKAN PANAH DEFAULT BOOTSTRAP (BIAR PANAH CUMA 1) */
        .menu-switch .dropdown-toggle::after {
            display: none !important;
        }

        /* TOAST */
        .toast-wrap {
            position: fixed;
            top: 16px;
            right: 16px;
            z-index: 99999;
        }
        .toast {
            border: 1px solid rgba(0,0,0,0.08);
            box-shadow: 0 10px 30px rgba(0,0,0,0.12);
            border-radius: 12px;
        }
        .toast-header { border-bottom: 1px solid rgba(0,0,0,0.06); }

        /* foto user testimoni biar kecil & rapi */
        .user-testi-img{
        width: 48px;
        height: 48px;
        object-fit: cover;
        flex: 0 0 48px; /* biar ga melebar */
        }

    </style>
</head>
<body>

<!-- HEADER / NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark custom-navbar fixed-top">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center" href="index.php">
      <img src="logo.png" alt="Aroha Catering" class="logo-header">
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
      <ul class="navbar-nav menu-header">

        <li class="nav-item">
          <a class="nav-link" href="index.php">HOME</a>
        </li>

        <li class="nav-item">
          <a class="nav-link" href="tentang_kami.php">ABOUT US</a>
        </li>

        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="menu.php" data-bs-toggle="dropdown">OUR MENU</a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="menu.php#menu-nusantara">Menu Nusantara</a></li>
            <li><a class="dropdown-item" href="menu.php#menu-timur-tengah">Menu Timur Tengah</a></li>
            <li><a class="dropdown-item" href="menu.php#menu-lainnya">Lainnya</a></li>
          </ul>
        </li>

        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="peraturan_pemesanan.php" data-bs-toggle="dropdown">INFO PEMESANAN</a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="peraturan_pemesanan.php">Ketentuan Pemesanan</a></li>
            <li><a class="dropdown-item" href="login.php#cara-pesan">Pemesanan</a></li>
            <li><a class="dropdown-item" href="status_pesanan.php">Status Pemesanan</a></li>
          </ul>
        </li>

        <li class="nav-item">
          <a class="nav-link" href="testimoni.php">TESTIMONI</a>
        </li>

        <li class="nav-item">
          <a class="nav-link" href="hubungi_kami.php">HUBUNGI KAMI</a>
        </li>

      </ul>
    </div>
  </div>
</nav>

<script>
const navLinks = document.querySelectorAll('.nav-link');
navLinks.forEach(link => {
  link.addEventListener('click', function() {
    navLinks.forEach(l => l.classList.remove('active'));
    this.classList.add('active');
  });
});
</script>

<!-- SECTION TESTIMONI -->
<section id="testimoni" class="bg-maroon py-5 header-offset">
    <div class="container">
        <h1 class="fw-bold mb-3" style="color:#f9d28c; font-size:42px;">
            TESTIMONI
        </h1>

        <p class="text-white fs-5" style="max-width: 1018px;">
            Aroha Catering selalu berkomitmen memberikan layanan terbaik
            dengan cita rasa yang konsisten, pengemasan rapi, serta ketepatan waktu pengiriman.
            Berikut adalah beberapa ulasan dari klien yang pernah menggunakan layanan kami.
        </p>
    </div>
</section>

<!-- TANGGAPAN PELANGGAN -->
<div class="container my-5">
    <p class="section-title">TANGGAPAN PELANGGAN</p>
    <h2 class="big-title">SEMUA TESTIMONI DARI<br/>PELANGGAN TERBAIK</h2>
    <p class="mt-2">Berikan ulasan terbaik anda!</p>

    <div class="row mt-4">
        <!-- FORM -->
        <div class="col-lg-6">
            <div class="comment-box position-relative">

                <!-- MENU SWITCH: DROP KE BAWAH (BOOTSTRAP) -->
                <div class="dropdown menu-switch">
                    <button class="btn menu-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="arrow">▼</span>
                    </button>

                    <ul class="dropdown-menu dropdown-menu-end">
                        <?php foreach ($menus as $i => $m): ?>
                            <?php
                                $label = $m['label'] ?? ('Rp.' . number_format((int)$m['harga'], 0, ',', '.'));
                            ?>
                            <li>
                                <button
                                    type="button"
                                    class="dropdown-item menu-item <?= $i === 0 ? 'active' : '' ?>"
                                    data-nama="<?= htmlspecialchars($m['nama']) ?>"
                                    data-harga="<?= (int)$m['harga'] ?>"
                                    data-label="<?= htmlspecialchars($label) ?>"
                                    data-qty="<?= (int)$m['qty'] ?>"
                                    data-img="<?= htmlspecialchars($m['img']) ?>"
                                >
                                    <?= htmlspecialchars($m['nama']) ?>
                                </button>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <form id="reviewForm" method="POST" action="testimoni.php">

                    <!-- Nama Produk -->
                    <div class="d-flex align-items-center mb-3">
                        <img id="productImg" src="<?= htmlspecialchars($defaultMenu['img']) ?>" class="product-img me-3" alt="<?= htmlspecialchars($defaultMenu['nama']) ?>" />
                        <div>
                            <strong id="productName"><?= htmlspecialchars($defaultMenu['nama']) ?></strong><br>
                            <small id="productMeta"><?= htmlspecialchars($defaultMenu['label']) ?> • <?= (int)$defaultMenu['qty'] ?>x</small>
                        </div>
                    </div>

                    <!-- HIDDEN: Nama Menu -->
                    <input type="hidden" name="nama_menu" id="namaMenuInput" value="<?= htmlspecialchars($defaultMenu['nama']) ?>">

                    <!-- HIDDEN: Nama User -->
                    <input type="hidden" name="nama" value="Pelanggan">

                    <label class="fw-bold">Rating</label>
                    <div id="ratingStars" class="rating" style="font-size: 30px; cursor: pointer;">
                        <span data-value="1">★</span>
                        <span data-value="2">★</span>
                        <span data-value="3">★</span>
                        <span data-value="4">★</span>
                        <span data-value="5">★</span>
                    </div>

                    <input type="hidden" name="rating" id="ratingInput" value="0">

                    <label class="fw-bold">Komentar</label>
                    <textarea name="komentar" class="form-control mb-3" rows="5" placeholder="Tambahkan Komentar..." required></textarea>

                    <button type="submit" class="btn btn-submit px-4">Kirim Ulasan</button>

                </form>

            </div>
        </div>

        <!-- TESTIMONI LIST -->
        <div class="col-lg-6">
            <section id="testimoni-list" class="mb-4">
                <?php if (!empty($testimoni_rows)): ?>
                    <?php foreach ($testimoni_rows as $t): ?>
                        <?php
                            $nama = htmlspecialchars($t['nama'] ?? '');
                            $menu = htmlspecialchars($t['nama_menu'] ?? '');
                            $komentar = htmlspecialchars($t['komentar'] ?? '');
                            $rating = (int)($t['rating'] ?? 0);
                            if ($rating < 1) $rating = 1;
                            if ($rating > 5) $rating = 5;
                            $starsText = trim(str_repeat('★ ', $rating) . str_repeat('☆ ', 5 - $rating));
                        ?>
                        <div class="testi-card mb-3">
                            <div class="rating mb-2"><?= $starsText ?></div>
                            <p><?= $komentar ?></p>
                            <div class="d-flex align-items-center mt-3">
                                <img src="usertesti.png" class="rounded-circle me-3 user-testi-img" alt="<?= $nama ?>" />
                                <div>
                                    <strong><?= strtoupper($nama) ?></strong><br>
                                    <small><?= $menu ?></small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="testi-card mb-3">
                        <p class="mb-0">Belum ada testimoni.</p>
                    </div>
                <?php endif; ?>
            </section>
        </div>

    </div>
</div>

<!-- TOAST CONTAINER -->
<div class="toast-wrap">
    <div id="appToast" class="toast align-items-center" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="2200">
        <div class="toast-header">
            <strong class="me-auto" id="toastTitle">Notifikasi</strong>
            <small class="text-muted" id="toastTime">baru saja</small>
            <button type="button" class="btn-close ms-2 mb-1" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-body" id="toastBody">
            Pesan notifikasi...
        </div>
    </div>
</div>

<!-- FOOTER -->
<footer>
    <div class="container">
        <div class="row">
            <div class="col-md-6">
                <h5 class="fw-bold">INFORMASI</h5>
                <p>Untuk informasi lebih lengkap bisa hubungi salah satu sosial media dibawah ini</p>

                <div class="footer-social">
                    <a href="https://www.facebook.com/share/1BevDz8NSC/" target="_blank" rel="noopener noreferrer" aria-label="Facebook Aroha">
                    <img src="facebookaroha.png" alt="Facebook">
                    </a>

                    <a href="https://www.tiktok.com/@aroha.catering?_r=1&_t=ZS-92BsRkZzUM1" target="_blank" rel="noopener noreferrer" aria-label="TikTok Aroha">
                    <img src="tiktokaroha.png" alt="TikTok">
                    </a>

                    <a href="https://www.instagram.com/aroha.catering?igsh=amJlaG1yNXgydGY3" target="_blank" rel="noopener noreferrer" aria-label="Instagram Aroha">
                    <img src="instagramaroha.png" alt="Instagram">
                    </a>
                </div>
            </div>

            <div class="col-md-6 text-md-end">
                <h5 class="fw-bold">CONTACT US</h5>
                <p>Jl. Melati Raya Gedangan Sidoarjo</p>
                <p>0878-5988-9780</p>
            </div>
        </div>

        <hr>

        <div class="d-flex justify-content-between small pt-2">
            <span>ALLRIGHT RESERVED – AROHA CATERING</span>
            <span>DISCLAIMER &nbsp;&nbsp; PRIVACY POLICY &nbsp;&nbsp; TERM OF USE</span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// TOAST HELPER
function showToast(message, type = "success") {
    const toastEl = document.getElementById("appToast");
    const toastTitle = document.getElementById("toastTitle");
    const toastBody = document.getElementById("toastBody");

    toastBody.classList.remove("text-success", "text-danger", "text-warning");

    if (type === "success") {
        toastTitle.textContent = "Berhasil";
        toastBody.classList.add("text-success");
    } else if (type === "error") {
        toastTitle.textContent = "Gagal";
        toastBody.classList.add("text-danger");
    } else {
        toastTitle.textContent = "Info";
        toastBody.classList.add("text-warning");
    }

    toastBody.textContent = message;

    const toast = bootstrap.Toast.getOrCreateInstance(toastEl);
    toast.show();
}

// Submit review AJAX
document.getElementById("reviewForm").addEventListener("submit", async function(e) {
    e.preventDefault();

    const formData = new FormData(this);

    try {
        const response = await fetch("testimoni.php", { method: "POST", body: formData });
        const result = (await response.text()).trim();

        if (result === "OK") {
            showToast("Review berhasil dikirim!", "success");
            setTimeout(() => location.reload(), 900);
        } else {
            showToast("Terjadi error: " + result, "error");
        }
    } catch (err) {
        showToast("Koneksi bermasalah. Coba lagi.", "error");
    }
});

// Rating bintang
const stars = document.querySelectorAll("#ratingStars span");
const ratingInput = document.getElementById("ratingInput");

stars.forEach((star) => {
    star.addEventListener("click", () => {
        const rating = star.getAttribute("data-value");
        ratingInput.value = rating;

        stars.forEach((s, index) => {
            if (index < rating) s.classList.add("active");
            else s.classList.remove("active");
        });
    });
});

// MENU DROPDOWN -> update produk
const productImg = document.getElementById("productImg");
const productName = document.getElementById("productName");
const productMeta = document.getElementById("productMeta");
const namaMenuInput = document.getElementById("namaMenuInput");

document.querySelectorAll(".menu-item").forEach((btn) => {
    btn.addEventListener("click", () => {
        const nama  = btn.getAttribute("data-nama");
        const img   = btn.getAttribute("data-img");
        const qty   = btn.getAttribute("data-qty");
        const label = btn.getAttribute("data-label"); // teks "start from ..."

        productName.textContent = nama;
        productMeta.textContent = `${label} • ${qty}x`;
        productImg.src = img;
        productImg.alt = nama;

        namaMenuInput.value = nama;

        // reset rating
        ratingInput.value = "0";
        stars.forEach(s => s.classList.remove("active"));

        // highlight active item
        document.querySelectorAll(".menu-item").forEach(x => x.classList.remove("active"));
        btn.classList.add("active");
    });
});
</script>

</body>
</html>
