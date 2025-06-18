<?php
require_once "../includes/auth.php"; // ✅ إعدادات الجلسة وCORS وJSON

// ✅ السماح فقط بطلبات POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode([
        'success' => false,
        'message_key' => 'error.method_not_allowed'
    ]);
    exit;
}

// ✅ إنهاء الجلسة
session_unset();
session_destroy();

echo json_encode([
    'success' => true,
    'message_key' => 'message.logout_success'
]);
