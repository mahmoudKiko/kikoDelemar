<?php
// auth_api.php — واجهة التوثيق الآمنة

// ✅ إعداد أمان الجلسة قبل البدء
ini_set('session.cookie_httponly', 1);                     // منع وصول JavaScript إلى الكوكيز
ini_set('session.use_strict_mode', 1);                    // رفض جلسات غير صالحة
ini_set('session.cookie_secure', isset($_SERVER['HTTPS'])); // تفعيل Secure فقط إذا HTTPS مستخدم

session_start();

// ✅ إعداد استجابة JSON
header("Content-Type: application/json; charset=utf-8");

// ✅ إعداد CORS للواجهة الأمامية (Nuxt.js مثلاً)
/* $allowedOrigin = "http://192.168.100.150:3000";
 */$allowedOrigin = "http://172.16.7.33:3000";
/* $allowedOrigin = "http://localhost:3000";
 */header("Access-Control-Allow-Origin: $allowedOrigin");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");

// ✅ استجابة للطلبات المسبقة (OPTIONS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once "db.php"; // اتصال آمن بقاعدة البيانات

/**
 * ✅ التحقق إذا كان المستخدم مسجل الدخول
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user']) && is_array($_SESSION['user']) && isset($_SESSION['user']['role']);
}

/**
 * ✅ التحقق من صلاحية المستخدم بناءً على القسم
 */
function checkPermission(string $section): bool {
    $role = $_SESSION['user']['role'] ?? null;
    $userSection = $_SESSION['user']['section'] ?? null;

    return match(true) {
        $role === 'admin',
        $role === $section . '_admin',
        $role === $section,
        $role === 'employee' && $userSection === $section => true,
        default => false
    };
}

/**
 * ✅ منع الوصول لغير المسجلين (دون redirect)
 */
function requireLogin(): void {
    if (!isLoggedIn()) {
        http_response_code(401); // Unauthorized
        echo json_encode(['error_key' => 'auth.login_required']);

        exit;
    }
}
