<?php
session_start();
require __DIR__ . '/koneksi.php';

date_default_timezone_set('Asia/Jakarta');

$userId = $_SESSION['user_id'] ?? 1;
$forumId = isset($_POST['forum_id']) ? (int)$_POST['forum_id'] : 1;
$pesan = trim($_POST['pesan'] ?? '');
$isAjax = isset($_POST['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

if ($pesan === '') {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Pesan tidak boleh kosong']);
        exit;
    }
    header("Location: forum-chat.php?forum_id={$forumId}");
    exit;
}

try {
    $now = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare('INSERT INTO forum_pesan (forum_id, user_id, pesan, dibuat_pada) VALUES (?, ?, ?, ?)');
    $stmt->execute([$forumId, $userId, $pesan, $now]);
    $newId = $pdo->lastInsertId();

    // Pastikan user tercatat sebagai anggota forum
    $check = $pdo->prepare('SELECT COUNT(*) FROM forum_anggota WHERE forum_id = ? AND user_id = ?');
    $check->execute([$forumId, $userId]);
    if ((int)$check->fetchColumn() === 0) {
        $addMember = $pdo->prepare('INSERT INTO forum_anggota (forum_id, user_id, peran) VALUES (?, ?, ?)');
        $addMember->execute([$forumId, $userId, 'anggota']);
    }

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'data' => [
                'id' => (int)$newId,
                'forum_id' => $forumId,
                'user_id' => $userId,
                'pesan' => $pesan,
                'time' => date('H:i', strtotime($now)),
                'dibuat_pada' => $now
            ]
        ]);
        exit;
    }

    header("Location: forum-chat.php?forum_id={$forumId}");
    exit;
} catch (Exception $e) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
    die('Terjadi kesalahan: ' . htmlspecialchars($e->getMessage()));
}
