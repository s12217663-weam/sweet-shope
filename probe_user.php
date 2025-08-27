<?php
global $pdo;
require 'config.php';
session_start();

header('Content-Type: application/json');

// اقرأ JSON (أو POST احتياط)
$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);
if (!is_array($payload)) { $payload = $_POST; }

$id = trim($payload['id'] ?? '');

if ($id === '') {
    echo json_encode(['success' => false, 'message' => 'المعرّف مطلوب', 'exists' => null]);
    exit;
}

/*
  عدّلي أسماء الجدول والأعمدة حسب مشروعك:
  - نفترض جدول users فيه email و phone (اختياري).
  - بنحاول نميّز إذا الإدخال إيميل (فيه @) أو رقم.
*/

$isEmail = strpos($id, '@') !== false;

try {
    if ($isEmail) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$id]);
    } else {
        // ممكن تحتاجي تنظيف الرقم من المسافات والواصلات
        $digits = preg_replace('/\D+/', '', $id);
        $stmt = $pdo->prepare("SELECT id FROM users WHERE phone = ? LIMIT 1");
        $stmt->execute([$digits]);
    }
    $exists = (bool) $stmt->fetch();
    echo json_encode(['success' => true, 'exists' => $exists]);
} catch (PDOException $e) {
    error_log("Probe error: " . $e->getMessage(), 3, "errors.log");
    echo json_encode(['success' => false, 'message' => 'خطأ في الاستعلام', 'exists' => null]);
}