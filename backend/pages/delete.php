<?php
// إعداد CORS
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

require_once "../includes/auth.php";
require_once "../includes/db.php";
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
if (!$data || !isset($data['section'])) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "بيانات غير صالحة"]);
    exit();
}

$section = $data['section'];
$cleanSection = str_replace('_admin', '', $section);

// تحقق من الصلاحية
if (!checkPermission($section)) {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "ليس لديك صلاحية الوصول"]);
    exit();
}

$role = $_SESSION['user']['role'];
if ($role !== 'admin' && $role !== $section . '_admin') {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "ليس لديك صلاحية الحذف"]);
    exit();
}

// تنفيذ نوع الحذف
try {
    if (isset($data['delete_all']) && $data['delete_all'] === true) {
        // حذف الكل
        $stmt = $pdo->prepare("DELETE FROM records WHERE section = :section OR target_section = :section");
        $stmt->execute([':section' => $cleanSection]);
        echo json_encode(["success" => true, "message" => "تم حذف جميع السجلات"]);
    } elseif (isset($data['ids']) && is_array($data['ids'])) {
        // حذف متعدد
        $ids = array_map('intval', $data['ids']);
        if (count($ids) === 0) throw new Exception("لا توجد معرفات للحذف");

        $in = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("DELETE FROM records WHERE id IN ($in) AND (section = ? OR target_section = ?)");
        $stmt->execute([...$ids, $cleanSection, $cleanSection]);
        echo json_encode(["success" => true, "message" => "تم حذف السجلات المحددة"]);
    } elseif (isset($data['id'])) {
        // حذف مفرد
        $id = intval($data['id']);
        $stmt = $pdo->prepare("DELETE FROM records WHERE id = ? AND (section = ? OR target_section = ?)");
        $stmt->execute([$id, $cleanSection, $cleanSection]);
        echo json_encode(["success" => true, "message" => "تم حذف السجل"]);
    } else {
        throw new Exception("يرجى تحديد السجل أو معرفات أو حذف الكل");
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
