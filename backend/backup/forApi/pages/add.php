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
    die("ليس لديك صلاحية لإضافة سجلات.");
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

// جلب أدوار الإدمن من قاعدة البيانات مع استبعاد دور المستخدم الحالي
$stmtRoles = $pdo->prepare("SELECT DISTINCT role FROM users WHERE role LIKE '%admin%'");
$stmtRoles->execute();
$allAdminRoles = $stmtRoles->fetchAll(PDO::FETCH_COLUMN);

$filteredRoles = array_filter($allAdminRoles, function($r) use ($role) {
    return $r !== $role;
});

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $status = ($role === 'admin' || $role === $section.'_admin') ? ($_POST['status'] ?? 'تحت الدراسة') : 'تحت الدراسة';

    if ($role === 'admin' || $role === $section.'_admin') {
        $targetSection = $_POST['target_section'] ?? '';
    } else {
        $targetSection = '';
    }

    $imageFile = uploadFile('image', ['jpg','jpeg','png','gif'], $imageDir);
    $excelFile = uploadFile('excel_file', ['xls','xlsx'], $excelDir);
    $pdfFile = uploadFile('pdf_file', ['pdf'], $pdfDir);

    $stmt = $pdo->prepare("INSERT INTO records (section, title, description, status, created_by, updated_by, created_at, updated_at, image, excel_file, pdf_file, target_section) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW(), ?, ?, ?, ?)");
    $stmt->execute([$cleanSection, $title, $description, $status, $userId, $userId, $imageFile, $excelFile, $pdfFile, $targetSection]);

    header("Location: list.php?section=$section");
    exit;
}
?>

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8" />
    <title>إضافة سجل جديد - <?php echo htmlspecialchars($cleanSection); ?></title>
</head>
<body>

<h2>إضافة سجل جديد في قسم: <?php echo htmlspecialchars($cleanSection); ?></h2>
<a href="list.php?section=<?php echo htmlspecialchars($section); ?>">العودة إلى القائمة</a><br><br>

<form method="post" action="" enctype="multipart/form-data">
    <label>العنوان: <input type="text" name="title" required></label><br><br>
    <label>الوصف: <textarea name="description"></textarea></label><br><br>
    <label>صورة: <input type="file" name="image" accept="image/*"></label><br><br>
    <label>ملف Excel: <input type="file" name="excel_file" accept=".xls,.xlsx"></label><br><br>
    <label>ملف PDF: <input type="file" name="pdf_file" accept=".pdf"></label><br><br>

    <?php if ($role === 'admin' || $role === $section.'_admin'): ?>
    <label>الحالة:
        <select name="status">
            <option value="تحت الدراسة">تحت الدراسة</option>
            <option value="مكتمل">مكتمل</option>
            <option value="مرفوض">مرفوض</option>
        </select>
    </label><br><br>

    <label>القسم المستهدف:
        <select name="target_section" required>
            <option value="">-- اختر القسم --</option>
            <?php foreach ($filteredRoles as $adminRole): 
                $target = str_replace('_admin', '', $adminRole);
            ?>
                <option value="<?php echo htmlspecialchars($target); ?>"><?php echo htmlspecialchars($target); ?></option>
            <?php endforeach; ?>
        </select>
    </label><br><br>
    <?php endif; ?>

    <button type="submit">إضافة</button>
</form>

</body>
</html>
