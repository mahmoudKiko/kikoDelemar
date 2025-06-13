<?php
require_once "../includes/auth.php"; // تأكد من أن هذه تعيد JSON عند الخطأ
requireLogin(); // يرجع 401 إذا لم يكن مسجلاً

header("Content-Type: application/json");

// السماح بطلبات CORS من Nuxt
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
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// معلومات المستخدم
$user = $_SESSION['user'];
$role = $user['role'];
$section = $user['section'] ?? null;

// الأقسام المسموحة
$sections = [
    'production' => 'قسم الإنتاج',
    'inventory' => 'قسم المخزون',
    'purchases' => 'قسم المشتريات',
    'sales' => 'قسم المبيعات',
    'accounting' => 'قسم المحاسبة',
    'hr' => 'قسم الموارد البشرية'
];

$links = [];

// تحديد الروابط حسب الدور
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

// ✅ رابط إنشاء حساب جديد لا يحتاج لقسم
if ($role === 'admin' || strpos($role, '_admin') !== false) {
    $links[] = [
        'label' => 'إنشاء حساب جديد',
        'url' => '/auth/register'
    ];
}

// إخراج البيانات
echo json_encode([
    'user' => [
        'username' => $user['username'],
        'role' => $role,
        'section' => $section
    ],
    'links' => $links
]);
