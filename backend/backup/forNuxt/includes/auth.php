<?php
// auth_api.php
session_start();
require_once "db.php";

// إعداد استجابة JSON
header("Content-Type: application/json");

/**
 * التحقق إذا كان المستخدم مسجل الدخول
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user']);
}

/**
 * التحقق من الصلاحيات بناءً على القسم
 */
function checkPermission(string $section): bool {
    $role = $_SESSION['user']['role'] ?? null;

    if ($role === 'admin') return true; // مسؤول عام
    if ($role === $section . '_admin') return true; // مسؤول قسم
    if ($role === 'employee' && ($_SESSION['user']['section'] ?? '') === $section) return true;
    if ($role === $section) return true; // مستخدم قسم
    return false;
}

/**
 * منع الوصول إن لم يكن المستخدم مسجلًا (بدون redirect)
 */
function requireLogin() {
    if (!isLoggedIn()) {
        http_response_code(401); // Unauthorized
        echo json_encode(['error' => 'يجب تسجيل الدخول أولاً.']);
        exit;
    }
}
