<?php
// إعداد رؤوس الأمان
header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

// حماية الجلسة
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Strict');
session_start();

// إخفاء الأخطاء من الواجهة وتسجيلها في ملف آمن
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/php_error.log');
error_reporting(E_ALL);

// استجابة طلب OPTIONS (preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// ✅ التأكد من تسجيل الدخول
require_once "../includes/auth.php";
requireLogin(); // يفترض أن تفحص صلاحية $_SESSION['user'] وتخرج إذا غير مسجل

// ✅ تنظيف وتعقيم متغيرات GET
$section = preg_replace('/[^a-zA-Z0-9_]/', '', $_GET['section'] ?? '');
$cleanSection = str_replace('_admin', '', $section);

// ✅ فحص الصلاحية للوصول إلى القسم
if (!checkPermission($section)) {
    http_response_code(403);
    echo json_encode(['error' => 'ليس لديك صلاحية للوصول إلى هذا القسم.']);
    exit;
}

// ✅ تأكيد اتصال قاعدة البيانات
require_once "../includes/db.php";

// ✅ فحص صلاحية التعديل
$role = $_SESSION['user']['role'];
$userId = $_SESSION['user']['id'];
$canEdit = ($role === 'admin' || $role === $section . '_admin' || $role === $section);
if (!$canEdit) {
    http_response_code(403);
    echo json_encode(['error' => 'ليس لديك صلاحية لتعديل السجلات.']);
    exit;
}

// ✅ التحقق من مجلدات الرفع وتهيئتها
$baseUpload = realpath(__DIR__ . "/uploads") ?: __DIR__ . "/uploads";
$imageDir = $baseUpload . "/images/";
$excelDir = $baseUpload . "/excel/";
$pdfDir = $baseUpload . "/pdf/";
foreach ([$imageDir, $excelDir, $pdfDir] as $dir) {
    if (!is_dir($dir)) mkdir($dir, 0755, true);
}

// ✅ دالة رفع الملفات بشكل آمن
function uploadFile($input, $allowedTypes, $dir) {
    if (!isset($_FILES[$input]) || $_FILES[$input]['error'] !== UPLOAD_ERR_OK) return null;

    $tmp = $_FILES[$input]['tmp_name'];
    $ext = strtolower(pathinfo($_FILES[$input]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedTypes)) return null;

    $safeName = bin2hex(random_bytes(8)) . '.' . $ext;
    $path = $dir . $safeName;

    return move_uploaded_file($tmp, $path) ? $safeName : null;
}

// ✅ التأكد من صحة id
$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'رقم السجل غير صالح']);
    exit;
}

// ✅ جلب السجل والتحقق من التبعيات
$stmtOld = $pdo->prepare("SELECT * FROM records WHERE id = ? AND (section = ? OR target_section = ?)");
$stmtOld->execute([$id, $cleanSection, $cleanSection]);
$old = $stmtOld->fetch(PDO::FETCH_ASSOC);

if (!$old) {
    http_response_code(404);
    echo json_encode(['error' => 'السجل غير موجود أو لا تملك صلاحية الوصول إليه.']);
    exit;
}

// ✅ استرجاع السجل في حالة GET
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode([
        'id' => $old['id'],
        'title' => $old['title'],
        'description' => $old['description'],
        'status' => $old['status'],
        'comment' => $old['comment'],
        'image' => $old['image'] ? "/uploads/images/{$old['image']}" : null,
        'excel_file' => $old['excel_file'] ? "/uploads/excel/{$old['excel_file']}" : null,
        'pdf_file' => $old['pdf_file'] ? "/uploads/pdf/{$old['pdf_file']}" : null,
        'target_section' => $old['target_section'],
    ]);
    exit;
}

// ✅ تعديل السجل في حالة POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = htmlspecialchars(trim($_POST['title'] ?? ''));
    $description = htmlspecialchars(trim($_POST['description'] ?? ''));

    // التحقق من الصلاحية في حالة تغيير الحالة أو القسم
    $status = $old['status'];
    $targetSection = $old['target_section'];
    $comment = $old['comment'];
    if ($role === 'admin' || $role === $section . '_admin') {
        $status = $_POST['status'] ?? $status;
        $targetSection = $_POST['target_section'] ?? $targetSection;
        $comment = $_POST['comment'] ?? $comment;
    }

    $imageFile = uploadFile('image', ['jpg', 'jpeg', 'png', 'gif'], $imageDir) ?? $old['image'];
    $excelFile = uploadFile('excel_file', ['xls', 'xlsx'], $excelDir) ?? $old['excel_file'];
    $pdfFile = uploadFile('pdf_file', ['pdf'], $pdfDir) ?? $old['pdf_file'];

    $stmtUpdate = $pdo->prepare("
        UPDATE records 
        SET title = ?, description = ?, status = ?, updated_by = ?, updated_at = NOW(), 
            image = ?, excel_file = ?, pdf_file = ?, target_section = ?, comment = ? 
        WHERE id = ?
    ");
    $success = $stmtUpdate->execute([
        $title, $description, $status, $userId, 
        $imageFile, $excelFile, $pdfFile, $targetSection, $comment, $id
    ]);

    echo json_encode([
        'success' => $success,
        'message' => $success ? 'تم تحديث السجل بنجاح' : 'حدث خطأ أثناء التحديث'
    ]);
    exit;
}

// طريقة غير مسموحة
http_response_code(405);
echo json_encode(['error' => 'طريقة الطلب غير مدعومة']);
exit;
