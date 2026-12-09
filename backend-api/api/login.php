<?php
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(405, false, "Method tidak diizinkan");
}

$input = json_decode(file_get_contents("php://input"), true);
$email = trim($input['email'] ?? '');
$password = $input['password'] ?? '';

$errors = [];
if (empty($email)) $errors['email'] = "Email wajib diisi";
if (empty($password)) $errors['password'] = "Password wajib diisi";
if (!empty($errors)) sendResponse(422, false, "Validasi gagal", null, $errors);

$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    sendResponse(401, false, "Email atau password salah");
}

$token = bin2hex(random_bytes(32));
$update = $pdo->prepare("UPDATE users SET api_token = ? WHERE id = ?");
$update->execute([$token, $user['id']]);

unset($user['password_hash']);
$user['api_token'] = $token;

sendResponse(200, true, "Login berhasil", $user);