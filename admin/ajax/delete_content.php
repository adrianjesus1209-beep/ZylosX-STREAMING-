<?php
// admin/ajax/delete_content.php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
requireStaff();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($id <= 0 || $action !== 'delete') {
    echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Delete associated episodes
    $stmt1 = $pdo->prepare("DELETE FROM episodes WHERE content_id = ?");
    $stmt1->execute([$id]);

    // Delete associated banners
    $stmt2 = $pdo->prepare("DELETE FROM hero_banners WHERE link_url LIKE ?");
    $stmt2->execute(["%id=$id%"]);


    // Finally delete the content
    $stmt4 = $pdo->prepare("DELETE FROM content WHERE id = ?");
    if ($stmt4->execute([$id])) {
        $pdo->commit();
        echo json_encode([
            'success' => true,
            'message' => 'Contenido eliminado permanentemente con éxito'
        ]);
    } else {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error al eliminar el contenido']);
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()]);
}
