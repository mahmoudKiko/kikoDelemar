<?php
require_once "../includes/auth.php"; // ✅ يرث: الجلسة + CORS + HTTPS + Content-Type + db

// 🔐 تخصيص ملف تسجيل الأخطاء لهذه الصفحة فقط (اختياري)
ini_set('error_log', __DIR__ . '/../logs/create_user_error.txt');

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

// ✅ استقبال البيانات
$data = json_decode(file_get_contents("php://input"), true);
$username = trim($data['username'] ?? '');
$password = $data['password'] ?? '';
$role = $data['role'] ?? '';
$section = $data['section'] ?? null;

// ✅ التحقق من الحقول المطلوبة
if (empty($username) || empty($password) || empty($role)) {
    http_response_code(400);
    echo json_encode(['error' => 'يرجى تعبئة جميع الحقول المطلوبة.']);
    exit;
}

// ✅ التحقق من اسم المستخدم
if (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
    http_response_code(400);
    echo json_encode(['error' => 'اسم المستخدم يجب أن يحتوي على حروف وأرقام فقط وطوله من 3 إلى 20 حرف.']);
    exit;
}

// ✅ التحقق من قوة كلمة المرور
if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['error' => 'كلمة المرور يجب أن تكون 6 أحرف على الأقل.']);
    exit;
}

// ✅ التحقق من تكرار اسم المستخدم
$stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
$stmt->execute([$username]);
if ($stmt->fetch()) {
    http_response_code(409);
    echo json_encode(['error' => 'اسم المستخدم موجود مسبقاً.']);
    exit;
}

// ✅ إذا لم يكن Admin، فرض الدور على قسمه فقط
if ($currentRole !== 'admin') {
    $expectedRole = str_replace('_admin', '', $currentRole);
    if ($role !== $expectedRole) {
        http_response_code(403);
        echo json_encode(['error' => 'لا يمكنك إنشاء مستخدم بهذا الدور.']);
        exit;
    }
    $section = $expectedRole;
}

// ✅ إنشاء المستخدم الجديد
$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO users (username, password, role, section) VALUES (?, ?, ?, ?)");
$stmt->execute([$username, $hash, $role, $section]);

echo json_encode(['message' => 'تم إنشاء الحساب بنجاح.']);
