<?php
// ملف الاتصال بقاعدة البيانات
global $pdo;
include 'config.php';

// بيانات الأدمن
$name = "Admin";
$email = "weam@admin.com";
$password = "1234"; // كلمة السر اللي بدك تستخدمها
$is_admin = 1;

// تشفير كلمة السر
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// تحقق إذا الإيميل موجود مسبقًا
$checkStmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$checkStmt->execute([$email]);

if ($checkStmt->rowCount() > 0) {
    echo "❌ يوجد حساب بهذا البريد الإلكتروني مسبقاً.";
} else {
    // إضافة الأدمن
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, is_admin) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$name, $email, $hashedPassword, $is_admin])) {
        echo "✅ تم إنشاء حساب الأدمن بنجاح!";
    } else {
        echo "❌ حدث خطأ أثناء إنشاء الحساب.";
    }
}
?>
