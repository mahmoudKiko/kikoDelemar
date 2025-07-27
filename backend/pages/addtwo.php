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
$username = $_SESSION['user']['username'] ?? 'unknown';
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

    // ✅ إدخال السجل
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

    $lastId = $pdo->lastInsertId();

    // ✅ جلب بيانات السجل الجديد
    $stmt = $pdo->prepare("SELECT * FROM records WHERE id = ?");
    $stmt->execute([$lastId]);
    $newRecord = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$newRecord) {
        http_response_code(500);
        echo json_encode(["error_key" => "error.fetch_new_record_failed"]);
        exit;
    }

    // ✅ نفس تنسيق list.php
    $imageUrl = $newRecord['image'] ? "uploads/images/" . $newRecord['image'] : null;
    $excelUrl = $newRecord['excel_file'] ? "uploads/excel/" . $newRecord['excel_file'] : null;
    $pdfUrl   = $newRecord['pdf_file'] ? "uploads/pdf/" . $newRecord['pdf_file'] : null;

    $formattedRecord = [
        "id" => $newRecord['id'],
        "title" => $newRecord['title'],
        "description" => $newRecord['description'],
        "comment" => $newRecord['comment'] ?? '',
        "status" => $newRecord['status'],
        "section" => $newRecord['section'],
        "target_section" => $newRecord['target_section'],
        "created_by" => $username,
        "updated_by" => $username,
        "created_at" => $newRecord['created_at'],
        "updated_at" => $newRecord['updated_at'],
        "image_url" => $imageUrl,
        "excel_url" => $excelUrl,
        "pdf_url" => $pdfUrl,
        "can_edit" => true,
        "can_delete" => true
    ];

    // ✅ إشعار WebSocket مع السجل الجديد
    require_once "../includes/websocket.php";
    notifyWebSocket([
        "type" => "add",
        "record" => $formattedRecord,
        "origin_section" => $section,
        "target_section" => $targetSection
    ]);

    http_response_code(201);
    echo json_encode([
        "message_key" => "record.add_success",
        "record" => $formattedRecord
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(405);
echo json_encode(["error_key" => "error.Method_Not_Allowed"]);
exit;
