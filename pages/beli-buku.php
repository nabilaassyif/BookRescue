<?php
/**
 * BookRescue — Beli Buku (Daftar Buku)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/sidebar.php';

try {
    $st = db()->prepare('SELECT * FROM buku ORDER BY created_at DESC');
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
  <title>Jual Beli Buku — BookRescue</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="../sidebar.css">
  <link rel="stylesheet" href="../css/beli-buku.css">
</head>
<body>
  <div class="app-shell">
    <?php render_sidebar('jualbeli'); ?>

    <main class="page">
      <h1>Jual Beli Buku</h1>

      <div class="mode-tabs">
        <a class="mode-tab active" href="beli-buku.php" aria-current="page">Beli Buku</a>
        <a class="mode-tab" href="filter-buku.php">Filter Buku</a>
      </div>

      <label class="search-box">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <input type="search" placeholder="cari judul buku, penulis, atau kategori..." aria-label="Cari buku">
      </label>

      <div class="filter-row">
        <div class="condition-tabs" aria-label="Filter kondisi buku">
          <button type="button" class="condition active" data-filter="Semua" aria-pressed="true">Semua</button>
          <button type="button" class="condition" data-filter="Bekas-Baik" aria-pressed="false">Bekas-Baik</button>
          <button type="button" class="condition" data-filter="Bekas-Kurang" aria-pressed="false">Bekas-Kurang</button>
        </div>
        <a class="filter-button" href="filter-buku.php">
          <i class="fa-solid fa-filter" aria-hidden="true"></i>
          <span>Filter</span>
          <i class="fa-solid fa-chevron-down filter-chevron" aria-hidden="true"></i>
        </a>
      </div>

      <section class="book-grid" aria-label="Daftar buku">
        <?php if (empty($books)): ?>
          <p style="color:#888;padding:32px;text-align:center;">Belum ada buku tersedia.</p>
        <?php endif; ?>
        <?php foreach ($books as $book): ?>
        <article class="book-card" data-condition="<?= e($book['kondisi']) ?>">
          <div class="book-cover">
            <img src="../<?= e($book['foto1'] ?: 'img/404.webp') ?>" alt="Sampul <?= e($book['judul']) ?>">
          </div>
          <div class="book-details">
            <strong class="book-title"><?= e($book['judul']) ?></strong>
            <span class="author"><?= e($book['penulis']) ?></span>
            <b class="price">Rp <?= number_format($book['harga'], 0, ',', '.') ?>,00</b>
            <span class="rating">
              <i class="fa-solid fa-star"></i> <?= e($book['rating']) ?>
              <i class="fa-solid fa-location-dot pin"></i> <?= e($book['jarak'] ?: '-') ?>
            </span>
          </div>
          <span class="condition-label <?= $book['kondisi'] === 'Bekas-Baik' ? 'good' : 'poor' ?>">
            <?= e($book['kondisi']) ?>
          </span>
          <button class="bookmark" type="button" aria-label="Simpan <?= e($book['judul']) ?>" aria-pressed="false">
            <i class="fa-regular fa-bookmark"></i>
          </button>
          <a class="card-arrow" href="beli-bukusatuan.php?id=<?= (int)$book['id_buku'] ?>" aria-label="Lihat detail buku">
            <i class="fa-solid fa-chevron-right"></i>
          </a>
        </article>
        <?php endforeach; ?>
      </section>
    </main>
  </div>

  <script>
    const conditionButtons = document.querySelectorAll('[data-filter]');
    const bookCards = document.querySelectorAll('.book-card');
    conditionButtons.forEach(btn => {
      btn.addEventListener('click', () => {
        const sel = btn.dataset.filter;
        conditionButtons.forEach(b => { b.classList.toggle('active', b === btn); b.setAttribute('aria-pressed', String(b === btn)); });
        bookCards.forEach(c => { c.hidden = sel !== 'Semua' && c.dataset.condition !== sel; });
      });
    });
    document.querySelectorAll('.bookmark').forEach(btn => {
      btn.addEventListener('click', () => {
        const saved = btn.classList.toggle('is-saved');
        btn.setAttribute('aria-pressed', String(saved));
        const icon = btn.querySelector('i');
        icon.classList.toggle('fa-regular', !saved);
        icon.classList.toggle('fa-solid', saved);
      });
    });
    const searchInput = document.querySelector('.search-box input');
    searchInput.addEventListener('input', () => {
      const q = searchInput.value.trim().toLocaleLowerCase('id');
      const sel = document.querySelector('[data-filter].active')?.dataset.filter || 'Semua';
      bookCards.forEach(c => {
        const matchFilter = sel === 'Semua' || c.dataset.condition === sel;
        const matchQuery  = c.textContent.toLocaleLowerCase('id').includes(q);
        c.hidden = !(matchFilter && matchQuery);
      });
    });
  </script>
</body>
</html>
