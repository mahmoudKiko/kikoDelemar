<?php
require_once "../includes/auth.php";
requireLogin(); // ✅ تحقق من تسجيل الدخول

require_once "../includes/db.php";

$currentRole = $_SESSION['user']['role'];

try {
    $stmt = $pdo->prepare("SELECT DISTINCT role FROM users WHERE role LIKE ?");
    $stmt->execute(['%admin%']);
    $allRoles = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // حذف الدور الحالي
    $filtered = array_filter($allRoles, fn($r) => $r !== $currentRole);

    echo json_encode([
        'roles' => array_values($filtered)
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'فشل في جلب الأدوار.']);
}
