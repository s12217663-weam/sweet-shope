<?php
global $pdo;
require 'config.php';
session_start();

$user_id = $_SESSION['user_id'] ?? null;
$response = [];

header('Content-Type: application/json'); // التأكد من تعيين نوع المحتوى دائمًا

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
$product_id = filter_var($data['product_id'] ?? null, FILTER_VALIDATE_INT);

if (!$product_id) {
    $response['success'] = false;
    $response['message'] = 'معرف المنتج غير صالح';
    echo json_encode($response);
    exit;
}

try {
    // التحقق مما إذا كان المنتج مفضلاً
    $stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$user_id, $product_id]);
    $existing = $stmt->fetch();

    if ($existing) {
        // إزالة من المفضلات
        $stmt = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$user_id, $product_id]);
        $response['success'] = true;
        $response['message'] = 'تمت إزالة المنتج من المفضلة';
        $response['is_favorited'] = false;
    } else {
        // إضافة إلى المفضلات
        $stmt = $pdo->prepare("INSERT INTO favorites (user_id, product_id, created_at) VALUES (?, ?, NOW())");
        $stmt->execute([$user_id, $product_id]);
        $response['success'] = true;
        $response['message'] = 'تمت الإضافة إلى المفضلة';
        $response['is_favorited'] = true;
    }
} catch (PDOException $e) {
    error_log("Error updating favorites: " . $e->getMessage(), 3, "errors.log");
    $response['success'] = false;
    $response['message'] = 'خطأ في قاعدة البيانات';
    echo json_encode($response);
    exit;
}

echo json_encode($response);
?>