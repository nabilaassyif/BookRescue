<?php
declare(strict_types=1);
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/sidebar.php';

const IKON = [
    'blue'   => 'fa-solid fa-user-group',
    'orange' => 'fa-solid fa-book-bookmark',
    'yellow' => 'fa-regular fa-star',
    'purple' => 'fa-solid fa-tag',
];

$errors = [];
$tab  = ($_GET['tab'] ?? 'diskusi') === 'pesan' ? 'pesan' : 'diskusi';
$q    = trim((string) ($_GET['q'] ?? ''));
$baru = isset($_GET['baru']) && $tab === 'diskusi';
$old  = ['judul' => '', 'pesan' => '', 'ikon' => 'blue'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $baru = true;
    $tab  = 'diskusi';
    $old['judul'] = trim((string) ($_POST['judul'] ?? ''));
    $old['pesan'] = trim((string) ($_POST['pesan'] ?? ''));
    $old['ikon']  = (string) ($_POST['ikon'] ?? '');

    if (!csrf_check()) {
        $errors[] = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    }
    if ($old['judul'] === '' || mb_strlen($old['judul']) > 80) {
        $errors[] = 'Judul ruang diskusi wajib diisi (maksimal 80 karakter).';
    }
    if ($old['pesan'] === '' || mb_strlen($old['pesan']) > 300) {
        $errors[] = 'Pesan pembuka wajib diisi (maksimal 300 karakter).';
    }
    if (!isset(IKON[$old['ikon']])) {
        $errors[] = 'Ikon tidak valid.';
    }

    if (!$errors) {
        $st = db()->prepare('INSERT INTO threads (tipe, judul, ikon, pengirim, pesan_terakhir, waktu, unread)
                             VALUES ("diskusi", ?, ?, "Anonymous", ?, ?, 0)');
        $st->execute([$old['judul'], $old['ikon'], $old['pesan'], date('Y-m-d H:i:s')]);
        flash_set('success', 'Ruang diskusi "' . $old['judul'] . '" berhasil dibuat.');
        header('Location: forum.php');
        exit;
    }
}

$sql  = 'SELECT * FROM threads WHERE tipe = ?';
$args = [$tab];
if ($q !== '') {
    $sql   .= " AND (judul LIKE ? ESCAPE '\\' OR pesan_terakhir LIKE ? ESCAPE '\\' OR pengirim LIKE ? ESCAPE '\\')";
    $like   = '%' . addcslashes($q, '%_\\') . '%';
    array_push($args, $like, $like, $like);
}
$sql .= ' ORDER BY waktu DESC, id DESC';
$st = db()->prepare($sql);
$st->execute($args);
$threads = $st->fetchAll();

$flash = flash_get();
$qs = fn(array $p) => '?' . http_build_query(array_filter($p, fn($v) => $v !== '' && $v !== null));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Forum - BookRescue</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="forum.css">
  <link rel="stylesheet" href="forum-php.css">
</head>
<body>
    <div class="app-shell">
      <?php render_sidebar('forum'); ?>

      <main class="main">
        <div class="page-header">
          <h1>Forum</h1>
          <?php if ($baru): ?>
            <a class="add-btn" href="forum.php" aria-label="Tutup formulir"><i class="fa-solid fa-xmark"></i></a>
          <?php elseif ($tab === 'diskusi'): ?>
            <a class="add-btn" href="forum.php?baru=1" aria-label="Buat diskusi baru"><i class="fa-solid fa-plus"></i></a>
          <?php endif; ?>
        </div>

        <?php if ($flash): ?>
          <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['msg']) ?></div>
        <?php endif; ?>

        <?php if ($baru): ?>
          <?php if ($errors): ?>
            <div class="alert alert-error" role="alert">
              <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
            </div>
          <?php endif; ?>
          <form class="new-thread" method="post" action="forum.php?baru=1">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <label for="judul">Judul ruang diskusi</label>
            <input type="text" id="judul" name="judul" maxlength="80" required value="<?= e($old['judul']) ?>">

            <label for="pesan">Pesan pembuka</label>
            <textarea id="pesan" name="pesan" rows="3" maxlength="300" required><?= e($old['pesan']) ?></textarea>

            <label>Ikon</label>
            <div class="icon-picker">
              <?php foreach (IKON as $warna => $kelas): ?>
                <label>
                  <input type="radio" name="ikon" value="<?= e($warna) ?>" <?= $old['ikon'] === $warna ? 'checked' : '' ?>>
                  <span class="thread-icon <?= e($warna) ?>"><i class="<?= e($kelas) ?>"></i></span>
                </label>
              <?php endforeach; ?>
            </div>
            <button type="submit" class="btn-primary">Buat Diskusi</button>
          </form>
        <?php endif; ?>

        <form class="search-forum" method="get" action="forum.php">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="text" name="q" placeholder="Cari ruang diskusi..." value="<?= e($q) ?>">
          <input type="hidden" name="tab" value="<?= e($tab) ?>">
        </form>

        <div class="tabs">
          <a class="tab<?= $tab === 'diskusi' ? ' active' : '' ?>" href="forum.php<?= e($qs(['q' => $q])) ?>">Ruang Diskusi</a>
          <a class="tab<?= $tab === 'pesan' ? ' active' : '' ?>" href="forum.php<?= e($qs(['tab' => 'pesan', 'q' => $q])) ?>">Pesan Penjual</a>
        </div>

        <section class="thread-list">
          <?php if (!$threads): ?>
            <p class="empty-list">
              <?= $q !== '' ? 'Tidak ada hasil untuk "' . e($q) . '".' : 'Belum ada percakapan.' ?>
            </p>
          <?php endif; ?>

          <?php foreach ($threads as $t): ?>
            <a href="../ForumChat/index.html?id=<?= (int) $t['id'] ?>" class="thread">
              <div class="thread-icon <?= e(isset(IKON[$t['ikon']]) ? $t['ikon'] : 'blue') ?>">
                <i class="<?= e(IKON[$t['ikon']] ?? IKON['blue']) ?>"></i>
              </div>
              <div class="thread-text">
                <h3><?= e($t['judul']) ?></h3>
                <p><?= e($t['pengirim']) ?>: <?= e($t['pesan_terakhir']) ?></p>
              </div>
              <div class="thread-meta">
                <span class="time"><?= e(waktu_label($t['waktu'])) ?></span>
                <?php if ((int) $t['unread'] > 0): ?>
                  <span class="unread"><?= (int) $t['unread'] ?></span>
                <?php endif; ?>
              </div>
            </a>
          <?php endforeach; ?>
        </section>
      </main>
    </div>
</body>
</html>
