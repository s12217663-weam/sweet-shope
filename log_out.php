<?php
// بدء الجلسة
session_start();

// مسح كل متغيرات الجلسة
session_unset();

// إنهاء الجلسة
session_destroy();

// إعادة توجيه المستخدم إلى صفحة تسجيل الدخول (أو أي صفحة بدك ياها)
header("Location: login.php");
exit;
?>