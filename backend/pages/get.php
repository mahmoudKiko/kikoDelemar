<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

$section = $_GET['section'] ?? '';
$id = $_GET['id'] ?? '';

if (!$section || !$id) {
    http_response_code(400);
    echo json_encode(['message' => 'Missing section or id']);
    exit;
}

// ✅ معلومات الجلسة
$role = $_SESSION['user']['role'];
$userId = $_SESSION['user']['id'];

// ✅ دالة الصلاحيات مثل صفحة الـ list
function canEditRecord($record, $role, $section, $userId)
{
    $cleanSection = str_replace('_admin', '', $section);

    // 🔹 الـ admin العام أو أي مشرف قسم
    if ($role === 'admin' || substr($role, -6) === '_admin') {
        return true;
    }

    // 🔹 الموظف العادي
    if ($role === $cleanSection) {
        return $record['section'] === $cleanSection && $record['created_by_id'] == $userId;
    }

    return false;
}


try {
    $stmt = $pdo->prepare("
        SELECT r.*, 
               u_create.id AS created_by_id,
               u_create.username AS created_by,
               u_update.username AS updated_by
        FROM records r
        LEFT JOIN users u_create ON r.created_by = u_create.id
        LEFT JOIN users u_update ON r.updated_by = u_update.id
        WHERE r.id = ? AND (r.section = ? OR r.target_section = ?)
    ");

    $stmt->execute([$id, $section, $section]);

    $record = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$record) {
        http_response_code(404);
        echo json_encode(['message' => 'Record not found']);
        exit;
    }

    // ✅ روابط الملفات
    $imageDir = "uploads/images/";
    $excelDir = "uploads/excel/";
    $pdfDir   = "uploads/pdf/";

    $record['image_url'] = !empty($record['image']) ? $imageDir . $record['image'] : null;
    $record['excel_url'] = !empty($record['excel_file']) ? $excelDir . $record['excel_file'] : null;
    $record['pdf_url']   = !empty($record['pdf_file']) ? $pdfDir . $record['pdf_file'] : null;

    unset($record['image'], $record['excel_file'], $record['pdf_file']);

    // ✅ إضافة الصلاحيات
    $record['can_edit'] = canEditRecord($record, $role, $section, $userId);
    //$canEdit = canEditRecord($record, $role, $section, $userId);


    // ✅ إخراج النتيجة
    echo json_encode(['record' => $record], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'message' => 'Failed to fetch record',
        'error' => $e->getMessage()
    ]);
}
