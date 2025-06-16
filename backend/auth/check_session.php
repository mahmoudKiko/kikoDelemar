<?php
require_once "../includes/auth.php"; // ✅ يرث الجلسة + CORS + JSON + HTTPS + إخفاء الأخطاء

// ✅ التحقق من الجلسة الحالية
if (isset($_SESSION['user'])) {
    echo json_encode([
        'loggedIn' => true,
        'user' => [
            'id' => $_SESSION['user']['id'] ?? null,
            'username' => $_SESSION['user']['username'] ?? '',
            'role' => $_SESSION['user']['role'] ?? '',
            'section' => $_SESSION['user']['section'] ?? null
        ]
    ]);
} else {
    echo json_encode([
        'loggedIn' => false
    ]);
}
