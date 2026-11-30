
<?php
require_once 'koneksi.php';

$query = "SELECT * FROM buku ORDER BY id_buku DESC";
$result = $conn->query($query);
$books = $result->fetchAll(PDO::FETCH_ASSOC);
?>


<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Jual Beli Buku</title>
  <link rel="stylesheet" href="beli-buku.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>
  <div class="app-shell">
  <aside class="sidebar">
    <div class="brand-row">
      <div class="brand">
        <img src="img/kucing.png" alt="BookRescue">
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
      <a class="nav-link" href="#"><i class="fa-regular fa-comments"></i><span>Forum</span></a>
      <a class="nav-link active" href="beli-buku.html"><i class="fa-solid fa-tag"></i><span>Jual / Beli</span></a>
      <a class="nav-link notifications" href="#">
        <span class="nav-label"><i class="fa-regular fa-bell"></i><span>Notifications</span></span>
        <span class="notification-count">12</span>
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
        <div class="profile-name">Anonymous</div>
        <div class="profile-email">anonymous@gmail.com</div>
      </div>
      <button class="profile-menu" type="button" aria-label="Menu profil"><i class="fa-solid fa-ellipsis-vertical"></i></button>
    </div>
  </aside>
  <main class="page">
    <h1>Jual Beli Buku</h1>

    <div class="mode-tabs">
      <a class="mode-tab" href="jual-buku.html">Jual Buku</a>
      <a class="mode-tab active" href="beli-buku.html" aria-current="page">Beli Buku</a>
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

      <!-- Ganti href ini ke nama file halaman filter milikmu nanti. -->
      <a class="filter-button" href="filter.html">
        <i class="fa-solid fa-filter" aria-hidden="true"></i>
        <span>Filter</span>
        <i class="fa-solid fa-chevron-down filter-chevron" aria-hidden="true"></i>
      </a>
    </div>

    <section class="book-grid" aria-label="Daftar buku">

      <?php foreach ($books as $book): ?>

        <article class="book-card"
          data-condition="<?= htmlspecialchars($book['kondisi']) ?>">

          <div class="book-cover">
            <img
              src="img/<?= htmlspecialchars($book['cover']) ?>"
              alt="Sampul <?= htmlspecialchars($book['judul']) ?>">
          </div>

          <div class="book-details">

            <strong class="book-title">
              <?= htmlspecialchars($book['judul']) ?>
            </strong>

            <span class="author">
              <?= htmlspecialchars($book['penulis']) ?>
            </span>

            <b class="price">
              Rp <?= number_format($book['harga'], 0, ',', '.') ?>,00
            </b>

            <span class="rating">
              <i class="fa-solid fa-star"></i>
              <?= htmlspecialchars($book['rating']) ?>

              <i class="fa-solid fa-location-dot pin"></i>
              <?= htmlspecialchars($book['jarak']) ?>
            </span>

          </div>

          <?php if ($book['kondisi'] == 'Bekas-Baik'): ?>
            <span class="condition-label good">
              Bekas-Baik
            </span>
          <?php else: ?>
            <span class="condition-label poor">
              Bekas-Kurang
            </span>
          <?php endif; ?>

          <button
            class="bookmark"
            type="button"
            aria-label="Simpan <?= htmlspecialchars($book['judul']) ?>"
            aria-pressed="false">

            <i class="fa-regular fa-bookmark"></i>
          </button>

          <a class="card-arrow"
            href="../BeliBukuSatuan/beli-bukusatuan.php?id=<?= (int) $book['id_buku'] ?>"
            aria-label="Lihat detail buku">
            <i class="fa-solid fa-chevron-right"></i>
          </a>

        </article>

      <?php endforeach; ?>

    </section>
  </main>
  </div>

  <script>
    // Filter kondisi buku: hanya menampilkan card yang sesuai pilihan.
    const conditionButtons = document.querySelectorAll('[data-filter]');
    const bookCards = document.querySelectorAll('.book-card');
    conditionButtons.forEach((button) => {
      button.addEventListener('click', () => {
        const selected = button.dataset.filter;
        conditionButtons.forEach((item) => {
          const active = item === button;
          item.classList.toggle('active', active);
          item.setAttribute('aria-pressed', String(active));
        });
        bookCards.forEach((card) => {
          card.hidden = selected !== 'Semua' && card.dataset.condition !== selected;
        });
      });
    });

    // Bookmark jadi biru waktu disimpen n bisa diklik lagi buat membatalkan
    document.querySelectorAll('.bookmark').forEach((button) => {
      button.addEventListener('click', () => {
        const saved = button.classList.toggle('is-saved');
        button.setAttribute('aria-pressed', String(saved));
        const icon = button.querySelector('i');
        icon.classList.toggle('fa-regular', !saved);
        icon.classList.toggle('fa-solid', saved);
      });
    });

    // search bar sederhana berdasarkan judul, penulis, atau kategori/label
    const searchInput = document.querySelector('.search-box input');
    searchInput.addEventListener('input', () => {
      const query = searchInput.value.trim().toLocaleLowerCase('id');
      const selectedFilter = document.querySelector('[data-filter].active')?.dataset.filter || 'Semua';
      bookCards.forEach((card) => {
        const matchesFilter = selectedFilter === 'Semua' || card.dataset.condition === selectedFilter;
        const matchesQuery = card.textContent.toLocaleLowerCase('id').includes(query);
        card.hidden = !(matchesFilter && matchesQuery);
      });
    });
  </script>
</body>
</html>
