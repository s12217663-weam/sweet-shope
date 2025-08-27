<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($pdo)) {
    http_response_code(500);
    echo json_encode(['message' => 'لم يتم تهيئة اتصال قاعدة البيانات']);
    exit;
}

$authHeader = isset($_SERVER['HTTP_AUTHORIZATION']) ? $_SERVER['HTTP_AUTHORIZATION'] : '';
$token = str_replace('Bearer ', '', $authHeader);
$userId = verifyToken($token);

if (!$userId) {
    http_response_code(401);
    echo json_encode(['message' => 'التوثيق مطلوب']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(['message' => 'طريقة الطلب غير مدعومة']);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT c.id, c.product_id, c.quantity, c.note, p.original_price ,p.discounted_price 
                           FROM cart c JOIN products p ON c.product_id = p.id 
                           WHERE c.user_id = ?');
    $stmt->execute([$userId]);
    $cart = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($cart)) {
        echo json_encode(['message' => 'العربة فارغة']);
        exit;
    }

    $total = 0;
    foreach ($cart as $item) {
       $customizations = json_decode($item['customization'], true);
        if (!is_array($customizations)) {
           $customizations = [];
        }
       $additionalCost = 0;
       foreach ($customizations as $cust) {
            if (isset($cust['id'])) {
               $stmt = $pdo->prepare('SELECT additional_cost FROM product_customizations WHERE id = ?');
               $stmt->execute([$cust['id']]);
               $cost = $stmt->fetchColumn();
               $additionalCost += $cost !== false ? $cost : 0;
           }
        }
        $total += ($item['original_price'] + $additionalCost) * $item['quantity'];
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare('INSERT INTO orders (user_id, total) VALUES (?, ?)');
    $stmt->execute([$userId, $total]);
    $orderId = $pdo->lastInsertId();

    $stmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, price, note) VALUES (?, ?, ?, ?, ?)');
    foreach ($cart as $item) {
        $customizations = json_decode($item['customization'], true);
        if (!is_array($customizations)) {
            $customizations = [];
        }
        $additionalCost = 0;
        foreach ($customizations as $cust) {
            if (isset($cust['id'])) {
                $stmtCost = $pdo->prepare('SELECT additional_cost FROM product_customizations WHERE id = ?');
                $stmtCost->execute([$cust['id']]);
                $cost = $stmtCost->fetchColumn();
                $additionalCost += $cost !== false ? $cost : 0;
            }
        }
        $stmt->execute([$orderId, $item['product_id'], $item['quantity'], $item['discounted_price'] + $additionalCost, $item['note'], $item['customization']]);
    }

    $stmt = $pdo->prepare('DELETE FROM cart WHERE user_id = ?');
    $stmt->execute([$userId]);

    $pdo->commit();
    echo json_encode(['message' => 'تم إنشاء الطلب بنجاح']);
} catch (PDOException $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['message' => 'خطأ في إنشاء الطلب', 'error' => $e->getMessage()]);
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['message' => 'خطأ عام', 'error' => $e->getMessage()]);
}
?>