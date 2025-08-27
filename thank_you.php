<?php
global $pdo;
require 'config.php';
session_start();

// لو المستخدم مش داخل، رجعه على الصفحة الرئيسية
if (empty($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

// اجلب تفاصيل الطلب
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

// اجلب عناصر الطلب
$items = [];
$calculated_total = 0.0;
if ($order) {
    $stmt = $pdo->prepare("
        SELECT oi.id, oi.product_id, oi.quantity, oi.note, oi.price,
               p.title, p.original_price, p.discounted_price
        FROM order_items oi
        JOIN products p ON p.id = oi.product_id
        WHERE oi.order_id = ?
        ORDER BY oi.id DESC
    ");
    $stmt->execute([$order_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // إعادة حساب المجموع للتحقق
    foreach ($items as $item) {
        $calculated_total += (float)$item['price'] * (int)$item['quantity'];
    }
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>شكراً لطلبك</title>
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root{
            --bg:#fbfbfc;
            --surface:#ffffff;
            --muted:#6b7280;
            --text:#111827;
            --accent:#ff6b81;
            --accent-2:#ffdfe6;
            --ring:#ffe8ee;
            --radius:16px;
            --shadow:0 12px 32px rgba(15,20,30,0.08);
        }
        *{box-sizing:border-box}
        html,body{height:100%}
        body{
            margin:0;
            background:var(--bg);
            color:var(--text);
            font-family:'Cairo',system-ui,Arial,sans-serif;
            padding-top:40px;
            display:flex;
            flex-direction:column;
        }

        .collection-banner{
            position:fixed; top:0; left:0; right:0; height:40px;
            background:linear-gradient(90deg,#ffccda,#ffe3ea);
            overflow:hidden; white-space:nowrap; z-index:1000;
            display:flex; align-items:center; justify-content:center;
            border-bottom:1px solid #f3b9c9;
        }
        .scroll-text{ display:inline-block; white-space:nowrap; animation:scrollText 18s linear infinite; }
        .scroll-text span{ display:inline-block; padding-inline-end:60px; font-size:16px; font-weight:700; color:#8b3a4a; }
        @keyframes scrollText{ 0%{transform:translateX(0)} 100%{transform:translateX(-50%)} }

        .navbar-wrap{
            width:100%;
            display:flex;
            justify-content:center;
            padding:12px 16px;
            margin-top:8px;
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
            letter-spacing:0.5px;
            background:linear-gradient(90deg,#111827,#8b3a4a);
            -webkit-background-clip:text;
            background-clip:text;
            color:transparent;
            font-weight:800;
            user-select:none;
        }

        .welcome{
            width:100%; display:flex; justify-content:center; padding:10px 16px;
        }
        .welcome-inner{
            width:min(1200px,95%);
            display:grid; grid-template-columns:1fr 1fr; gap:14px;
            background:#fff7f9; border:1px solid #ffe5ec;
            border-radius:14px; padding:14px 16px;
        }
        .welcome .cell{
            text-align:center; font-weight:700; color:#8b3a4a; line-height:1.4;
        }
        .welcome .cell p{ margin:4px 0; }
        @media (max-width:720px){
            .welcome-inner{ grid-template-columns:1fr; }
        }

        .page-wrapper{
            width:100%;
            display:flex;
            justify-content:center;
            align-items:center;
            padding:20px 16px 40px;
            flex:1;
        }

        .card{
            width:min(560px,100%);
            background:var(--surface);
            border-radius:var(--radius);
            box-shadow:var(--shadow);
            padding:24px;
            border:1px solid var(--ring);
            position:relative;
            overflow:hidden;
        }
        .card::before{
            content:"";
            position:absolute; inset:-40% -40% auto auto; width:180px; height:180px;
            background:radial-gradient(closest-side, var(--accent-2), transparent 70%);
            transform:translate(15%,-15%) rotate(12deg);
            pointer-events:none;
        }

        .title{
            margin:6px 0 12px;
            font-size:26px;
            font-weight:900;
            color:#16a34a;
            display:flex;
            justify-content:center;
            align-items:center;
            gap:6px;
        }

        .sub{
            margin:0 0 14px; color:var(--muted);
            font-size:14px;
        }
        .row{
            display:flex; align-items:center; justify-content:space-between;
            background:#fff; border:1px dashed #f2c6cf; border-radius:12px;
            padding:10px 12px; margin:8px 0;
        }
        .row .label{ color:#8b3a4a; font-weight:700; }
        .row .value{ color:#111827; font-weight:800; }
        .price del{ color:#888; font-weight:400; font-size:14px; margin-left:8px; }

        .btn{
            display:inline-block; width:100%;
            text-align:center; padding:12px 16px;
            background:linear-gradient(90deg,var(--accent),#ff8b9c);
            color:#fff; text-decoration:none; border:none;
            border-radius:12px; font-weight:800; letter-spacing:0.3px;
            box-shadow:0 10px 28px rgba(255,107,129,0.18);
            transition:transform .06s ease, box-shadow .2s ease;
            margin-top:14px;
        }
        .btn:hover{ transform:translateY(-1px); box-shadow:0 12px 32px rgba(255,107,129,0.24); }
        .btn:active{ transform:translateY(0); }

        .helper{
            margin-top:10px; font-size:12px; color:var(--muted);
        }

        .order-items{
            margin-top:20px;
            padding-top:10px;
            border-top:1px solid #f2c6cf;
        }
        .item{
            display:flex;
            justify-content:space-between;
            padding:10px 0;
            border-bottom:1px solid #f0f0f0;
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

<div class="page-wrapper">
    <div class="card">
        <h1 class="title">شكراً لطلبك! 🎉</h1>
        <?php if ($order): ?>
            <div class="row">
                <span class="label">رقم الطلب</span>
                <span class="value">#<?= htmlspecialchars($order['id']); ?></span>
            </div>
            <div class="row">
                <span class="label">إجمالي الفاتورة</span>
                <span class="value"><?= number_format((float)$order['total'], 2); ?> $</span>
            </div>
            <?php if ($calculated_total != (float)$order['total']): ?>
                <div class="row" style="color:red">
                    <span class="label">ملاحظة</span>
                    <span class="value">خطأ في إجمالي الفاتورة! المجموع المحسوب: <?= number_format($calculated_total, 2); ?> $</span>
                </div>
            <?php endif; ?>
            <?php if (!empty($order['phone'])): ?>
                <div class="row">
                    <span class="label">رقم الهاتف</span>
                    <span class="value"><?= htmlspecialchars($order['phone']); ?></span>
                </div>
            <?php endif; ?>
            <?php if (!empty($order['address'])): ?>
                <div class="row">
                    <span class="label">العنوان</span>
                    <span class="value"><?= htmlspecialchars($order['address']); ?></span>
                </div>
            <?php endif; ?>
            <div class="order-items">
                <h3 style="margin:10px 0">تفاصيل الطلب</h3>
                <?php if (empty($items)): ?>
                    <p>لا توجد عناصر في الطلب.</p>
                <?php else: ?>
                    <?php foreach ($items as $item): ?>
                        <?php
                        $subtotal = (float)$item['price'] * (int)$item['quantity'];
                        $price_display = number_format($item['price'], 2) . ' $';
                        if (!is_null($item['discounted_price']) && $item['discounted_price'] > 0 && $item['discounted_price'] < $item['original_price'] && $item['price'] == $item['discounted_price']) {
                            $price_display = '<del>' . number_format($item['original_price'], 2) . '$</del> ' . number_format($item['discounted_price'], 2) . '$';
                        }
                        ?>
                        <div class="item">
                            <div>
                                <div><strong><?= htmlspecialchars($item['title']); ?></strong></div>
                                <div style="color:#888">الكمية: <?= (int)$item['quantity']; ?></div>
                                <?php if (!empty($item['note'])): ?>
                                    <div style="color:#888">ملاحظة: <?= htmlspecialchars($item['note']); ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="price"><?= $price_display; ?> × <?= (int)$item['quantity']; ?> = <?= number_format($subtotal, 2); ?> $</div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <p>طلب غير موجود أو لا تملك صلاحية لعرضه.</p>
        <?php endif; ?>
        <a href="login.php" class="btn">العودة للصفحة الرئيسية</a>
        <p class="helper">سنتواصل معك قريباً لتأكيد التفاصيل!</p>
    </div>
</div>

</body>
</html>