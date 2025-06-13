<?php
session_start();

// إذا كان المستخدم مسجلاً بالفعل، يتم توجيهه
if (isset($_SESSION['user'])) {
    header("Location: ../pages/dashboard.php");
    exit;
}

require_once "../includes/db.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = "يرجى إدخال اسم المستخدم وكلمة المرور.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            unset($user['password']);
            $_SESSION['user'] = $user;
            $_SESSION['role'] = $user['role'];
            $_SESSION['username'] = $user['username'];

            header("Location: ../pages/dashboard.php");
            exit;
        } else {
            $error = "اسم المستخدم أو كلمة المرور غير صحيحة.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8" />
    <title>تسجيل الدخول</title>
</head>
<body>
<h2>تسجيل الدخول</h2>

<?php if (!empty($error)) echo "<p style='color:red;'>$error</p>"; ?>

<form method="post" action="">
    <label>اسم المستخدم: <input type="text" name="username" required /></label><br><br>
    <label>كلمة المرور: <input type="password" name="password" required /></label><br><br>
    <button type="submit">دخول</button>
</form>

</body>
</html>
