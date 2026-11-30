<?php
/**
 * BookRescue — Forum Diskusi & Pesan
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/sidebar.php';

const IKON = [
    'blue'   => 'fa-solid fa-user-group',
    'orange' => 'fa-solid fa-book-bookmark',
    'yellow' => 'fa-regular fa-star',
    'purple' => 'fa-solid fa-tag',
];

$errors = [];
$tab  = ($_GET['tab'] ?? 'diskusi') === 'pesan' ? 'pesan' : 'diskusi';
$q    = trim((string)($_GET['q'] ?? ''));
$baru = isset($_GET['baru']) && $tab === 'diskusi';
$old  = ['judul' => '', 'pesan' => '', 'ikon' => 'blue'];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $baru = true;
    $tab  = 'diskusi';
    $old['judul'] = trim((string)($_POST['judul'] ?? ''));
    $old['pesan'] = trim((string)($_POST['pesan'] ?? ''));
    $old['ikon']  = (string)($_POST['ikon'] ?? 'blue');

    if ($old['judul'] === '' || mb_strlen($old['judul']) > 80) {
        $errors[] = 'Judul ruang diskusi wajib diisi (maksimal 80 karakter).';
    }
    if ($old['pesan'] === '' || mb_strlen($old['pesan']) > 300) {
        $errors[] = 'Pesan pembuka wajib diisi (maksimal 300 karakter).';
    }
    if (!isset(IKON[$old['ikon']])) {
        $old['ikon'] = 'blue';
    }

    if (empty($errors)) {
        try {
            $sender = $_SESSION['user_name'] ?? 'Nabila Assyifa';
            $now = date('Y-m-d H:i:s');
            $st = db()->prepare('INSERT INTO threads (tipe, judul, ikon, pengirim, pesan_terakhir, waktu, unread)
                                 VALUES ("diskusi", ?, ?, ?, ?, ?, 0)');
            $st->execute([$old['judul'], $old['ikon'], $sender, $old['pesan'], $now]);

            // Tambahkan juga ke forum
            $stF = db()->prepare('INSERT INTO forum (nama, deskripsi, dibuat_oleh, dibuat_pada) VALUES (?, ?, ?, ?)');
            $stF->execute([$old['judul'], $old['pesan'], $_SESSION['user_id'] ?? 1, $now]);
            $newForumId = (int)db()->lastInsertId();

            // Masukkan pesan pembuka
            $stP = db()->prepare('INSERT INTO forum_pesan (forum_id, user_id, pesan, dibuat_pada) VALUES (?, ?, ?, ?)');
            $stP->execute([$newForumId, $_SESSION['user_id'] ?? 1, $old['pesan'], $now]);

            flash_set('success', 'Ruang diskusi "' . $old['judul'] . '" berhasil dibuat.');
            header('Location: forum.php');
            exit;
        } catch (\Exception $e) {
            $errors[] = 'Gagal membuat ruang diskusi: ' . $e->getMessage();
        }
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
try {
    $st = db()->prepare($sql);
    $st->execute($args);
    $threads = $st->fetchAll();
} catch (\Exception $e) {
    $threads = [];
}

$flash = flash_get();
$qs = fn(array $p) => '?' . http_build_query(array_filter($p, fn($v) => $v !== '' && $v !== null));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Forum Komunitas — BookRescue</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="../sidebar.css">
  <link rel="stylesheet" href="../css/forum.css">
</head>
<body>
  <div class="app-shell">
    <?php render_sidebar('forum'); ?>

    <main class="main">
      <div class="page-header">
        <h1>Forum Komunitas</h1>
        <?php if ($baru): ?>
          <a class="add-btn" href="forum.php" aria-label="Tutup formulir"><i class="fa-solid fa-xmark"></i></a>
        <?php elseif ($tab === 'diskusi'): ?>
          <a class="add-btn" href="forum.php?baru=1" aria-label="Buat diskusi baru"><i class="fa-solid fa-plus"></i></a>
        <?php endif; ?>
      </div>

      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div>
      <?php endif; ?>

      <?php if ($baru): ?>
        <?php if ($errors): ?>
          <div class="alert alert-error">
            <ul style="margin:0;padding-left:18px;"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
          </div>
        <?php endif; ?>
        <form class="new-thread" method="post" action="forum.php?baru=1">
          <label for="judul">Judul Ruang Diskusi</label>
          <input type="text" id="judul" name="judul" maxlength="80" required value="<?= e($old['judul']) ?>" placeholder="contoh: Tips Merawat Buku Bekas Agar Awet">

          <label for="pesan">Pesan Pembuka</label>
          <textarea id="pesan" name="pesan" rows="3" maxlength="300" required placeholder="Tuliskan topik diskusi atau pertanyaan untuk anggota komunitas..."><?= e($old['pesan']) ?></textarea>

          <label>Pilih Ikon Topik</label>
          <div class="icon-picker">
            <?php foreach (IKON as $warna => $kelas): ?>
              <label>
                <input type="radio" name="ikon" value="<?= e($warna) ?>" <?= $old['ikon'] === $warna ? 'checked' : '' ?>>
                <span class="thread-icon <?= e($warna) ?>"><i class="<?= e($kelas) ?>"></i></span>
              </label>
            <?php endforeach; ?>
          </div>
          <button type="submit" class="btn-primary"><i class="fa-solid fa-plus" style="margin-right:6px;"></i> Buat Diskusi Baru</button>
        </form>
      <?php endif; ?>

      <form class="search-forum" method="get" action="forum.php">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" name="q" placeholder="Cari topik diskusi atau pesan..." value="<?= e($q) ?>">
        <input type="hidden" name="tab" value="<?= e($tab) ?>">
      </form>

      <div class="tabs">
        <a class="tab<?= $tab === 'diskusi' ? ' active' : '' ?>" href="forum.php<?= e($qs(['q' => $q])) ?>">Ruang Diskusi</a>
        <a class="tab<?= $tab === 'pesan' ? ' active' : '' ?>" href="forum.php<?= e($qs(['tab' => 'pesan', 'q' => $q])) ?>">Pesan Penjual</a>
      </div>

      <section class="thread-list">
        <?php if (!$threads): ?>
          <p class="empty-list">
            <?= $q !== '' ? 'Tidak ada hasil untuk "' . e($q) . '".' : 'Belum ada percakapan aktif saat ini.' ?>
          </p>
        <?php endif; ?>

        <?php foreach ($threads as $t): ?>
          <?php 
            $destLink = ($t['tipe'] === 'pesan') ? 'chat-penjual.php?id=' . (int)$t['id'] : 'forum-chat.php?forum_id=' . (int)$t['id'];
          ?>
          <a href="<?= $destLink ?>" class="thread">
            <div class="thread-icon <?= e(isset(IKON[$t['ikon']]) ? $t['ikon'] : 'blue') ?>">
              <i class="<?= e(IKON[$t['ikon']] ?? IKON['blue']) ?>"></i>
            </div>
            <div class="thread-text">
              <h3><?= e($t['judul']) ?></h3>
              <p><strong><?= e($t['pengirim']) ?>:</strong> <?= e($t['pesan_terakhir']) ?></p>
            </div>
            <div class="thread-meta">
              <span class="time"><?= e(waktu_label($t['waktu'])) ?></span>
              <?php if ((int)$t['unread'] > 0): ?>
                <span class="unread"><?= (int)$t['unread'] ?></span>
              <?php endif; ?>
            </div>
          </a>
        <?php endforeach; ?>
      </section>
    </main>
  </div>
</body>
</html>