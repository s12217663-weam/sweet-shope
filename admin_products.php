<?php
global $pdo;
session_start();
require 'config.php';
if (!isset($_SESSION['is_admin'])) {
    header("Location: sign_in.php");
    exit;
}
$stmt = $pdo->query("SELECT * FROM products");
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <title>إدارة المنتجات</title>
    <style>
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #aaa;
            padding: 8px;
            text-align: center;
        }
        th {
            background-color: #eee;
        }
        a.btn {
            padding: 5px 10px;
            background: #ff6b81;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
        .add-btn {
            display: inline-block;
            margin-bottom: 20px;
            padding: 10px 20px;
            background: green;
            color: white;
            text-decoration: none;
            border-radius: 8px;
        }
        .home-icon {
            position: absolute;
            top: 20px;
            right: 20px; /* بسبب RTL ستكون في أقصى اليمين بصريًا */
            font-size: 24px;
            text-decoration: none;
            background: #fff;
            color: #ff6b81;
            border: 2px solid #ff6b81;
            padding: 8px 50px;
            transition: background 0.3s, color 0.3s;
        }
        .icon
        {
            position: absolute;
            right: 150px; /* بسبب RTL ستكون في أقصى اليمين بصريًا */
            top: 30px;
        }
        .home-icon:hover {
            background: #ff6b81;
            color: #fff;
        }
        .home-iconC {
            position: absolute;
            top: 70px;
            right: 20px; /* بسبب RTL ستكون في أقصى اليمين بصريًا */
            font-size: 18px;
            text-decoration: none;
            background: #fff;
            color: #ff6b81;
            border: 2px solid #ff6b81;
            padding: 8px 50px;
            transition: background 0.3s, color 0.3s;
        }
        .iconC
        {
            position: absolute;
            right: 150px; /* بسبب RTL ستكون في أقصى اليمين بصريًا */
            top: 80px;
        }
        .home-iconC:hover {
            background: #ff6b81;
            color: #fff;
        }
    </style>
</head>
<body>
<div >

    <a href="login.php" class="home-icon" title="الصفحة الرئيسية" >HOME</a>
    <img class="icon" src="img/home.png" alt="home">
</div>

<div >

    <a href="admin_dashboard.php" class="home-iconC" title="لوحة التحكم" >لوحة التحكم</a>
    <img class="iconC" src="img/admin-panel.png" alt="home">
</div>


<h2>إدارة المنتجات</h2>
<a href="admin_add_product.php" class="add-btn">➕ إضافة منتج</a>
<table>
    <tr>
        <th>العنوان</th>
        <th>الوصف</th>
        <th>السعر</th>
        <th>السعر بعد الخصم</th>
        <th>التصنيف</th>
        <th>صورة</th>
        <th>إجراءات</th>
    </tr>
    <?php foreach ($products as $p): ?>
        <tr>
            <td><?= htmlspecialchars($p['title']) ?></td>
            <td><?= htmlspecialchars($p['description']) ?></td>
            <td><?= $p['original_price'] ?>$</td>
            <td><?= $p['discounted_price'] ?>$</td>
            <td><?= htmlspecialchars($p['category']) ?></td>
            <td><img src="<?= htmlspecialchars($p['image']) ?>" width="80"></td>
            <td>
                <a href="admin_edit_product.php?id=<?= $p['id'] ?>" class="btn">تعديل</a>
                <a href="admin_delete_product.php?id=<?= $p['id'] ?>" class="btn" onclick="return confirm('هل أنت متأكد؟')">🗑 حذف</a>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</body>
</html>