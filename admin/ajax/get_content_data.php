<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';

// Only staff/admins can fetch this data
if (!isStaff()) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    $stmt = $pdo->prepare("SELECT title, description, banner, poster, release_year, season FROM content WHERE id = ?");
    $stmt->execute([$id]);
    $content = $stmt->fetch(PDO::FETCH_ASSOC);
    
    header('Content-Type: application/json');
    if ($content) {
        echo json_encode($content);
    } else {
        echo json_encode(['error' => 'Content not found']);
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Invalid ID']);
}
