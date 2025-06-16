<?php
// ✅ تحميل الإعدادات المشتركة والجلسة والتحقق
require_once "../includes/auth.php";
requireLogin(); // يتأكد من الجلسة ويمنع الوصول غير المصرح به
require_once "../includes/db.php";

// ✅ تنظيف واستقبال المتغيرات
$section = preg_replace('/[^a-zA-Z0-9_]/', '', $_GET['section'] ?? '');
$cleanSection = str_replace('_admin', '', $section);
$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'رقم السجل غير صالح']);
    exit;
}

// ✅ التحقق من الصلاحية العامة
if (!checkPermission($section)) {
    http_response_code(403);
    echo json_encode(['error' => 'ليس لديك صلاحية للوصول إلى هذا القسم.']);
    exit;
}

$role = $_SESSION['user']['role'];
$userId = $_SESSION['user']['id'];
$canEdit = in_array($role, ['admin', $section . '_admin', $section], true);
if (!$canEdit) {
    http_response_code(403);
    echo json_encode(['error' => 'ليس لديك صلاحية لتعديل السجلات.']);
    exit;
}

// ✅ التحقق من السجل
$stmtOld = $pdo->prepare("SELECT * FROM records WHERE id = ? AND (section = ? OR target_section = ?)");
$stmtOld->execute([$id, $cleanSection, $cleanSection]);
$old = $stmtOld->fetch(PDO::FETCH_ASSOC);
if (!$old) {
    http_response_code(404);
    echo json_encode(['error' => 'السجل غير موجود أو لا تملك صلاحية الوصول إليه.']);
    exit;
}

// ✅ تجهيز مجلدات الرفع
$uploadBase = realpath(__DIR__ . "/uploads") ?: __DIR__ . "/uploads";
$dirs = ['images', 'excel', 'pdf'];
foreach ($dirs as $d) {
    if (!is_dir("$uploadBase/$d")) mkdir("$uploadBase/$d", 0755, true);
}

// ✅ دالة رفع الملفات
function uploadFile($input, $types, $dir) {
    if (!isset($_FILES[$input]) || $_FILES[$input]['error'] !== UPLOAD_ERR_OK) return null;
    $ext = strtolower(pathinfo($_FILES[$input]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $types)) return null;
    $safe = bin2hex(random_bytes(8)) . '.' . $ext;
    return move_uploaded_file($_FILES[$input]['tmp_name'], "$dir/$safe") ? $safe : null;
}

// ✅ جلب السجل - GET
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

// ✅ تحديث السجل - POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = htmlspecialchars(trim($_POST['title'] ?? ''));
    $description = htmlspecialchars(trim($_POST['description'] ?? ''));
    $status = $old['status'];
    $targetSection = $old['target_section'];
    $comment = $old['comment'];

    // صلاحية تعديل بعض الحقول
    if ($role === 'admin' || $role === $section . '_admin') {
        $status = $_POST['status'] ?? $status;
        $targetSection = $_POST['target_section'] ?? $targetSection;
        $comment = $_POST['comment'] ?? $comment;
    }

    $image = uploadFile('image', ['jpg', 'jpeg', 'png', 'gif'], "$uploadBase/images") ?? $old['image'];
    $excel = uploadFile('excel_file', ['xls', 'xlsx'], "$uploadBase/excel") ?? $old['excel_file'];
    $pdf = uploadFile('pdf_file', ['pdf'], "$uploadBase/pdf") ?? $old['pdf_file'];

    $stmt = $pdo->prepare("
        UPDATE records 
        SET title = ?, description = ?, status = ?, updated_by = ?, updated_at = NOW(), 
            image = ?, excel_file = ?, pdf_file = ?, target_section = ?, comment = ? 
        WHERE id = ?
    ");
    $success = $stmt->execute([
        $title, $description, $status, $userId,
        $image, $excel, $pdf, $targetSection, $comment, $id
    ]);

    echo json_encode([
        'success' => $success,
        'message' => $success ? 'تم تحديث السجل بنجاح' : 'حدث خطأ أثناء التحديث'
    ]);
    exit;
}

// ✅ إذا كانت الطريقة غير مدعومة
http_response_code(405);
echo json_encode(['error' => 'طريقة الطلب غير مدعومة']);
