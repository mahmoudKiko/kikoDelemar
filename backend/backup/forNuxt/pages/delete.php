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

if ($role !== 'admin' && $role !== $section.'_admin') {
    die("ليس لديك صلاحية الحذف.");
}

$id = intval($_GET['id']);

$stmt = $pdo->prepare("DELETE FROM records WHERE id = ? AND (section = ? OR target_section = ?)");
$stmt->execute([$id, $cleanSection, $cleanSection]);

header("Location: list.php?section=$section");
exit;
?>
