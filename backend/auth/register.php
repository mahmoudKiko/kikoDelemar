<?php
// 🔒 إعداد الجلسة بشكل آمن
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
ini_set('session.use_strict_mode', 1);
session_start();

// 🔐 إخفاء الأخطاء عن الواجهة وتسجيلها
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/create_user_error.txt');
error_reporting(E_ALL);

// 🔐 إعداد رؤوس CORS بشكل صارم
$allowedOrigin = 'http://localhost:3000';
header("Access-Control-Allow-Origin: $allowedOrigin");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json; charset=utf-8");

// 🔁 استجابة لطلب preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// 🔐 إجبار الاتصال الآمن في الإنتاج
if (empty($_SERVER['HTTPS']) && $_SERVER['HTTP_HOST'] !== 'localhost') {
    http_response_code(403);
    echo json_encode(['error' => 'الاتصال غير آمن. استخدم HTTPS.']);
    exit;
}

// 📦 تحميل الاتصال بقاعدة البيانات
require_once "../includes/db.php";

// 🔐 السماح فقط بطريقة POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'الطريقة غير مسموحة.']);
    exit;
}

// 🔐 صلاحيات الوصول
$allowedRoles = [
    'admin',
    'production_admin',
    'inventory_admin',
    'purchases_admin',
    'sales_admin',
    'accounting_admin',
    'hr_admin'
];

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], $allowedRoles)) {
    http_response_code(403);
    echo json_encode(['error' => 'ليس لديك صلاحية لإنشاء مستخدم.']);
    exit;
}

$currentRole = $_SESSION['user']['role'];
$currentSection = $_SESSION['user']['section'] ?? null;

// ✅ استقبال بيانات JSON والتحقق منها
$data = json_decode(file_get_contents("php://input"), true);
$username = trim($data['username'] ?? '');
$password = $data['password'] ?? '';
$role = $data['role'] ?? '';
$section = $data['section'] ?? null;

if (empty($username) || empty($password) || empty($role)) {
    http_response_code(400);
    echo json_encode(['error' => 'يرجى تعبئة جميع الحقول المطلوبة.']);
    exit;
}

// 🛡️ التحقق من صحة اسم المستخدم (حروف وأرقام فقط)
if (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
    http_response_code(400);
    echo json_encode(['error' => 'اسم المستخدم يجب أن يحتوي على حروف وأرقام فقط وطوله من 3 إلى 20 حرف.']);
    exit;
}

// 🛡️ التحقق من قوة كلمة المرور
if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['error' => 'كلمة المرور يجب أن تكون 6 أحرف على الأقل.']);
    exit;
}

// 🔍 التحقق من أن اسم المستخدم غير مكرر
$stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
$stmt->execute([$username]);
if ($stmt->fetch()) {
    http_response_code(409);
    echo json_encode(['error' => 'اسم المستخدم موجود مسبقاً.']);
    exit;
}

// 🔐 القيود بناءً على الدور
if ($currentRole !== 'admin') {
    $expectedRole = str_replace('_admin', '', $currentRole);
    if ($role !== $expectedRole) {
        http_response_code(403);
        echo json_encode(['error' => 'لا يمكنك إنشاء مستخدم بهذا الدور.']);
        exit;
    }
    $section = $expectedRole;
}

// 🔐 تخزين المستخدم الجديد
$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO users (username, password, role, section) VALUES (?, ?, ?, ?)");
$stmt->execute([$username, $hash, $role, $section]);

echo json_encode(['message' => 'تم إنشاء الحساب بنجاح.']);
