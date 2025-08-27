<?php
global $pdo;
session_start();
require 'config.php';

/* حماية الأدمن */
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: sign_in.php");
    exit;
}

/* خريطة صفحات الأقسام للتحويل بعد الإضافة */
$category_to_page = [
    'cake'            => 'cake.php',
    'cupcake'         => 'cupcake.php',
    'cheesecake'      => 'cheesecake.php',
    'donut'           => 'donut.php',
    'macarons'        => 'macarons.php',
    'chocolate_balls' => 'chocolate_balls.php',
    'cookies'         => 'cookies.php',
    'sweet'           => 'new.php',
];

/* إعدادات رفع الصور */
$UPLOAD_DIR_FS  = __DIR__ . '/img/';
$UPLOAD_DIR_WEB = 'img/';

$ALLOWED_EXT = ['jpg','jpeg','png','gif'];
$MAX_SIZE_BYTES = 8 * 1024 * 1024; // 8MB

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title            = trim($_POST['title'] ?? '');
    $description      = trim($_POST['description'] ?? '');
    $weight           = trim($_POST['weight'] ?? '');
    $original_price   = (float)($_POST['original_price'] ?? 0);
    $discounted_price = (float)($_POST['discounted_price'] ?? 0);
    $category         = trim($_POST['category'] ?? '');
    $main_image       = 'img/placeholder.jpg';

    if ($title === '' || $description === '' || $weight === '' || $original_price <= 0 || $category === '') {
        $error = "يرجى ملء جميع الحقول المطلوبة.";
    }
    if (empty($error) && !isset($category_to_page[$category])) {
        $error = "تصنيف غير صالح. اختر من القائمة.";
    }
    $has_files = isset($_FILES['images']) && is_array($_FILES['images']['name']) && $_FILES['images']['name'][0] !== '';
    if (empty($error) && !$has_files) {
        $error = "يرجى رفع صورة واحدة على الأقل.";
    }
    if (empty($error) && !is_dir($UPLOAD_DIR_FS)) {
        if (!mkdir($UPLOAD_DIR_FS, 0755, true)) {
            $error = "تعذّر إنشاء مجلد الرفع: " . htmlspecialchars($UPLOAD_DIR_FS);
        }
    }
    if (empty($error) && !is_writable($UPLOAD_DIR_FS)) {
        $error = "مجلد imgs غير قابل للكتابة. عدّلي صلاحياته إلى 755 أو 775.";
    }

    if (empty($error)) {
        $pdo->beginTransaction();
        try {
            /* 1) إضافة المنتج */
            $stmt = $pdo->prepare("
                INSERT INTO products (title, description, weight, original_price, discounted_price, category, image)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$title, $description, $weight, $original_price, $discounted_price, $category, $main_image]);
            $new_product_id = (int)$pdo->lastInsertId();

            /* 2) رفع الصور وتسجيلها */
            $first_image_web = null;

            foreach ($_FILES['images']['name'] as $i => $name) {
                if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) { continue; }

                $tmp  = $_FILES['images']['tmp_name'][$i];
                $size = (int)$_FILES['images']['size'][$i];
                $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));

                if ($size <= 0 || $size > $MAX_SIZE_BYTES) { continue; }
                if (!in_array($ext, $ALLOWED_EXT, true)) { continue; }

                $safe = preg_replace('/[^A-Za-z0-9_\-\.]+/u', '_', pathinfo($name, PATHINFO_FILENAME));
                $file = date('Ymd_His') . "_{$i}_{$safe}." . $ext;

                $dest_fs  = $UPLOAD_DIR_FS  . $file;
                $dest_web = $UPLOAD_DIR_WEB . $file;

                if (move_uploaded_file($tmp, $dest_fs)) {
                    $stmt = $pdo->prepare("INSERT INTO product_images (product_id, image_path) VALUES (?, ?)");
                    $stmt->execute([$new_product_id, $dest_web]);

                    if ($first_image_web === null) { $first_image_web = $dest_web; }
                }
            }

            /* 3) تحديث صورة المنتج الرئيسية بأول صورة */
            if ($first_image_web) {
                $upd = $pdo->prepare("UPDATE products SET image = ? WHERE id = ?");
                $upd->execute([$first_image_web, $new_product_id]);
            }

            $pdo->commit();

            /* 4) تحويل إلى صفحة القسم */
            $page = $category_to_page[$category] ?? 'index.php';
            header("Location: {$page}?id={$new_product_id}");
            exit;

        } catch (Throwable $e) {
            $pdo->rollBack();
            $error = "خطأ أثناء إضافة المنتج/الصور: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إضافة منتج جديد</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Cairo', sans-serif; margin: 20px; background: #fbfbfc; }
        .container { max-width: 700px; margin: 0 auto; }
        .card { background:#fff; border-radius:14px; box-shadow:0 8px 28px rgba(15,20,30,.06); padding:20px; }
        h2 { margin-top:0; }
        label { display:block; margin:10px 0 5px; font-weight:600; }
        input, textarea, select { width:100%; padding:10px; margin-bottom:10px; border-radius:10px; border:1px solid #eee; }
        .row { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
        button { padding:12px 20px; background:#ff6b81; color:#fff; border:none; border-radius:10px; font-weight:700; cursor:pointer; }
        button:hover { background:#ff808f; }
        .error { background:#ffeaea; color:#a40000; padding:10px 12px; border-radius:8px; margin-bottom:12px; }
        .help { color:#8a8a95; font-size:13px; margin-top:-6px; margin-bottom:8px; }
    </style>
</head>
<body>
<div class="container">
    <h2>إضافة منتج جديد</h2>
    <div class="card">
        <?php if (!empty($error)): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">
            <label>العنوان:</label>
            <input name="title" required>

            <label>الوصف:</label>
            <textarea name="description" required></textarea>

            <div class="row">
                <div>
                    <label>الوزن (غرام):</label>
                    <input name="weight" required>
                </div>
                <div>
                    <label>السعر الأصلي:</label>
                    <input name="original_price" type="number" step="0.01" min="0" required>
                </div>
            </div>

            <div class="row">
                <div>
                    <label>السعر بعد الخصم (اختياري):</label>
                    <input name="discounted_price" type="number" step="0.01" min="0">
                </div>
                <div>
                    <label>التصنيف:</label>
                    <select name="category" required>
                        <option value="">— اختاري —</option>
                        <option value="cake">كيك</option>
                        <option value="cupcake">كب كيك</option>
                        <option value="cheesecake">تشيز كيك</option>
                        <option value="donut">دونات</option>
                        <option value="macarons">ماكرون</option>
                        <option value="chocolate_balls">كرات الشوكولاتة</option>
                        <option value="cookies">كوكيز</option>
                        <option value="sweet">حلويات جديدة</option>

                    </select>
                </div>
            </div>

            <label>الصور (يمكنك اختيار صور متعددة):</label>
            <input type="file" name="images[]" accept="image/*" multiple required>
            <div class="help">الامتدادات المسموحة: JPG/PNG/GIF — الحد 8MB للصورة.</div>

            <button type="submit">إضافة</button>
        </form>
    </div>
</div>
</body>
</html>