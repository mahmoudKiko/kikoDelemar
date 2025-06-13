<?php
session_start();

/* header("Access-Control-Allow-Origin: localhost:3000"); // نفس IP الخاص بـ Nuxt
 header("Access-Control-Allow-Origin: http://192.168.2.56:3000"); // نفس IP الخاص بـ Nuxt
 header("Access-Control-Allow-Credentials: true");

header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json");


// معالجة طلب preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
} */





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



require_once "../includes/db.php";

// التأكد من أن الطلب من نوع POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['error' => 'الطريقة غير مسموحة.']);
    exit;
}

// استقبال البيانات كـ JSON
$data = json_decode(file_get_contents("php://input"), true);

$username = trim($data['username'] ?? '');
$password = $data['password'] ?? '';

if (empty($username) || empty($password)) {
    http_response_code(400); // Bad Request
    echo json_encode(['error' => 'يرجى إدخال اسم المستخدم وكلمة المرور.']);
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

if ($user && password_verify($password, $user['password'])) {
    unset($user['password']);

    $_SESSION['user'] = $user;
    $_SESSION['role'] = $user['role'];
    $_SESSION['username'] = $user['username'];

    echo json_encode([
        'message' => 'تم تسجيل الدخول بنجاح.',
        'user' => $user
    ]);
} else {
    http_response_code(401); // Unauthorized
    echo json_encode(['error' => 'اسم المستخدم أو كلمة المرور غير صحيحة.']);
}