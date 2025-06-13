<?php
require_once "../includes/auth.php";
require_once "../includes/db.php";

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");



header("Content-Type: application/json");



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


// التحقق من تسجيل الدخول
requireLogin();

$section = $_GET['section'] ?? '';
$cleanSection = str_replace('_admin', '', $section);

if (!checkPermission($section)) {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "ليس لديك صلاحية"]);
    exit;
}

$role = $_SESSION['user']['role'];
$userId = $_SESSION['user']['id'];

$search = $_GET['search'] ?? '';
$time_filter = $_GET['time_filter'] ?? 'all';

// فلترة التاريخ
$dateCondition = "";
switch ($time_filter) {
    case 'day':
        $dateCondition = "AND DATE(r.created_at) = CURDATE()";
        break;
    case 'week':
        $dateCondition = "AND YEARWEEK(r.created_at, 1) = YEARWEEK(CURDATE(), 1)";
        break;
    case 'month':
        $dateCondition = "AND MONTH(r.created_at) = MONTH(CURDATE()) AND YEAR(r.created_at) = YEAR(CURDATE())";
        break;
}

// بناء الاستعلام
$params = [':section' => $cleanSection];
$whereClause = "(r.section = :section OR r.target_section = :section)";

if ($search) {
    $whereClause .= " AND (r.title LIKE :search OR r.description LIKE :search OR r.comment LIKE :search)";
    $params[':search'] = "%$search%";
}

$query = "
    SELECT r.*, 
           u_create.username AS created_by_username, 
           u_update.username AS updated_by_username
    FROM records r
    LEFT JOIN users u_create ON r.created_by = u_create.id
    LEFT JOIN users u_update ON r.updated_by = u_update.id
    WHERE $whereClause
    $dateCondition
    ORDER BY r.created_at DESC
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$records = $stmt->fetchAll();

// دوال التحقق من الصلاحيات
function canEditRecord($record, $role, $section, $userId) {
    $cleanSection = str_replace('_admin', '', $section);

    if ($role === 'admin' || substr($role, -6) === '_admin') {
        return true;
    }

    if ($role === $cleanSection) {
        return $record['section'] === $cleanSection && $record['created_by'] == $userId;
    }

    return false;
}

function canDeleteRecord($role, $section) {
    return $role === 'admin' || $role === $section . '_admin';
}
$baseURL = "http://localhost/delemar2/backend/pages/";

// تجهيز النتائج بصيغة JSON
$imageDir = "uploads/images/";
$excelDir = "uploads/excel/";
$pdfDir   = "uploads/pdf/";

$data = [];

foreach ($records as $rec) {
    $data[] = [
        "id" => $rec['id'],
        "title" => $rec['title'],
        "description" => $rec['description'],
        "comment" => $rec['comment'],
        "status" => $rec['status'],
        "section" => $rec['section'],
        "target_section" => $rec['target_section'],
        "created_by" => $rec['created_by_username'] ?? 'غير معروف',
        "updated_by" => $rec['updated_by_username'] ?? 'غير معروف',
        "created_at" => $rec['created_at'],
        "updated_at" => $rec['updated_at'],
        "image_url" => $rec['image'] ? $imageDir . $rec['image'] : null,
        "excel_url" => $rec['excel_file'] ? $excelDir . $rec['excel_file'] : null,
        "pdf_url" => $rec['pdf_file'] ? $pdfDir . $rec['pdf_file'] : null,
        "can_edit" => canEditRecord($rec, $role, $section, $userId),
        "can_delete" => canDeleteRecord($role, $section),
    ];
}

echo json_encode([
    "status" => "success",
    "count" => count($data),
    "records" => $data
]);
