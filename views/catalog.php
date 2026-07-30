<?php
// views/catalog.php
require_once 'config/db.php';

$type_filter_raw = isset($_GET['type']) ? $_GET['type'] : 'anime';
$type_array = array_filter(array_map('trim', explode(',', $type_filter_raw)));
$type_filter = !empty($type_array) ? $type_array[0] : 'anime'; // Primary type for headings if needed

$alpha = isset($_GET['alpha']) ? $_GET['alpha'] : 'all';
$genre_filter_raw = isset($_GET['genre']) ? trim($_GET['genre']) : '';
$genre_array = array_filter(array_map('trim', explode(',', $genre_filter_raw)));

$year_min = isset($_GET['year_min']) ? (int)$_GET['year_min'] : 1990;
$year_max = isset($_GET['year_max']) ? (int)$_GET['year_max'] : (int)date('Y');
$status_filter_raw = isset($_GET['status']) ? trim($_GET['status']) : '';
$status_array = array_filter(array_map('trim', explode(',', $status_filter_raw)));

$season_filter_raw = isset($_GET['season']) ? trim($_GET['season']) : '';
$season_array = array_filter(array_map('trim', explode(',', $season_filter_raw)));

$day_filter_raw = isset($_GET['broadcast_day']) ? trim($_GET['broadcast_day']) : '';
$day_array = array_filter(array_map('trim', explode(',', $day_filter_raw)));

// Pagination
$limit = 30; // 6 columns x 5 rows = 30 items
$page_num = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$offset = ($page_num - 1) * $limit;

$status_map = STATUS_LABELS;

$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

// Base Query
if (!empty($search_query)) {
    $sql = "SELECT *, 
            CASE 
                WHEN title = :search_exact THEN 1
                WHEN title LIKE :search_start_1 THEN 2
                WHEN alternative_title LIKE :search_start_2 THEN 3
                ELSE 4 
            END as relevance 
            FROM content WHERE publication_status = 'published'";
    $params = [
        ':search_exact' => $search_query,
        ':search_start_1' => $search_query . '%',
        ':search_start_2' => $search_query . '%'
    ];
} else {
    $sql = "SELECT * FROM content WHERE publication_status = 'published'";
    $params = [];
}

if (!empty($type_array)) {
    $type_placeholders = [];
    foreach ($type_array as $k => $t) {
        $p = ":type_" . $k;
        $type_placeholders[] = $p;
        $params[$p] = $t;
    }
    $sql .= " AND type IN (" . implode(',', $type_placeholders) . ")";
}

if ($alpha !== 'all' && $alpha !== '#') {
    $sql .= " AND title LIKE :alpha";
    $params[':alpha'] = $alpha . '%';
} elseif ($alpha === '#') {
    $sql .= " AND title REGEXP '^[0-9]'";
}

// Add Custom Text Search
if (!empty($search_query)) {
    $sql .= " AND (title LIKE :search_any_1 OR alternative_title LIKE :search_any_2)";
    $params[':search_any_1'] = $search_query . '%';
    $params[':search_any_2'] = $search_query . '%';
}

if (!empty($genre_array)) {
    foreach ($genre_array as $k => $g) {
        $p = ":genre_" . $k;
        $sql .= " AND category LIKE $p";
        $params[$p] = '%' . $g . '%';
    }
}

$sql .= " AND (release_year BETWEEN :year_min AND :year_max OR release_year IS NULL)";
$params[':year_min'] = $year_min;
$params[':year_max'] = $year_max;

if (!empty($status_array)) {
    $status_placeholders = [];
    foreach ($status_array as $k => $s) {
        $p = ":status_" . $k;
        $status_placeholders[] = $p;
        $params[$p] = $s;
    }
    $sql .= " AND status IN (" . implode(',', $status_placeholders) . ")";
}

if (!empty($season_array)) {
    $season_placeholders = [];
    foreach ($season_array as $k => $s) {
        $p = ":season_" . $k;
        $season_placeholders[] = $p;
        $params[$p] = $s;
    }
    $sql .= " AND season IN (" . implode(',', $season_placeholders) . ")";
}

if (!empty($day_array)) {
    $day_placeholders = [];
    foreach ($day_array as $k => $d) {
        $p = ":day_" . $k;
        $day_placeholders[] = $p;
        $params[$p] = $d;
    }
    $sql .= " AND broadcast_day IN (" . implode(',', $day_placeholders) . ")";
}

// Add Sorting Support
$sort_order = "title ASC";
if (isset($_GET['sort']) && $_GET['sort'] !== 'default') {
    switch ($_GET['sort']) {
        case 'rating': $sort_order = "mal_rating DESC"; break;
        case 'popular': $sort_order = "mal_rating DESC"; break; // Fallback to rating for now
        case 'newest': $sort_order = "id DESC"; break;
        case 'release': $sort_order = "release_year DESC"; break;
    }
} elseif (!empty($search_query)) {
    $sort_order = "relevance ASC, id DESC";
}
$sql .= " ORDER BY $sort_order LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
foreach ($params as $key => &$val) {
    if (is_int($val)) {
        $stmt->bindValue($key, $val, PDO::PARAM_INT);
    } else {
        $stmt->bindValue($key, $val);
    }
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$items = $stmt->fetchAll();

// Total count for pagination
$count_sql = "SELECT COUNT(*) FROM content WHERE publication_status = 'published'";
$count_params = [];
if (!empty($type_array)) {
    $count_sql .= " AND type IN (" . implode(',', $type_placeholders) . ")";
    foreach ($type_array as $k => $t) {
        $count_params[":type_" . $k] = $t;
    }
}
if ($alpha !== 'all' && $alpha !== '#') {
    $count_sql .= " AND title LIKE :alpha";
    $count_params[':alpha'] = $alpha . '%';
} elseif ($alpha === '#') {
    $count_sql .= " AND title REGEXP '^[0-9]'";
}
if (!empty($search_query)) {
    $count_sql .= " AND (title LIKE :search_any_1 OR alternative_title LIKE :search_any_2)";
    $count_params[':search_any_1'] = $search_query . '%';
    $count_params[':search_any_2'] = $search_query . '%';
}
if (!empty($genre_array)) {
    foreach ($genre_array as $k => $g) {
        $p = ":genre_" . $k;
        $count_sql .= " AND category LIKE $p";
        $count_params[$p] = '%' . $g . '%';
    }
}
$count_sql .= " AND (release_year BETWEEN :year_min AND :year_max OR release_year IS NULL)";
$count_params[':year_min'] = $year_min;
$count_params[':year_max'] = $year_max;

if (!empty($status_array)) {
    $count_sql .= " AND status IN (" . implode(',', $status_placeholders) . ")";
    foreach ($status_array as $k => $s) {
        $count_params[":status_" . $k] = $s;
    }
}

if (!empty($season_array)) {
    $count_sql .= " AND season IN (" . implode(',', $season_placeholders) . ")";
    foreach ($season_array as $k => $s) {
        $count_params[":season_" . $k] = $s;
    }
}

if (!empty($day_array)) {
    $count_sql .= " AND broadcast_day IN (" . implode(',', $day_placeholders) . ")";
    foreach ($day_array as $k => $d) {
        $count_params[":day_" . $k] = $d;
    }
}

$stmt_count = $pdo->prepare($count_sql);
$stmt_count->execute($count_params);
$total_items = $stmt_count->fetchColumn();
$total_pages = ceil($total_items / $limit);
?>
<section class="section-container catalog-view">
    <div class="catalog-header">
        <?php
        $type_heading_labels = ['anime' => 'Anime', 'movie' => 'Películas', 'series' => 'Series', 'manga' => 'Manga', 'comic' => 'Cómics', 'book' => 'Libros'];
        $type_heading = $type_heading_labels[$type_filter] ?? ucfirst($type_filter);
        ?>
        <h1 class="page-title">Catálogo de Animes</h1>
        
        <div class="alphabet-nav">
            <a href="index.php?page=catalog&type=<?php echo $type_filter; ?>&alpha=#" class="alpha-pill <?php echo $alpha=='#' ? 'active' : ''; ?>">#</a>
            <?php foreach(range('A', 'Z') as $char): ?>
                <a href="index.php?page=catalog&type=<?php echo $type_filter; ?>&alpha=<?php echo $char; ?>" class="alpha-pill <?php echo $alpha==$char ? 'active' : ''; ?>"><?php echo $char; ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <div id="mobile-filter-overlay" class="filter-overlay-responsive">
        <div class="filter-overlay-content">
            <div class="filter-mobile-header">
                <h2>Filtrar</h2>
                <button class="close-overlay" onclick="document.getElementById('mobile-filter-overlay').classList.remove('active')">&times;</button>
            </div>
            <div class="filter-controls-v2">
        <!-- TIPO -->
        <?php
        $type_label = 'Seleccionar';
        if (!empty($type_array)) {
            $type_names = ['anime' => 'Anime', 'movie' => 'Película', 'ova' => 'OVA', 'special' => 'Especial'];
            $first_type = $type_names[$type_array[0]] ?? ucfirst($type_array[0]);
            $type_label = '<strong>' . htmlspecialchars($first_type) . '</strong>';
            if (count($type_array) > 1) $type_label .= ' <span class="selection-badge">' . count($type_array) . '</span>';
        }
        ?>
        <div class="custom-select-group-v2 <?php echo !empty($type_array) ? 'has-value' : ''; ?>" id="filter-type">
            <div class="select-trigger" onclick="toggleFilterMenu('type-menu')">
                <span class="select-label">Tipo:</span>
                <span class="selected-value"><?php echo $type_label; ?></span>
                <i class="fas fa-chevron-down"></i>
            </div>
            <div class="filter-dropdown-menu" id="type-menu">
                <label class="check-item"><input type="checkbox" name="type[]" value="anime" <?php echo in_array('anime', $type_array) ? 'checked' : ''; ?>> <span>TV Anime</span></label>
                <label class="check-item"><input type="checkbox" name="type[]" value="movie" <?php echo in_array('movie', $type_array) ? 'checked' : ''; ?>> <span>Película</span></label>
                <label class="check-item"><input type="checkbox" name="type[]" value="ova" <?php echo in_array('ova', $type_array) ? 'checked' : ''; ?>> <span>OVA</span></label>
                <label class="check-item"><input type="checkbox" name="type[]" value="special" <?php echo in_array('special', $type_array) ? 'checked' : ''; ?>> <span>Especial</span></label>
            </div>
        </div>

        <!-- GENERO -->
        <?php
        $genre_label = 'Seleccionar';
        if (!empty($genre_array)) {
            // Lista maestra de géneros únicos (limpia)
            $genres_list = [
                'Acción', 'Aventura', 'Ciencia Ficción', 'Comedia', 'Deportes', 'Drama', 'Fantasía', 'Misterio', 
                'Recuentos de la Vida', 'Romance', 'Seinen', 'Shoujo', 'Shounen', 'Sobrenatural', 'Suspenso', 'Terror', 
                'Algoritmos Especiales', 'Antropomórfico', 'Artes Marciales', 'Carreras', 'Cyberpunk', 'Detectives', 
                'Ecchi', 'Elenco Adulto', 'Escolares', 'Espacial', 'Gore', 'Gourmet', 'Harem', 'Histórico', 
                'Idols (Hombre)', 'Idols (Mujer)', 'Infantil', 'Isekai', 'Josei', 'Juegos de Estrategia', 
                'Mahou Shoujo', 'Mecha', 'Militar', 'Mitología', 'Música', 'Parodia', 'Policiaco', 'Psicológico', 
                'Reencarnación', 'Samurai', 'Shoujo Ai', 'Shounen Ai', 'Superpoderes', 'Vampiros'
            ];
            
            $first_genre_raw = mb_strtolower($genre_array[0], 'UTF-8');
            $display_name = $genre_map[$first_genre_raw] ?? null;

            if (!$display_name) {
                foreach ($genres_list as $g) {
                    if (mb_strtolower($g, 'UTF-8') === $first_genre_raw) {
                        $display_name = $g;
                        break;
                    }
                }
            }
            
            if (!$display_name) $display_name = ucfirst($genre_array[0]);

            $genre_label = '<strong>' . htmlspecialchars($display_name) . '</strong>';
            
            // Contar selecciones únicas
            $unique_selections = array_unique(array_map(function($g) {
                $low = mb_strtolower($g, 'UTF-8');
                return GENRE_LABELS[$low] ?? $low;
            }, $genre_array));

            if (count($unique_selections) > 1) {
                $genre_label .= ' <span class="selection-badge">' . count($unique_selections) . '</span>';
            }
        } else {
            $genres_list = [
                'Acción', 'Aventura', 'Ciencia Ficción', 'Comedia', 'Deportes', 'Drama', 'Fantasía', 'Misterio', 
                'Recuentos de la Vida', 'Romance', 'Seinen', 'Shoujo', 'Shounen', 'Sobrenatural', 'Suspenso', 'Terror', 
                'Algoritmos Especiales', 'Antropomórfico', 'Artes Marciales', 'Carreras', 'Cyberpunk', 'Detectives', 
                'Ecchi', 'Elenco Adulto', 'Escolares', 'Espacial', 'Gore', 'Gourmet', 'Harem', 'Histórico', 
                'Idols (Hombre)', 'Idols (Mujer)', 'Infantil', 'Isekai', 'Josei', 'Juegos de Estrategia', 
                'Mahou Shoujo', 'Mecha', 'Militar', 'Mitología', 'Música', 'Parodia', 'Policiaco', 'Psicológico', 
                'Reencarnación', 'Samurai', 'Shoujo Ai', 'Shounen Ai', 'Superpoderes', 'Vampiros'
            ];
        }
        ?>
        <div class="custom-select-group-v2 <?php echo !empty($genre_array) ? 'has-value' : ''; ?>" id="filter-genre">
            <div class="select-trigger" onclick="toggleFilterMenu('genre-menu')">
                <span class="select-label">Género:</span>
                <span class="selected-value"><?php echo $genre_label; ?></span>
                <i class="fas fa-chevron-down"></i>
            </div>
            <div class="filter-dropdown-menu wide-menu" id="genre-menu">
                <div class="genre-grid">
                    <?php 
                    $selected_genres_lower = array_map(function($g) { return mb_strtolower($g, 'UTF-8'); }, $genre_array);
                    foreach($genres_list as $g): 
                        $isChecked = in_array(mb_strtolower($g, 'UTF-8'), $selected_genres_lower) ? 'checked' : '';
                    ?>
                        <label class="check-item"><input type="checkbox" name="genre[]" value="<?php echo mb_strtolower($g, 'UTF-8'); ?>" <?php echo $isChecked; ?>> <span><?php echo $g; ?></span></label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- AÑO -->
        <div class="custom-select-group-v2 <?php echo ($year_min != 1990 || $year_max != date('Y')) ? 'has-value' : ''; ?>" id="filter-year">
            <div class="select-trigger" onclick="toggleFilterMenu('year-menu')">
                <span class="select-label">Año:</span>
                <span class="selected-value" id="year-range-label"><strong><?php echo $year_min; ?> - <?php echo $year_max; ?></strong></span>
                <i class="fas fa-chevron-down"></i>
            </div>
            <div class="filter-dropdown-menu" id="year-menu" style="padding: 0.8rem 1.2rem;">
                <div class="range-slider-container">
                    <input type="range" min="1990" max="<?php echo date('Y'); ?>" value="<?php echo $year_min; ?>" id="year-min" oninput="updateYearLabel()">
                    <input type="range" min="1990" max="<?php echo date('Y'); ?>" value="<?php echo $year_max; ?>" id="year-max" oninput="updateYearLabel()">
                    <div class="range-track"></div>
                </div>
            </div>
        </div>

        <!-- ESTADO -->
        <?php
        $status_label = 'Seleccionar';
        if (!empty($status_array)) {
            $status_names = ['ongoing' => 'En emisión', 'finished' => 'Finalizado', 'upcoming' => 'Próximamente'];
            $first_status = $status_names[$status_array[0]] ?? ucfirst($status_array[0]);
            $status_label = '<strong>' . htmlspecialchars($first_status) . '</strong>';
            if (count($status_array) > 1) $status_label .= ' <span class="selection-badge">' . count($status_array) . '</span>';
        }
        ?>
        <div class="custom-select-group-v2 <?php echo !empty($status_array) ? 'has-value' : ''; ?>" id="filter-status">
            <div class="select-trigger" onclick="toggleFilterMenu('status-menu')">
                <span class="select-label">Estado:</span>
                <span class="selected-value"><?php echo $status_label; ?></span>
                <i class="fas fa-chevron-down"></i>
            </div>
            <div class="filter-dropdown-menu" id="status-menu">
                <label class="check-item"><input type="checkbox" name="status[]" value="ongoing" <?php echo in_array('ongoing', $status_array) ? 'checked' : ''; ?>> <span>En emisión</span></label>
                <label class="check-item"><input type="checkbox" name="status[]" value="finished" <?php echo in_array('finished', $status_array) ? 'checked' : ''; ?>> <span>Finalizado</span></label>
                <label class="check-item"><input type="checkbox" name="status[]" value="upcoming" <?php echo in_array('upcoming', $status_array) ? 'checked' : ''; ?>> <span>Próximamente</span></label>
            </div>
        </div>

        <!-- MOBILE SORT (hidden on PC) -->
        <div class="custom-select-group-v2 mobile-only-sort" id="filter-sort-mobile">
            <div class="select-trigger" onclick="toggleFilterMenu('sort-menu-mobile')">
                <span class="select-label">Ordenar por:</span>
                <?php 
                $sort_labels = [
                    'default' => 'Predeterminado',
                    'rating' => 'Puntuación',
                    'popular' => 'Populares',
                    'title' => 'Título',
                    'newest' => 'Últimos Agregados',
                    'release' => 'Últimos Estrenos'
                ];
                $current_sort = $_GET['sort'] ?? 'default';
                ?>
                <span class="selected-value"><strong><?php echo htmlspecialchars($sort_labels[$current_sort]); ?></strong></span>
                <i class="fas fa-chevron-down"></i>
            </div>
            <div class="filter-dropdown-menu" id="sort-menu-mobile">
                <?php foreach($sort_labels as $key => $lbl): ?>
                    <label class="check-item"><input type="radio" name="mobile_sort" value="<?php echo htmlspecialchars($key); ?>" <?php echo $current_sort == $key ? 'checked' : ''; ?>> <span><?php echo htmlspecialchars($lbl); ?></span></label>
                <?php endforeach; ?>
            </div>
        </div>

        <button class="btn-filtrar" onclick="applyFilters()">Filtrar</button>
    </div> <!-- /filter-controls-v2 -->
        </div> <!-- /filter-overlay-content -->
    </div> <!-- /filter-overlay-responsive -->

    <div class="catalog-results">
        <div class="results-header-row">
            <div class="results-header-top">
                <div class="result-count-v2"><?php echo $total_items; ?> <span class="sub-text">Resultados</span></div>
                <button class="btn-mobile-filter-v2" onclick="document.getElementById('mobile-filter-overlay').classList.add('active')">
                    <i class="fas fa-filter"></i> Filtros
                </button>
            </div>
            <div class="custom-sort">
                <span class="sort-prefix">Ordenar por:</span>
                <div class="sort-dropdown-trigger" onclick="this.parentElement.classList.toggle('active')">
                    <?php echo htmlspecialchars($sort_labels[$current_sort] ?? 'Predeterminado'); ?>
                    <i class="fas fa-chevron-down"></i>
                    <div class="sort-options-box">
                        <?php foreach($sort_labels as $key => $lbl): ?>
                            <?php 
                            $q = $_GET; 
                            $q['sort'] = $key;
                            if (isset($q['p'])) unset($q['p']); // Reset pagination
                            $link = 'index.php?' . http_build_query($q);
                            ?>
                            <a href="<?php echo htmlspecialchars($link); ?>" class="<?php echo $current_sort == $key ? 'active' : ''; ?>">
                                <?php echo htmlspecialchars($lbl); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="content-grid">
            <?php if(empty($items)): ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 4rem; color: var(--text-secondary);">
                    <i class="fas fa-search" style="font-size: 3rem; display: block; margin-bottom: 1rem;"></i>
                    No se encontraron resultados en esta categoría.
                </div>
            <?php endif; ?>
            <?php 
            $type_map = [
                'anime' => 'TV Anime',
                'movie' => 'Película',
                'series' => 'Serie',
                'manga' => 'Manga',
                'comic' => 'Cómic',
                'book' => 'Libro'
            ];
            foreach($items as $item): 
            ?>
            <div class="card">
                <a href="index.php?page=details&id=<?php echo $item['id']; ?>" onclick="if(window._zylosModalClosing) { event.preventDefault(); event.stopPropagation(); return false; }; if(!event.ctrlKey && !event.metaKey && !event.shiftKey) { event.preventDefault(); event.stopPropagation(); openPreview(<?php echo $item['id']; ?>); return false; }" style="text-decoration: none; color: inherit;">
                <div class="card-img-container">
                    <img src="<?php echo $item['poster'] ?: 'https://placehold.co/180x270?text=No+Poster'; ?>" 
                         alt="<?php echo htmlspecialchars($item['title']); ?>"
                         loading="lazy"
                         onerror="this.src='https://placehold.co/180x270?text=No+Disponible'">
                    
                    <span class="type-badge"><?php echo $type_map[$item['type']] ?? ucfirst($item['type']); ?></span>
                    
                    <div class="card-overlay">
                        <div class="overlay-info">
                            <span class="overlay-type"><?php echo $type_map[$item['type']] ?? ucfirst($item['type']); ?></span>
                            <h3 class="overlay-title"><?php echo htmlspecialchars($item['title']); ?></h3>
                            <p class="overlay-desc"><?php echo htmlspecialchars(mb_strimwidth($item['description'], 0, 100, "...")); ?></p>
                            <div class="btn-play-mini">
                                <i class="fas fa-play"></i> Ver ahora
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-info">
                    <div class="card-title"><?php echo htmlspecialchars($item['title']); ?></div>
                </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="pagination">
        <?php for($i=1; $i<=$total_pages; $i++): ?>
            <a href="index.php?page=catalog&type=<?php echo $type_filter; ?>&alpha=<?php echo $alpha; ?><?php echo !empty($search_query) ? '&search='.urlencode($search_query) : ''; ?>&p=<?php echo $i; ?>" class="page-btn <?php echo $i==$page_num ? 'active' : ''; ?>"><?php echo $i; ?></a>
        <?php endfor; ?>
        <?php if ($page_num < $total_pages): ?>
            <a href="index.php?page=catalog&type=<?php echo $type_filter; ?>&alpha=<?php echo $alpha; ?><?php echo !empty($search_query) ? '&search='.urlencode($search_query) : ''; ?>&p=<?php echo $page_num + 1; ?>" class="page-btn"><i class="fas fa-chevron-right"></i></a>
        <?php endif; ?>
    </div>
</section>



<script>
function toggleFilterMenu(id) {
    const menu = document.getElementById(id);
    const isOpen = menu.classList.contains('active');
    
    // Close other menus first
    document.querySelectorAll('.filter-dropdown-menu').forEach(m => m.classList.remove('active'));
    
    if (!isOpen) {
        menu.classList.add('active');
    }
}

// Close menus when clicking outside
document.addEventListener('click', (e) => {
    if (!e.target.closest('.custom-select-group-v2')) {
        document.querySelectorAll('.filter-dropdown-menu').forEach(menu => menu.classList.remove('active'));
    }
});

function updateYearLabel() {
    const minInput = document.getElementById('year-min');
    const maxInput = document.getElementById('year-max');
    const label = document.getElementById('year-range-label');
    const track = document.querySelector('.range-track');
    const group = document.getElementById('filter-year');

    if (!minInput || !maxInput) return;

    let min = parseInt(minInput.value);
    let max = parseInt(maxInput.value);

    if (min > max) {
        [min, max] = [max, min];
    }

    const currentYear = parseInt(maxInput.max) || new Date().getFullYear();

    if (min !== 1990 || max !== currentYear) {
        group.classList.add('has-value');
    } else {
        group.classList.remove('has-value');
    }

    label.innerHTML = `<strong>${min} - ${max}</strong>`;

    // Update track visual
    const percent1 = ((min - 1990) / (currentYear - 1990)) * 100;
    const percent2 = ((max - 1990) / (currentYear - 1990)) * 100;
    track.style.background = `linear-gradient(to right, rgba(255, 255, 255, 0.05) ${percent1}%, var(--accent) ${percent1}%, var(--accent) ${percent2}%, rgba(255, 255, 255, 0.05) ${percent2}%)`;
}

function updateFilterLabels() {
    document.querySelectorAll('.custom-select-group-v2').forEach(group => {
        // Skip the sort group — it always has a checked radio (default), so
        // it would always be highlighted even when nothing is really "filtered".
        if (group.id === 'filter-sort-mobile') return;

        const checkboxes = group.querySelectorAll('input:checked');
        const triggerLabel = group.querySelector('.selected-value');
        
        if (checkboxes.length > 0) {
            group.classList.add('has-value');
            const firstLabel = checkboxes[0].parentElement.querySelector('span').innerText;
            const count = checkboxes.length;
            
            if (count > 1) {
                triggerLabel.innerHTML = `<strong>${firstLabel}</strong> <span class="selection-badge">${count}</span>`;
            } else {
                triggerLabel.innerHTML = `<strong>${firstLabel}</strong>`;
            }
        } else {
            if (group.id !== 'filter-year') {
                group.classList.remove('has-value');
                triggerLabel.innerText = 'Seleccionar';
            }
        }
    });
}

// Attach listeners to all checkboxes and radios
document.querySelectorAll('.filter-dropdown-menu input').forEach(input => {
    input.addEventListener('change', updateFilterLabels);
});

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    updateYearLabel();
    updateFilterLabels();
});


function applyFilters() {
    let url = new URL(window.location.href);
    url.searchParams.set('page', 'catalog');
    
    // Type (Array)
    const typeChecks = document.querySelectorAll('input[name="type[]"]:checked');
    if (typeChecks.length > 0) {
        const types = Array.from(typeChecks).map(cb => cb.value).join(',');
        url.searchParams.set('type', types);
    } else {
        url.searchParams.delete('type');
    }

    // Genre (Array)
    const genreChecks = document.querySelectorAll('input[name="genre[]"]:checked');
    if (genreChecks.length > 0) {
        const genres = Array.from(genreChecks).map(cb => cb.value).join(',');
        url.searchParams.set('genre', genres);
    } else {
        url.searchParams.delete('genre');
    }

    // Year Range
    const minYear = document.getElementById('year-min').value;
    const maxYear = document.getElementById('year-max').value;
    const currentYear = document.getElementById('year-max').max;
    
    if (minYear != 1990 || maxYear != currentYear) {
        url.searchParams.set('year_min', minYear);
        url.searchParams.set('year_max', maxYear);
    } else {
        url.searchParams.delete('year_min');
        url.searchParams.delete('year_max');
    }

    // Status (Array)
    const statusChecks = document.querySelectorAll('input[name="status[]"]:checked');
    if (statusChecks.length > 0) {
        const statuses = Array.from(statusChecks).map(cb => cb.value).join(',');
        url.searchParams.set('status', statuses);
    } else {
        url.searchParams.delete('status');
    }

    // Mobile Sort
    const mobileSortCheck = document.querySelector('input[name="mobile_sort"]:checked');
    if (mobileSortCheck && window.innerWidth <= 768) {
        url.searchParams.set('sort', mobileSortCheck.value);
    }

    // Reset pagination when filtering
    url.searchParams.delete('p');

    window.location.href = url.toString();
}

// ─── Move filter overlay to body to escape transform stacking context ──────
// The #main-content element uses a CSS transform (fadeInUp animation), which
// causes children with position:fixed to be positioned relative to it instead
// of the viewport. Moving the overlay to <body> fixes this.
(function moveCatalogOverlay() {
    function doMove() {
        if (window.innerWidth > 768) return; // Keep at top on PC
        const overlay = document.getElementById('mobile-filter-overlay');
        if (overlay && overlay.parentNode !== document.body) {
            document.body.appendChild(overlay);
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', doMove);
    } else {
        doMove();
    }
})();
</script>
