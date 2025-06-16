<?php
// ✅ استدعاء الصفحة الرئيسية (auth_api.php) لتوريث الإعدادات والدوال
require_once "../includes/auth.php";

// ✅ التحقق من تسجيل الدخول
requireLogin();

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
