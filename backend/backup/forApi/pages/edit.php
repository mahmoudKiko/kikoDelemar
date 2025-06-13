<?php
require_once "../includes/auth.php";
requireLogin();

$section = $_GET['section'] ?? '';
$cleanSection = str_replace('_admin', '', $section);

if (!checkPermission($section)) {
    die("ليس لديك صلاحية للوصول إلى هذا القسم.");
}

require_once "../includes/db.php";

$role = $_SESSION['user']['role'];
$userId = $_SESSION['user']['id'];

$canEdit = ($role === 'admin' || $role === $section.'_admin' || $role === $section);

if (!$canEdit) {
    die("ليس لديك صلاحية لتعديل السجلات.");
}

$imageDir = __DIR__ . "/uploads/images/";
$excelDir = __DIR__ . "/uploads/excel/";
$pdfDir = __DIR__ . "/uploads/pdf/";

if (!is_dir($imageDir)) mkdir($imageDir, 0777, true);
if (!is_dir($excelDir)) mkdir($excelDir, 0777, true);
if (!is_dir($pdfDir)) mkdir($pdfDir, 0777, true);

function uploadFile($fileInputName, $allowedTypes, $uploadDir) {
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) return null;

    $fileTmp = $_FILES[$fileInputName]['tmp_name'];
    $fileName = basename($_FILES[$fileInputName]['name']);
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    if (!in_array($fileExt, $allowedTypes)) return null;

    $newFileName = uniqid() . '.' . $fileExt;
    $dest = $uploadDir . $newFileName;

    if (move_uploaded_file($fileTmp, $dest)) return $newFileName;
    return null;
}

$id = intval($_GET['id']);

$stmtOld = $pdo->prepare("SELECT * FROM records WHERE id = ? AND (section = ? OR target_section = ?)");
$stmtOld->execute([$id, $cleanSection, $cleanSection]);
$old = $stmtOld->fetch();

if (!$old) {
    die("السجل غير موجود أو لا تملك صلاحية الوصول إليه.");
}

$stmtRoles = $pdo->prepare("SELECT DISTINCT role FROM users WHERE role LIKE '%admin%'");
$stmtRoles->execute();
$allAdminRoles = $stmtRoles->fetchAll(PDO::FETCH_COLUMN);

$filteredRoles = array_filter($allAdminRoles, function($r) use ($role) {
    return $r !== $role;
});

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';

    if ($role === 'admin' || $role === $section.'_admin') {
        $status = $_POST['status'] ?? $old['status'];
        $targetSection = $_POST['target_section'] ?? $old['target_section'];
        $comment = $_POST['comment'] ?? $old['comment'];
    } else {
        $status = $old['status'];
        $targetSection = $old['target_section'];
        $comment = $old['comment']; // الموظف العادي لا يغير التعليق
    }

    $imageFile = uploadFile('image', ['jpg','jpeg','png','gif'], $imageDir) ?? $old['image'];
    $excelFile = uploadFile('excel_file', ['xls','xlsx'], $excelDir) ?? $old['excel_file'];
    $pdfFile = uploadFile('pdf_file', ['pdf'], $pdfDir) ?? $old['pdf_file'];

    $stmtUpdate = $pdo->prepare("UPDATE records SET title=?, description=?, status=?, updated_by=?, updated_at=NOW(), image=?, excel_file=?, pdf_file=?, target_section=?, comment=? WHERE id=?");
    $stmtUpdate->execute([$title, $description, $status, $userId, $imageFile, $excelFile, $pdfFile, $targetSection, $comment, $id]);

    header("Location: list.php?section=$section");
    exit;
}
?>

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8" />
    <title>تعديل سجل - <?php echo htmlspecialchars($cleanSection); ?></title>
</head>
<body>

<h2>تعديل سجل في قسم: <?php echo htmlspecialchars($cleanSection); ?></h2>
<a href="list.php?section=<?php echo htmlspecialchars($section); ?>">العودة إلى القائمة</a><br><br>

<form method="post" enctype="multipart/form-data">
    <label>العنوان: <input type="text" name="title" required value="<?php echo htmlspecialchars($old['title']); ?>"></label><br><br>
    <label>الوصف: <textarea name="description"><?php echo htmlspecialchars($old['description']); ?></textarea></label><br><br>

    <label>التعليق / الملاحظة:</label><br>
    <textarea name="comment" rows="4" <?php if (!($role === 'admin' || $role === $section.'_admin')) echo 'readonly'; ?>><?php echo htmlspecialchars($old['comment'] ?? ''); ?></textarea><br><br>

    <label>الصورة الحالية: 
        <?php if ($old['image']): ?>
            <img src="uploads/images/<?php echo htmlspecialchars($old['image']); ?>" width="50" alt="صورة">
        <?php else: ?>
            لا توجد صورة
        <?php endif; ?>
    </label><br><br>
    <label>تغيير الصورة: <input type="file" name="image" accept="image/*"></label><br><br>

    <label>ملف Excel الحالي: 
        <?php if ($old['excel_file']): ?>
            <a href="uploads/excel/<?php echo htmlspecialchars($old['excel_file']); ?>" target="_blank">عرض ملف Excel</a>
        <?php else: ?>
            لا يوجد ملف Excel
        <?php endif; ?>
    </label><br><br>
    <label>تغيير ملف Excel: <input type="file" name="excel_file" accept=".xls,.xlsx"></label><br><br>

    <label>ملف PDF الحالي: 
        <?php if ($old['pdf_file']): ?>
            <a href="uploads/pdf/<?php echo htmlspecialchars($old['pdf_file']); ?>" target="_blank">عرض ملف PDF</a>
        <?php else: ?>
            لا يوجد ملف PDF
        <?php endif; ?>
    </label><br><br>
    <label>تغيير ملف PDF: <input type="file" name="pdf_file" accept=".pdf"></label><br><br>

    <?php if ($role === 'admin' || $role === $section.'_admin'): ?>
    <label>الحالة:
        <select name="status">
            <option value="تحت الدراسة" <?php if ($old['status'] === 'تحت الدراسة') echo 'selected'; ?>>تحت الدراسة</option>
            <option value="مكتمل" <?php if ($old['status'] === 'مكتمل') echo 'selected'; ?>>مكتمل</option>
            <option value="مرفوض" <?php if ($old['status'] === 'مرفوض') echo 'selected'; ?>>مرفوض</option>
        </select>
    </label><br><br>

    <label>القسم المستهدف:
        <select name="target_section" required>
            <option value="">-- اختر القسم --</option>
            <?php foreach ($filteredRoles as $adminRole): 
                $target = str_replace('_admin', '', $adminRole);
            ?>
                <option value="<?php echo htmlspecialchars($target); ?>" <?php if ($old['target_section'] === $target) echo 'selected'; ?>>
                    <?php echo htmlspecialchars($target); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label><br><br>
    <?php endif; ?>

    <button type="submit">تحديث</button>
</form>

</body>
</html>
