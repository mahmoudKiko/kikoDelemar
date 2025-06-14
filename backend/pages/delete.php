<?php
// ✅ إعداد الجلسة بأمان
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Strict');
session_start();

// ✅ تسجيل الأخطاء في ملف (لا تعرضها)
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/php_errors.log');
error_reporting(E_ALL);

// ✅ إعداد CORS
$allowedOrigin = 'http://localhost:3000';
header("Access-Control-Allow-Origin: $allowedOrigin");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS, DELETE");
header("Content-Type: application/json; charset=utf-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// ✅ التحقق من الجلسة
require_once "../includes/auth.php";
require_once "../includes/db.php";
requireLogin(); // يجب أن تُرجع 401 و JSON عند الفشل

// ✅ السماح فقط بـ POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "الطلب غير مسموح"]);
    exit();
}

// ✅ قراءة وتحقيق البيانات من JSON body
$data = json_decode(file_get_contents("php://input"), true);
if (!$data || !isset($data['section'])) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "بيانات غير صالحة"]);
    exit();
}

$section = preg_replace('/[^a-z_]/', '', $data['section']); // تنظيف
$cleanSection = str_replace('_admin', '', $section);

// ✅ التحقق من الصلاحية
if (!checkPermission($section)) {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "ليس لديك صلاحية الوصول"]);
    exit();
}

$role = $_SESSION['user']['role'];
if (!in_array($role, ['admin', $section . '_admin'], true)) {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "ليس لديك صلاحية الحذف"]);
    exit();
}

// ✅ تنفيذ عملية الحذف
try {
    if (!empty($data['delete_all'])) {
        // حذف الكل
        $stmt = $pdo->prepare("DELETE FROM records WHERE section = :section OR target_section = :section");
        $stmt->execute([':section' => $cleanSection]);

        echo json_encode(["success" => true, "message" => "تم حذف جميع السجلات"]);
    } elseif (!empty($data['ids']) && is_array($data['ids'])) {
        // حذف مجموعة
        $ids = array_filter(array_map('intval', $data['ids']));
        if (count($ids) === 0) throw new Exception("لا توجد معرفات صالحة للحذف");

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("DELETE FROM records WHERE id IN ($placeholders) AND (section = ? OR target_section = ?)");
        $stmt->execute([...$ids, $cleanSection, $cleanSection]);

        echo json_encode(["success" => true, "message" => "تم حذف السجلات المحددة"]);
    } elseif (!empty($data['id'])) {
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
    echo json_encode(["success" => false, "message" => "خطأ: " . $e->getMessage()]);
}
