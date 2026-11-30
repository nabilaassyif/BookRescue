<?php
/**
 * BookRescue — Detail Buku (Beli Buku Satuan)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/sidebar.php';

$idBuku = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    $st = db()->prepare('SELECT * FROM buku WHERE id_buku = ?');
    $st->execute([$idBuku]);
    $buku = $st->fetch();
} catch (\Exception $e) {
    $buku = null;
}

if (!$buku) {
    header('Location: beli-buku.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Detail Buku — <?= e($buku['judul']) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="../sidebar.css">
  <link rel="stylesheet" href="../css/beli-bukusatuan.css">
</head>
<body>
<div class="app-shell">
  <?php render_sidebar('jualbeli'); ?>

  <main class="page">
    <a class="back-link" href="beli-buku.php"><i class="fa-solid fa-arrow-left"></i> Kembali ke Daftar Buku</a>

    <h1 style="font-family:'Nunito',sans-serif;font-size:26px;font-weight:800;color:#1765c0;margin:0 0 20px;">Detail Buku</h1>

    <section class="product-layout">
      <div class="cover-column">
        <div class="book-cover" role="img" aria-label="Sampul buku <?= e($buku['judul']) ?>">
          <img src="../<?= e($buku['foto1'] ?: 'img/404.webp') ?>" alt="Sampul <?= e($buku['judul']) ?>">
        </div>
      </div>

      <div class="details-column">
        <header class="book-heading">
          <div>
            <h2><?= e($buku['judul']) ?></h2>
            <p class="author"><?= e($buku['penulis']) ?></p>
          </div>
        </header>

        <div class="price-row">
          <strong class="price">Rp <?= number_format($buku['harga'], 0, ',', '.') ?>,00</strong>
          <span class="availability <?= $buku['status'] === 'Terjual' ? 'sold' : '' ?>"><?= e($buku['status'] ?: 'Tersedia') ?></span>
        </div>

        <div class="rating-row">
          <span class="stars" aria-label="Rating <?= e($buku['rating']) ?> dari 5">
            <?php $r = (float)$buku['rating']; for ($i = 1; $i <= 5; $i++): ?>
              <i class="fa-solid fa-star <?= $i <= round($r) ? '' : 'muted-star' ?>"></i>
            <?php endfor; ?>
          </span>
          <span class="rating-text"><?= e($buku['rating']) ?> (<?= (int)$buku['ulasan'] ?> ulasan)</span>
        </div>

        <div class="tags">
          <span class="tag genre"><?= e($buku['genre'] ?: 'Umum') ?></span>
          <span class="tag condition"><?= e($buku['kondisi']) ?></span>
          <span class="tag distance"><i class="fa-solid fa-location-dot" style="margin-right:4px;"></i><?= e($buku['jarak'] ?: $buku['lokasi'] ?: 'Dekat kamu') ?></span>
        </div>

        <section class="description">
          <h3>Deskripsi</h3>
          <p><?= nl2br(e($buku['deskripsi'] ?: 'Buku bekas berkualitas dalam kondisi terawat, siap dikirim dan dibaca kembali untuk menambah wawasan.')) ?></p>
        </section>

        <section class="seller-card">
          <div class="seller-avatar"><?= strtoupper(substr($buku['nama_penjual'] ?: 'A', 0, 1)) ?></div>
          <div class="seller-info">
            <strong><?= e($buku['nama_penjual'] ?: 'Penjual') ?></strong>
            <span>Member sejak <?= e($buku['member_sejak'] ?: '-') ?></span>
          </div>
          <a href="chat-penjual.php?id=<?= (int)$buku['id_buku'] ?>" class="chat-button"><i class="fa-regular fa-comments"></i> Chat Penjual</a>
        </section>

        <div class="action-row">
          <button type="button" class="save-button" id="saveBook">
            <i class="fa-regular fa-bookmark"></i> Simpan Buku
          </button>
          <a href="checkout.php?id=<?= (int)$buku['id_buku'] ?>" class="buy-button">Beli Sekarang <i class="fa-solid fa-arrow-right" style="margin-left:6px;"></i></a>
          <div id="saveNotification" class="save-alert" style="display:none;margin-top:12px;">
            <i class="fa-solid fa-check-circle"></i> Buku berhasil disimpan ke koleksi favorit!
          </div>
        </div>
      </div>
    </section>
  </main>
</div>

<script>
  document.getElementById('saveBook').addEventListener('click', function() {
    const notif = document.getElementById('saveNotification');
    notif.style.display = 'flex';
    this.classList.add('is-saved');
    this.innerHTML = '<i class="fa-solid fa-bookmark"></i> Buku Tersimpan';
    setTimeout(() => {
      notif.style.display = 'none';
    }, 4000);
  });
</script>
</body>
</html>
