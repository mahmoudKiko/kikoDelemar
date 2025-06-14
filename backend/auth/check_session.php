<?php
// 🔐 حماية الجلسة
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
ini_set('session.use_strict_mode', 1);
session_start();

// 🔐 إعداد ترويسات CORS بشكل آمن
$allowedOrigin = 'http://localhost:3000'; // غيّره إذا كنت تستخدم نطاقاً مختلفاً
header("Access-Control-Allow-Origin: $allowedOrigin");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Content-Type: application/json; charset=utf-8");

// ✅ دعم preflight لطلبات OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// 🔐 منع الوصول غير الآمن في بيئة الإنتاج
if (empty($_SERVER['HTTPS']) && $_SERVER['HTTP_HOST'] !== 'localhost') {
    http_response_code(403);
    echo json_encode(['error' => 'الاتصال غير آمن.']);
    exit;
}

// ✅ إخفاء الأخطاء من الشاشة وتسجيلها في ملف مخصص
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/session_check_error.txt');
error_reporting(E_ALL);

// ✅ التحقق من الجلسة
if (isset($_SESSION['user'])) {
    // إعادة فقط المعلومات اللازمة
    echo json_encode([
        'loggedIn' => true,
        'user' => [
            'id' => $_SESSION['user']['id'] ?? null,
            'username' => $_SESSION['user']['username'] ?? '',
            'role' => $_SESSION['user']['role'] ?? '',
            'section' => $_SESSION['user']['section'] ?? null
        ]
    ]);
} else {
    echo json_encode([
        'loggedIn' => false
    ]);
}
