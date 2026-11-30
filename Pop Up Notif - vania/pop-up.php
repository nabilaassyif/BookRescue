<?php
session_start();

$daftarNotif = [
    [
        'id' => 1,
        'judul' => 'Buku incaranmu sudah tersedia!',
        'pesan' => 'Serial Bumi karya Tere Liye baru dipasang di dekat kamu. Yuk, cek koleksinya sebelum keduluan orang lain!',
        'link' => '../JualBuku/jual-buku.html',
        'gambar' => '../img/kucing2.png'
    ],
    [
        'id' => 2,
        'judul' => 'Ada penawaran baru untuk bukumu!',
        'pesan' => 'Seseorang tertarik membeli buku Laskar Pelangi milikmu. Segera cek detail tawarannya sekarang.',
        'link' => '../JualBuku/jual-buku.html',
        'gambar' => '../img/kucing2.png'
    ]
];

if (!isset($_SESSION['notif_aktif'])) {
    $_SESSION['notif_aktif'] = $daftarNotif[0];
}

if (!isset($_SESSION['popup_ditutup'])) {
    $_SESSION['popup_ditutup'] = false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['tutup_popup'])) {
        $_SESSION['popup_ditutup'] = true;
    } elseif (isset($_POST['buka_popup'])) {
        $_SESSION['popup_ditutup'] = false;
    } elseif (isset($_POST['pilih_notif'])) {
        $idPilih = (int) $_POST['pilih_notif'];
        foreach ($daftarNotif as $item) {
            if ($item['id'] === $idPilih) {
                $_SESSION['notif_aktif'] = $item;
                $_SESSION['popup_ditutup'] = false;
                break;
            }
        }
    }
}

$notif = $_SESSION['notif_aktif'];
$tutup = $_SESSION['popup_ditutup'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Notifikasi - BookRescue</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="pop-up.css">
</head>
<body>

  <div class="page-bg">
    <h3>Notifikasi BookRescue</h3>
    <p>Klik tombol di bawah untuk memunculkan kembali notifikasi pop-up.</p>
    <div class="bg-actions">
      <form method="POST" action="pop-up.php">
        <button class="btn btn-primary" type="submit" name="pilih_notif" value="1">Notif Buku Incaran</button>
      </form>
      <form method="POST" action="pop-up.php">
        <button class="btn btn-outline" type="submit" name="pilih_notif" value="2">Notif Penawaran</button>
      </form>
    </div>
  </div>

  <?php if (!$tutup): ?>
  <div class="popup-overlay" id="popup">
    <div class="popup" role="dialog" aria-labelledby="popup-title">
      <img src="<?php echo htmlspecialchars($notif['gambar']); ?>" alt="" class="popup-img">
      <h2 id="popup-title"><?php echo htmlspecialchars($notif['judul']); ?></h2>
      <p><?php echo htmlspecialchars($notif['pesan']); ?></p>

      <div class="popup-actions">
        <a class="btn btn-primary" href="<?php echo htmlspecialchars($notif['link']); ?>">Lihat Sekarang</a>
        <form method="POST" action="pop-up.php">
          <button class="btn btn-outline" type="submit" name="tutup_popup" id="tutup" style="width: 100%;">Lihat Nanti</button>
        </form>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <script>
    const popup = document.getElementById("popup");

    if (popup) {
      function tutupPopup() {
        popup.classList.add("hidden");
      }

      popup.addEventListener("click", function (e) {
        if (e.target === popup) tutupPopup();
      });

      document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") tutupPopup();
      });
    }
  </script>
</body>
</html>