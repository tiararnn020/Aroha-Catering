-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 16, 2025 at 09:51 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `aroha_catering`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_hitung_total_pesanan` (IN `user_email` VARCHAR(255))   BEGIN
    SELECT 
        COUNT(*) as total_pesanan,
        SUM(harga * jumlah) as total_belanja,
        AVG(harga * jumlah) as rata_rata_belanja
    FROM pemesanan_user
    WHERE email = user_email;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_update_status_pesanan` (IN `p_order_id` INT, IN `p_new_status` VARCHAR(50), IN `p_catatan_admin` TEXT)   BEGIN
    UPDATE pemesanan_user 
    SET 
        status = p_new_status,
        catatan_admin = p_catatan_admin
    WHERE id = p_order_id;
    
    SELECT ROW_COUNT() as affected_rows;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `nama` varchar(150) NOT NULL,
  `telepon` varchar(20) DEFAULT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `tanggal_bergabung` date DEFAULT NULL,
  `role` varchar(20) DEFAULT 'Admin',
  `status` enum('active','inactive') DEFAULT 'active',
  `foto` varchar(255) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `nama`, `telepon`, `alamat`, `tanggal_bergabung`, `role`, `status`, `foto`, `email`, `password`) VALUES
(1, 'Admin Aroha', '08123456789', NULL, '2025-12-17', 'Super Admin', 'active', NULL, 'admin@arohacatering.com', 'admin123');

-- --------------------------------------------------------

--
-- Table structure for table `admin_logs`
--

CREATE TABLE `admin_logs` (
  `id` int(11) NOT NULL,
  `admin_email` varchar(255) NOT NULL,
  `action` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(50) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_logs`
--

INSERT INTO `admin_logs` (`id`, `admin_email`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 'aroha.cateringg@gmail.com', 'login', 'Admin login ke dashboard', '127.0.0.1', NULL, '2024-12-17 08:00:00'),
(2, 'aroha.cateringg@gmail.com', 'verify_payment', 'Verifikasi pembayaran DP order #1', '127.0.0.1', NULL, '2024-12-10 10:30:00'),
(3, 'aroha.cateringg@gmail.com', 'update_order_status', 'Update status pesanan #2 menjadi dikirim', '127.0.0.1', NULL, '2024-12-12 14:00:00'),
(4, 'aroha.cateringg@gmail.com', 'add_product', 'Menambahkan produk Snack Box Paket A', '127.0.0.1', NULL, '2024-12-05 11:00:00'),
(5, 'system', 'status_change', 'Order #8 status changed from belum_bayar to menunggu_verifikasi_dp', NULL, NULL, '2025-12-17 01:49:36'),
(6, 'system', 'status_change', 'Order #8 status changed from menunggu_verifikasi_dp to ', NULL, NULL, '2025-12-17 01:57:17'),
(7, 'system', 'status_change', 'Order #8 status changed from  to diproses', NULL, NULL, '2025-12-17 01:57:22'),
(8, 'system', 'status_change', 'Order #8 status changed from diproses to dikirim', NULL, NULL, '2025-12-17 01:57:30'),
(9, 'system', 'status_change', 'Order #10 status changed from menunggu_verifikasi_dp to dikirim', NULL, NULL, '2025-12-17 02:08:30'),
(10, 'system', 'status_change', 'Order #10 status changed from dikirim to selesai', NULL, NULL, '2025-12-17 02:08:34'),
(11, 'system', 'status_change', 'Order #8 status changed from dikirim to selesai', NULL, NULL, '2025-12-17 02:16:19'),
(12, 'system', 'status_change', 'Order #3 status changed from diproses to belum_bayar', NULL, NULL, '2025-12-17 02:37:28'),
(13, 'system', 'status_change', 'Order #4 status changed from menunggu_pelunasan to belum_bayar', NULL, NULL, '2025-12-17 02:37:28'),
(14, 'system', 'status_change', 'Order #7 status changed from selesai to belum_bayar', NULL, NULL, '2025-12-17 02:37:28'),
(15, 'system', 'status_change', 'Order #8 status changed from selesai to belum_bayar', NULL, NULL, '2025-12-17 02:37:28'),
(16, 'system', 'status_change', 'Order #10 status changed from selesai to belum_bayar', NULL, NULL, '2025-12-17 02:37:28'),
(17, 'system', 'status_change', 'Order #13 status changed from belum_bayar to menunggu_verifikasi_dp', NULL, NULL, '2025-12-17 03:20:21'),
(18, 'system', 'status_change', 'Order #13 status changed from menunggu_verifikasi_dp to diproses', NULL, NULL, '2025-12-17 03:20:58'),
(19, 'system', 'status_change', 'Order #15 status changed from belum_bayar to menunggu_verifikasi_dp', NULL, NULL, '2025-12-17 03:41:50'),
(20, 'system', 'status_change', 'Order #15 status changed from menunggu_verifikasi_dp to ', NULL, NULL, '2025-12-17 03:42:55'),
(21, 'system', 'status_change', 'Order #15 status changed from  to diproses', NULL, NULL, '2025-12-17 03:43:13'),
(22, 'system', 'status_change', 'Order #15 status changed from diproses to selesai', NULL, NULL, '2025-12-17 03:43:39'),
(23, 'system', 'status_change', 'Order #12 status changed from belum_bayar to diproses', NULL, NULL, '2025-12-17 03:46:02'),
(24, 'system', 'status_change', 'Order #11 status changed from belum_bayar to diproses', NULL, NULL, '2025-12-17 03:46:05'),
(25, 'system', 'status_change', 'Order #6 status changed from menunggu_verifikasi_dp to diproses', NULL, NULL, '2025-12-17 03:46:08'),
(26, 'system', 'status_change', 'Order #15 status changed from selesai to belum_bayar', NULL, NULL, '2025-12-17 03:47:14');

-- --------------------------------------------------------

--
-- Table structure for table `buktiupload`
--

CREATE TABLE `buktiupload` (
  `id` int(11) NOT NULL,
  `deskripsi` varchar(150) NOT NULL,
  `bukti` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `buktiupload`
--

INSERT INTO `buktiupload` (`id`, `deskripsi`, `bukti`, `created_at`) VALUES
(1, 'DP', 'IMG_1849.JPG', '2025-11-30 00:15:25'),
(2, 'DP', 'IMG_1849.JPG', '2025-11-30 01:33:11'),
(3, 'DP', 'IMG_1849.JPG', '2025-11-30 01:51:55'),
(4, 'DP', 'IMG_1849.JPG', '2025-11-30 02:03:56'),
(5, 'DP', 'IMG_1849.JPG', '2025-11-30 02:04:08'),
(6, 'DP', 'IMG_1849.JPG', '2025-11-30 02:04:25'),
(7, 'DP', 'IMG_1849.JPG', '2025-11-30 02:19:09'),
(8, 'DP', 'IMG_1849.JPG', '2025-11-30 03:20:56'),
(9, 'DP', 'IMG_1849.JPG', '2025-11-30 04:00:58'),
(10, 'DP', '.png', '2025-12-02 02:41:42'),
(11, 'DP', 'user.png', '2025-12-03 06:31:21');

-- --------------------------------------------------------

--
-- Table structure for table `kategori_produk`
--

CREATE TABLE `kategori_produk` (
  `id` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL,
  `slug` varchar(100) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `icon` varchar(50) DEFAULT NULL,
  `urutan` int(11) DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kategori_produk`
--

INSERT INTO `kategori_produk` (`id`, `nama_kategori`, `slug`, `deskripsi`, `icon`, `urutan`, `status`) VALUES
(1, 'Nusantara', 'nusantara', 'Menu tradisional khas Nusantara dengan cita rasa Indonesia', '🇮🇩', 1, 'active'),
(2, 'Timur Tengah', 'timur-tengah', 'Menu khas Timur Tengah dengan rempah pilihan', '🌙', 2, 'active'),
(3, 'Tumpeng', 'tumpeng', 'Tumpeng untuk berbagai acara syukuran dan perayaan', '🎉', 3, 'active'),
(4, 'Prasmanan', 'prasmanan', 'Menu prasmanan untuk acara besar', '🍽️', 4, 'active'),
(5, 'Nasi Kotak', 'nasi-kotak', 'Nasi kotak praktis untuk berbagai kebutuhan', '📦', 5, 'active'),
(6, 'Snack Box', 'snack-box', 'Snack box untuk acara meeting dan seminar', '🎁', 6, 'active'),
(7, 'Lainnya', 'lainnya', 'Menu lainnya sesuai request', '✨', 7, 'active');

-- --------------------------------------------------------

--
-- Table structure for table `login_pelanggan`
--

CREATE TABLE `login_pelanggan` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `telepon` varchar(20) DEFAULT NULL,
  `tanggal` timestamp NOT NULL DEFAULT current_timestamp(),
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `login_pelanggan`
--

INSERT INTO `login_pelanggan` (`id`, `nama`, `email`, `telepon`, `tanggal`, `password`) VALUES
(1, 'lailimagfiro', 'lailimagfiro@gmail.com', '085678345123', '2025-11-25 20:28:36', ''),
(2, 'lailinovia', 'lailinovia@gmail.com', '082334789890', '2025-11-25 20:35:01', ''),
(3, 'Dea Indah Lestari', 'deindh@gmail.com', '081123456789', '2025-11-26 01:27:23', ''),
(4, 'lailimagfiro', 'lailimagfiro@gmail.com', '082334789890', '2025-11-26 01:35:34', ''),
(5, 'lailimagfiro', 'lailimagfiro@gmail.com', '082334789890', '2025-11-26 01:46:00', ''),
(6, 'demidemik', 'demidemik@gmail.com', '089456798321', '2025-11-29 20:40:20', ''),
(7, 'lailiyyy Magfiroh Nov', 'lailiinoviaa99@gmil.com', '082345678123', '2025-11-30 03:17:13', ''),
(8, 'lailiyyy Magfiroh Nov', 'lailiinoviaa99@gmil.com', '089567234567', '2025-11-30 15:04:35', ''),
(9, 'lailiyyy Magfiroh Nov', 'lailiinoviaa99@gmil.com', '089567234567', '2025-11-30 15:22:39', ''),
(10, 'lailiyyy Magfiroh Nov', 'lailiinoviaa99@gmail.com', '082345678123', '2025-11-30 15:32:37', ''),
(11, 'lailiyyy Magfiroh Nov', 'lailiinoviaa99@gmil.com', '082345678123', '2025-12-02 02:40:49', ''),
(12, 'lailiyyy Magfiroh', 'lailinoviaaa3@gmail.com', '081234567890', '2025-12-10 00:29:28', ''),
(13, 'lailiyyy Magfiroh Nov', 'lailimaghfirohnovia@gmail.com', '082345678123', '2025-12-15 15:22:23', ''),
(14, 'lailiyyy Magfiroh Nov', 'lailimaghfirohnovia@gmail.com', '082345678123', '2025-12-15 16:21:55', ''),
(15, 'lailiyyy Magfiroh Nov', 'lailimaghfirohnovia@gmail.com', '082345678123', '2025-12-15 16:31:47', ''),
(16, 'lailiyyy Magfiroh Nov', 'lailimaghfirohnovia@gmail.com', '082345678123', '2025-12-15 16:36:25', ''),
(17, 'lailiyyy Magfiroh Nov', 'lailimaghfirohnovia@gmail.com', '082345678123', '2025-12-15 18:55:59', ''),
(18, 'AdminArohaCateringg', 'aroha.cateringg@gmail.com', 'khususadminsajaoke', '2025-12-15 21:04:01', ''),
(19, 'Andre', 'andresaputraaa19@gmail.com', '08122138213823892', '2025-12-16 11:56:03', '');

-- --------------------------------------------------------

--
-- Table structure for table `menu`
--

CREATE TABLE `menu` (
  `id` int(11) NOT NULL,
  `nama` varchar(150) NOT NULL,
  `deskripsi` text NOT NULL,
  `gambar` varchar(255) NOT NULL,
  `link` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu`
--

INSERT INTO `menu` (`id`, `nama`, `deskripsi`, `gambar`, `link`) VALUES
(1, 'NASI BIRYANI', 'Nasi biryani khas Timur Tengah dengan bumbu rempah premium.', 'nasi_biryani.png', 'menu.php#menu-timur-tengah'),
(2, 'NASI KUNING', 'Menu untuk syukuran & perayaan dengan rasa yang menggugah selera.', 'nasi_kuning1.JPG', 'tambahmenu2.php'),
(3, 'TUMPENGAN', 'Tumpeng dengan pilihan ukuran dan lauk variatif. Pas untuk berbagai acara.', 'tumpeng1.png', 'tambahmenu4.php');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','success','warning','danger') NOT NULL DEFAULT 'info',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `order_id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES
(1, 1, 1, 'Pembayaran DP Diverifikasi', 'Pembayaran DP Anda untuk order #1 telah diverifikasi. Pesanan Anda sedang diproses.', 'success', 1, '2024-12-10 10:30:00'),
(2, 1, 1, 'Pesanan Selesai', 'Pesanan Anda #1 telah selesai dikirim. Terima kasih telah mempercayai Aroha Catering!', 'success', 1, '2024-12-15 15:00:00'),
(3, 2, 2, 'Pesanan Dalam Pengiriman', 'Pesanan Anda #2 sedang dalam proses pengiriman. Mohon ditunggu.', 'info', 0, '2024-12-12 14:00:00'),
(4, 3, 3, 'Status Pesanan #3 Diupdate', 'Status pesanan Anda berubah menjadi: belum_bayar', 'info', 0, '2025-12-17 02:37:28'),
(5, 4, 4, 'Status Pesanan #4 Diupdate', 'Status pesanan Anda berubah menjadi: belum_bayar', 'info', 0, '2025-12-17 02:37:28'),
(6, 2, 7, 'Status Pesanan #7 Diupdate', 'Status pesanan Anda berubah menjadi: belum_bayar', 'info', 0, '2025-12-17 02:37:28'),
(7, 8, 13, 'Status Pesanan #13 Diupdate', 'Status pesanan Anda berubah menjadi: menunggu_verifikasi_dp', 'info', 0, '2025-12-17 03:20:21'),
(8, 8, 13, 'Status Pesanan #13 Diupdate', 'Status pesanan Anda berubah menjadi: diproses', 'info', 0, '2025-12-17 03:20:58'),
(9, 6, NULL, 'Status Pesanan #15 Diupdate', 'Status pesanan Anda berubah menjadi: menunggu_verifikasi_dp', 'info', 0, '2025-12-17 03:41:50'),
(10, 6, NULL, 'Status Pesanan #15 Diupdate', 'Status pesanan Anda berubah menjadi: ', 'info', 0, '2025-12-17 03:42:55'),
(11, 6, NULL, 'Status Pesanan #15 Diupdate', 'Status pesanan Anda berubah menjadi: diproses', 'info', 0, '2025-12-17 03:43:13'),
(12, 6, NULL, 'Status Pesanan #15 Diupdate', 'Status pesanan Anda berubah menjadi: selesai', 'info', 0, '2025-12-17 03:43:39'),
(13, 6, 12, 'Status Pesanan #12 Diupdate', 'Status pesanan Anda berubah menjadi: diproses', 'info', 0, '2025-12-17 03:46:02'),
(14, 6, 11, 'Status Pesanan #11 Diupdate', 'Status pesanan Anda berubah menjadi: diproses', 'info', 0, '2025-12-17 03:46:05'),
(15, 1, 6, 'Status Pesanan #6 Diupdate', 'Status pesanan Anda berubah menjadi: diproses', 'info', 0, '2025-12-17 03:46:08'),
(16, 6, NULL, 'Status Pesanan #15 Diupdate', 'Status pesanan Anda berubah menjadi: belum_bayar', 'info', 0, '2025-12-17 03:47:14');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL DEFAULT 1,
  `menu_name` varchar(255) NOT NULL,
  `harga_satuan` decimal(15,2) NOT NULL,
  `jumlah` int(11) NOT NULL DEFAULT 1,
  `keterangan` text DEFAULT NULL,
  `total_harga` decimal(15,2) NOT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `menu_name`, `harga_satuan`, `jumlah`, `keterangan`, `total_harga`, `status`, `created_at`) VALUES
(1, 1, 'Nasi Kotak Premium', 15000.00, 25, 'Untuk meeting siang ini jam 12.00', 375000.00, 'completed', '2024-12-10 08:00:00'),
(2, 1, 'Nasi Kuning', 20000.00, 30, 'Acara syukuran besok pagi', 600000.00, 'pending', '2024-12-17 09:00:00'),
(3, 1, 'Tumpengan', 500000.00, 1, NULL, 500000.00, 'pending', '2025-12-17 01:49:01'),
(4, 1, 'Nasi Kuning', 20000.00, 1, NULL, 20000.00, 'pending', '2025-12-17 02:00:07'),
(5, 1, 'Nasi Kotak', 15000.00, 1, NULL, 15000.00, 'pending', '2025-12-17 02:09:37'),
(6, 1, 'Nasi Kabsah', 25000.00, 1, NULL, 25000.00, 'pending', '2025-12-17 02:33:43');

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `nama` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `telepon` varchar(50) NOT NULL,
  `alamat` text NOT NULL,
  `catatan` text DEFAULT NULL,
  `tanggal` datetime NOT NULL DEFAULT current_timestamp(),
  `bukti` varchar(255) NOT NULL,
  `jenis` enum('DP','PELUNASAN') NOT NULL DEFAULT 'DP',
  `jumlah` decimal(15,2) DEFAULT NULL,
  `status` enum('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pembayaran`
--

INSERT INTO `pembayaran` (`id`, `order_id`, `nama`, `email`, `telepon`, `alamat`, `catatan`, `tanggal`, `bukti`, `jenis`, `jumlah`, `status`, `verified_by`, `verified_at`) VALUES
(1, 1, 'John Doe', 'john@email.com', '081234567890', 'Jl. Merpati No. 10, Sidoarjo', 'DP: Pembayaran DP 30% untuk pesanan Nasi Kotak', '2024-12-10 10:00:00', 'uploads/bukti_dp_1_123456.jpg', 'DP', 225000.00, 'verified', NULL, NULL),
(2, 1, 'John Doe', 'john@email.com', '081234567890', 'Jl. Merpati No. 10, Sidoarjo', 'PELUNASAN: Pembayaran pelunasan 70%', '2024-12-14 15:00:00', 'uploads/bukti_lunas_1_123457.jpg', 'PELUNASAN', 525000.00, 'verified', NULL, NULL),
(3, 2, 'Jane Smith', 'jane@email.com', '082345678901', 'Jl. Kenari No. 20, Surabaya', 'DP: DP untuk Prasmanan pernikahan', '2024-12-12 11:00:00', 'uploads/bukti_dp_2_123458.jpg', 'DP', 1050000.00, 'verified', NULL, NULL),
(4, 6, 'John Doe', 'john@email.com', '081234567890', 'Jl. Merpati No. 10, Sidoarjo', 'DP: DP 30% Nasi Lemak untuk rapat', '2024-12-17 09:00:00', 'uploads/bukti_dp_6_123459.jpg', 'DP', 150000.00, 'verified', NULL, NULL),
(5, NULL, 'cdvd', 'andresaputraaa19@gmail.com', '087859889780', 'dfvcddc', 'DP: ', '2025-12-17 01:49:36', 'uploads/bukti_DP_order8_1765910976.jpg', 'DP', NULL, 'verified', NULL, NULL),
(6, 13, 'contoh', 'contoh@gmail.com', '087859889783', 'cddcv', 'DP: Pembayaran DP untuk order #13', '2025-12-17 03:20:21', '1765916421_6941bf0540062.png', 'DP', 6000.00, 'verified', NULL, NULL),
(7, NULL, 'Paulus CSS', 'andresaputraaa19@gmail.com', '087859889780', 'cxcddc', 'DP: Pembayaran DP untuk order #15', '2025-12-17 03:41:50', '1765917710_6941c40e92b5d.png', 'DP', 90000.00, 'verified', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pemesanan_user`
--

CREATE TABLE `pemesanan_user` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `nama_pemesan` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `telepon` varchar(50) NOT NULL,
  `alamat` text NOT NULL,
  `nama_pesanan` varchar(255) NOT NULL,
  `detail_pesanan` text DEFAULT NULL,
  `jumlah` int(11) NOT NULL DEFAULT 1,
  `harga` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` enum('belum_bayar','menunggu_verifikasi_dp','diproses','dikirim','menunggu_pelunasan','menunggu_verifikasi_pelunasan','selesai','review','dibatalkan') NOT NULL DEFAULT 'belum_bayar',
  `tanggal_pesan` datetime NOT NULL DEFAULT current_timestamp(),
  `tanggal_acara` date DEFAULT NULL,
  `produk_id` int(11) DEFAULT NULL,
  `catatan_admin` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pemesanan_user`
--

INSERT INTO `pemesanan_user` (`id`, `user_id`, `nama_pemesan`, `email`, `telepon`, `alamat`, `nama_pesanan`, `detail_pesanan`, `jumlah`, `harga`, `status`, `tanggal_pesan`, `tanggal_acara`, `produk_id`, `catatan_admin`) VALUES
(1, 1, 'John Doe', 'john@email.com', '081234567890', 'Jl. Merpati No. 10, Sidoarjo', 'Nasi Kotak Premium', 'Untuk acara kantor, kirim jam 11.00 WIB', 50, 15000.00, 'selesai', '2024-12-10 09:00:00', '2024-12-15', NULL, NULL),
(2, 2, 'Jane Smith', 'jane@email.com', '082345678901', 'Jl. Kenari No. 20, Surabaya', 'Prasmanan Lengkap', 'Acara pernikahan, tolong disiapkan untuk 100 orang', 100, 35000.00, 'dikirim', '2024-12-12 10:00:00', '2024-12-20', NULL, NULL),
(3, 3, 'Budi Santoso', 'budi@email.com', '083456789012', 'Jl. Cendrawasih No. 5, Gedangan', 'Nasi Biryani', 'Untuk gathering keluarga sore hari', 30, 25000.00, 'belum_bayar', '2024-12-14 11:00:00', '2024-12-18', NULL, NULL),
(4, 4, 'Siti Aminah', 'siti@email.com', '084567890123', 'Jl. Anggrek No. 15, Waru', 'Nasi Kuning', 'Syukuran anak, diantar pagi hari', 40, 20000.00, 'belum_bayar', '2024-12-15 12:00:00', '2024-12-19', NULL, NULL),
(5, 5, 'Ahmad Fauzi', 'ahmad@email.com', '085678901234', 'Jl. Melati No. 25, Taman', 'Tumpeng', 'Tumpeng besar untuk acara HUT perusahaan', 1, 500000.00, 'belum_bayar', '2024-12-16 13:00:00', '2024-12-22', NULL, NULL),
(6, 1, 'John Doe', 'john@email.com', '081234567890', 'Jl. Merpati No. 10, Sidoarjo', 'Nasi Lemak', 'Pesanan untuk rapat internal', 25, 20000.00, 'diproses', '2024-12-17 08:00:00', '2024-12-21', NULL, NULL),
(7, 2, 'Jane Smith', 'jane@email.com', '082345678901', 'Jl. Kenari No. 20, Surabaya', 'Nasi Kabsah', 'Menu spesial untuk tamu dari luar kota', 35, 25000.00, 'belum_bayar', '2024-12-11 14:00:00', '2024-12-16', NULL, NULL),
(8, NULL, 'cdvd', 'andresaputraaa19@gmail.com', '087859889780', 'dfvcddc', 'Prasmanan', 'dsdsd', 1, 3507000.00, 'belum_bayar', '2025-12-17 01:48:21', NULL, NULL, NULL),
(9, NULL, 'aaaa', 'budi@gmail.com', '087859889780', 'sdssd', 'Nasi Kotak', 'dsdsa', 10, 8000.00, 'belum_bayar', '2025-12-17 02:05:40', NULL, NULL, NULL),
(10, NULL, 'aaaa', 'budi@gmail.com', '087859889780', 'adasdasd', 'nasi goreng', 'dsdsd', 1, 10000.00, 'belum_bayar', '2025-12-17 02:08:04', NULL, NULL, NULL),
(11, 6, 'cdvd', 'andresaputraaa19@gmail.com', '087859889780', 'dfvcddc', 'Nasi Biryani', 'dsdsd', 1, 25000.00, 'diproses', '2025-12-17 02:34:14', '2025-12-18', NULL, NULL),
(12, 6, 'cdvd', 'andresaputraaa19@gmail.com', '087859889780', 'dfvcddc', 'Nasi Biryani', 'dsdsd', 1, 25000.00, 'diproses', '2025-12-17 02:43:29', '0000-00-00', NULL, NULL),
(13, 8, 'contoh', 'contoh@gmail.com', '087859889783', 'cddcv', 'Nasi Kuning', 'cscsc', 1, 20000.00, 'diproses', '2025-12-17 03:20:07', '2025-12-20', NULL, NULL),
(14, NULL, 'contoh', 'contoh@gmail.com', '087859889783', 'sdsd', 'Nasi Kebuli', 'csfsd', 1, 35000.00, 'belum_bayar', '2025-12-17 03:22:32', '2025-12-19', NULL, NULL);

--
-- Triggers `pemesanan_user`
--
DELIMITER $$
CREATE TRIGGER `tr_log_status_change` AFTER UPDATE ON `pemesanan_user` FOR EACH ROW BEGIN
    IF OLD.status != NEW.status THEN
        INSERT INTO admin_logs (admin_email, action, description, created_at)
        VALUES (
            'system',
            'status_change',
            CONCAT('Order #', NEW.id, ' status changed from ', OLD.status, ' to ', NEW.status),
            NOW()
        );
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `tr_notify_status_change` AFTER UPDATE ON `pemesanan_user` FOR EACH ROW BEGIN
    IF OLD.status != NEW.status AND NEW.user_id IS NOT NULL THEN
        INSERT INTO notifications (user_id, order_id, title, message, type, created_at)
        VALUES (
            NEW.user_id,
            NEW.id,
            CONCAT('Status Pesanan #', NEW.id, ' Diupdate'),
            CONCAT('Status pesanan Anda berubah menjadi: ', NEW.status),
            'info',
            NOW()
        );
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `product`
--

CREATE TABLE `product` (
  `id` int(11) NOT NULL,
  `nama` varchar(150) NOT NULL,
  `deskripsi` text NOT NULL,
  `gambar` varchar(255) NOT NULL,
  `link` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `produk`
--

CREATE TABLE `produk` (
  `id` int(11) NOT NULL,
  `nama` varchar(255) NOT NULL,
  `slug` varchar(255) DEFAULT NULL,
  `deskripsi` text NOT NULL,
  `harga` decimal(15,2) NOT NULL,
  `harga_diskon` decimal(15,2) DEFAULT NULL,
  `kategori` varchar(100) NOT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `status` enum('Publish','Draft') NOT NULL DEFAULT 'Publish',
  `stok` int(11) DEFAULT NULL,
  `minimal_order` int(11) DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `produk`
--

INSERT INTO `produk` (`id`, `nama`, `slug`, `deskripsi`, `harga`, `harga_diskon`, `kategori`, `gambar`, `status`, `stok`, `minimal_order`, `created_at`, `updated_at`) VALUES
(11, 'Nasi Kotak Premium', 'nasi-kotak-premium', 'Nasi kotak dengan berbagai pilihan lauk yang dapat disesuaikan. Harga terjangkau mulai dari Rp. 15.000. Pilihan lauk: ayam/telur, tahu, sambel, telur, lalapan, dan lauk lainnya.', 15000.00, NULL, 'Nasi Kotak', '1765914628_nasi_kabsah.png', 'Publish', NULL, 20, '2025-12-17 01:45:40', '2025-12-17 02:50:28'),
(12, 'Snack Box Paket A', 'snack-box-paket-a', 'Snack box praktis untuk acara dengan isi: roti sandwich, kue basah, air mineral, buah segar, dan tisu.', 12000.00, NULL, 'Snack Box', NULL, 'Publish', NULL, 30, '2025-12-17 01:45:40', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_type` enum('text','number','boolean','json') NOT NULL DEFAULT 'text',
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_type`, `description`) VALUES
(1, 'site_name', 'Aroha Catering', 'text', 'Nama website'),
(2, 'site_tagline', '#enakhalalberkah', 'text', 'Tagline website'),
(3, 'site_email', 'aroha.cateringg@gmail.com', 'text', 'Email kontak'),
(4, 'site_phone', '087859889780', 'text', 'Nomor telepon/WhatsApp'),
(5, 'site_address', 'Jl. Melati Raya No. 5, Congkop, Keboansikep, Kec. Gedangan, Kabupaten Sidoarjo, Jawa Timur 61254', 'text', 'Alamat lengkap'),
(6, 'bank_name', 'BCA', 'text', 'Nama bank untuk transfer'),
(7, 'bank_account_number', '054906453826', 'text', 'Nomor rekening'),
(8, 'bank_account_name', 'Aroha Catering', 'text', 'Nama pemilik rekening'),
(9, 'dp_percentage', '30', 'number', 'Persentase DP (%)'),
(10, 'min_order', '20', 'number', 'Minimal pemesanan (porsi)'),
(11, 'order_deadline', '2', 'number', 'Deadline pemesanan (H-x hari)'),
(12, 'instagram_url', 'https://www.instagram.com/aroha.catering/', 'text', 'URL Instagram'),
(13, 'facebook_url', 'https://www.facebook.com/aroha.catering', 'text', 'URL Facebook'),
(14, 'tiktok_url', 'https://www.tiktok.com/@aroha.catering', 'text', 'URL TikTok'),
(15, 'google_maps_embed', '', 'text', 'Embed code Google Maps'),
(16, 'maintenance_mode', '0', 'boolean', 'Mode maintenance (0=off, 1=on)');

-- --------------------------------------------------------

--
-- Table structure for table `testimoni`
--

CREATE TABLE `testimoni` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `nama_menu` varchar(150) DEFAULT NULL,
  `rating` int(11) DEFAULT NULL,
  `komentar` text DEFAULT NULL,
  `tanggal` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `testimoni`
--

INSERT INTO `testimoni` (`id`, `nama`, `nama_menu`, `rating`, `komentar`, `tanggal`) VALUES
(1, '', '', 5, 'makanannya enak', '2025-11-25 23:08:29'),
(2, 'Pelanggan', 'Nasi Briyani', 4, 'makanan nya enak bgt', '2025-11-25 23:17:34'),
(3, 'Pelanggan', 'Nasi Briyani', 4, 'masakan enak', '2025-11-25 23:31:49'),
(4, '', '', 0, '', '2025-12-13 19:28:02'),
(5, 'Pelanggan', 'Nasi Briyani', 4, 'dd', '2025-12-16 18:35:06'),
(6, 'Pelanggan', 'Nasi Briyani', 4, 'vdddv', '2025-12-16 19:03:02');

-- --------------------------------------------------------

--
-- Table structure for table `ulasan`
--

CREATE TABLE `ulasan` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `order_id` int(11) DEFAULT NULL,
  `nama_produk` varchar(255) NOT NULL,
  `rating` int(1) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `review` text NOT NULL,
  `nama_reviewer` varchar(255) DEFAULT NULL,
  `email_reviewer` varchar(255) DEFAULT NULL,
  `tanggal` datetime NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'approved'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ulasan`
--

INSERT INTO `ulasan` (`id`, `user_id`, `order_id`, `nama_produk`, `rating`, `review`, `nama_reviewer`, `email_reviewer`, `tanggal`, `status`) VALUES
(1, 1, 1, 'Nasi Kotak Premium', 5, 'Makanannya enak sekali! Nasi hangatnya pas, lauk ayamnya gurih dan bumbunya meresap sempurna. Porsi juga banyak dan mengenyangkan. Pasti order lagi!', 'John Doe', 'john@email.com', '2024-12-15 16:00:00', 'approved'),
(2, 2, 7, 'Nasi Kabsah', 5, 'Pengiriman tepat waktu dan rasanya juara. Bumbunya khas Timur Tengah banget, nasinya wangi dan tidak terlalu berminyak. Tamu-tamu sangat puas!', 'Jane Smith', 'jane@email.com', '2024-12-16 17:00:00', 'approved'),
(3, 3, 3, 'Nasi Biryani', 4, 'Enak dan porsinya pas. Cuma agak pedas buat saya, tapi overall rasanya mantap. Kemasannya juga rapi dan higienis.', 'Budi Santoso', 'budi@email.com', '2024-12-14 18:00:00', 'approved'),
(4, 1, NULL, 'Prasmanan Lengkap', 5, 'Menu lengkap dan enak semua! Dari ayam, daging, sayuran semuanya fresh dan lezat. Cocok banget untuk acara besar. Recommended!', 'John Doe', 'john@email.com', '2024-12-13 19:00:00', 'approved'),
(5, 4, NULL, 'Nasi Kuning', 5, 'Cateringnya rapi, bersih, dan rasanya juara. Nasi kuningnya gurih, lauknya lengkap. Untuk harga segini sangat worth it!', 'Siti Aminah', 'siti@email.com', '2024-12-12 20:00:00', 'approved'),
(6, 5, NULL, 'Bakaran Aroha Catering', 4, 'Ayam bakarnya enak, bumbu meresap. Sambalnya mantap pedas. Cuma mungkin bisa lebih banyak lalapannya. Overall puas!', 'Ahmad Fauzi', 'ahmad@email.com', '2024-12-11 21:00:00', 'approved');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `telepon` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `alamat` text DEFAULT NULL,
  `tanggal_daftar` datetime NOT NULL DEFAULT current_timestamp(),
  `last_login` datetime DEFAULT NULL,
  `status` enum('active','inactive','banned') NOT NULL DEFAULT 'active',
  `foto_profil` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama`, `email`, `telepon`, `password`, `alamat`, `tanggal_daftar`, `last_login`, `status`, `foto_profil`) VALUES
(1, 'John Doe', 'john@email.com', '081234567890', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jl. Merpati No. 10, Sidoarjo, Jawa Timur', '2024-12-01 10:00:00', NULL, 'active', NULL),
(2, 'Jane Smith', 'jane@email.com', '082345678901', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jl. Kenari No. 20, Surabaya, Jawa Timur', '2024-12-02 11:00:00', NULL, 'active', NULL),
(3, 'Budi Santoso', 'budi@email.com', '083456789012', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jl. Cendrawasih No. 5, Gedangan, Sidoarjo', '2024-12-03 12:00:00', NULL, 'active', NULL),
(4, 'Siti Aminah', 'siti@email.com', '084567890123', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jl. Anggrek No. 15, Waru, Sidoarjo', '2024-12-04 13:00:00', NULL, 'active', NULL),
(5, 'Ahmad Fauzi', 'ahmad@email.com', '085678901234', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jl. Melati No. 25, Taman, Sidoarjo', '2024-12-05 14:00:00', NULL, 'active', NULL),
(6, 'Paulus CSS', 'andresaputraaa19@gmail.com', '087859889780', '$2y$10$eFENI.f4vY.NhGBAZyVg0uZvwqWjx8IORP3iWGMMqI9YRHxnYXMya', 'cxcddc', '2025-12-17 01:47:44', '2025-12-17 03:33:13', 'active', NULL),
(7, 'Andre S.M', 'tes@gmail.com', '08327328372724', '$2y$10$Wq3SSI15IfJOCp5O8YYLtOSfHKJJZ1jVmkOuHnGQ/VHoj9HuAEDsq', 'surabya', '2025-12-17 02:02:21', NULL, 'active', NULL),
(8, 'contoh', 'contoh@gmail.com', '087859889783', '$2y$10$EKDM/9PPqTV8nQdJgWIYuepCEqPXhUHMC/h.LrtlTxd.bfHGGz1mq', 'cddcv', '2025-12-17 03:19:18', '2025-12-17 03:25:13', 'active', NULL);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_customer_aktif`
-- (See below for the actual view)
--
CREATE TABLE `v_customer_aktif` (
`id` int(11)
,`nama` varchar(255)
,`email` varchar(255)
,`telepon` varchar(50)
,`jumlah_pesanan` bigint(21)
,`total_belanja` decimal(47,2)
,`pesanan_terakhir` datetime
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_penjualan_bulanan`
-- (See below for the actual view)
--
CREATE TABLE `v_penjualan_bulanan` (
`bulan` varchar(7)
,`jumlah_order` bigint(21)
,`total_penjualan` decimal(47,2)
,`rata_rata_order` decimal(29,6)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_produk_terlaris`
-- (See below for the actual view)
--
CREATE TABLE `v_produk_terlaris` (
`nama_pesanan` varchar(255)
,`jumlah_order` bigint(21)
,`total_porsi` decimal(32,0)
,`total_penjualan` decimal(47,2)
);

-- --------------------------------------------------------

--
-- Structure for view `v_customer_aktif`
--
DROP TABLE IF EXISTS `v_customer_aktif`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_customer_aktif`  AS SELECT `u`.`id` AS `id`, `u`.`nama` AS `nama`, `u`.`email` AS `email`, `u`.`telepon` AS `telepon`, count(`p`.`id`) AS `jumlah_pesanan`, sum(`p`.`harga` * `p`.`jumlah`) AS `total_belanja`, max(`p`.`tanggal_pesan`) AS `pesanan_terakhir` FROM (`users` `u` left join `pemesanan_user` `p` on(`u`.`email` = `p`.`email`)) GROUP BY `u`.`id`, `u`.`nama`, `u`.`email`, `u`.`telepon` HAVING `jumlah_pesanan` > 0 ORDER BY sum(`p`.`harga` * `p`.`jumlah`) DESC ;

-- --------------------------------------------------------

--
-- Structure for view `v_penjualan_bulanan`
--
DROP TABLE IF EXISTS `v_penjualan_bulanan`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_penjualan_bulanan`  AS SELECT date_format(`pemesanan_user`.`tanggal_pesan`,'%Y-%m') AS `bulan`, count(0) AS `jumlah_order`, sum(`pemesanan_user`.`harga` * `pemesanan_user`.`jumlah`) AS `total_penjualan`, avg(`pemesanan_user`.`harga` * `pemesanan_user`.`jumlah`) AS `rata_rata_order` FROM `pemesanan_user` WHERE `pemesanan_user`.`status` = 'selesai' GROUP BY date_format(`pemesanan_user`.`tanggal_pesan`,'%Y-%m') ORDER BY date_format(`pemesanan_user`.`tanggal_pesan`,'%Y-%m') DESC ;

-- --------------------------------------------------------

--
-- Structure for view `v_produk_terlaris`
--
DROP TABLE IF EXISTS `v_produk_terlaris`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_produk_terlaris`  AS SELECT `pemesanan_user`.`nama_pesanan` AS `nama_pesanan`, count(0) AS `jumlah_order`, sum(`pemesanan_user`.`jumlah`) AS `total_porsi`, sum(`pemesanan_user`.`harga` * `pemesanan_user`.`jumlah`) AS `total_penjualan` FROM `pemesanan_user` WHERE `pemesanan_user`.`status` = 'selesai' GROUP BY `pemesanan_user`.`nama_pesanan` ORDER BY count(0) DESC LIMIT 0, 10 ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `admin_logs`
--
ALTER TABLE `admin_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `admin_email` (`admin_email`),
  ADD KEY `created_at` (`created_at`);

--
-- Indexes for table `buktiupload`
--
ALTER TABLE `buktiupload`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `kategori_produk`
--
ALTER TABLE `kategori_produk`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nama_kategori` (`nama_kategori`),
  ADD KEY `slug` (`slug`);

--
-- Indexes for table `login_pelanggan`
--
ALTER TABLE `login_pelanggan`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `menu`
--
ALTER TABLE `menu`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `is_read` (`is_read`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `email` (`email`),
  ADD KEY `status` (`status`),
  ADD KEY `idx_pembayaran_status_tanggal` (`status`,`tanggal`);

--
-- Indexes for table `pemesanan_user`
--
ALTER TABLE `pemesanan_user`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `email` (`email`),
  ADD KEY `status` (`status`),
  ADD KEY `tanggal_pesan` (`tanggal_pesan`),
  ADD KEY `idx_pemesanan_status_tanggal` (`status`,`tanggal_pesan`),
  ADD KEY `fk_produk_id` (`produk_id`);

--
-- Indexes for table `product`
--
ALTER TABLE `product`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `produk`
--
ALTER TABLE `produk`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kategori` (`kategori`),
  ADD KEY `status` (`status`),
  ADD KEY `slug` (`slug`),
  ADD KEY `idx_produk_kategori_status` (`kategori`,`status`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `testimoni`
--
ALTER TABLE `testimoni`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ulasan`
--
ALTER TABLE `ulasan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `nama_produk` (`nama_produk`),
  ADD KEY `rating` (`rating`),
  ADD KEY `idx_ulasan_rating` (`rating`,`tanggal`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `telepon` (`telepon`),
  ADD KEY `status` (`status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `admin_logs`
--
ALTER TABLE `admin_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `buktiupload`
--
ALTER TABLE `buktiupload`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `kategori_produk`
--
ALTER TABLE `kategori_produk`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `login_pelanggan`
--
ALTER TABLE `login_pelanggan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `menu`
--
ALTER TABLE `menu`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `pemesanan_user`
--
ALTER TABLE `pemesanan_user`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `product`
--
ALTER TABLE `product`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `produk`
--
ALTER TABLE `produk`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `testimoni`
--
ALTER TABLE `testimoni`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `ulasan`
--
ALTER TABLE `ulasan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `pemesanan_user` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `pembayaran_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `pemesanan_user` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `pemesanan_user`
--
ALTER TABLE `pemesanan_user`
  ADD CONSTRAINT `fk_produk_id` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `pemesanan_user_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `pemesanan_user_ibfk_2` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ulasan`
--
ALTER TABLE `ulasan`
  ADD CONSTRAINT `ulasan_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ulasan_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `pemesanan_user` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
