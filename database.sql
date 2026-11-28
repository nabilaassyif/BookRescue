-- ==========================================
-- Database Schema & Sample Data BookRescue
-- ==========================================

CREATE DATABASE IF NOT EXISTS `book_rescue` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `book_rescue`;

-- Tabel Users
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `avatar_class` VARCHAR(50) DEFAULT 'rina'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Notifikasi (Inbox - Nabila)
CREATE TABLE IF NOT EXISTS `notifikasi` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `judul` VARCHAR(255) NOT NULL,
  `deskripsi` TEXT NOT NULL,
  `icon` VARCHAR(100) NOT NULL,
  `warna` VARCHAR(50) NOT NULL,
  `dibaca` TINYINT(1) DEFAULT 0,
  `dibuat_pada` DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Transaksi (Riwayat Transaksi - Nabila)
CREATE TABLE IF NOT EXISTS `transaksi` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `judul` VARCHAR(255) NOT NULL,
  `subjudul` VARCHAR(255) DEFAULT '',
  `tipe` VARCHAR(50) NOT NULL,
  `status` VARCHAR(50) NOT NULL,
  `harga` DECIMAL(12,2) NOT NULL,
  `tanggal` DATETIME NOT NULL,
  `cover_class` VARCHAR(50) DEFAULT '',
  `cover_text` TEXT DEFAULT '',
  `cover_image` VARCHAR(255) DEFAULT '',
  `metode_pembayaran` VARCHAR(100) DEFAULT 'Transfer Bank BCA',
  `metode_pengiriman` VARCHAR(100) DEFAULT 'JNE Regular',
  `no_resi` VARCHAR(100) DEFAULT 'BR-8829102491'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Forum (Chat Forum - Nabila)
CREATE TABLE IF NOT EXISTS `forum` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(255) NOT NULL,
  `deskripsi` TEXT NOT NULL,
  `dibuat_oleh` INT DEFAULT 1,
  `dibuat_pada` DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Anggota Forum
CREATE TABLE IF NOT EXISTS `forum_anggota` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `forum_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `peran` VARCHAR(50) DEFAULT 'anggota'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Pesan Forum (Chat Forum - Nabila)
CREATE TABLE IF NOT EXISTS `forum_pesan` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `forum_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `pesan` TEXT NOT NULL,
  `dibuat_pada` DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- Data Sampel / Dummy Data
-- ==========================================

INSERT INTO `users` (`id`, `nama`, `email`, `avatar_class`) VALUES
(1, 'Nabila Assyifa', 'nabila@bookrescue.com', 'rina'),
(2, 'Aldi Pratama', 'aldi@gmail.com', 'aldi'),
(3, 'Rina Wijaya', 'rina@gmail.com', 'rina'),
(4, 'Bima Santoso', 'bima@gmail.com', 'bima'),
(5, 'Maya Lestari', 'maya@gmail.com', 'maya');

INSERT INTO `notifikasi` (`id`, `user_id`, `judul`, `deskripsi`, `icon`, `warna`, `dibaca`, `dibuat_pada`) VALUES
(1, 1, 'Buku Baru Tersedia di Komunitas', 'Buku Struktur Data edisi 2023 baru saja dibagikan oleh anggota forum.', 'fa-solid fa-share-nodes', 'blue', 0, NOW()),
(2, 1, 'Pesanan Buku Fisika Berhasil', 'Pembayaran transaksi #BR-7712 telah berhasil diverifikasi oleh sistem.', 'fa-solid fa-cart-shopping', 'orange', 0, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(3, 1, 'Buku Telah Dikirim', 'Penjual telah mengirimkan buku Laskar Pelangi melalui kurir JNE.', 'fa-solid fa-box', 'green', 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(4, 1, 'Promo Donasi Buku', 'Dapatkan badge penyelamat buku dengan mendonasikan minimal 2 buku bekas bulan ini.', 'fa-solid fa-tags', 'purple', 1, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(5, 1, 'Pesan Baru di Forum Teknik', 'Aldi membalas di utas diskusi Buku Kuliah Teknik.', 'fa-solid fa-message', 'blue', 1, DATE_SUB(NOW(), INTERVAL 5 DAY));

INSERT INTO `transaksi` (`id`, `user_id`, `judul`, `subjudul`, `tipe`, `status`, `harga`, `tanggal`, `cover_class`, `cover_text`, `cover_image`, `metode_pembayaran`, `metode_pengiriman`, `no_resi`) VALUES
(1, 1, 'Biologi SMA 12', '(Kurikulum Merdeka)', 'buy', 'completed', 75000, '2025-09-12 14:32:00', 'tx-cover-biologi', '', '../img/sampulbukubiologi.webp', 'Transfer Bank BCA', 'JNE Regular', 'BR-8829102491'),
(2, 1, 'Dilan 1990 Edisi Revisi', '', 'buy', 'completed', 85000, '2025-09-08 10:15:00', 'tx-cover-dilan', 'DILAN\n1990\nFidi Baiq', '', 'GoPay', 'SiCepat Ekspres', 'BR-8829102492'),
(3, 1, 'Laskar Pelangi', '(Andrea Hirata)', 'sell', 'completed', 65000, '2025-09-05 16:20:00', 'tx-cover-laskar', 'LASKAR\nPELANGI', '../img/sampulbukulaskar.webp', 'Saldo BookRescue', 'J&T Express', 'BR-8829102493'),
(4, 1, 'Filosofi Teras', '', 'donation', 'processing', 0, '2025-09-02 09:45:00', 'tx-cover-filosofi', 'FILOSOFI\nTERAS', '', 'Donasi Bebas Biaya', 'Kurir Relawan', 'BR-8829102494'),
(5, 1, 'Bumi Manusia', '(Pramoedya Ananta Toer)', 'buy', 'cancelled', 55000, '2025-08-28 11:05:00', 'tx-cover-bumi', 'BUMI\nMANUSIA', '', 'Transfer Bank Mandiri', 'JNE Regular', 'BR-8829102495');

INSERT INTO `forum` (`id`, `nama`, `deskripsi`, `dibuat_oleh`, `dibuat_pada`) VALUES
(1, 'Buku Kuliah Teknik', 'Diskusi seputar buku kuliah teknik, berbagi file, tanya jawab, dan info seputar perkuliahan.', 1, '2025-09-01 08:00:00');

INSERT INTO `forum_anggota` (`id`, `forum_id`, `user_id`, `peran`) VALUES
(1, 1, 1, 'admin'),
(2, 1, 2, 'anggota'),
(3, 1, 3, 'anggota'),
(4, 1, 4, 'anggota'),
(5, 1, 5, 'anggota');

INSERT INTO `forum_pesan` (`id`, `forum_id`, `user_id`, `pesan`, `dibuat_pada`) VALUES
(1, 1, 3, 'Halo semua! Ada yang punya PDF buku Struktur Data dan Algoritma edisi terbaru?', '2025-09-12 09:12:00'),
(2, 1, 1, 'Aku punya kak, versi tahun 2023. Mau dikirim lewat Google Drive?', '2025-09-12 09:15:00'),
(3, 1, 4, 'Boleh banget! Makasih banyak yaa 🙏', '2025-09-12 09:17:00'),
(4, 1, 5, 'Aku juga lagi nyari buku Kalkulus, kalau ada yang punya boleh share disini yaa', '2025-09-12 09:20:00'),
(5, 1, 1, 'Aku ada versi digitalnya, nanti aku upload di Google Drive. Link-nya aku share ya.', '2025-09-12 09:24:00'),
(6, 1, 2, 'Makasih banyak semua! Forum ini sangat membantu 🙌', '2025-09-12 09:26:00');
