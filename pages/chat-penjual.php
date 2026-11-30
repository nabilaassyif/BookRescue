<?php
/**
 * BookRescue — Chat Penjual
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/sidebar.php';

$userId = $_SESSION['user_id'] ?? 1;
$userName = $_SESSION['user_name'] ?? 'Nabila Assyifa';
$idBuku = isset($_GET['id']) ? (int)$_GET['id'] : 1;

try {
    $st = db()->prepare('SELECT * FROM buku WHERE id_buku = ?');
    $st->execute([$idBuku]);
    $buku = $st->fetch();
} catch (\Exception $e) {
    $buku = null;
}

if (!$buku) {
    $buku = [
        'id_buku' => 1,
        'judul' => 'Biologi SMA 12',
        'penulis' => 'Kurikulum Merdeka',
        'harga' => 75000,
        'nama_penjual' => 'Rina Wijaya',
        'member_sejak' => 'Maret 2025',
        'foto1' => 'img/sampulbukubiologi.webp',
        'status' => 'Tersedia'
    ];
}

$chatKey = 'chat_seller_' . $idBuku;
if (!isset($_SESSION[$chatKey])) {
    $_SESSION[$chatKey] = [
        [
            'sender' => $buku['nama_penjual'],
            'is_me' => false,
            'text' => 'Halo kak! Buku ' . $buku['judul'] . ' masih tersedia ya. Kondisi masih sangat mulus dan siap kirim hari ini.',
            'time' => date('H:i', strtotime('-15 minutes'))
        ]
    ];
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $pesan = trim((string)($_POST['pesan'] ?? ''));
    if ($pesan !== '') {
        $_SESSION[$chatKey][] = [
            'sender' => $userName,
            'is_me' => true,
            'text' => $pesan,
            'time' => date('H:i')
        ];

        // Simulasi balasan otomatis penjual setelah 1 detik (demo friendly)
        $_SESSION[$chatKey][] = [
            'sender' => $buku['nama_penjual'],
            'is_me' => false,
            'text' => 'Baik kak! Jika berminat bisa langsung klik tombol "Beli Sekarang" di bawah ya, nanti langsung saya siapkan untuk kurir.',
            'time' => date('H:i')
        ];

        header('Location: chat-penjual.php?id=' . $idBuku);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Chat Penjual — <?= e($buku['nama_penjual']) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="../sidebar.css">
  <link rel="stylesheet" href="../css/forum-chat.css">
</head>
<body>
  <div class="app-shell">
    <?php render_sidebar('jualbeli'); ?>

    <main class="chat-main">
      <div class="chat-topbar">
        <a class="btn-back" href="beli-bukusatuan.php?id=<?= $idBuku ?>" aria-label="Kembali ke detail buku"><i class="fa-solid fa-arrow-left"></i></a>
        <div class="forum-header-info">
          <h1 class="forum-header-title"><?= e($buku['nama_penjual']) ?> (Penjual)</h1>
          <p class="forum-header-subtitle">Member sejak <?= e($buku['member_sejak']) ?> • Online</p>
        </div>
        <a href="checkout.php?id=<?= $idBuku ?>" style="padding:8px 18px;border-radius:999px;background:#2F80ED;color:#fff;font-size:13px;font-weight:700;text-decoration:none;display:inline-flex;align-items:center;gap:6px;">
          <i class="fa-solid fa-cart-shopping"></i> Beli Buku
        </a>
      </div>

      <div class="chat-body-layout">
        <!-- Chat Window -->
        <div class="chat-window">
          <!-- Book snippet pinned at top -->
          <div style="padding:12px 18px;background:#F8FBFF;border-bottom:1.5px solid #E2E9F8;display:flex;align-items:center;gap:14px;">
            <img src="../<?= e($buku['foto1'] ?: 'img/404.webp') ?>" alt="" style="width:40px;height:55px;object-fit:cover;border-radius:6px;">
            <div style="flex:1;min-width:0;">
              <strong style="font-size:13px;color:#1765C0;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($buku['judul']) ?></strong>
              <span style="font-size:12px;font-weight:700;color:#1B2A41;"><?= rupiah($buku['harga']) ?>,00</span>
            </div>
            <a href="beli-bukusatuan.php?id=<?= $idBuku ?>" style="font-size:12px;color:#2F80ED;font-weight:700;text-decoration:none;">Lihat Buku</a>
          </div>

          <div class="messages-list" id="messageList">
            <div class="date-divider">
              <span>Percakapan dengan Penjual</span>
            </div>

            <?php foreach ($_SESSION[$chatKey] as $m): ?>
              <div class="msg-row <?= $m['is_me'] ? 'me' : '' ?>">
                <div class="msg-avatar"><?= strtoupper(substr($m['sender'], 0, 1)) ?></div>
                <div class="msg-bubble">
                  <div class="msg-sender"><?= e($m['sender']) ?></div>
                  <div class="msg-text"><?= nl2br(e($m['text'])) ?></div>
                  <div class="msg-time"><?= e($m['time']) ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <form class="chat-input-bar" method="post" action="chat-penjual.php?id=<?= $idBuku ?>">
            <input type="text" name="pesan" placeholder="Tanya penjual tentang kondisi buku, nego harga, dll..." required autocomplete="off">
            <button type="submit" class="btn-send" aria-label="Kirim pesan"><i class="fa-solid fa-paper-plane"></i></button>
          </form>
        </div>

        <!-- Info Sidebar -->
        <aside class="chat-info-sidebar">
          <div class="info-block">
            <h4>Buku yang Ditanyakan</h4>
            <div style="text-align:center;margin:12px 0;">
              <img src="../<?= e($buku['foto1'] ?: 'img/404.webp') ?>" alt="" style="width:110px;height:150px;object-fit:cover;border-radius:10px;box-shadow:0 4px 12px rgba(0,0,0,0.1);">
            </div>
            <h5 style="margin:0 0 4px;font-size:14px;color:#1765C0;"><?= e($buku['judul']) ?></h5>
            <p style="font-weight:700;color:#1B2A41;margin:0 0 10px;"><?= rupiah($buku['harga']) ?>,00</p>
            <p><i class="fa-solid fa-circle-check" style="color:#00965C;margin-right:4px;"></i> <?= e($buku['status'] ?: 'Tersedia') ?> • <?= e($buku['kondisi'] ?: 'Bekas-Baik') ?></p>
          </div>

          <div class="info-block">
            <h4>Tips Transaksi Aman</h4>
            <p style="font-size:12px;color:#7C8BA1;line-height:1.5;">Gunakan tombol "Beli Buku" resmi di BookRescue agar pembayaran Anda dilindungi oleh sistem garansi.</p>
          </div>
        </aside>
      </div>
    </main>
  </div>

  <script>
    const msgList = document.getElementById('messageList');
    if (msgList) {
      msgList.scrollTop = msgList.scrollHeight;
    }
  </script>
</body>
</html>