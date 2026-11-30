<?php
declare(strict_types=1);
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/sidebar.php';

$errors = [];
$old = [
    'judul' => '', 'penulis' => '', 'kategori' => 'non-fiksi', 'kondisi' => 'like-new',
    'harga_asli' => '', 'harga_jual' => '', 'lokasi' => '',
];

function simpan_foto(string $field, int $i, array &$errors): ?string
{
    if (!isset($_FILES[$field]['error'][$i]) || $_FILES[$field]['error'][$i] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $f = [
        'error' => $_FILES[$field]['error'][$i],
        'tmp'   => $_FILES[$field]['tmp_name'][$i],
        'size'  => $_FILES[$field]['size'][$i],
    ];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Foto ' . ($i + 1) . ' gagal diunggah.';
        return null;
    }
    if ($f['size'] > 2 * 1024 * 1024) {
        $errors[] = 'Foto ' . ($i + 1) . ' lebih dari 2 MB.';
        return null;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if ($ext === null) {
        $errors[] = 'Foto ' . ($i + 1) . ' harus berformat JPG, PNG, atau WEBP.';
        return null;
    }
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0775, true);
    }
    $nama = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp'], UPLOAD_DIR . '/' . $nama)) {
        $errors[] = 'Foto ' . ($i + 1) . ' tidak dapat disimpan.';
        return null;
    }
    return 'uploads/' . $nama;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $errors[] = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    }

    $old['judul']      = trim((string) ($_POST['judul'] ?? ''));
    $old['penulis']    = trim((string) ($_POST['penulis'] ?? ''));
    $old['kategori']   = (string) ($_POST['kategori'] ?? '');
    $old['kondisi']    = (string) ($_POST['kondisi'] ?? '');
    $old['harga_asli'] = (string) ($_POST['harga_asli'] ?? '');
    $old['harga_jual'] = (string) ($_POST['harga_jual'] ?? '');
    $old['lokasi']     = trim((string) ($_POST['lokasi'] ?? ''));

    $asli = parse_rupiah($old['harga_asli']);
    $jual = parse_rupiah($old['harga_jual']);

    if ($old['judul'] === '' || mb_strlen($old['judul']) > 150) {
        $errors[] = 'Judul buku wajib diisi (maksimal 150 karakter).';
    }
    if ($old['penulis'] === '' || mb_strlen($old['penulis']) > 100) {
        $errors[] = 'Nama penulis wajib diisi (maksimal 100 karakter).';
    }
    if (!isset(KATEGORI[$old['kategori']])) {
        $errors[] = 'Kategori tidak valid.';
    }
    if (!isset(KONDISI[$old['kondisi']])) {
        $errors[] = 'Kondisi tidak valid.';
    }
    if ($asli <= 0) {
        $errors[] = 'Harga asli wajib diisi.';
    }
    if ($jual <= 0) {
        $errors[] = 'Harga jual wajib diisi.';
    }
    if ($asli > 0 && $jual > $asli) {
        $errors[] = 'Harga jual tidak boleh lebih tinggi dari harga asli.';
    }

    if (!$errors) {
        $foto = [];
        for ($i = 0; $i < 3; $i++) {
            $foto[$i] = simpan_foto('foto', $i, $errors);
        }
    }

    if (!$errors) {
        $st = db()->prepare('INSERT INTO books
            (judul, penulis, kategori, kondisi, harga_asli, harga_jual, lokasi, foto1, foto2, foto3)
            VALUES (?,?,?,?,?,?,?,?,?,?)');
        $st->execute([
            $old['judul'], $old['penulis'], $old['kategori'], $old['kondisi'],
            $asli, $jual, $old['lokasi'], $foto[0], $foto[1], $foto[2],
        ]);
        flash_set('success', 'Buku "' . $old['judul'] . '" berhasil dipasang untuk dijual.');
        header('Location: jual-buku.php'); 
        exit;
    }
}

$flash = flash_get();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Jual Buku - BookRescue</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="jual-buku.css">
  <link rel="stylesheet" href="jual-buku-php.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>
  <div class="app-shell">
    <?php render_sidebar('jualbeli'); ?>

    <main class="main">
      <h1>Jual Beli Buku</h1>

      <div class="tabs">
        <a class="tab active" href="jual-buku.php">Jual Buku</a>
        <a class="tab" href="../FilterBuku/filter-buku.php">Beli Buku</a>
      </div>

      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['msg']) ?></div>
      <?php endif; ?>
      <?php if ($errors): ?>
        <div class="alert alert-error" role="alert">
          <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>

      <form class="form" method="post" action="jual-buku.php" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

        <div class="photos">
          <label class="photo photo-main" data-preview>
            <input type="file" name="foto[]" accept="image/jpeg,image/png,image/webp" hidden>
            <i class="fa-solid fa-camera"></i>
            <span>Tambah Foto</span>
          </label>

          <div class="photo-side">
            <label class="photo photo-small" data-preview>
              <input type="file" name="foto[]" accept="image/jpeg,image/png,image/webp" hidden>
              <i class="fa-regular fa-image"></i>
            </label>
            <label class="photo photo-small" data-preview>
              <input type="file" name="foto[]" accept="image/jpeg,image/png,image/webp" hidden>
              <i class="fa-regular fa-image"></i>
            </label>
          </div>

          <p class="photo-hint">Foto sampul depan dan belakang membantu pembeli menilai kondisi buku</p>
        </div>

        <div class="field">
          <label for="judul">Judul Buku</label>
          <input type="text" id="judul" name="judul" maxlength="150" required value="<?= e($old['judul']) ?>">
        </div>

        <div class="field">
          <label for="penulis">Penulis</label>
          <input type="text" id="penulis" name="penulis" maxlength="100" required placeholder="Nama penulis" value="<?= e($old['penulis']) ?>">
        </div>

        <div class="field">
          <label for="lokasi">Lokasi</label>
          <input type="text" id="lokasi" name="lokasi" maxlength="80" placeholder="Kota / daerah tempat buku berada" value="<?= e($old['lokasi']) ?>">
        </div>

        <div class="field">
          <label>Kategori</label>
          <div class="categories">
            <?php foreach (KATEGORI as $val => $label): ?>
              <label class="category">
                <input type="radio" name="kategori" value="<?= e($val) ?>" <?= $old['kategori'] === $val ? 'checked' : '' ?>>
                <span><?= e($label) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="field">
          <label>Kondisi</label>
          <div class="categories">
            <?php foreach (KONDISI as $val => $label): ?>
              <label class="category">
                <input type="radio" name="kondisi" value="<?= e($val) ?>" <?= $old['kondisi'] === $val ? 'checked' : '' ?>>
                <span><?= e($label) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="prices">
          <div class="field">
            <label for="harga-asli">Harga asli</label>
            <input type="text" id="harga-asli" name="harga_asli" class="price-input" inputmode="numeric" placeholder="Rp 185.000" required value="<?= e($old['harga_asli']) ?>">
          </div>
          <div class="field">
            <label for="harga-jual">Harga Jual</label>
            <input type="text" id="harga-jual" name="harga_jual" class="price-input" inputmode="numeric" placeholder="Rp 75.000" required value="<?= e($old['harga_jual']) ?>">
          </div>
          <small class="saving" id="saving"></small>
        </div>

        <button type="submit" class="submit">Pasang Buku</button>
      </form>
    </main>
  </div>

  <script>
    (function () {
      var asli = document.getElementById('harga-asli');
      var jual = document.getElementById('harga-jual');
      var info = document.getElementById('saving');

      function angka(v) { return parseInt(String(v).replace(/\D+/g, ''), 10) || 0; }
      function format(input) {
        var n = angka(input.value);
        input.value = n ? 'Rp ' + n.toLocaleString('id-ID') : '';
      }
      function hitung() {
        var a = angka(asli.value), j = angka(jual.value);
        if (a > 0 && j > 0 && j <= a) {
          info.textContent = 'Hemat ' + Math.round((a - j) / a * 100) + '% dari harga baru';
          info.style.color = '';
        } else if (a > 0 && j > a) {
          info.textContent = 'Harga jual tidak boleh lebih tinggi dari harga asli';
          info.style.color = '#d93025';
        } else {
          info.textContent = '';
        }
      }
      [asli, jual].forEach(function (el) {
        el.addEventListener('input', function () { format(el); hitung(); });
      });
      format(asli); format(jual); hitung();

      document.querySelectorAll('[data-preview]').forEach(function (box) {
        var input = box.querySelector('input[type=file]');
        input.addEventListener('change', function () {
          var file = input.files && input.files[0];
          if (!file) { return; }
          if (file.size > 2 * 1024 * 1024) {
            alert('Ukuran foto maksimal 2 MB.');
            input.value = '';
            return;
          }
          var url = URL.createObjectURL(file);
          box.style.backgroundImage = 'url("' + url + '")';
          box.classList.add('has-photo');
        });
      });
    })();
  </script>
</body>
</html>
