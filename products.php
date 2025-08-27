<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($pdo)) {
    echo json_encode(['error' => 'لم يتم تهيئة اتصال قاعدة البيانات']);
    exit;
}

$category = isset($_GET['category']) ? $_GET['category'] : '';
$sql = 'SELECT p.* FROM products p';
$params = [];
if ($category) {
    if ($category === 'تخفيضات') {
        $sql .= ' WHERE p.discounted_price < p.original_price';
    } else {
        $sql .= ' WHERE p.category = ?';
        $params[] = $category;
    }
}

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($products as &$product) {
        $stmt = $pdo->prepare('SELECT id, type, option_name, additional_cost FROM product_customizations WHERE product_id = ?');
        $stmt->execute([$product['id']]);
        $product['customizations'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    echo json_encode($products);
} catch (PDOException $e) {
    echo json_encode(['error' => 'خطأ في قاعدة البيانات: ' . $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['error' => 'خطأ عام: ' . $e->getMessage()]);
}
?>