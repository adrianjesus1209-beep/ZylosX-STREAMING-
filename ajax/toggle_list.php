<?php
// ajax/toggle_list.php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'not_logged_in']);
    exit;
}

$user_id    = (int)$_SESSION['user_id'];
$content_id = (int)($_POST['content_id'] ?? 0);
$status     = $_POST['status'] ?? 'watching'; // watching | plan_to_watch | completed | on_hold | dropped

$valid_statuses = ['watching', 'plan_to_watch', 'completed', 'on_hold', 'dropped'];
if (!$content_id || !in_array($status, $valid_statuses)) {
    echo json_encode(['success' => false, 'message' => 'invalid_data']);
    exit;
}

// Security: Verify content exists and is published
$stmt = $pdo->prepare("SELECT 1 FROM content WHERE id = ? AND publication_status = 'published'");
$stmt->execute([$content_id]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'content_not_found_or_not_published']);
    exit;
}

// Check if entry already exists
$check = $pdo->prepare("SELECT id, status FROM user_lists WHERE user_id = ? AND content_id = ?");
$check->execute([$user_id, $content_id]);
$existing = $check->fetch();

if ($existing) {
    if ($existing['status'] === $status) {
        // Toggle off — remove from list
        $del = $pdo->prepare("DELETE FROM user_lists WHERE user_id = ? AND content_id = ?");
        $del->execute([$user_id, $content_id]);
        echo json_encode(['success' => true, 'action' => 'removed', 'status' => null]);
    } else {
        // Update status
        $upd = $pdo->prepare("UPDATE user_lists SET status = ? WHERE user_id = ? AND content_id = ?");
        $upd->execute([$status, $user_id, $content_id]);
        echo json_encode(['success' => true, 'action' => 'updated', 'status' => $status]);
    }
} else {
    // Insert new
    $ins = $pdo->prepare("INSERT INTO user_lists (user_id, content_id, status) VALUES (?, ?, ?)");
    $ins->execute([$user_id, $content_id, $status]);
    echo json_encode(['success' => true, 'action' => 'added', 'status' => $status]);
}
