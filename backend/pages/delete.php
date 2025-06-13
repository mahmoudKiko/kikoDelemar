<?php
// إعداد CORS قبل أي شيء آخر
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header("Access-Control-Allow-Origin: http://localhost:3000");
    header("Access-Control-Allow-Credentials: true");
    header("Access-Control-Allow-Headers: Content-Type, Authorization");
    header("Access-Control-Allow-Methods: GET, POST, OPTIONS, DELETE");
    http_response_code(200);
    exit();
}

header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS, DELETE");
header("Content-Type: application/json");

// الآن استدعِ التوثيق بعد الترويسات
require_once "../includes/auth.php";
requireLogin();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// تحقق من نوع الطلب
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "الطلب غير مسموح"]);
    exit();
}

// قراءة JSON من الجسم
$data = json_decode(file_get_contents("php://input"), true);
if (!$data || !isset($data['id']) || !isset($data['section'])) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "بيانات غير صالحة"]);
    exit();
}

$section = $data['section'];
$cleanSection = str_replace('_admin', '', $section);
$id = intval($data['id']);

// تحقق من صلاحيات الوصول
if (!checkPermission($section)) {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "ليس لديك صلاحية الوصول"]);
    exit();
}

require_once "../includes/db.php";

$role = $_SESSION['user']['role'];
if ($role !== 'admin' && $role !== $section.'_admin') {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "ليس لديك صلاحية الحذف"]);
    exit();
}

// تنفيذ الحذف
$stmt = $pdo->prepare("DELETE FROM records WHERE id = ? AND (section = ? OR target_section = ?)");
$success = $stmt->execute([$id, $cleanSection, $cleanSection]);

if ($success) {
    echo json_encode(["success" => true]);
} else {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "فشل الحذف"]);
}
exit();
