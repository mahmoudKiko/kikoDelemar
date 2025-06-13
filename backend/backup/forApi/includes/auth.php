<?php
// auth.php
session_start();
require_once "db.php";

function isLoggedIn() {
    return isset($_SESSION['user']);
}

function checkPermission($section) {
    $role = $_SESSION['user']['role'] ?? null;
    if ($role === 'admin') return true; // مسؤول عام له كل الصلاحيات
    if ($role === $section.'_admin') return true; // مسؤول القسم
    if ($role === 'employee' && $_SESSION['user']['section'] === $section) return true; // موظف قسم
    if ($role === $section) return true; // مستخدم قسم عادي
    return false;
}

// لمنع الوصول للصفحات بدون تسجيل دخول
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: ../auth/login.php");
        exit;
    }
}
