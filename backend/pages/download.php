<?php
require_once "../includes/auth.php";
requireLogin(); // تأكد من تسجيل الدخول

$allowedDirs = ['pdf', 'images', 'excel'];
$type = $_GET['type'] ?? '';
$file = $_GET['file'] ?? '';

// تحقق من صحة النوع واسم الملف
if (!in_array($type, $allowedDirs) || !preg_match('/^[a-z0-9]+\.(pdf|jpg|jpeg|png|gif|xls|xlsx)$/i', $file)) {
    http_response_code(400);
    echo "طلب غير صالح.";
    exit;
}

$filePath = __DIR__ . "/uploads/$type/" . $file;

if (!file_exists($filePath)) {
    http_response_code(404);
    echo "الملف غير موجود.";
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

// عرض الملف بأمان
header("Content-Type: $contentType");
header('Content-Disposition: inline; filename="' . basename($file) . '"');
readfile($filePath);
exit;
