<?php
require_once "../includes/db.php";
session_start();

// صلاحية الوصول
$allowedRoles = ['admin', 'production_admin', 'inventory_admin', 'purchases_admin', 'sales_admin', 'accounting_admin', 'hr_admin'];
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], $allowedRoles)) {
    die("ليس لديك صلاحية للوصول إلى هذه الصفحة.");
}

$currentRole = $_SESSION['user']['role'];
$currentSection = $_SESSION['user']['section'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    $section = $_POST['section'] ?? null;

    // التحقق
    if (empty($username) || empty($password) || empty($role)) {
        $error = "يرجى تعبئة جميع الحقول المطلوبة";
    } else {
        // تحقق من تكرار اسم المستخدم
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $error = "اسم المستخدم موجود مسبقاً";
        } else {
            // إذا لم يكن admin، اجعل الدور ضمن نفس القسم فقط
            if ($currentRole !== 'admin') {
                $allowedRolesInSection = [
                    str_replace('_admin', '', $currentRole) // مثلاً: production
                ];
                if (!in_array($role, $allowedRolesInSection)) {
                    $error = "لا يمكنك إنشاء مستخدم بهذا الدور.";
                } else {
                    $section = str_replace('_admin', '', $currentRole); // إجبارياً
                }
            }

            if (empty($error)) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, password, role, section) VALUES (?, ?, ?, ?)");
                $stmt->execute([$username, $hash, $role, $section]);
                $success = "تم إنشاء الحساب بنجاح.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8" />
    <title>تسجيل حساب جديد</title>
</head>
<body>
<h2>تسجيل حساب جديد</h2>

<?php if (!empty($error)) echo "<p style='color:red;'>$error</p>"; ?>
<?php if (!empty($success)) echo "<p style='color:green;'>$success</p>"; ?>

<form method="post" action="">
    <label>اسم المستخدم: <input type="text" name="username" required /></label><br><br>
    <label>كلمة المرور: <input type="password" name="password" required /></label><br><br>

    <label>الدور:
        <select name="role" required onchange="toggleSection(this.value)">
            <option value="">اختر الدور</option>
            <?php if ($currentRole === 'admin'): ?>
                <option value="admin">مسؤول عام</option>
                <option value="production_admin">مسؤول قسم الإنتاج</option>
                <option value="inventory_admin">مسؤول قسم المخزون</option>
                <option value="purchases_admin">مسؤول قسم المشتريات</option>
                <option value="sales_admin">مسؤول قسم المبيعات</option>
                <option value="accounting_admin">مسؤول قسم المحاسبة</option>
                <option value="hr_admin">مسؤول قسم الموارد البشرية</option>
                <option value="production">موظف قسم الإنتاج</option>
                <option value="inventory">موظف قسم المخزون</option>
                <option value="purchases">موظف قسم المشتريات</option>
                <option value="sales">موظف قسم المبيعات</option>
                <option value="accounting">موظف قسم المحاسبة</option>
                <option value="hr">موظف قسم الموارد البشرية</option>
                <option value="employee">موظف عادي</option>
            <?php else: ?>
                <option value="<?= str_replace('_admin', '', $currentRole) ?>">
                    موظف قسم <?= strtoupper(str_replace('_admin', '', $currentRole)) ?>
                </option>
            <?php endif; ?>
        </select>
    </label><br><br>

    <?php if ($currentRole === 'admin'): ?>
    <label id="sectionLabel">
        القسم:
        <select name="section">
            <option value="">اختر القسم</option>
            <option value="production">الإنتاج</option>
            <option value="inventory">المخزون</option>
            <option value="purchases">المشتريات</option>
            <option value="sales">المبيعات</option>
            <option value="accounting">المحاسبة</option>
            <option value="hr">الموارد البشرية</option>
        </select>
    </label><br><br>
    <?php endif; ?>

    <button type="submit">تسجيل</button>
</form>

<script>
function toggleSection(role) {
    const sectionLabel = document.getElementById('sectionLabel');
    if (sectionLabel) {
        if (role.endsWith('_admin') || ['production','inventory','purchases','sales','accounting','hr','employee'].includes(role)) {
            sectionLabel.style.display = 'block';
        } else {
            sectionLabel.style.display = 'none';
        }
    }
}
</script>

</body>
</html>
