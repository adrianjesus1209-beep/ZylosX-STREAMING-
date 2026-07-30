<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'not_logged_in']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action  = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'toggle_seen':
            $episode_id = (int)($_POST['episode_id'] ?? 0);
            if ($episode_id <= 0) {
                echo json_encode(['success' => false, 'message' => 'invalid_episode']);
                exit;
            }

            // Check if already seen
            $stmt = $pdo->prepare("SELECT 1 FROM episode_seen WHERE user_id = ? AND episode_id = ?");
            $stmt->execute([$user_id, $episode_id]);
            $is_seen = $stmt->fetchColumn();

            if ($is_seen) {
                // Un-mark only the current episode
                $pdo->prepare("DELETE FROM episode_seen WHERE user_id = ? AND episode_id = ?")
                    ->execute([$user_id, $episode_id]);
                echo json_encode(['success' => true, 'is_seen' => false]);
                exit;
            }

            // Get episode info (only from published content)
            $epInfo = $pdo->prepare("SELECT e.content_id, e.number FROM episodes e JOIN content c ON e.content_id = c.id WHERE e.id = ? AND c.publication_status = 'published'");
            $epInfo->execute([$episode_id]);
            $epInfo = $epInfo->fetch();

            if (!$epInfo) {
                echo json_encode(['success' => false, 'message' => 'episode_not_found']);
                exit;
            }

            $c_id   = $epInfo['content_id'];
            $ep_num = $epInfo['number'];

            // Bulk-insert seen for all episodes <= current (INSERT IGNORE skips already-seen)
            $prior = $pdo->prepare("SELECT id FROM episodes WHERE content_id = ? AND number <= ?");
            $prior->execute([$c_id, $ep_num]);
            $prior_ids = $prior->fetchAll(PDO::FETCH_COLUMN);

            $ins = $pdo->prepare("INSERT IGNORE INTO episode_seen (user_id, episode_id) VALUES (?, ?)");
            foreach ($prior_ids as $ep_id) {
                $ins->execute([$user_id, $ep_id]);
            }

            // Sync user_lists
            $l = $pdo->prepare("SELECT id, status, current_episode FROM user_lists WHERE user_id = ? AND content_id = ?");
            $l->execute([$user_id, $c_id]);
            $list_entry = $l->fetch();

            if ($list_entry) {
                $new_status = in_array($list_entry['status'], ['plan_to_watch', 'todo']) ? 'watching' : $list_entry['status'];
                $new_ep     = max((int)$list_entry['current_episode'], (int)$ep_num);
                $pdo->prepare("UPDATE user_lists SET status = ?, current_episode = ? WHERE id = ?")
                    ->execute([$new_status, $new_ep, $list_entry['id']]);
            } else {
                $pdo->prepare("INSERT INTO user_lists (user_id, content_id, status, current_episode) VALUES (?, ?, 'watching', ?)")
                    ->execute([$user_id, $c_id, $ep_num]);
            }

            echo json_encode(['success' => true, 'is_seen' => true, 'marked_up_to' => $ep_num]);
            break;

        case 'unmark_seen':
            $episode_id   = (int)($_POST['episode_id'] ?? 0);
            $content_id_p = (int)($_POST['content_id'] ?? 0);
            $cascade_from = (int)($_POST['cascade_from'] ?? 0);  // episode NUMBER to start deleting from

            // Security: Verify content is published
            $checkC = $pdo->prepare("SELECT 1 FROM content WHERE id = ? AND publication_status = 'published'");
            $checkC->execute([$content_id_p]);
            if (!$checkC->fetch()) {
                echo json_encode(['success' => false, 'message' => 'content_not_published']);
                exit;
            }

            // Get all episode IDs for this content with number >= cascade_from
            $ep_ids_stmt = $pdo->prepare("SELECT id FROM episodes WHERE content_id = ? AND number >= ?");
            $ep_ids_stmt->execute([$content_id_p, $cascade_from]);
            $ep_ids = $ep_ids_stmt->fetchAll(PDO::FETCH_COLUMN);

            if (!empty($ep_ids)) {
                $placeholders = implode(',', array_fill(0, count($ep_ids), '?'));
                $del_stmt = $pdo->prepare("DELETE FROM episode_seen WHERE user_id = ? AND episode_id IN ($placeholders)");
                $del_stmt->execute(array_merge([$user_id], $ep_ids));
            }

            // Update user_lists current_episode to cascade_from - 1
            $new_progress = max(0, $cascade_from - 1);
            $pdo->prepare("UPDATE user_lists SET current_episode = ? WHERE user_id = ? AND content_id = ? AND current_episode >= ?")
                ->execute([$new_progress, $user_id, $content_id_p, $cascade_from]);

            echo json_encode(['success' => true, 'unmarked_from' => $cascade_from]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'invalid_action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'db_error', 'error' => $e->getMessage()]);
}
