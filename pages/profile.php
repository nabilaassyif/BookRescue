<?php
/**
 * BookRescue — Profil Pengguna
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/sidebar.php';

$userId = $_SESSION['user_id'] ?? 1;

// Ambil data dari DB
try {
    $st = db()->prepare('SELECT * FROM users WHERE id = ?');
    $st->execute([$userId]);
    $dbUser = $st->fetch();
} catch (\Exception $e) {
    $dbUser = null;
}

// Fallback ke session atau default
if (!isset($_SESSION['profile'])) {
    $_SESSION['profile'] = [
        'nama'   => $dbUser['nama']   ?? 'Nabila Assyifa',
        'email'  => $dbUser['email']  ?? 'nabila@bookrescue.com',
        'badge'  => $dbUser['badge']  ?? 'Penyelamat Buku',
        'quote'  => $dbUser['quote']  ?? 'Buku adalah teman hidupku, mari biasakan diri dengan BookRescue!',
        'joined' => $dbUser['joined'] ?? '6 September 2025',
        'about'  => $dbUser['about']  ?? 'Manusia yang hobi berbagi buku, menemukan cerita baru, dan menyebarkan manfaat lewat setiap bacaan.',
        'dibeli'  => 67,
        'dijual'  => 23,
        'rating'  => '4,9',
        'favorit' => 50,
        'notif'   => 12,
    ];
}

$errors   = [];
$success  = '';
$editMode = isset($_GET['edit']) && $_GET['edit'] === '1';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['simpan_profil'])) {
    $nama  = trim($_POST['nama']  ?? '');
    $email = trim($_POST['email'] ?? '');
    $quote = trim($_POST['quote'] ?? '');
    $about = trim($_POST['about'] ?? '');

    if ($nama  === '') $errors[] = 'Nama tidak boleh kosong.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';
    if ($quote === '') $errors[] = 'Quote tidak boleh kosong.';
    if ($about === '') $errors[] = 'About Me tidak boleh kosong.';

    if (empty($errors)) {
        $_SESSION['profile']['nama']  = $nama;
        $_SESSION['profile']['email'] = $email;
        $_SESSION['profile']['quote'] = $quote;
        $_SESSION['profile']['about'] = $about;
        // Simpan ke DB
        try {
            $st = db()->prepare('UPDATE users SET nama = ?, email = ?, quote = ?, about = ? WHERE id = ?');
            $st->execute([$nama, $email, $quote, $about, $userId]);
        } catch (\Exception $e) {}
        $success  = 'Profil berhasil diperbarui.';
        $editMode = false;
    } else {
        $editMode = true;
    }
}

$user = $_SESSION['profile'];

// Statistik transaksi dari DB
try {
    $st = db()->prepare('SELECT COUNT(*) FROM transaksi WHERE user_id = ? AND tipe = "buy"');
    $st->execute([$userId]);
    $user['dibeli'] = (int)$st->fetchColumn();

    $st = db()->prepare('SELECT COUNT(*) FROM transaksi WHERE user_id = ? AND tipe = "sell"');
    $st->execute([$userId]);
    $user['dijual'] = (int)$st->fetchColumn();

    $st2 = db()->prepare('SELECT COUNT(*) FROM notifikasi WHERE user_id = ? AND dibaca = 0');
    $st2->execute([$userId]);
    $user['notif'] = (int)$st2->fetchColumn();
} catch (\Exception $e) {}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profile — BookRescue</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="../sidebar.css">
  <link rel="stylesheet" href="../css/profile.css">
</head>
<body>
  <div class="app-shell">
    <?php render_sidebar('profil'); ?>

    <main class="main">
      <div class="page-header">
        <h1>Profile</h1>
        <button class="add-btn" type="button" aria-label="Tambah buku"><i class="fa-solid fa-plus"></i></button>
      </div>

      <?php if ($success !== ''): ?>
        <div class="alert-msg alert-success"><?= e($success) ?></div>
      <?php endif; ?>
      <?php if (!empty($errors)): ?>
        <div class="alert-msg alert-error">
          <?php foreach ($errors as $err): ?>
            <div><?= e($err) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="profile-hero">
        <div class="hero-avatar"><i class="fa-solid fa-user"></i></div>
        <div class="hero-info">
          <h2><?= e($user['nama']) ?></h2>
          <p class="hero-email"><?= e($user['email']) ?></p>
          <span class="hero-badge"><?= e($user['badge']) ?></span>
          <p class="hero-quote">"<?= e($user['quote']) ?>"</p>
        </div>
        <a href="profile.php?edit=1" class="edit-btn"><i class="fa-solid fa-pencil"></i><span>Edit Profil</span></a>
      </div>

      <?php if ($editMode): ?>
      <div class="edit-form-box">
        <h3>Edit Informasi Profil</h3>
        <form method="POST" action="profile.php">
          <div class="form-group">
            <label for="nama">Nama</label>
            <input type="text" id="nama" name="nama" value="<?= e($_POST['nama'] ?? $user['nama']) ?>">
          </div>
          <div class="form-group">
            <label for="email">Email</label>
            <input type="text" id="email" name="email" value="<?= e($_POST['email'] ?? $user['email']) ?>">
          </div>
          <div class="form-group">
            <label for="quote">Quote</label>
            <input type="text" id="quote" name="quote" value="<?= e($_POST['quote'] ?? $user['quote']) ?>">
          </div>
          <div class="form-group">
            <label for="about">About Me</label>
            <textarea id="about" name="about"><?= e($_POST['about'] ?? $user['about']) ?></textarea>
          </div>
          <div class="form-actions">
            <button type="submit" name="simpan_profil" class="btn-save">Simpan Perubahan</button>
            <a href="profile.php" class="btn-cancel">Batal</a>
          </div>
        </form>
      </div>
      <?php endif; ?>

      <div class="stats">
        <div class="stat"><strong><?= (int)$user['dibeli'] ?></strong><span>Buku Dibeli</span></div>
        <div class="stat"><strong><?= (int)$user['dijual'] ?></strong><span>Buku Dijual</span></div>
        <div class="stat"><strong><?= e($user['rating']) ?></strong><span>Rating</span></div>
        <div class="stat"><strong><?= (int)$user['favorit'] ?></strong><span>Buku Favorit</span></div>
      </div>

      <div class="info-grid">
        <div class="card account">
          <h3>Informasi Akun</h3>
          <div class="info-row">
            <div class="info-label"><i class="fa-solid fa-user"></i><span>Nama</span></div>
            <div class="info-value"><?= e($user['nama']) ?></div>
          </div>
          <div class="info-row">
            <div class="info-label"><i class="fa-solid fa-envelope"></i><span>Email</span></div>
            <div class="info-value"><?= e($user['email']) ?></div>
          </div>
          <div class="info-row">
            <div class="info-label"><i class="fa-regular fa-calendar"></i><span>Bergabung sejak</span></div>
            <div class="info-value"><?= e($user['joined']) ?></div>
          </div>
          <div class="about">
            <div class="info-label"><i class="fa-solid fa-circle-info"></i><span>About Me</span></div>
            <p>"<?= e($user['about']) ?>"</p>
          </div>
        </div>

        <nav class="card menu">
          <a href="riwayat-transaksi.php"><i class="fa-solid fa-clock-rotate-left"></i><span>Riwayat Transaksi</span></a>
          <a href="beli-buku.php"><i class="fa-solid fa-tag"></i><span>Daftar Jual / Beli</span></a>
          <a href="inbox.php"><i class="fa-regular fa-bell"></i><span>Inbox Notifikasi</span></a>
          <a href="#"><i class="fa-solid fa-gear"></i><span>Pengaturan</span></a>
          <a href="#"><i class="fa-solid fa-circle-question"></i><span>Bantuan</span></a>
          <a href="#"><i class="fa-solid fa-heart"></i><span>Favorit</span></a>
          <a href="logout.php" class="logout"><i class="fa-solid fa-right-from-bracket"></i><span>Keluar</span></a>
        </nav>
      </div>
    </main>
  </div>
</body>
</html>
