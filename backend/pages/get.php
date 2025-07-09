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


/* $stmt = $pdo->prepare("
    SELECT r.*, 
           u_create.username AS created_by,
           u_update.username AS updated_by
    FROM records r
    LEFT JOIN users u_create ON r.created_by = u_create.id
    LEFT JOIN users u_update ON r.updated_by = u_update.id
    WHERE r.id = ?
      AND (r.section = ? OR r.target_section = ?)
");
$stmt->execute([$id, $section, $section]);
 */

try {
    // ✅ جلب السجل مع أسماء منشئه ومعدله
    $stmt = $pdo->prepare("
        SELECT r.*, 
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



    // ✅ توليد روابط الملفات
    $imageDir = "uploads/images/";
    $excelDir = "uploads/excel/";
    $pdfDir   = "uploads/pdf/";

    $record['image_url'] = !empty($record['image']) ? $imageDir . $record['image'] : null;
    $record['excel_url'] = !empty($record['excel_file']) ? $excelDir . $record['excel_file'] : null;
    $record['pdf_url']   = !empty($record['pdf_file']) ? $pdfDir . $record['pdf_file'] : null;

    // ✅ حذف الحقول الأصلية لتفادي التكرار
    unset($record['image'], $record['excel_file'], $record['pdf_file']);

    // ✅ إرجاع النتيجة
    echo json_encode(['record' => $record], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'message' => 'Failed to fetch record',
        'error' => $e->getMessage()
    ]);
}
