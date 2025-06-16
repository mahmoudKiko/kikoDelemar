<?php
require_once "../includes/auth.php"; // ✅ توريث الحماية والجلسة وCORS

// ✅ تخصيص تسجيل الأخطاء لملف محدد (اختياري حسب الحاجة)
ini_set('error_log', __DIR__ . '/../logs/error_login.txt');

// ✅ التأكد من أن الطلب POST فقط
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

// ✅ حماية Brute Force
$ip = $_SERVER['REMOTE_ADDR'];
$login_log = __DIR__ . '/../logs/login_attempts.json';
$attempts = file_exists($login_log) ? json_decode(file_get_contents($login_log), true) : [];
$attempts = is_array($attempts) ? $attempts : [];

// تنظيف المحاولات القديمة
$now = time();
foreach ($attempts as $key => $attempt) {
    if ($now - $attempt['last_try'] > 300) {
        unset($attempts[$key]);
    }
}

// تحقق من عدد المحاولات لهذا IP
$attemptKey = md5($ip . $username);
if (isset($attempts[$attemptKey]) && $attempts[$attemptKey]['count'] >= 5) {
    http_response_code(429);
    echo json_encode(['error' => 'عدد المحاولات تجاوز الحد. الرجاء الانتظار 5 دقائق.']);
    exit;
}

// ✅ التحقق من المستخدم
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user && password_verify($password, $user['password'])) {
    session_regenerate_id(true);
    unset($user['password']);

    $_SESSION['user'] = $user;
    $_SESSION['role'] = $user['role'];
    $_SESSION['username'] = $user['username'];

    // إعادة تعيين المحاولات
    unset($attempts[$attemptKey]);
    file_put_contents($login_log, json_encode($attempts));

    echo json_encode([
        'message' => 'تم تسجيل الدخول بنجاح.',
        'user' => $user
    ]);
} else {
    // تسجيل المحاولة الفاشلة
    $attempts[$attemptKey] = [
        'count' => ($attempts[$attemptKey]['count'] ?? 0) + 1,
        'last_try' => $now
    ];
    file_put_contents($login_log, json_encode($attempts));

    http_response_code(401);
    echo json_encode(['error' => 'اسم المستخدم أو كلمة المرور غير صحيحة.']);
}
