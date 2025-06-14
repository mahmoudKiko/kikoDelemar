<?php
// 🔒 حماية الجلسة
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
ini_set('session.use_strict_mode', 1);
session_start();

// 🔒 حماية الأخطاء
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/fetch_roles_error.txt');
error_reporting(E_ALL);

// 🔐 رفض الاتصال غير الآمن في بيئة الإنتاج (عدا localhost)
if (empty($_SERVER['HTTPS']) && $_SERVER['HTTP_HOST'] !== 'localhost') {
    http_response_code(403);
    echo json_encode(['error' => 'الاتصال غير آمن.']);
    exit;
}

// ✅ CORS (يتم تعريفه قبل أي إخراج)
$allowedOrigin = "http://localhost:3000";
header("Access-Control-Allow-Origin: $allowedOrigin");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=utf-8");

// ✅ دعم preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ✅ التحقق من تسجيل الدخول
require_once "../includes/auth.php";
requireLogin(); // تفترض أن هذه الدالة تتحقق من الجلسة وتعيد 401 إذا لم يكن المستخدم مسجلاً

// ✅ جلب الأدوار مع تصفية دقيقة
require_once "../includes/db.php";

$currentRole = $_SESSION['user']['role'];

try {
    $stmt = $pdo->prepare("SELECT DISTINCT role FROM users WHERE role LIKE ?");
    $stmt->execute(['%admin%']);
    $allRoles = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // إزالة الدور الحالي من القائمة
    $filtered = array_filter($allRoles, fn($r) => $r !== $currentRole);

    echo json_encode([
        'roles' => array_values($filtered)
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'فشل في جلب الأدوار.']);
}
