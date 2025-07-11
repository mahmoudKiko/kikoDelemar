<?php
require_once "../includes/auth.php"; // ✅ يرث: الجلسة + CORS + HTTPS + Content-Type + db

// 🔐 تخصيص ملف تسجيل الأخطاء لهذه الصفحة فقط (اختياري)
ini_set('error_log', __DIR__ . '/../logs/create_user_error.txt');

// 🔐 السماح فقط بطريقة POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error_key' => 'method_not_allowed']);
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
    echo json_encode(['error_key' => 'unauthorized_create_user']);
    exit;
}

$currentRole = $_SESSION['user']['role'];
$currentSection = $_SESSION['user']['section'] ?? null;

// ✅ استقبال البيانات
$data = json_decode(file_get_contents("php://input"), true);

// ✅ التحقق من اسم المستخدم الخام
$rawUsername = trim($data['username'] ?? '');
if (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $rawUsername)) {
    http_response_code(400);
    echo json_encode(['error_key' => 'invalid_username']);
    exit;
}

// 🚫 منع استخدام @ أو . في الإدخال الخام (اختياري أمني إضافي)
if (str_contains($rawUsername, '@') || str_contains($rawUsername, '.')) {
    http_response_code(400);
    echo json_encode(['error_key' => 'invalid_username_format']);
    exit;
}

// ✅ تحويل الاسم إلى بريد بنطاق delemar.com
$username = strtolower($rawUsername) . '@delemar.com';

// ✅ الحقول الأخرى
$password = $data['password'] ?? '';
$role = $data['role'] ?? '';
$section = $data['section'] ?? null;

// ✅ التحقق من الحقول المطلوبة
if (empty($username) || empty($password) || empty($role)) {
    http_response_code(400);
    echo json_encode(['error_key' => 'missing_fields']);
    exit;
}

// ✅ التحقق من قوة كلمة المرور
if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['error_key' => 'weak_password']);
    exit;
}

// ✅ التحقق من تكرار اسم المستخدم
$stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
$stmt->execute([$username]);
if ($stmt->fetch()) {
    http_response_code(409);
    echo json_encode(['error_key' => 'username_exists']);
    exit;
}

// ✅ إذا لم يكن Admin، فرض الدور على قسمه فقط
if ($currentRole !== 'admin') {
    $expectedRole = str_replace('_admin', '', $currentRole);
    if ($role !== $expectedRole) {
        http_response_code(403);
        echo json_encode(['error_key' => 'unauthorized_role']);
        exit;
    }
    $section = $expectedRole;
}

// ✅ إنشاء المستخدم الجديد
$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO users (username, password, role, section) VALUES (?, ?, ?, ?)");
$stmt->execute([$username, $hash, $role, $section]);

echo json_encode(['message_key' => 'user_created']);
