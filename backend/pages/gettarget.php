<?php
require_once "../includes/auth.php";
requireLogin();

require_once "../includes/db.php";

$currentRole = $_SESSION['user']['role'];

header('Content-Type: application/json; charset=utf-8');

try {
    $stmt = $pdo->prepare("SELECT DISTINCT role FROM users WHERE role LIKE ?");
    $stmt->execute(['%admin%']);
    $allRoles = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $filtered = array_filter($allRoles, fn($r) => $r !== $currentRole);

    echo json_encode([
        'roles' => array_values($filtered),
        'messageKey' => 'roles.fetched_successfully' // مفتاح الترجمة
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'errorKey' => 'roles.fetch_error'
    ]);
}
