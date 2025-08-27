<?php
global $pdo;

session_start();
require 'config.php';

$slug = 'sweet'; // ثابت لهاي الصفحة

/* ===================== 1) تحديد المنتج الأساسي ===================== */
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($product_id <= 0) {
    $stmt = $pdo->prepare("SELECT id FROM products WHERE category = :slug ORDER BY id DESC LIMIT 1");
    $stmt->execute([':slug' => $slug]);
    $product_id = (int)($stmt->fetchColumn() ?: 0);
}
if ($product_id <= 0) {
    echo '<!doctype html><meta charset="utf-8"><div style="font-family:Cairo,Arial,sans-serif;padding:30px">لا يوجد منتجات ضمن قسم الكيك حالياً.</div>';
    exit;
}

/* ===================== 2) بيانات المنتج ===================== */
$stmt = $pdo->prepare("
    SELECT id, title, description, weight, original_price, discounted_price, image, category
    FROM products
    WHERE id = ? AND category = 'sweet'
");
$stmt->execute([$product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$product) { die("المنتج غير موجود"); }

/* ===================== 3) السلايدر: جاهز لكن بدون صور افتراضية ===================== */
/* ما في صور ثابتة؛ فقط الصور القادمة من جدول product_images (لتبدأ الصفحة فاضية) */
$g = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id = :id ORDER BY id");
$g->execute([':id' => (int)$product['id']]);
$dbGallery = $g->fetchAll(PDO::FETCH_COLUMN);

/* توحيد المسارات + التأكد من وجود الملف فعليًا */
$galleryMap = [];
foreach ($dbGallery as $src) {
    if (!$src) continue;
    $rel = ltrim($src, '/');
    $rel = preg_replace('#^(\.\./)+#', '', $rel);
    $galleryMap[$rel] = true;
}
$allCandidates = array_keys($galleryMap);

$gallery = [];
foreach ($allCandidates as $rel) {
    $fs = __DIR__ . '/' . $rel;
    if (is_file($fs)) { $gallery[] = $rel; }
}

/* ===================== 4) المستخدم والسلة ===================== */
$user_id    = $_SESSION['user_id'] ?? null;
$cart_items = [];
$cart_count = 0;
$total      = 0.0;

if ($user_id) {
    $stmt = $pdo->prepare("
        SELECT c.id, c.quantity, c.note, c.selected_image AS image,
               p.id AS product_id, p.title,
               COALESCE(NULLIF(p.discounted_price, 0), p.original_price) AS price,
               COALESCE(c.selected_image, p.image) AS display_image
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
        ORDER BY c.id DESC
    ");
    $stmt->execute([$user_id]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($cart_items as $item) {
        $total      += (float)$item['price'] * (int)$item['quantity'];
        $cart_count += (int)$item['quantity'];
    }
}

/* ===================== 5) المفضلة ===================== */
$is_favorited = false;
if ($user_id) {
    $s = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND product_id = ?");
    $s->execute([$user_id, $product_id]);
    $is_favorited = $s->fetch(PDO::FETCH_ASSOC) !== false;
}

/* ===================== 6) عرض السعر/الوصف (شرطيًّا فقط إن كانوا موجودين) ===================== */
$hasDescription = isset($product['description']) && trim($product['description']) !== '';
$displayPrice   = null;
$priceOriginal  = null;

if (!empty($product['discounted_price']) && (float)$product['discounted_price'] > 0) {
    $displayPrice  = (float)$product['discounted_price'];
    $priceOriginal = (!empty($product['original_price']) && (float)$product['original_price'] > 0)
        ? (float)$product['original_price'] : null;
} elseif (!empty($product['original_price']) && (float)$product['original_price'] > 0) {
    $displayPrice = (float)$product['original_price'];
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title><?= htmlspecialchars($product['title']); ?></title>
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

        /* السلايدر */
        .gallery{display:flex;flex-direction:column}
        .main-media{position:relative;height:460px;background:#f3f3f5;display:flex;align-items:center;justify-content:center}
        .main-media img{width:100%;height:100%;object-fit:cover;display:block}
        .arrow{position:absolute;top:50%;transform:translateY(-50%);background:rgba(255,255,255,.9);border-radius:10px;padding:10px;cursor:pointer;border:1px solid rgba(0,0,0,.06);box-shadow:0 6px 18px rgba(10,10,10,.06)}
        .arrow.left{right:12px}.arrow.right{left:12px}
        .thumbs{display:flex;gap:10px;padding:12px;background:#fff;overflow-x:auto}
        .thumbs img{width:84px;height:64px;object-fit:cover;border-radius:10px;cursor:pointer;border:2px solid transparent;opacity:.8}
        .thumbs img.selected{border-color:var(--accent);opacity:1}
        .empty-hint{color:var(--muted);font-size:14px}

        .info{padding:20px;background:var(--card);border-radius:var(--radius)}
        .title-row{display:flex;justify-content:space-between;align-items:center;gap:12px}
        .title{font-size:20px;font-weight:700}
        .price{font-weight:700;color:var(--accent);font-size:18px}
        .price-old{color:var(--muted);text-decoration:line-through;font-size:14px;margin-left:8px}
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
        footer{background:#e6d2;padding:30px 20px;font-size:14px;text-align:center;margin-top:auto}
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
        <img src="img/home.png" alt="">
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
    <video src="img/news.mp4" muted loop autoplay playsinline></video>
</div>

<main class="container">
    <section class="grid">
        <!-- ===== السلايدر (فاضي الآن، يشتغل تلقائيًا عند إضافة صور من لوحة الإدارة) ===== -->
        <div class="card gallery">
            <div class="main-media" id="mainMedia">
                <div class="arrow left" data-action="prev">&#10094;</div>
                <div class="arrow right" data-action="next">&#10095;</div>

                <?php if (!empty($gallery)): ?>
                    <?php foreach ($gallery as $i => $src): ?>
                        <img src="<?= htmlspecialchars($src) ?>"
                             data-index="<?= $i ?>"
                             alt="<?= htmlspecialchars(($product['title'] ?? 'cake').' '.$i) ?>"
                            <?= $i===0 ? '' : 'style="display:none"' ?>>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-hint">لا توجد صور لهذا المنتج حاليًا</div>
                <?php endif; ?>
            </div>

            <?php if (!empty($gallery)): ?>
                <div class="thumbs" id="thumbs">
                    <?php foreach ($gallery as $i => $src): ?>
                        <img src="<?= htmlspecialchars($src) ?>"
                             data-index="<?= $i ?>"
                             class="<?= $i===0 ? 'selected' : '' ?>"
                             alt="thumb <?= $i ?>">
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="thumbs" id="thumbs"></div>
            <?php endif; ?>
        </div>

        <!-- ===== معلومات المنتج ===== -->
        <aside class="info card">
            <div class="title-row">
                <div>
                    <div class="title"><?= htmlspecialchars($product['title']); ?></div>
                    <?php if ($hasDescription): ?>
                        <div class="muted"><?= htmlspecialchars($product['description']); ?></div>
                    <?php endif; ?>
                </div>

                <?php if ($displayPrice !== null): ?>
                    <div style="text-align:left">
                        <div class="price">
                            <span><?= number_format($displayPrice, 2); ?>$</span>
                            <?php if ($priceOriginal !== null && $priceOriginal > $displayPrice): ?>
                                <span class="price-old"><?= number_format($priceOriginal, 2); ?>$</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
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
                    <div style="font-weight:700;margin-top:6px"><?= htmlspecialchars($product['weight']); ?> غ</div>
                </div>
            </div>

            <div style="margin-top:10px">
                <div style="font-size:13px;color:var(--muted)">اضف نكهتك الخاصة</div>
                <textarea class="notes" id="note" placeholder="مثال: إضافة المكسرات إلى الحشوة"></textarea>
            </div>

            <div class="actions">
                <button class="btn-add" id="addToCart" data-product-id="<?= (int)$product['id']; ?>">أضف إلى السلة</button>
                <button class="btn-wish <?= $is_favorited ? 'favorited' : ''; ?>" id="favBtn" data-product-id="<?= (int)$product['id']; ?>">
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

<!-- ===== السلة ===== -->
<div class="cart-drawer" id="cartDrawer">
    <div class="cart-panel">
        <h3>سلة المشتريات</h3>
        <div id="cartItems">
            <?php if (empty($cart_items)): ?>
                <div class="cart-empty">السلة فارغة</div>
            <?php else: ?>
                <?php foreach ($cart_items as $item): ?>
                    <?php
                    $subtotal   = (float)$item['price'] * (int)$item['quantity'];
                    $candidate  = (string)($item['display_image'] ?? $item['image'] ?? '');
                    $candidate  = ltrim(preg_replace('#^(\.\./)+#', '', $candidate), '/');
                    $fs         = $candidate ? (__DIR__ . '/' . $candidate) : '';
                    $showImg    = ($candidate !== '' && is_file($fs));
                    ?>
                    <div class="cart-item" data-cart-id="<?= (int)$item['id']; ?>" data-product-id="<?= (int)$item['product_id']; ?>">
                        <div style="text-align:right">
                            <?php if ($showImg): ?>
                                <img src="<?= htmlspecialchars($candidate); ?>" alt="<?= htmlspecialchars($item['title']); ?>" style="width:80px;height:80px;object-fit:cover;border-radius:8px;">
                            <?php endif; ?>
                            <div style="margin-top:4px;font-size:13px;color:var(--muted)">الكمية: <?= (int)$item['quantity']; ?></div>
                            <div style="margin-top:2px;font-size:12px;color:var(--muted);word-break:break-word"><?= htmlspecialchars($item['note'] ?? ''); ?></div>
                        </div>
                        <div style="text-align:left;display:flex;flex-direction:column;align-items:flex-start">
                            <div style="font-weight:800"><?= number_format($subtotal, 2); ?> $</div>
                            <button data-id="<?= (int)$item['id']; ?>" class="remove-cart-btn" style="margin-top:6px;background:transparent;border:0;color:#ff6b81;cursor:pointer;font-size:14px">إزالة من السلة</button>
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
    // ===== السلايدر =====
    const FIRST_IMAGE = <?= json_encode($gallery[0] ?? '') ?>; // أول صورة إن وُجدت
    let selectedImage = FIRST_IMAGE || '';

    (function initGallery(){
        const media  = document.querySelectorAll('.main-media img');
        const thumbs = document.querySelectorAll('#thumbs img');
        if (!media.length || !thumbs.length) return; // لو ما في صور، نطلع بهدوء

        let idx = 0;
        function show(i){
            media.forEach(m=>m.style.display='none');
            thumbs.forEach(t=>t.classList.remove('selected'));
            idx = (i + media.length) % media.length;
            media[idx].style.display='block';
            thumbs[idx].classList.add('selected');
            selectedImage = thumbs[idx].getAttribute('src') || '';
        }

        document.querySelectorAll('.arrow').forEach(a=>{
            a.addEventListener('click',()=> a.dataset.action==='prev'?show(idx-1):show(idx+1));
        });
        thumbs.forEach((t,i)=> t.addEventListener('click',()=>show(i)));

        // سحب للموبايل
        let startX=null, main=document.getElementById('mainMedia');
        if (main){
            main.addEventListener('touchstart',e=>startX=e.touches[0].clientX);
            main.addEventListener('touchend',e=>{
                if(startX===null) return;
                const d=e.changedTouches[0].clientX-startX;
                if(d>30) show(idx-1); else if(d<-30) show(idx+1);
                startX=null;
            });
        }

        show(0);
    })();

    // ===== كمية =====
    let qty=1; const qtyEl=document.getElementById('qty');
    document.getElementById('incr').addEventListener('click',()=>{qty++; qtyEl.textContent=qty;});
    document.getElementById('decr').addEventListener('click',()=>{if(qty>1){qty--; qtyEl.textContent=qty;}});

    // ===== أدوات عامة =====
    function showToast(msg){
        const t=document.getElementById('toast'); t.textContent=msg; t.style.display='block';
        setTimeout(()=>t.style.display='none',2200);
    }
    function setBadgeCount(n){ const b=document.getElementById('cartCount'); if(b) b.textContent=String(isFinite(n)?n:0); }

    function getGuestCart(){ try{return JSON.parse(localStorage.getItem('guest_cart')||'[]')}catch{return[]} }
    function setGuestCart(cart){
        localStorage.setItem('guest_cart', JSON.stringify(cart));
        const totalQty=cart.reduce((s,i)=>s+Number(i.quantity||0),0);
        setBadgeCount(totalQty);
    }
    function getGuestFavs(){ try{return JSON.parse(localStorage.getItem('guest_favs')||'[]')}catch{return[]} }
    function setGuestFavs(a){ localStorage.setItem('guest_favs', JSON.stringify(a)); }

    async function fetchJSON(url,options){
        try{
            const r=await fetch(url,options);
            if(!r.ok) throw new Error(`HTTP error! status: ${r.status}`);
            return await r.json();
        }catch(e){ return {success:false, message:e.message}; }
    }

    const USER_ID       = <?= json_encode($user_id); ?>;
    const PRODUCT_ID    = <?= (int)$product['id']; ?>;
    const PRODUCT_TITLE = <?= json_encode($product['title']); ?>;
    const PRODUCT_PRICE = 28.50; // للضيف فقط، غير معروض

    // ===== عدّاد السلة =====
    async function updateCartCount(){
        const badge=document.getElementById('cartCount'); if(!badge) return;

        if(!USER_ID){
            const cart=getGuestCart();
            const totalQty=cart.reduce((s,i)=>s+Number(i.quantity||0),0);
            badge.textContent=totalQty; return;
        }

        const data=await fetchJSON('get_cart.php',{
            method:'POST', headers:{'Content-Type':'application/json'},
            body:JSON.stringify({user_id:USER_ID})
        });
        if(data && data.success && Array.isArray(data.cart_items)){
            const totalQty=data.cart_items.reduce((s,it)=>s+Number(it.quantity||0),0);
            badge.textContent=totalQty;
        }else{ badge.textContent=0; }
    }

    async function fetchFavoritesLoggedIn(){
        if(!USER_ID) return new Set();
        const d=await fetchJSON('get_favorites.php',{
            method:'POST', headers:{'Content-Type':'application/json'},
            body:JSON.stringify({user_id:USER_ID})
        });
        return new Set((d.favorites||[]).map(Number));
    }

    // ===== رندر السلة =====
    async function renderCart(){
        const container=document.getElementById('cartItems');
        const totalEl=document.getElementById('cartTotal');
        if(!container || !totalEl) return;
        container.innerHTML='';

        if(USER_ID){
            const [data,favSet]=await Promise.all([
                fetchJSON('get_cart.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({user_id:USER_ID})}),
                fetchFavoritesLoggedIn()
            ]);

            if(!data.success || !data.cart_items || !data.cart_items.length){
                container.innerHTML='<div class="cart-empty">السلة فارغة</div>';
                totalEl.textContent='0.00 $'; return;
            }

            let total=0;
            data.cart_items.forEach(item=>{
                const price=Number(item.price||0);
                const q=Number(item.quantity||0);
                const subtotal=price*q; total+=subtotal;
                const isFav=favSet.has(Number(item.product_id));
                const imagePath = item.display_image || item.image || '';
                const imgHTML = imagePath ? `<img src="${imagePath}" alt="${item.title||''}" style="width:80px;height:80px;object-fit:cover;border-radius:8px;">` : '';

                const div=document.createElement('div');
                div.className='cart-item';
                div.setAttribute('data-cart-id', item.id);
                div.setAttribute('data-product-id', item.product_id);
                div.innerHTML=`
                <div style="text-align:right">
                    ${imgHTML}
                    <div style="margin-top:4px;font-size:13px;color:var(--muted)">الكمية: ${q}</div>
                    <div style="margin-top:2px;font-size:12px;color:var(--muted);word-break:break-word">${item.note||''}</div>
                </div>
                <div style="text-align:left;display:flex;flex-direction:column;align-items:flex-start">
                    <div style="font-weight:800">${subtotal.toFixed(2)} $</div>
                    <button data-id="${item.id}" class="remove-cart-btn" style="margin-top:6px;background:transparent;border:0;color:#ff6b81;cursor:pointer;font-size:14px">إزالة من السلة</button>
                    ${isFav?'<div class="fav-heart" style="margin-top:6px;font-size:18px;color:#ff6b81;line-height:1">❤</div>':'<div class="fav-heart" style="margin-top:6px;line-height:1"></div>'}
                </div>`;
                container.appendChild(div);
            });
            totalEl.textContent=total.toFixed(2)+' $';

            container.querySelectorAll('.remove-cart-btn').forEach(btn=>{
                btn.addEventListener('click', async ()=>{
                    const id=btn.dataset.id;
                    const d=await fetchJSON('remove_cart.php',{
                        method:'POST', headers:{'Content-Type':'application/json'},
                        body:JSON.stringify({cart_id:id})
                    });
                    if(d.success){ showToast('تمت الإزالة'); await updateCartCount(); renderCart(); }
                    else{ showToast(d.message||'تعذّرت الإزالة'); }
                });
            });

        }else{
            const favs=new Set(getGuestFavs().map(String));
            const items=getGuestCart();

            if(!items.length){ container.innerHTML='<div class="cart-empty">السلة فارغة</div>'; totalEl.textContent='0.00 $'; return; }

            let total=0;
            items.forEach((it,idx)=>{
                const price=Number(it.unit_price||PRODUCT_PRICE||0);
                const q=Number(it.quantity||0);
                const subtotal=price*q; total+=subtotal;
                const isFav=favs.has(String(it.product_id));
                const imagePath = it.image || '';
                const imgHTML = imagePath ? `<img src="${imagePath}" alt="${it.title||''}" style="width:80px;height:80px;object-fit:cover;border-radius:8px;">` : '';

                const div=document.createElement('div');
                div.className='cart-item';
                div.innerHTML=`
                <div style="text-align:right">
                    ${imgHTML}
                    <div style="margin-top:4px;font-size:13px;color:var(--muted)">الكمية: ${q}</div>
                    <div style="margin-top:2px;font-size:12px;color:var(--muted);word-break:break-word">${it.note||''}</div>
                </div>
                <div style="text-align:left;display:flex;flex-direction:column;align-items:flex-start">
                    <div style="font-weight:800">${subtotal.toFixed(2)} $</div>
                    <button data-idx="${idx}" class="remove-guest-btn" style="margin-top:6px;background:transparent;border:0;color:var(--accent);cursor:pointer;font-size:14px">إزالة</button>
                    ${isFav?'<div class="fav-heart" style="margin-top:6px;font-size:18px;color:#ff6b81;line-height:1">❤</div>':'<div class="fav-heart" style="margin-top:6px;line-height:1"></div>'}
                </div>`;
                container.appendChild(div);
            });
            totalEl.textContent=total.toFixed(2)+' $';

            container.querySelectorAll('.remove-guest-btn').forEach(btn=>{
                btn.addEventListener('click', ()=>{
                    const idx=+btn.dataset.idx;
                    const arr=getGuestCart(); arr.splice(idx,1);
                    setGuestCart(arr); updateCartCount(); renderCart(); showToast('تمت الإزالة');
                });
            });
        }
    }

    // ===== فتح/إغلاق السلة =====
    const cartDrawer=document.getElementById('cartDrawer');
    document.getElementById('openCart').addEventListener('click', ()=>{ cartDrawer.style.display='flex'; renderCart(); });
    document.getElementById('closeCart').addEventListener('click', ()=>{ cartDrawer.style.display='none'; });
    cartDrawer.addEventListener('click', e=>{ if(e.target===cartDrawer) cartDrawer.style.display='none'; });

    // ===== إضافة للسلة =====
    document.getElementById('addToCart').addEventListener('click', async ()=>{
        const note = (document.getElementById('note').value||'').trim();

        if (!USER_ID){
            const cart = getGuestCart();
            const existing = cart.find(i =>
                String(i.product_id)===String(PRODUCT_ID) &&
                i.image===selectedImage &&
                (i.note||'')===(note||'')
            );
            if (existing){ existing.quantity += qty; }
            else { cart.push({ product_id: PRODUCT_ID, title: PRODUCT_TITLE, unit_price: Number(PRODUCT_PRICE), quantity: qty, note, image: selectedImage }); }
            setGuestCart(cart);
            await renderCart();
            showToast('تمت الإضافة إلى السلة');
            return;
        }

        const fd = new FormData();
        fd.append('product_id', PRODUCT_ID);
        fd.append('quantity', qty);
        fd.append('note', note);
        fd.append('image', selectedImage); // ممكن تكون فاضية لو ما في صور

        const d = await fetchJSON('add_to_cart.php', { method:'POST', body: fd });
        if (d.success){
            await updateCartCount();
            await renderCart();
            showToast(d.message || 'تمت الإضافة إلى السلة');
        }else{
            showToast(d.message || 'تعذّرت الإضافة');
        }
    });

    // ===== المفضلة =====
    const favBtn = document.getElementById('favBtn');
    function setFavBtnState(isFav){
        if (!favBtn) return;
        favBtn.classList.toggle('favorited', !!isFav);
        favBtn.textContent = isFav ? '❤ إضافة للمفضلة' : '♡ إضافة للمفضلة';
    }
    if (favBtn){
        if (!USER_ID){
            const isFav = (getGuestFavs().map(String)).includes(String(PRODUCT_ID));
            setFavBtnState(isFav);
            favBtn.addEventListener('click', ()=>{
                const favs = getGuestFavs().map(String);
                const id = String(PRODUCT_ID);
                const i = favs.indexOf(id);
                if (i>-1) favs.splice(i,1); else favs.push(id);
                setGuestFavs(favs);
                setFavBtnState(favs.includes(id));
                renderCart();
                showToast('تم تحديث المفضلة');
            });
        } else {
            favBtn.addEventListener('click', async ()=>{
                const d = await fetchJSON('add_to_favarites.php', {
                    method:'POST', headers:{'Content-Type':'application/json'},
                    body: JSON.stringify({ product_id: PRODUCT_ID, user_id: USER_ID })
                });
                setFavBtnState(!!d.is_favorited);
                await renderCart();
                showToast(d.message || 'تم تحديث المفضلة');
            });
        }
    }

    // ===== الدفع =====
    document.getElementById('checkoutBtn').addEventListener('click', ()=>{ window.location.href='checkout.php'; });

    // ===== تشغيل أولي =====
    updateCartCount();
    renderCart();
</script>
</body>
</html>