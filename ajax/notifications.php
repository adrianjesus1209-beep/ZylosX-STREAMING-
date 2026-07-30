<?php
require_once '../config/db.php';
session_start();

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'not_logged_in']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'get';

try {
    switch ($action) {
        case 'get':
            $stmt = $pdo->prepare("
                SELECT n.*, u.username as sender_name, u.avatar as sender_avatar, 
                       c.comment as comment_snippet, e.number as episode_number
                FROM notifications n
                JOIN users u ON n.sender_id = u.id
                LEFT JOIN comments c ON n.comment_id = c.id
                LEFT JOIN episodes e ON n.episode_id = e.id
                WHERE n.user_id = ?
                ORDER BY n.created_at DESC
                LIMIT 20
            ");
            $stmt->execute([$user_id]);
            $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Map avatars & clean snippets
            foreach ($notifications as &$n) {
                $n['sender_avatar'] = (!empty($n['sender_avatar']) && file_exists(__DIR__ . '/../uploads/avatars/' . $n['sender_avatar']) && !str_contains($n['sender_avatar'], 'default')) 
                                      ? 'uploads/avatars/' . $n['sender_avatar'] 
                                      : 'assets/images/avatar.png';
                
                // Clean snippet: Remove [quote]...[/quote], [spoiler], images, etc.
                $clean = $n['comment_snippet'];
                $clean = preg_replace('/\[quote\].*?\[\/quote\]/is', '', $clean);
                $clean = preg_replace('/\[spoiler\].*?\[\/spoiler\]/is', '[Spoiler]', $clean);
                $clean = preg_replace('/\{img\d+\}/i', '[Imagen]', $clean);
                $clean = preg_replace('/\[b\]|\[\/b\]|\[i\]|\[\/i\]|\[u\]|\[\/u\]|\[s\]|\[\/s\]/i', '', $clean);
                $n['comment_snippet'] = mb_strimwidth(trim($clean), 0, 60, "...");
            }
            
            $stmt_unread = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
            $stmt_unread->execute([$user_id]);
            $unread_count = $stmt_unread->fetchColumn();
            
            echo json_encode(['success' => true, 'notifications' => $notifications, 'unread_count' => (int)$unread_count]);
            break;

        case 'mark_read':
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
                $stmt->execute([$id, $user_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
                $stmt->execute([$user_id]);
            }
            echo json_encode(['success' => true]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'invalid_action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'db_error', 'error' => $e->getMessage()]);
}
?>
