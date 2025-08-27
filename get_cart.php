<?php
global $pdo;
session_start();
require 'config.php';

header('Content-Type: application/json');

$user_id = $_POST['user_id'] ?? $_SESSION['user_id'] ?? null;

if (!$user_id) {
    echo json_encode(['success' => false, 'message' => 'المستخدم غير مسجل']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT c.id, c.quantity, c.note, c.selected_image AS image,
               p.id AS product_id, p.title, p.original_price, p.discounted_price,
               c.price
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
        ORDER BY c.id DESC
    ");
    $stmt->execute([$user_id]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'cart_items' => $cart_items
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'خطأ في قاعدة البيانات: ' . $e->getMessage()]);
}
?>