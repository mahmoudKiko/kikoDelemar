<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

$section = $_GET['section'] ?? '';
$id = $_GET['id'] ?? '';

if (!$section || !$id) {
    http_response_code(400);
    echo json_encode(['message' => 'Missing section or id']);
    exit;
}

try {
    // ✅ الاستعلام الصحيح من جدول records مع فلترة القسم
    $stmt = $pdo->prepare("SELECT * FROM `records` WHERE id = ? AND section = ?");
    $stmt->execute([$id, $section]);
    $record = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$record) {
        http_response_code(404);
        echo json_encode(['message' => 'Record not found']);
        exit;
    }

    echo json_encode(['record' => $record]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'message' => 'Failed to fetch record',
        'error' => $e->getMessage() // يمكنك إزالة هذا في الإنتاج
    ]);
}
