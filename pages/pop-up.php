<?php
/**
 * BookRescue — Pop-Up Notifikasi
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/sidebar.php';

$daftarNotif = [
    [
        'id' => 1,
        'judul' => 'Buku incaranmu sudah tersedia!',
        'pesan' => 'Serial Bumi karya Tere Liye baru saja dipasang di dekat lokasi kamu. Yuk, cek koleksinya sebelum keduluan orang lain!',
        'link' => 'beli-bukusatuan.php?id=2',
        'gambar' => '../img/kucing2.webp'
    ],
    [
        'id' => 2,
        'judul' => 'Ada penawaran baru untuk bukumu!',
        'pesan' => 'Seseorang tertarik membeli buku Laskar Pelangi milikmu. Segera cek detail transaksi dan balas tawaran pembeli.',
        'link' => 'riwayat-transaksi.php',
        'gambar' => '../img/kucing2.webp'
    ]
];

if (!isset($_SESSION['notif_aktif'])) {
    $_SESSION['notif_aktif'] = $daftarNotif[0];
}

$tutup = false;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (isset($_POST['tutup_popup'])) {
        $tutup = true;
    } elseif (isset($_POST['pilih_notif'])) {
        $idPilih = (int)$_POST['pilih_notif'];
        foreach ($daftarNotif as $item) {
            if ($item['id'] === $idPilih) {
                $_SESSION['notif_aktif'] = $item;
                $tutup = false;
                break;
            }
        }
    }
}

$notif = $_SESSION['notif_aktif'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Notifikasi Pop-Up — BookRescue</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="../sidebar.css">
  <link rel="stylesheet" href="../css/pop-up.css">
</head>
<body>
  <div class="app-shell">
    <?php render_sidebar('inbox'); ?>

    <main class="page" style="padding:32px 36px;">
      <h1 style="font-family:'Nunito',sans-serif;font-size:28px;font-weight:800;color:#1765C0;margin:0 0 20px;">Pusat Pop-Up Notifikasi</h1>

      <div style="background:#ffffff;border-radius:20px;padding:32px;border:1.5px solid #E2E9F8;box-shadow:0 4px 16px rgba(30,99,201,0.05);max-width:700px;">
        <h3 style="font-size:18px;color:#1B2A41;margin:0 0 8px;">Simulasi Dialog Notifikasi Pintar</h3>
        <p style="font-size:13px;color:#7C8BA1;margin:0 0 24px;">Pilih salah satu jenis notifikasi interaktif di bawah untuk melihat preview pop-up modal:</p>

        <div style="display:flex;gap:12px;flex-wrap:wrap;">
          <form method="post" action="pop-up.php">
            <button type="submit" name="pilih_notif" value="1" style="padding:10px 20px;border-radius:999px;background:#2F80ED;color:#fff;border:none;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:8px;">
              <i class="fa-solid fa-book-bookmark"></i> Notif Buku Incaran
            </button>
          </form>
          <form method="post" action="pop-up.php">
            <button type="submit" name="pilih_notif" value="2" style="padding:10px 20px;border-radius:999px;background:#ffffff;color:#2F80ED;border:1.5px solid #2F80ED;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:8px;">
              <i class="fa-solid fa-tag"></i> Notif Penawaran Baru
            </button>
          </form>
        </div>
      </div>

      <?php if (!$tutup): ?>
      <div class="popup-overlay" id="popupModal">
        <div class="popup" role="dialog" aria-modal="true" aria-labelledby="popupTitle">
          <button type="button" class="popup-close-x" onclick="tutupPopup()"><i class="fa-solid fa-xmark"></i></button>
          <img src="<?= e($notif['gambar']) ?>" alt="" class="popup-img">
          <h2 id="popupTitle"><?= e($notif['judul']) ?></h2>
          <p><?= e($notif['pesan']) ?></p>

          <div class="popup-actions">
            <a class="btn-popup-primary" href="<?= e($notif['link']) ?>">Lihat Sekarang <i class="fa-solid fa-arrow-right" style="margin-left:6px;"></i></a>
            <button type="button" class="btn-popup-secondary" onclick="tutupPopup()">Lihat Nanti</button>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </main>
  </div>

  <script>
    function tutupPopup() {
      const modal = document.getElementById('popupModal');
      if (modal) modal.classList.add('hidden');
    }

    const popupModal = document.getElementById('popupModal');
    if (popupModal) {
      popupModal.addEventListener('click', function(e) {
        if (e.target === popupModal) tutupPopup();
      });
      document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') tutupPopup();
      });
    }
  </script>
</body>
</html>