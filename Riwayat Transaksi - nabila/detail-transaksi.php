<?php
session_start();
require __DIR__ . '/koneksi.php';

$userId = $_SESSION['user_id'] ?? 1;
$txId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare('SELECT nama, email FROM users WHERE id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch() ?: ['nama' => 'Nabila Assyifa', 'email' => 'nabila@bookrescue.com'];

$stmt = $pdo->prepare('SELECT * FROM transaksi WHERE id = ? AND user_id = ?');
$stmt->execute([$txId, $userId]);
$tx = $stmt->fetch();

function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka): string
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function tanggalIndo(string $datetime): string
{
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $ts = strtotime($datetime);
    return date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts) . ', pukul ' . date('H:i', $ts) . ' WIB';
}

$tipeMap = [
    'buy'      => ['class' => 'buy',    'icon' => 'fa-solid fa-cart-shopping',      'label' => 'Beli Buku'],
    'sell'     => ['class' => 'sell',   'icon' => 'fa-solid fa-tag',                'label' => 'Jual Buku'],
    'donation' => ['class' => 'donate', 'icon' => 'fa-solid fa-hand-holding-heart', 'label' => 'Donasi'],
];

$statusMap = [
    'completed'  => ['icon' => 'fa-solid fa-circle-check',   'label' => 'Selesai',    'class' => 'completed'],
    'processing' => ['icon' => 'fa-regular fa-hourglass-half', 'label' => 'Diproses', 'class' => 'processing'],
    'cancelled'  => ['icon' => 'fa-solid fa-xmark',          'label' => 'Dibatalkan', 'class' => 'cancelled'],
];

$tipe = $tx ? ($tipeMap[$tx['tipe']] ?? $tipeMap['buy']) : $tipeMap['buy'];
$status = $tx ? ($statusMap[$tx['status']] ?? $statusMap['processing']) : $statusMap['processing'];

$hargaBuku = $tx ? (float)$tx['harga'] : 0;
$biayaAdmin = ($tx && $tx['tipe'] === 'buy' && $hargaBuku > 0) ? 2000 : 0;
$biayaKirim = ($tx && $tx['tipe'] === 'buy' && $hargaBuku > 0) ? 12000 : 0;
$totalBayar = $hargaBuku + $biayaAdmin + $biayaKirim;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Detail Transaksi #<?= $txId ?> — BookRescue</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="../sidebar.css">
  <link rel="stylesheet" href="riwayat-transaksi.css">
  <style>
    .detail-container {
      max-width: 720px;
      margin-top: 24px;
      display: flex;
      flex-direction: column;
      gap: 20px;
    }
    .detail-card-box {
      background: #fff;
      border: 1px solid #E6EDF6;
      border-radius: 14px;
      padding: 24px;
    }
    .detail-card-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
      padding-bottom: 16px;
      border-bottom: 1px solid #E6EDF6;
    }
    .detail-order-id {
      font-size: 15px;
      font-weight: 700;
      color: #1B2A41;
    }
    .info-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 16px 24px;
      margin-top: 16px;
    }
    .info-label {
      font-size: 12px;
      color: #7C8BA1;
      margin-bottom: 4px;
    }
    .info-val {
      font-size: 14px;
      font-weight: 600;
      color: #1B2A41;
    }
    .price-breakdown {
      margin-top: 16px;
      border-top: 1px dashed #E6EDF6;
      padding-top: 16px;
    }
    .price-row {
      display: flex;
      justify-content: space-between;
      font-size: 13px;
      color: #7C8BA1;
      margin-bottom: 8px;
    }
    .price-row.total {
      font-size: 16px;
      font-weight: 700;
      color: #2F80ED;
      margin-top: 12px;
      padding-top: 12px;
      border-top: 1px solid #E6EDF6;
    }
    .action-btn-row {
      display: flex;
      gap: 12px;
      margin-top: 24px;
    }
    .btn-primary {
      padding: 10px 20px;
      background: #2F80ED;
      color: #fff;
      border: none;
      border-radius: 8px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }
    .btn-secondary {
      padding: 10px 20px;
      background: #F6FAFF;
      color: #2F80ED;
      border: 1px solid #2F80ED;
      border-radius: 8px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }
  </style>
</head>
<body>
  <div class="app-shell">

    <aside class="sidebar">
      <div class="brand-row">
        <a class="brand" href="../index.html">
          <img src="../img/kucing.webp" alt="BookRescue">
          <span>BookRescue</span>
        </a>
        <button class="menu-toggle" type="button" aria-label="Buka menu"><i class="fa-solid fa-bars"></i></button>
      </div>
      <div class="sidebar-search"><i class="fa-solid fa-magnifying-glass"></i><span>Search</span></div>
      <nav class="nav-list">
        <a class="nav-link" href="../Home - clar/home.html"><i class="fa-solid fa-house"></i><span>Home</span></a>
        <a class="nav-link" href="../Chat Forum - nabila/forum-chat.php"><i class="fa-regular fa-comments"></i><span>Forum</span></a>
        <a class="nav-link" href="../Beli Buku - cath/beli-buku.html"><i class="fa-solid fa-tag"></i><span>Jual / Beli</span></a>
        <a class="nav-link notifications" href="../Inbox - nabila/inbox.php">
          <span class="nav-label"><i class="fa-regular fa-bell"></i><span>Notifications</span></span>
          <span class="notification-count">5</span>
        </a>
      </nav>
      <div class="sidebar-spacer"></div>
      <nav class="bottom-nav">
        <a class="nav-link active" href="riwayat-transaksi.php"><i class="fa-solid fa-clock-rotate-left"></i><span>Transaksi</span></a>
        <a class="nav-link" href="#"><i class="fa-solid fa-gear"></i><span>Settings</span></a>
      </nav>
      <a class="profile-card" href="../Profil - vania/profile.html">
        <div class="profile-avatar"><i class="fa-solid fa-user"></i><span class="online-dot"></span></div>
        <div class="profile-info">
          <div class="profile-name"><?= e($user['nama']) ?></div>
          <div class="profile-email"><?= e($user['email']) ?></div>
        </div>
        <i class="fa-solid fa-chevron-right profile-menu" style="font-size:11px;"></i>
      </a>
    </aside>

    <main class="page">
      <div class="page-header">
        <a class="back-btn" href="riwayat-transaksi.php" aria-label="Kembali"><i class="fa-solid fa-arrow-left"></i></a>
        <h1>Detail Transaksi</h1>
      </div>

      <?php if (!$tx): ?>
        <div style="background:#fff; border-radius:12px; padding:32px; text-align:center; margin-top:20px; border:1px solid #E6EDF6;">
          <p style="color:#7C8BA1; margin-bottom:16px;">Transaksi tidak ditemukan atau telah dihapus.</p>
          <a href="riwayat-transaksi.php" class="btn-primary"><i class="fa-solid fa-arrow-left"></i> Kembali ke Riwayat Transaksi</a>
        </div>
      <?php else: ?>
        <div class="detail-container">
          <div class="detail-card-box">
            <div class="detail-card-header">
              <div>
                <div class="detail-order-id">No. Transaksi #BR-TX<?= str_pad((string)$tx['id'], 5, '0', STR_PAD_LEFT) ?></div>
                <div style="font-size:12px; color:#7C8BA1; margin-top:4px;">Waktu: <?= tanggalIndo($tx['tanggal']) ?></div>
              </div>
              <span class="tx-status <?= e($status['class']) ?>"><i class="<?= $status['icon'] ?>"></i> <?= $status['label'] ?></span>
            </div>

            <!-- Kartu Buku -->
            <div class="tx-row" style="border:none; padding:0; background:transparent;">
              <?php if (!empty($tx['cover_image'])): ?>
                <div class="tx-cover"><img src="<?= e($tx['cover_image']) ?>" alt="<?= e($tx['judul']) ?>" style="width:100%;height:100%;object-fit:cover;"></div>
              <?php else: ?>
                <div class="tx-cover <?= e($tx['cover_class']) ?>"><?= nl2br(e($tx['cover_text'] ?: $tx['judul'])) ?></div>
              <?php endif; ?>

              <div class="tx-info">
                <div class="tx-title" style="font-size:16px;"><?= e($tx['judul']) ?></div>
                <?php if (!empty($tx['subjudul'])): ?>
                  <div class="tx-subtitle"><?= e($tx['subjudul']) ?></div>
                <?php endif; ?>
                <span class="tx-badge <?= $tipe['class'] ?>"><i class="<?= $tipe['icon'] ?>"></i> <?= $tipe['label'] ?></span>
              </div>

              <div class="tx-price-col">
                <div class="tx-price" style="font-size:18px;"><?= rupiah($tx['harga']) ?></div>
              </div>
            </div>

            <!-- Detail Pengiriman & Pembayaran -->
            <div class="info-grid">
              <div>
                <div class="info-label">Metode Pembayaran</div>
                <div class="info-val"><i class="fa-regular fa-credit-card"></i> <?= e($tx['metode_pembayaran'] ?: 'Transfer Bank') ?></div>
              </div>
              <div>
                <div class="info-label">Metode Pengiriman</div>
                <div class="info-val"><i class="fa-solid fa-truck"></i> <?= e($tx['metode_pengiriman'] ?: 'JNE Regular') ?></div>
              </div>
              <div>
                <div class="info-label">Nomor Resi Pengiriman</div>
                <div class="info-val"><i class="fa-solid fa-barcode"></i> <?= e($tx['no_resi'] ?: 'BR-8829102491') ?></div>
              </div>
              <div>
                <div class="info-label">Status Pesanan</div>
                <div class="info-val"><?= $status['label'] ?></div>
              </div>
            </div>

            <!-- Rincian Biaya -->
            <div class="price-breakdown">
              <div class="price-row">
                <span>Harga Buku</span>
                <span><?= rupiah($hargaBuku) ?></span>
              </div>
              <?php if ($biayaKirim > 0): ?>
              <div class="price-row">
                <span>Biaya Pengiriman</span>
                <span><?= rupiah($biayaKirim) ?></span>
              </div>
              <?php endif; ?>
              <?php if ($biayaAdmin > 0): ?>
              <div class="price-row">
                <span>Biaya Layanan & Aplikasi</span>
                <span><?= rupiah($biayaAdmin) ?></span>
              </div>
              <?php endif; ?>
              <div class="price-row total">
                <span>Total Pembayaran</span>
                <span><?= rupiah($totalBayar) ?></span>
              </div>
            </div>
          </div>

          <div class="action-btn-row">
            <a href="riwayat-transaksi.php" class="btn-secondary"><i class="fa-solid fa-arrow-left"></i> Kembali ke Riwayat</a>
            <a href="../Beli Buku - cath/beli-buku.html" class="btn-primary"><i class="fa-solid fa-bag-shopping"></i> Belanja Buku Lain</a>
          </div>
        </div>
      <?php endif; ?>
    </main>
  </div>
</body>
</html>
