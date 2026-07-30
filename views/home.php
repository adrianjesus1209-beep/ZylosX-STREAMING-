<?php
// views/home.php
require_once 'config/db.php';

// Fetch Active Banners for the slider
$banners = $pdo->query("SELECT * FROM hero_banners WHERE is_active = 1 ORDER BY order_index ASC, id DESC")->fetchAll();

// Fetch Latest Content based on current type selection (only published)
$type_filter = isset($_GET['type']) ? $_GET['type'] : 'anime';
$latest_content = $pdo->prepare("SELECT id, poster, title, type, description FROM content WHERE type = ? AND publication_status = 'published' ORDER BY created_at DESC LIMIT 30");
$latest_content->execute([$type_filter]);
$items = $latest_content->fetchAll();

$latest_episodes_stmt = $pdo->query("
    SELECT e.id as episode_id, e.number, e.title as episode_title, e.thumbnail, e.thumb_position, e.created_at,
           c.id as content_id, c.title as anime_title, c.poster, c.type,
           (SELECT COUNT(*) FROM comments WHERE episode_id = e.id) as comments_count 
    FROM episodes e 
    JOIN content c ON e.content_id = c.id 
    WHERE c.publication_status = 'published' AND c.status = 'ongoing'
    ORDER BY e.created_at DESC 
    LIMIT 25
");
$latest_episodes = $latest_episodes_stmt->fetchAll();

$status_map = STATUS_LABELS;
?>

<?php if (!empty($banners)): ?>
<!-- Swiper CSS+JS are now preloaded and loaded in index.php head for performance -->
<!-- Swiper Hero Slider -->
<div class="swiper-container hero-slider">
    <div class="swiper-wrapper">
            <?php 
                // Bulk fetch content for all banner links (avoids N+1 queries)
                $banner_content_ids = [];
                foreach ($banners as $b) {
                    if (preg_match('/id=(\d+)/', $b['link_url'], $m)) {
                        $banner_content_ids[] = (int)$m[1];
                    }
                }
                $banner_content_map = [];
                if (!empty($banner_content_ids)) {
                    $ids_placeholders = implode(',', array_fill(0, count($banner_content_ids), '?'));
                    $cstmt = $pdo->prepare("SELECT id, title as content_title, description as content_desc, banner as content_banner, type, release_year, season, status, category FROM content WHERE id IN ($ids_placeholders) AND publication_status = 'published'");
                    $cstmt->execute($banner_content_ids);
                    foreach ($cstmt->fetchAll() as $bc) {
                        $banner_content_map[$bc['id']] = $bc;
                    }
                }
            ?>
            <?php foreach($banners as $b): 
                $content_meta = null;
                if (preg_match('/id=(\d+)/', $b['link_url'], $matches)) {
                    $cid = (int)$matches[1];
                    $content_meta = $banner_content_map[$cid] ?? null;
                }

                // Fallback logic: Use content data if hero_banner fields are empty
                $final_title = !empty($b['title']) ? $b['title'] : ($content_meta['content_title'] ?? 'Sin Título');
                $final_desc = !empty($b['description']) ? $b['description'] : ($content_meta['content_desc'] ?? '');
                $final_banner = !empty($b['banner_url']) ? $b['banner_url'] : ($content_meta['content_banner'] ?? 'https://placehold.co/1200x600?text=No+Banner');

                $display_type = $content_meta ? display_type($content_meta['type']) : 'Anime';
            ?>
        <div class="swiper-slide hero">
            <div class="hero-bg" style="background-image: url('<?php echo htmlspecialchars($final_banner); ?>'); background-position: center <?php echo $b['banner_position'] ?? 50; ?>%;"></div>
            <div class="hero-inner">
                <div class="hero-content">
                <h1 class="hero-title"><?php echo htmlspecialchars($final_title); ?></h1>
                
                <?php if ($content_meta): ?>
                <div class="hero-meta-row">
                    <span class="hero-type-tag"><?php echo $display_type; ?></span>
                    <span class="meta-sep">&bull;</span>
                    <span><?php echo $content_meta['release_year']; ?></span>
                    <?php if(!empty($content_meta['season'])): ?>
                    <span class="meta-sep">&bull;</span>
                    <span><?php echo $content_meta['season']; ?></span>
                    <?php endif; ?>
                    <span class="meta-sep">&bull;</span>
                    <?php 
                        $display_status = $status_map[$content_meta['status']] ?? ucfirst($content_meta['status']);
                        $status_class = '';
                        if ($content_meta['status'] === 'ongoing') $status_class = 'status-active';
                        elseif ($content_meta['status'] === 'finished') $status_class = 'status-finished-text';
                        elseif ($content_meta['status'] === 'upcoming') $status_class = 'status-upcoming-text';
                    ?>
                    <span class="<?php echo $status_class; ?>">
                        <?php echo $display_status; ?>
                        <?php if($content_meta['status'] === 'ongoing'): ?><span class="dot-indicator"></span><?php endif; ?>
                    </span>
                </div>

                <?php if (!empty($content_meta['category'])): ?>
                <div class="hero-tag-pills">
                    <?php 
                    $tags = array_map('trim', explode(',', $content_meta['category']));
                    foreach($tags as $tag): if(empty($tag)) continue; 
                        $display_tag = display_genre($tag);
                    ?>
                        <a href="index.php?page=catalog&type=<?php echo urlencode($content_meta['type'] ?? 'anime'); ?>&genre=<?php echo urlencode($tag); ?>" class="hero-tag-pill" style="text-decoration: none;"><?php echo htmlspecialchars($display_tag); ?></a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <?php else: ?>
                <!-- Fallback info for external links -->
                <div class="hero-meta-row">
                    <span class="hero-type-tag"><?php echo $display_type; ?></span>
                    <span class="meta-sep">&bull;</span>
                    <span>Recomendado</span>
                </div>
                <div class="hero-tag-pills">
                    <a href="index.php?page=catalog&type=anime&genre=Acci%C3%B3n" class="hero-tag-pill" style="text-decoration: none;">Acción</a>
                    <a href="index.php?page=catalog&type=anime&genre=Aventura" class="hero-tag-pill" style="text-decoration: none;">Aventura</a>
                    <a href="index.php?page=catalog&type=anime&genre=Fantas%C3%ADa" class="hero-tag-pill" style="text-decoration: none;">Fantasía</a>
                </div>
                <?php endif; ?>

                <p class="hero-description">
                    <?php echo htmlspecialchars($final_desc); ?>
                </p>
                <div class="hero-actions">
                    <a href="<?php echo htmlspecialchars($b['link_url']); ?>" class="btn-hero-v3">
                        <span class="btn-play-icon"><i class="fas fa-play"></i></span>
                        Ver <?php 
                            // Extract the main noun for the button (e.g., from 'TV Anime' to 'Anime')
                            $parts = explode(' ', $display_type);
                            echo $parts[count($parts)-1]; 
                        ?>
                    </a>
                </div>
                </div>
            </div>
        </div>
            <?php endforeach; ?>
        </div>
        
    <!-- Navigation Buttons & Pagination — centered within 1400px -->
    <div class="hero-nav-outer">
        <div class="hero-nav-inner">
            <div class="hero-nav-wrapper">
                <div class="hero-nav-btn hero-nav-prev"><i class="fas fa-chevron-left"></i></div>
                <div class="hero-nav-btn hero-nav-next"><i class="fas fa-chevron-right"></i></div>
            </div>
        </div>
    </div>
    
    <!-- Pagination -->
    <div class="swiper-pagination"></div>
</div>
<?php endif; ?>

<?php if (!empty($banners)): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    new Swiper('.hero-slider', {
        loop: true,
        autoplay: {
            delay: 5000,
            disableOnInteraction: false,
        },
        pagination: {
            el: '.swiper-pagination',
            clickable: true,
        },
        navigation: {
            nextEl: '.hero-nav-next',
            prevEl: '.hero-nav-prev',
        },
        effect: 'fade',
        fadeEffect: {
            crossFade: true
        }
    });
});
</script>
<?php endif; ?>

<section class="section-container">
    <div class="results-header-row section-header">
        <h2 class="section-title-main">
            Episodios
            <span class="section-subtitle-caps">EN EMISIÓN RECIENTES</span>
        </h2>
    </div>
    
    <div class="content-grid episode-grid-container">
        <?php if(empty($latest_episodes)): ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 4rem; color: var(--text-secondary);">
                <i class="fas fa-video-slash" style="font-size: 3rem; display: block; margin-bottom: 1rem;"></i>
                No hay episodios recientes disponibles.
            </div>
        <?php endif; ?>
        <?php foreach($latest_episodes as $key => $ep): ?>
        <div class="card card-episode">
            <a href="index.php?page=player&id=<?php echo $ep['content_id']; ?>&ep=<?php echo $ep['number']; ?>" style="text-decoration: none; color: inherit;">
                <div class="card-img-container episode-thumbnail">
                    <?php 
                        // Regla de Visibilidad: Se ignora $ep['thumbnail'] deliberadamente en Home
                        // para que la miniatura personalizada (del episodio) sea independiente de esta sección,
                        // dejando que controle solo la portada principal de la serie.
                        $tb_src = !empty($ep['poster']) ? $ep['poster'] : 'https://placehold.co/320x180?text=No+Poster';
                        $tb_alt = htmlspecialchars($ep['anime_title'] . ' ' . $ep['episode_title']);
                        $tb_priority = ($key < 4) ? 'high' : 'auto';
                        $tb_loading = ($key < 4) ? 'eager' : 'lazy';
                        echo render_picture($tb_src, $tb_alt, '', '', 'object-position: ' . htmlspecialchars($ep['thumb_position'] ?? '50% 50%') . ';', $tb_loading, $tb_priority);
                    ?>
                    
                    <span class="type-badge">Episodio <?php echo $ep['number']; ?></span>
                    <span class="time-badge-v2"><?php echo time_elapsed_string_es($ep['created_at']); ?></span>
                    <span class="comment-badge"><i class="fas fa-comment"></i> <?php echo $ep['comments_count']; ?></span>
                    
                    <div class="card-overlay">
                        <div class="overlay-info">
                            <span class="overlay-type"><?php echo $type_map[$ep['type']] ?? ucfirst($ep['type']); ?></span>
                            <h3 class="overlay-title"><?php echo htmlspecialchars($ep['anime_title']); ?></h3>
                            <div class="btn-play-mini">
                                <i class="fas fa-play"></i> Ver ahora
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-info">
                    <div class="card-title"><?php echo htmlspecialchars($ep['anime_title']); ?></div>
                    <div class="desktop-only" style="color: var(--text-secondary); font-size: 0.8rem; margin-top: 4px;">
                        <?php echo $ep['episode_title'] ? htmlspecialchars($ep['episode_title']) : 'Episodio ' . $ep['number']; ?>
                    </div>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="section-container">
    <div class="results-header-row section-header">
        <h2 class="section-title-main">
            Animes
            <span class="section-subtitle-caps">recientemente agregados</span>
        </h2>
        <a href="index.php?page=catalog" class="btn-secondary btn-catalog-v2">
            <i class="fas fa-layer-group"></i>
            Catalogo de <?php echo ucfirst($type_filter); ?>s
        </a>
    </div>
    
    <div class="content-grid content-grid-6">
        <?php if(empty($items)): ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 4rem; color: var(--text-secondary);">
                <i class="fas fa-folder-open" style="font-size: 3rem; display: block; margin-bottom: 1rem;"></i>
                No hay contenido disponible en esta categoría.
            </div>
        <?php endif; ?>
        <?php foreach($items as $item): ?>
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
</section>

