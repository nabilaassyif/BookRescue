<?php
/**
 * BookRescue — Sidebar terpusat
 * Panggil render_sidebar('home') | 'forum' | 'jualbeli' | 'inbox' | 'transaksi' | 'profil'
 */

declare(strict_types=1);

if (!function_exists('db')) {
    require_once __DIR__ . '/db.php';
}

function render_sidebar(string $active = ''): void
{
    $userId = $_SESSION['user_id'] ?? 1;

    // Ambil data user
    try {
        $st = db()->prepare('SELECT nama, email FROM users WHERE id = ?');
        $st->execute([$userId]);
        $user = $st->fetch() ?: ['nama' => 'Nabila Assyifa', 'email' => 'nabila@bookrescue.com'];
    } catch (\Exception $e) {
        $user = ['nama' => 'Nabila Assyifa', 'email' => 'nabila@bookrescue.com'];
    }

    // Hitung notifikasi belum dibaca
    try {
        $cnt = (int) db()->prepare('SELECT COUNT(*) FROM notifikasi WHERE user_id = ? AND dibaca = 0')
                        ->execute([$userId]) ? db()->prepare('SELECT COUNT(*) FROM notifikasi WHERE user_id = ? AND dibaca = 0')->execute([$userId]) : 0;
        $st2 = db()->prepare('SELECT COUNT(*) FROM notifikasi WHERE user_id = ? AND dibaca = 0');
        $st2->execute([$userId]);
        $unread = (int) $st2->fetchColumn();
    } catch (\Exception $e) {
        $unread = 0;
    }

    // Resolusi path relatif ke root
    $root = _sidebar_root();

    $nav = [
        ['key' => 'home',      'href' => $root . 'pages/home.php',              'icon' => 'fa-solid fa-house',         'label' => 'Home'],
        ['key' => 'forum',     'href' => $root . 'pages/forum.php',             'icon' => 'fa-regular fa-comments',    'label' => 'Forum'],
        ['key' => 'jualbeli',  'href' => $root . 'pages/beli-buku.php',         'icon' => 'fa-solid fa-tag',           'label' => 'Jual / Beli'],
        ['key' => 'inbox',     'href' => $root . 'pages/inbox.php',             'icon' => 'fa-regular fa-bell',        'label' => 'Notifications', 'badge' => $unread],
        ['key' => 'transaksi', 'href' => $root . 'pages/riwayat-transaksi.php', 'icon' => 'fa-solid fa-clock-rotate-left', 'label' => 'Transaksi'],
        ['key' => 'profil',    'href' => $root . 'pages/profile.php',           'icon' => 'fa-regular fa-user',        'label' => 'Profil', 'mobile_only' => true],
    ];
    $bottom = [
        ['key' => 'profil', 'href' => $root . 'pages/profile.php', 'icon' => 'fa-solid fa-user-gear', 'label' => 'Pengaturan Profil'],
    ];
    ?>
    <aside class="sidebar" id="appSidebar">
      <div class="brand-row">
        <a class="brand" href="<?= e($root) ?>pages/home.php">
          <img src="<?= e($root) ?>img/kucing.webp" alt="BookRescue">
          <span>BookRescue</span>
        </a>
        <button class="menu-toggle" type="button" aria-label="Buka menu" onclick="document.getElementById('appSidebar').classList.toggle('expanded');">
          <i class="fa-solid fa-bars"></i>
        </button>
      </div>

      <a class="sidebar-search" href="<?= e($root) ?>pages/beli-buku.php" style="text-decoration:none;">
        <i class="fa-solid fa-magnifying-glass"></i>
        <span>Cari buku...</span>
      </a>

      <nav class="nav-list">
        <?php foreach ($nav as $item): ?>
          <?php $extraClass = !empty($item['mobile_only']) ? ' mobile-nav-only' : ''; ?>
          <?php if (!empty($item['badge'])): ?>
          <a class="nav-link notifications<?= $active === $item['key'] ? ' active' : '' ?><?= $extraClass ?>" href="<?= e($item['href']) ?>">
            <span class="nav-label"><i class="<?= e($item['icon']) ?>"></i><span><?= e($item['label']) ?></span></span>
            <span class="notification-count" id="notificationCount"><?= (int)$item['badge'] ?></span>
          </a>
          <?php else: ?>
          <a class="nav-link<?= $active === $item['key'] ? ' active' : '' ?><?= $extraClass ?>" href="<?= e($item['href']) ?>">
            <i class="<?= e($item['icon']) ?>"></i><span><?= e($item['label']) ?></span>
          </a>
          <?php endif; ?>
        <?php endforeach; ?>
      </nav>

      <div class="sidebar-spacer"></div>

      <nav class="bottom-nav">
        <?php foreach ($bottom as $item): ?>
        <a class="nav-link<?= $active === $item['key'] ? ' active' : '' ?>" href="<?= e($item['href']) ?>">
          <i class="<?= e($item['icon']) ?>"></i><span><?= e($item['label']) ?></span>
        </a>
        <?php endforeach; ?>
      </nav>

      <a class="profile-card<?= $active === 'profil' ? ' active' : '' ?>" href="<?= e($root) ?>pages/profile.php">
        <div class="profile-avatar">
          <i class="fa-solid fa-user"></i>
          <span class="online-dot"></span>
        </div>
        <div class="profile-info">
          <div class="profile-name"><?= e($user['nama']) ?></div>
          <div class="profile-email"><?= e($user['email']) ?></div>
        </div>
        <i class="fa-solid fa-chevron-right profile-menu" style="font-size:11px;"></i>
      </a>
    </aside>
    <?php
}

/** Hitung path relatif ke root dari file yang memanggil sidebar */
function _sidebar_root(): string
{
    // Semua halaman ada di /pages/ → root = '../'
    return '../';
}
