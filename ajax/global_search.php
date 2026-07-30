<?php
// ajax/global_search.php
require_once '../config/db.php';
require_once '../includes/auth.php';

$search = isset($_GET['search']) ? $_GET['search'] : '';

if (empty($search)) {
    exit;
}

$stmt = $pdo->prepare("
    SELECT id, title, poster, type, status,
    CASE 
        WHEN title = ? THEN 1
        WHEN title LIKE ? THEN 2
        WHEN alternative_title LIKE ? THEN 3
        ELSE 4 
    END as relevance
    FROM content 
    WHERE (title LIKE ? OR alternative_title LIKE ?) AND publication_status = 'published' 
    ORDER BY relevance ASC, created_at DESC 
    LIMIT 5
");
$stmt->execute([
    $search,
    "$search%",
    "$search%",
    "$search%",
    "$search%"
]);
$results = $stmt->fetchAll();

if (empty($results)) {
    echo '<div class="search-result-item" style="padding: 15px; text-align: center; color: var(--text-secondary); font-size: 0.9rem;">No se encontraron resultados</div>';
} else {
    foreach ($results as $item) {
        $type_label = ($item['type'] === 'anime') ? 'Anime' : ucfirst($item['type']);
        echo '<a href="index.php?page=details&id=' . $item['id'] . '" class="search-result-item">
                <img src="' . $item['poster'] . '" class="search-result-img" onerror="this.src=\'https://placehold.co/40x55\'">
                <div class="search-result-info">
                    <div class="search-result-title">' . htmlspecialchars($item['title']) . '</div>
                    <div class="search-result-meta">' . $type_label . ' • ' . ($item['status'] == 'ongoing' ? 'En emisión' : 'Finalizado') . '</div>
                </div>
              </a>';
    }
    echo '<a href="index.php?page=catalog&search=' . urlencode($search) . '" class="search-result-all">Ver todos los resultados &rarr;</a>';
}
