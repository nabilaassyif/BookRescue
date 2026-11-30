<?php
/**
 * BookRescue — Checkout Pembelian Buku
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/sidebar.php';

$userId = $_SESSION['user_id'] ?? 1;
$idBuku = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    $st = db()->prepare('SELECT * FROM buku WHERE id_buku = ?');
    $st->execute([$idBuku]);
    $buku = $st->fetch();
} catch (\Exception $e) {
    $buku = null;
}

if (!$buku) {
    header('Location: beli-buku.php');
    exit;
}

try {
    $st = db()->prepare('SELECT * FROM users WHERE id = ?');
    $st->execute([$userId]);
    $user = $st->fetch() ?: ['nama' => 'Nabila Assyifa', 'email' => 'nabila@bookrescue.com', 'no_telp' => '081234567890'];
} catch (\Exception $e) {
    $user = ['nama' => 'Nabila Assyifa', 'email' => 'nabila@bookrescue.com', 'no_telp' => '081234567890'];
}

$hargaBuku = (float)$buku['harga'];
$ongkir = 12000;
$biayaAdmin = 2000;
$totalBayar = $hargaBuku + $ongkir + $biayaAdmin;

$error = '';
$old = [
    'nama' => $user['nama'] ?? '',
    'no_hp' => $user['no_telp'] ?? '',
    'alamat' => '',
    'metode_pembayaran' => 'Transfer Bank BCA',
    'metode_pengiriman' => 'JNE Regular',
    'catatan' => ''
];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $old['nama'] = trim((string)($_POST['nama'] ?? ''));
    $old['no_hp'] = trim((string)($_POST['no_hp'] ?? ''));
    $old['alamat'] = trim((string)($_POST['alamat'] ?? ''));
    $old['metode_pembayaran'] = (string)($_POST['metode_pembayaran'] ?? 'Transfer Bank BCA');
    $old['metode_pengiriman'] = (string)($_POST['metode_pengiriman'] ?? 'JNE Regular');
    $old['catatan'] = trim((string)($_POST['catatan'] ?? ''));

    if (empty($old['nama'])) {
        $error = 'Nama penerima wajib diisi.';
    } elseif (empty($old['no_hp']) || strlen($old['no_hp']) < 10) {
        $error = 'Nomor HP/WhatsApp valid wajib diisi.';
    } elseif (empty($old['alamat']) || strlen($old['alamat']) < 8) {
        $error = 'Alamat pengiriman lengkap wajib diisi (minimal 8 karakter).';
    } else {
        try {
            $resi = 'BR-' . date('ymd') . rand(1000, 9999);
            $now = date('Y-m-d H:i:s');

            $st = db()->prepare('INSERT INTO transaksi
                (user_id, id_buku, nama_pembeli, no_hp, alamat, judul, subjudul, tipe, status, harga, tanggal, cover_class, cover_text, cover_image, metode_pembayaran, metode_pengiriman, no_resi)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $st->execute([
                $userId,
                $idBuku,
                $old['nama'],
                $old['no_hp'],
                $old['alamat'],
                $buku['judul'],
                '(' . $buku['penulis'] . ')',
                'buy',
                'completed',
                $totalBayar,
                $now,
                'tx-cover-' . strtolower(substr(preg_replace('/[^a-zA-Z]/', '', $buku['judul']), 0, 6)),
                '',
                $buku['foto1'] ?: 'img/404.webp',
                $old['metode_pembayaran'],
                $old['metode_pengiriman'],
                $resi
            ]);
            $txId = (int)db()->lastInsertId();

            // Insert Notifikasi baru
            $stNotif = db()->prepare('INSERT INTO notifikasi (user_id, judul, deskripsi, icon, warna, dibaca, dibuat_pada) VALUES (?, ?, ?, ?, ?, 0, ?)');
            $stNotif->execute([
                $userId,
                'Pembelian ' . $buku['judul'] . ' Berhasil',
                'Pesanan #' . $resi . ' telah berhasil dibuat. Penjual akan segera memproses pengiriman buku.',
                'fa-solid fa-cart-shopping',
                'green',
                $now
            ]);

            flash_set('success', 'Pembelian berhasil! Pesanan ' . $buku['judul'] . ' sedang diproses dengan resi ' . $resi . '.');
            header('Location: detail-transaksi.php?id=' . $txId);
            exit;
        } catch (\Exception $e) {
            $error = 'Gagal memproses transaksi: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Checkout Pembelian — <?= e($buku['judul']) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="../sidebar.css">
  <link rel="stylesheet" href="../css/checkout.css">
</head>
<body>
<div class="app-shell">
  <?php render_sidebar('jualbeli'); ?>

  <main class="page">
    <a class="back-link" href="beli-bukusatuan.php?id=<?= $idBuku ?>"><i class="fa-solid fa-arrow-left"></i> Kembali ke Detail Buku</a>

    <h1 class="page-title">Checkout Pembelian</h1>

    <?php if (!empty($error)): ?>
      <div style="padding:12px 18px;border-radius:12px;background:#FEECEB;color:#D9383A;border:1px solid #FDC4C2;margin-bottom:20px;font-size:13px;font-weight:600;">
        <i class="fa-solid fa-circle-exclamation" style="margin-right:6px;"></i> <?= e($error) ?>
      </div>
    <?php endif; ?>

    <form method="post" action="checkout.php?id=<?= $idBuku ?>" class="checkout-grid">
      <div class="left-col">
        <!-- Data Penerima -->
        <div class="checkout-card">
          <h2 class="card-title"><i class="fa-solid fa-location-dot"></i> Alamat & Penerima</h2>
          <div class="form-group">
            <label for="nama">Nama Lengkap Penerima</label>
            <input type="text" id="nama" name="nama" required value="<?= e($old['nama']) ?>" placeholder="contoh: Nabila Assyifa">
          </div>
          <div class="form-group">
            <label for="no_hp">Nomor HP / WhatsApp</label>
            <input type="tel" id="no_hp" name="no_hp" required value="<?= e($old['no_hp']) ?>" placeholder="contoh: 081234567890">
          </div>
          <div class="form-group">
            <label for="alamat">Alamat Lengkap Pengiriman</label>
            <textarea id="alamat" name="alamat" rows="3" required placeholder="Jl. Anggrek No. 12, RT 02/RW 05, Kecamatan, Kota, Kode Pos"><?= e($old['alamat']) ?></textarea>
          </div>
          <div class="form-group">
            <label for="catatan">Catatan untuk Penjual (Opsional)</label>
            <input type="text" id="catatan" name="catatan" value="<?= e($old['catatan']) ?>" placeholder="contoh: Tolong bungkus dengan bubble wrap tebal">
          </div>
        </div>

        <!-- Metode Pengiriman -->
        <div class="checkout-card">
          <h2 class="card-title"><i class="fa-solid fa-truck-fast"></i> Kurir Pengiriman</h2>
          <div class="option-list">
            <label class="option-item">
              <input type="radio" name="metode_pengiriman" value="JNE Regular" <?= $old['metode_pengiriman'] === 'JNE Regular' ? 'checked' : '' ?>>
              <div class="option-label">
                <span class="option-name">JNE Regular (Estimasi 2-3 Hari)</span>
                <span class="option-desc">Rp 12.000 • Layanan standar aman</span>
              </div>
            </label>
            <label class="option-item">
              <input type="radio" name="metode_pengiriman" value="SiCepat Ekspres" <?= $old['metode_pengiriman'] === 'SiCepat Ekspres' ? 'checked' : '' ?>>
              <div class="option-label">
                <span class="option-name">SiCepat Ekspres (Estimasi 1-2 Hari)</span>
                <span class="option-desc">Rp 14.000 • Cepat sampai</span>
              </div>
            </label>
            <label class="option-item">
              <input type="radio" name="metode_pengiriman" value="COD (Ketemu Langsung)" <?= $old['metode_pengiriman'] === 'COD (Ketemu Langsung)' ? 'checked' : '' ?>>
              <div class="option-label">
                <span class="option-name">COD / Ambil di Lokasi Penjual</span>
                <span class="option-desc">Gratis • Janjian di area terdekat</span>
              </div>
            </label>
          </div>
        </div>

        <!-- Metode Pembayaran -->
        <div class="checkout-card">
          <h2 class="card-title"><i class="fa-solid fa-credit-card"></i> Metode Pembayaran</h2>
          <div class="option-list">
            <label class="option-item">
              <input type="radio" name="metode_pembayaran" value="Transfer Bank BCA" <?= $old['metode_pembayaran'] === 'Transfer Bank BCA' ? 'checked' : '' ?>>
              <div class="option-label">
                <span class="option-name">Transfer Bank BCA</span>
                <span class="option-desc">No. Rekening Virtual Account otomatis</span>
              </div>
            </label>
            <label class="option-item">
              <input type="radio" name="metode_pembayaran" value="Transfer Bank Mandiri" <?= $old['metode_pembayaran'] === 'Transfer Bank Mandiri' ? 'checked' : '' ?>>
              <div class="option-label">
                <span class="option-name">Transfer Bank Mandiri</span>
                <span class="option-desc">Verifikasi otomatis 24 jam</span>
              </div>
            </label>
            <label class="option-item">
              <input type="radio" name="metode_pembayaran" value="GoPay / E-Wallet" <?= $old['metode_pembayaran'] === 'GoPay / E-Wallet' ? 'checked' : '' ?>>
              <div class="option-label">
                <span class="option-name">GoPay / QRIS E-Wallet</span>
                <span class="option-desc">Scan QRIS instan</span>
              </div>
            </label>
            <label class="option-item">
              <input type="radio" name="metode_pembayaran" value="Saldo BookRescue" <?= $old['metode_pembayaran'] === 'Saldo BookRescue' ? 'checked' : '' ?>>
              <div class="option-label">
                <span class="option-name">Saldo BookRescue</span>
                <span class="option-desc">Bayar instan dari dompet aplikasi</span>
              </div>
            </label>
          </div>
        </div>
      </div>

      <div class="right-col">
        <!-- Ringkasan Pesanan -->
        <div class="summary-card">
          <h2 class="card-title" style="margin-bottom:14px;"><i class="fa-solid fa-receipt"></i> Ringkasan Pesanan</h2>

          <div class="item-preview">
            <div class="item-thumb">
              <img src="../<?= e($buku['foto1'] ?: 'img/404.webp') ?>" alt="<?= e($buku['judul']) ?>">
            </div>
            <div class="item-meta">
              <span class="item-title"><?= e($buku['judul']) ?></span>
              <span class="item-author"><?= e($buku['penulis']) ?></span>
              <span class="item-price"><?= rupiah($hargaBuku) ?>,00</span>
            </div>
          </div>

          <div class="cost-breakdown">
            <div class="cost-row">
              <span>Harga Buku</span>
              <span><?= rupiah($hargaBuku) ?>,00</span>
            </div>
            <div class="cost-row">
              <span>Ongkos Kirim</span>
              <span><?= rupiah($ongkir) ?>,00</span>
            </div>
            <div class="cost-row">
              <span>Biaya Layanan BookRescue</span>
              <span><?= rupiah($biayaAdmin) ?>,00</span>
            </div>
            <div class="cost-row total">
              <span>Total Pembayaran</span>
              <span><?= rupiah($totalBayar) ?>,00</span>
            </div>
          </div>

          <button type="submit" class="btn-pay">
            <i class="fa-solid fa-lock"></i> Bayar Sekarang
          </button>

          <p class="guarantee-note">
            <i class="fa-solid fa-shield-halved" style="color:#00965C;"></i> Transaksi Aman & Terjamin Garansi BookRescue
          </p>
        </div>
      </div>
    </form>
  </main>
</div>
</body>
</html>