<?php
// views/lists.php
require_once 'config/db.php';
require_once 'includes/auth.php';

$list_types = [
    'all'           => 'Todo',
    'watching'      => 'Viendo',
    'plan_to_watch' => 'Por Ver',
    'completed'     => 'Completado',
    'on_hold'       => 'Pausado',
    'dropped'       => 'Descartado'
];

$active_filter = isset($_GET['filter']) && array_key_exists($_GET['filter'], $list_types) ? $_GET['filter'] : 'all';

$user_items = [];
if (isLoggedIn()) {
    $q = "SELECT ul.*, c.title, c.type, c.poster, c.mal_rating, c.total_episodes,
          (SELECT COUNT(*) FROM episodes WHERE content_id = c.id) AS ep_count
          FROM user_lists ul 
          JOIN content c ON ul.content_id = c.id 
          WHERE ul.user_id = ? AND c.publication_status = 'published'";
    $params = [$_SESSION['user_id']];

    if ($active_filter !== 'all') {
        $q .= " AND ul.status = ?";
        $params[] = $active_filter;
    }
    $q .= " ORDER BY ul.created_at DESC";
    $stmt = $pdo->prepare($q);
    $stmt->execute($params);
    $user_items = $stmt->fetchAll();
}

$type_labels = TYPE_LABELS;
?>
<section class="lists-view">
    <h1 class="lists-title">Mis Listas</h1>

    <div class="list-filters">
        <?php foreach($list_types as $key => $label): ?>
            <a href="index.php?page=lists&filter=<?php echo $key; ?>" 
               class="filter-pill <?php echo $active_filter == $key ? 'active' : ''; ?>">
                <?php echo $label; ?>
                <?php if ($key === 'all'): ?>
                    <span class="filter-count"><?php echo count($user_items); ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if (!isLoggedIn()): ?>
        <div class="lists-empty">
            <i class="far fa-heart"></i>
            <p>Inicia sesión para ver tus listas</p>
            <button onclick="toggleOverlay('login-overlay')" class="btn-play" style="padding: 12px 30px; font-size: 1rem;">Iniciar Sesión</button>
        </div>
    <?php elseif (empty($user_items)): ?>
        <div class="lists-empty">
            <i class="far fa-folder-open"></i>
            <p>No hay nada aquí todavía.<br>Agrega contenido desde la página de detalles.</p>
            <a href="index.php?page=catalog" class="btn-play" style="text-decoration: none; padding: 12px 30px; font-size: 1rem;">Explorar Catálogo</a>
        </div>
    <?php else: ?>
    <div class="list-table-wrap">
        <table class="list-table">
            <thead>
                <tr>
                    <th>Título</th>
                    <th>Tipo</th>
                    <th>Puntuación</th>
                    <th>Estado</th>
                    <th>Progreso</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($user_items as $entry): ?>
                <tr>
                    <td>
                        <a href="index.php?page=details&id=<?php echo $entry['content_id']; ?>" class="list-title-link">
                            <img src="<?php echo $entry['poster'] ?: 'https://placehold.co/40x60'; ?>" 
                                 class="list-poster-mini" onerror="this.src='https://placehold.co/40x60'">
                            <strong><?php echo htmlspecialchars($entry['title']); ?></strong>
                        </a>
                    </td>
                    <td><span class="type-badge-list"><?php echo $type_labels[$entry['type']] ?? ucfirst($entry['type']); ?></span></td>
                    <td><?php echo $entry['mal_rating'] ? number_format($entry['mal_rating'], 2) : '—'; ?></td>
                    <td><span class="status-pill-list status-<?php echo $entry['status']; ?>"><?php echo $list_types[$entry['status']]; ?></span></td>
                    <td class="list-progress">
                        <?php 
                        $total = ($entry['total_episodes'] > 0) ? $entry['total_episodes'] : ($entry['ep_count'] ?: '?');
                        echo $entry['current_episode'] . ' / ' . $total; 
                        ?>
                    </td>
                    <td>
                        <button class="list-remove-btn" onclick="removeFromList(<?php echo $entry['content_id']; ?>, this)" title="Quitar de lista">
                            <i class="fas fa-times"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>



<script>
function removeFromList(contentId, btn) {
    if (!confirm('¿Quitar este título de tu lista?')) return;
    fetch('ajax/toggle_list.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `content_id=${contentId}&status=${btn.closest('tr').querySelector('.status-pill-list').className.split('status-')[1]}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            btn.closest('tr').style.transition = 'opacity 0.3s';
            btn.closest('tr').style.opacity = '0';
            setTimeout(() => btn.closest('tr').remove(), 300);
        }
    });
}
</script>
