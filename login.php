<?php
global $pdo, $stmt;
session_start();
require 'config.php';

$user_id = $_SESSION['user_id'] ?? null;

/* ===== تصنيفات ثابتة للهوم فقط ===== */
$categories = [
    ['slug'=>'cake',             'file'=>'cake.php',           'image'=>'img/cake(2).png',    'title'=>'كيك'],
    ['slug'=>'cheesecake',       'file'=>'cheesecake.php',     'image'=>'img/cheesecake(2).png',  'title'=>'تشيز كيك'],
    ['slug'=>'cupcake',          'file'=>'cupcake.php',        'image'=>'img/cupcake(1).png', 'title'=>'كب كيك'],
    ['slug'=>'cookies',          'file'=>'cookies.php',        'image'=>'img/cookies.png', 'title'=>'كوكيز'],
    ['slug'=>'donut',            'file'=>'donut.php',          'image'=>'img/donut(1).png',   'title'=>'دونات'],
    ['slug'=>'macarons',         'file'=>'macarons.php',       'image'=>'img/macarons.png', 'title'=>'ماكرون'],

    // رابط صفحتك بدون underscore:
    ['slug'=>'chocolate_balls',  'file'=>'chocolate_balls.php', 'image'=>'img/chocolate_ball.png',  'title'=>'كرات الشوكولاتة'],
    ['slug'=>'sweet',              'file'=>'new.php',             'image'=>'img/qe.jpg', 'title'=>'منتج جديد'],
];

/* ملاحظة: ما عاد نجيب $products من DB نهائياً في الهوم */
// $products = $stmt->fetchAll();

/* ===== جلب عناصر السلة لو المستخدم مسجل ===== */
$cart_items = [];
if ($user_id) {
    $stmt = $pdo->prepare("
        SELECT 
            c.id,
            c.product_id,
            c.quantity,
            c.selected_image,
            c.price,
            c.note,
            p.title,
            p.image
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $cart_items = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>SWEET SWEET</title>
    <style>
        .hi {
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            font-size: 30px;
            color: #000;
            text-align: center;
        }

        .admin {
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            font-size: 16px;
            color: #000;
            text-align: center;
            margin-top: 60px;
        }
        body { margin: 0; font-family: Arial, sans-serif; background:#fff; color:#000; }
        :root { --accent:#ff6b81; --muted:#666; }

        .navbar{
            display:flex; justify-content:space-between; align-items:center;
            padding:10px 20px; background:#f7f0ee; position:relative;
        }
        .logo{ position:absolute; left:50%; transform:translateX(-50%); font-size:30px; color:#000; }
        .nav-left a,.nav-right a{ margin:0 8px; display:inline-flex; align-items:center; }
        #cartCount{
            position:absolute; top:4px; right:8px; background:var(--accent); color:#fff;
            border-radius:50%; padding:2px 6px; font-size:12px; user-select:none;
        }

        .welcome-banner{ display:flex; justify-content:space-around; background:#f7f0ee; padding:15px; text-align:center; font-weight:bold; }
        .hero-section{ display:flex; justify-content:center; padding:15px; }
        .hero-img{ width:60%; height:400px; display:block; border-radius:8px; object-fit:cover; }

        .categories{ display:flex; flex-wrap:wrap; justify-content:center; padding:20px; gap:20px; }
        .category{
            width:300px; border:1px solid #ddd; border-radius:20px; background:#fafafa; cursor:pointer;
            padding:10px 20px; text-align:center; display:flex; flex-direction:column; align-items:center;
            transition:transform .3s ease;
        }
        .category:hover{ transform:scale(1.1); }
        .category img{ border-radius:20px; width:100%; height:auto; }
        .category button{ margin-top:10px; padding:8px 12px; border:none; background:var(--accent); color:#fff; border-radius:8px; cursor:pointer; font-weight:700; }

        .collection-banner{ text-align:center; font-weight:bold; padding:10px 0; background:#ffccda; overflow:hidden; white-space:nowrap; position:relative; height:40px; }
        .scroll-text{ display:inline-block; white-space:nowrap; animation:scrollText 15s linear infinite; }
        .scroll-text span{ display:inline-block; padding-right:50px; font-size:20px; font-weight:bold; color:#333; }
        @keyframes scrollText{ 0%{transform:translateX(0)} 100%{transform:translateX(-50%)} }

        footer{ background:#e8d6d2; padding:30px 20px; font-size:14px; }
        .footer-grid{ display:flex; justify-content:space-around; flex-wrap:wrap; }
        .footer-grid div{ max-width:250px; margin:10px; }
        .footer-social{ text-align:center; margin-top:20px; }

        .menu-icon{ cursor:pointer; width:30px; }
        .dropdown{
            position:absolute; top:60px; left:20px; background:#fff; border:1px solid #ccc; border-radius:8px;
            display:none; flex-direction:column; box-shadow:0 2px 8px rgba(0,0,0,.2); z-index:999; width:180px;
        }
        .dropdown a{ padding:10px 20px; text-decoration:none; color:#333; border-bottom:1px solid #eee; }
        .dropdown a:last-child{ border-bottom:none; }
        .dropdown a:hover{ background:#f7dbe8; }

        /* ======= درج السلة ======= */
        .cart-drawer{
            display:none; position:fixed; top:0; right:0; width:320px; height:100%;
            background:#fff; box-shadow:-2px 0 8px rgba(0,0,0,.3); z-index:9999;
            flex-direction:column; padding:20px; overflow-y:auto; box-sizing:border-box;
        }
        .cart-panel{ position:relative; flex:1; }

        /* رأس منظم يمنع تداخل الـ X مع العنوان */
        .drawer-header{
            display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:10px;
        }
        .drawer-header h3{
            margin:0;
            font-size:20px;
        }
        #closeCart{
            background:transparent;
            border:0;
            font-size:22px;
            cursor:pointer;
            line-height:1;
        }

        .cart-item{
            display:flex; justify-content:space-between; align-items:center;
            margin-bottom:10px; border-bottom:1px solid #ddd; padding-bottom:6px;
        }
        .cart-empty{ text-align:center; color:var(--muted); }
        .cart-item button{ background:none; border:none; color:var(--accent); cursor:pointer; font-weight:700; }

        #checkoutBtn{ margin-top:10px;
            width:100%;
            padding:12px;
            background:var(--accent);
            border:none; color:#fff;
            border-radius:12px;
            cursor:pointer;
            font-weight:700;
        }

        .toast{
            display:none;
            position:fixed;
            bottom:20px;
            left:50%; transform:translateX(-50%);
            background:#333; color:#fff; padding:10px 20px; border-radius:8px; z-index:9999;
        }
    </style>
</head>
<body>
<header class="collection-banner">
    <div class="scroll-text">
        <span>🍭 Sweet Moments Start Here! 🍩 &nbsp;&nbsp;&nbsp; 🍭 Sweet Moments Start Here! 🍩 &nbsp;&nbsp;&nbsp;</span>
        <span>🍭 Sweet Moments Start Here! 🍩 &nbsp;&nbsp;&nbsp; 🍭 Sweet Moments Start Here! 🍩 &nbsp;&nbsp;&nbsp;</span>
    </div>
</header>

<nav class="navbar">
    <div class="nav-left">
        <a href="#" id="menu-toggle" title="Menu">
            <img src="img/menu.png" alt="Menu Icon" class="menu-icon" />
        </a>
    </div>
    <h1 class="logo">SWEET_SWEET</h1>
    <div class="nav-right">
        <a href="sign_up.php"><img src="img/sign.png" alt="sign_up" width="30"></a>
        <a href="#" id="openCart" aria-label="سلة المشتريات" title="سلة المشتريات">
            <img src="img/cart.png" alt="سلة المشتريات" width="30" />
            <span id="cartCount">
                <?php
                $cart_count = 0;
                if ($user_id) {
                    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM cart WHERE user_id = ?");
                    $stmt->execute([$user_id]);
                    $cart_count = $stmt->fetch()['count'] ?? 0;
                }
                echo (int)$cart_count;
                ?>
            </span>
        </a>
    </div>
</nav>

<div class="dropdown" id="menuDropdown">
    <a href="cake.php">Cake</a>
    <a href="cheesecake.php">Cheesecake</a>
    <a href="chocolate_balls.php">Chocolate Balls</a>
    <a href="cookies.php">Cookies</a>
    <a href="donut.php">Donut</a>
    <a href="macarons.php">Macarons</a>
    <a href="sign_in.php">Sign In</a>
    <a href="log_out.php">Log_out</a>

</div>

<section class="welcome-banner">
    <div class="welcome-text">
        <p>WELCOME TO OUR SHOP</p>
        <p>مرحباً بكم في متجرنا</p>
    </div>
    <div style="text-align: center;">
        <h1 class="hi">HI <?= $_SESSION['user_name'] ?? 'زائر' ?> 👋</h1>

        <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1): ?>
            <a class="admin" href="admin_dashboard.php" style="display: block; font-size: 16px; margin-top: 4px; color: #555; text-decoration: none;">
                لوحة التحكم 👑
            </a>
        <?php endif; ?>
    </div>
    <div class="welcome-text">
        <p>ENJOY THE SWEETEST FLAVORS WITH US!</p>
        <p>استمتعوا بأطيب النكهات معنا</p>
    </div>
</section>

<section class="hero-section">
    <img src="img/sweet.png" alt="Hero" class="hero-img" />
</section>

<!-- ===== هنا التغيير: نعتمد التصنيفات الثابتة فقط ===== -->
<section class="categories">
    <?php
    foreach ($categories as $cat) {
        $file = $cat['file'];
        $src  = is_file(__DIR__ . '/' . $cat['image']) ? $cat['image'] : 'img/placeholder.jpg';
        echo '
      <div class="category" data-title="'. htmlspecialchars($cat['title']) .'">
        <a href="'. htmlspecialchars($file) .'">
            <img src="'. htmlspecialchars($src) .'" alt="'. htmlspecialchars($cat['title']) .'" />
        </a>
      </div>
    ';
    }
    ?>
</section>

<footer>
    <div class="footer-grid">
        <div>
            <h4>أسعار التوصيل</h4>
            <p>:للطلبات بقيمة 150 شيكل أو أكثر<br>
                التوصيل إلى الضفة الغربية والقدس: مجاني<br>
                التوصيل إلى الداخل: 40 شيكل</p>
            <p>:للطلبات أقل من 150 شيكل<br>
                التوصيل إلى الضفة: 20 شيكل<br>
                إلى القدس: 30 شيكل<br>
                إلى الداخل: 60 شيكل</p>
        </div>
        <div style="text-align:center; margin:10px 0;">
            <a href="discounts.php" style="
                display:inline-block; background:#fff; color:#ff6b81; padding:16px 40px;
                border-radius:8px; text-decoration:none; font-weight:bold;
            ">Offers</a>
        </div>
        <div>
            <h4> Menu</h4>
            <a href="cake.php">Cake</a><br>
            <a href="cheesecake.php">Cheesecake</a><br>
            <a href="chocolate_balls.php">Chocolate Balls</a><br>
            <a href="cookies.php">Cookies</a><br>
            <a href="donut.php">Donut</a><br>
            <a href="macarons.php">Macarons</a><br>
            <a href="cupcake.php">cup_cake</a><br>
        </div>
    </div>
    <div class="footer-social">
        <p>Follow Us</p>
        <a href="https://www.instagram.com/sweet_sweer_shope?igsh=aG9mZDlxOWVoc2U0" target="_blank">
            <img src="img/instagram.png" alt="Instagram" /> instagram
        </a>
    </div>
</footer>

<div class="cart-drawer" id="cartDrawer">
    <div class="cart-panel">
        <div class="drawer-header">
            <h3>سلة المشتريات</h3>
            <button id="closeCart" aria-label="إغلاق">✕</button>
        </div>

        <div id="cartItems">
            <?php
            $total = 0;
            if ($cart_items && $user_id) {
                foreach ($cart_items as $item) {
                    $subtotal = (float)$item['price'] * (int)$item['quantity'];
                    $total += $subtotal;
                    $image_path = ($item['selected_image'] && is_file(__DIR__ . '/' . $item['selected_image']))
                        ? htmlspecialchars($item['selected_image'])
                        : (is_file(__DIR__ . '/' . ($item['image'] ?? '')) ? htmlspecialchars($item['image']) : 'img/placeholder.jpg');
                    echo '
                    <div class="cart-item" data-cart-id="' . (int)$item['id'] . '" data-product-id="' . (int)$item['product_id'] . '">
                        <div style="text-align:right">
                            <img src="' . $image_path . '" alt="' . htmlspecialchars($item['title']) . '" style="width:80px;height:80px;object-fit:cover;border-radius:8px;">
                            <div style="margin-top:4px;font-size:13px;color:var(--muted)">الكمية: ' . (int)$item['quantity'] . '</div>
                            <div style="margin-top:2px;font-size:12px;color:var(--muted);word-break:break-word">' . htmlspecialchars($item['note'] ?? '') . '</div>
                        </div>
                        <div style="text-align:left;display:flex;flex-direction:column;align-items:flex-start">
                            <div style="font-weight:800">' . number_format($subtotal, 2) . ' $</div>
                            <button data-id="' . (int)$item['id'] . '" class="remove-cart-btn" style="margin-top:6px;background:transparent;border:0;color:var(--accent);cursor:pointer;font-size:14px">إزالة من السلة</button>
                        </div>
                    </div>';
                }
            } else {
                echo '<div class="cart-empty">السلة فارغة</div>';
            }
            ?>
        </div>

        <div id="cartFooter" style="margin-top:18px">
            <div style="display:flex;justify-content:space-between;align-items:center">
                <div style="color:var(--muted)">المجموع</div>
                <div style="font-weight:800" id="cartTotal"><?php echo number_format($total, 2); ?> $</div>
            </div>
            <button style="margin-top:12px;background:var(--accent);color:#fff;padding:12px;border-radius:12px;border:0;width:100%;font-weight:700" id="checkoutBtn">الدفع وطلب</button>
        </div>
    </div>
</div>

<div class="toast" id="toast"></div>

<script>
    'use strict';

    /* ===== قيم من PHP ===== */
    const USER_ID = <?php echo json_encode($user_id); ?>;

    /* ===== Toast ===== */
    function showToast(msg){
        const t=document.getElementById('toast'); if(!t) return;
        t.textContent=msg; t.style.display='block'; setTimeout(()=>t.style.display='none',2200);
    }
    function setBadgeCount(n){
        const b=document.getElementById('cartCount'); if(b) b.textContent=String(isFinite(n)?n:0);
    }

    /* ===== ضيوف ===== */
    function getGuestCart(){ try{return JSON.parse(localStorage.getItem('guest_cart')||'[]')}catch{return[]} }
    function setGuestCart(cart){
        localStorage.setItem('guest_cart', JSON.stringify(cart));
        const totalQty=cart.reduce((s,i)=>s+Number(i.quantity||0),0);
        setBadgeCount(totalQty);
    }
    function getGuestFavs(){ try{return JSON.parse(localStorage.getItem('guest_favs')||'[]')}catch{return[]} }
    function setGuestFavs(a){ localStorage.setItem('guest_favs', JSON.stringify(a)); }

    /* ===== طلبات JSON ===== */
    async function fetchJSON(url,options){
        try{
            const r=await fetch(url,options);
            if(!r.ok) throw new Error(`HTTP error! status: ${r.status}`);
            return await r.json();
        }catch(e){
            console.error('Fetch error:', e);
            return {success:false, message:e.message};
        }
    }

    /* ===== عدّاد السلة ===== */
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

    /* ===== مفضلة للمسجل ===== */
    async function fetchFavoritesLoggedIn(){
        if(!USER_ID) return new Set();
        const d=await fetchJSON('get_favorites.php',{
            method:'POST', headers:{'Content-Type':'application/json'},
            body:JSON.stringify({user_id:USER_ID})
        });
        return new Set((d.favorites||[]).map(Number));
    }

    /* ===== رندر السلة ===== */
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
                const imagePath=item.selected_image && item.selected_image!=='' ? item.selected_image : (item.image && item.image!=='' ? item.image : 'imgs/placeholder.jpg');

                const div=document.createElement('div');
                div.className='cart-item';
                div.setAttribute('data-cart-id', item.id);
                div.setAttribute('data-product-id', item.product_id);
                div.innerHTML=`
                <div style="text-align:right">
                    <img src="${imagePath}" alt="${item.title||''}" style="width:80px;height:80px;object-fit:cover;border-radius:8px;">
                    <div style="margin-top:4px;font-size:13px;color:var(--muted)">الكمية: ${q}</div>
                    <div style="margin-top:2px;font-size:12px;color:var(--muted);word-break:break-word">${item.note||''}</div>
                </div>
                <div style="text-align:left;display:flex;flex-direction:column;align-items:flex-start">
                    <div style="font-weight:800">${subtotal.toFixed(2)} $</div>
                    <button data-id="${item.id}" class="remove-cart-btn" style="margin-top:6px;background:transparent;border:0;color:var(--accent);cursor:pointer;font-size:14px">إزالة من السلة</button>
                    ${isFav?'<div class="fav-heart" style="margin-top:6px;font-size:18px;color:var(--accent);line-height:1">❤</div>':'<div class="fav-heart" style="margin-top:6px;line-height:1"></div>'}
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
            items.forEach((item,idx)=>{
                const price=Number(item.unit_price||0);
                const q=Number(item.quantity||0);
                const subtotal=price*q; total+=subtotal;
                const isFav=favs.has(String(item.product_id));
                const imagePath=item.image && item.image!=='' ? item.image : 'img/placeholder.jpg';

                const div=document.createElement('div');
                div.className='cart-item';
                div.innerHTML=`
                <div style="text-align:right">
                    <img src="${imagePath}" alt="${item.title||''}" style="width:80px;height:80px;object-fit:cover;border-radius:8px;">
                    <div style="margin-top:4px;font-size:13px;color:var(--muted)">الكمية: ${q}</div>
                    <div style="margin-top:2px;font-size:12px;color:var(--muted);word-break:break-word">${item.note||''}</div>
                </div>
                <div style="text-align:left;display:flex;flex-direction:column;align-items:flex-start">
                    <div style="font-weight:800">${subtotal.toFixed(2)} $</div>
                    <button data-idx="${idx}" class="remove-guest-btn" style="margin-top:6px;background:transparent;border:0;color:var(--accent);cursor:pointer;font-size:14px">إزالة</button>
                    ${isFav?'<div class="fav-heart" style="margin-top:6px;font-size:18px;color:var(--accent);line-height:1">❤</div>':'<div class="fav-heart" style="margin-top:6px;line-height:1"></div>'}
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

    /* ===== فتح/إغلاق السلة ===== */
    const cartDrawer=document.getElementById('cartDrawer');
    const openCart=document.getElementById('openCart');
    const closeCart=document.getElementById('closeCart');

    if(openCart && cartDrawer){
        openCart.addEventListener('click', (e)=>{ e.preventDefault(); cartDrawer.style.display='flex'; renderCart(); });
    }
    if(closeCart && cartDrawer){
        closeCart.addEventListener('click', ()=>{ cartDrawer.style.display='none'; });
        cartDrawer.addEventListener('click', e=>{ if(e.target===cartDrawer) cartDrawer.style.display='none'; });
    }

    /* ===== الدفع ===== */
    const checkoutBtn=document.getElementById('checkoutBtn');
    if(checkoutBtn){
        checkoutBtn.addEventListener('click', (e)=>{ e.preventDefault(); window.location.href='checkout.php'; });
    }

    /* ===== القائمة ===== */
    const menuToggle=document.getElementById('menu-toggle');
    const menuDropdown=document.getElementById('menuDropdown');
    if(menuToggle && menuDropdown){
        menuToggle.addEventListener('click', (e)=>{
            e.preventDefault(); e.stopPropagation();
            menuDropdown.style.display = (menuDropdown.style.display==='flex') ? 'none' : 'flex';
        });
        window.addEventListener('click', (event)=>{
            if(!menuDropdown.contains(event.target) && !menuToggle.contains(event.target)){ menuDropdown.style.display='none'; }
        });
    }

    /* ===== تشغيل أولي ===== */
    updateCartCount();
    renderCart();
</script>
</body>
</html>