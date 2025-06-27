<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireLogin();

header("Access-Control-Allow-Origin: http://192.168.100.101:3000");
header("Access-Control-Allow-Credentials: true");
header('Content-Type: application/json');

try {
    $stmt = $pdo->query("SELECT * FROM global_notifications ORDER BY created_at DESC LIMIT 1");
    $notification = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'notification' => $notification
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'db_error']);
}
