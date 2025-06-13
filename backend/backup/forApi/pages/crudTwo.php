<?php
require_once "../includes/auth.php";
requireLogin();

$section = $_GET['section'] ?? '';
$cleanSection = str_replace('_admin', '', $section); // حذف لاحقة _admin

if (!checkPermission($section)) {
    die("ليس لديك صلاحية للوصول إلى هذا القسم.");
}

$role = $_SESSION['user']['role'];
$userId = $_SESSION['user']['id'];

require_once "../includes/db.php";

$canEdit = ($role === 'admin' || $role === $section.'_admin' || $role === $section);
$canDelete = ($role === 'admin' || $role === $section.'_admin');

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

function getUserNameById($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    return $user ? htmlspecialchars($user['username']) : 'غير معروف';
}

// جلب أدوار الإدمن من قاعدة البيانات مع استبعاد دور المستخدم الحالي
$stmtRoles = $pdo->prepare("SELECT DISTINCT role FROM users WHERE role LIKE '%admin%'");
$stmtRoles->execute();
$allAdminRoles = $stmtRoles->fetchAll(PDO::FETCH_COLUMN);

$filteredRoles = array_filter($allAdminRoles, function($r) use ($role) {
    return $r !== $role;
});

// إضافة سجل
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add']) && $canEdit) {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $status = ($role === 'admin' || $role === $section.'_admin') ? ($_POST['status'] ?? 'تحت الدراسة') : 'تحت الدراسة';

    if ($role === 'admin' || $role === $section.'_admin') {
        $targetSection = $_POST['target_section'] ?? '';
    } else {
        $targetSection = ''; // المستخدم العادي لا يحدد target
    }

    $imageFile = uploadFile('image', ['jpg','jpeg','png','gif'], $imageDir);
    $excelFile = uploadFile('excel_file', ['xls','xlsx'], $excelDir);
    $pdfFile = uploadFile('pdf_file', ['pdf'], $pdfDir);

    $stmt = $pdo->prepare("INSERT INTO records (section, title, description, status, created_by, updated_by, created_at, updated_at, image, excel_file, pdf_file, target_section) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW(), ?, ?, ?, ?)");
    $stmt->execute([$cleanSection, $title, $description, $status, $userId, $userId, $imageFile, $excelFile, $pdfFile, $targetSection]);

    header("Location: crud.php?section=$section");
    exit;
}

// حذف سجل
if (isset($_GET['delete']) && $canDelete) {
    $id = intval($_GET['delete']);
    $stmtFile = $pdo->prepare("SELECT image, excel_file, pdf_file FROM records WHERE id = ? AND (section = ? OR target_section = ?)");
    $stmtFile->execute([$id, $cleanSection, $cleanSection]);
    $files = $stmtFile->fetch();

    if ($files) {
        if ($files['image'] && file_exists($imageDir . $files['image'])) unlink($imageDir . $files['image']);
        if ($files['excel_file'] && file_exists($excelDir . $files['excel_file'])) unlink($excelDir . $files['excel_file']);
        if ($files['pdf_file'] && file_exists($pdfDir . $files['pdf_file'])) unlink($pdfDir . $files['pdf_file']);
    }

    $stmt = $pdo->prepare("DELETE FROM records WHERE id = ? AND (section = ? OR target_section = ?)");
    $stmt->execute([$id, $cleanSection, $cleanSection]);
    header("Location: crud.php?section=$section");
    exit;
}

// البحث + عرض السجلات الداخلية والموجهة
$search = $_GET['search'] ?? '';
if ($search) {
    $query = "SELECT * FROM records 
              WHERE (section = :section OR target_section = :section)
              AND (title LIKE :search OR description LIKE :search)
              ORDER BY created_at DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute([
        ':section' => $cleanSection,
        ':search' => "%$search%"
    ]);
} else {
    $query = "SELECT * FROM records WHERE section = :section OR target_section = :section ORDER BY created_at DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute([':section' => $cleanSection]);
}
$records = $stmt->fetchAll();

// تعديل سجل
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit']) && $canEdit) {
    $id = intval($_POST['id']);
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';

    $stmtOld = $pdo->prepare("SELECT status, image, excel_file, pdf_file, target_section FROM records WHERE id = ? AND (section = ? OR target_section = ?)");
    $stmtOld->execute([$id, $cleanSection, $cleanSection]);
    $old = $stmtOld->fetch();

    $status = ($role === 'admin' || $role === $section.'_admin') ? ($_POST['status'] ?? 'تحت الدراسة') : $old['status'];
    $targetSection = ($role === 'admin' || $role === $section.'_admin') ? ($_POST['target_section'] ?? '') : $old['target_section'];

    $imageFile = $old['image'];
    $excelFile = $old['excel_file'];
    $pdfFile = $old['pdf_file'];

    $newImage = uploadFile('image', ['jpg','jpeg','png','gif'], $imageDir);
    if ($newImage) {
        if ($imageFile && file_exists($imageDir . $imageFile)) unlink($imageDir . $imageFile);
        $imageFile = $newImage;
    }

    $newExcel = uploadFile('excel_file', ['xls','xlsx'], $excelDir);
    if ($newExcel) {
        if ($excelFile && file_exists($excelDir . $excelFile)) unlink($excelDir . $excelFile);
        $excelFile = $newExcel;
    }

    $newPdf = uploadFile('pdf_file', ['pdf'], $pdfDir);
    if ($newPdf) {
        if ($pdfFile && file_exists($pdfDir . $pdfFile)) unlink($pdfDir . $pdfFile);
        $pdfFile = $newPdf;
    }

    $stmt = $pdo->prepare("UPDATE records SET title = ?, description = ?, status = ?, target_section = ?, updated_by = ?, updated_at = NOW(), image = ?, excel_file = ?, pdf_file = ? WHERE id = ? AND (section = ? OR target_section = ?)");
    $stmt->execute([$title, $description, $status, $targetSection, $userId, $imageFile, $excelFile, $pdfFile, $id, $cleanSection, $cleanSection]);

    header("Location: crud.php?section=$section");
    exit;
}
?>

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8" />
    <title>إدارة <?php echo htmlspecialchars($cleanSection); ?></title>
</head>
<body>

<h2>إدارة قسم: <?php echo htmlspecialchars($cleanSection); ?></h2>
<a href="dashboard.php">العودة إلى لوحة التحكم</a><br><br>

<form method="get" action="">
    <input type="hidden" name="section" value="<?php echo htmlspecialchars($section); ?>">
    <input type="text" name="search" placeholder="بحث..." value="<?php echo htmlspecialchars($search); ?>">
    <button type="submit">بحث</button>
</form>

<?php if ($canEdit): ?>
<h3>إضافة سجل جديد</h3>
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

    <button type="submit" name="add">إضافة</button>
</form>
<?php endif; ?>

<hr>

<h3>السجلات</h3>
<table border="1" cellpadding="5" cellspacing="0">
    <thead>
        <tr>
<!--             <th>المعرف</th>
 -->            <th>العنوان</th>
            <th>الوصف</th>
            <th>الحالة</th>
            <th>القسم</th>
            <th>القسم المستهدف</th>
            <th>إنشئ بواسطة</th>
            <th>تاريخ الإنشاء</th>
            <th>تاريخ التحديث</th>
            <th>صورة</th>
            <th>Excel</th>
            <th>PDF</th>
            <?php if ($canEdit || $canDelete): ?><th>العمليات</th><?php endif; ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($records as $rec): ?>
        <tr>
<!--             <td><?php echo $rec['id']; ?></td>
 -->            <td><?php echo htmlspecialchars($rec['title']); ?></td>
            <td><?php echo htmlspecialchars($rec['description']); ?></td>
            <td><?php echo htmlspecialchars($rec['status']); ?></td>
            <td><?php echo htmlspecialchars($rec['section']); ?></td>
            <td><?php echo htmlspecialchars($rec['target_section']); ?></td>
            <td><?php echo getUserNameById($pdo, $rec['created_by']); ?></td>
            <td><?php echo $rec['created_at']; ?></td>
            <td><?php echo $rec['updated_at']; ?></td>
            <td>
                <?php if ($rec['image']): ?>
                    <img src="uploads/images/<?php echo htmlspecialchars($rec['image']); ?>" width="50" alt="صورة">
                <?php endif; ?>
            </td>
            <td>
                <?php if ($rec['excel_file']): ?>
                    <a href="uploads/excel/<?php echo htmlspecialchars($rec['excel_file']); ?>" target="_blank">عرض ملف Excel</a>
                <?php endif; ?>
            </td>
            <td>
                <?php if ($rec['pdf_file']): ?>
                    <a href="uploads/pdf/<?php echo htmlspecialchars($rec['pdf_file']); ?>" target="_blank">عرض ملف PDF</a>
                <?php endif; ?>
            </td>
            <?php if ($canEdit || $canDelete): ?>
            <td>
                <?php if ($canEdit): ?>
                    <form method="post" action="" style="display:inline-block;">
                        <input type="hidden" name="id" value="<?php echo $rec['id']; ?>">
                        <button type="button" onclick="showEditForm(<?php echo $rec['id']; ?>)">تعديل</button>
                    </form>
                <?php endif; ?>
                <?php if ($canDelete): ?>
                    <a href="?section=<?php echo htmlspecialchars($section); ?>&delete=<?php echo $rec['id']; ?>" onclick="return confirm('هل أنت متأكد من الحذف؟');">حذف</a>
                <?php endif; ?>
            </td>
            <?php endif; ?>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<script>
function showEditForm(id) {
    // يمكنك هنا فتح نموذج تعديل بداخل الصفحة (بالبوب أب أو إظهار Form آخر)
    alert('تعديل السجل رقم ' + id + ' سيتم لاحقًا');
}
</script>

</body>
</html>
