<?php
require_once "../includes/auth.php";
requireLogin();
require_once "../includes/db.php";

// ✅ قراءة بيانات الإدخال
$section = preg_replace('/[^a-zA-Z0-9_]/', '', $_GET['section'] ?? '');
$cleanSection = str_replace('_admin', '', $section);
$id = intval($_GET['id'] ?? 0);

// ✅ التحقق من id صالح
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'errors.invalid_record_id']);
    exit;
}

// ✅ التحقق من الصلاحيات
if (!checkPermission($section)) {
    http_response_code(403);
    echo json_encode(['error' => 'errors.no_section_permission']);
    exit;
}

$role = $_SESSION['user']['role'];
$userId = $_SESSION['user']['id'];
$canEdit = in_array($role, ['admin', $section . '_admin', $section], true);
if (!$canEdit) {
    http_response_code(403);
    echo json_encode(['error' => 'errors.no_edit_permission']);
    exit;
}

// ✅ جلب السجل القديم
$stmtOld = $pdo->prepare("SELECT * FROM records WHERE id = ? AND (section = ? OR target_section = ?)");
$stmtOld->execute([$id, $cleanSection, $cleanSection]);
$old = $stmtOld->fetch(PDO::FETCH_ASSOC);
if (!$old) {
    http_response_code(404);
    echo json_encode(['error' => 'errors.record_not_found']);
    exit;
}



// ✅ التحقق من الصلاحيات قبل التعديل
$role   = $_SESSION['user']['role'];
$userId = $_SESSION['user']['id'];

// دالة داخلية للتحقق
function canEditCurrentRecord($record, $role, $userId) {
    $cleanSection = str_replace('_admin', '', $record['section']);

    // المشرف العام أو مشرف أي قسم
    if ($role === 'admin' || substr($role, -6) === '_admin') {
        return true;
    }

    // المستخدم العادي لكنه صاحب السجل
    if ($role === $cleanSection && $record['created_by'] == $userId) {
        return true;
    }

    return false;
}

// التحقق الفعلي
if (!canEditCurrentRecord($old, $role, $userId)) {
    http_response_code(403);
    echo json_encode(['error' => 'errors.no_access_permission']);
    exit;
}






// ✅ تجهيز مجلدات الرفع
$uploadBase = realpath(__DIR__ . "/uploads") ?: __DIR__ . "/uploads";
$dirs = ['images', 'excel', 'pdf'];
foreach ($dirs as $d) {
    if (!is_dir("$uploadBase/$d")) mkdir("$uploadBase/$d", 0755, true);
}

// ✅ دالة رفع الملفات
function uploadFile($input, $types, $dir)
{
    if (!isset($_FILES[$input]) || $_FILES[$input]['error'] !== UPLOAD_ERR_OK) return null;
    $ext = strtolower(pathinfo($_FILES[$input]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $types)) return null;
    $safe = bin2hex(random_bytes(8)) . '.' . $ext;
    return move_uploaded_file($_FILES[$input]['tmp_name'], "$dir/$safe") ? $safe : null;
}

// ✅ عرض البيانات (GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    /*     echo json_encode([
        'id' => $old['id'],
        'title' => $old['title'],
        'description' => $old['description'],
        'status' => $old['status'],
        'comment' => $old['comment'],
        'image' => $old['image'] ? "/uploads/images/{$old['image']}" : null,
        'excel_file' => $old['excel_file'] ? "/uploads/excel/{$old['excel_file']}" : null,
        'pdf_file' => $old['pdf_file'] ? "/uploads/pdf/{$old['pdf_file']}" : null,
        'target_section' => $old['target_section'],
    ]); */

    $now = time();


    echo json_encode([
        'id' => $old['id'],
        'title' => $old['title'],
        'description' => $old['description'],
        'status' => $old['status'],
        'comment' => $old['comment'],
        /*     'image' => $old['image'] ? "/uploads/images/{$old['image']}" : null,
    'excel_file' => $old['excel_file'] ? "/uploads/excel/{$old['excel_file']}" : null,
    'pdf_file' => $old['pdf_file'] ? "/uploads/pdf/{$old['pdf_file']}" : null, */

        'image' => $old['image'] ? "/uploads/images/{$old['image']}?t=$now" : null,
        'excel_file' => $old['excel_file'] ? "/uploads/excel/{$old['excel_file']}?t=$now" : null,
        'pdf_file' => $old['pdf_file'] ? "/uploads/pdf/{$old['pdf_file']}?t=$now" : null,


        'target_section' => $old['target_section'],
        'origin_section' => $old['section'], // ✅ القسم الأصلي للسجل
        'created_at' => $old['created_at']

    ]);


    exit;
}



// ✅ تعديل البيانات (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = htmlspecialchars(trim($_POST['title'] ?? ''));
    $description = htmlspecialchars(trim($_POST['description'] ?? ''));
    $status = $old['status'];
    $targetSection = $old['target_section'];
    $comment = $old['comment'];

    // ✅ السماح بتعديل الحالة والتعليق فقط للمسؤولين
    if ($role === 'admin' || $role === $section . '_admin') {
        $status = $_POST['status'] ?? $status;
        $targetSection = $_POST['target_section'] ?? $targetSection;
        $comment = $_POST['comment'] ?? $comment;
    }

    // ✅ حذف الملفات القديمة إن طُلب
    $removeImage = isset($_POST['remove_image']);
    $removeExcel = isset($_POST['remove_excel']);
    $removePdf   = isset($_POST['remove_pdf']);

    $image = $old['image'];
    $excel = $old['excel_file'];
    $pdf   = $old['pdf_file'];

    // ✅ رفع الملفات الجديدة
    $newImage = uploadFile('image', ['jpg', 'jpeg', 'png', 'gif'], "$uploadBase/images");
    $newExcel = uploadFile('excel_file', ['xls', 'xlsx'], "$uploadBase/excel");
    $newPdf   = uploadFile('pdf_file', ['pdf'], "$uploadBase/pdf");

    if ($newImage) {
        if ($image) @unlink("$uploadBase/images/$image");
        $image = $newImage;
    }

    if ($newExcel) {
        if ($excel) @unlink("$uploadBase/excel/$excel");
        $excel = $newExcel;
    }

    if ($newPdf) {
        if ($pdf) @unlink("$uploadBase/pdf/$pdf");
        $pdf = $newPdf;
    }

    if ($removeImage && $image) {
        @unlink("$uploadBase/images/$image");
        $image = null;
    }

    if ($removeExcel && $excel) {
        @unlink("$uploadBase/excel/$excel");
        $excel = null;
    }

    if ($removePdf && $pdf) {
        @unlink("$uploadBase/pdf/$pdf");
        $pdf = null;
    }

    // ✅ تحديث قاعدة البيانات
    $stmt = $pdo->prepare("
        UPDATE records 
        SET title = ?, description = ?, status = ?, updated_by = ?, updated_at = NOW(), 
            image = ?, excel_file = ?, pdf_file = ?, target_section = ?, comment = ? 
        WHERE id = ?
    ");
    $success = $stmt->execute([
        $title,
        $description,
        $status,
        $userId,
        $image,
        $excel,
        $pdf,
        $targetSection,
        $comment,
        $id
    ]);

    // ✅ إشعار WebSocket بعد التحديث الناجح
    if ($success) {
        require_once "../includes/websocket.php";
        /*      notifyWebSocket([
            "type" => "update",
            "section" => $section
        ]); */

        $now = time();

        // جلب اسم المستخدم اللي أنشأ السجل
$stmtCreator = $pdo->prepare("SELECT username FROM users WHERE id = ?");
$stmtCreator->execute([$old['created_by']]);
$createdByName = $stmtCreator->fetchColumn() ?: 'unknown';

// جلب اسم المستخدم اللي عدل السجل (من السيشن)
$updatedByName = $_SESSION['user']['username'] ?? 'unknown';


        notifyWebSocket([
            "type" => "update",
            "section" => $section,
            "origin_section" => $old['section'], // القسم الأصلي للسجل
            "target_section" => $targetSection, // القسم المستهدف


            "record" => [
                'id' => $id,
                'title' => $title,
                'description' => $description,
                'status' => $status,
                'comment' => $comment,
                'section' => $old['section'],
                'origin_section' => $old['section'],
                'target_section' => $targetSection,
                'image_url' => $image ? "/uploads/images/$image?t=$now" : null,
                'excel_url' => $excel ? "/uploads/excel/$excel?t=$now" : null,
                'pdf_url' => $pdf ? "/uploads/pdf/$pdf?t=$now" : null,
                'created_at' => $old['created_at'],
                    ///'created_by' => $old['created_by'],   // ✅ ثابت
'created_by' => $createdByName,

                'updated_at' => date('Y-m-d H:i:s'),
                    'updated_by' => $_SESSION['user']['name'], // ✅ اسم المحدث

                'can_edit' => true,
                'can_delete' => true
            ]





        ]);
    }

    /*     echo json_encode([
        'success' => $success,
        'message' => $success ? 'success.record_updated' : 'errors.update_failed',
        'redirect' => $success ? "/sections/$section/list" : null
    ]); */


    echo json_encode([
        'success' => $success,
        'message' => $success ? 'success.record_updated' : 'errors.update_failed',

        'record' => $success ? [
            'id' => $id,
            'title' => $title,
            'description' => $description,
            'status' => $status,
            'comment' => $comment,
            'section' => $old['section'],           // ✅ القسم الأصلي
            'origin_section' => $old['section'],    // ✅ لمطابقة WebSocket
            'target_section' => $targetSection,
            'image_url' => $image ? "/uploads/images/$image" : null,
            'excel_url' => $excel ? "/uploads/excel/$excel" : null,
            'pdf_url' => $pdf ? "/uploads/pdf/$pdf" : null,
            'created_at' => $old['created_at'], // ✅ أضف هذا
               // 'created_by' => $old['created_by'],       // ✅ ثابت
    'created_by' => $createdByName,

            'updated_at' => date('Y-m-d H:i:s'),
                'updated_by' => $_SESSION['user']['name'], // ✅ اسم المحدث

            'can_edit' => true,
            'can_delete' => true
        ] : null,


        'redirect' => $success ? "/sections/$section/list" : null
    ]);

    exit;
}

// ✅ طريقة غير مسموحة
http_response_code(405);
echo json_encode(['error' => 'errors.method_not_allowed']);
