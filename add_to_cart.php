<?php
global $pdo;
session_start();
require 'config.php';

header('Content-Type: application/json');

$user_id = $_POST['user_id'] ?? $_SESSION['user_id'] ?? null;
$product_id = $_POST['product_id'] ?? null;
$quantity = (int)($_POST['quantity'] ?? 1);
$image = $_POST['image'] ?? '';
$note = $_POST['note'] ?? '';
$from_discounts = $_POST['from_discounts'] ?? false; // تحديد ما إذا كان من صفحة التخفيضات

if (!$user_id || !$product_id || $quantity < 1) {
    echo json_encode(['success' => false, 'message' => 'بيانات غير صالحة']);
    exit;
}

// جلب السعر مع التحقق من التخفيض
$stmt = $pdo->prepare("
    SELECT id, title, original_price, discounted_price
    FROM products
    WHERE id = ?
");
$stmt->execute([$product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    echo json_encode(['success' => false, 'message' => 'المنتج غير موجود']);
    exit;
}

// اختيار السعر: استخدم discounted_price إذا كان من صفحة التخفيضات وصالحًا
$price = $product['original_price'];
if ($from_discounts && !is_null($product['discounted_price']) && $product['discounted_price'] > 0 && $product['discounted_price'] < $product['original_price']) {
    $price = $product['discounted_price'];
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO cart (user_id, product_id, quantity, price, selected_image, note)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$user_id, $product_id, $quantity, $price, $image ?: null, $note]);
    echo json_encode(['success' => true, 'message' => 'تمت الإضافة إلى السلة']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'خطأ في قاعدة البيانات: ' . $e->getMessage()]);
}
?>