<?php
/**
 * Koneksi Database BookRescue
 * Mendukung MySQL (default XAMPP/MAMP/LAMP) dengan fallback otomatis ke SQLite
 * jika MySQL belum aktif, sehingga aplikasi dapat berjalan langsung tanpa setup rumit.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$dbHost = '127.0.0.1';
$dbPort = '3306';
$dbName = 'book_rescue';
$dbUser = 'root';
$dbPass = '';

$pdo = null;

// Coba koneksi MySQL terlebih dahulu
try {
    // Coba koneksi langsung ke database book_rescue
    $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    // Jika database belum ada, coba buat database di MySQL
    try {
        $rootDsn = "mysql:host={$dbHost};port={$dbPort};charset=utf8mb4";
        $tempPdo = new PDO($rootDsn, $dbUser, $dbPass);
        $tempPdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
        $tempPdo = null;

        $pdo = new PDO("mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e2) {
        // Jika server MySQL tidak aktif, fallback otomatis ke SQLite
        $sqliteFile = __DIR__ . '/book_rescue.sqlite';
        $pdo = new PDO("sqlite:" . $sqliteFile, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
}

$conn = $pdo;

// Inisialisasi Tabel & Data Awal secara otomatis jika belum ada
$isSqlite = ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite');

if ($isSqlite) {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nama TEXT NOT NULL,
            email TEXT NOT NULL,
            avatar_class TEXT DEFAULT 'rina'
        );

        CREATE TABLE IF NOT EXISTS notifikasi (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            judul TEXT NOT NULL,
            deskripsi TEXT NOT NULL,
            icon TEXT NOT NULL,
            warna TEXT NOT NULL,
            dibaca INTEGER DEFAULT 0,
            dibuat_pada DATETIME NOT NULL
        );

        CREATE TABLE IF NOT EXISTS transaksi (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            judul TEXT NOT NULL,
            subjudul TEXT DEFAULT '',
            tipe TEXT NOT NULL,
            status TEXT NOT NULL,
            harga REAL NOT NULL,
            tanggal DATETIME NOT NULL,
            cover_class TEXT DEFAULT '',
            cover_text TEXT DEFAULT '',
            cover_image TEXT DEFAULT '',
            metode_pembayaran TEXT DEFAULT 'Transfer Bank BCA',
            metode_pengiriman TEXT DEFAULT 'JNE Regular',
            no_resi TEXT DEFAULT 'BR-8829102491'
        );

        CREATE TABLE IF NOT EXISTS forum (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nama TEXT NOT NULL,
            deskripsi TEXT NOT NULL,
            dibuat_oleh INTEGER DEFAULT 1,
            dibuat_pada DATETIME NOT NULL
        );

        CREATE TABLE IF NOT EXISTS forum_anggota (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            forum_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            peran TEXT DEFAULT 'anggota'
        );

        CREATE TABLE IF NOT EXISTS forum_pesan (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            forum_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            pesan TEXT NOT NULL,
            dibuat_pada DATETIME NOT NULL
        );
    ");
} else {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL,
            avatar_class VARCHAR(50) DEFAULT 'rina'
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS notifikasi (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            judul VARCHAR(255) NOT NULL,
            deskripsi TEXT NOT NULL,
            icon VARCHAR(100) NOT NULL,
            warna VARCHAR(50) NOT NULL,
            dibaca TINYINT(1) DEFAULT 0,
            dibuat_pada DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS transaksi (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            judul VARCHAR(255) NOT NULL,
            subjudul VARCHAR(255) DEFAULT '',
            tipe VARCHAR(50) NOT NULL,
            status VARCHAR(50) NOT NULL,
            harga DECIMAL(12,2) NOT NULL,
            tanggal DATETIME NOT NULL,
            cover_class VARCHAR(50) DEFAULT '',
            cover_text TEXT DEFAULT '',
            cover_image VARCHAR(255) DEFAULT '',
            metode_pembayaran VARCHAR(100) DEFAULT 'Transfer Bank BCA',
            metode_pengiriman VARCHAR(100) DEFAULT 'JNE Regular',
            no_resi VARCHAR(100) DEFAULT 'BR-8829102491'
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS forum (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama VARCHAR(255) NOT NULL,
            deskripsi TEXT NOT NULL,
            dibuat_oleh INT DEFAULT 1,
            dibuat_pada DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS forum_anggota (
            id INT AUTO_INCREMENT PRIMARY KEY,
            forum_id INT NOT NULL,
            user_id INT NOT NULL,
            peran VARCHAR(50) DEFAULT 'anggota'
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS forum_pesan (
            id INT AUTO_INCREMENT PRIMARY KEY,
            forum_id INT NOT NULL,
            user_id INT NOT NULL,
            pesan TEXT NOT NULL,
            dibuat_pada DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
}

// Seed data user jika masih kosong
$checkUser = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
if ((int)$checkUser === 0) {
    // 1. Data Users
    $pdo->exec("
        INSERT INTO users (id, nama, email, avatar_class) VALUES
        (1, 'Nabila Assyifa', 'nabila@bookrescue.com', 'rina'),
        (2, 'Aldi Pratama', 'aldi@gmail.com', 'aldi'),
        (3, 'Rina Wijaya', 'rina@gmail.com', 'rina'),
        (4, 'Bima Santoso', 'bima@gmail.com', 'bima'),
        (5, 'Maya Lestari', 'maya@gmail.com', 'maya');
    ");

    // 2. Data Notifikasi
    $now = date('Y-m-d H:i:s');
    $kemarin = date('Y-m-d H:i:s', strtotime('-1 day 10:15:00'));
    $lalu = date('Y-m-d H:i:s', strtotime('-3 days 14:00:00'));

    $stmtNotif = $pdo->prepare("
        INSERT INTO notifikasi (user_id, judul, deskripsi, icon, warna, dibaca, dibuat_pada) VALUES
        (1, 'Buku Baru Tersedia di Komunitas', 'Buku Struktur Data edisi 2023 baru saja dibagikan oleh anggota forum.', 'fa-solid fa-share-nodes', 'blue', 0, ?),
        (1, 'Pesanan Buku Fisika Berhasil', 'Pembayaran transaksi #BR-7712 telah berhasil diverifikasi oleh sistem.', 'fa-solid fa-cart-shopping', 'orange', 0, ?),
        (1, 'Buku Telah Dikirim', 'Penjual telah mengirimkan buku Laskar Pelangi melalui kurir JNE.', 'fa-solid fa-box', 'green', 0, ?),
        (1, 'Promo Donasi Buku', 'Dapatkan badge penyelamat buku dengan mendonasikan minimal 2 buku bekas bulan ini.', 'fa-solid fa-tags', 'purple', 1, ?),
        (1, 'Pesan Baru di Forum Teknik', 'Aldi membalas di utas diskusi Buku Kuliah Teknik.', 'fa-solid fa-message', 'blue', 1, ?)
    ");
    $stmtNotif->execute([$now, date('Y-m-d H:i:s', strtotime('-2 hours')), $kemarin, $lalu, date('Y-m-d H:i:s', strtotime('-5 days'))]);

    // 3. Data Transaksi
    $stmtTx = $pdo->prepare("
        INSERT INTO transaksi (user_id, judul, subjudul, tipe, status, harga, tanggal, cover_class, cover_text, cover_image, metode_pembayaran, metode_pengiriman, no_resi) VALUES
        (1, 'Biologi SMA 12', '(Kurikulum Merdeka)', 'buy', 'completed', 75000, ?, 'tx-cover-biologi', '', '../img/sampulbukubiologi.webp', 'Transfer Bank BCA', 'JNE Regular', 'BR-8829102491'),
        (1, 'Dilan 1990 Edisi Revisi', '', 'buy', 'completed', 85000, ?, 'tx-cover-dilan', 'DILAN\n1990\nFidi Baiq', '', 'GoPay', 'SiCepat Ekspres', 'BR-8829102492'),
        (1, 'Laskar Pelangi', '(Andrea Hirata)', 'sell', 'completed', 65000, ?, 'tx-cover-laskar', 'LASKAR\nPELANGI', '../img/sampulbukulaskar.webp', 'Saldo BookRescue', 'J&T Express', 'BR-8829102493'),
        (1, 'Filosofi Teras', '', 'donation', 'processing', 0, ?, 'tx-cover-filosofi', 'FILOSOFI\nTERAS', '', 'Donasi Bebas Biaya', 'Kurir Relawan', 'BR-8829102494'),
        (1, 'Bumi Manusia', '(Pramoedya Ananta Toer)', 'buy', 'cancelled', 55000, ?, 'tx-cover-bumi', 'BUMI\nMANUSIA', '', 'Transfer Bank Mandiri', 'JNE Regular', 'BR-8829102495')
    ");
    $stmtTx->execute([
        '2025-09-12 14:32:00',
        '2025-09-08 10:15:00',
        '2025-09-05 16:20:00',
        '2025-09-02 09:45:00',
        '2025-08-28 11:05:00'
    ]);

    // 4. Data Forum
    $stmtForum = $pdo->prepare("
        INSERT INTO forum (id, nama, deskripsi, dibuat_oleh, dibuat_pada) VALUES
        (1, 'Buku Kuliah Teknik', 'Diskusi seputar buku kuliah teknik, berbagi file, tanya jawab, dan info seputar perkuliahan.', 1, ?)
    ");
    $stmtForum->execute(['2025-09-01 08:00:00']);

    // 5. Data Forum Anggota
    $pdo->exec("
        INSERT INTO forum_anggota (forum_id, user_id, peran) VALUES
        (1, 1, 'admin'),
        (1, 2, 'anggota'),
        (1, 3, 'anggota'),
        (1, 4, 'anggota'),
        (1, 5, 'anggota');
    ");

    // 6. Data Forum Pesan
    $stmtPesan = $pdo->prepare("
        INSERT INTO forum_pesan (forum_id, user_id, pesan, dibuat_pada) VALUES
        (1, 3, 'Halo semua! Ada yang punya PDF buku Struktur Data dan Algoritma edisi terbaru?', ?),
        (1, 1, 'Aku punya kak, versi tahun 2023. Mau dikirim lewat Google Drive?', ?),
        (1, 4, 'Boleh banget! Makasih banyak yaa 🙏', ?),
        (1, 5, 'Aku juga lagi nyari buku Kalkulus, kalau ada yang punya boleh share disini yaa', ?),
        (1, 1, 'Aku ada versi digitalnya, nanti aku upload di Google Drive. Link-nya aku share ya.', ?),
        (1, 2, 'Makasih banyak semua! Forum ini sangat membantu 🙌', ?)
    ");
    $stmtPesan->execute([
        date('Y-m-d 09:12:00'),
        date('Y-m-d 09:15:00'),
        date('Y-m-d 09:17:00'),
        date('Y-m-d 09:20:00'),
        date('Y-m-d 09:24:00'),
        date('Y-m-d 09:26:00')
    ]);
}
