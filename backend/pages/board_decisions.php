<?php
// السماح للوصول من دومين الـ frontend مع السماح بالكوكيز
 header("Access-Control-Allow-Origin: http://192.168.100.150:3000");  // غيّر حسب دومين فرونتك
// header("Access-Control-Allow-Origin: http://172.16.7.33:3000");  // غيّر حسب دومين فرونتك
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// التعامل مع طلبات preflight OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../includes/db.php';
require_once '../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$isAdmin = isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin';

if ($method === 'GET') {
    try {

        // حذف الإشعارات الأقدم من يوم
$pdo->prepare("DELETE FROM global_notifications WHERE created_at < NOW() - INTERVAL 1 DAY")->execute();

        $stmt = $pdo->prepare("SELECT * FROM board_decisions ORDER BY created_at DESC");
        $stmt->execute();
        $decisions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($decisions as &$decision) {
            $decision['can_edit'] = $isAdmin;
            $decision['can_delete'] = $isAdmin;
        }

        echo json_encode([
            'success' => true,
            'data' => $decisions,
            'can_add' => $isAdmin
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error_key' => 'db.read_error']);
    }
    exit;
}

if ($method === 'POST') {
    if (!$isAdmin) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error_key' => 'unauthorized']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $title = trim($input['title'] ?? '');
    $content = trim($input['content'] ?? '');

    if (!$title || !$content) {
        echo json_encode(['success' => false, 'error_key' => 'missing_fields']);
        exit;
    }

    try {
        // ✅ إدخال القرار
        $stmt = $pdo->prepare("INSERT INTO board_decisions (title, content, created_at) VALUES (?, ?, NOW())");
        $stmt->execute([$title, $content]);

        // ✅ إضافة إشعار عام
        $notifMsg = " تم إضافة قرار جديد: " . $title;
        $stmtNotif = $pdo->prepare("INSERT INTO global_notifications (message) VALUES (?)");
        $stmtNotif->execute([$notifMsg]);

        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error_key' => 'db.insert_error']);
    }
    exit;
}




if ($method === 'DELETE') {
    if (!$isAdmin) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error_key' => 'unauthorized']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $id = $input['id'] ?? '';

    if (!$id) {
        echo json_encode(['success' => false, 'error_key' => 'missing_id']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM board_decisions WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error_key' => 'db.delete_error']);
    }
    exit;
}

if ($method === 'PUT') {
    if (!$isAdmin) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error_key' => 'unauthorized']);
        exit;
    }

    $input = json_decode(file_get_contents("php://input"), true);
    $id = $input['id'] ?? '';
    $title = trim($input['title'] ?? '');
    $content = trim($input['content'] ?? '');

    if (!$id || !$title || !$content) {
        echo json_encode(['success' => false, 'error_key' => 'missing_fields']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("UPDATE board_decisions SET title = ?, content = ? WHERE id = ?");
        $stmt->execute([$title, $content, $id]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error_key' => 'db.update_error']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error_key' => 'method_not_allowed']);