<?php
session_start();
require __DIR__ . '/koneksi.php';

header('Content-Type: application/json');

$forumId = isset($_GET['forum_id']) ? (int)$_GET['forum_id'] : 1;
$lastId  = isset($_GET['last_id']) ? (int)$_GET['last_id'] : 0;
$userId  = $_SESSION['user_id'] ?? 1;

try {
    $stmt = $pdo->prepare('
        SELECT fp.*, u.nama as sender_name, u.avatar_class
        FROM forum_pesan fp
        JOIN users u ON fp.user_id = u.id
        WHERE fp.forum_id = ? AND fp.id > ?
        ORDER BY fp.dibuat_pada ASC
    ');
    $stmt->execute([$forumId, $lastId]);
    $messages = $stmt->fetchAll();

    $result = [];
    foreach ($messages as $m) {
        $result[] = [
            'id' => (int)$m['id'],
            'user_id' => (int)$m['user_id'],
            'is_outgoing' => ((int)$m['user_id'] === (int)$userId),
            'sender_name' => $m['sender_name'],
            'avatar_class' => $m['avatar_class'],
            'pesan' => $m['pesan'],
            'time' => date('H:i', strtotime($m['dibuat_pada']))
        ];
    }

    echo json_encode(['success' => true, 'messages' => $result]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
