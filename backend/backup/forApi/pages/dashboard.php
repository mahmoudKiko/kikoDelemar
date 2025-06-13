<?php
require_once "../includes/auth.php";
requireLogin();

$user = $_SESSION['user'];
$role = $user['role'];
$section = $user['section'];

$sections = [
    'production' => 'قسم الإنتاج',
    'inventory' => 'قسم المخزون',
    'purchases' => 'قسم المشتريات',
    'sales' => 'قسم المبيعات',
    'accounting' => 'قسم المحاسبة',
    'hr' => 'قسم الموارد البشرية'
];
?>

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8" />
    <title>لوحة التحكم</title>
</head>
<body>
<h2>مرحباً، <?php echo htmlspecialchars($user['username']); ?></h2>
<p>دورك: <?php echo htmlspecialchars($role); ?></p>

<nav>
    <ul>
        <?php
        if ($role === 'admin') {
            foreach ($sections as $key => $name) {
                echo "<li><a href='list.php?section=$key'>$name</a></li>";
            }
        } elseif (strpos($role, '_admin') !== false) {
            $sectionName = $sections[$section] ?? null;
            if ($sectionName) {
                echo "<li><a href='list.php?section=$section'>$sectionName</a></li>";
            }
        } elseif (in_array($role, array_keys($sections))) {
            $sectionName = $sections[$role];
            echo "<li><a href='list.php?section=$role'>$sectionName</a></li>";
        } elseif ($role === 'employee') {
            $sectionName = $sections[$section] ?? "قسم غير معروف";
            echo "<li><a href='list.php?section=$section'>$sectionName</a></li>";
        }

        // رابط إنشاء حساب فقط للمسؤولين
        if ($role === 'admin' || strpos($role, '_admin') !== false) {
            echo "<li><a href='../auth/register.php'>إنشاء حساب جديد</a></li>";
        }
        ?>

        <li><a href="../auth/logout.php">تسجيل الخروج</a></li>
    </ul>
</nav>

</body>
</html>
