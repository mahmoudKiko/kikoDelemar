<?php
// 🔒 إعدادات جلسة آمنة
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
ini_set('session.use_strict_mode', 1);
session_start();

// ✅ إخفاء الأخطاء وتسجيلها
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error_login.txt');
error_reporting(E_ALL);

// ✅ إعداد CORS
$allowedOrigin = 'http://localhost:3000';
header("Access-Control-Allow-Origin: $allowedOrigin");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json; charset=utf-8");

// ✅ استجابة preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// ✅ إجبار HTTPS في بيئة الإنتاج
if (empty($_SERVER['HTTPS']) && $_SERVER['HTTP_HOST'] !== 'localhost') {
    http_response_code(403);
    echo json_encode(['error' => 'الاتصال غير آمن. الرجاء استخدام HTTPS.']);
    exit();
}

// ✅ تحميل قاعدة البيانات
require_once "../includes/db.php";

// ✅ التحقق من أن الطلب POST فقط
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'الطريقة غير مسموحة.']);
    exit;
}

// ✅ استقبال البيانات
$data = json_decode(file_get_contents("php://input"), true);
$username = trim($data['username'] ?? '');
$password = $data['password'] ?? '';

// ✅ التحقق من المدخلات
if (empty($username) || empty($password)) {
    http_response_code(400);
    echo json_encode(['error' => 'يرجى إدخال اسم المستخدم وكلمة المرور.']);
    exit;
}

// ✅ حماية Brute Force: تحديد محاولات الدخول
$ip = $_SERVER['REMOTE_ADDR'];
$login_log = __DIR__ . '/../logs/login_attempts.json';
$attempts = [];

if (file_exists($login_log)) {
    $attempts = json_decode(file_get_contents($login_log), true);
    $attempts = is_array($attempts) ? $attempts : [];
}

// تنظيف المحاولات القديمة
$now = time();
foreach ($attempts as $key => $attempt) {
    if ($now - $attempt['last_try'] > 300) { // 5 دقائق
        unset($attempts[$key]);
    }
}

// تحقق من عدد المحاولات لهذا IP
$attemptKey = md5($ip . $username);
if (isset($attempts[$attemptKey]) && $attempts[$attemptKey]['count'] >= 5) {
    http_response_code(429); // Too Many Requests
    echo json_encode(['error' => 'عدد المحاولات تجاوز الحد. الرجاء الانتظار 5 دقائق.']);
    exit;
}

// ✅ استعلام المستخدم
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user && password_verify($password, $user['password'])) {
    session_regenerate_id(true);
    unset($user['password']);

    $_SESSION['user'] = $user;
    $_SESSION['role'] = $user['role'];
    $_SESSION['username'] = $user['username'];

    // إعادة تعيين محاولات الدخول الناجحة
    unset($attempts[$attemptKey]);
    file_put_contents($login_log, json_encode($attempts));

    echo json_encode([
        'message' => 'تم تسجيل الدخول بنجاح.',
        'user' => $user
    ]);
} else {
    // تسجيل المحاولة الفاشلة
    if (!isset($attempts[$attemptKey])) {
        $attempts[$attemptKey] = ['count' => 1, 'last_try' => $now];
    } else {
        $attempts[$attemptKey]['count'] += 1;
        $attempts[$attemptKey]['last_try'] = $now;
    }
    file_put_contents($login_log, json_encode($attempts));

    http_response_code(401);
    echo json_encode(['error' => 'اسم المستخدم أو كلمة المرور غير صحيحة.']);
}
