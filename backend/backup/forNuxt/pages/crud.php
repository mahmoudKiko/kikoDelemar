<?php
require_once "../includes/auth.php";
requireLogin();

header('Content-Type: application/json; charset=utf-8');

// جلب الـ section
$section = $_GET['section'] ?? '';
if (!checkPermission($section)) {
    http_response_code(403);
    echo json_encode(['error' => "ليس لديك صلاحية للوصول إلى هذا القسم."]);
    exit;
}

$role = $_SESSION['user']['role'];

require_once "../includes/db.php";

// صلاحيات التعديل والحذف
$canEdit = ($role === 'admin' || $role === $section.'_admin' || $role === $section);
$canDelete = ($role === 'admin' || $role === $section.'_admin');

$imageDir = __DIR__ . "/uploads/images/";
$excelDir = __DIR__ . "/uploads/excel/";
$pdfDir = __DIR__ . "/uploads/pdf/";

if (!is_dir($imageDir)) mkdir($imageDir, 0777, true);
if (!is_dir($excelDir)) mkdir($excelDir, 0777, true);
if (!is_dir($pdfDir)) mkdir($pdfDir, 0777, true);

function uploadFile($fileInputName, $allowedTypes, $uploadDir) {
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $fileTmp = $_FILES[$fileInputName]['tmp_name'];
    $fileName = basename($_FILES[$fileInputName]['name']);
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    if (!in_array($fileExt, $allowedTypes)) {
        return null;
    }
    $newFileName = uniqid() . '.' . $fileExt;
    $dest = $uploadDir . $newFileName;
    if (move_uploaded_file($fileTmp, $dest)) {
        return $newFileName;
    }
    return null;
}

function getUserNameById($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    return $user ? htmlspecialchars($user['username']) : 'غير معروف';
}

// جلب بيانات من body POST/PUT
function getInputData() {
    $input = [];
    if ($_SERVER['CONTENT_TYPE'] ?? '' === 'application/json') {
        $input = json_decode(file_get_contents('php://input'), true);
    } else {
        $input = $_POST;
    }
    return $input;
}

$method = $_SERVER['REQUEST_METHOD'];

// التعامل مع كل نوع طلب حسب method و parameters

if ($method === 'GET') {
    // جلب السجلات مع بحث اختياري
    $search = $_GET['search'] ?? '';
    if ($search) {
        $stmt = $pdo->prepare("SELECT * FROM records WHERE section = ? AND (title LIKE ? OR description LIKE ?) ORDER BY created_at DESC");
        $stmt->execute([$section, "%$search%", "%$search%"]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM records WHERE section = ? ORDER BY created_at DESC");
        $stmt->execute([$section]);
    }
    $records = $stmt->fetchAll();

    // نعيد بيانات السجلات مع روابط الملفات الكاملة
    foreach ($records as &$rec) {
        $rec['image_url'] = $rec['image'] ? ($_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . "/uploads/images/" . $rec['image']) : null;
        $rec['excel_url'] = $rec['excel_file'] ? ($_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . "/uploads/excel/" . $rec['excel_file']) : null;
        $rec['pdf_url'] = $rec['pdf_file'] ? ($_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . "/uploads/pdf/" . $rec['pdf_file']) : null;

        if ($role === 'admin' || $role === $section.'_admin') {
            $rec['created_by_username'] = getUserNameById($pdo, $rec['created_by']);
            $rec['updated_by_username'] = getUserNameById($pdo, $rec['updated_by']);
        }
    }

    echo json_encode(['records' => $records]);
    exit;
}

if ($method === 'POST') {
    $input = getInputData();

    if (isset($_GET['delete'])) {
        // حذف سجل (POST مع delete=ID) ممكن نغير لـ DELETE method لاحقًا
        if (!$canDelete) {
            http_response_code(403);
            echo json_encode(['error' => 'ليس لديك صلاحية الحذف']);
            exit;
        }

        $id = intval($_GET['delete']);
        $stmtFile = $pdo->prepare("SELECT image, excel_file, pdf_file FROM records WHERE id = ? AND section = ?");
        $stmtFile->execute([$id, $section]);
        $files = $stmtFile->fetch();

        if ($files) {
            if ($files['image'] && file_exists($imageDir . $files['image'])) unlink($imageDir . $files['image']);
            if ($files['excel_file'] && file_exists($excelDir . $files['excel_file'])) unlink($excelDir . $files['excel_file']);
            if ($files['pdf_file'] && file_exists($pdfDir . $files['pdf_file'])) unlink($pdfDir . $files['pdf_file']);
        }

        $stmt = $pdo->prepare("DELETE FROM records WHERE id = ? AND section = ?");
        $stmt->execute([$id, $section]);

        echo json_encode(['message' => 'تم حذف السجل بنجاح']);
        exit;
    }

    // إضافة سجل جديد
    if (!$canEdit) {
        http_response_code(403);
        echo json_encode(['error' => 'ليس لديك صلاحية الإضافة أو التعديل']);
        exit;
    }

    $title = $input['title'] ?? '';
    $description = $input['description'] ?? '';

    if ($role === 'admin' || $role === $section.'_admin') {
        $status = $input['status'] ?? 'تحت الدراسة';
    } else {
        $status = 'تحت الدراسة';
    }

    // رفع الملفات
    $imageFile = uploadFile('image', ['jpg','jpeg','png','gif'], $imageDir);
    $excelFile = uploadFile('excel_file', ['xls','xlsx'], $excelDir);
    $pdfFile = uploadFile('pdf_file', ['pdf'], $pdfDir);

    $stmt = $pdo->prepare("INSERT INTO records (section, title, description, status, created_by, updated_by, created_at, updated_at, image, excel_file, pdf_file) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW(), ?, ?, ?)");
    $stmt->execute([$section, $title, $description, $status, $_SESSION['user']['id'], $_SESSION['user']['id'], $imageFile, $excelFile, $pdfFile]);

    echo json_encode(['message' => 'تمت إضافة السجل بنجاح', 'id' => $pdo->lastInsertId()]);
    exit;
}

if ($method === 'PUT') {
    // تعديل سجل: بيانات من JSON + رفع ملفات عبر form-data (معقد في PUT مع ملفات، نفضل POST مع _method=PUT أو فكرته)
    parse_str(file_get_contents("php://input"), $put_vars);

    if (!$canEdit) {
        http_response_code(403);
        echo json_encode(['error' => 'ليس لديك صلاحية التعديل']);
        exit;
    }

    $id = $put_vars['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'معرف السجل مطلوب']);
        exit;
    }

    // جلب الحالة القديمة والملفات القديمة
    $stmtOld = $pdo->prepare("SELECT status, image, excel_file, pdf_file FROM records WHERE id = ? AND section = ?");
    $stmtOld->execute([$id, $section]);
    $old = $stmtOld->fetch();

    if (!$old) {
        http_response_code(404);
        echo json_encode(['error' => 'السجل غير موجود']);
        exit;
    }

    $title = $put_vars['title'] ?? '';
    $description = $put_vars['description'] ?? '';

    if ($role === 'admin' || $role === $section.'_admin') {
        $status = $put_vars['status'] ?? 'تحت الدراسة';
    } else {
        $status = $old['status'];
    }

    // رفع ملفات جديدة مع حذف القديمة (صعب في PUT بسبب قيود المتصفحات، يمكن للعميل إرسال ملفات كـ POST مع _method=PUT)
    $imageFile = $old['image'];
    $excelFile = $old['excel_file'];
    $pdfFile = $old['pdf_file'];

    // هنا يمكن تعديل حسب نوع استقبال الملفات

    $stmt = $pdo->prepare("UPDATE records SET title = ?, description = ?, status = ?, updated_by = ?, updated_at = NOW(), image = ?, excel_file = ?, pdf_file = ? WHERE id = ? AND section = ?");
    $stmt->execute([$title, $description, $status, $_SESSION['user']['id'], $imageFile, $excelFile, $pdfFile, $id, $section]);

    echo json_encode(['message' => 'تم تعديل السجل بنجاح']);
    exit;
}

if ($method === 'DELETE') {
    // حذف سجل من خلال DELETE
    if (!$canDelete) {
        http_response_code(403);
        echo json_encode(['error' => 'ليس لديك صلاحية الحذف']);
        exit;
    }

    parse_str(file_get_contents("php://input"), $delete_vars);
    $id = $delete_vars['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'معرف السجل مطلوب']);
        exit;
    }

    $stmtFile = $pdo->prepare("SELECT image, excel_file, pdf_file FROM records WHERE id = ? AND section = ?");
    $stmtFile->execute([$id, $section]);
    $files = $stmtFile->fetch();

    if ($files) {
        if ($files['image'] && file_exists($imageDir . $files['image'])) unlink($imageDir . $files['image']);
        if ($files['excel_file'] && file_exists($excelDir . $files['excel_file'])) unlink($excelDir . $files['excel_file']);
        if ($files['pdf_file'] && file_exists($pdfDir . $files['pdf_file'])) unlink($pdfDir . $files['pdf_file']);
    }

    $stmt = $pdo->prepare("DELETE FROM records WHERE id = ? AND section = ?");
    $stmt->execute([$id, $section]);

    echo json_encode(['message' => 'تم حذف السجل بنجاح']);
    exit;
}

// إذا لم يكن method معروف
http_response_code(405);
echo json_encode(['error' => 'الطريقة غير مدعومة']);
exit;
