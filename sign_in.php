<?php
global $pdo;
session_start();
include 'config.php'; // ملف الاتصال بقاعدة البيانات

$message = ""; // لتخزين رسالة الخطأ أو النجاح

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (!empty($email) && !empty($password)) {
        // جلب بيانات المستخدم بناءً على البريد
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            if (password_verify($password, $user['password'])) {
                // حفظ بيانات الجلسة
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['is_admin'] = $user['is_admin'] == 1;

                // توجيه حسب نوع المستخدم
//                if ($_SESSION['is_admin']) {
//                    header("Location: admin_dashboard.php");
//                } else {
                {
                    header("Location: login.php");
                }
                exit;
            } else {
                $message = "❌ كلمة المرور غير صحيحة";
            }
        } else {
            $message = "🚫 الحساب غير موجود";
        }
    } else {
        $message = "⚠️ الرجاء إدخال البريد الإلكتروني وكلمة المرور";
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>تسجيل الدخول</title>
    <style>
        /* ←← نفس التنسيق الخاص بك بدون تغيير */
        body {
            margin: 0;
            font-family: 'Cairo', sans-serif;
            background-color: #ffe4e6;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
        }
        .collection-banner {
            text-align: center;
            font-weight: bold;
            padding: 10px 0;
            background-color: #ffccda;
            overflow: hidden;
            white-space: nowrap;
            position: relative;
            height: 40px;
        }
        .scroll-text {
            display: inline-block;
            white-space: nowrap;
            animation: scrollText 15s linear infinite;
        }
        @keyframes scrollText {
            0% { transform: translateX(0); }
            100% { transform: translateX(-50%); }
        }
        .navbar {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 10px 20px;
            background-color: #f7f0ee;
            position: relative;
            width: 95%;
            max-width: 1600px;
            box-sizing: border-box;
            border-radius: 10px;
        }
        .nav-right {
            position: absolute;
            right: 0px;
            display: flex;
            align-items: center;
            gap: 8px;
            z-index: 2;
        }
        .nav-right a {
            font-weight: 700;
            color: #000;
            text-decoration: none;
            font-size: 18px;
        }
        .nav-right a:hover {
            text-decoration: underline;
        }
        .nav-right img {
            width: 22px;
            height: 22px;
            object-fit: contain;
            cursor: pointer;
        }
        h1.logo {
            width: 100%;
            padding: 10px 0;
            text-align: center;
            font-size: 30px;
            user-select: none;
            background-color: transparent;
            margin: 0;
        }
        section.welcome-banner {
            width: 95%;
            max-width:1600px;
            background-color: #f7f0ee;
            display: flex;
            justify-content: space-around;
            padding: 15px 10px;
            box-sizing: border-box;
            font-weight: bold;
            text-align: center;
            gap: 20px;
            flex-wrap: wrap;
            border-radius: 10px;
        }
        section.welcome-banner div.welcome-text p {
            margin: 4px 0;
        }
        .signup-container {
            background: #fff;
            padding: 30px 40px;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(255, 105, 135, 0.2);
            width: 320px;
            box-sizing: border-box;
            text-align: center;
            margin: 30px 0 50px 0;
        }
        h2 {
            margin-bottom: 24px;
            color: #ff6b81;
        }
        label {
            display: block;
            margin-bottom: 6px;
            text-align: right;
            font-weight: 600;
            color: #444;
            font-size: 14px;
        }
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 10px 12px;
            margin-bottom: 18px;
            border: 1px solid #f0aebf;
            border-radius: 10px;
            font-size: 14px;
            box-sizing: border-box;
            transition: border-color 0.3s;
        }
        input:focus {
            border-color: #ff6b81;
            outline: none;
        }
        button {
            background-color: #ff6b81;
            color: #fff;
            font-weight: 700;
            font-size: 16px;
            padding: 12px;
            width: 100%;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        button:hover {
            background-color: #e0556b;
        }
        .footer-text {
            margin-top: 16px;
            font-size: 13px;
            color: #777;
        }
        .footer-text a {
            color: #ff6b81;
            text-decoration: none;
            font-weight: 600;
        }
        .footer-text a:hover {
            text-decoration: underline;
        }
        .error-message {
            color: #ff3b3b;
            font-size: 13px;
            margin-bottom: 12px;
            text-align: center;
        }
    </style>
</head>
<body>

<header class="collection-banner">
    <div class="scroll-text">
        <span>🍭 Sweet Moments Start Here! 🍩 &nbsp;&nbsp;&nbsp;</span>
        <span>🍭 Sweet Moments Start Here! 🍩 &nbsp;&nbsp;&nbsp;</span>
        <span>🍭 Sweet Moments Start Here! 🍩 &nbsp;&nbsp;&nbsp;</span>
        <span>🍭 Sweet Moments Start Here! 🍩 &nbsp;&nbsp;&nbsp;</span>
    </div>
</header>

<nav class="navbar">
    <h1 class="logo">SWEET_SWEET</h1>
    <div class="nav-right">
        <a href="login.php" title="الرئيسية">Home</a>
        <img src="img/home.png" alt="Home Icon">
    </div>
</nav>

<section class="welcome-banner">
    <div class="welcome-text">
        <p>WELCOME TO OUR SHOP</p>
        <p>مرحباً بكم في متجرنا</p>
    </div>
    <div class="welcome-text">
        <p>ENJOY THE SWEETEST FLAVORS WITH US!</p>
        <p>استمتعوا بأطيب النكهات معنا </p>
    </div>
</section>

<div class="signup-container">
    <h2>تسجيل الدخول</h2>

    <?php if(!empty($message)): ?>
        <div class="error-message"><?= $message ?></div>
    <?php endif; ?>

    <form method="POST">
        <label for="email">البريد الإلكتروني</label>
        <input type="email" id="email" name="email" placeholder="example@mail.com" required />

        <label for="password">كلمة المرور</label>
        <input type="password" id="password" name="password" placeholder="أدخل كلمة المرور" required />

        <button type="submit">تسجيل الدخول</button>
    </form>

    <div class="footer-text">
        ليس لديك حساب؟ <a href="sign_up.php">انشاء حساب جديد</a>
    </div>
</div>

</body>
</html>
