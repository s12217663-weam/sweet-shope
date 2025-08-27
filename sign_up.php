<?php
global $pdo;
require 'config.php'; // الاتصال بقاعدة البيانات

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = trim($_POST['password'] ?? '');
    $confirmPass = trim($_POST['confirmPassword'] ?? '');

    if (empty($name) || empty($email) || empty($pass) || empty($confirmPass)) {
        $error = "⚠️ الرجاء تعبئة جميع الحقول";
    } elseif ($pass !== $confirmPass) {
        $error = "❌ كلمة المرور وتأكيدها غير متطابقين";
    } else {
        // التحقق إذا كان البريد موجود مسبقًا
        $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $checkStmt->execute([$email]);
        if ($checkStmt->rowCount() > 0) {
            $error = "🚫 هذا البريد الإلكتروني مستخدم مسبقًا";
        } else {
            // تشفير الباسورد
            $hashedPass = password_hash($pass, PASSWORD_DEFAULT);

            // إنشاء توكن جديد
            $token = bin2hex(random_bytes(16));
            $expiry = date('Y-m-d H:i:s', strtotime('+1 day'));

            // إدخال البيانات
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, created_at, token, token_expiry) 
                                   VALUES (?, ?, ?, NOW(), ?, ?)");
            $stmt->execute([$name, $email, $hashedPass, $token, $expiry]);

            echo "<script>alert('✅ تم إنشاء الحساب بنجاح'); window.location='login.php';</script>";
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>تسجيل جديد</title>
    <style>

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
        body {
            margin: 0;
            font-family: 'Cairo', sans-serif;
            background-color: #ffe4e6;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
        }
        .signup-container {
            background: #fff;
            padding: 30px 40px;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(255, 105, 135, 0.2);
            width: 320px;
            text-align: center;
            margin: 50px 0;
        }
        h2 { margin-bottom: 24px; color: #ff6b81; }
        label { display: block; margin-bottom: 6px; text-align: right; }
        input { width: 100%; padding: 10px; margin-bottom: 16px; border-radius: 10px; border: 1px solid #f0aebf; }
        button { background:#ff6b81; color:#fff; font-weight:700; padding:12px; width:100%; border:none; border-radius:12px; cursor:pointer; }
        button:hover { background:#e0556b; }
        .error-message { color:red; font-size:13px; margin-bottom:10px; text-align:right; }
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
    <h2>إنشاء حساب جديد</h2>
    <?php if(!empty($error)): ?>
        <div class="error-message"><?= $error ?></div>
    <?php endif; ?>
    <form method="POST" id="signupForm" novalidate>
        <label for="name">اسم المستخدم</label>
        <input type="text" id="name" name="name" placeholder="أدخل اسم المستخدم" required />

        <label for="email">البريد الإلكتروني</label>
        <input type="email" id="email" name="email" placeholder="example@mail.com" required />

        <label for="password">كلمة المرور</label>
        <input type="password" id="password" name="password" placeholder="أدخل كلمة المرور" required />

        <label for="confirmPassword">تأكيد كلمة المرور</label>
        <input type="password" id="confirmPassword" name="confirmPassword" placeholder="أدخل تأكيد كلمة المرور" required />

        <button type="submit">تسجيل</button>
    </form>
    <div class="footer-text">
        لديك حساب؟ <a href="sign_in.php">تسجيل الدخول</a>
    </div>
</div>

</body>
</html>
