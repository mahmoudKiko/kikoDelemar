<?php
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

$section = preg_replace('/[^a-z_]/', '', $data['section']);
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

require_once "../includes/websocket.php";

try {
    if (!empty($data['delete_all'])) {
        // قراءة الفلاتر
        $filters = $data['filters'] ?? [];
        $statusFilter = trim($filters['status'] ?? '');
        $timeFilter = trim($filters['time_filter'] ?? 'all');
        $searchFilter = trim($filters['search'] ?? '');

        // بناء شروط where
        $whereClauses = ["(section = ? OR target_section = ?)"];
        $params = [$cleanSection, $cleanSection];

        if ($statusFilter !== '') {
            $whereClauses[] = "status = ?";
            $params[] = $statusFilter;
        }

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
            $like = "%$searchFilter%";
            $params[] = $like;
            $params[] = $like;
        }

        $where = implode(" AND ", $whereClauses);

        // 🆕 اجلب السجلات التي سيتم حذفها
        $stmt = $pdo->prepare("SELECT id, target_section FROM records WHERE $where");
        $stmt->execute($params);
        $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 🧹 نفّذ الحذف
        $stmt = $pdo->prepare("DELETE FROM records WHERE $where");
        $stmt->execute($params);

        // ✅ جهّز قائمة المحذوفين
        $deleted = array_map(function ($r) {
            return [
                'id' => (int)$r['id'],
                'target_section' => $r['target_section'] ?? null,
            ];
        }, $records);

        // ✅ أعد الرد
        echo json_encode([
            "success" => true,
            "message" => "success.records_deleted_with_filters",
            "deleted" => $deleted
        ]);
        exit();
    }

    if (!empty($data['ids']) && is_array($data['ids'])) {
        $ids = array_filter(array_map('intval', $data['ids']));
        if (count($ids) === 0) {
            throw new Exception("errors.invalid_ids_for_deletion");
        }

        // 🆕 اجلب البيانات قبل الحذف (id + target_section)
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT id, target_section FROM records WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 🧹 نفّذ الحذف
        $stmt = $pdo->prepare("DELETE FROM records WHERE id IN ($placeholders) AND (section = ? OR target_section = ?)");
        $stmt->execute([...$ids, $cleanSection, $cleanSection]);

        // ✅ أرسل قائمة المحذوفين إلى الـ frontend
        $deleted = array_map(function ($r) {
            return [
                'id' => (int)$r['id'],
                'target_section' => $r['target_section'] ?? null,
            ];
        }, $records);

        echo json_encode([
            "success" => true,
            "message" => "success.selected_records_deleted",
            "deleted" => $deleted
        ]);
        exit();
    }

    if (!empty($data['id'])) {
        $id = intval($data['id']);
        $stmt = $pdo->prepare("DELETE FROM records WHERE id = ? AND (section = ? OR target_section = ?)");
        $stmt->execute([$id, $cleanSection, $cleanSection]);

        notifyWebSocket([
            "type" => "update",
            "section" => $section
        ]);

        echo json_encode(["success" => true, "message" => "success.record_deleted"]);
        exit();
    }

    throw new Exception("errors.missing_id_or_delete_all");
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "errors.internal_error: " . $e->getMessage()]);
}
