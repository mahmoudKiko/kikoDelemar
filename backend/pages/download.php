<?php
require_once "../includes/auth.php";
requireLogin(); // تأكد من تسجيل الدخول

header('Content-Type: application/json');

$allowedDirs = ['pdf', 'images', 'excel'];
$type = $_GET['type'] ?? '';
$file = $_GET['file'] ?? '';

if (!in_array($type, $allowedDirs) || !preg_match('/^[a-z0-9]+\.(pdf|jpg|jpeg|png|gif|xls|xlsx)$/i', $file)) {
    http_response_code(400);
    echo json_encode(["success" => false, "message_key" => "error.invalid_request"]);
    exit;
}

$filePath = __DIR__ . "/uploads/$type/" . $file;

if (!file_exists($filePath)) {
    http_response_code(404);
    echo json_encode(["success" => false, "message_key" => "error.file_not_found"]);
    exit;
}

// تحديد نوع المحتوى
$mimeTypes = [
    'pdf' => 'application/pdf',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'xls' => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
];
$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
$contentType = $mimeTypes[$ext] ?? 'application/octet-stream';

// عرض الملف مباشرة (لا ترجمة لهذه الحالة)
header("Content-Type: $contentType");
header('Content-Disposition: inline; filename="' . basename($file) . '"');
readfile($filePath);
exit;
