<?php
session_start();
require __DIR__ . '/koneksi.php';

header('Content-Type: application/json; charset=utf-8');

$userId = $_SESSION['user_id'] ?? 1;
$id = $_POST['id'] ?? null;

if (!$id) {
    echo json_encode(['success' => false, 'error' => 'ID not provided']);
    exit;
}

try {
    if ($id === 'all') {
        $stmt = $pdo->prepare('UPDATE notifikasi SET dibaca = 1 WHERE user_id = ?');
        $stmt->execute([$userId]);
    } else {
        $stmt = $pdo->prepare('UPDATE notifikasi SET dibaca = 1 WHERE id = ? AND user_id = ?');
        $stmt->execute([(int)$id, $userId]);
    }
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
