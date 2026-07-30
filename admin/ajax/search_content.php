<?php
// admin/ajax/search_content.php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
requireStaff();

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$type = isset($_GET['type']) ? trim($_GET['type']) : '';
$status = isset($_GET['status']) ? trim($_GET['status']) : '';
$season = isset($_GET['season']) ? trim($_GET['season']) : '';
$broadcast_day = isset($_GET['broadcast_day']) ? trim($_GET['broadcast_day']) : '';
$year = isset($_GET['year']) ? trim($_GET['year']) : '';
$genre = isset($_GET['genre']) ? trim($_GET['genre']) : '';
$publication_status = isset($_GET['publication_status']) ? trim($_GET['publication_status']) : 'published';


$where_clauses = [];
$params = [];

if (!empty($search)) {
    $where_clauses[] = "(title LIKE :search_t OR alternative_title LIKE :search_a)";
    $params[':search_t'] = "%$search%";
    $params[':search_a'] = "%$search%";
}

if (!empty($type)) {
    $where_clauses[] = "type = :type";
    $params[':type'] = $type;
}

if (!empty($status)) {
    $where_clauses[] = "status = :status";
    $params[':status'] = $status;
}

if (!empty($season)) {
    $where_clauses[] = "season = :season";
    $params[':season'] = $season;
}

if (!empty($broadcast_day)) {
    $where_clauses[] = "broadcast_day = :broadcast_day";
    $params[':broadcast_day'] = $broadcast_day;
}

if (!empty($year)) {
    $where_clauses[] = "release_year = :year";
    $params[':year'] = $year;
}

if (!empty($genre)) {
    $where_clauses[] = "category LIKE :genre";
    $params[':genre'] = "%$genre%";
}

$where_clauses[] = "publication_status = :pub_status";
$params[':pub_status'] = $publication_status;


$where_clause = !empty($where_clauses) ? " WHERE " . implode(" AND ", $where_clauses) : "";

$order_by = "created_at DESC";
if (!empty($search)) {
    $order_by = "(CASE 
        WHEN title LIKE :s_start THEN 1 
        WHEN title LIKE :s_word THEN 2 
        ELSE 3 
    END), title ASC";
    $params[':s_start'] = "$search%";
    $params[':s_word'] = "% $search%";
}

$contents_query = "SELECT content.*, (SELECT COUNT(*) FROM episodes WHERE content_id = content.id) AS current_episodes FROM content $where_clause ORDER BY $order_by";
$stmt = $pdo->prepare($contents_query);
$stmt->execute($params);
$contents = $stmt->fetchAll();

$admin_status_map = ['ongoing' => 'En emisión', 'finished' => 'Finalizado', 'upcoming' => 'Próximamente'];

if (empty($contents)) {
    echo '<tr><td colspan="5" style="padding: 3rem; text-align: center; color: var(--admin-text-muted);">No se encontraron resultados para "' . htmlspecialchars($search) . '".</td></tr>';
} else {
    foreach ($contents as $c) {
        $json_data = htmlspecialchars(json_encode($c), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $current_episodes = $c['current_episodes'];
        $total_episodes = ($c['total_episodes'] > 0) ? $c['total_episodes'] : '?';

        echo '<tr>';
        echo '<td><span style="color: var(--admin-text-muted); font-family: monospace;">#' . $c['id'] . '</span></td>';
        echo '<td>
                <div style="display: flex; align-items: center; gap: 12px;">
                    <img src="' . $c['poster'] . '" style="width: 35px; height: 50px; border-radius: 4px; object-fit: cover;" onerror="this.src=\'https://placehold.co/35x50\'">
                    <div>
                        <strong style="display: block; font-size: 0.95rem; margin-bottom: 2px;">' . htmlspecialchars($c['title']) . '</strong>
                        <span style="font-size: 0.75rem; color: var(--admin-text-muted); font-family: monospace;">Episodios: ' . $current_episodes . ' / ' . $total_episodes . '</span>
                    </div>
                </div>
              </td>';
        echo '<td><span class="type-badge">' . $c['type'] . '</span></td>';
        $status_class = ($c['status'] == 'ongoing') ? 'status-ongoing' : (($c['status'] == 'finished') ? 'status-finished' : '');
        $status_text = $admin_status_map[$c['status']] ?? ucfirst($c['status']);
        echo '<td><span class="type-badge ' . $status_class . '">' . $status_text . '</span></td>';
        echo '<td style="text-align: right;">
                <div style="display: flex; gap: 8px; justify-content: flex-end;">';

        if ($c['publication_status'] === 'draft') {
            echo '<button type="button" class="btn-admin btn-icon btn-publish" title="Publicar Ahora"
                    onclick="contentAction(\'publish\', ' . $c['id'] . ', \'' . addslashes($c['title']) . '\')">
                    <i class="fas fa-rocket"></i>
                  </button>';
            echo '<button type="button" class="btn-admin btn-admin-secondary btn-icon btn-admin-danger" title="Eliminar Permanentemente" 
                    onclick="contentAction(\'delete\', ' . $c['id'] . ', \'' . addslashes($c['title']) . '\')">
                    <i class="fas fa-trash-alt"></i>
                  </button>';
        } else {
            echo '<button type="button" class="btn-admin btn-icon btn-unpublish" title="Ocultar (Borrador)" 
                    onclick="contentAction(\'unpublish\', ' . $c['id'] . ', \'' . addslashes($c['title']) . '\')"> 
                    <i class="fas fa-eye-slash"></i>
                  </button>';
        }

        echo '      <a href="manage_episodes.php?content_id=' . $c['id'] . '" class="btn-admin btn-icon btn-episodes" title="Episodios"><i class="fas fa-list"></i></a>
                    <a href="javascript:void(0)" onclick="openModal(&apos;edit&apos;, ' . $json_data . ')" class="btn-admin btn-icon btn-edit" title="Editar"><i class="fas fa-pen"></i></a>
                </div>
              </td>';

        echo '</tr>';
    }
}
