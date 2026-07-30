<?php
// ajax/comments.php
session_start();
require_once '../config/db.php';
require_once '../includes/functions_images.php';

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$user_id = $_SESSION['user_id'] ?? 0;
$is_admin = isset($_SESSION['role']) && strpos($_SESSION['role'], 'Admin') !== false;

try {
    switch ($action) {
        case 'post':
            if (!$user_id) {
                echo json_encode(['success' => false, 'message' => 'not_logged_in']);
                exit;
            }

            // Cooldown check: 30 seconds
            if (!$is_admin && isset($_SESSION['last_comment_time'])) {
                $elapsed = time() - $_SESSION['last_comment_time'];
                if ($elapsed < 30) {
                    echo json_encode([
                        'success' => false, 
                        'message' => 'cooldown', 
                        'remaining' => (30 - $elapsed)
                    ]);
                    exit;
                }
            }

            $content_id = (int)($_POST['content_id'] ?? 0);
            $episode_id = !empty($_POST['episode_id']) ? (int)$_POST['episode_id'] : null;

            // 5 comments per 24 hours per specific anime/episode limit
            if (!$is_admin) {
                $stmt_limit = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE user_id = ? AND content_id = ? AND episode_id <=> ? AND created_at >= NOW() - INTERVAL 24 HOUR");
                $stmt_limit->execute([$user_id, $content_id, $episode_id]);
                if ($stmt_limit->fetchColumn() >= 5) {
                    echo json_encode(['success' => false, 'message' => 'limit_reached', 'limit_msg' => 'Has alcanzado el límite de 5 comentarios por día en esta sección.']);
                    exit;
                }
            }
            $parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
            $text = trim($_POST['comment_text'] ?? '');
            
            if (empty($text) && empty($_FILES['image']['name'])) {
                echo json_encode(['success' => false, 'message' => 'empty_comment']);
                exit;
            }

            $image_urls = [];
            if (!empty($_FILES['image']['tmp_name'])) {
                $files = $_FILES['image'];
                $fileCount = is_array($files['name']) ? count($files['name']) : 1;
                if ($fileCount > 5) $fileCount = 5; // Hard limit
                
                for ($i = 0; $i < $fileCount; $i++) {
                    $tmpName = is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'];
                    $name = is_array($files['name']) ? $files['name'][$i] : $files['name'];
                    
                    if (empty($tmpName)) continue;
                    
                    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                    // Check if extension is valid
                    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) continue;

                    $filename_fallback = uniqid('comm_') . '_' . $i . '.' . $ext;
                    $target_fallback = '../uploads/comments/' . $filename_fallback;
                    
                    if (move_uploaded_file($tmpName, $target_fallback)) {
                        $image_urls[] = 'uploads/comments/' . $filename_fallback;
                        // Process AVIF and WEBP asynchronously
                        process_image_background($target_fallback);
                    }
                }
            }

            $primary_image = $image_urls[0] ?? null;

            // Corrected and updated INSERT with episode_id
            $stmt = $pdo->prepare("INSERT INTO comments (content_id, episode_id, user_id, parent_id, comment, image_attachment) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$content_id, $episode_id, $user_id, $parent_id, $text, $primary_image]);
            $new_comment_id = $pdo->lastInsertId();

            // Store additional images
            if (count($image_urls) > 1) {
                foreach ($image_urls as $idx => $url) {
                    if ($idx === 0) continue; // Already in image_attachment
                    $pdo->prepare("INSERT INTO comment_media (comment_id, image_url) VALUES (?, ?)")->execute([$new_comment_id, $url]);
                }
            }

            // Notify parent comment owner if this is a reply
            if ($parent_id) {
                $p_stmt = $pdo->prepare("SELECT user_id FROM comments WHERE id = ?");
                $p_stmt->execute([$parent_id]);
                $parent_comment = $p_stmt->fetch();
                
                if ($parent_comment && $parent_comment['user_id'] != $user_id) {
                    $n_stmt = $pdo->prepare("INSERT INTO notifications (user_id, sender_id, type, comment_id, content_id, episode_id) VALUES (?, ?, 'reply', ?, ?, ?)");
                    $n_stmt->execute([
                        $parent_comment['user_id'], 
                        $user_id, 
                        $new_comment_id, 
                        $content_id, 
                        $episode_id
                    ]);
                }
            }
            
            $_SESSION['last_comment_time'] = time();
            echo json_encode(['success' => true]);
            break;

        case 'get':
            $content_id = (int)($_POST['content_id'] ?? $_GET['content_id'] ?? 0);
            $episode_id = !empty($_POST['episode_id']) ? (int)$_POST['episode_id'] : (!empty($_GET['episode_id']) ? (int)$_GET['episode_id'] : null);
            $limit = (int)($_POST['limit'] ?? $_GET['limit'] ?? 50);
            $offset = (int)($_POST['offset'] ?? $_GET['offset'] ?? 0);

            $where = "c.content_id = ?";
            $params = [$user_id, $content_id];
            
            if ($episode_id !== null) {
                $where .= " AND c.episode_id = ?";
                $params[] = $episode_id;
            } else {
                $where .= " AND c.episode_id IS NULL";
            }

            // Total count for pagination
            $c_where = "content_id = ? AND " . ($episode_id !== null ? "episode_id = ?" : "episode_id IS NULL");
            $c_params = [$content_id];
            if ($episode_id !== null) $c_params[] = $episode_id;
            $total_count_stmt = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE $c_where");
            $total_count_stmt->execute($c_params);
            $total = (int)$total_count_stmt->fetchColumn();

            // Optimized query: Avoided subqueries for likes by joining the table
            $stmt = $pdo->prepare("
                SELECT c.*, u.username, u.avatar,
                up.username as parent_username,
                (SELECT reaction_type FROM comment_reactions WHERE comment_id = c.id AND user_id = ?) as user_reaction
                FROM comments c
                INNER JOIN users u ON c.user_id = u.id
                LEFT JOIN comments cp ON c.parent_id = cp.id
                LEFT JOIN users up ON cp.user_id = up.id
                WHERE $where
                ORDER BY c.created_at DESC
                LIMIT $limit OFFSET $offset
            ");
            $stmt->execute($params);
            $all = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Fetch reaction counts and details for each comment
            $reactionCounts = [];
            $reactionDetails = [];
            $comment_ids = array_column($all, 'id'); // Ensure $comment_ids is populated
            if (!empty($comment_ids)) {
                $placeholders = implode(',', array_fill(0, count($comment_ids), '?'));
                
                // Counts
                $r_stmt = $pdo->prepare("SELECT comment_id, reaction_type, COUNT(*) as qty FROM comment_reactions WHERE comment_id IN ($placeholders) GROUP BY comment_id, reaction_type");
                $r_stmt->execute($comment_ids);
                foreach ($r_stmt->fetchAll() as $r) {
                    $reactionCounts[$r['comment_id']][$r['reaction_type']] = $r['qty'];
                }

                // Usernames (limit to first 10 for performance)
                $u_stmt = $pdo->prepare("
                    SELECT r.comment_id, r.reaction_type, u.username 
                    FROM comment_reactions r 
                    JOIN users u ON r.user_id = u.id 
                    WHERE r.comment_id IN ($placeholders)
                    ORDER BY r.created_at ASC
                ");
                $u_stmt->execute($comment_ids);
                foreach ($u_stmt->fetchAll() as $rd) {
                    $reactionDetails[$rd['comment_id']][$rd['reaction_type']][] = $rd['username'];
                }
            }
            
            // Fetch ALL media for these comments
            // $comment_ids is already populated from the reaction fetching block
            $mediaMap = [];
            if (!empty($comment_ids)) {
                $placeholders = str_repeat('?,', count($comment_ids) - 1) . '?';
                $m_stmt = $pdo->prepare("SELECT comment_id, image_url FROM comment_media WHERE comment_id IN ($placeholders)");
                $m_stmt->execute($comment_ids);
                foreach ($m_stmt->fetchAll() as $m) {
                    $mediaMap[$m['comment_id']][] = $m['image_url'];
                }
                foreach($all as &$c) {
                    $c['media'] = $mediaMap[$c['id']] ?? [];
                    // Prepend primary image if any
                    if(!empty($c['image_attachment'])) array_unshift($c['media'], $c['image_attachment']);
                }
            }
            
            // Map table column names to front-end expected names
            $mappedAll = array_map(function($c) use ($reactionCounts, $reactionDetails) {
                $totalLikes = array_sum($reactionCounts[$c['id']] ?? []);
                return [
                    'id' => $c['id'],
                    'user_id' => $c['user_id'],
                    'content_id' => $c['content_id'],
                    'parent_id' => $c['parent_id'],
                    'comment_text' => $c['comment'], // Frontend expects comment_text
                    'image_url' => $c['image_attachment'] ? 'uploads/comments/' . basename($c['image_attachment']) : null,
                    'media' => array_map(function($m) { return 'uploads/comments/' . basename($m); }, $c['media'] ?? []),
                    'created_at' => $c['created_at'],
                    'username' => $c['username'],
                    'display_name' => $c['username'],
                    'parent_username' => $c['parent_username'],
                    'avatar' => (!empty($c['avatar']) && !str_contains($c['avatar'], 'default')) 
                                ? 'uploads/avatars/' . $c['avatar'] 
                                : 'assets/images/avatar.png',
                    'likes' => $totalLikes,
                    'reactions' => $reactionCounts[$c['id']] ?? [],
                    'reaction_details' => $reactionDetails[$c['id']] ?? [],
                    'user_reaction' => $c['user_reaction']
                ];
            }, $all);
            
            // Structure into threads (supports infinite nesting conceptually, but UI shows 2 levels)
            $commentMap = [];
            foreach ($mappedAll as $c) {
                $c['replies'] = [];
                $commentMap[$c['id']] = $c;
            }
            
            $threaded = [];
            foreach ($commentMap as $id => &$c) {
                if ($c['parent_id'] === null || $c['parent_id'] == 0) {
                    $threaded[] = &$c;
                } else {
                    if (isset($commentMap[$c['parent_id']])) {
                        $commentMap[$c['parent_id']]['replies'][] = &$c;
                    } else {
                        // Orphaned reply - might happen if parent was deleted? 
                        // Let's treat it as top-level if we want it to show up, 
                        // or just ignore it. For now, let's show it as top-level.
                        $threaded[] = &$c;
                    }
                }
            }
            
            echo json_encode([
                'success' => true, 
                'comments' => $threaded, 
                'total_count' => $total,
                'count' => count($all)
            ]);
            break;

        case 'react':
            if (!$user_id) {
                echo json_encode(['success' => false, 'message' => 'not_logged_in']);
                exit;
            }
            $comment_id = (int)($_POST['comment_id'] ?? 0);
            $type = $_POST['type'] ?? 'like';
            
            $check = $pdo->prepare("SELECT reaction_type FROM comment_reactions WHERE comment_id = ? AND user_id = ?");
            $check->execute([$comment_id, $user_id]);
            $existing = $check->fetchColumn();
            
            if ($existing) {
                if ($existing === $type) {
                    $pdo->prepare("DELETE FROM comment_reactions WHERE comment_id = ? AND user_id = ?")->execute([$comment_id, $user_id]);
                    echo json_encode(['success' => true, 'action' => 'removed']);
                } else {
                    $pdo->prepare("UPDATE comment_reactions SET reaction_type = ? WHERE comment_id = ? AND user_id = ?")->execute([$type, $comment_id, $user_id]);
                    
                    // Also update existing notification if any
                    $pdo->prepare("UPDATE notifications SET type = ?, created_at = NOW(), is_read = 0 WHERE sender_id = ? AND comment_id = ?")
                        ->execute([$type, $user_id, $comment_id]);
                        
                    echo json_encode(['success' => true, 'action' => 'updated', 'type' => $type]);
                }
            } else {
                $pdo->prepare("INSERT INTO comment_reactions (comment_id, user_id, reaction_type) VALUES (?, ?, ?)")->execute([$comment_id, $user_id, $type]);
                
                // Notify comment owner
                $c_stmt = $pdo->prepare("SELECT user_id, content_id, episode_id FROM comments WHERE id = ?");
                $c_stmt->execute([$comment_id]);
                $comm = $c_stmt->fetch();
                if ($comm && $comm['user_id'] != $user_id) {
                    $pdo->prepare("INSERT INTO notifications (user_id, sender_id, type, comment_id, content_id, episode_id) VALUES (?, ?, ?, ?, ?, ?)")
                        ->execute([$comm['user_id'], $user_id, $type, $comment_id, $comm['content_id'], $comm['episode_id']]);
                }
                echo json_encode(['success' => true, 'action' => 'added', 'type' => $type]);
            }
            break;

        case 'edit':
            if (!$user_id) {
                echo json_encode(['success' => false, 'message' => 'not_logged_in']);
                exit;
            }
            $comment_id = (int)($_POST['comment_id'] ?? 0);
            $new_text = $_POST['comment_text'] ?? '';
            
            if (empty($new_text)) {
                echo json_encode(['success' => false, 'message' => 'empty_content']);
                exit;
            }

            $stmt = $pdo->prepare("UPDATE comments SET comment = ? WHERE id = ? AND (user_id = ? OR ?)");
            $stmt->execute([$new_text, $comment_id, $user_id, $is_admin]);
            
            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'unauthorized_or_no_change']);
            }
            break;

        case 'delete':
            if (!$user_id) {
                echo json_encode(['success' => false, 'message' => 'not_logged_in']);
                exit;
            }
            $comment_id = (int)($_POST['comment_id'] ?? 0);
            $check = $pdo->prepare("SELECT user_id FROM comments WHERE id = ?");
            $check->execute([$comment_id]);
            $comm = $check->fetch();
            
            if ($comm && ($comm['user_id'] == $user_id || $is_admin)) {
                $pdo->prepare("DELETE FROM comments WHERE id = ?")->execute([$comment_id]);
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'unauthorized']);
            }
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'invalid_action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'db_error', 'error' => $e->getMessage()]);
}
