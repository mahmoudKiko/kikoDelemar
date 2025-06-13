<?php
header('Content-Type: application/json; charset=utf-8');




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

require_once "../includes/auth.php";
requireLogin();

$section = $_GET['section'] ?? '';
$cleanSection = str_replace('_admin', '', $section);

if (!checkPermission($section)) {
    http_response_code(403);
    echo json_encode(['error' => 'ليس لديك صلاحية للوصول إلى هذا القسم.']);
    exit;
}

require_once "../includes/db.php";

$role = $_SESSION['user']['role'];
$userId = $_SESSION['user']['id'];

$canEdit = ($role === 'admin' || $role === $section.'_admin' || $role === $section);
if (!$canEdit) {
    http_response_code(403);
    echo json_encode(['error' => 'ليس لديك صلاحية لتعديل السجلات.']);
    exit;
}

$imageDir = __DIR__ . "/uploads/images/";
$excelDir = __DIR__ . "/uploads/excel/";
$pdfDir = __DIR__ . "/uploads/pdf/";

if (!is_dir($imageDir)) mkdir($imageDir, 0777, true);
if (!is_dir($excelDir)) mkdir($excelDir, 0777, true);
if (!is_dir($pdfDir)) mkdir($pdfDir, 0777, true);

function uploadFile($fileInputName, $allowedTypes, $uploadDir) {
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) return null;

    $fileTmp = $_FILES[$fileInputName]['tmp_name'];
    $fileName = basename($_FILES[$fileInputName]['name']);
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    if (!in_array($fileExt, $allowedTypes)) return null;

    $newFileName = uniqid() . '.' . $fileExt;
    $dest = $uploadDir . $newFileName;

    if (move_uploaded_file($fileTmp, $dest)) return $newFileName;
    return null;
}

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'رقم السجل غير صالح']);
    exit;
}

$stmtOld = $pdo->prepare("SELECT * FROM records WHERE id = ? AND (section = ? OR target_section = ?)");
$stmtOld->execute([$id, $cleanSection, $cleanSection]);
$old = $stmtOld->fetch(PDO::FETCH_ASSOC);

if (!$old) {
    http_response_code(404);
    echo json_encode(['error' => 'السجل غير موجود أو لا تملك صلاحية الوصول إليه.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // إرجاع بيانات السجل لملئ النموذج في الواجهة الأمامية
    echo json_encode([
        'id' => $old['id'],
        'title' => $old['title'],
        'description' => $old['description'],
        'status' => $old['status'],
        'comment' => $old['comment'],
        'image' => $old['image'] ? "/uploads/images/" . $old['image'] : null,
        'excel_file' => $old['excel_file'] ? "/uploads/excel/" . $old['excel_file'] : null,
        'pdf_file' => $old['pdf_file'] ? "/uploads/pdf/" . $old['pdf_file'] : null,
        'target_section' => $old['target_section'],
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // بيانات الإدخال (من form-data خاصة مع ملفات)
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';

    if ($role === 'admin' || $role === $section.'_admin') {
        $status = $_POST['status'] ?? $old['status'];
        $targetSection = $_POST['target_section'] ?? $old['target_section'];
        $comment = $_POST['comment'] ?? $old['comment'];
    } else {
        $status = $old['status'];
        $targetSection = $old['target_section'];
        $comment = $old['comment'];
    }

    $imageFile = uploadFile('image', ['jpg','jpeg','png','gif'], $imageDir) ?? $old['image'];
    $excelFile = uploadFile('excel_file', ['xls','xlsx'], $excelDir) ?? $old['excel_file'];
    $pdfFile = uploadFile('pdf_file', ['pdf'], $pdfDir) ?? $old['pdf_file'];

    $stmtUpdate = $pdo->prepare("UPDATE records SET title=?, description=?, status=?, updated_by=?, updated_at=NOW(), image=?, excel_file=?, pdf_file=?, target_section=?, comment=? WHERE id=?");
    $success = $stmtUpdate->execute([$title, $description, $status, $userId, $imageFile, $excelFile, $pdfFile, $targetSection, $comment, $id]);

    if ($success) {
        echo json_encode(['success' => true, 'message' => 'تم تحديث السجل بنجاح']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'حدث خطأ أثناء تحديث السجل']);
    }
    exit;
}

// إذا كان الطلب من نوع آخر غير GET أو POST
http_response_code(405);
echo json_encode(['error' => 'طريقة الطلب غير مدعومة']);
exit;
