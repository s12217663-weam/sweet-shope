<?php
global $pdo;
require 'config.php';
session_start();

$user_id = $_SESSION['user_id'] ?? null;
$response = [];

header('Content-Type: application/json');

if (!$user_id) {
    $response['success'] = false;
    $response['message'] = 'يرجى تسجيل الدخول أولاً';
    $response['favorites'] = [];
    echo json_encode($response);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT product_id FROM favorites WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $favorites = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $response['success'] = true;
    $response['favorites'] = $favorites;
} catch (PDOException $e) {
    error_log("Error fetching favorites: " . $e->getMessage(), 3, "errors.log");
    $response['success'] = false;
    $response['message'] = 'خطأ أثناء جلب المفضلات';
    $response['favorites'] = [];
}

echo json_encode($response);
?>