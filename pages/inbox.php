<?php
/**
 * BookRescue — Inbox Notifikasi
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/sidebar.php';

date_default_timezone_set('Asia/Jakarta');
$userId = $_SESSION['user_id'] ?? 1;

try {
    $st = db()->prepare('SELECT id, nama, email, avatar_class FROM users WHERE id = ?');
    $st->execute([$userId]);
    $user = $st->fetch() ?: ['id' => 1, 'nama' => 'Nabila Assyifa', 'email' => 'nabila@bookrescue.com', 'avatar_class' => 'rina'];

    $st = db()->prepare('SELECT id, judul, deskripsi, icon, warna, dibaca, dibuat_pada FROM notifikasi WHERE user_id = ? ORDER BY dibuat_pada DESC');
    $st->execute([$userId]);
    $notifikasi = $st->fetchAll();
} catch (\Exception $e) {
    $user = ['id' => 1, 'nama' => 'Nabila Assyifa', 'email' => 'nabila@bookrescue.com'];
    $notifikasi = [];
}

$batasHariIni = strtotime('yesterday 23:59:59');
$hariIni = $sebelumnya = [];
$belumDibaca = 0;

foreach ($notifikasi as $n) {
    if (!(int)$n['dibaca']) $belumDibaca++;
    if (strtotime($n['dibuat_pada']) >= $batasHariIni) {
        $hariIni[] = $n;
    } else {
        $sebelumnya[] = $n;
    }
}

function waktuNotif(string $datetime): string
{
    $bulan = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $ts = strtotime($datetime);
    if (date('Y-m-d', $ts) === date('Y-m-d')) return date('H:i', $ts);
    if (date('Y-m-d', $ts) === date('Y-m-d', strtotime('yesterday'))) return 'Kemarin';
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
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../sidebar.css">
  <link rel="stylesheet" href="../css/inbox.css">
</head>
<body>
  <div class="app-shell">
    <?php render_sidebar('inbox'); ?>

    <main class="page">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
        <h1 style="margin:0;">Inbox Notifikasi</h1>
        <?php if ($belumDibaca > 0): ?>
          <button type="button" onclick="markAllAsRead()" style="background:none;border:none;color:#2F80ED;font-size:13px;font-weight:600;cursor:pointer;">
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
      document.querySelectorAll('.notif-card').forEach(c => { c.hidden = false; });
      document.querySelectorAll('.notif-section').forEach(s => { s.hidden = false; });
    }
    function showUnreadNotifications() {
      document.getElementById('tabBelumDibaca').classList.add('active');
      document.getElementById('tabSemua').classList.remove('active');
      document.querySelectorAll('.notif-card').forEach(c => { c.hidden = c.dataset.unread !== 'true'; });
      document.querySelectorAll('.notif-section').forEach(s => {
        s.hidden = ![...s.querySelectorAll('.notif-card')].some(c => !c.hidden);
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
        .then(r => r.json())
        .catch(() => {});
    }
    function markAllAsRead() {
      fetch('tandai-dibaca.php', { method: 'POST', body: new URLSearchParams({ id: 'all' }) })
        .then(r => r.json())
        .then(data => {
          if (data.success) {
            document.querySelectorAll('.notif-card').forEach(c => {
              c.dataset.unread = 'false';
              const dot = c.querySelector('.unread-dot');
              if (dot) dot.remove();
            });
            updateNotificationCount();
          }
        });
    }
  </script>
</body>
</html>
