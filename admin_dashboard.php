<?php
session_start();
require 'config.php';

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: sign_in.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <title>لوحة التحكم</title>
    <style>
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
        body {
            font-family: Arial;
            direction: rtl;
            padding: 30px;
            background-color: #f0f0f0;
        }
        h2 {
            text-align: center;
        }
        .links {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 40px;
        }
        a {
            padding: 15px 30px;
            background: #ff6b81;
            color: white;
            text-decoration: none;
            border-radius: 10px;
        }
    </style>
</head>
<body>
<div>

    <a href="login.php" class="home-icon" title="الصفحة الرئيسية" >HOME</a>
    <img class="icon" src="img/home.png" alt="home">
</div>
<h2>لوحة التحكم - الأدمن</h2>
<div class="links">
    <a href="admin_products.php">📦 إدارة المنتجات</a>
    <a href="admin_orders.php">📑 إدارة الطلبات</a>
</div>
</body>
</html>