<?php
/**
 * BookRescue — Home
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/sidebar.php';

$userId   = $_SESSION['user_id'] ?? 1;
$userName = $_SESSION['user_name'] ?? 'Nabila Assyifa';

// Ambil buku terbaru dari DB
try {
    $st = db()->prepare('SELECT * FROM buku ORDER BY created_at DESC LIMIT 6');
    $st->execute();
    $books = $st->fetchAll();
} catch (\Exception $e) {
    $books = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BookRescue | Home</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="../sidebar.css">
  <link rel="stylesheet" href="../css/home.css">
</head>
<body class="br-home">
  <div class="app-shell">

    <?php render_sidebar('home'); ?>

    <main class="br-main">

      <!-- Welcome Banner -->
      <section class="br-banner">
        <div class="br-banner-text">
          <h1>Buku bagus<br>tak harus baru</h1>
          <p>Halo, <strong><?= e($userName) ?></strong>! Jual - Beli - Baca - Bagi</p>
        </div>
        <div class="br-banner-image">
          <img src="../img/kucing2.webp" alt="Maskot BookRescue">
        </div>
      </section>

      <!-- Quick Links -->
      <section class="br-quick">
        <div class="quick-links">
          <a class="quick-card" href="beli-buku.php">
            <i class="fa-solid fa-cart-shopping"></i><span>Beli Buku</span>
          </a>
          <a class="quick-card" href="jual-buku.php">
            <i class="fa-solid fa-tag"></i><span>Jual Buku</span>
          </a>
          <a class="quick-card" href="filter-buku.php">
            <i class="fa-solid fa-filter"></i><span>Filter Buku</span>
          </a>
          <a class="quick-card" href="forum.php">
            <i class="fa-regular fa-comments"></i><span>Forum</span>
          </a>
          <a class="quick-card" href="inbox.php">
            <i class="fa-regular fa-bell"></i><span>Notifications</span>
          </a>
        </div>
      </section>

      <!-- Penawaran Terbaru -->
      <section class="br-offers">
        <div class="br-section-header">
          <h2>Penawaran Terbaru</h2>
          <a class="br-see-all" href="beli-buku.php">Lihat Semua <i class="fa-solid fa-arrow-right"></i></a>
        </div>
        <div class="br-book-container">
          <?php if (empty($books)): ?>
            <p style="color:#888;text-align:center;padding:32px;grid-column:1/-1;">Belum ada buku tersedia.</p>
          <?php endif; ?>
          <?php foreach ($books as $book): ?>
          <article class="br-book-card">
            <button class="br-bookmark" type="button" aria-label="Simpan <?= e($book['judul']) ?>" onclick="toggleBookmark(event, this, <?= (int)$book['id_buku'] ?>)">
              <i class="fa-regular fa-bookmark"></i>
            </button>
            <div class="br-book-cover">
              <img src="../<?= e($book['foto1'] ?: 'img/404.webp') ?>" alt="<?= e($book['judul']) ?>">
            </div>
            <div class="br-book-info">
              <h3><?= e($book['judul']) ?></h3>
              <p class="br-author"><?= e($book['penulis']) ?></p>
              <p class="br-price"><?= rupiah($book['harga']) ?>,00</p>
              <div class="br-meta-row">
                <?php if ($book['kondisi'] === 'baru' || $book['kondisi'] === 'Bekas-Baik'): ?>
                  <span class="br-condition new"><?= e($book['kondisi'] === 'baru' ? 'Masih Baru' : 'Bekas-Baik') ?></span>
                <?php else: ?>
                  <span class="br-condition used"><?= e($book['kondisi']) ?></span>
                <?php endif; ?>
                <span class="br-rating-tag"><i class="fa-solid fa-star"></i> <?= e($book['rating']) ?></span>
              </div>
            </div>
            <a class="br-book-link" href="beli-bukusatuan.php?id=<?= (int)$book['id_buku'] ?>" aria-label="Lihat detail <?= e($book['judul']) ?>"></a>
          </article>
          <?php endforeach; ?>
        </div>
      </section>

    </main>
  </div>

  <script>
    function toggleBookmark(event, btn, bookId) {
      event.preventDefault();
      event.stopPropagation();
      const saved = btn.classList.toggle('is-saved');
      btn.setAttribute('aria-pressed', String(saved));
      const icon = btn.querySelector('i');
      icon.classList.toggle('fa-regular', !saved);
      icon.classList.toggle('fa-solid', saved);
    }
  </script>
</body>
</html>
