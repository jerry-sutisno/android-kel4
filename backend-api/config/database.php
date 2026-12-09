<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$host = "localhost";
$db_name = "db_logbook_magang";
$username = "root";
$password = "jery1";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    sendResponse(500, false, "Koneksi database gagal: " . $e->getMessage());
}

// Amplop JSON Standar Wajib sesuai Soal UAS
function sendResponse($httpCode, $status, $message, $data = null, $errors = null, $meta = null)
{
    http_response_code($httpCode);
    echo json_encode([
        "status" => $status,
        "message" => $message,
        "data" => $data,
        "errors" => $errors,
        "meta" => $meta
    ]);
    exit;
}

// Middleware Cek Bearer Token
function getAuthenticatedUser($pdo)
{
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    if (!preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
        sendResponse(401, false, "Token autentikasi tidak ditemukan");
    }
    $stmt = $pdo->prepare("SELECT id, nama, nim_nip, email, role, instansi_mitra FROM users WHERE api_token = ?");
    $stmt->execute([$matches[1]]);
    $user = $stmt->fetch();
    if (!$user) {
        sendResponse(401, false, "Token sesi tidak valid atau kedaluwarsa");
    }
    return $user;
}
