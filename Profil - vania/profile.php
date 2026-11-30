<?php
session_start();

if (!isset($_SESSION['profile'])) {
    $_SESSION['profile'] = [
        'nama' => 'Anonymous',
        'email' => 'anonymous@gmail.com',
        'badge' => 'Penyelamat Buku',
        'quote' => 'Buku adalah teman hidupku, mari biasakan diri dengan BookRescue!',
        'joined' => '6 September 2025',
        'about' => 'Manusia yang hobi berbagi buku, menemukan cerita baru, dan menyebarkan manfaat lewat setiap bacaan. Karena satu buku bisa jadi awal dari banyak pengetahuan <3',
        'dibeli' => 67,
        'dijual' => 23,
        'rating' => '4,9',
        'favorit' => 50,
        'notif' => 12
    ];
}

$errors = [];
$success = '';
$editMode = isset($_GET['edit']) && $_GET['edit'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_profil'])) {
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $quote = trim($_POST['quote'] ?? '');
    $about = trim($_POST['about'] ?? '');

    if ($nama === '') {
        $errors[] = 'Nama tidak boleh kosong.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    }
    if ($quote === '') {
        $errors[] = 'Quote tidak boleh kosong.';
    }
    if ($about === '') {
        $errors[] = 'About Me tidak boleh kosong.';
    }

    if (empty($errors)) {
        $_SESSION['profile']['nama'] = $nama;
        $_SESSION['profile']['email'] = $email;
        $_SESSION['profile']['quote'] = $quote;
        $_SESSION['profile']['about'] = $about;
        $success = 'Profil berhasil diperbarui.';
        $editMode = false;
    } else {
        $editMode = true;
    }
}

$user = $_SESSION['profile'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profile - BookRescue</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="profile.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>
  <div class="app-shell">
    <aside class="sidebar">
      <div class="brand-row">
        <div class="brand">
          <img src="../img/kucing.png" alt="BookRescue">
          <span>BookRescue</span>
        </div>
        <button class="menu-toggle" type="button" aria-label="Buka menu">
          <i class="fa-solid fa-bars"></i>
        </button>
      </div>

      <div class="sidebar-search">
        <i class="fa-solid fa-magnifying-glass"></i>
        <span>Search</span>
      </div>

      <nav class="nav-list">
        <a class="nav-link" href="#"><i class="fa-solid fa-house"></i><span>Home</span></a>
        <a class="nav-link" href="../Forum/forum.html"><i class="fa-regular fa-comments"></i><span>Forum</span></a>
        <a class="nav-link" href="../JualBuku/jual-buku.html"><i class="fa-solid fa-tag"></i><span>Jual / Beli</span></a>
        <a class="nav-link notifications" href="../Notifikasi/index.html">
          <span class="nav-label"><i class="fa-regular fa-bell"></i><span>Notifications</span></span>
          <span class="notification-count"><?php echo (int) $user['notif']; ?></span>
        </a>
      </nav>

      <div class="sidebar-spacer"></div>
      <nav class="bottom-nav">
        <a class="nav-link" href="#"><i class="fa-regular fa-circle-question"></i><span>Support</span></a>
        <a class="nav-link" href="#"><i class="fa-solid fa-gear"></i><span>Settings</span></a>
      </nav>

      <div class="profile-card">
        <div class="profile-avatar"><i class="fa-solid fa-user"></i><span class="online-dot"></span></div>
        <div class="profile-info">
          <div class="profile-name"><?php echo htmlspecialchars($user['nama']); ?></div>
          <div class="profile-email"><?php echo htmlspecialchars($user['email']); ?></div>
        </div>
        <button class="profile-menu" type="button" aria-label="Menu profil"><i class="fa-solid fa-ellipsis-vertical"></i></button>
      </div>
    </aside>

    <main class="main">
      <div class="page-header">
        <h1>Profile</h1>
        <button class="add-btn" type="button" aria-label="Tambah buku"><i class="fa-solid fa-plus"></i></button>
      </div>

      <?php if ($success !== ''): ?>
        <div class="alert-msg alert-success"><?php echo htmlspecialchars($success); ?></div>
      <?php endif; ?>

      <?php if (!empty($errors)): ?>
        <div class="alert-msg alert-error">
          <?php foreach ($errors as $err): ?>
            <div><?php echo htmlspecialchars($err); ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="profile-hero">
        <div class="hero-avatar"><i class="fa-solid fa-user"></i></div>
        <div class="hero-info">
          <h2><?php echo htmlspecialchars($user['nama']); ?></h2>
          <p class="hero-email"><?php echo htmlspecialchars($user['email']); ?></p>
          <span class="hero-badge"><?php echo htmlspecialchars($user['badge']); ?></span>
          <p class="hero-quote">"<?php echo htmlspecialchars($user['quote']); ?>"</p>
        </div>
        <a href="profile.php?edit=1" class="edit-btn"><i class="fa-solid fa-pencil"></i><span>Edit Profil</span></a>
      </div>

      <?php if ($editMode): ?>
        <div class="edit-form-box">
          <h3>Edit Informasi Profil</h3>
          <form method="POST" action="profile.php">
            <div class="form-group">
              <label for="nama">Nama</label>
              <input type="text" id="nama" name="nama" value="<?php echo htmlspecialchars($_POST['nama'] ?? $user['nama']); ?>">
            </div>
            <div class="form-group">
              <label for="email">Email</label>
              <input type="text" id="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? $user['email']); ?>">
            </div>
            <div class="form-group">
              <label for="quote">Quote</label>
              <input type="text" id="quote" name="quote" value="<?php echo htmlspecialchars($_POST['quote'] ?? $user['quote']); ?>">
            </div>
            <div class="form-group">
              <label for="about">About Me</label>
              <textarea id="about" name="about"><?php echo htmlspecialchars($_POST['about'] ?? $user['about']); ?></textarea>
            </div>
            <div class="form-actions">
              <button type="submit" name="simpan_profil" class="btn-save">Simpan Perubahan</button>
              <a href="profile.php" class="btn-cancel">Batal</a>
            </div>
          </form>
        </div>
      <?php endif; ?>

      <div class="stats">
        <div class="stat"><strong><?php echo (int) $user['dibeli']; ?></strong><span>Buku Dibeli</span></div>
        <div class="stat"><strong><?php echo (int) $user['dijual']; ?></strong><span>Buku Dijual</span></div>
        <div class="stat"><strong><?php echo htmlspecialchars($user['rating']); ?></strong><span>Rating</span></div>
        <div class="stat"><strong><?php echo (int) $user['favorit']; ?></strong><span>Buku Favorit</span></div>
      </div>

      <div class="info-grid">
        <div class="card account">
          <h3>Informasi Akun</h3>

          <div class="info-row">
            <div class="info-label"><i class="fa-solid fa-user"></i><span>Nama</span></div>
            <div class="info-value"><?php echo htmlspecialchars($user['nama']); ?></div>
          </div>
          <div class="info-row">
            <div class="info-label"><i class="fa-solid fa-envelope"></i><span>Email</span></div>
            <div class="info-value"><?php echo htmlspecialchars($user['email']); ?></div>
          </div>
          <div class="info-row">
            <div class="info-label"><i class="fa-regular fa-calendar"></i><span>Bergabung sejak</span></div>
            <div class="info-value"><?php echo htmlspecialchars($user['joined']); ?></div>
          </div>

          <div class="about">
            <div class="info-label"><i class="fa-solid fa-circle-info"></i><span>About Me</span></div>
            <p>"<?php echo htmlspecialchars($user['about']); ?>"</p>
          </div>
        </div>

        <nav class="card menu">
          <a href="#"><i class="fa-solid fa-clock-rotate-left"></i><span>Riwayat Transaksi</span></a>
          <a href="../JualBuku/jual-buku.html"><i class="fa-solid fa-tag"></i><span>Daftar Jual</span></a>
          <a href="#"><i class="fa-solid fa-gear"></i><span>Pengaturan</span></a>
          <a href="#"><i class="fa-solid fa-circle-question"></i><span>Bantuan</span></a>
          <a href="#"><i class="fa-solid fa-heart"></i><span>Favorit</span></a>
          <a href="#" class="logout"><i class="fa-solid fa-right-from-bracket"></i><span>Keluar</span></a>
        </nav>
      </div>
    </main>
  </div>
</body>
</html>