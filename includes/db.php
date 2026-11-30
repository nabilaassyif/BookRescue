<?php
/**
 * BookRescue — Koneksi Database terpusat
 * Mendukung MySQL (XAMPP/MAMP/LAMP) dengan fallback otomatis ke SQLite
 * sehingga aplikasi dapat berjalan tanpa setup rumit.
 *
 * File ini JUGA menyediakan:
 *   - fungsi db() : mengembalikan instance PDO
 *   - fungsi e()  : htmlspecialchars wrapper
 *   - fungsi csrf_token() / csrf_check()
 *   - fungsi flash_set() / flash_get()
 *   - fungsi rupiah() / parse_rupiah()
 *   - fungsi waktu_label()
 *   - konstanta KATEGORI, KONDISI
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ───────────────────────────────────────────────────────────
// KONFIGURASI DATABASE
// ───────────────────────────────────────────────────────────
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'book_rescue');
define('DB_USER', 'root');
define('DB_PASS', '');

// ───────────────────────────────────────────────────────────
// KONEKSI PDO (Singleton)
// ───────────────────────────────────────────────────────────
function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    // Coba MySQL dulu
    try {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        // Coba buat database MySQL kalau belum ada
        try {
            $root = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4', DB_USER, DB_PASS);
            $root->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;');
            $root = null;
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e2) {
            // Fallback SQLite
            $sqliteFile = dirname(__DIR__) . '/book_rescue.sqlite';
            $pdo = new PDO('sqlite:' . $sqliteFile, null, null, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        }
    }

    _init_tables($pdo);
    return $pdo;
}

// ───────────────────────────────────────────────────────────
// INISIALISASI TABEL & SEED DATA
// ───────────────────────────────────────────────────────────
function _init_tables(PDO $pdo): void
{
    static $done = false;
    if ($done) return;
    $done = true;

    $isSqlite = ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite');
    $AI = $isSqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
    $IE = $isSqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';

    // ── users ──────────────────────────────────────────────
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id $AI,
        nama " . ($isSqlite ? 'TEXT' : 'VARCHAR(100)') . " NOT NULL,
        email " . ($isSqlite ? 'TEXT' : 'VARCHAR(100)') . " NOT NULL UNIQUE,
        no_telp " . ($isSqlite ? 'TEXT' : 'VARCHAR(20)') . " DEFAULT '',
        avatar_class " . ($isSqlite ? 'TEXT' : 'VARCHAR(50)') . " DEFAULT 'rina',
        badge " . ($isSqlite ? 'TEXT' : 'VARCHAR(100)') . " DEFAULT 'Penyelamat Buku',
        quote " . ($isSqlite ? 'TEXT' : 'TEXT') . " DEFAULT '',
        about " . ($isSqlite ? 'TEXT' : 'TEXT') . " DEFAULT '',
        joined " . ($isSqlite ? 'TEXT' : 'VARCHAR(50)') . " DEFAULT ''
    )$IE;");

    // ── buku ───────────────────────────────────────────────
    $pdo->exec("CREATE TABLE IF NOT EXISTS buku (
        id_buku $AI,
        judul " . ($isSqlite ? 'TEXT' : 'VARCHAR(255)') . " NOT NULL,
        penulis " . ($isSqlite ? 'TEXT' : 'VARCHAR(100)') . " NOT NULL,
        harga " . ($isSqlite ? 'REAL' : 'DECIMAL(12,2)') . " NOT NULL,
        kondisi " . ($isSqlite ? 'TEXT' : 'VARCHAR(50)') . " NOT NULL,
        cover " . ($isSqlite ? 'TEXT' : 'VARCHAR(255)') . " DEFAULT '',
        status " . ($isSqlite ? 'TEXT' : 'VARCHAR(50)') . " DEFAULT 'Tersedia',
        genre " . ($isSqlite ? 'TEXT' : 'VARCHAR(100)') . " DEFAULT '',
        rating " . ($isSqlite ? 'REAL' : 'DECIMAL(3,1)') . " DEFAULT 0,
        jarak " . ($isSqlite ? 'TEXT' : 'VARCHAR(50)') . " DEFAULT '',
        ulasan " . ($isSqlite ? 'INTEGER' : 'INT') . " DEFAULT 0,
        nama_penjual " . ($isSqlite ? 'TEXT' : 'VARCHAR(100)') . " DEFAULT '',
        member_sejak " . ($isSqlite ? 'TEXT' : 'VARCHAR(50)') . " DEFAULT '',
        deskripsi TEXT DEFAULT '',
        harga_jual " . ($isSqlite ? 'REAL' : 'DECIMAL(12,2)') . " DEFAULT 0,
        harga_asli " . ($isSqlite ? 'REAL' : 'DECIMAL(12,2)') . " DEFAULT 0,
        kategori " . ($isSqlite ? 'TEXT' : 'VARCHAR(50)') . " DEFAULT 'umum',
        lokasi " . ($isSqlite ? 'TEXT' : 'VARCHAR(100)') . " DEFAULT '',
        jarak_km " . ($isSqlite ? 'REAL' : 'DECIMAL(5,1)') . " DEFAULT 0,
        foto1 " . ($isSqlite ? 'TEXT' : 'VARCHAR(255)') . " DEFAULT '',
        foto2 " . ($isSqlite ? 'TEXT' : 'VARCHAR(255)') . " DEFAULT '',
        foto3 " . ($isSqlite ? 'TEXT' : 'VARCHAR(255)') . " DEFAULT '',
        created_at " . ($isSqlite ? 'DATETIME' : 'DATETIME') . " DEFAULT CURRENT_TIMESTAMP
    )$IE;");

    // ── buku_disimpan ───────────────────────────────────────
    $pdo->exec("CREATE TABLE IF NOT EXISTS buku_disimpan (
        id $AI,
        user_id " . ($isSqlite ? 'INTEGER' : 'INT') . " DEFAULT 1,
        id_buku " . ($isSqlite ? 'INTEGER' : 'INT') . " NOT NULL,
        visitor_token " . ($isSqlite ? 'TEXT' : 'VARCHAR(100)') . " DEFAULT '',
        created_at " . ($isSqlite ? 'DATETIME' : 'DATETIME') . " DEFAULT CURRENT_TIMESTAMP
    )$IE;");

    // ── notifikasi ─────────────────────────────────────────
    $pdo->exec("CREATE TABLE IF NOT EXISTS notifikasi (
        id $AI,
        user_id " . ($isSqlite ? 'INTEGER' : 'INT') . " NOT NULL,
        judul " . ($isSqlite ? 'TEXT' : 'VARCHAR(255)') . " NOT NULL,
        deskripsi TEXT NOT NULL,
        icon " . ($isSqlite ? 'TEXT' : 'VARCHAR(100)') . " NOT NULL,
        warna " . ($isSqlite ? 'TEXT' : 'VARCHAR(50)') . " NOT NULL,
        dibaca " . ($isSqlite ? 'INTEGER' : 'TINYINT(1)') . " DEFAULT 0,
        dibuat_pada DATETIME NOT NULL
    )$IE;");

    // ── transaksi ──────────────────────────────────────────
    $pdo->exec("CREATE TABLE IF NOT EXISTS transaksi (
        id $AI,
        user_id " . ($isSqlite ? 'INTEGER' : 'INT') . " NOT NULL,
        id_buku " . ($isSqlite ? 'INTEGER' : 'INT') . " DEFAULT 0,
        nama_pembeli " . ($isSqlite ? 'TEXT' : 'VARCHAR(100)') . " DEFAULT '',
        no_hp " . ($isSqlite ? 'TEXT' : 'VARCHAR(30)') . " DEFAULT '',
        alamat TEXT DEFAULT '',
        judul " . ($isSqlite ? 'TEXT' : 'VARCHAR(255)') . " NOT NULL,
        subjudul " . ($isSqlite ? 'TEXT' : 'VARCHAR(255)') . " DEFAULT '',
        tipe " . ($isSqlite ? 'TEXT' : 'VARCHAR(50)') . " NOT NULL,
        status " . ($isSqlite ? 'TEXT' : 'VARCHAR(50)') . " NOT NULL,
        harga " . ($isSqlite ? 'REAL' : 'DECIMAL(12,2)') . " NOT NULL,
        tanggal DATETIME NOT NULL,
        cover_class " . ($isSqlite ? 'TEXT' : 'VARCHAR(50)') . " DEFAULT '',
        cover_text TEXT DEFAULT '',
        cover_image " . ($isSqlite ? 'TEXT' : 'VARCHAR(255)') . " DEFAULT '',
        metode_pembayaran " . ($isSqlite ? 'TEXT' : 'VARCHAR(100)') . " DEFAULT 'Transfer Bank BCA',
        metode_pengiriman " . ($isSqlite ? 'TEXT' : 'VARCHAR(100)') . " DEFAULT 'JNE Regular',
        no_resi " . ($isSqlite ? 'TEXT' : 'VARCHAR(100)') . " DEFAULT 'BR-8829102491'
    )$IE;");

    // Migrasi kolom tambahan otomatis jika belum ada di tabel lama
    try {
        $cols = $pdo->query($isSqlite ? "PRAGMA table_info(transaksi)" : "SHOW COLUMNS FROM transaksi")->fetchAll();
        $colNames = array_column($cols, $isSqlite ? 'name' : 'Field');
        if (!in_array('id_buku', $colNames, true)) {
            $pdo->exec("ALTER TABLE transaksi ADD COLUMN id_buku " . ($isSqlite ? 'INTEGER DEFAULT 0' : 'INT DEFAULT 0'));
        }
        if (!in_array('nama_pembeli', $colNames, true)) {
            $pdo->exec("ALTER TABLE transaksi ADD COLUMN nama_pembeli " . ($isSqlite ? "TEXT DEFAULT ''" : "VARCHAR(100) DEFAULT ''"));
        }
        if (!in_array('no_hp', $colNames, true)) {
            $pdo->exec("ALTER TABLE transaksi ADD COLUMN no_hp " . ($isSqlite ? "TEXT DEFAULT ''" : "VARCHAR(30) DEFAULT ''"));
        }
        if (!in_array('alamat', $colNames, true)) {
            $pdo->exec("ALTER TABLE transaksi ADD COLUMN alamat " . ($isSqlite ? "TEXT DEFAULT ''" : "TEXT DEFAULT ''"));
        }
    } catch (\Exception $e) {}

    try {
        $bCols = $pdo->query($isSqlite ? "PRAGMA table_info(buku)" : "SHOW COLUMNS FROM buku")->fetchAll();
        $bColNames = array_column($bCols, $isSqlite ? 'name' : 'Field');
        if (!in_array('foto2', $bColNames, true)) {
            $pdo->exec("ALTER TABLE buku ADD COLUMN foto2 " . ($isSqlite ? "TEXT DEFAULT ''" : "VARCHAR(255) DEFAULT ''"));
        }
        if (!in_array('foto3', $bColNames, true)) {
            $pdo->exec("ALTER TABLE buku ADD COLUMN foto3 " . ($isSqlite ? "TEXT DEFAULT ''" : "VARCHAR(255) DEFAULT ''"));
        }
    } catch (\Exception $e) {}

    // ── forum & chat ───────────────────────────────────────
    $pdo->exec("CREATE TABLE IF NOT EXISTS forum (
        id $AI,
        nama " . ($isSqlite ? 'TEXT' : 'VARCHAR(255)') . " NOT NULL,
        deskripsi TEXT NOT NULL,
        dibuat_oleh " . ($isSqlite ? 'INTEGER' : 'INT') . " DEFAULT 1,
        dibuat_pada DATETIME NOT NULL
    )$IE;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS forum_anggota (
        id $AI,
        forum_id " . ($isSqlite ? 'INTEGER' : 'INT') . " NOT NULL,
        user_id " . ($isSqlite ? 'INTEGER' : 'INT') . " NOT NULL,
        peran " . ($isSqlite ? 'TEXT' : 'VARCHAR(50)') . " DEFAULT 'anggota'
    )$IE;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS forum_pesan (
        id $AI,
        forum_id " . ($isSqlite ? 'INTEGER' : 'INT') . " NOT NULL,
        user_id " . ($isSqlite ? 'INTEGER' : 'INT') . " NOT NULL,
        pesan TEXT NOT NULL,
        dibuat_pada DATETIME NOT NULL
    )$IE;");

    // threads (untuk daftar forum / pesan penjual)
    $pdo->exec("CREATE TABLE IF NOT EXISTS threads (
        id $AI,
        tipe " . ($isSqlite ? 'TEXT' : 'VARCHAR(20)') . " NOT NULL DEFAULT 'diskusi',
        judul " . ($isSqlite ? 'TEXT' : 'VARCHAR(255)') . " NOT NULL,
        ikon " . ($isSqlite ? 'TEXT' : 'VARCHAR(20)') . " NOT NULL DEFAULT 'blue',
        pengirim " . ($isSqlite ? 'TEXT' : 'VARCHAR(100)') . " NOT NULL,
        pesan_terakhir TEXT NOT NULL,
        waktu DATETIME NOT NULL,
        unread " . ($isSqlite ? 'INTEGER' : 'INT') . " DEFAULT 0
    )$IE;");

    // ── Seed data awal ─────────────────────────────────────
    _seed_data($pdo, $isSqlite);
}

function _seed_data(PDO $pdo, bool $isSqlite): void
{
    // Users
    if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
        $pdo->exec("INSERT INTO users (id, nama, email, no_telp, avatar_class, badge, quote, about, joined) VALUES
            (1,'Nabila Assyifa','nabila@bookrescue.com','081234567890','rina','Penyelamat Buku',
             'Buku adalah teman hidupku, mari biasakan diri dengan BookRescue!',
             'Manusia yang hobi berbagi buku, menemukan cerita baru, dan menyebarkan manfaat lewat setiap bacaan.',
             '6 September 2025'),
            (2,'Aldi Pratama','aldi@gmail.com','082345678901','aldi','Pemburu Buku','','','1 Januari 2025'),
            (3,'Rina Wijaya','rina@gmail.com','083456789012','rina','Kutu Buku','','','3 Maret 2025'),
            (4,'Bima Santoso','bima@gmail.com','084567890123','bima','Kolektor Buku','','','5 Mei 2025'),
            (5,'Maya Lestari','maya@gmail.com','085678901234','maya','Penyebar Buku','','','7 Juli 2025');
        ");
    }

    // Buku
    if ((int)$pdo->query('SELECT COUNT(*) FROM buku')->fetchColumn() === 0) {
        $pdo->exec("INSERT INTO buku (id_buku,judul,penulis,harga,kondisi,cover,status,genre,rating,jarak,ulasan,nama_penjual,member_sejak,deskripsi,harga_jual,harga_asli,kategori,lokasi,jarak_km,foto1) VALUES
            (1,'Biologi SMA 12','Kurikulum Merdeka',75000,'Bekas-Baik','sampulbukubiologi.webp','Tersedia','Pelajaran',4.8,'2 km dari lokasi',45,'Rina Wijaya','Maret 2025','Buku Biologi SMA kelas 12 edisi kurikulum merdeka, kondisi masih sangat baik.',75000,120000,'pelajaran','Jakarta Selatan',2.3,'img/sampulbukubiologi.webp'),
            (2,'Serial Bumi','Tere Liye',105000,'Bekas-Baik','sampulbukukbumi.webp','Tersedia','Novel',4.9,'3 km dari lokasi',67,'Bima Santoso','Mei 2025','Novel Serial Bumi karya Tere Liye, kondisi mulus seperti baru.',105000,180000,'novel','Depok',3.1,'img/sampulbukukbumi.webp'),
            (3,'Laskar Pelangi','Andrea Hirata',65000,'Bekas-Baik','sampulbukulaskar.webp','Tersedia','Novel',4.7,'1 km dari lokasi',89,'Aldi Pratama','Januari 2025','Novel Laskar Pelangi karya Andrea Hirata edisi terbaru.',65000,95000,'novel','Bekasi',1.5,'img/sampulbukulaskar.webp'),
            (4,'Fisika SMA 11','Kurikulum 2013',55000,'Bekas-Kurang','sampulbukufisika.webp','Tersedia','Pelajaran',4.3,'4 km dari lokasi',23,'Maya Lestari','Juli 2025','Buku Fisika SMA kelas 11, ada coretan tipis, masih layak pakai.',55000,90000,'pelajaran','Tangerang',4.2,'img/sampulbukufisika.webp'),
            (5,'Matematika SMA 10','Kurikulum Merdeka',60000,'Bekas-Baik','sampulbukumat.webp','Tersedia','Pelajaran',4.6,'5 km dari lokasi',34,'Nabila Assyifa','September 2025','Buku Matematika SMA kelas 10 kurikulum merdeka, bersih tanpa coretan.',60000,100000,'pelajaran','Bogor',5.0,'img/sampulbukumat.webp'),
            (6,'PKN Kelas 9','Kemendikbud',40000,'Bekas-Kurang','sampulbukupkn.webp','Tersedia','Pelajaran',4.0,'6 km dari lokasi',12,'Rina Wijaya','Maret 2025','Buku PKN kelas 9 ada sedikit bekas highlighter.',40000,65000,'pelajaran','Jakarta Utara',5.8,'img/sampulbukupkn.webp');
        ");
    }

    // Notifikasi
    if ((int)$pdo->query('SELECT COUNT(*) FROM notifikasi')->fetchColumn() === 0) {
        $now = date('Y-m-d H:i:s');
        $st = $pdo->prepare("INSERT INTO notifikasi (user_id,judul,deskripsi,icon,warna,dibaca,dibuat_pada) VALUES (?,?,?,?,?,?,?)");
        $st->execute([1,'Buku Baru Tersedia di Komunitas','Buku Struktur Data edisi 2023 baru saja dibagikan oleh anggota forum.','fa-solid fa-share-nodes','blue',0,$now]);
        $st->execute([1,'Pesanan Buku Fisika Berhasil','Pembayaran transaksi #BR-7712 telah berhasil diverifikasi.','fa-solid fa-cart-shopping','orange',0,date('Y-m-d H:i:s',strtotime('-2 hours'))]);
        $st->execute([1,'Buku Telah Dikirim','Penjual telah mengirimkan buku Laskar Pelangi melalui kurir JNE.','fa-solid fa-box','green',0,date('Y-m-d H:i:s',strtotime('-1 day'))]);
        $st->execute([1,'Promo Donasi Buku','Dapatkan badge penyelamat buku dengan mendonasikan minimal 2 buku bulan ini.','fa-solid fa-tags','purple',1,date('Y-m-d H:i:s',strtotime('-3 days'))]);
        $st->execute([1,'Pesan Baru di Forum Teknik','Aldi membalas di utas diskusi Buku Kuliah Teknik.','fa-solid fa-message','blue',1,date('Y-m-d H:i:s',strtotime('-5 days'))]);
    }

    // Transaksi
    if ((int)$pdo->query('SELECT COUNT(*) FROM transaksi')->fetchColumn() === 0) {
        $st = $pdo->prepare("INSERT INTO transaksi (user_id,judul,subjudul,tipe,status,harga,tanggal,cover_class,cover_text,cover_image,metode_pembayaran,metode_pengiriman,no_resi) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $st->execute([1,'Biologi SMA 12','(Kurikulum Merdeka)','buy','completed',75000,'2025-09-12 14:32:00','tx-cover-biologi','','img/sampulbukubiologi.webp','Transfer Bank BCA','JNE Regular','BR-8829102491']);
        $st->execute([1,'Dilan 1990 Edisi Revisi','','buy','completed',85000,'2025-09-08 10:15:00','tx-cover-dilan',"DILAN\n1990\nFidi Baiq",'','GoPay','SiCepat Ekspres','BR-8829102492']);
        $st->execute([1,'Laskar Pelangi','(Andrea Hirata)','sell','completed',65000,'2025-09-05 16:20:00','tx-cover-laskar',"LASKAR\nPELANGI",'img/sampulbukulaskar.webp','Saldo BookRescue','J&T Express','BR-8829102493']);
        $st->execute([1,'Filosofi Teras','','donation','processing',0,'2025-09-02 09:45:00','tx-cover-filosofi',"FILOSOFI\nTERAS",'','Donasi Bebas Biaya','Kurir Relawan','BR-8829102494']);
        $st->execute([1,'Bumi Manusia','(Pramoedya Ananta Toer)','buy','cancelled',55000,'2025-08-28 11:05:00','tx-cover-bumi',"BUMI\nMANUSIA",'','Transfer Bank Mandiri','JNE Regular','BR-8829102495']);
    }

    // Forum + anggota + pesan
    if ((int)$pdo->query('SELECT COUNT(*) FROM forum')->fetchColumn() === 0) {
        $pdo->prepare("INSERT INTO forum (id,nama,deskripsi,dibuat_oleh,dibuat_pada) VALUES (1,?,?,1,?)")
            ->execute(['Buku Kuliah Teknik','Diskusi seputar buku kuliah teknik, berbagi file, tanya jawab, dan info seputar perkuliahan.','2025-09-01 08:00:00']);
        $pdo->exec("INSERT INTO forum_anggota (forum_id,user_id,peran) VALUES (1,1,'admin'),(1,2,'anggota'),(1,3,'anggota'),(1,4,'anggota'),(1,5,'anggota');");
        $st = $pdo->prepare("INSERT INTO forum_pesan (forum_id,user_id,pesan,dibuat_pada) VALUES (?,?,?,?)");
        $st->execute([1,3,'Halo semua! Ada yang punya PDF buku Struktur Data dan Algoritma edisi terbaru?',date('Y-m-d 09:12:00')]);
        $st->execute([1,1,'Aku punya kak, versi tahun 2023. Mau dikirim lewat Google Drive?',date('Y-m-d 09:15:00')]);
        $st->execute([1,4,'Boleh banget! Makasih banyak yaa 🙏',date('Y-m-d 09:17:00')]);
        $st->execute([1,5,'Aku juga lagi nyari buku Kalkulus, kalau ada yang punya boleh share disini yaa',date('Y-m-d 09:20:00')]);
        $st->execute([1,1,'Aku ada versi digitalnya, nanti aku upload di Google Drive. Link-nya aku share ya.',date('Y-m-d 09:24:00')]);
        $st->execute([1,2,'Makasih banyak semua! Forum ini sangat membantu 🙌',date('Y-m-d 09:26:00')]);
    }

    // Thread forum
    if ((int)$pdo->query('SELECT COUNT(*) FROM threads')->fetchColumn() === 0) {
        $pdo->prepare("INSERT INTO threads (tipe,judul,ikon,pengirim,pesan_terakhir,waktu,unread) VALUES (?,?,?,?,?,?,?)")
            ->execute(['diskusi','Buku Kuliah Teknik','blue','Nabila Assyifa','Aku ada versi digitalnya, nanti aku upload di Google Drive.',date('Y-m-d 09:24:00'),2]);
        $pdo->prepare("INSERT INTO threads (tipe,judul,ikon,pengirim,pesan_terakhir,waktu,unread) VALUES (?,?,?,?,?,?,?)")
            ->execute(['diskusi','Tips Beli Buku Bekas Berkualitas','orange','Aldi Pratama','Pastikan cek kondisi binding dan halaman depan ya!',date('Y-m-d H:i:s',strtotime('-2 days')),0]);
        $pdo->prepare("INSERT INTO threads (tipe,judul,ikon,pengirim,pesan_terakhir,waktu,unread) VALUES (?,?,?,?,?,?,?)")
            ->execute(['pesan','Laskar Pelangi - Andrea Hirata','purple','Rina Wijaya','Harga bisa nego nggak kak?',date('Y-m-d H:i:s',strtotime('-1 day')),1]);
    }
}

// ───────────────────────────────────────────────────────────
// HELPER FUNCTIONS
// ───────────────────────────────────────────────────────────

/** HTML-escape string */
function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

/** Format angka ke Rupiah */
function rupiah($angka): string
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

/** Parse "Rp 75.000" → 75000 */
function parse_rupiah(string $s): int
{
    return (int) preg_replace('/\D/', '', $s);
}

/** Label waktu relatif */
function waktu_label(string $datetime): string
{
    $bulan = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $ts = strtotime($datetime);
    $diff = time() - $ts;
    if ($diff < 60)   return 'Baru saja';
    if ($diff < 3600) return floor($diff/60) . ' menit lalu';
    if ($diff < 86400)return floor($diff/3600) . ' jam lalu';
    if (date('Y-m-d',$ts) === date('Y-m-d',strtotime('yesterday'))) return 'Kemarin';
    return date('j',$ts).' '.$bulan[(int)date('n',$ts)];
}

/** CSRF token */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): bool
{
    return isset($_POST['csrf']) && hash_equals((string)($_SESSION['csrf'] ?? ''), $_POST['csrf']);
}

/** Flash message */
function flash_set(string $type, string $msg): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function flash_get(): ?array
{
    if (!isset($_SESSION['flash'])) return null;
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

// ───────────────────────────────────────────────────────────
// KONSTANTA FILTER BUKU
// ───────────────────────────────────────────────────────────
define('KATEGORI', [
    'novel'    => 'Novel',
    'pelajaran'=> 'Buku Pelajaran',
    'kuliah'   => 'Buku Kuliah',
    'anak'     => 'Buku Anak',
    'komik'    => 'Komik/Manga',
    'agama'    => 'Agama',
    'umum'     => 'Umum',
]);

define('KONDISI', [
    'baru'          => 'Baru',
    'Bekas-Baik'    => 'Bekas — Baik',
    'Bekas-Kurang'  => 'Bekas — Kurang Baik',
]);
