<?php
global $pdo;
require 'config.php';
session_start();

// تأكيد الأدمن
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: ../sign_in.php");
    exit;
}

// التحقق من وجود id
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: admin_products.php");
    exit;
}

try {
    $pdo->beginTransaction();

    // اجلب كل مسارات الصور الخاصة بالمنتج
    $stmt = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id = ?");
    $stmt->execute([$id]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // حدّد جذر المشروع بالنسبة لمكان هذا الملف
    // لو هذا الملف داخل مجلد admin/ والصور في ../img/
    $projectRoot = is_dir(__DIR__ . '/../img') ? (__DIR__ . '/../') : (__DIR__ . '/');

    // احذف الملفات من النظام (لو موجودة)
    foreach ($rows as $r) {
        $p = (string)($r['image_path'] ?? '');
        if ($p === '') continue;
        // طبّع المسار: شيل ../ من البداية وشيل / الأول
        $rel = preg_replace('#^(\.\./)+#', '', ltrim($p, '/'));
        $fs  = $projectRoot . $rel;      // مسار فعلي
        if (is_file($fs)) {
            @unlink($fs);
        }
    }

    // احذف صفوف الصور
    $delImgs = $pdo->prepare("DELETE FROM product_images WHERE product_id = ?");
    $delImgs->execute([$id]);

    // احذف المنتج نفسه
    $delProd = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $delProd->execute([$id]);

    $pdo->commit();

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    // بإمكانكِ عرض رسالة أو لوج إن أحببتِ
    // die("خطأ الحذف: " . $e->getMessage());
}

// ارجعي لصفحة إدارة المنتجات
header("Location: admin_products.php");
exit;