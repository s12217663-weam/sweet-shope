<?php
global $pdo;
require 'config.php';
session_start();

// لو مافي مستخدم مسجّل → أعد توجيه للتسجيل/الدخول مع next
if (empty($_SESSION['user_id'])) {
    header('Location: sign_up.php?next=checkout.php');
    exit;
}
$user_id = (int)$_SESSION['user_id'];

// اجلب عناصر السلة من DB لعرضها
$stmt = $pdo->prepare("
  SELECT c.id, c.product_id, c.quantity, c.note, c.selected_image AS image,
         p.title, p.original_price, p.discounted_price, c.price
  FROM cart c
  JOIN products p ON p.id = c.product_id
  WHERE c.user_id = ?
  ORDER BY c.id DESC
");
$stmt->execute([$user_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = 0.0;
foreach ($items as $it) {
    $total += (float)$it['price'] * (int)$it['quantity'];
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>الدفع وطلب</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body{
            font-family:'Cairo',system-ui;
            background:#fafafa;
            margin:0;
            padding-top:50px; /* مساحة للشريط المثبت */
        }
        .container{
            max-width:1000px;
            margin:20px auto;
            display:grid;
            grid-template-columns:2fr 1fr;
            gap:20px;
        }
        .card{
            background:#fff;
            border-radius:12px;
            box-shadow:0 8px 28px rgba(15,20,30,.06);
            padding:16px
        }
        h2{margin:0 0 12px}
        .item{display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid #f0f0f0}
        .total{display:flex;justify-content:space-between;font-weight:800;font-size:18px;margin-top:10px}
        .btn{
            background:#ff6b81;
            color:#fff;
            border:0;
            padding:12px;
            border-radius:10px;
            cursor:pointer;
            font-weight:700;
            width:100%
        }
        .price del{color:#888;font-weight:400;font-size:14px;margin-left:8px}

        /* شريط متحرك مثبت بالأعلى */
        .collection-banner{
            position:fixed;
            top:0; left:0; right:0;
            height:40px;
            background:linear-gradient(90deg,#ffccda,#ffe3ea);
            overflow:hidden;
            white-space:nowrap;
            z-index:1000;
            display:flex;
            align-items:center;
            justify-content:center;
            border-bottom:1px solid #f3b9c9;
        }
        .scroll-text{
            display:inline-block;
            white-space:nowrap;
            animation:scrollText 18s linear infinite;
        }
        .scroll-text span{
            display:inline-block;
            padding-inline-end:60px;
            font-size:16px;
            font-weight:700;
            color:#8b3a4a;
        }
        @keyframes scrollText{
            0%{transform:translateX(0)}
            100%{transform:translateX(-50%)}
        }

        .navbar-wrap{
            width:100%;
            display:flex;
            justify-content:center;
            padding:12px 16px;
            margin-top:20px;
        }
        .navbar{
            width:min(1200px,95%);
            background:#f7f0ee;
            border-radius:14px;
            box-shadow:0 6px 20px rgba(15,20,30,0.06);
            display:flex;
            align-items:center;
            justify-content:center;
            padding:12px 18px;
            border:1px solid #f2e5e1;
        }
        .logo{
            margin:0;
            font-size:28px;
            font-weight:800;
            color:#333;
            user-select:none;
        }

        .welcome{
            width:100%;
            display:flex;
            justify-content:center;
            padding:10px 16px;
        }
        .welcome-inner{
            width:min(1200px,95%);
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:14px;
            background:#fff7f9;
            border:1px solid #ffe5ec;
            border-radius:14px;
            padding:14px 16px;
        }
        .welcome .cell{text-align:center;font-weight:700;color:#8b3a4a;line-height:1.4}
        .welcome .cell p{margin:4px 0}
        @media (max-width:720px){
            .welcome-inner{grid-template-columns:1fr}
        }
    </style>
</head>
<body>

<!-- الشريط المتحرك أعلى الصفحة -->
<header class="collection-banner">
    <div class="scroll-text">
        <span>🍭 Sweet Moments Start Here! 🍩 &nbsp;&nbsp;&nbsp;</span>
        <span>🍭 Sweet Moments Start Here! 🍩 &nbsp;&nbsp;&nbsp;</span>
        <span>🍭 Sweet Moments Start Here! 🍩 &nbsp;&nbsp;&nbsp;</span>
        <span>🍭 Sweet Moments Start Here! 🍩 &nbsp;&nbsp;&nbsp;</span>
    </div>
</header>

<div class="navbar-wrap">
    <div class="navbar">
        <h1 class="logo">SWEET_SWEET</h1>
    </div>
</div>

<section class="welcome">
    <div class="welcome-inner">
        <div class="cell">
            <p>WELCOME TO OUR SHOP</p>
            <p>مرحباً بكم في متجرنا</p>
        </div>
        <div class="cell">
            <p>ENJOY THE SWEETEST FLAVORS WITH US!</p>
            <p>استمتعوا بأطيب النكهات معنا</p>
        </div>
    </div>
</section>

<h1 style="text-align:center;margin-top:20px">إتمام الطلب</h1>

<div class="container">
    <div class="card">
        <h2>معلومات التوصيل</h2>
        <form method="post" action="place_order.php" id="checkoutForm">
            <label>الاسم الكامل</label>
            <input required name="full_name" style="width:100%;padding:10px;margin:6px 0;border:1px solid #ddd;border-radius:8px">

            <label>الهاتف</label>
            <input required name="phone" style="width:100%;padding:10px;margin:6px 0;border:1px solid #ddd;border-radius:8px">

            <label>العنوان</label>
            <input required name="address" style="width:100%;padding:10px;margin:6px 0;border:1px solid #ddd;border-radius:8px">

            <label>ملاحظات</label>
            <textarea name="note" style="width:100%;padding:10px;margin:6px 0;border:1px solid #ddd;border-radius:8px;min-height:80px"></textarea>

            <div class="card" style="margin-top:12px">
                <h3>طريقة الدفع</h3>
                <label><input type="radio" name="payment_method" value="cod" checked> الدفع عند الاستلام</label>
            </div>

            <button class="btn" type="submit" style="margin-top:12px">تأكيد الطلب</button>
        </form>
    </div>

    <div class="card">
        <h2>مراجعة السلة</h2>
        <?php if (!$items): ?>
            <div>سلتك فارغة.</div>
        <?php else: ?>
            <?php foreach ($items as $it): ?>
                <?php
                $subtotal = (float)$it['price'] * (int)$it['quantity'];
                $price_display = number_format($it['price'], 2);
                if (!is_null($it['discounted_price']) && $it['discounted_price'] > 0 && $it['discounted_price'] < $it['original_price'] && $it['price'] == $it['discounted_price']) {
                    $price_display = '<del>' . number_format($it['original_price'], 2) . '$</del> ' . number_format($it['discounted_price'], 2) . '$';
                }
                ?>
                <div class="item">
                    <div>
                        <div><strong><?= htmlspecialchars($it['title']); ?></strong></div>
                        <div style="color:#888">الكمية: <?= (int)$it['quantity']; ?></div>
                        <?php if (!empty($it['note'])): ?>
                            <div style="color:#888">ملاحظة: <?= htmlspecialchars($it['note']); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="price"><?= $price_display; ?></div>
                </div>
            <?php endforeach; ?>
            <div class="total">
                <div>المجموع</div>
                <div><?= number_format($total, 2); ?> $</div>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>