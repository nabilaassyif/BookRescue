<?php
session_start();
require __DIR__ . '/koneksi.php';

date_default_timezone_set('Asia/Jakarta');

$userId = $_SESSION['user_id'] ?? 1;

$stmt = $pdo->prepare('SELECT id, nama, email, avatar_class FROM users WHERE id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch() ?: ['id' => 1, 'nama' => 'Nabila Assyifa', 'email' => 'nabila@bookrescue.com', 'avatar_class' => 'rina'];

$stmt = $pdo->prepare(
    'SELECT id, judul, deskripsi, icon, warna, dibaca, dibuat_pada
     FROM notifikasi
     WHERE user_id = ?
     ORDER BY dibuat_pada DESC'
);
$stmt->execute([$userId]);
$notifikasi = $stmt->fetchAll();

$batasHariIni = strtotime('yesterday 23:59:59');
$hariIni      = [];
$sebelumnya   = [];
$belumDibaca  = 0;

foreach ($notifikasi as $n) {
    if (!(int)$n['dibaca']) {
        $belumDibaca++;
    }
    if (strtotime($n['dibuat_pada']) >= $batasHariIni) {
        $hariIni[] = $n;
    } else {
        $sebelumnya[] = $n;
    }
}

function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function waktuNotif(string $datetime): string
{
    $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $ts = strtotime($datetime);

    if (date('Y-m-d', $ts) === date('Y-m-d')) {
        return date('H:i', $ts);
    }
    if (date('Y-m-d', $ts) === date('Y-m-d', strtotime('yesterday'))) {
        return 'Kemarin';
    }
    return date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)];
}

function renderKartu(array $n): void
{
    $unread = !(int)$n['dibaca'];
    ?>
    <div class="notif-card" data-id="<?= (int)$n['id'] ?>" data-unread="<?= $unread ? 'true' : 'false' ?>" onclick="markAsRead(this)">
      <div class="notif-icon <?= e($n['warna']) ?>"><i class="<?= e($n['icon']) ?>"></i></div>
      <div class="notif-body">
        <div class="notif-title"><?= e($n['judul']) ?></div>
        <div class="notif-desc"><?= e($n['deskripsi']) ?></div>
      </div>
      <div class="notif-meta">
        <span class="notif-time"><?= e(waktuNotif($n['dibuat_pada'])) ?></span>
        <?php if ($unread): ?><span class="unread-dot"></span><?php endif; ?>
        <i class="fa-solid fa-chevron-right notif-arrow"></i>
      </div>
    </div>
    <?php
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inbox — BookRescue</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="../sidebar.css">
  <link rel="stylesheet" href="inbox.css">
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
        <a class="nav-link notifications active" href="inbox.php">
          <span class="nav-label"><i class="fa-regular fa-bell"></i><span>Notifications</span></span>
          <span class="notification-count" id="notificationCount"><?= $belumDibaca ?></span>
        </a>
      </nav>
      <div class="sidebar-spacer"></div>
      <nav class="bottom-nav">
        <a class="nav-link" href="../Riwayat Transaksi - nabila/riwayat-transaksi.php"><i class="fa-solid fa-clock-rotate-left"></i><span>Transaksi</span></a>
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
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <h1 style="margin:0;">Inbox Notifikasi</h1>
        <?php if ($belumDibaca > 0): ?>
          <button type="button" onclick="markAllAsRead()" style="background:none; border:none; color:#2F80ED; font-size:13px; font-weight:600; cursor:pointer;">
            <i class="fa-solid fa-check-double"></i> Tandai Semua Dibaca
          </button>
        <?php endif; ?>
      </div>

      <div class="notif-tabs">
        <button id="tabSemua" class="notif-tab active" type="button" onclick="showAllNotifications()">Semua</button>
        <button id="tabBelumDibaca" class="notif-tab" type="button" onclick="showUnreadNotifications()">Belum Dibaca</button>
      </div>

      <?php if (empty($notifikasi)): ?>
        <p style="text-align:center;padding:48px;color:#888;">Belum ada notifikasi.</p>
      <?php endif; ?>

      <?php if (!empty($hariIni)): ?>
      <section class="notif-section" id="sectionHariIni">
        <h2>Hari Ini</h2>
        <div class="notif-list">
          <?php foreach ($hariIni as $n) renderKartu($n); ?>
        </div>
      </section>
      <?php endif; ?>

      <?php if (!empty($sebelumnya)): ?>
      <section class="notif-section" id="sectionSebelumnya">
        <h2>Sebelumnya</h2>
        <div class="notif-list">
          <?php foreach ($sebelumnya as $n) renderKartu($n); ?>
        </div>
      </section>
      <?php endif; ?>
    </main>
  </div>

  <script>
    function updateNotificationCount() {
      const unreadCount = document.querySelectorAll('.notif-card[data-unread="true"]').length;
      const countEl = document.getElementById('notificationCount');
      if (countEl) countEl.textContent = unreadCount;
    }

    function showAllNotifications() {
      document.getElementById('tabSemua').classList.add('active');
      document.getElementById('tabBelumDibaca').classList.remove('active');
      document.querySelectorAll('.notif-card').forEach((c) => { c.hidden = false; });
      document.querySelectorAll('.notif-section').forEach((s) => { s.hidden = false; });
    }

    function showUnreadNotifications() {
      document.getElementById('tabBelumDibaca').classList.add('active');
      document.getElementById('tabSemua').classList.remove('active');
      document.querySelectorAll('.notif-card').forEach((c) => {
        c.hidden = c.dataset.unread !== 'true';
      });
      document.querySelectorAll('.notif-section').forEach((section) => {
        section.hidden = ![...section.querySelectorAll('.notif-card')].some((c) => !c.hidden);
      });
    }

    function markAsRead(card) {
      if (card.dataset.unread !== 'true') return;

      card.dataset.unread = 'false';
      const dot = card.querySelector('.unread-dot');
      if (dot) dot.remove();
      updateNotificationCount();

      const body = new URLSearchParams({ id: card.dataset.id });
      fetch('tandai-dibaca.php', { method: 'POST', body })
        .then((res) => res.json())
        .then((data) => { if (!data.success) throw new Error(); })
        .catch(() => {
          card.dataset.unread = 'true';
          const meta = card.querySelector('.notif-meta');
          const arrow = card.querySelector('.notif-arrow');
          const newDot = document.createElement('span');
          newDot.className = 'unread-dot';
          meta.insertBefore(newDot, arrow);
          updateNotificationCount();
        });
    }

    function markAllAsRead() {
      const body = new URLSearchParams({ id: 'all' });
      fetch('tandai-dibaca.php', { method: 'POST', body })
        .then((res) => res.json())
        .then((data) => {
          if (data.success) {
            document.querySelectorAll('.notif-card').forEach(card => {
              card.dataset.unread = 'false';
              const dot = card.querySelector('.unread-dot');
              if (dot) dot.remove();
            });
            updateNotificationCount();
            if (document.getElementById('tabBelumDibaca').classList.contains('active')) {
              showUnreadNotifications();
            }
          }
        });
    }
  </script>
</body>
</html>
