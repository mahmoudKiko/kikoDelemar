<?php
/* require_once "../includes/auth.php";
requireLogin();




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

$section = $_GET['section'] ?? '';
$cleanSection = str_replace('_admin', '', $section);

if (!checkPermission($section)) {
    http_response_code(403);
    echo json_encode(["error" => "ليس لديك صلاحية للوصول إلى هذا القسم."]);
    exit;
}

require_once "../includes/db.php"; */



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
    echo json_encode([
        'success' => false,
        'message' => 'ليس لديك صلاحية للوصول إلى هذا القسم.'
    ]);
    exit;
}

require_once "../includes/db.php";

$role = $_SESSION['user']['role'];
$userId = $_SESSION['user']['id'];
$canEdit = ($role === 'admin' || $role === $section.'_admin' || $role === $section);

if (!$canEdit) {
    http_response_code(403);
    echo json_encode(["error" => "ليس لديك صلاحية لإضافة سجلات."]);
    exit;
}

// إعداد مجلدات رفع الملفات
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

// جلب الأدوار المستهدفة
$stmtRoles = $pdo->prepare("SELECT DISTINCT role FROM users WHERE role LIKE '%admin%'");
$stmtRoles->execute();
$allAdminRoles = $stmtRoles->fetchAll(PDO::FETCH_COLUMN);
$filteredRoles = array_filter($allAdminRoles, function($r) use ($role) {
    return $r !== $role;
});

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $status = ($role === 'admin' || $role === $section.'_admin') ? ($_POST['status'] ?? 'تحت الدراسة') : 'تحت الدراسة';
    $targetSection = ($role === 'admin' || $role === $section.'_admin') ? ($_POST['target_section'] ?? '') : '';

    if (empty($title)) {
        http_response_code(400);
        echo json_encode(["error" => "العنوان مطلوب."]);
        exit;
    }

    $imageFile = uploadFile('image', ['jpg','jpeg','png','gif'], $imageDir);
    $excelFile = uploadFile('excel_file', ['xls','xlsx'], $excelDir);
    $pdfFile = uploadFile('pdf_file', ['pdf'], $pdfDir);

    $stmt = $pdo->prepare("INSERT INTO records (section, title, description, status, created_by, updated_by, created_at, updated_at, image, excel_file, pdf_file, target_section) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW(), ?, ?, ?, ?)");
    $stmt->execute([$cleanSection, $title, $description, $status, $userId, $userId, $imageFile, $excelFile, $pdfFile, $targetSection]);

    http_response_code(201);
    echo json_encode(["message" => "تمت الإضافة بنجاح."]);
    exit;
}

// في حال لم يكن الطلب POST
http_response_code(405);
echo json_encode(["error" => "الطريقة غير مدعومة. استخدم POST فقط."]);
exit;
