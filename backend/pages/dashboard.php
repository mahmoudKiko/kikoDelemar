<?php
require_once "../includes/auth.php";
requireLogin();

if (
    !isset($_SESSION['user']['username']) ||
    !isset($_SESSION['user']['role'])
) {
    http_response_code(401);
    echo json_encode(['error' => 'session.invalid']);
    exit;
}

$user = $_SESSION['user'];
$username = htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8');
$role = htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8');
$section = isset($user['section']) ? htmlspecialchars($user['section'], ENT_QUOTES, 'UTF-8') : null;

// المفاتيح بدلاً من النصوص
$sections = [
    'accounting' => 'section.accounting',
    'production' => 'section.production',
    'purchases' => 'section.purchases',
    'inventory' => 'section.inventory',
    'sales' => 'section.sales',

    'hr' => 'section.hr'
];

$links = [];

if ($role === 'admin') {
    foreach ($sections as $key => $labelKey) {
        $links[] = [
            'label' => $labelKey,
            'section' => $key,
            'url' => "/sections/$key/list"
        ];
    }
} elseif (strpos($role, '_admin') !== false && isset($sections[$section])) {
    $links[] = [
        'label' => $sections[$section],
        'section' => $section,
        'url' => "/sections/$section/list"
    ];
} elseif (array_key_exists($role, $sections)) {
    $links[] = [
        'label' => $sections[$role],
        'section' => $role,
        'url' => "/sections/$role/list"
    ];
} elseif ($role === 'employee' && isset($sections[$section])) {
    $links[] = [
        'label' => $sections[$section],
        'section' => $section,
        'url' => "/sections/$section/list"
    ];
}

if ($role === 'admin' || strpos($role, '_admin') !== false) {
    $links[] = [
        'label' => 'link.create_account',
        'url' => '/auth/register'
    ];
}

echo json_encode([
    'user' => [
        'username' => $username,
        'role' => $role,
        'section' => $section
    ],
    'links' => $links
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
