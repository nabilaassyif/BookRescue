<?php
session_start();
require __DIR__ . '/koneksi.php';

date_default_timezone_set('Asia/Jakarta');

$userId = $_SESSION['user_id'] ?? 1;
$forumId = isset($_GET['forum_id']) ? (int)$_GET['forum_id'] : 1;

// 1. Data User yang sedang login
$stmtUser = $pdo->prepare('SELECT id, nama, email, avatar_class FROM users WHERE id = ?');
$stmtUser->execute([$userId]);
$user = $stmtUser->fetch() ?: ['id' => 1, 'nama' => 'Nabila Assyifa', 'email' => 'nabila@bookrescue.com', 'avatar_class' => 'rina'];

// 2. Data Forum
$stmtForum = $pdo->prepare('SELECT * FROM forum WHERE id = ?');
$stmtForum->execute([$forumId]);
$forum = $stmtForum->fetch() ?: [
    'id' => 1,
    'nama' => 'Buku Kuliah Teknik',
    'deskripsi' => 'Diskusi seputar buku kuliah teknik, berbagi file, tanya jawab, dan info seputar perkuliahan.'
];

// 3. Data Anggota Forum
$stmtMembers = $pdo->prepare('
    SELECT u.id, u.nama, u.avatar_class, fa.peran
    FROM forum_anggota fa
    JOIN users u ON fa.user_id = u.id
    WHERE fa.forum_id = ?
');
$stmtMembers->execute([$forumId]);
$members = $stmtMembers->fetchAll();
$memberCount = count($members) > 0 ? count($members) + 11 : 16; // Menyesuaikan tampilan awal 16 orang

$memberNames = array_map(function($m) {
    $parts = explode(' ', trim($m['nama']));
    return $parts[0];
}, $members);
$memberSubtitle = implode(', ', array_slice($memberNames, 0, 4)) . ' dan ' . max(0, $memberCount - 4) . ' anggota lainnya';

// 4. Data Pesan Forum
$stmtMessages = $pdo->prepare('
    SELECT fp.*, u.nama as sender_name, u.avatar_class
    FROM forum_pesan fp
    JOIN users u ON fp.user_id = u.id
    WHERE fp.forum_id = ?
    ORDER BY fp.dibuat_pada ASC
');
$stmtMessages->execute([$forumId]);
$messages = $stmtMessages->fetchAll();
$totalMessages = count($messages);

function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($forum['nama']) ?> — Forum BookRescue</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="../sidebar.css">
  <link rel="stylesheet" href="forum-chat.css">
</head>
<body>
  <div class="app-shell">

    <aside class="sidebar">
      <div class="brand-row">
        <a class="brand" href="../index.html">
          <img src="../img/kucing.webp" alt="BookRescue">
          <span>BookRescue</span>
        </a>
        <button class="menu-toggle" type="button" aria-label="Buka menu"><i class="fa-solid fa-bars"></i></button>
      </div>
      <div class="sidebar-search"><i class="fa-solid fa-magnifying-glass"></i><span>Search</span></div>
      <nav class="nav-list">
        <a class="nav-link" href="../Home - clar/home.html"><i class="fa-solid fa-house"></i><span>Home</span></a>
        <a class="nav-link active" href="../Daftar Forum - ilen/forum.html"><i class="fa-regular fa-comments"></i><span>Forum</span></a>
        <a class="nav-link" href="../Beli Buku - cath/beli-buku.html"><i class="fa-solid fa-tag"></i><span>Jual / Beli</span></a>
        <a class="nav-link notifications" href="../Inbox - nabila/inbox.php">
          <span class="nav-label"><i class="fa-regular fa-bell"></i><span>Notifications</span></span>
          <span class="notification-count">5</span>
        </a>
      </nav>
      <div class="sidebar-spacer"></div>
      <nav class="bottom-nav">
        <a class="nav-link" href="../Riwayat Transaksi - nabila/riwayat-transaksi.php"><i class="fa-solid fa-clock-rotate-left"></i><span>Transaksi</span></a>
        <a class="nav-link" href="#"><i class="fa-solid fa-gear"></i><span>Settings</span></a>
      </nav>
      <a class="profile-card" href="../Profil - vania/profile.html">
        <div class="profile-avatar"><i class="fa-solid fa-user"></i><span class="online-dot"></span></div>
        <div class="profile-info">
          <div class="profile-name"><?= e($user['nama']) ?></div>
          <div class="profile-email"><?= e($user['email']) ?></div>
        </div>
        <i class="fa-solid fa-chevron-right profile-menu" style="font-size:11px;"></i>
      </a>
    </aside>

    <main class="main">
      <div class="content">
        <h1 class="page-title">Forum Diskusi</h1>

        <div class="forum-layout">
          <section class="chat-card">
            <header class="chat-header">
              <a class="back-button" href="../Daftar Forum - ilen/forum.html" aria-label="Kembali ke forum">
                <i class="fa-solid fa-arrow-left"></i>
              </a>
              <div class="chat-heading">
                <div class="chat-title"><?= e($forum['nama']) ?></div>
                <div class="chat-subtitle"><?= e($memberSubtitle) ?></div>
              </div>
              <button class="more-button" type="button" aria-label="Opsi forum"><i class="fa-solid fa-ellipsis"></i></button>
            </header>

            <div class="messages" id="messages">
              <?php foreach ($messages as $msg):
                $isOutgoing = ((int)$msg['user_id'] === (int)$userId);
                $time = date('H:i', strtotime($msg['dibuat_pada']));
                $avatarClass = !empty($msg['avatar_class']) ? e($msg['avatar_class']) : 'rina';
              ?>
                <?php if ($isOutgoing): ?>
                  <div class="message outgoing" data-id="<?= (int)$msg['id'] ?>">
                    <span class="message-time"><?= $time ?></span>
                    <div class="message-content">
                      <div class="message-line">
                        <div class="bubble"><?= nl2br(e($msg['pesan'])) ?></div>
                      </div>
                    </div>
                    <div class="message-avatar avatar-<?= $avatarClass ?>"><i class="fa-solid fa-user"></i></div>
                  </div>
                <?php else: ?>
                  <div class="message" data-id="<?= (int)$msg['id'] ?>">
                    <div class="message-avatar avatar-<?= $avatarClass ?>"><i class="fa-solid fa-user"></i></div>
                    <div class="message-content">
                      <div class="message-name name-<?= $avatarClass ?>"><?= e($msg['sender_name']) ?></div>
                      <div class="message-line">
                        <div class="bubble"><?= nl2br(e($msg['pesan'])) ?></div>
                        <span class="message-time"><?= $time ?></span>
                      </div>
                    </div>
                  </div>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>

            <form class="composer" id="messageForm" method="POST" action="kirim-pesan.php">
              <input type="hidden" name="forum_id" value="<?= (int)$forum['id'] ?>">
              <div class="composer-inner">
                <button type="button" class="attach-button" aria-label="Lampirkan file"><i class="fa-solid fa-paperclip"></i></button>
                <input class="message-input" id="messageInput" name="pesan" type="text" placeholder="Tulis pesan..." autocomplete="off" required>
                <button type="submit" class="send-button" aria-label="Kirim pesan"><i class="fa-solid fa-paper-plane"></i></button>
              </div>
            </form>
          </section>

          <aside class="detail-card">
            <h2 class="detail-title">Detail Forum</h2>
            <div class="forum-summary">
              <div class="summary-icon"><i class="fa-solid fa-users"></i></div>
              <div>
                <div class="summary-name"><?= e($forum['nama']) ?></div>
                <div class="summary-description"><?= e($forum['deskripsi']) ?></div>
              </div>
            </div>
            <div class="forum-stats">
              <div class="stat-row">
                <span class="stat-label"><i class="fa-solid fa-user-group"></i> Anggota</span>
                <span class="stat-value"><?= $memberCount ?> orang</span>
              </div>
              <div class="stat-row">
                <span class="stat-label"><i class="fa-regular fa-message"></i> Jumlah Pesan</span>
                <span class="stat-value" id="messageCount"><?= $totalMessages ?> pesan</span>
              </div>
            </div>
            <div class="members-section">
              <div class="members-title">Anggota Forum</div>
              <div class="members-list">
                <?php foreach ($members as $m):
                  $c = !empty($m['avatar_class']) ? e($m['avatar_class']) : 'rina';
                ?>
                  <div class="member">
                    <div class="member-avatar member-<?= $c ?>">
                      <i class="fa-solid fa-user"></i>
                      <span class="online-dot"></span>
                    </div>
                    <span><?= e($m['nama']) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
            <div class="detail-spacer"></div>
            <button type="button" class="all-members" id="allMembersButton">
              <span class="plus-icon"><i class="fa-solid fa-plus"></i></span>
              <span class="all-members-label">Lihat semua anggota</span>
              <i class="fa-solid fa-chevron-right"></i>
            </button>
          </aside>
        </div>
      </div>
    </main>
  </div>

  <script>
    const messageForm = document.getElementById("messageForm");
    const messageInput = document.getElementById("messageInput");
    const messages = document.getElementById("messages");
    const messageCount = document.getElementById("messageCount");
    let totalMessages = <?= (int)$totalMessages ?>;
    const currentAvatarClass = '<?= e($user['avatar_class'] ?? 'rina') ?>';

    function scrollToBottom() {
      messages.scrollTop = messages.scrollHeight;
    }
    scrollToBottom();

    function getCurrentTime() {
      const now = new Date();
      return now.toLocaleTimeString("id-ID", { hour: "2-digit", minute: "2-digit", hour12: false });
    }

    function addMessageToUI(text, time) {
      const message = document.createElement("div");
      message.className = "message outgoing";

      const timeEl = document.createElement("span");
      timeEl.className = "message-time";
      timeEl.textContent = time || getCurrentTime();

      const content = document.createElement("div");
      content.className = "message-content";

      const line = document.createElement("div");
      line.className = "message-line";

      const bubble = document.createElement("div");
      bubble.className = "bubble";
      bubble.textContent = text;

      const avatar = document.createElement("div");
      avatar.className = "message-avatar avatar-" + currentAvatarClass;
      avatar.innerHTML = '<i class="fa-solid fa-user"></i>';

      line.appendChild(bubble);
      content.appendChild(line);
      message.appendChild(timeEl);
      message.appendChild(content);
      message.appendChild(avatar);

      messages.appendChild(message);
      scrollToBottom();

      totalMessages += 1;
      messageCount.textContent = totalMessages + " pesan";
    }

    messageForm.addEventListener("submit", function (e) {
      e.preventDefault();
      const text = messageInput.value.trim();
      if (!text) return;

      const formData = new FormData(messageForm);
      formData.append('ajax', '1');

      // Tambahkan langsung ke UI untuk responsifitas cepat
      addMessageToUI(text);
      messageInput.value = "";
      messageInput.focus();

      // Simpan ke database via AJAX PHP
      fetch("kirim-pesan.php", {
        method: "POST",
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        if (!data.success) {
          console.error("Gagal mengirim pesan:", data.error);
        }
      })
      .catch(err => {
        console.error("Network error:", err);
      });
    });
  </script>
</body>
</html>
