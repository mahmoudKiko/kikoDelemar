<?php
require_once "../includes/db.php";
session_start();

/* // إعداد رؤوس الاستجابة
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
 */






ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header("Access-Control-Allow-Origin: http://localhost:3000");
    header("Access-Control-Allow-Credentials: true");
    header("Access-Control-Allow-Headers: Content-Type");
    header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
    http_response_code(200);
    exit();
}

header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json");



header("Access-Control-Allow-Headers: Content-Type, Authorization");

// استجابة طلب preflight إذا كان نوعه OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}



// السماح فقط بطريقة POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'الطريقة غير مسموحة.']);
    exit;
}

// صلاحية الوصول
$allowedRoles = ['admin', 'production_admin', 'inventory_admin', 'purchases_admin', 'sales_admin', 'accounting_admin', 'hr_admin'];

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], $allowedRoles)) {
    http_response_code(403);
    echo json_encode(['error' => 'ليس لديك صلاحية لإنشاء مستخدم.']);
    exit;
}

$currentRole = $_SESSION['user']['role'];
$currentSection = $_SESSION['user']['section'] ?? null;

// استقبال البيانات بصيغة JSON
$data = json_decode(file_get_contents("php://input"), true);

$username = trim($data['username'] ?? '');
$password = $data['password'] ?? '';
$role = $data['role'] ?? '';
$section = $data['section'] ?? null;

// التحقق من الحقول
if (empty($username) || empty($password) || empty($role)) {
    http_response_code(400);
    echo json_encode(['error' => 'يرجى تعبئة جميع الحقول المطلوبة.']);
    exit;
}

// التحقق من تكرار اسم المستخدم
$stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
$stmt->execute([$username]);
if ($stmt->fetch()) {
    http_response_code(409);
    echo json_encode(['error' => 'اسم المستخدم موجود مسبقاً.']);
    exit;
}

// إذا لم يكن admin، تأكد من أن الدور يتبع لقسمه فقط
if ($currentRole !== 'admin') {
    $expectedRole = str_replace('_admin', '', $currentRole);
    if ($role !== $expectedRole) {
        http_response_code(403);
        echo json_encode(['error' => 'لا يمكنك إنشاء مستخدم بهذا الدور.']);
        exit;
    }
    $section = $expectedRole; // فرض القسم
}

// إنشاء الحساب
$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO users (username, password, role, section) VALUES (?, ?, ?, ?)");
$stmt->execute([$username, $hash, $role, $section]);

echo json_encode(['message' => 'تم إنشاء الحساب بنجاح.']);
