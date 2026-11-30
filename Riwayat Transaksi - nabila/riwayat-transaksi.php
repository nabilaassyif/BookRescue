<?php
session_start();
require __DIR__ . '/koneksi.php';

$userId = $_SESSION['user_id'] ?? 1;

$stmt = $pdo->prepare('SELECT nama, email FROM users WHERE id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch() ?: ['nama' => 'Nabila Assyifa', 'email' => 'nabila@bookrescue.com'];

$stmt = $pdo->prepare(
    'SELECT id, judul, subjudul, tipe, status, harga, tanggal, cover_class, cover_text, cover_image
     FROM transaksi
     WHERE user_id = ?
     ORDER BY tanggal DESC'
);
$stmt->execute([$userId]);
$transaksi = $stmt->fetchAll();

$totalCount = count($transaksi);
$buyCount   = count(array_filter($transaksi, fn($t) => $t['tipe'] === 'buy'));
$sellCount  = count(array_filter($transaksi, fn($t) => $t['tipe'] === 'sell'));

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
    $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $ts = strtotime($datetime);
    return date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts) . ' • ' . date('H:i', $ts);
}

$tipeMap = [
    'buy'      => ['class' => 'buy',    'icon' => 'fa-solid fa-cart-shopping',      'label' => 'Beli Buku'],
    'sell'     => ['class' => 'sell',   'icon' => 'fa-solid fa-tag',                'label' => 'Jual Buku'],
    'donation' => ['class' => 'donate', 'icon' => 'fa-solid fa-hand-holding-heart', 'label' => 'Donasi'],
];

$statusMap = [
    'completed'  => ['icon' => 'fa-solid fa-circle-check',   'label' => 'Selesai'],
    'processing' => ['icon' => 'fa-regular fa-hourglass-half', 'label' => 'Diproses'],
    'cancelled'  => ['icon' => 'fa-solid fa-xmark',          'label' => 'Dibatalkan'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Riwayat Transaksi — BookRescue</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="../sidebar.css">
  <link rel="stylesheet" href="riwayat-transaksi.css">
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
        <a class="back-btn" href="../Profil - vania/profile.html" aria-label="Kembali"><i class="fa-solid fa-arrow-left"></i></a>
        <h1>Riwayat Transaksi</h1>
      </div>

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
            <div class="tx-cover"><img src="<?= e($t['cover_image']) ?>" alt="<?= e($t['judul']) ?>" style="width:100%;height:100%;object-fit:cover;"></div>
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

          <button class="tx-detail-btn" type="button"
                  onclick="location.href='detail-transaksi.php?id=<?= (int)$t['id'] ?>'">Detail &gt;</button>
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
        rows.forEach((r) => { r.hidden = false; });
      } else {
        runningTab.classList.add('active'); allTab.classList.remove('active');
        rows.forEach((r) => { r.hidden = r.dataset.status !== 'processing'; });
      }
      const visible = [...rows].filter((r) => !r.hidden);
      document.getElementById('totalCount').textContent = visible.length;
      document.getElementById('buyCount').textContent = visible.filter((r) => r.dataset.type === 'buy').length;
      document.getElementById('sellCount').textContent = visible.filter((r) => r.dataset.type === 'sell').length;
    }
    showTab('all');
  </script>
</body>
</html>