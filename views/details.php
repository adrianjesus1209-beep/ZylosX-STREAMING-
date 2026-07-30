<?php
// views/details.php
require_once 'config/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare("SELECT id, title, alternative_title, poster, banner, description, type, status, release_year, season, category, mal_rating FROM content WHERE id = ? AND publication_status = 'published'");
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    echo "<div class='section-container' style='text-align:center; padding: 5rem;'>
            <h1>404</h1>
            <p>Contenido no encontrado.</p>
            <a href='index.php' class='btn-primary'>Volver al Inicio</a>
          </div>";
} else {
    $ep_stmt = $pdo->prepare("
        SELECT e.id, e.number, e.title, e.thumbnail, e.thumb_position, 
               (SELECT COUNT(*) FROM comments WHERE episode_id = e.id) as comments_count 
        FROM episodes e 
        WHERE e.content_id = ? 
        ORDER BY e.number ASC
    ");
    $ep_stmt->execute([$id]);
    $episodes = $ep_stmt->fetchAll();

    // Fetch comment total for content
    $comm_count = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE content_id = ?");
    $comm_count->execute([$id]);
    $comment_total = $comm_count->fetchColumn();

    // Localized values
    $display_type = display_type($item['type']);
    $display_status = display_status($item['status']);
    $display_year = $item['release_year'] ?: '2024';

    // Check if user already has this in their list
    $user_list_status = null;
    if (isset($_SESSION['user_id'])) {
        $ul = $pdo->prepare("SELECT status FROM user_lists WHERE user_id = ? AND content_id = ?");
        $ul->execute([$_SESSION['user_id'], $id]);
        $ul_row = $ul->fetch();
        $user_list_status = $ul_row ? $ul_row['status'] : null;
    }

    // Fetch current user data for avatar
    $uData = null;
    if (isset($_SESSION['user_id'])) {
        $u_stmt = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
        $u_stmt->execute([$_SESSION['user_id']]);
        $uData = $u_stmt->fetch();
    }
?>
<section class="details-view-v2">
    <!-- Hero Backdrop -->
    <div class="details-backdrop" style="background-image: url('<?php echo $item['banner'] ?: $item['poster']; ?>');"></div>

    <div class="details-main-content">
        <!-- Content Card -->
        <div class="content-hero-card">
            <div class="hero-card-grid">
                <div class="hero-poster-wrapper">
                    <?php echo render_picture($item['poster'], htmlspecialchars($item['title']), 'hero-poster-v2', '', '', 'auto', 'high'); ?>
                </div>
                
                <div class="hero-info-v2">
                    <h1 class="hero-title-v2"><?php echo htmlspecialchars($item['title']); ?></h1>
                    <?php if($item['alternative_title']): ?>
                        <div class="hero-subtitle-v2"><?php echo htmlspecialchars($item['alternative_title']); ?></div>
                    <?php endif; ?>

                    <div class="hero-meta-line">
                        <span><?php echo $display_type; ?></span>
                        <span class="meta-dot"></span>
                <span><?php echo $item['release_year']; ?></span>
                <?php if(!empty($item['season'])): ?>
                <span class="meta-sep">&bull;</span>
                <span><?php echo $item['season']; ?></span>
                <?php endif; ?>
                <span class="meta-sep">&bull;</span>
                        <span class="status-tag"><?php echo $display_status; ?></span>
                    </div>

                    <div class="hero-genres-v2">
                        <?php 
                    $cats = explode(',', $item['category']);
                        foreach($cats as $c): 
                            if(trim($c)):
                                $display_c = display_genre($c);
                        ?>
                            <a href="index.php?page=catalog&type=<?php echo $item['type']; ?>&genre=<?php echo urlencode(trim($c)); ?>" class="genre-pill-v2"><?php echo htmlspecialchars($display_c); ?></a>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                    </div>

                    <div class="hero-description-v2">
                        <p><?php echo nl2br(htmlspecialchars($item['description'] ?: 'Sin descripciÃ³n disponible.')); ?></p>
                    </div>
                </div>
            </div>

            <!-- Bottom actions bar â€” full width -->
            <div class="hero-actions-v2">
                <div class="rating-box-v2">
                    <i class="fas fa-star"></i>
                    <div class="rating-details">
                        <span class="rating-value"><?php echo number_format($item['mal_rating'], 2); ?></span>
                        <span class="rating-label">MAL RATING</span>
                    </div>
                </div>

                <div class="action-buttons-group">
                    <!-- Add to List Dropdown -->
                    <div class="list-dropdown-wrap" id="list-dropdown-wrap">
                        <div class="split-button">
                            <button class="btn-main-action" id="btn-list-label" onclick="toggleListOption('watching')">
                                <i class="fas fa-<?php echo $user_list_status ? 'check' : 'plus'; ?>"></i>
                                <span id="list-status-text"><?php echo $user_list_status ? ucfirst(str_replace('_', ' ', $user_list_status)) : 'Agregar a lista'; ?></span>
                            </button>
                            <button class="btn-dropdown-action" onclick="document.getElementById('list-menu').classList.toggle('open')">
                                <i class="fas fa-chevron-down"></i>
                            </button>
                        </div>
                        <div class="list-dropdown-menu" id="list-menu">
                            <div class="list-option <?php echo $user_list_status == 'watching' ? 'active' : ''; ?>" onclick="toggleListOption('watching')">
                                <i class="fas fa-play-circle"></i> Viendo
                            </div>
                            <div class="list-option <?php echo $user_list_status == 'plan_to_watch' ? 'active' : ''; ?>" onclick="toggleListOption('plan_to_watch')">
                                <i class="far fa-clock"></i> Por Ver
                            </div>
                            <div class="list-option <?php echo $user_list_status == 'completed' ? 'active' : ''; ?>" onclick="toggleListOption('completed')">
                                <i class="fas fa-check-double"></i> Completado
                            </div>
                            <div class="list-option <?php echo $user_list_status == 'on_hold' ? 'active' : ''; ?>" onclick="toggleListOption('on_hold')">
                                <i class="fas fa-pause-circle"></i> Pausado
                            </div>
                            <div class="list-option <?php echo $user_list_status == 'dropped' ? 'active' : ''; ?>" onclick="toggleListOption('dropped')">
                                <i class="fas fa-times-circle"></i> Descartado
                            </div>
                        </div>
                    </div>
                    <!-- Heart Button -->
                    <button class="btn-icon-action <?php echo $user_list_status ? 'in-list' : ''; ?>" id="btn-heart" title="Me gusta" onclick="toggleListOption('watching')">
                        <i class="<?php echo $user_list_status ? 'fas' : 'far'; ?> fa-heart" id="heart-icon"></i>
                    </button>

                </div>
            </div>
        </div>

        <!-- Episodes Section -->
        <div class="content-section-v2">
            <div class="section-title-row">
                <h2 class="section-title-v2">Episodios</h2>
                <div class="section-controls">
                    <div class="ep-search-wrapper">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" id="ep-search-input" placeholder="Episodios">
                        <button id="ep-search-clear" class="search-clear-btn" style="display:none;"><i class="fas fa-times"></i></button>
                    </div>
                    <button class="control-btn" id="ep-sort-toggle" title="Invertir orden">
                        <i class="fas fa-sort-amount-down"></i>
                    </button>
                </div>
            </div>

            <div class="content-grid episode-grid-container">
                <?php if(empty($episodes)): ?>
                    <div style="grid-column: 1/-1; text-align: center; padding: 4rem; color: var(--text-secondary);">
                        <i class="fas fa-video-slash" style="font-size: 3rem; display: block; margin-bottom: 1rem;"></i>
                        No hay episodios disponibles aún.
                    </div>
                <?php endif; ?>
                <?php foreach($episodes as $key => $ep): ?>
                <div class="card card-episode">
                    <a href="index.php?page=player&id=<?php echo $item['id']; ?>&ep=<?php echo $ep['number']; ?>" style="text-decoration: none; color: inherit;">
                        <div class="card-img-container episode-thumbnail">
                            <?php 
                                $tb_src = !empty($ep['thumbnail']) ? $ep['thumbnail'] : (!empty($item['banner']) ? $item['banner'] : $item['poster']); 
                                echo render_picture($tb_src, 'Episodio ' . $ep['number'], 'ep-img', '', 'object-position: ' . htmlspecialchars($ep['thumb_position'] ?? '50% 50%') . ';', 'lazy'); 
                            ?>
                            
                            <span class="type-badge">Episodio <?php echo $ep['number']; ?></span>
                            
                            <div class="card-overlay">
                                <div class="overlay-info">
                                    <span class="overlay-type"><?php echo $display_type; ?></span>
                                    <h3 class="overlay-title"><?php echo htmlspecialchars($item['title']); ?></h3>
                                    <div class="btn-play-mini">
                                        <i class="fas fa-play"></i> Ver ahora
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-info">
                            <div class="card-title"><?php echo htmlspecialchars($item['title']); ?></div>
                            <div class="desktop-only" style="color: var(--text-secondary); font-size: 0.8rem; margin-top: 4px;">
                                <?php echo $ep['title'] ? htmlspecialchars($ep['title']) : 'Episodio ' . $ep['number']; ?>
                            </div>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Comments Section -->
        <div class="content-section-v2">
            <div class="section-title-row">
                <h2 class="section-title-v2"><span id="comment-count">0</span> Comentarios</h2>
                <div class="comment-sort">
                    <span>Ordenar por: <strong>Recientes</strong> <i class="fas fa-chevron-down"></i></span>
                </div>
            </div>

            <div class="comment-input-area">
                <div class="comment-user-avatar">
                   <?php 
                        $avatar_path = get_avatar_url($_SESSION['user_id'], $uData['avatar']);
                        echo render_picture($avatar_path, 'User'); 
                   ?>
                </div>
                <div class="comment-editor-box">
                    <form id="comment-form" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="post">
                        <input type="hidden" name="content_id" value="<?php echo $id; ?>">
                        <input type="hidden" name="parent_id" id="reply-parent-id" value="">
                        

                        <div id="main-comment-editor" class="rich-editor" contenteditable="true" data-placeholder="Escribe algo..." oninput="this.classList.toggle('has-content', this.innerText.trim() !== '')"></div>
                        <input type="hidden" name="comment_text" id="main-comment-hidden">
                        
                        <div id="image-preview-container" class="multi-preview-container" style="display:none;"></div>

                        <div class="comment-toolbar-v2">
                            <div class="toolbar-left">
                                <button type="button" class="tool-btn" onmousedown="event.preventDefault()" onclick="formatDoc('bold')" title="Negrita"><i class="fas fa-bold"></i></button>
                                <button type="button" class="tool-btn" onmousedown="event.preventDefault()" onclick="formatDoc('italic')" title="Cursiva"><i class="fas fa-italic"></i></button>
                                <button type="button" class="tool-btn" onmousedown="event.preventDefault()" onclick="formatDoc('underline')" title="Subrayado"><i class="fas fa-underline"></i></button>
                                <button type="button" class="tool-btn" onmousedown="event.preventDefault()" onclick="formatDoc('strikeThrough')" title="Tachado"><i class="fas fa-strikethrough"></i></button>
                                <button type="button" class="tool-btn" onmousedown="event.preventDefault()" onclick="formatQuote()" title="Cita"><i class="fas fa-quote-left"></i></button>
                                <button type="button" class="tool-btn" onmousedown="event.preventDefault()" onclick="formatSpoiler()" title="Spoiler"><i class="far fa-eye"></i></button>
                                <button type="button" class="tool-btn" onclick="document.getElementById('comment-image-input').click()" title="Subir imÃ¡genes">
                                    <i class="far fa-image"></i>
                                </button>
                                <input type="file" name="image[]" id="comment-image-input" style="display:none;" accept="image/*" multiple onchange="previewImages(this, 'image-preview-container')">
                            </div>
                            <button type="submit" class="btn-send-comment">Publicar</button>
                        </div>
                    </form>
                </div>
            </div>

            <div id="comments-list" class="comments-list-v2">
                <!-- Comments will be loaded here via AJAX -->
                <div style="text-align: center; padding: 3rem;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: var(--accent);"></i>
                </div>
            </div>
        </div>
    </div>
</section>



<script>
window.contentId = <?php echo $id; ?>;
window.episodeId = null;
window.commentOffset = 0;
window.userAvatar = '<?php echo $avatar_path; ?>';
window.isLoggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;
window.currentUserId = <?php echo $_SESSION['user_id'] ?? 0; ?>;
window.isAdmin = <?php echo isAdmin() ? 'true' : 'false'; ?>;
var statusLabels = {
    'watching':       'Viendo',
    'plan_to_watch':  'Por Ver',
    'completed':      'Completado',
    'on_hold':        'Pausado',
    'dropped':        'Descartado'
};

function toggleListOption(status) {
    <?php if (!isset($_SESSION['user_id'])): ?>
        toggleOverlay('login-overlay');
        return;
    <?php endif; ?>

    const menu = document.getElementById('list-menu');
    if (menu) menu.classList.remove('open');

    fetch('ajax/toggle_list.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `content_id=${contentId}&status=${status}`
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) {
            if (data.message === 'not_logged_in') toggleOverlay('login-overlay');
            return;
        }

        const heartBtn  = document.getElementById('btn-heart');
        const heartIcon = document.getElementById('heart-icon');
        const btnLabel  = document.getElementById('list-status-text');
        const allOpts   = document.querySelectorAll('.list-option');

        if (data.action === 'removed') {
            heartBtn.classList.remove('in-list');
            heartIcon.className = 'far fa-heart';
            btnLabel.textContent = 'Agregar a lista';
            allOpts.forEach(o => o.classList.remove('active'));
        } else {
            heartBtn.classList.add('in-list');
            heartIcon.className = 'fas fa-heart';
            btnLabel.textContent = statusLabels[data.status] ?? data.status;
            allOpts.forEach(o => {
                o.classList.toggle('active', o.textContent.trim() === (statusLabels[data.status] ?? ''));
            });
        }
    });
}

// Close dropdown when clicking outside
document.addEventListener('click', function(e) {
    const wrap = document.getElementById('list-dropdown-wrap');
    const menu = document.getElementById('list-menu');
    if (wrap && menu && !wrap.contains(e.target)) {
        menu.classList.remove('open');
    }
});

// Episodes & Comments Logic
</script>
<script src="assets/js/comments.js?v=2"></script>
<?php } ?>

