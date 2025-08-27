<?php
include 'config.php';

header('Content-Type: application/json; charset=utf-8');

$token = isset($_SERVER['HTTP_AUTHORIZATION']) ? $_SERVER['HTTP_AUTHORIZATION'] : '';
$token = str_replace('Bearer ', '', $token);

$user_id = verifyToken($token);
if ($user_id) {
    echo json_encode(['valid' => true, 'user_id' => $user_id]);
} else {
    http_response_code(401);
    echo json_encode(['valid' => false, 'message' => 'Invalid or expired token']);
}
?>