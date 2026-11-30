<?php
/**
 * BookRescue — Tandai Notifikasi Dibaca (AJAX endpoint)
 */
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: application/json; charset=utf-8');

$userId = $_SESSION['user_id'] ?? 1;
$id     = $_POST['id'] ?? null;

if (!$id) {
    echo json_encode(['success' => false, 'error' => 'ID not provided']);
    exit;
}

try {
    if ($id === 'all') {
        $st = db()->prepare('UPDATE notifikasi SET dibaca = 1 WHERE user_id = ?');
        $st->execute([$userId]);
    } else {
        $st = db()->prepare('UPDATE notifikasi SET dibaca = 1 WHERE id = ? AND user_id = ?');
        $st->execute([(int)$id, $userId]);
    }
    echo json_encode(['success' => true]);
} catch (\Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
