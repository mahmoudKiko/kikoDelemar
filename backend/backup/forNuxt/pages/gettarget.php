<?php
require_once "../includes/auth.php";

requireLogin();


ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header("Access-Control-Allow-Origin: http://localhost:3000");
    header("Access-Control-Allow-Credentials: true");
    header("Access-Control-Allow-Headers: Content-Type");
    header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
    http_response_code(200);
    exit();
}

header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json");



header("Access-Control-Allow-Headers: Content-Type, Authorization");


if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$role = $_SESSION['user']['role'];

//require_once "../includes/db.php";

$stmt = $pdo->prepare("SELECT DISTINCT role FROM users WHERE role LIKE '%admin%'");
$stmt->execute();
$allRoles = $stmt->fetchAll(PDO::FETCH_COLUMN);

$filtered = array_filter($allRoles, fn($r) => $r !== $role);

echo json_encode(["roles" => array_values($filtered)]);
