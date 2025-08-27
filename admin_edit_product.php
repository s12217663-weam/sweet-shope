<?php
global $pdo;
require 'config.php';
session_start();
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: ../sign_in.php");
    exit;
}
$id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("UPDATE products SET title=?, description=?, weight=?, original_price=?, discounted_price=?, category=?, image=? WHERE id=?");
    $stmt->execute([
        $_POST['title'],
        $_POST['description'],
        $_POST['weight'],
        $_POST['original_price'],
        $_POST['discounted_price'],
        $_POST['category'],
        $_POST['image'],
        $id
    ]);
    header("Location: admin_products.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>تعديل منتج</title>
</head>
<body>
<h2>تعديل منتج</h2>
<form method="post">
    <label>العنوان:</label><br><input name="title" value="<?= htmlspecialchars($product['title']) ?>"><br>
    <label>الوصف:</label><br><textarea name="description"><?= htmlspecialchars($product['description']) ?></textarea><br>
    <label>الوزن:</label><br><input name="weight" value="<?= htmlspecialchars($product['weight']) ?>"><br>
    <label>السعر الأصلي:</label><br><input name="original_price" type="number" value="<?= $product['original_price'] ?>"><br>
    <label>السعر بعد الخصم:</label><br><input name="discounted_price" type="number" value="<?= $product['discounted_price'] ?>"><br>
    <label>التصنيف:</label><br><input name="category" value="<?= htmlspecialchars($product['category']) ?>"><br>
    <label>رابط الصورة:</label><br><input name="image" value="<?= htmlspecialchars($product['image']) ?>"><br><br>
    <button type="submit">تحديث</button>
</form>
</body>
</html>