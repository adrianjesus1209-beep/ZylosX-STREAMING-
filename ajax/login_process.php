<?php
// ajax/login_process.php
require_once '../config/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        if ($user['is_banned']) {
            echo json_encode(['success' => false, 'message' => 'Tu cuenta ha sido suspendida.']);
        } else {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            // Handle Remember Me
            if (isset($_POST['remember']) && $_POST['remember'] === 'on') {
                setcookie('remember_user', $username, time() + (86400 * 30), "/"); // 30 days
                setcookie('remember_check', '1', time() + (86400 * 30), "/");
            } else {
                setcookie('remember_user', '', time() - 3600, "/");
                setcookie('remember_check', '', time() - 3600, "/");
            }

            echo json_encode(['success' => true]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Usuario o contraseña incorrectos.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
}
