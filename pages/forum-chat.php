<?php
/**
 * BookRescue — Forum Chat Room
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/sidebar.php';

$userId = $_SESSION['user_id'] ?? 1;
$userName = $_SESSION['user_name'] ?? 'Nabila Assyifa';
$forumId = isset($_GET['forum_id']) ? (int)$_GET['forum_id'] : 1;

// Handle Send Message
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $pesan = trim((string)($_POST['pesan'] ?? ''));
    if ($pesan !== '') {
        try {
            $now = date('Y-m-d H:i:s');
            $st = db()->prepare('INSERT INTO forum_pesan (forum_id, user_id, pesan, dibuat_pada) VALUES (?, ?, ?, ?)');
            $st->execute([$forumId, $userId, $pesan, $now]);

            // Update pesan terakhir di threads jika ada
            $stT = db()->prepare('UPDATE threads SET pesan_terakhir = ?, waktu = ? WHERE id = ?');
            $stT->execute([$pesan, $now, $forumId]);

            header('Location: forum-chat.php?forum_id=' . $forumId);
            exit;
        } catch (\Exception $e) {
            // error silent
        }
    }
}

// 1. Data Forum
try {
    $stmtForum = db()->prepare('SELECT * FROM forum WHERE id = ?');
    $stmtForum->execute([$forumId]);
    $forum = $stmtForum->fetch() ?: [
        'id' => 1,
        'nama' => 'Buku Kuliah Teknik',
        'deskripsi' => 'Diskusi seputar buku kuliah teknik, berbagi file, tanya jawab, dan info seputar perkuliahan.'
    ];
} catch (\Exception $e) {
    $forum = ['id' => 1, 'nama' => 'Buku Kuliah Teknik', 'deskripsi' => 'Diskusi seputar perkuliahan.'];
}

// 2. Data Anggota Forum
try {
    $stmtMembers = db()->prepare('
        SELECT u.id, u.nama, u.avatar_class, fa.peran
        FROM forum_anggota fa
        JOIN users u ON fa.user_id = u.id
        WHERE fa.forum_id = ?
    ');
    $stmtMembers->execute([$forumId]);
    $members = $stmtMembers->fetchAll();
    if (empty($members)) {
        $stmtAll = db()->query('SELECT id, nama, avatar_class, "anggota" as peran FROM users LIMIT 5');
        $members = $stmtAll->fetchAll();
    }
} catch (\Exception $e) {
    $members = [];
}
$memberCount = count($members) > 0 ? count($members) + 11 : 16;
$memberSubtitle = count($members) > 0 ? $members[0]['nama'] . ' dan ' . ($memberCount - 1) . ' anggota lainnya' : '16 anggota aktif';

// 3. Data Pesan Forum
try {
    $stmtMessages = db()->prepare('
        SELECT fp.*, u.nama as sender_name, u.avatar_class
        FROM forum_pesan fp
        JOIN users u ON fp.user_id = u.id
        WHERE fp.forum_id = ?
        ORDER BY fp.dibuat_pada ASC
    ');
    $stmtMessages->execute([$forumId]);
    $messages = $stmtMessages->fetchAll();
} catch (\Exception $e) {
    $messages = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($forum['nama']) ?> — Forum Chat</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="../sidebar.css">
  <link rel="stylesheet" href="../css/forum-chat.css">
</head>
<body>
  <div class="app-shell">
    <?php render_sidebar('forum'); ?>

    <main class="chat-main">
      <div class="chat-topbar">
        <a class="btn-back" href="forum.php" aria-label="Kembali ke forum"><i class="fa-solid fa-arrow-left"></i></a>
        <div class="forum-header-info">
          <h1 class="forum-header-title"><?= e($forum['nama']) ?></h1>
          <p class="forum-header-subtitle"><i class="fa-solid fa-users" style="margin-right:4px;"></i> <?= e($memberSubtitle) ?></p>
        </div>
      </div>

      <div class="chat-body-layout">
        <!-- Chat Window -->
        <div class="chat-window">
          <div class="messages-list" id="messageList">
            <div class="date-divider">
              <span>Percakapan Grup Komunitas</span>
            </div>

            <?php if (empty($messages)): ?>
              <p style="text-align:center;color:#7c8ba1;font-size:13px;padding:30px;">Belum ada pesan. Mulai obrolan sekarang!</p>
            <?php endif; ?>

            <?php foreach ($messages as $msg): ?>
              <?php $isMe = ((int)$msg['user_id'] === (int)$userId); ?>
              <div class="msg-row <?= $isMe ? 'me' : '' ?>">
                <div class="msg-avatar"><?= strtoupper(substr($msg['sender_name'], 0, 1)) ?></div>
                <div class="msg-bubble">
                  <div class="msg-sender"><?= e($msg['sender_name']) ?></div>
                  <div class="msg-text"><?= nl2br(e($msg['pesan'])) ?></div>
                  <div class="msg-time"><?= date('H:i', strtotime($msg['dibuat_pada'])) ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <form class="chat-input-bar" method="post" action="forum-chat.php?forum_id=<?= $forumId ?>">
            <input type="text" name="pesan" id="pesanInput" placeholder="Ketik pesan untuk anggota forum..." required autocomplete="off">
            <button type="submit" class="btn-send" aria-label="Kirim pesan"><i class="fa-solid fa-paper-plane"></i></button>
          </form>
        </div>

        <!-- Info Sidebar -->
        <aside class="chat-info-sidebar">
          <div class="info-block">
            <h4>Deskripsi Forum</h4>
            <p><?= nl2br(e($forum['deskripsi'])) ?></p>
          </div>

          <div class="info-block">
            <h4>Anggota Forum (<?= count($members) ?>)</h4>
            <div class="members-list">
              <?php foreach ($members as $m): ?>
                <div class="member-item">
                  <div class="member-avatar"><?= strtoupper(substr($m['nama'], 0, 1)) ?></div>
                  <span class="member-name"><?= e($m['nama']) ?></span>
                  <?php if ($m['peran'] === 'admin'): ?>
                    <span class="member-badge">Admin</span>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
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