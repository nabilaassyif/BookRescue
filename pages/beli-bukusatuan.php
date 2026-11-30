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
    <h1>Jual Beli Buku</h1>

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
          <span class="availability"><?= e($buku['status']) ?></span>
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
          <span class="tag distance"><?= e($buku['jarak'] ?: '-') ?></span>
        </div>

        <section class="description">
          <h3>Deskripsi</h3>
          <p><?= nl2br(e($buku['deskripsi'] ?: 'Belum ada deskripsi buku.')) ?></p>
        </section>

        <section class="seller-card">
          <div class="seller-avatar"><?= strtoupper(substr($buku['nama_penjual'] ?: 'A', 0, 1)) ?></div>
          <div class="seller-info">
            <strong><?= e($buku['nama_penjual'] ?: 'Penjual') ?></strong>
            <span>Member sejak <?= e($buku['member_sejak'] ?: '-') ?></span>
          </div>
          <a href="forum.php" class="chat-button"><i class="fa-regular fa-comments"></i> Chat Penjual</a>
        </section>

        <div class="action-row">
          <button type="button" class="save-button" id="saveBook">
            <i class="fa-regular fa-bookmark"></i> Simpan Buku
          </button>
          <div id="saveNotification" style="display:none;margin-top:10px;font-size:13px;color:#4967b5;">
            Buku berhasil disimpan!
          </div>
          <a href="detail-transaksi-beli.php?id=<?= (int)$buku['id_buku'] ?>" class="buy-button">Beli Sekarang</a>
        </div>
      </div>
    </section>
  </main>
</div>

<script>
  document.getElementById('saveBook').addEventListener('click', function() {
    document.getElementById('saveNotification').style.display = 'block';
    this.innerHTML = '<i class="fa-solid fa-bookmark"></i> Tersimpan';
  });
</script>
</body>
</html>
