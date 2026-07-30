<?php
// admin/ajax/toggle_theme_status.php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
requireStaff();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $status = isset($_POST['status']) ? (int)$_POST['status'] : 0;

    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID de tema inválido.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("UPDATE themes SET is_active = ? WHERE id = ?");
        $stmt->execute([$status, $id]);

        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error de base de datos: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
}
