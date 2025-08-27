<?php
global $pdo;
require 'config.php';
session_start();

$user_id = $_SESSION['user_id'] ?? null;
$now = time();
$cycle_length = 1 * 60 * 60;
$cycle_start = strtotime("2025-08-24 10:00:00"); // بداية أول دورة (عدل التاريخ حسب رغبتك)

// حساب الدورة الحالية
$cycle_number = floor(($now - $cycle_start) / $cycle_length);
$current_cycle_start = $cycle_start + ($cycle_number * $cycle_length);
$offer_end = $current_cycle_start + (4 * 60 * 60); // نهاية الـ 4 ساعات
$offer_active = ($now < $offer_end);

// لو العرض منتهي → امنع فتح الصفحة
if (!$offer_active) {
    die("
        <div style='text-align:center;margin-top:50px'>
            <h2 style='color:red'>⚠ العرض غير متاح حالياً<br>جرّب بعد يومين</h2>
            <a href='login.php' 
               style='display:inline-block;margin-top:20px;padding:10px 20px;
                      background:#ff6b81;color:white;text-decoration:none;border-radius:6px'>
                الرجوع للصفحة الرئيسية
            </a>
        </div>
    ");
}
// صور افتراضية
$images = [
    ['src' => 'img/cake(2).png', 'alt' => 'كيك'],
    ['src' => 'img/cheesecake(2).png', 'alt' => 'تشيز كيك'],
    ['src' => 'img/cupcake(1).png', 'alt' => 'كب كيك'],
    ['src' => 'img/cookies.png', 'alt' => 'كوكيز'],
    ['src' => 'img/donut(1).png', 'alt' => 'دونات'],
    ['src' => 'img/macarons.png', 'alt' => 'ماكرون'],
    ['src' => 'img/chocolate_ball.png', 'alt' => 'كرات الشوكولاتة']
];

// منتجات عليها تخفيض (discounted_price < original_price)
$stmt = $pdo->query("
    SELECT id, title, description, weight, original_price, discounted_price, category
    FROM products
    WHERE discounted_price IS NOT NULL
      AND discounted_price > 0
      AND discounted_price < original_price
");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
if (empty($products)) { die("لا توجد منتجات مخفضة حالياً"); }

// اربط صورة لكل منتج
foreach ($products as $i => &$row) {
    $row['image']     = $images[$i % count($images)]['src'] ?? 'img/placeholder.jpg';
    $row['image_alt'] = $images[$i % count($images)]['alt'] ?? ($row['title'] ?? 'صورة');
}
unset($row);

// حمّل السلة للمستخدم (لو مسجّل)
$cart_items = [];
$cart_count = 0;
$total      = 0.0;

if ($user_id) {
    $stmt = $pdo->prepare("
        SELECT
          c.id,
          c.product_id,
          c.quantity,
          c.note,
          c.selected_image AS image,
          c.price,
          p.title,
          p.original_price,
          p.discounted_price
        FROM cart c
        JOIN products p ON p.id = c.product_id
        WHERE c.user_id = ?
        ORDER BY c.id DESC
    ");
    $stmt->execute([$user_id]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($cart_items as $it) {
        $total      += (float)$it['price'] * (int)$it['quantity'];
        $cart_count += (int)$it['quantity'];
    }
}

// حالة مفضلة للمنتج الأول
$is_favorited = false;
if ($user_id && !empty($products)) {
    $chk = $pdo->prepare("SELECT 1 FROM favorites WHERE user_id=? AND product_id=?");
    $chk->execute([$user_id, (int)$products[0]['id']]);
    $is_favorited = (bool)$chk->fetchColumn();
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Discount — Sweet_Sweet</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root{--bg:#fbfbfc;--card:#fff;--muted:#8a8a95;--accent:#ff6b81;--radius:14px;--shadow:0 8px 28px rgba(15,20,30,.06)}
        *{box-sizing:border-box}
        body{margin:0;font-family:'Cairo',system-ui,Arial,sans-serif;background:var(--bg);color:#111827;min-height:100vh;display:flex;flex-direction:column}
        header{background:#f7f0ee;display:flex;justify-content:space-between;align-items:center;padding:10px 20px;position:sticky;top:0;z-index:100;box-shadow:0 2px 8px rgba(0,0,0,.1)}
        .nav-left a,.nav-right a{margin:0 8px;display:inline-flex;align-items:center}
        .logo{position:absolute;left:50%;transform:translateX(-50%);font-size:30px;font-weight:700;color:#000;user-select:none}
        .cart-btn{cursor:pointer;border:none;background:transparent;font-weight:600;font-size:16px;color:#000;display:flex;align-items:center;gap:6px}
        .cart-count{background:var(--accent);color:#fff;padding:4px 8px;border-radius:999px;font-weight:700;font-size:13px;min-width:24px;text-align:center}
        .container{max-width:1100px;margin:26px auto;padding:0 18px;flex:1}
        .grid{display:grid;grid-template-columns:1fr 420px;gap:24px;align-items:start}
        @media(max-width:920px){.grid{grid-template-columns:1fr}}
        .card{background:var(--card);border-radius:var(--radius);box-shadow:var(--shadow);overflow:hidden}
        .gallery{display:flex;flex-direction:column}
        .main-media{position:relative;height:460px;background:#f3f3f5;display:flex;align-items:center;justify-content:center}
        .main-media img{width:100%;height:100%;object-fit:cover;display:block}
        .arrow{position:absolute;top:50%;transform:translateY(-50%);background:rgba(255,255,255,.9);border-radius:10px;padding:10px;cursor:pointer;border:1px solid rgba(0,0,0,.06);box-shadow:0 6px 18px rgba(10,10,10,.06)}
        .arrow.left{right:12px}.arrow.right{left:12px}
        .thumbs{display:flex;gap:10px;padding:12px;background:#fff;overflow-x:auto}
        .thumbs img{width:84px;height:64px;object-fit:cover;border-radius:10px;cursor:pointer;border:2px solid transparent;opacity:.8}
        .thumbs img.selected{border-color:var(--accent);opacity:1}
        .info{padding:20px;background:var(--card);border-radius:var(--radius)}
        .title-row{display:flex;justify-content:space-between;align-items:center;gap:12px}
        .title{font-size:20px;font-weight:700}
        .price{font-weight:700;color:var(--accent);font-size:18px}
        .price del{color:var(--muted);font-weight:400;font-size:16px;margin-left:8px}
        .muted{color:var(--muted);font-size:14px;margin-top:6px}
        .divider{height:1px;background:#f1f1f3;margin:16px 0;border-radius:6px}
        .qty-row{display:flex;align-items:center;gap:12px;margin-top:6px}
        .qty-control{display:inline-flex;align-items:center;border-radius:10px;overflow:hidden;border:1px solid #eee}
        .qty-control button{background:#fff;border:0;padding:8px 12px;cursor:pointer;font-size:16px}
        .qty-control span{display:inline-block;padding:8px 16px;min-width:36px;text-align:center;font-weight:700}
        textarea.notes{width:100%;min-height:92px;border-radius:10px;border:1px solid #eee;padding:12px;font-size:14px;margin-top:10px;resize:vertical}
        .actions{display:flex;gap:12px;margin-top:12px}
        .btn-add{background:linear-gradient(90deg,var(--accent),#ff808f);color:#fff;border:0;padding:12px 16px;border-radius:12px;cursor:pointer;font-weight:700;flex:1;box-shadow:0 8px 24px rgba(255,107,129,.12)}
        .btn-wish{background:transparent;border:1px solid #eee;padding:10px 12px;border-radius:10px;cursor:pointer}
        .btn-wish.favorited{color:var(--accent);border-color:var(--accent)}
        .cart-drawer{position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,.25);display:none;align-items:flex-end;justify-content:flex-end;z-index:60}
        .cart-panel{width:380px;background:#fff;height:100%;box-shadow:-12px 0 36px rgba(0,0,0,.12);padding:18px;overflow:auto;position:relative}
        .cart-item{display:flex;justify-content:space-between;align-items:flex-start;padding:12px 0;border-bottom:1px dashed #f1f1f3}
        .cart-empty{color:var(--muted);padding:30px;text-align:center}
        footer{background:#e8d6d2;padding:30px 20px;font-size:14px;text-align:center;margin-top:auto}
        .footer-grid{display:flex;justify-content:space-around;flex-wrap:wrap;max-width:1100px;margin:0 auto}
        .footer-grid div{max-width:250px;margin:10px;text-align:right}
        .footer-social{margin-top:20px}
        .footer-social a{display:inline-flex;align-items:center;gap:8px;text-decoration:none;color:#000;font-weight:600}
        .footer-social img{width:20px;height:20px}
        .video-container{display:flex;justify-content:center;width:80%;max-height:800px;overflow:hidden;margin:10px auto 0}
        .video-container video{width:100%;height:auto;object-fit:cover;display:block;max-height:800px}
        .toast{position:fixed;bottom:20px;left:50%;transform:translateX(-50%);background:var(--accent);color:#fff;padding:10px 20px;border-radius:8px;z-index:1000;display:none}
    </style>
</head>
<body>
<header>
    <div class="nav-left">
        <a href="login.php" style="font-weight:700;color:#000;text-decoration:none;margin-left:10px;">الرئيسية</a>
        <img src="img/home.png" alt="home">
    </div>
    <h1 class="logo">SWEET_SWEET</h1>
    <div class="nav-right">
        <button class="cart-btn" id="openCart">
            <img src="img/cart.png" alt="سلة المشتريات" width="30" style="vertical-align:middle;">
            <span class="cart-count" id="cartCount"><?= (int)$cart_count; ?></span>
        </button>
    </div>
</header>

<div class="video-container">
    <video src="img/discount.mp4" muted loop autoplay playsinline></video>
</div>

<main class="container">
    <section class="grid">
        <!-- المعرض -->
        <div class="card gallery">
            <div class="main-media" id="mainMedia">
                <div class="arrow left"  data-action="prev">&#10094;</div>
                <div class="arrow right" data-action="next">&#10095;</div>
                <?php foreach ($products as $i => $row): ?>
                    <img src="<?= htmlspecialchars($row['image']); ?>"
                         data-index="<?= $i; ?>"
                         data-id="<?= (int)$row['id']; ?>"
                         alt="<?= htmlspecialchars($row['image_alt']); ?>"
                        <?= $i===0?'':'style="display:none"'; ?>>
                <?php endforeach; ?>
            </div>
            <div class="thumbs" id="thumbs">
                <?php foreach ($products as $i => $row): ?>
                    <img src="<?= htmlspecialchars($row['image']); ?>"
                         data-index="<?= $i; ?>"
                         data-id="<?= (int)$row['id']; ?>"
                         alt="<?= htmlspecialchars($row['image_alt']); ?>"
                        <?= $i===0?'class="selected"':''; ?>>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- المعلومات -->
        <aside class="info card">
            <div class="title-row">
                <div>
                    <div class="title" id="productTitle"><?= htmlspecialchars($products[0]['title'] ?? 'منتج'); ?></div>
                    <div class="muted" id="productDesc"><?= htmlspecialchars($products[0]['description'] ?? 'وصف المنتج'); ?></div>
                </div>
                <div style="text-align:left">
                    <div class="price" id="productPrice">
                        <del><?= number_format((float)($products[0]['original_price'] ?? 0), 2); ?>$</del>
                        <?= number_format((float)($products[0]['discounted_price'] ?? 0), 2); ?>$
                    </div>
                </div>
            </div>

            <div class="divider"></div>

            <div class="qty-row">
                <div style="flex:1">
                    <div style="font-size:13px;color:var(--muted);margin-bottom:8px">الكمية</div>
                    <div class="qty-control" id="qtyCtrl">
                        <button id="decr">−</button>
                        <span id="qty">1</span>
                        <button id="incr">+</button>
                    </div>
                </div>
                <div style="width:160px;text-align:left">
                    <div style="font-size:13px;color:var(--muted)">الوزن التقريبي</div>
                    <div style="font-weight:700;margin-top:6px" id="productWeight"><?= (int)($products[0]['weight'] ?? 500); ?> غ</div>
                </div>
            </div>

            <div style="margin-top:10px">
                <div style="font-size:13px;color:var(--muted)">اضف نكهتك الخاصة</div>
                <textarea class="notes" id="note" placeholder="مثال: كيك بنكهة اللوتس"></textarea>
            </div>

            <div class="actions">
                <button class="btn-add" id="addToCart" data-product-id="<?= (int)$products[0]['id']; ?>">أضف إلى السلة</button>
                <button class="btn-wish <?= $is_favorited ? 'favorited' : ''; ?>"
                        id="favBtn" data-product-id="<?= (int)$products[0]['id']; ?>">
                    <?= $is_favorited ? '❤ إضافة للمفضلة' : '♡ إضافة للمفضلة'; ?>
                </button>
            </div>

            <div style="margin-top:12px;font-size:13px;color:var(--muted)">
                <strong>سياسة التوصيل:</strong> التوصيل خلال 24-48 ساعة داخل المدينة. الدفع عند الاستلام.
            </div>
        </aside>
    </section>
</main>

<footer>
    <div class="footer-grid">
        <div>
            <h4>أسعار التوصيل</h4>
            <p>:للطلبات بقيمة 150 شيكل أو أكثر<br> التوصيل إلى مناطق الضفة الغربية والقدس: مجاني<br> التوصيل إلى مناطق الداخل: 40 شيكل</p>
            <p>:للطلبات أقل من 150 شيكل<br> التوصيل إلى الضفة: 20 شيكل<br> إلى القدس: 30 شيكل<br> إلى الداخل: 60 شيكل</p>
        </div>
        <div>
            <h4>Menu</h4>
            <a href="cake.php">Cake</a><br>
            <a href="cheesecake.php">CheesCake</a><br>
            <a href="chocolate_balls.php">Chocolate balls</a><br>
            <a href="cookies.php">Cookies</a><br>
            <a href="donut.php">Donut</a><br>
            <a href="macarons.php">Macaron</a><br>
            <a href="cupcake.php">Cupcake</a><br>
            <a href="new.php">New_products</a><br>
        </div>
    </div>
    <div class="footer-social">
        <p>Follow us</p>
        <a href="https://www.instagram.com/sweet_sweer_shope?igsh=aG9mZDlxOWVoc2U0" target="_blank">
            <img src="img/instagram.png" alt="Instagram"> instagram
        </a>
    </div>
</footer>

<!-- السلة -->
<div class="cart-drawer" id="cartDrawer">
    <div class="cart-panel">
        <h3>سلة المشتريات</h3>
        <div id="cartItems">
            <?php if (empty($cart_items)): ?>
                <div class="cart-empty">السلة فارغة</div>
            <?php else: ?>
                <?php foreach ($cart_items as $item): ?>
                    <?php
                    $subtotal      = (float)$item['price'] * (int)$item['quantity'];
                    $image_path    = !empty($item['image']) ? htmlspecialchars($item['image']) : 'img/placeholder.jpg';
                    $price_display = number_format((float)$item['price'], 2) . '$';
                    if (!is_null($item['discounted_price'])
                        && $item['discounted_price'] > 0
                        && $item['discounted_price'] < $item['original_price']
                        && (float)$item['price'] === (float)$item['discounted_price']) {
                        $price_display = '<del>'.number_format((float)$item['original_price'], 2).'$</del> '
                            . number_format((float)$item['discounted_price'], 2) . '$';
                    }
                    ?>
                    <div class="cart-item" data-cart-id="<?= (int)$item['id']; ?>" data-product-id="<?= (int)$item['product_id']; ?>">
                        <div style="text-align:right">
                            <img src="<?= $image_path; ?>" alt="<?= htmlspecialchars($item['title']); ?>" style="width:80px;height:80px;object-fit:cover;border-radius:8px;">
                            <div style="margin-top:4px;font-size:13px;color:var(--muted)">الكمية: <?= (int)$item['quantity']; ?></div>
                            <div style="margin-top:2px;font-size:12px;color:var(--muted);word-break:break-word"><?= htmlspecialchars($item['note'] ?? ''); ?></div>
                        </div>
                        <div style="text-align:left;display:flex;flex-direction:column;align-items:flex-start">
                            <div style="font-weight:800"><?= $price_display; ?></div>
                            <button data-id="<?= (int)$item['id']; ?>" class="remove-cart-btn" style="margin-top:6px;background:transparent;border:0;color:var(--accent);cursor:pointer;font-size:14px">إزالة من السلة</button>
                            <?php
                            $f = $pdo->prepare("SELECT 1 FROM favorites WHERE user_id=? AND product_id=?");
                            $f->execute([$user_id, (int)$item['product_id']]);
                            $is_fav = (bool)$f->fetchColumn();
                            ?>
                            <div class="fav-heart" style="margin-top:6px;font-size:18px;color:<?= $is_fav ? 'var(--accent)' : '#000'; ?>;line-height:1"><?= $is_fav ? '❤' : ''; ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div id="cartFooter" style="margin-top:18px">
            <div style="display:flex;justify-content:space-between;align-items:center">
                <div style="color:var(--muted)">المجموع</div>
                <div style="font-weight:800" id="cartTotal"><?= number_format($total, 2); ?> $</div>
            </div>
            <button style="margin-top:12px;background:var(--accent);color:#fff;padding:12px;border-radius:12px;border:0;width:100%;font-weight:700" id="checkoutBtn">الدفع وطلب</button>
        </div>

        <button style="position:absolute;left:12px;top:12px;border:0;background:transparent;cursor:pointer;font-size:22px" id="closeCart">✕</button>
    </div>
</div>

<div class="toast" id="toast"></div>

<script>
    /* ====== بيانات من PHP ====== */
    const USER_ID = <?= json_encode($user_id); ?>;

    // جهّز مصفوفة المنتجات للجافاسكربت بدون HTML-escaping
    const products = <?php
        $out = [];
        foreach ($products as $r) {
            $out[] = [
                'id'              => (int)$r['id'],
                'title'           => $r['title'] ?? 'منتج',
                'desc'            => $r['description'] ?? '',
                'weight'          => (int)($r['weight'] ?? 500),
                'originalPrice'   => (float)($r['original_price'] ?? 0),
                'discountedPrice' => (float)($r['discounted_price'] ?? 0),
                'image'           => $r['image'],
                'imageAlt'        => $r['image_alt'],
            ];
        }
        echo json_encode($out, JSON_UNESCAPED_UNICODE);
        ?>;

    /* ====== توست ====== */
    function showToast(msg){ const t=document.getElementById('toast'); t.textContent=msg; t.style.display='block'; setTimeout(()=>t.style.display='none',2200); }
    function setBadgeCount(n){ const b=document.getElementById('cartCount'); if(b) b.textContent=String(isFinite(n)?n:0); }

    /* ====== المعرض ====== */
    let selectedImage = <?= json_encode($products[0]['image'] ?? 'img/placeholder.jpg'); ?>;
    (function initGallery(){
        const media  = document.querySelectorAll('.main-media img');
        const thumbs = document.querySelectorAll('#thumbs img');
        let idx=0;
        function show(i){
            media.forEach(m=>m.style.display='none');
            thumbs.forEach(t=>t.classList.remove('selected'));
            idx = (i+media.length)%media.length;
            media[idx].style.display='block';
            thumbs[idx].classList.add('selected');
            selectedImage = thumbs[idx].getAttribute('src');

            const prod = products[idx] || {};
            document.getElementById('productTitle').textContent = prod.title || 'منتج';
            document.getElementById('productDesc').textContent  = prod.desc  || 'وصف المنتج';
            document.getElementById('productPrice').innerHTML  = `
      <del>${(prod.originalPrice||0).toFixed(2)}$</del>
      ${(prod.discountedPrice||0).toFixed(2)}$
    `;
            document.getElementById('productWeight').textContent = `${prod.weight || 500} غ`;
            document.getElementById('addToCart').dataset.productId = prod.id || 0;
            document.getElementById('favBtn').dataset.productId    = prod.id || 0;
            updateFavButton();
        }
        document.querySelectorAll('.arrow').forEach(a=>{
            a.addEventListener('click',()=> a.dataset.action==='prev'?show(idx-1):show(idx+1));
        });
        thumbs.forEach(t=>t.addEventListener('click',()=>show(+t.dataset.index)));
        let startX=null, main=document.getElementById('mainMedia');
        main.addEventListener('touchstart',e=>startX=e.touches[0].clientX);
        main.addEventListener('touchend',e=>{
            if(startX===null) return;
            const d=e.changedTouches[0].clientX-startX;
            if(d>30) show(idx-1); else if(d<-30) show(idx+1);
            startX=null;
        });
        show(0);
    })();

    /* ====== كمية ====== */
    let qty=1; const qtyEl=document.getElementById('qty');
    document.getElementById('incr').addEventListener('click',()=>{qty++; qtyEl.textContent=qty;});
    document.getElementById('decr').addEventListener('click',()=>{if(qty>1){qty--; qtyEl.textContent=qty;}});

    /* ====== سلة الضيف ====== */
    function getGuestCart(){ try{return JSON.parse(localStorage.getItem('guest_cart')||'[]');}catch{return[];} }
    function setGuestCart(c){ localStorage.setItem('guest_cart',JSON.stringify(c)); const total=c.reduce((s,i)=>s+Number(i.quantity||0),0); setBadgeCount(total); }
    function getGuestFavs(){ try{return JSON.parse(localStorage.getItem('guest_favs')||'[]');}catch{return[];} }
    function setGuestFavs(a){ localStorage.setItem('guest_favs',JSON.stringify(a)); }

    /* ====== مساعد Fetch ====== */
    async function fetchJSON(url,opt){
        try{
            const r=await fetch(url,opt);
            if(!r.ok) throw new Error(`HTTP error! status: ${r.status}`);
            return await r.json();
        }catch(e){
            console.error('Fetch error:',e);
            return {success:false,message:e.message};
        }
    }

    /* ====== عداد السلة ====== */
    async function updateCartCount(){
        const badge=document.getElementById('cartCount'); if(!badge) return;
        if(!USER_ID){
            const cart=getGuestCart();
            badge.textContent=cart.reduce((s,i)=>s+Number(i.quantity||0),0);
            return;
        }
        const d = await fetchJSON('get_cart.php',{
            method:'POST',
            headers:{'Content-Type':'application/json'},
            body:JSON.stringify({user_id:USER_ID})
        });
        if(d && d.success && Array.isArray(d.cart_items)){
            badge.textContent = d.cart_items.reduce((s,it)=>s+Number(it.quantity||0),0);
        }else{
            badge.textContent = 0;
        }
    }

    /* ====== مفضلة (مسجّل) ====== */
    async function fetchFavoritesLoggedIn(){
        if(!USER_ID) return new Set();
        const d = await fetchJSON('get_favorites.php',{
            method:'POST',
            headers:{'Content-Type':'application/json'},
            body:JSON.stringify({user_id:USER_ID})
        });
        return new Set((d.favorites||[]).map(Number));
    }

    /* ====== زر المفضلة ====== */
    async function updateFavButton(){
        const favBtn=document.getElementById('favBtn');
        const prodId=Number(favBtn?.dataset.productId||0);
        if(!favBtn||!prodId) return;

        if(USER_ID){
            const favSet=await fetchFavoritesLoggedIn();
            const isFav=favSet.has(prodId);
            favBtn.classList.toggle('favorited',isFav);
            favBtn.textContent = isFav ? '❤ إضافة للمفضلة' : '♡ إضافة للمفضلة';
        }else{
            const favs=new Set(getGuestFavs().map(String));
            const isFav=favs.has(String(prodId));
            favBtn.classList.toggle('favorited',isFav);
            favBtn.textContent = isFav ? '❤ إضافة للمفضلة' : '♡ إضافة للمفضلة';
        }
    }

    const favBtnEl=document.getElementById('favBtn');
    if(favBtnEl){
        if(!USER_ID){
            favBtnEl.addEventListener('click',()=>{
                const id=String(favBtnEl.dataset.productId);
                const favs=getGuestFavs().map(String);
                const i=favs.indexOf(id);
                if(i>-1){ favs.splice(i,1); showToast('تمت إزالة المنتج من المفضلة'); }
                else    { favs.push(id);     showToast('أضيف المنتج إلى المفضلة'); }
                setGuestFavs(favs); updateFavButton(); renderCart();
            });
        }else{
            favBtnEl.addEventListener('click',async()=>{
                const id=Number(favBtnEl.dataset.productId);
                const d=await fetchJSON('add_to_favarites.php',{
                    method:'POST',
                    headers:{'Content-Type':'application/json'},
                    body:JSON.stringify({product_id:id,user_id:USER_ID})
                });
                updateFavButton(); renderCart(); showToast(d.message||'تم تحديث المفضلة');
            });
        }
    }

    /* ====== رندر السلة ====== */
    async function renderCart(){
        const container=document.getElementById('cartItems');
        const totalEl=document.getElementById('cartTotal');
        if(!container||!totalEl) return;
        container.innerHTML='';

        if(USER_ID){
            const [data,favSet]=await Promise.all([
                fetchJSON('get_cart.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({user_id:USER_ID})}),
                fetchFavoritesLoggedIn()
            ]);
            if(!data.success || !data.cart_items || !data.cart_items.length){
                container.innerHTML='<div class="cart-empty">السلة فارغة</div>';
                totalEl.textContent='0.00 $';
                return;
            }
            let total=0;
            data.cart_items.forEach((item,index)=>{
                const price   = Number(item.price||0);
                const q       = Number(item.quantity||0);
                const subtotal= price*q; total+=subtotal;
                const isFav   = favSet.has(Number(item.product_id));
                const fallback= (products[index%products.length]?.image) || 'img/placeholder.jpg';
                const image   = item.image && item.image!=='' ? item.image : fallback;

                const priceDisplay =
                    (item.discounted_price && item.discounted_price>0 &&
                        item.discounted_price < item.original_price &&
                        Number(item.price) === Number(item.discounted_price))
                        ? `<del>${Number(item.original_price).toFixed(2)}$</del> ${Number(item.discounted_price).toFixed(2)}$`
                        : `${Number(item.price).toFixed(2)}$`;

                const div=document.createElement('div');
                div.className='cart-item';
                div.setAttribute('data-cart-id', item.id);
                div.setAttribute('data-product-id', item.product_id);
                div.innerHTML = `
        <div style="text-align:right">
          <img src="${image}" alt="${item.title||''}" style="width:80px;height:80px;object-fit:cover;border-radius:8px;">
          <div style="margin-top:4px;font-size:13px;color:var(--muted)">الكمية: ${q}</div>
          <div style="margin-top:2px;font-size:12px;color:var(--muted);word-break:break-word">${item.note||''}</div>
        </div>
        <div style="text-align:left;display:flex;flex-direction:column;align-items:flex-start">
          <div style="font-weight:800">${priceDisplay}</div>
          <button data-id="${item.id}" class="remove-cart-btn" style="margin-top:6px;background:transparent;border:0;color:var(--accent);cursor:pointer;font-size:14px">إزالة من السلة</button>
          ${isFav ? '<div class="fav-heart" style="margin-top:6px;font-size:18px;color:var(--accent);line-height:1">❤</div>' : '<div class="fav-heart" style="margin-top:6px;line-height:1"></div>'}
        </div>`;
                container.appendChild(div);
            });
            totalEl.textContent = total.toFixed(2)+' $';

            container.querySelectorAll('.remove-cart-btn').forEach(btn=>{
                btn.addEventListener('click', async ()=>{
                    const id=btn.dataset.id;
                    const d=await fetchJSON('remove_cart.php',{
                        method:'POST',
                        headers:{'Content-Type':'application/json'},
                        body:JSON.stringify({cart_id:id})
                    });
                    if(d.success){ showToast('تمت الإزالة'); await updateCartCount(); renderCart(); }
                    else{ showToast(d.message||'تعذّرت الإزالة'); }
                });
            });

        }else{
            const favs = new Set(getGuestFavs().map(String));
            const items= getGuestCart();
            if(!items.length){
                container.innerHTML='<div class="cart-empty">السلة فارغة</div>';
                totalEl.textContent='0.00 $';
                return;
            }
            let total=0;
            items.forEach((item,idx)=>{
                const prod  = products.find(p=>p.id===Number(item.product_id)) || {};
                const price = Number(item.unit_price ||
                    (item.from_discounts && prod.discountedPrice &&
                    prod.discountedPrice>0 && prod.discountedPrice<prod.originalPrice ? prod.discountedPrice : prod.originalPrice) || 0);
                const q       = Number(item.quantity||0);
                const subtotal= price*q; total+=subtotal;
                const isFav   = favs.has(String(item.product_id));
                const image   = item.image && item.image!=='' ? item.image : (prod.image || 'img/placeholder.jpg');

                const priceDisplay =
                    (item.from_discounts && prod.discountedPrice && prod.discountedPrice>0 && prod.discountedPrice<prod.originalPrice)
                        ? `<del>${Number(prod.originalPrice).toFixed(2)}$</del> ${Number(prod.discountedPrice).toFixed(2)}$`
                        : `${Number(price).toFixed(2)}$`;

                const div=document.createElement('div');
                div.className='cart-item';
                div.innerHTML = `
        <div style="text-align:right">
          <img src="${image}" alt="${item.title||''}" style="width:80px;height:80px;object-fit:cover;border-radius:8px;">
          <div style="margin-top:4px;font-size:13px;color:var(--muted)">الكمية: ${q}</div>
          <div style="margin-top:2px;font-size:12px;color:var(--muted);word-break:break-word">${item.note||''}</div>
        </div>
        <div style="text-align:left;display:flex;flex-direction:column;align-items:flex-start">
          <div style="font-weight:800">${priceDisplay}</div>
          <button data-idx="${idx}" class="remove-guest-btn" style="margin-top:6px;background:transparent;border:0;color:var(--accent);cursor:pointer;font-size:14px">إزالة</button>
          ${isFav ? '<div class="fav-heart" style="margin-top:6px;font-size:18px;color:var(--accent);line-height:1">❤</div>' : '<div class="fav-heart" style="margin-top:6px;line-height:1"></div>'}
        </div>`;
                container.appendChild(div);
            });
            totalEl.textContent = total.toFixed(2)+' $';

            container.querySelectorAll('.remove-guest-btn').forEach(btn=>{
                btn.addEventListener('click',()=>{
                    const idx=+btn.dataset.idx;
                    const arr=getGuestCart(); arr.splice(idx,1);
                    setGuestCart(arr); updateCartCount(); renderCart(); showToast('تمت الإزالة');
                });
            });
        }
    }

    /* ====== إضافة للسلة ====== */
    document.getElementById('addToCart').addEventListener('click', async ()=>{
        const prodId = Number(document.getElementById('addToCart').dataset.productId);
        const note   = document.getElementById('note').value.trim();
        if(!prodId || prodId<=0){ showToast('يرجى اختيار منتج صالح'); return; }
        const prod = products.find(p=>p.id===prodId);
        if(!prod){ showToast('المنتج غير موجود'); return; }

        if(!USER_ID){
            const cart=getGuestCart();
            const price = (prod.discountedPrice && prod.discountedPrice>0 && prod.discountedPrice<prod.originalPrice)
                ? prod.discountedPrice : prod.originalPrice;
            const existing = cart.find(i =>
                String(i.product_id)===String(prodId) &&
                i.image===selectedImage &&
                (i.note||'')===(note||'') &&
                i.from_discounts===true
            );
            if(existing){ existing.quantity += qty; existing.unit_price = price; }
            else{
                cart.push({
                    product_id: prodId,
                    title: prod.title,
                    unit_price: price,
                    quantity: qty,
                    note: note,
                    image: selectedImage,
                    from_discounts: true
                });
            }
            setGuestCart(cart); await renderCart(); showToast('تمت الإضافة إلى السلة'); return;
        }

        const fd=new FormData();
        fd.append('product_id', prodId);
        fd.append('quantity', qty);
        fd.append('note', note);
        fd.append('image', selectedImage);
        fd.append('from_discounts', '1');

        const d = await fetchJSON('add_to_cart.php',{ method:'POST', body:fd });
        if(d.success){ await updateCartCount(); await renderCart(); showToast(d.message||'تمت الإضافة إلى السلة'); }
        else{ showToast(d.message||'تعذّرت الإضافة إلى السلة'); console.error('Add to cart error:', d); }
    });

    /* ====== فتح/إغلاق السلة ====== */
    const cartDrawer=document.getElementById('cartDrawer');
    document.getElementById('openCart').addEventListener('click',()=>{ cartDrawer.style.display='flex'; renderCart(); });
    document.getElementById('closeCart').addEventListener('click',()=>{ cartDrawer.style.display='none'; });
    cartDrawer.addEventListener('click',e=>{ if(e.target===cartDrawer) cartDrawer.style.display='none'; });

    /* ====== الدفع ====== */
    document.getElementById('checkoutBtn').addEventListener('click',()=>{ window.location.href='checkout.php'; });

    /* ====== تشغيل أولي ====== */
    updateCartCount();
    renderCart();
    updateFavButton();
</script>
</body>
</html>