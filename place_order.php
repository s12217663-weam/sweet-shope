<?php
global $pdo;
require 'config.php';
session_start();

// لو المستخدم مش داخل، رجعه على صفحة التسجيل
if (empty($_SESSION['user_id'])) {
    header("Location: sign_up.php?next=checkout.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$full_name = $_POST['full_name'] ?? '';
$phone = $_POST['phone'] ?? '';
$address = $_POST['address'] ?? '';
$note = $_POST['note'] ?? '';
$payment_method = $_POST['payment_method'] ?? 'cod';

// تحقق من صحة البيانات
if (empty($full_name) || empty($phone) || empty($address)) {
    die(json_encode(['success' => false, 'message' => 'يرجى إدخال جميع الحقول المطلوبة']));
}

// جلب عناصر السلة
$stmt = $pdo->prepare("
    SELECT c.product_id, c.quantity, c.note, c.selected_image AS image, c.price
    FROM cart c
    WHERE c.user_id = ?
");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($cart_items)) {
    die(json_encode(['success' => false, 'message' => 'السلة فارغة']));
}

// حساب المجموع
$total = 0.0;
foreach ($cart_items as $item) {
    $total += (float)$item['price'] * (int)$item['quantity'];
}

try {
    // بدء المعاملة
    $pdo->beginTransaction();

    // إنشاء الطلب
    $stmt = $pdo->prepare("
        INSERT INTO orders (user_id, full_name, phone, address, note, total, payment_method, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
    ");
    $stmt->execute([$user_id, $full_name, $phone, $address, $note, $total, $payment_method]);
    $order_id = $pdo->lastInsertId();

    // نسخ عناصر السلة إلى order_items
    $stmt = $pdo->prepare("
    INSERT INTO order_items (order_id, product_id, quantity, price, note, selected_image)
    VALUES (?, ?, ?, ?, ?, ?)
");
    foreach ($cart_items as $item) {
        $stmt->execute([
            $order_id,
            $item['product_id'],
            $item['quantity'],
            $item['price'],
            $item['note'],
            $item['image'] // استخدم 'image' لأنه تم إعادة تسمية selected_image في الاستعلام
        ]);
    }

    // حذف السلة بعد إتمام الطلب
    $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
    $stmt->execute([$user_id]);

    // تأكيد المعاملة
    $pdo->commit();

    // إعادة توجيه إلى thankyou.php
    header("Location: thank_you.php?order_id=$order_id");
    exit;
} catch (Exception $e) {
    $pdo->rollBack();
    die(json_encode(['success' => false, 'message' => 'خطأ في إتمام الطلب: ' . $e->getMessage()]));
}
?>