<?php
// admin/ajax/toggle_publication.php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
requireStaff();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$action = isset($_POST['action']) ? $_POST['action'] : ''; // 'publish' or 'unpublish'

if ($id <= 0 || !in_array($action, ['publish', 'unpublish'])) {
    echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
    exit;
}

$status = ($action === 'publish') ? 'published' : 'draft';

try {
    $stmt = $pdo->prepare("UPDATE content SET publication_status = ? WHERE id = ?");
    if ($stmt->execute([$status, $id])) {
        echo json_encode([
            'success' => true, 
            'message' => ($status === 'published' ? 'Título publicado con éxito' : 'Título movido a borradores'),
            'new_status' => $status
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al actualizar el estado']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()]);
}
