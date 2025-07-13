<?php
require_once "../includes/auth.php";
requireLogin();

require_once "../includes/db.php";

header("Content-Type: application/json");

// ✅ استقبال المعطيات
$section = $_GET['section'] ?? '';
$cleanSection = str_replace('_admin', '', $section);

// ✅ التحقق من الصلاحية
if (!checkPermission($section)) {
    echo json_encode([
        'success' => false,
        'error_key' => 'error.no_permission_section'
    ]);
    exit;
}

$role = $_SESSION['user']['role'];
$userId = $_SESSION['user']['id'];
$canEdit = ($role === 'admin' || $role === $section . '_admin' || $role === $section);

if (!$canEdit) {
    http_response_code(403);
    echo json_encode(["error_key" => "error.no_add_permission"]);
    exit;
}

// ✅ مسارات الرفع
$imageDir = __DIR__ . "/uploads/images/";
$excelDir = __DIR__ . "/uploads/excel/";
$pdfDir   = __DIR__ . "/uploads/pdf/";

// ✅ إنشاء المجلدات إن لم تكن موجودة
if (!is_dir($imageDir)) mkdir($imageDir, 0777, true);
if (!is_dir($excelDir)) mkdir($excelDir, 0777, true);
if (!is_dir($pdfDir))   mkdir($pdfDir, 0777, true);

// ✅ دالة رفع الملفات
function uploadFile($fileInputName, $allowedTypes, $uploadDir)
{
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) return null;

    $fileTmp = $_FILES[$fileInputName]['tmp_name'];
    $fileName = basename($_FILES[$fileInputName]['name']);
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    if (!in_array($fileExt, $allowedTypes)) return null;

    $newFileName = uniqid() . '.' . $fileExt;
    $dest = $uploadDir . $newFileName;

    return move_uploaded_file($fileTmp, $dest) ? $newFileName : null;
}

// ✅ قراءة كل الصلاحيات الإدارية عدا صاحب الجلسة
$stmtRoles = $pdo->prepare("SELECT DISTINCT role FROM users WHERE role LIKE '%admin%'");
$stmtRoles->execute();
$allAdminRoles = $stmtRoles->fetchAll(PDO::FETCH_COLUMN);
$filteredRoles = array_filter($allAdminRoles, fn($r) => $r !== $role);

// ✅ إضافة السجل
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title         = $_POST['title'] ?? '';
    $description   = $_POST['description'] ?? '';
    $status        = ($role === 'admin' || $role === $section . '_admin') ? ($_POST['status'] ?? 'تحت الدراسة') : 'تحت الدراسة';
    $targetSection = ($role === 'admin' || $role === $section . '_admin') ? ($_POST['target_section'] ?? '') : '';

    if (empty($title)) {
        http_response_code(400);
        echo json_encode(["error_key" => "error.title_required"]);
        exit;
    }

    $imageFile = uploadFile('image', ['jpg', 'jpeg', 'png', 'gif'], $imageDir);
    $excelFile = uploadFile('excel_file', ['xls', 'xlsx'], $excelDir);
    $pdfFile   = uploadFile('pdf_file', ['pdf'], $pdfDir);

    $stmt = $pdo->prepare("INSERT INTO records (
        section, title, description, status, created_by, updated_by, 
        created_at, updated_at, image, excel_file, pdf_file, target_section
    ) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW(), ?, ?, ?, ?)");

    $stmt->execute([
        $cleanSection,
        $title,
        $description,
        $status,
        $userId,
        $userId,
        $imageFile,
        $excelFile,
        $pdfFile,
        $targetSection
    ]);


    // ✅ إشعار WebSocket بعد نجاح الإضافة
     require_once "../includes/websocket.php";
    notifyWebSocket([
        "type" => "update",
        "section" => $section
    ]); 



/*     require_once "../includes/notify.php";

$section = $_POST['section'] ?? ''; // القسم المنشئ
$targetSection = $_POST['target_section'] ?? ''; // القسم المستهدف

notifyWebSocket([
  "type" => "update",
  "table" => "records",
  "section" => $section,
  "target_section" => $targetSection
]);
 */

    http_response_code(201);
    echo json_encode(["message_key" => "record.add_success"]);
    exit;
}

http_response_code(405);
echo json_encode(["error_key" => "error.Method_Not_Allowed"]);
exit;
