<?php
/**
 * BookRescue — Riwayat Transaksi
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/sidebar.php';

$userId = $_SESSION['user_id'] ?? 1;

try {
    $st = db()->prepare('SELECT nama, email FROM users WHERE id = ?');
    $st->execute([$userId]);
    $user = $st->fetch() ?: ['nama' => 'Nabila Assyifa', 'email' => 'nabila@bookrescue.com'];

    $st = db()->prepare('SELECT id,judul,subjudul,tipe,status,harga,tanggal,cover_class,cover_text,cover_image FROM transaksi WHERE user_id = ? ORDER BY tanggal DESC');
    $st->execute([$userId]);
    $transaksi = $st->fetchAll();
} catch (\Exception $e) {
    $user = ['nama' => 'Nabila Assyifa', 'email' => 'nabila@bookrescue.com'];
    $transaksi = [];
}

$totalCount = count($transaksi);
$buyCount   = count(array_filter($transaksi, fn($t) => $t['tipe'] === 'buy'));
$sellCount  = count(array_filter($transaksi, fn($t) => $t['tipe'] === 'sell'));

function tanggalIndo(string $datetime): string {
    $bulan = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $ts = strtotime($datetime);
    return date('j',$ts).' '.$bulan[(int)date('n',$ts)].' '.date('Y',$ts).' • '.date('H:i',$ts);
}

$tipeMap = [
    'buy'      => ['class'=>'buy',    'icon'=>'fa-solid fa-cart-shopping',      'label'=>'Beli Buku'],
    'sell'     => ['class'=>'sell',   'icon'=>'fa-solid fa-tag',                'label'=>'Jual Buku'],
    'donation' => ['class'=>'donate', 'icon'=>'fa-solid fa-hand-holding-heart', 'label'=>'Donasi'],
];
$statusMap = [
    'completed'  => ['icon'=>'fa-solid fa-circle-check',    'label'=>'Selesai'],
    'processing' => ['icon'=>'fa-regular fa-hourglass-half', 'label'=>'Diproses'],
    'cancelled'  => ['icon'=>'fa-solid fa-xmark',           'label'=>'Dibatalkan'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Riwayat Transaksi — BookRescue</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../sidebar.css">
  <link rel="stylesheet" href="../css/riwayat-transaksi.css">
</head>
<body>
  <div class="app-shell">
    <?php render_sidebar('transaksi'); ?>

    <main class="page">
      <div class="page-header">
        <a class="back-btn" href="home.php" aria-label="Kembali ke Home"><i class="fa-solid fa-arrow-left"></i></a>
        <h1>Riwayat Transaksi</h1>
      </div>

      <?php $flash = flash_get(); if ($flash): ?>
        <div style="padding:12px 18px;border-radius:12px;background:#DFF8ED;color:#00965C;border:1px solid #A3E9C8;margin-bottom:20px;font-size:13px;font-weight:700;">
          <i class="fa-solid fa-circle-check" style="margin-right:6px;"></i> <?= e($flash['msg']) ?>
        </div>
      <?php endif; ?>

      <div class="tab-row">
        <button id="allTab" class="rtab active" type="button" onclick="showTab('all')">Semua Transaksi</button>
        <button id="runningTab" class="rtab" type="button" onclick="showTab('running')">Pesanan Berjalan</button>
      </div>

      <div class="stats-bar" id="statistics">
        <div class="stat-item">
          <div class="stat-icon"><i class="fa-regular fa-file-lines"></i></div>
          <div><div class="stat-label">Total Transaksi</div><div class="stat-value" id="totalCount"><?= $totalCount ?></div></div>
        </div>
        <div class="stat-item bordered">
          <div class="stat-icon"><i class="fa-solid fa-cart-shopping"></i></div>
          <div><div class="stat-label">Pembelian</div><div class="stat-value" id="buyCount"><?= $buyCount ?></div></div>
        </div>
        <div class="stat-item">
          <div class="stat-icon"><i class="fa-solid fa-arrow-up-from-bracket"></i></div>
          <div><div class="stat-label">Penjualan</div><div class="stat-value" id="sellCount"><?= $sellCount ?></div></div>
        </div>
      </div>

      <div class="tx-list" id="transactionList">
        <?php if (empty($transaksi)): ?>
          <p style="text-align:center;padding:32px;color:#888;">Belum ada transaksi.</p>
        <?php endif; ?>
        <?php foreach ($transaksi as $t):
            $tipe   = $tipeMap[$t['tipe']]     ?? $tipeMap['buy'];
            $status = $statusMap[$t['status']] ?? $statusMap['processing'];
        ?>
        <div class="tx-row" data-type="<?= e($t['tipe']) ?>" data-status="<?= e($t['status']) ?>">
          <?php if (!empty($t['cover_image'])): ?>
            <div class="tx-cover"><img src="../<?= e($t['cover_image']) ?>" alt="<?= e($t['judul']) ?>" style="width:100%;height:100%;object-fit:cover;"></div>
          <?php else: ?>
            <div class="tx-cover <?= e($t['cover_class']) ?>"><?= nl2br(e($t['cover_text'] ?: $t['judul'])) ?></div>
          <?php endif; ?>
          <div class="tx-info">
            <div class="tx-title"><?= e($t['judul']) ?></div>
            <?php if (!empty($t['subjudul'])): ?>
              <div class="tx-subtitle"><?= e($t['subjudul']) ?></div>
            <?php endif; ?>
            <span class="tx-badge <?= $tipe['class'] ?>"><i class="<?= $tipe['icon'] ?>"></i> <?= $tipe['label'] ?></span>
            <div class="tx-date"><i class="fa-regular fa-calendar"></i> <?= tanggalIndo($t['tanggal']) ?></div>
          </div>
          <div class="tx-price-col">
            <div class="tx-price"><?= rupiah($t['harga']) ?></div>
            <span class="tx-status <?= e($t['status']) ?>"><i class="<?= $status['icon'] ?>"></i> <?= $status['label'] ?></span>
          </div>
          <button class="tx-detail-btn" type="button" onclick="location.href='detail-transaksi.php?id=<?= (int)$t['id'] ?>'">Detail &gt;</button>
        </div>
        <?php endforeach; ?>
      </div>
    </main>
  </div>

  <script>
    function showTab(tab) {
      const allTab = document.getElementById('allTab');
      const runningTab = document.getElementById('runningTab');
      const rows = document.querySelectorAll('.tx-row');
      if (tab === 'all') {
        allTab.classList.add('active'); runningTab.classList.remove('active');
        rows.forEach(r => { r.hidden = false; });
      } else {
        runningTab.classList.add('active'); allTab.classList.remove('active');
        rows.forEach(r => { r.hidden = r.dataset.status !== 'processing'; });
      }
      const visible = [...rows].filter(r => !r.hidden);
      document.getElementById('totalCount').textContent = visible.length;
      document.getElementById('buyCount').textContent   = visible.filter(r => r.dataset.type === 'buy').length;
      document.getElementById('sellCount').textContent  = visible.filter(r => r.dataset.type === 'sell').length;
    }
    showTab('all');
  </script>
</body>
</html>
