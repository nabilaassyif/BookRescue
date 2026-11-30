
<?php
require_once '../koneksi.php';

$idBuku = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $conn->prepare(
    "SELECT * FROM buku WHERE id_buku = ?"
);
$stmt->execute([$idBuku]);
$buku = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$buku) {
    die("Buku tidak ditemukan.");
}

$namaCover = basename(trim($buku['cover']));
$pathCover = '../../img/' . rawurlencode($namaCover);

$pesan = '';
$berhasil = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_pembeli'] ?? '');
    $noHp = trim($_POST['no_hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $metode = $_POST['metode_pembayaran'] ?? '';

    $metodeValid = ['Transfer Bank', 'COD', 'E-Wallet'];

    if (
        $nama === '' ||
        $noHp === '' ||
        $alamat === '' ||
        !in_array($metode, $metodeValid, true)
    ) {
        $pesan = 'Mohon lengkapi seluruh data pembelian.';
    } elseif (!preg_match("/^[\p{L}\s.'-]{3,}$/u", $nama)) {
        $pesan = 'Nama lengkap minimal 3 karakter dan tidak boleh mengandung angka.';
    } elseif (!preg_match('/^[0-9]{10,15}$/', $noHp)) {
        $pesan = 'Nomor HP harus terdiri dari 10–15 angka.';
    } elseif (strlen($alamat) < 10) {
        $pesan = 'Alamat pengiriman minimal 10 karakter.';
    } else {
        try {
            $conn->beginTransaction();

            $check = $conn->prepare(
                "SELECT harga, status FROM buku
                 WHERE id_buku = ? FOR UPDATE"
            );
            $check->execute([$idBuku]);
            $dataBuku = $check->fetch(PDO::FETCH_ASSOC);

            if (!$dataBuku || $dataBuku['status'] !== 'Tersedia') {
                throw new Exception('Maaf, buku sudah tidak tersedia.');
            }

            $insert = $conn->prepare(
                "INSERT INTO transaksi
                (id_buku, nama_pembeli, no_hp, alamat,
                 metode_pembayaran, total_harga)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            $insert->execute([
                $idBuku,
                $nama,
                $noHp,
                $alamat,
                $metode,
                $dataBuku['harga']
            ]);

            $update = $conn->prepare(
                "UPDATE buku SET status = 'Terjual'
                 WHERE id_buku = ?"
            );
            $update->execute([$idBuku]);

            $conn->commit();
            $berhasil = true;

        } catch (Exception $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $pesan = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Transaksi — BookRescue</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <link rel="stylesheet" href="halaman-tambahan.css">

    <style>
        .error-text {
            color: #dc3545;
            font-size: 12px;
            margin-top: 6px;
            margin-bottom: 12px;
            display: none;
        }

        .error-text.show {
            display: block;
        }

        .input-error {
            border: 1px solid #dc3545 !important;
        }
    </style>
</head>

<body>

<div class="app-shell">

    <aside class="sidebar">

        <div class="brand-row">
            <div class="brand">
                <img src="../../img/kucing.png" alt="BookRescue">
                <span>BookRescue</span>
            </div>

            <button class="menu-toggle" type="button" aria-label="Buka menu">
                <i class="fa-solid fa-bars"></i>
            </button>
        </div>

        <div class="sidebar-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <span>Search</span>
        </div>

        <nav class="nav-list">
            <a class="nav-link" href="#">
                <i class="fa-solid fa-house"></i>
                <span>Home</span>
            </a>

            <a class="nav-link" href="#">
                <i class="fa-regular fa-comments"></i>
                <span>Forum</span>
            </a>

            <a class="nav-link active" href="../beli-buku.php">
                <i class="fa-solid fa-tag"></i>
                <span>Jual / Beli</span>
            </a>

            <a class="nav-link notifications" href="#">
                <span class="nav-label">
                    <i class="fa-regular fa-bell"></i>
                    <span>Notifications</span>
                </span>

                <span class="notification-count">12</span>
            </a>
        </nav>

        <div class="sidebar-spacer"></div>

        <nav class="bottom-nav">
            <a class="nav-link" href="#">
                <i class="fa-regular fa-circle-question"></i>
                <span>Support</span>
            </a>

            <a class="nav-link" href="#">
                <i class="fa-solid fa-gear"></i>
                <span>Settings</span>
            </a>
        </nav>

        <div class="profile-card">
            <div class="profile-avatar">
                <i class="fa-solid fa-user"></i>
                <span class="online-dot"></span>
            </div>

            <div class="profile-info">
                <div class="profile-name">Anonymous</div>
                <div class="profile-email">anonymous@gmail.com</div>
            </div>

            <button class="profile-menu" type="button" aria-label="Menu profil">
                <i class="fa-solid fa-ellipsis-vertical"></i>
            </button>
        </div>

    </aside>


    <main class="page">

        <?php if ($berhasil): ?>

            <div class="success-state">

                <div class="success-icon">
                    <i class="fa-solid fa-circle-check"></i>
                </div>

                <h1>Pembelian Berhasil!</h1>

                <p>
                    Pesananmu berhasil dicatat.
                    Terima kasih sudah berbelanja di BookRescue!
                </p>

                <a href="../beli-buku.php" class="primary-button">
                    Kembali ke Jelajahi Buku
                </a>

            </div>

        <?php else: ?>

            <header class="page-header">
                <div>
                    <p class="eyebrow">CHECKOUT</p>

                    <h1>Detail Transaksi</h1>

                    <p class="subtitle">
                        Lengkapi data berikut untuk melanjutkan pembelian.
                    </p>
                </div>
            </header>

            <?php if ($pesan): ?>
                <div class="alert-message">
                    <?= htmlspecialchars($pesan) ?>
                </div>
            <?php endif; ?>

            <div class="checkout-layout">

                <section class="checkout-form">

                    <h2>Informasi Pembeli</h2>

                    <form method="POST" id="formTransaksi" novalidate>

                        <label>Nama Lengkap</label>

                        <input
                            type="text"
                            id="nama_pembeli"
                            name="nama_pembeli"
                            placeholder="Masukkan nama lengkap"
                            value="<?= htmlspecialchars($_POST['nama_pembeli'] ?? '') ?>"
                            required
                        >
                        <small class="error-text" id="errorNama"></small>


                        <label>Nomor HP</label>

                        <input
                            type="tel"
                            id="no_hp"
                            name="no_hp"
                            placeholder="Contoh: 081234567890"
                            value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>"
                            required
                        >
                        <small class="error-text" id="errorHp"></small>


                        <label>Alamat Pengiriman</label>

                        <textarea
                            id="alamat"
                            name="alamat"
                            rows="4"
                            placeholder="Masukkan alamat lengkap"
                            required
                        ><?= htmlspecialchars($_POST['alamat'] ?? '') ?></textarea>
                        <small class="error-text" id="errorAlamat"></small>


                        <label>Metode Pembayaran</label>

                        <select
                            id="metode_pembayaran"
                            name="metode_pembayaran"
                            required
                        >

                            <option value="">Pilih metode pembayaran</option>

                            <option value="Transfer Bank"
                                <?= ($_POST['metode_pembayaran'] ?? '') === 'Transfer Bank' ? 'selected' : '' ?>>
                                Transfer Bank
                            </option>

                            <option value="COD"
                                <?= ($_POST['metode_pembayaran'] ?? '') === 'COD' ? 'selected' : '' ?>>
                                COD
                            </option>

                            <option value="E-Wallet"
                                <?= ($_POST['metode_pembayaran'] ?? '') === 'E-Wallet' ? 'selected' : '' ?>>
                                E-Wallet
                            </option>

                        </select>
                        <small class="error-text" id="errorMetode"></small>


                        <button type="submit" class="primary-button full-button">
                            Konfirmasi Pembelian
                        </button>

                    </form>

                </section>


                <section class="order-summary">

                    <h2>Ringkasan Pesanan</h2>

                    <div class="summary-book">

                        <img
                            src="<?= htmlspecialchars($pathCover) ?>"
                            alt="<?= htmlspecialchars($buku['judul']) ?>"
                        >

                        <div>
                            <h3><?= htmlspecialchars($buku['judul']) ?></h3>

                            <p><?= htmlspecialchars($buku['penulis']) ?></p>

                            <span><?= htmlspecialchars($buku['kondisi']) ?></span>
                        </div>

                    </div>

                    <div class="summary-line">
                        <span>Harga Buku</span>

                        <strong>
                            Rp<?= number_format($buku['harga'], 0, ',', '.') ?>
                        </strong>
                    </div>

                    <div class="summary-line">
                        <span>Pengiriman</span>

                        <strong>Belum dihitung</strong>
                    </div>

                    <div class="summary-total">
                        <span>Total</span>

                        <strong>
                            Rp<?= number_format($buku['harga'], 0, ',', '.') ?>
                        </strong>
                    </div>

                    <p class="summary-note">
                        Total di atas belum termasuk biaya pengiriman.
                    </p>

                </section>

            </div>

        <?php endif; ?>

    </main>

</div>


<script>

const form = document.getElementById('formTransaksi');

if (form) {

    const nama = document.getElementById('nama_pembeli');
    const noHp = document.getElementById('no_hp');
    const alamat = document.getElementById('alamat');
    const metode = document.getElementById('metode_pembayaran');

    function tampilkanError(input, errorElement, pesan) {
        errorElement.textContent = pesan;
        errorElement.classList.add('show');
        input.classList.add('input-error');
    }

    function hapusError(input, errorElement) {
        errorElement.textContent = '';
        errorElement.classList.remove('show');
        input.classList.remove('input-error');
    }

    function validasiNama() {
        const error = document.getElementById('errorNama');
        const nilai = nama.value.trim();
        const polaNama = /^[\p{L}\s.'-]+$/u;

        if (nilai === '') {
            tampilkanError(nama, error, 'Nama lengkap wajib diisi.');
            return false;
        }

        if (nilai.length < 3 || !polaNama.test(nilai)) {
            tampilkanError(nama, error, 'Nama minimal 3 karakter dan tidak boleh mengandung angka.');
            return false;
        }

        hapusError(nama, error);
        return true;
    }

    function validasiHp() {
        const error = document.getElementById('errorHp');
        const nilai = noHp.value.trim();

        if (nilai === '') {
            tampilkanError(noHp, error, 'Nomor HP wajib diisi.');
            return false;
        }

        if (!/^[0-9]{10,15}$/.test(nilai)) {
            tampilkanError(noHp, error, 'Nomor HP harus terdiri dari 10–15 angka.');
            return false;
        }

        hapusError(noHp, error);
        return true;
    }

    function validasiAlamat() {
        const error = document.getElementById('errorAlamat');
        const nilai = alamat.value.trim();

        if (nilai === '') {
            tampilkanError(alamat, error, 'Alamat pengiriman wajib diisi.');
            return false;
        }

        if (nilai.length < 10) {
            tampilkanError(alamat, error, 'Alamat minimal 10 karakter.');
            return false;
        }

        hapusError(alamat, error);
        return true;
    }

    function validasiMetode() {
        const error = document.getElementById('errorMetode');
        const metodeValid = ['Transfer Bank', 'COD', 'E-Wallet'];

        if (!metodeValid.includes(metode.value)) {
            tampilkanError(metode, error, 'Silakan pilih metode pembayaran.');
            return false;
        }

        hapusError(metode, error);
        return true;
    }

    nama.addEventListener('input', validasiNama);
    noHp.addEventListener('input', validasiHp);
    alamat.addEventListener('input', validasiAlamat);
    metode.addEventListener('change', validasiMetode);

    form.addEventListener('submit', function(event) {

        event.preventDefault();

        const namaValid = validasiNama();
        const hpValid = validasiHp();
        const alamatValid = validasiAlamat();
        const metodeValid = validasiMetode();

        if (namaValid && hpValid && alamatValid && metodeValid) {

            alert('✓ Validasi Berhasil!\n\nSemua data pembelian sudah benar. Transaksi sedang diproses.');

            form.submit();

        }

    });

}

</script>

</body>
</html>
