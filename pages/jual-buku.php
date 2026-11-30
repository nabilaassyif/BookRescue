<?php
/**
 * BookRescue — Jual Buku
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/sidebar.php';

$userId   = $_SESSION['user_id'] ?? 1;
$userName = $_SESSION['user_name'] ?? 'Nabila Assyifa';

$errors = [];
$old = [
    'judul' => '',
    'penulis' => '',
    'kategori' => 'novel',
    'kondisi' => 'Bekas-Baik',
    'harga_asli' => '',
    'harga_jual' => '',
    'lokasi' => 'Jakarta Selatan',
    'deskripsi' => ''
];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $old['judul']      = trim((string)($_POST['judul'] ?? ''));
    $old['penulis']    = trim((string)($_POST['penulis'] ?? ''));
    $old['kategori']   = (string)($_POST['kategori'] ?? 'novel');
    $old['kondisi']    = (string)($_POST['kondisi'] ?? 'Bekas-Baik');
    $old['harga_asli'] = (string)($_POST['harga_asli'] ?? '');
    $old['harga_jual'] = (string)($_POST['harga_jual'] ?? '');
    $old['lokasi']     = trim((string)($_POST['lokasi'] ?? 'Jakarta Selatan'));
    $old['deskripsi']  = trim((string)($_POST['deskripsi'] ?? ''));

    $asli = parse_rupiah($old['harga_asli']);
    $jual = parse_rupiah($old['harga_jual']);

    if (empty($old['judul']) || mb_strlen($old['judul']) > 150) {
        $errors[] = 'Judul buku wajib diisi (maksimal 150 karakter).';
    }
    if (empty($old['penulis']) || mb_strlen($old['penulis']) > 100) {
        $errors[] = 'Nama penulis wajib diisi (maksimal 100 karakter).';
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

    // Penanganan Upload Foto Sampul
    $fotoPath = 'img/sampulbukumat.webp'; // Default fallback
    if (isset($_FILES['foto1']) && $_FILES['foto1']['error'] === UPLOAD_ERR_OK) {
        $fileTmp = $_FILES['foto1']['tmp_name'];
        $fileName = $_FILES['foto1']['name'];
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($fileExt, $allowed, true)) {
            $uploadDir = __DIR__ . '/../uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $newFileName = 'buku_' . time() . '_' . rand(100, 999) . '.' . $fileExt;
            $destPath = $uploadDir . $newFileName;
            if (move_uploaded_file($fileTmp, $destPath)) {
                $fotoPath = 'uploads/' . $newFileName;
            }
        }
    }

    if (empty($errors)) {
        try {
            $st = db()->prepare('INSERT INTO buku
                (judul, penulis, harga, kondisi, cover, status, genre, rating, jarak, ulasan, nama_penjual, member_sejak, deskripsi, harga_jual, harga_asli, kategori, lokasi, jarak_km, foto1)
                VALUES (?, ?, ?, ?, ?, "Tersedia", ?, 5.0, "1 km dari lokasi", 1, ?, ?, ?, ?, ?, ?, ?, 1.2, ?)');
            
            $genreLabel = KATEGORI[$old['kategori']] ?? ucfirst($old['kategori']);
            $desc = !empty($old['deskripsi']) ? $old['deskripsi'] : 'Buku bekas terawat, kondisi ' . $old['kondisi'] . ', siap pakai.';

            $st->execute([
                $old['judul'],
                $old['penulis'],
                $jual,
                $old['kondisi'],
                basename($fotoPath),
                $genreLabel,
                $userName,
                'November 2026',
                $desc,
                $jual,
                $asli,
                $old['kategori'],
                $old['lokasi'],
                $fotoPath
            ]);

            // Tambahkan notifikasi
            $stNotif = db()->prepare('INSERT INTO notifikasi (user_id, judul, deskripsi, icon, warna, dibaca, dibuat_pada) VALUES (?, ?, ?, ?, ?, 0, ?)');
            $stNotif->execute([
                $userId,
                'Buku Berhasil Dipasang',
                'Buku "' . $old['judul'] . '" sekarang aktif dan dapat dilihat oleh calon pembeli di BookRescue.',
                'fa-solid fa-tag',
                'blue',
                date('Y-m-d H:i:s')
            ]);

            flash_set('success', 'Buku "' . $old['judul'] . '" berhasil dipasang untuk dijual!');
            header('Location: beli-buku.php');
            exit;
        } catch (\Exception $e) {
            $errors[] = 'Gagal menyimpan buku: ' . $e->getMessage();
        }
    }
}

$flash = flash_get();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Jual Buku — BookRescue</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="../sidebar.css">
  <link rel="stylesheet" href="../css/jual-buku.css">
</head>
<body>
  <div class="app-shell">
    <?php render_sidebar('jualbeli'); ?>

    <main class="page">
      <h1 class="page-title">Jual Beli Buku</h1>

      <div class="mode-tabs">
        <a class="mode-tab" href="beli-buku.php">Beli Buku</a>
        <a class="mode-tab active" href="jual-buku.php" aria-current="page">Jual Buku</a>
      </div>

      <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div>
      <?php endif; ?>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
          <ul style="margin:0;padding-left:18px;">
            <?php foreach ($errors as $err): ?>
              <li><?= e($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <div class="form-card">
        <form method="post" action="jual-buku.php" enctype="multipart/form-data">
          <!-- Upload Foto -->
          <div class="photos">
            <label class="photo photo-main" id="photoMainLabel">
              <input type="file" name="foto1" id="fotoInput" accept="image/*" hidden onchange="previewPhoto(this)">
              <img id="previewImg" class="photo-preview" alt="Preview foto sampul">
              <i class="fa-solid fa-camera"></i>
              <span>Foto Sampul</span>
            </label>

            <div class="photo-side">
              <label class="photo photo-small">
                <i class="fa-regular fa-image"></i>
                <span>Tampak Samping</span>
              </label>
              <label class="photo photo-small">
                <i class="fa-regular fa-image"></i>
                <span>Tampak Belakang</span>
              </label>
            </div>

            <p class="photo-hint">
              <i class="fa-solid fa-circle-info" style="color:#2F80ED;margin-right:4px;"></i>
              Unggah foto asli buku Anda. Foto yang jelas mempermudah calon pembeli menilai kondisi buku.
            </p>
          </div>

          <!-- Form Fields -->
          <div class="field">
            <label for="judul">Judul Buku *</label>
            <input type="text" id="judul" name="judul" required value="<?= e($old['judul']) ?>" placeholder="contoh: Biologi SMA Kelas 12 Kurikulum Merdeka">
          </div>

          <div class="field-row">
            <div class="field">
              <label for="penulis">Nama Penulis / Penerbit *</label>
              <input type="text" id="penulis" name="penulis" required value="<?= e($old['penulis']) ?>" placeholder="contoh: Kemendikbudristek">
            </div>
            <div class="field">
              <label for="lokasi">Lokasi / Kota Penjual *</label>
              <input type="text" id="lokasi" name="lokasi" required value="<?= e($old['lokasi']) ?>" placeholder="contoh: Jakarta Selatan">
            </div>
          </div>

          <div class="field">
            <label>Kategori Buku *</label>
            <div class="chip-group">
              <?php foreach (KATEGORI as $key => $label): ?>
                <label class="chip-label <?= $old['kategori'] === $key ? 'active' : '' ?>">
                  <input type="radio" name="kategori" value="<?= e($key) ?>" <?= $old['kategori'] === $key ? 'checked' : '' ?> onchange="updateChips()">
                  <?= e($label) ?>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="field">
            <label>Kondisi Buku *</label>
            <div class="chip-group">
              <?php foreach (KONDISI as $key => $label): ?>
                <label class="chip-label <?= $old['kondisi'] === $key ? 'active' : '' ?>">
                  <input type="radio" name="kondisi" value="<?= e($key) ?>" <?= $old['kondisi'] === $key ? 'checked' : '' ?> onchange="updateChips()">
                  <?= e($label) ?>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="field-row">
            <div class="field">
              <label for="harga_asli">Harga Asli Buku (Rp) *</label>
              <input type="text" id="harga_asli" name="harga_asli" required value="<?= e($old['harga_asli']) ?>" placeholder="contoh: 120.000" onkeyup="formatRupiah(this)">
            </div>
            <div class="field">
              <label for="harga_jual">Harga Jual Bekas (Rp) *</label>
              <input type="text" id="harga_jual" name="harga_jual" required value="<?= e($old['harga_jual']) ?>" placeholder="contoh: 75.000" onkeyup="formatRupiah(this)">
            </div>
          </div>

          <div class="field">
            <label for="deskripsi">Deskripsi Singkat & Kondisi Detail</label>
            <textarea id="deskripsi" name="deskripsi" rows="3" placeholder="Tuliskan catatan kondisi buku, misalnya ada catatan pensil tipis, tidak ada robekan, dll."><?= e($old['deskripsi']) ?></textarea>
          </div>

          <button type="submit" class="btn-submit">
            <i class="fa-solid fa-paper-plane" style="margin-right:8px;"></i> Pasang Iklan Buku Sekarang
          </button>
        </form>
      </div>
    </main>
  </div>

  <script>
    function updateChips() {
      document.querySelectorAll('.chip-label').forEach(label => {
        const radio = label.querySelector('input[type="radio"]');
        if (radio) {
          label.classList.toggle('active', radio.checked);
        }
      });
    }

    function previewPhoto(input) {
      if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
          const img = document.getElementById('previewImg');
          img.src = e.target.result;
          document.getElementById('photoMainLabel').classList.add('has-image');
        };
        reader.readAsDataURL(input.files[0]);
      }
    }

    function formatRupiah(el) {
      let val = el.value.replace(/\D/g, '');
      if (val) {
        el.value = parseInt(val, 10).toLocaleString('id-ID');
      }
    }
  </script>
</body>
</html>