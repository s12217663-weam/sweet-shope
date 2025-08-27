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
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['success'] = false;
    $response['message'] = 'طلب غير صالح';
    echo json_encode($response);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$cart_id = filter_var($data['cart_id'] ?? null, FILTER_VALIDATE_INT);

if (!$cart_id) {
    $response['success'] = false;
    $response['message'] = 'معرف العنصر غير صالح';
    error_log("Invalid cart_id received: " . json_encode($data), 3, "errors.log");
    echo json_encode($response);
    exit;
}

try {
    // التحقق مما إذا كان العنصر موجودًا وينتمي للمستخدم
    $stmt = $pdo->prepare("SELECT id FROM cart WHERE id = ? AND user_id = ?");
    $stmt->execute([$cart_id, $user_id]);
    $cart_item = $stmt->fetch();

    if (!$cart_item) {
        $response['success'] = false;
        $response['message'] = 'العنصر غير موجود في السلة';
        error_log("Cart item not found for cart_id: $cart_id, user_id: $user_id", 3, "errors.log");
        echo json_encode($response);
        exit;
    }

    // إزالة العنصر من السلة
    $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmt->execute([$cart_id, $user_id]);

    // جلب عدد العناصر المتبقية في السلة
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM cart WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $cart_count = $stmt->fetch()['count'];

    $response['success'] = true;
    $response['message'] = 'تمت إزالة العنصر من السلة';
    $response['cart_count'] = $cart_count;
} catch (PDOException $e) {
    error_log("Error removing from cart: " . $e->getMessage(), 3, "errors.log");
    $response['success'] = false;
    $response['message'] = 'خطأ أثناء إزالة العنصر';
}

echo json_encode($response);
?>