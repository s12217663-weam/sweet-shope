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

try {
    if ($method === 'GET') {
        $stmt = $pdo->prepare('SELECT c.id, c.product_id, c.quantity, c.note, c.customization, p.title, p.description, p.image, p.discounted_price 
                               FROM cart c JOIN products p ON c.product_id = p.id 
                               WHERE c.user_id = ?');
        $stmt->execute([$userId]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } elseif ($method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        $productId = isset($data['product_id']) ? $data['product_id'] : 0;
        $quantity = isset($data['quantity']) ? $data['quantity'] : 1;
        $note = isset($data['note']) ? $data['note'] : '';
        $customization = json_encode(isset($data['customization']) ? $data['customization'] : []);

        if ($productId <= 0) {
            http_response_code(400);
            echo json_encode(['message' => 'معرف المنتج غير صالح']);
            exit;
        }

        $stmt = $pdo->prepare('INSERT INTO cart (user_id, product_id, quantity, note, customization) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$userId, $productId, $quantity, $note, $customization]);
        echo json_encode(['message' => 'تمت الإضافة إلى العربة']);
    } elseif ($method === 'DELETE') {
        $id = isset($_GET['id']) ? $_GET['id'] : 0;
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['message' => 'معرف العنصر غير صالح']);
            exit;
        }

        $stmt = $pdo->prepare('DELETE FROM cart WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        echo json_encode(['message' => 'تم الحذف من العربة']);
    } else {
        http_response_code(405);
        echo json_encode(['message' => 'طريقة الطلب غير مدعومة']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['message' => 'خطأ في قاعدة البيانات: ' . $e->getMessage()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['message' => 'خطأ عام: ' . $e->getMessage()]);
}
?>