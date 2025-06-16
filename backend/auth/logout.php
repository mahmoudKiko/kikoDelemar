<?php
require_once "../includes/auth.php"; // ✅ توريث إعدادات الجلسة وCORS وJSON

// ✅ التأكد من أن الطلب من نوع POST فقط
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['error' => 'الطريقة غير مسموحة.']);
    exit;
}

// ✅ إنهاء الجلسة
session_unset();
session_destroy();

echo json_encode([
    'message' => 'تم تسجيل الخروج بنجاح.'
]);
