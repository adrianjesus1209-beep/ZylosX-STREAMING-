<?php
// ajax/get_content_details.php
session_start();
require_once '../config/db.php';
header('Content-Type: application/json');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'ID no proporcionado']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM content WHERE id = ? AND publication_status = 'published'");
    $stmt->execute([$id]);
    $content = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($content) {
        // PERFORMANCE: Check if already in user list
        $in_list = false;
        if (isset($_SESSION['user_id'])) {
            $list_stmt = $pdo->prepare("SELECT id FROM user_lists WHERE user_id = ? AND content_id = ?");
            $list_stmt->execute([$_SESSION['user_id'], $id]);
            $in_list = $list_stmt->fetch() ? true : false;
        }
        $content['in_user_list'] = $in_list;

        // Find first episode link to "Ver ahora"
        $stmt_ep = $pdo->prepare("SELECT id FROM episodes WHERE content_id = ? ORDER BY number ASC LIMIT 1");
        $stmt_ep->execute([$id]);
        $first_ep = $stmt_ep->fetch(PDO::FETCH_ASSOC);
        $content['first_episode_id'] = $first_ep ? $first_ep['id'] : null;

        echo json_encode(['success' => true, 'data' => $content]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Contenido no encontrado']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error de base de datos']);
}
