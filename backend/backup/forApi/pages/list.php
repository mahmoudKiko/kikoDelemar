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

$search = $_GET['search'] ?? '';
$time_filter = $_GET['time_filter'] ?? 'all';

$dateCondition = "";
switch ($time_filter) {
    case 'day':
        $dateCondition = "AND DATE(r.created_at) = CURDATE()";
        break;
    case 'week':
        $dateCondition = "AND YEARWEEK(r.created_at, 1) = YEARWEEK(CURDATE(), 1)";
        break;
    case 'month':
        $dateCondition = "AND MONTH(r.created_at) = MONTH(CURDATE()) AND YEAR(r.created_at) = YEAR(CURDATE())";
        break;
    case 'all':
    default:
        $dateCondition = "";
        break;
}

$params = [':section' => $cleanSection];
$whereClause = "(r.section = :section OR r.target_section = :section)";

if ($search) {
    $whereClause .= " AND (r.title LIKE :search OR r.description LIKE :search OR r.comment LIKE :search)";
    $params[':search'] = "%$search%";
}

// استعلام مع JOIN لجلب أسماء المستخدمين لكل من created_by و updated_by
$query = "
    SELECT r.*, 
           u_create.username AS created_by_username, 
           u_update.username AS updated_by_username
    FROM records r
    LEFT JOIN users u_create ON r.created_by = u_create.id
    LEFT JOIN users u_update ON r.updated_by = u_update.id
    WHERE $whereClause
    $dateCondition
    ORDER BY r.created_at DESC
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$records = $stmt->fetchAll();

// صلاحية التعديل بناءً على الدور والسجل
function canEditRecord($record, $role, $section, $userId) {
    $cleanSection = str_replace('_admin', '', $section);

    // أي دور ينتهي بـ _admin أو admin يقدر يعدل أي سجل
    if ($role === 'admin' || substr($role, -6) === '_admin') {
        return true;
    }

    // الموظف العادي يقدر يعدل السجلات التابعة لقسمه والتي هو منشئها
    if ($role === $cleanSection) {
        return $record['section'] === $cleanSection && $record['created_by'] == $userId;
    }

    return false;
}

// صلاحية الحذف للمسؤولين فقط
function canDeleteRecord($role, $section) {
    return $role === 'admin' || $role === $section . '_admin';
}

$imageDir = "uploads/images/";
$excelDir = "uploads/excel/";
$pdfDir = "uploads/pdf/";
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

    <select name="time_filter" onchange="this.form.submit()">
        <option value="all" <?= $time_filter == 'all' ? 'selected' : '' ?>>الكل</option>
        <option value="day" <?= $time_filter == 'day' ? 'selected' : '' ?>>اليوم</option>
        <option value="week" <?= $time_filter == 'week' ? 'selected' : '' ?>>الأسبوع</option>
        <option value="month" <?= $time_filter == 'month' ? 'selected' : '' ?>>الشهر</option>
    </select>

    <button type="submit">بحث</button>
</form>

<?php if ($role === 'admin' || $role === $cleanSection . '_admin' || $role === $cleanSection): ?>
    <a href="add.php?section=<?php echo htmlspecialchars($section); ?>">إضافة سجل جديد</a>
<?php endif; ?>

<hr>

<h3>السجلات</h3>
<table border="1" cellpadding="5" cellspacing="0" style="text-align: center;">
    <thead>
        <tr>
            <th>العنوان</th>
            <th>الوصف</th>
            <th>التعليق أو الملاحظة</th>
            <th>الحالة</th>
            <th>القسم</th>
            <th>القسم المستهدف</th>
            <th>إنشئ بواسطة</th>
            <th>آخر تعديل بواسطة</th>
            <th>تاريخ الإنشاء</th>
            <th>تاريخ التحديث</th>
            <th>صورة</th>
            <th>Excel</th>
            <th>PDF</th>
            <th>العمليات</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($records as $rec): ?>
        <tr>
            <td><?php echo htmlspecialchars($rec['title']); ?></td>
            <td><?php echo htmlspecialchars($rec['description']); ?></td>
            <td><?php echo htmlspecialchars($rec['comment'] ?? ''); ?></td>
            <td><?php echo htmlspecialchars($rec['status']); ?></td>
            <td><?php echo htmlspecialchars($rec['section']); ?></td>
            <td><?php echo htmlspecialchars($rec['target_section']); ?></td>
            <td><?php echo htmlspecialchars($rec['created_by_username'] ?? 'غير معروف'); ?></td>
            <td><?php echo htmlspecialchars($rec['updated_by_username'] ?? 'غير معروف'); ?></td>
            <td><?php echo $rec['created_at']; ?></td>
            <td><?php echo $rec['updated_at']; ?></td>
            <td>
                <?php if (!empty($rec['image'])): ?>
                    <img src="<?php echo $imageDir . htmlspecialchars($rec['image']); ?>" width="50" alt="صورة">
                <?php endif; ?>
            </td>
            <td>
                <?php if (!empty($rec['excel_file'])): ?>
                    <a href="<?php echo $excelDir . htmlspecialchars($rec['excel_file']); ?>" target="_blank">عرض Excel</a>
                <?php endif; ?>
            </td>
            <td>
                <?php if (!empty($rec['pdf_file'])): ?>
                    <a href="<?php echo $pdfDir . htmlspecialchars($rec['pdf_file']); ?>" target="_blank">عرض PDF</a>
                <?php endif; ?>
            </td>
            <td>
                <?php if (canEditRecord($rec, $role, $section, $userId)): ?>
                    <a href="edit.php?section=<?php echo htmlspecialchars($section); ?>&id=<?php echo $rec['id']; ?>">تعديل</a>
                <?php endif; ?>
                <?php if (canDeleteRecord($role, $section)): ?>
                    <a href="delete.php?section=<?php echo htmlspecialchars($section); ?>&id=<?php echo $rec['id']; ?>" onclick="return confirm('هل أنت متأكد من الحذف؟');">حذف</a>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

</body>
</html>
