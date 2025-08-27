<?php
global $pdo;
include 'config.php';

// عند الضغط على زر "تم"
if (isset($_GET['done']) && is_numeric($_GET['done'])) {
    $orderId = $_GET['done'];
    $updateStmt = $pdo->prepare("UPDATE orders SET status = 'تم' WHERE id = ?");
    $updateStmt->execute([$orderId]);
    header("Location: admin_orders.php"); // إعادة تحميل الصفحة
    exit;
}

// جلب كل الطلبات
$stmt = $pdo->prepare("
    SELECT orders.*, users.email 
    FROM orders 
    JOIN users ON orders.user_id = users.id
    ORDER BY orders.created_at DESC
");
$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <title>إدارة الطلبات</title>
    <style>
        body {
            font-family: Arial;
            direction: rtl;
            padding: 30px;
            background-color: #f0f0f0;
        }

        .home-icon, .home-iconC {
            position: absolute;
            top: 20px;
            font-size: 16px;
            text-decoration: none;
            background: #fff;
            color: #ff6b81;
            border: 2px solid #ff6b81;
            padding: 8px 30px;
            border-radius: 8px;
            transition: background 0.3s, color 0.3s;
        }

        .home-icon {
            right: 20px;
        }

        .home-iconC {
            right: 160px;
        }

        .home-icon:hover,
        .home-iconC:hover {
            background: #ff6b81;
            color: #fff;
        }

        h2 {
            text-align: center;
            margin-bottom: 40px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background-color: #fff;
        }

        th, td {
            padding: 10px;
            text-align: center;
            border: 1px solid #ccc;
        }

        th {
            background-color: #f7f7f7;
        }

        a.done-btn {
            color: green;
            text-decoration: none;
            font-weight: bold;
        }
    </style>
</head>
<body>

<!-- أزرار التنقل -->
<a href="login.php" class="home-icon" title="الصفحة الرئيسية">🏠 الرئيسية</a>
<a href="admin_dashboard.php" class="home-iconC" title="لوحة التحكم">📊 لوحة التحكم</a>

<h2>إدارة الطلبات</h2>

<table>
    <tr>
        <th>رقم الطلب</th>
        <th>البريد الإلكتروني</th>
        <th>المجموع</th>
        <th>التاريخ</th>
        <th>الحالة</th>
        <th>الإجراء</th>
    </tr>

    <?php foreach ($orders as $order): ?>
        <tr style="<?= $order['status'] == 'تم' ? 'text-decoration: line-through; color: gray;' : '' ?>">
            <td><?= $order['id'] ?></td>
            <td><?= $order['email'] ?></td>
            <td><?= $order['total'] ?> $</td>
            <td><?= $order['created_at'] ?></td>
            <td><?= $order['status'] ?></td>
            <td>
                <?php if ($order['status'] != 'تم'): ?>
                    <a href="?done=<?= $order['id'] ?>" class="done-btn" onclick="return confirm('هل أنت متأكد؟')">✔ تم</a>
                <?php else: ?>
                    ✅
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
</table>

</body>
</html>