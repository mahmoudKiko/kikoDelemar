<?php
// ✅ استدعاء الصفحة الرئيسية لترث الإعدادات والجلسة والأمان
require_once "../includes/auth.php";
require_once "../includes/db.php";

// ✅ التحقق من تسجيل الدخول
requireLogin();

// ✅ السماح فقط بـ POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "errors.method_not_allowed"]);
    exit();
}

// ✅ قراءة وتحقيق البيانات من JSON body
$data = json_decode(file_get_contents("php://input"), true);
if (!$data || !isset($data['section'])) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "errors.invalid_data"]);
    exit();
}

$section = preg_replace('/[^a-z_]/', '', $data['section']); // تنظيف
$cleanSection = str_replace('_admin', '', $section);

// ✅ التحقق من الصلاحية
if (!checkPermission($section)) {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "errors.no_access_permission"]);
    exit();
}

$role = $_SESSION['user']['role'];
if (!in_array($role, ['admin', $section . '_admin'], true)) {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "errors.no_delete_permission"]);
    exit();
}

// ✅ تنفيذ عملية الحذف
try {
    if (!empty($data['delete_all'])) {
        // قراءة الفلاتر إن وجدت
        $filters = $data['filters'] ?? [];
        $statusFilter = isset($filters['status']) ? trim($filters['status']) : '';
        $timeFilter = isset($filters['time_filter']) ? trim($filters['time_filter']) : 'all';
        $searchFilter = isset($filters['search']) ? trim($filters['search']) : '';

        // بناء شروط where ديناميكية
        $whereClauses = [];
        $params = [];

        // شرط القسم الأساسي
        $whereClauses[] = "(section = ? OR target_section = ?)";
        $params[] = $cleanSection;
        $params[] = $cleanSection;

        // فلتر الحالة status
        if ($statusFilter !== '') {
            $whereClauses[] = "status = ?";
            $params[] = $statusFilter;
        }

        // فلتر الوقت time_filter
        if ($timeFilter !== 'all') {
            if ($timeFilter === 'day') {
                $whereClauses[] = "DATE(created_at) = CURDATE()";
            } elseif ($timeFilter === 'week') {
                $whereClauses[] = "YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)";
            } elseif ($timeFilter === 'month') {
                $whereClauses[] = "MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())";
            }
        }

        if ($searchFilter !== '') {
            $whereClauses[] = "(title LIKE ? OR description LIKE ?)";
            $likeSearch = '%' . $searchFilter . '%';
            $params[] = $likeSearch;
            $params[] = $likeSearch;
        }

        $where = implode(' AND ', $whereClauses);

        $sql = "DELETE FROM records WHERE $where";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        echo json_encode(["success" => true, "message" => "success.records_deleted_with_filters"]);
        exit();
    } elseif (!empty($data['ids']) && is_array($data['ids'])) {
        // حذف مجموعة
        $ids = array_filter(array_map('intval', $data['ids']));
        if (count($ids) === 0) {
            throw new Exception("errors.invalid_ids_for_deletion");
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("DELETE FROM records WHERE id IN ($placeholders) AND (section = ? OR target_section = ?)");
        $stmt->execute([...$ids, $cleanSection, $cleanSection]);

        echo json_encode(["success" => true, "message" => "success.selected_records_deleted"]);
    } elseif (!empty($data['id'])) {
        // حذف مفرد
        $id = intval($data['id']);
        $stmt = $pdo->prepare("DELETE FROM records WHERE id = ? AND (section = ? OR target_section = ?)");
        $stmt->execute([$id, $cleanSection, $cleanSection]);

        echo json_encode(["success" => true, "message" => "success.record_deleted"]);
    } else {
        throw new Exception("errors.missing_id_or_delete_all");
    }
} catch (Exception $e) {
    http_response_code(500);
    // لاحظ أن {message} يمكن الاستبدال في ملف الترجمة الخاص بالfrontend
    echo json_encode(["success" => false, "message" => "errors.internal_error: " . $e->getMessage()]);
}
