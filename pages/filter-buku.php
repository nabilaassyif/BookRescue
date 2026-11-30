<?php
/**
 * BookRescue — Filter Buku
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/sidebar.php';

const HARGA_MAKS_SLIDER = 1000000;
const JARAK_MAKS = 100;

$diterapkan = isset($_GET['terapkan']);
$kategori   = (string)($_GET['kategori'] ?? 'semua');
$kondisi    = (string)($_GET['kondisi'] ?? 'semua');
$hargaMin   = $diterapkan ? parse_rupiah($_GET['harga_min'] ?? '') : 0;
$hargaMax   = $diterapkan ? parse_rupiah($_GET['harga_max'] ?? '') : 500000;
$jarak      = isset($_GET['jarak']) ? max(1, min(JARAK_MAKS, (int)$_GET['jarak'])) : 30;
$lokasi     = trim((string)($_GET['lokasi'] ?? ''));
$rating     = isset($_GET['rating']) ? max(0, min(5, (int)$_GET['rating'])) : 4;

if ($kategori !== 'semua' && !array_key_exists($kategori, KATEGORI)) $kategori = 'semua';
if ($kondisi !== 'semua'  && !array_key_exists($kondisi,  KONDISI))  $kondisi  = 'semua';
if ($diterapkan && $hargaMax === 0) $hargaMax = 500000;
if ($hargaMin > $hargaMax) [$hargaMin, $hargaMax] = [$hargaMax, $hargaMin];

$where = [];
$args  = [];
if ($diterapkan) {
    if ($kategori !== 'semua') { $where[] = 'kategori = ?'; $args[] = $kategori; }
    if ($kondisi  !== 'semua') { $where[] = 'kondisi = ?';  $args[] = $kondisi; }
    $where[] = 'harga_jual BETWEEN ? AND ?';
    array_push($args, $hargaMin, $hargaMax);
    $where[] = 'jarak_km <= ?';
    $args[]  = $jarak;
    if ($lokasi !== '') {
        $where[] = "lokasi LIKE ? ESCAPE '\\'";
        $args[]  = '%' . addcslashes($lokasi, '%_\\') . '%';
    }
    if ($rating > 0) { $where[] = 'rating >= ?'; $args[] = $rating; }
}

$sql = 'SELECT * FROM buku' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY created_at DESC, id_buku DESC LIMIT 50';
try {
    $st = db()->prepare($sql);
    $st->execute($args);
    $books = $st->fetchAll();
} catch (\Exception $e) {
    $books = [];
}

function kategoriRadio(string $name, array $opsi, string $dipilih): void
{
    echo '<div class="categories">';
    echo '<label class="category"><input type="radio" name="' . e($name) . '" value="semua"' . ($dipilih === 'semua' ? ' checked' : '') . '><span>Semua</span></label>';
    foreach ($opsi as $val => $label) {
        echo '<label class="category"><input type="radio" name="' . e($name) . '" value="' . e($val) . '"' . ($dipilih === $val ? ' checked' : '') . '><span>' . e($label) . '</span></label>';
    }
    echo '</div>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Filter Buku — BookRescue</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="../sidebar.css">
  <link rel="stylesheet" href="../css/filter-buku.css">
</head>
<body>
  <div class="app-shell">
    <?php render_sidebar('jualbeli'); ?>

    <main class="main">
      <a class="back-link" href="beli-buku.php"><i class="fa-solid fa-arrow-left"></i> Kembali ke Beli Buku</a>
      <h1>Filter Buku</h1>

      <form class="filter" method="get" action="filter-buku.php">

        <div class="field">
          <label class="field-label">Kategori</label>
          <?php kategoriRadio('kategori', KATEGORI, $kategori); ?>
        </div>

        <div class="field">
          <label class="field-label" for="harga-min">Harga</label>
          <div class="price-row">
            <input type="text" id="harga-min" name="harga_min" class="price-input" inputmode="numeric" value="<?= e(rupiah($hargaMin)) ?>" aria-label="Harga minimum">
            <input type="text" id="harga-max" name="harga_max" class="price-input" inputmode="numeric" value="<?= e(rupiah($hargaMax)) ?>" aria-label="Harga maksimum">
          </div>
          <input type="range" id="harga-slider" class="slider" min="0" max="<?= HARGA_MAKS_SLIDER ?>" step="5000" value="<?= min($hargaMax, HARGA_MAKS_SLIDER) ?>" aria-label="Harga maksimum">
        </div>

        <div class="field">
          <label class="field-label">Kondisi</label>
          <?php kategoriRadio('kondisi', KONDISI, $kondisi); ?>
        </div>

        <div class="field">
          <label class="field-label" for="jarak">Jarak Maksimal <span class="val-label" id="jarak-label"><?= $jarak ?> km</span></label>
          <input type="range" id="jarak" name="jarak" class="slider" min="1" max="<?= JARAK_MAKS ?>" value="<?= $jarak ?>">
        </div>

        <div class="field">
          <label class="field-label" for="lokasi">Lokasi</label>
          <div class="box location-box">
            <i class="fa-solid fa-location-dot"></i>
            <input type="text" id="lokasi" name="lokasi" maxlength="80" placeholder="Tuliskan Lokasi" value="<?= e($lokasi) ?>">
          </div>
        </div>

        <div class="field">
          <label class="field-label" for="rating">Rating</label>
          <div class="box rating-box">
            <div class="stars" id="stars" aria-hidden="true">
              <?php for ($i = 1; $i <= 5; $i++): ?>
                <i class="fa-solid fa-star<?= $i <= $rating ? '' : ' empty' ?>"></i>
              <?php endfor; ?>
            </div>
            <select id="rating" name="rating" class="rating-select">
              <option value="0" <?= $rating === 0 ? 'selected' : '' ?>>Semua rating</option>
              <?php for ($i = 1; $i <= 4; $i++): ?>
                <option value="<?= $i ?>" <?= $rating === $i ? 'selected' : '' ?>><?= $i ?> ke atas</option>
              <?php endfor; ?>
              <option value="5" <?= $rating === 5 ? 'selected' : '' ?>>5 saja</option>
            </select>
            <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
          </div>
        </div>

        <button type="submit" name="terapkan" value="1" class="submit">Terapkan Filter</button>
        <?php if ($diterapkan): ?>
          <a class="reset-link" href="filter-buku.php">Reset filter</a>
        <?php endif; ?>
      </form>

      <section class="results" aria-live="polite">
        <h2><?= $diterapkan ? 'Hasil Pencarian' : 'Semua Buku' ?>
          <span class="count"><?= count($books) ?> buku</span>
        </h2>

        <?php if (!$books): ?>
          <div class="empty">
            <img src="../img/404.webp" alt="">
            <p>Tidak ada buku yang cocok dengan filter ini.</p>
          </div>
        <?php else: ?>
          <div class="book-grid">
            <?php foreach ($books as $b): ?>
              <a class="book-card" href="beli-bukusatuan.php?id=<?= (int)$b['id_buku'] ?>">
                <img src="../<?= e($b['foto1'] ?: 'img/404.webp') ?>" alt="Sampul <?= e($b['judul']) ?>">
                <div class="book-info">
                  <h3><?= e($b['judul']) ?></h3>
                  <p class="author"><?= e($b['penulis']) ?></p>
                  <p class="price"><?= e(rupiah($b['harga_jual'] ?: $b['harga'])) ?>
                    <?php if ($b['harga_asli'] > ($b['harga_jual'] ?: $b['harga'])): ?>
                      <s><?= e(rupiah($b['harga_asli'])) ?></s>
                    <?php endif; ?>
                  </p>
                  <p class="meta">
                    <span><?= e(KONDISI[$b['kondisi']] ?? $b['kondisi']) ?></span>
                    <span><i class="fa-solid fa-star"></i> <?= number_format((float)$b['rating'], 1) ?></span>
                  </p>
                  <p class="meta">
                    <span><i class="fa-solid fa-location-dot"></i> <?= e($b['lokasi'] ?: '-') ?></span>
                    <span><?= rtrim(rtrim(number_format((float)$b['jarak_km'], 1), '0'), '.') ?> km</span>
                  </p>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </main>
  </div>

  <script>
    (function () {
      function angka(v) { return parseInt(String(v).replace(/\D+/g, ''), 10) || 0; }
      function rp(n) { return 'Rp ' + n.toLocaleString('id-ID'); }
      function warna(s) { s.style.setProperty('--val', (s.value - s.min) / (s.max - s.min) * 100 + '%'); }
      var hMin = document.getElementById('harga-min');
      var hMax = document.getElementById('harga-max');
      var hSlider = document.getElementById('harga-slider');
      var jarak = document.getElementById('jarak');
      warna(hSlider);
      hSlider.addEventListener('input', function () { hMax.value = rp(angka(hSlider.value)); warna(hSlider); });
      [hMin, hMax].forEach(function (el) {
        el.addEventListener('input', function () { el.value = angka(el.value) ? rp(angka(el.value)) : ''; if (el === hMax) { hSlider.value = Math.min(angka(el.value), +hSlider.max); warna(hSlider); } });
        el.addEventListener('blur', function () { if (!el.value) { el.value = rp(0); } });
      });
      warna(jarak);
      jarak.addEventListener('input', function () { document.getElementById('jarak-label').textContent = jarak.value + ' km'; warna(jarak); });
      var rating = document.getElementById('rating');
      function bintang() { document.querySelectorAll('#stars i').forEach(function (s, i) { s.classList.toggle('empty', i >= +rating.value); }); }
      rating.addEventListener('change', bintang);
    })();
  </script>
</body>
</html>
