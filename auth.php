<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require 'config.php';

if (!isset($pdo)) {
    echo json_encode(array('message' => 'Database connection not initialized'));
    exit;
}

// Read data from request
$data = json_decode(file_get_contents('php://input'), true);
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($action === 'signup') {
    $name = isset($data['name']) ? $data['name'] : '';
    $email = isset($data['email']) ? $data['email'] : '';
    $password = isset($data['password']) ? $data['password'] : '';

    if (!$name || !$email || !$password) {
        echo json_encode(array('message' => 'Missing fields'));
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(array('message' => 'Invalid email format'));
        exit;
    }

    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute(array($email));
    if ($stmt->fetch()) {
        echo json_encode(array('message' => 'Email already exists'));
        exit;
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    try {
        // Use openssl_random_pseudo_bytes as fallback
        $token = function_exists('random_bytes') ? bin2hex(random_bytes(16)) : bin2hex(openssl_random_pseudo_bytes(16));
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password, token) VALUES (?, ?, ?, ?)');
        $stmt->execute(array($name, $email, $hashedPassword, $token));
        echo json_encode(array('message' => 'User created', 'token' => $token));
    } catch (Exception $e) {
        echo json_encode(array('message' => 'Error creating user: ' . $e->getMessage()));
    }
} elseif ($action === 'login') {
    $email = isset($data['email']) ? $data['email'] : '';
    $password = isset($data['password']) ? $data['password'] : '';

    if (!$email || !$password) {
        echo json_encode(array('message' => 'Missing fields'));
        exit;
    }

    try {
        $stmt = $pdo->prepare('SELECT id, password FROM users WHERE email = ?');
        $stmt->execute(array($email));
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            echo json_encode(array('message' => 'Invalid credentials'));
            exit;
        }

        // Use openssl_random_pseudo_bytes as fallback
        $token = function_exists('random_bytes') ? bin2hex(random_bytes(16)) : bin2hex(openssl_random_pseudo_bytes(16));
        $stmt = $pdo->prepare('UPDATE users SET token = ? WHERE id = ?');
        $stmt->execute(array($token, $user['id']));
        echo json_encode(array('token' => $token));
    } catch (Exception $e) {
        echo json_encode(array('message' => 'Error logging in: ' . $e->getMessage()));
    }
} else {
    echo json_encode(array('message' => 'Invalid action'));
}
?>