<?php
require_once "../includes/auth.php";

// ✅ التحقق من تسجيل الدخول
requireLogin();

// ✅ استقبال المعطيات من الرابط
$section = $_GET['section'] ?? '';
$search = $_GET['search'] ?? '';
$time_filter = $_GET['time_filter'] ?? 'all';
$status = $_GET['status'] ?? '';

$cleanSection = str_replace('_admin', '', $section);

// ✅ التحقق من الصلاحية
if (!checkPermission($section)) {
    http_response_code(403);
    echo json_encode([
        "status" => "error",
        "message" => "unauthorized"
    ]);
    exit;
}

// ✅ معلومات الجلسة
$role = $_SESSION['user']['role'];
$userId = $_SESSION['user']['id'];

// ✅ بناء شرط التاريخ
$dateCondition = "";
switch ($time_filter) {
    case 'day':
        $dateCondition = "AND DATE(r.created_at) = CURDATE()";
        break;
    case 'week':
        $dateCondition = "AND r.created_at >= DATE_SUB(CURDATE(), INTERVAL (WEEKDAY(CURDATE()) + 2) % 7 DAY)";
        break;
    case 'month':
        $dateCondition = "AND MONTH(r.created_at) = MONTH(CURDATE()) AND YEAR(r.created_at) = YEAR(CURDATE())";
        break;
}

// ✅ تحضير شروط البحث
$params = [':section' => $cleanSection];
$whereClause = "(r.section = :section OR r.target_section = :section)";

if ($search) {
    $whereClause .= " AND (r.title LIKE :search OR r.description LIKE :search OR r.comment LIKE :search)";
    $params[':search'] = "%$search%";
}

if ($status !== '') {
    $whereClause .= " AND r.status = :status";
    $params[':status'] = $status;
}

// ✅ تنفيذ الاستعلام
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

// ✅ صلاحيات التعديل
function canEditRecord($record, $role, $section, $userId)
{
    $cleanSection = str_replace('_admin', '', $section);
    if ($role === 'admin' || substr($role, -6) === '_admin') {
        return true;
    }
    if ($role === $cleanSection) {
        return $record['section'] === $cleanSection && $record['created_by'] == $userId;
    }
    return false;
}

// ✅ صلاحيات الحذف
function canDeleteRecord($role, $section)
{
    return $role === 'admin' || $role === $section . '_admin';
}

// ✅ روابط الملفات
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
        "created_by" => $rec['created_by_username'] ?? 'unknown',
        "updated_by" => $rec['updated_by_username'] ?? 'unknown',
        "created_at" => $rec['created_at'],
        "updated_at" => $rec['updated_at'],
        "image_url" => $rec['image'] ? $imageDir . $rec['image'] : null,
        "excel_url" => $rec['excel_file'] ? $excelDir . $rec['excel_file'] : null,
        "pdf_url" => $rec['pdf_file'] ? $pdfDir . $rec['pdf_file'] : null,
        "can_edit" => canEditRecord($rec, $role, $section, $userId),
        "can_delete" => canDeleteRecord($role, $section),
    ];
}

// ✅ الإخراج النهائي
echo json_encode([
    "status" => "success",
    "count" => count($data),
    "records" => $data
], JSON_UNESCAPED_UNICODE);
