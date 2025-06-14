<?php
// ✅ حماية الجلسة
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Strict');
session_start();

// ✅ إخفاء الأخطاء من الواجهة وتسجيلها في ملف
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/php_error.log');
error_reporting(E_ALL);

// ✅ رؤوس الحماية العامة و CORS
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");

// ✅ الرد على طلب OPTIONS مباشرة
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// ✅ التحقق من تسجيل الدخول
require_once "../includes/auth.php";
requireLogin(); // يجب أن تُرجع 401 و JSON عند عدم تسجيل الدخول

// ✅ التحقق من صحة بيانات الجلسة
if (
    !isset($_SESSION['user']['username']) ||
    !isset($_SESSION['user']['role'])
) {
    http_response_code(401);
    echo json_encode(['error' => 'جلسة غير صالحة']);
    exit;
}

// ✅ بيانات المستخدم من الجلسة
$user = $_SESSION['user'];
$username = htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8');
$role = htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8');
$section = isset($user['section']) ? htmlspecialchars($user['section'], ENT_QUOTES, 'UTF-8') : null;

// ✅ تعريف الأقسام
$sections = [
    'production' => 'قسم الإنتاج',
    'inventory' => 'قسم المخزون',
    'purchases' => 'قسم المشتريات',
    'sales' => 'قسم المبيعات',
    'accounting' => 'قسم المحاسبة',
    'hr' => 'قسم الموارد البشرية'
];

// ✅ بناء قائمة الروابط حسب الصلاحية
$links = [];

if ($role === 'admin') {
    foreach ($sections as $key => $name) {
        $links[] = [
            'label' => $name,
            'section' => $key,
            'url' => "/sections/$key/list"
        ];
    }
} elseif (strpos($role, '_admin') !== false && isset($sections[$section])) {
    $links[] = [
        'label' => $sections[$section],
        'section' => $section,
        'url' => "/sections/$section/list"
    ];
} elseif (array_key_exists($role, $sections)) {
    $links[] = [
        'label' => $sections[$role],
        'section' => $role,
        'url' => "/sections/$role/list"
    ];
} elseif ($role === 'employee' && isset($sections[$section])) {
    $links[] = [
        'label' => $sections[$section],
        'section' => $section,
        'url' => "/sections/$section/list"
    ];
}

// ✅ صلاحية إنشاء حساب
if ($role === 'admin' || strpos($role, '_admin') !== false) {
    $links[] = [
        'label' => 'إنشاء حساب جديد',
        'url' => '/auth/register'
    ];
}

// ✅ إخراج JSON النهائي
echo json_encode([
    'user' => [
        'username' => $username,
        'role' => $role,
        'section' => $section
    ],
    'links' => $links
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
