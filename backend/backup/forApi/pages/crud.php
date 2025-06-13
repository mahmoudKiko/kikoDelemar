<?php
require_once "../includes/auth.php";
requireLogin();

$section = $_GET['section'] ?? '';
if (!checkPermission($section)) {
    die("ليس لديك صلاحية للوصول إلى هذا القسم.");
}

$role = $_SESSION['user']['role'];

require_once "../includes/db.php";

// صلاحيات التعديل
$canEdit = ($role === 'admin' || $role === $section.'_admin' || $role === $section);

// صلاحيات الحذف فقط للـ admin والـ section_admin
$canDelete = ($role === 'admin' || $role === $section.'_admin');

// مجلدات حفظ الملفات
$imageDir = __DIR__ . "/uploads/images/";
$excelDir = __DIR__ . "/uploads/excel/";
$pdfDir = __DIR__ . "/uploads/pdf/";

// تأكد من وجود المجلدات
if (!is_dir($imageDir)) mkdir($imageDir, 0777, true);
if (!is_dir($excelDir)) mkdir($excelDir, 0777, true);
if (!is_dir($pdfDir)) mkdir($pdfDir, 0777, true);

// وظيفة مساعدة لتحميل الملفات
function uploadFile($fileInputName, $allowedTypes, $uploadDir) {
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) {
        return null; // لا يوجد ملف أو خطأ في الرفع
    }

    $fileTmp = $_FILES[$fileInputName]['tmp_name'];
    $fileName = basename($_FILES[$fileInputName]['name']);
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    if (!in_array($fileExt, $allowedTypes)) {
        return null; // نوع الملف غير مسموح
    }

    // اسم فريد لحفظ الملف لتجنب التكرار
    $newFileName = uniqid() . '.' . $fileExt;
    $dest = $uploadDir . $newFileName;

    if (move_uploaded_file($fileTmp, $dest)) {
        return $newFileName;
    }
    return null;
}

// دالة لجلب اسم المستخدم بناءً على الـ ID
function getUserNameById($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    return $user ? htmlspecialchars($user['username']) : 'غير معروف';
}

// إضافة سجل جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add']) && $canEdit) {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';

    if ($role === 'admin' || $role === $section.'_admin') {
        $status = $_POST['status'] ?? 'تحت الدراسة';
    } else {
        $status = 'تحت الدراسة'; // الحالة يتم تعيينها تلقائياً للموظف
    }

    // رفع الملفات
    $imageFile = uploadFile('image', ['jpg','jpeg','png','gif'], $imageDir);
    $excelFile = uploadFile('excel_file', ['xls','xlsx'], $excelDir);
    $pdfFile = uploadFile('pdf_file', ['pdf'], $pdfDir);

    $stmt = $pdo->prepare("INSERT INTO records (section, title, description, status, created_by, updated_by, created_at, updated_at, image, excel_file, pdf_file) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW(), ?, ?, ?)");
    $stmt->execute([$section, $title, $description, $status, $_SESSION['user']['id'], $_SESSION['user']['id'], $imageFile, $excelFile, $pdfFile]);

    header("Location: crud.php?section=$section");
    exit;
}

// حذف سجل
if (isset($_GET['delete']) && $canDelete) {
    $id = intval($_GET['delete']);

    // حذف الملفات المرفقة مع السجل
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
    header("Location: crud.php?section=$section");
    exit;
}

// البحث
$search = $_GET['search'] ?? '';
if ($search) {
    $stmt = $pdo->prepare("SELECT * FROM records WHERE section = ? AND (title LIKE ? OR description LIKE ?) ORDER BY created_at DESC");
    $stmt->execute([$section, "%$search%", "%$search%"]);
} else {
    $stmt = $pdo->prepare("SELECT * FROM records WHERE section = ? ORDER BY created_at DESC");
    $stmt->execute([$section]);
}
$records = $stmt->fetchAll();

// تعديل سجل
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit']) && $canEdit) {
    $id = intval($_POST['id']);
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';

    // جلب الحالة القديمة من قاعدة البيانات
    $stmtOld = $pdo->prepare("SELECT status, image, excel_file, pdf_file FROM records WHERE id = ? AND section = ?");
    $stmtOld->execute([$id, $section]);
    $old = $stmtOld->fetch();

    if ($role === 'admin' || $role === $section.'_admin') {
        $status = $_POST['status'] ?? 'تحت الدراسة';
    } else {
        $status = $old['status']; // الموظف لا يمكنه تغيير الحالة
    }

    // رفع ملفات جديدة مع حذف القديمة إذا تم رفع ملف جديد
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

    $stmt = $pdo->prepare("UPDATE records SET title = ?, description = ?, status = ?, updated_by = ?, updated_at = NOW(), image = ?, excel_file = ?, pdf_file = ? WHERE id = ? AND section = ?");
    $stmt->execute([$title, $description, $status, $_SESSION['user']['id'], $imageFile, $excelFile, $pdfFile, $id, $section]);

    header("Location: crud.php?section=$section");
    exit;
}
?>

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8" />
    <title>إدارة <?php echo htmlspecialchars($section); ?></title>
</head>
<body>

<h2>إدارة قسم: <?php echo htmlspecialchars($section); ?></h2>
<a href="dashboard.php">العودة إلى لوحة التحكم</a><br><br>

<!-- نموذج البحث -->
<form method="get" action="">
    <input type="hidden" name="section" value="<?php echo htmlspecialchars($section); ?>">
    <input type="text" name="search" placeholder="بحث..." value="<?php echo htmlspecialchars($search); ?>">
    <button type="submit">بحث</button>
</form>

<?php if ($canEdit): ?>
<!-- نموذج الإضافة -->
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
    <?php endif; ?>

    <button type="submit" name="add">إضافة</button>
</form>
<?php endif; ?>

<!-- جدول عرض السجلات -->
<table border="1" cellpadding="5" cellspacing="0">
    <thead>
        <tr>
            <th>العنوان</th>
            <th>الوصف</th>
            <th>الصورة</th>
            <th>ملف Excel</th>
            <th>ملف PDF</th>
            <th>الحالة</th>
            <th>تاريخ الإنشاء</th>
            <?php if ($role === 'admin' || $role === $section.'_admin'): ?>
                <th>أنشئ بواسطة</th>
                <th>تم التحديث بواسطة</th>
            <?php endif; ?>
            <th>تاريخ آخر تحديث</th>
            <?php if ($canEdit): ?><th>إجراءات</th><?php endif; ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach($records as $rec): ?>
        <tr>
            <td><?php echo htmlspecialchars($rec['title']); ?></td>
            <td><?php echo htmlspecialchars($rec['description']); ?></td>

            <td>
                <?php if ($rec['image']): ?>
                    <img src="uploads/images/<?php echo htmlspecialchars($rec['image']); ?>" alt="صورة" style="max-width:100px; max-height:100px;">
                <?php else: ?>
                    لا توجد صورة
                <?php endif; ?>
            </td>
            <td>
                <?php if ($rec['excel_file']): ?>
                    <a href="uploads/excel/<?php echo htmlspecialchars($rec['excel_file']); ?>" target="_blank">تحميل Excel</a>
                <?php else: ?>
                    لا يوجد ملف
                <?php endif; ?>
            </td>
            <td>
                <?php if ($rec['pdf_file']): ?>
                    <a href="uploads/pdf/<?php echo htmlspecialchars($rec['pdf_file']); ?>" target="_blank">تحميل PDF</a>
                <?php else: ?>
                    لا يوجد ملف
                <?php endif; ?>
            </td>

            <td><?php echo htmlspecialchars($rec['status']); ?></td>
            <td><?php echo htmlspecialchars($rec['created_at']); ?></td>

            <?php if ($role === 'admin' || $role === $section.'_admin'): ?>
                <td><?php echo getUserNameById($pdo, $rec['created_by']); ?></td>
                <td><?php echo getUserNameById($pdo, $rec['updated_by']); ?></td>
            <?php endif; ?>

            <td><?php echo htmlspecialchars($rec['updated_at']); ?></td>

            <?php if ($canEdit): ?>
            <td>
                <!-- نموذج التعديل -->
                <form method="post" enctype="multipart/form-data" style="display:inline-block;">
                    <input type="hidden" name="id" value="<?php echo $rec['id']; ?>">
                    <input type="text" name="title" value="<?php echo htmlspecialchars($rec['title']); ?>" required>
                    <input type="text" name="description" value="<?php echo htmlspecialchars($rec['description']); ?>">
                    
                    <?php if ($role === 'admin' || $role === $section.'_admin'): ?>
                    <select name="status">
                        <option value="تحت الدراسة" <?php if($rec['status']=='تحت الدراسة') echo 'selected'; ?>>تحت الدراسة</option>
                        <option value="مكتمل" <?php if($rec['status']=='مكتمل') echo 'selected'; ?>>مكتمل</option>
                        <option value="مرفوض" <?php if($rec['status']=='مرفوض') echo 'selected'; ?>>مرفوض</option>
                    </select>
                    <?php else: ?>
                    <input type="hidden" name="status" value="<?php echo htmlspecialchars($rec['status']); ?>">
                    <?php endif; ?>

                    <input type="file" name="image" accept="image/*">
                    <input type="file" name="excel_file" accept=".xls,.xlsx">
                    <input type="file" name="pdf_file" accept=".pdf">
                    <button type="submit" name="edit">تعديل</button>
                </form>

                <?php if ($canDelete): ?>
                <!-- رابط الحذف -->
                <a href="?section=<?php echo htmlspecialchars($section); ?>&delete=<?php echo $rec['id']; ?>" onclick="return confirm('هل أنت متأكد من الحذف؟');" style="color:red;">حذف</a>
                <?php endif; ?>
            </td>
            <?php endif; ?>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

</body>
</html>
