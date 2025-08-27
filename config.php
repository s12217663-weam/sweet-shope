<?php


$host = 'localhost';
$dbname = 'sweet_sweet';
$username = 'ws';
$password = '1230';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage(), 3, "errors.log");
    die("Failed to connect to the database. Please try again later.");
}

// دالة لتوليد توكن (لو بدك تستخدمها لاحقًا)
function generateToken($user_id) {
    global $pdo;
    $token = bin2hex(openssl_random_pseudo_bytes(32));
    $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
    $stmt = $pdo->prepare('UPDATE users SET token = ?, token_expiry = ? WHERE id = ?');
    $stmt->execute([$token, $expiry, $user_id]);
    return $token;
}
?>