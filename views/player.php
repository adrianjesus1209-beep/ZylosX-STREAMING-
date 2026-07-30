<?php
// views/player.php
require_once 'config/db.php';

$content_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$ep_number = isset($_GET['ep']) ? (int)$_GET['ep'] : 1;

// Fetch content (anime) info
$stmt = $pdo->prepare("SELECT id, title, type, release_year, category, status, description, mal_rating FROM content WHERE id = ? AND publication_status = 'published'");
$stmt->execute([$content_id]);
$content = $stmt->fetch();

if (!$content) {
    echo "<div class='section-container' style='text-align:center; padding:10rem;'><h2>Contenido no encontrado.</h2><a href='index.php' class='btn-primary'>Volver al inicio</a></div>";
    return;
}

// Fetch specific episode info
$stmt = $pdo->prepare("SELECT id, number, title, thumbnail, thumb_position FROM episodes WHERE content_id = ? AND number = ?");
$stmt->execute([$content_id, $ep_number]);
$episode = $stmt->fetch();

if (!$episode) {
    echo "<div class='section-container' style='text-align:center; padding:10rem;'><h2>Episodio no encontrado.</h2><a href='index.php?page=details&id=$content_id' class='btn-primary'>Volver a detalles</a></div>";
    return;
}

// Fetch all links for this episode
$stmt = $pdo->prepare("SELECT id, url, server, language FROM episode_links WHERE episode_id = ? ORDER BY id ASC");
$stmt->execute([$episode['id']]);
$all_links = $stmt->fetchAll();

// Group links by language
$grouped_links = [];
foreach ($all_links as $link) {
    $lang = $link['language'] ?: 'SUB';
    $grouped_links[$lang][] = $link;
}

// Fetch all episodes for sidebar
$stmt = $pdo->prepare("SELECT number FROM episodes WHERE content_id = ? ORDER BY number ASC");
$stmt->execute([$content_id]);
$all_episodes = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Calculate prev and next episodes for navigation
$prev_ep = null;
$next_ep = null;
$current_index = array_search($ep_number, $all_episodes);
if ($current_index !== false) {
    if ($current_index > 0) $prev_ep = $all_episodes[$current_index - 1];
    if ($current_index < count($all_episodes) - 1) $next_ep = $all_episodes[$current_index + 1];
}

$episode_title = !empty($episode['title']) ? $episode['title'] : "Episodio " . $ep_number;

// Meta maps
$type_map = TYPE_LABELS;

// Fetch current user
$uData = null;
if (isset($_SESSION['user_id'])) {
    $u_stmt = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
    $u_stmt->execute([$_SESSION['user_id']]);
    $uData = $u_stmt->fetch();

    // Fetch all seen episode numbers for this content for the sidebar dimming
    $seen_nums_stmt = $pdo->prepare("
        SELECT e.number FROM episode_seen es
        JOIN episodes e ON es.episode_id = e.id
        WHERE es.user_id = ? AND e.content_id = ?
    ");
    $seen_nums_stmt->execute([$_SESSION['user_id'], $content_id]);
    $seen_episode_numbers = $seen_nums_stmt->fetchAll(PDO::FETCH_COLUMN);

    // Eye button: active if current episode number is <= the highest seen episode (maxSeen model)
    $max_seen_num = !empty($seen_episode_numbers) ? max(array_map('intval', $seen_episode_numbers)) : 0;
    $is_seen = ($ep_number <= $max_seen_num);
}
?>

<style>
<?php include 'assets/css/player-v4.css'; ?>
</style>

<div class="player-wrapper-classic">
    <div class="page-container player-grid-layout">
        
        <!-- Left Column: Video, Controls, Info, Comments -->
        <div class="player-main-col">
            
            <!-- Video Player -->
            <div class="video-container" id="main-player-container">
                <div class="player-loading-overlay" id="player-loader">
                    <div class="loader-spinner"></div>
                    <span>Cargando servidor...</span>
                </div>
                <div class="aspect-ratio-video">
                    <div id="video-embed-container">
                        <?php if (!empty($all_links)): ?>
                            <?php 
                                $first = $all_links[0]['url'];
                                if (strpos($first, '<iframe') !== false): echo $first; 
                                else: ?><iframe src="<?php echo htmlspecialchars($first); ?>" frameborder="0" allowfullscreen id="player-iframe"></iframe><?php endif; 
                            ?>
                        <?php else: ?>
                            <div class="no-video-placeholder">
                                <i class="fas fa-satellite-dish"></i>
                                <p>No hay señales de transmisión para este episodio.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Pre/Next Nav & Quick Actions -->
            <div class="player-controls-row">
                <div class="nav-buttons">
                    <?php if ($prev_ep): ?>
                        <a href="index.php?page=player&id=<?php echo $content_id; ?>&ep=<?php echo $prev_ep; ?>" class="ctrl-btn"><i class="fas fa-chevron-left"></i> Anterior</a>
                    <?php else: ?>
                        <span class="ctrl-btn disabled"><i class="fas fa-chevron-left"></i> Anterior</span>
                    <?php endif; ?>
                    
                    <?php if ($next_ep): ?>
                        <a href="index.php?page=player&id=<?php echo $content_id; ?>&ep=<?php echo $next_ep; ?>" class="ctrl-btn">Siguiente <i class="fas fa-chevron-right"></i></a>
                    <?php else: ?>
                        <span class="ctrl-btn disabled">Siguiente <i class="fas fa-chevron-right"></i></span>
                    <?php endif; ?>
                </div>
                <div class="action-buttons">
                    <button class="ctrl-btn round <?php echo ($is_seen ?? false) ? 'active' : ''; ?>" id="btn-visto" title="Visto" onclick="toggleSeen(<?php echo $episode['id']; ?>)">
                        <i class="far fa-eye"></i>
                    </button>
                    <button class="ctrl-btn round" id="btn-download" title="Descargar"><i class="fas fa-download"></i></button>
                </div>
            </div>

            <!-- Servers Area -->
            <div class="servers-area-classic">
                <?php 
                $is_first = true;
                foreach($grouped_links as $lang => $links): 
                    $lang_icons = [
                        'Latino' => 'fas fa-microphone',
                        'Castellano' => 'fas fa-microphone-alt',
                        'Sub' => 'fas fa-closed-captioning'
                    ];
                    $icon = $lang_icons[$lang] ?? 'fas fa-play-circle';
                ?>
                <div class="server-group-classic">
                    <div class="server-label"><i class="<?php echo $icon; ?>"></i> <?php echo strtoupper($lang); ?></div>
                    <div class="server-buttons-row">
                    <?php foreach($links as $index => $link): ?>
                        <button class="server-btn-classic <?php echo ($is_first) ? 'active' : ''; ?>" 
                                onclick="switchServer(this, '<?php echo base64_encode($link['url']); ?>')">
                            <?php echo htmlspecialchars($link['server']); ?>
                        </button>
                    <?php 
                        $is_first = false;
                        endforeach; 
                    ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Content Details Area -->
            <div class="content-details-area">
                <a href="index.php?page=details&id=<?php echo $content_id; ?>" class="anime-title-link"><?php echo htmlspecialchars($content['title']); ?></a>
                <h1 class="episode-title-h1">Episodio <?php echo $ep_number; ?></h1>
                
                <div class="meta-inline-info">
                    <span><?php echo $type_map[$content['type']] ?? ucfirst($content['type']); ?></span>
                    <span class="dot">•</span>
                    <span><?php echo $content['release_year'] ?? 'N/A'; ?></span>
                    <?php if(!empty($content['category'])): ?>
                        <?php 
                        // Simplified season detection or default text if needed, original screenshot has "Temporada Invierno"
                        // I will omit season if not explicitly stored to keep accuracy with DB. 
                        ?>
                    <?php endif; ?>
                    <span class="dot">•</span>
                    <span class="status-indicator">
                        <?php echo $content['status'] == 'ongoing' ? 'En emisión' : 'Finalizado'; ?>
                        <?php if($content['status'] == 'ongoing'): ?><span class="green-dot"></span><?php endif; ?>
                    </span>
                </div>

                <div class="genres-row-classic">
                    <?php 
                    $genres = array_map('trim', explode(',', $content['category']));
                    foreach($genres as $genre): if(empty($genre)) continue; ?>
                        <a href="index.php?page=catalog&type=<?php echo urlencode($content['type']); ?>&genre=<?php echo urlencode($genre); ?>" class="genre-pill-classic"><?php echo htmlspecialchars($genre); ?></a>
                    <?php endforeach; ?>
                </div>
                
                <p class="content-synopsis-classic">
                    <?php echo nl2br(htmlspecialchars($content['description'])); ?>
                </p>

                <!-- Rating & Share -->
                <div class="rating-share-row">
                    <div class="rating-box-classic">
                        <i class="fas fa-star text-yellow"></i>
                        <span class="score-val"><?php echo isset($content['mal_rating']) ? number_format($content['mal_rating'], 1) : '0'; ?></span>
                        <div class="rating-label">
                            <span class="mal-l">MAL RATING</span>
                            <span class="votes-l">0 Votos</span>
                        </div>
                    </div>
                    <button class="ctrl-btn round border"><i class="fas fa-share-alt"></i></button>
                    <button class="ctrl-btn round border"><i class="far fa-flag"></i></button>
                </div>
            </div>

            <!-- Comments Area -->
            <div class="content-section-v2" style="margin-top: 40px;">
                <div class="section-title-row">
                    <h2 class="section-title-v2"><span id="comment-count">0</span> Comentarios</h2>
                    <div class="comment-sort">
                        <span>Ordenar por: <strong>Populares</strong> <i class="fas fa-chevron-down"></i></span>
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
                            <input type="hidden" name="content_id" value="<?php echo $content_id; ?>">
                            <input type="hidden" name="episode_id" value="<?php echo $episode['id']; ?>">
                            <input type="hidden" name="parent_id" id="reply-parent-id" value="">
                            
                            <div id="replying-to" style="display:none; padding-bottom: 8px; color: var(--accent); font-size: 0.85rem; font-weight: 500;">
                                <i class="fas fa-reply"></i> Respondiendo a <span id="reply-user" style="color: #fff;"></span> 
                                <span style="cursor:pointer; margin-left: 8px; color: #ff4444; font-size: 1.1rem;" onclick="cancelReply()" title="Cancelar">&times;</span>
                            </div>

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
                                    <button type="button" class="tool-btn" onclick="document.getElementById('comment-image-input').click()" title="Adjuntar Imagen">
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
                    <div class="comments-loading-classic" style="text-align: center; padding: 2rem; color:var(--text-secondary);">
                        <i class="fas fa-circle-notch fa-spin"></i> Cargando comentarios...
                    </div>
                </div>
            </div>

        </div>

        <!-- Right Column: Sidebar (Episodes List) -->
        <div class="player-sidebar-col">
            <div class="sidebar-box-classic">
                <div class="sidebar-box-header">
                    <span class="subtitle-classic">Estás viendo</span>
                    <div class="title-classic">Episodio <?php echo $ep_number; ?></div>
                </div>
                <div class="sidebar-ep-grid">
                    <?php 
                    $seen_nums_set = isset($seen_episode_numbers) ? array_map('intval', $seen_episode_numbers) : [];
                    $max_seen_ep   = !empty($seen_nums_set) ? max($seen_nums_set) : 0;
                    foreach($all_episodes as $num): 
                        $is_ep_dimmed = ((int)$num <= $max_seen_ep);
                    ?>
                        <a href="index.php?page=player&id=<?php echo $content_id; ?>&ep=<?php echo $num; ?>" 
                           class="ep-square-btn <?php echo $num == $ep_number ? 'active' : ''; ?> <?php echo $is_ep_dimmed ? 'ep-seen' : ''; ?>"
                           data-ep="<?php echo $num; ?>">
                            <?php echo $num; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Unmark Confirmation Modal -->
<div id="unmark-modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.7); z-index:9999; align-items:center; justify-content:center; backdrop-filter:blur(4px);">
    <div style="background:#1b2028; border:1px solid rgba(255,255,255,0.1); border-radius:14px; padding:28px; max-width:400px; width:90%; position:relative; box-shadow:0 20px 60px rgba(0,0,0,0.6);">
        <button onclick="closeUnmarkModal()" style="position:absolute;top:14px;right:16px;background:none;border:none;color:#6b7588;font-size:1.2rem;cursor:pointer;">&#x2715;</button>
        <h3 style="margin:0 0 14px; font-size:1.2rem; color:#fff;">¿Qué Deseas Hacer?</h3>
        <p id="unmark-modal-msg" style="color:#b0b8c4; font-size:0.9rem; line-height:1.55; margin:0 0 20px;"></p>
        <button id="unmark-confirm-btn" style="width:100%; display:flex; align-items:center; justify-content:space-between; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); border-radius:8px; padding:14px 16px; color:#fff; font-size:0.9rem; cursor:pointer; transition:all 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='rgba(255,255,255,0.05)'">
            <span>Editar progreso de serie manualmente</span>
            <i class="fas fa-chevron-right" style="color:#6b7588;"></i>
        </button>
        <button id="unmark-this-only-btn" style="width:100%; display:flex; align-items:center; justify-content:space-between; background:rgba(0,255,213,0.05); border:1px solid rgba(0,255,213,0.2); border-radius:8px; padding:14px 16px; color:var(--accent); font-size:0.9rem; cursor:pointer; transition:all 0.2s; margin-top:10px;" onmouseover="this.style.background='rgba(0,255,213,0.12)'" onmouseout="this.style.background='rgba(0,255,213,0.05)'">
            <span>Solo desmarcar este episodio</span>
            <i class="fas fa-chevron-right" style="color:var(--accent);"></i>
        </button>
    </div>
</div>

<script>
window.contentId = <?php echo $content_id; ?>;
window.episodeId = <?php echo $episode['id']; ?>;
window.commentOffset = 0;
window.userAvatar = '<?php echo $avatar_path; ?>';
window.isLoggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;

function switchServer(btn, encodedUrl) {
    const container = document.getElementById('video-embed-container');
    const loader = document.getElementById('player-loader');
    const url = atob(encodedUrl);
    
    // UI update
    document.querySelectorAll('.server-btn-classic').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
    
    // Show loader
    loader.classList.add('active');
    
    // Small delay for smooth transition
    setTimeout(() => {
        if (url.includes('<iframe')) {
            container.innerHTML = url;
        } else {
            container.innerHTML = `<iframe src="${url}" frameborder="0" allowfullscreen id="player-iframe"></iframe>`;
        }
        
        // Hide loader once iframe starts loading or after a fix time
        const iframe = container.querySelector('iframe');
        if (iframe) {
            iframe.onload = () => loader.classList.remove('active');
            // Hard fallback if iframe doesn't trigger onload properly
            setTimeout(() => loader.classList.remove('active'), 2000);
        } else {
            loader.classList.remove('active');
        }
    }, 500);
}

// maxSeen: highest episode number the user has seen (all episodes <= this are considered seen)
let maxSeen = <?php echo !empty($seen_episode_numbers) ? max(array_map('intval', $seen_episode_numbers)) : 0; ?>;
window.currentEpNum = <?php echo (int)$ep_number; ?>;

function updateSidebarDimming() {
    document.querySelectorAll('.ep-square-btn[data-ep]').forEach(btn => {
        const epNum = parseInt(btn.dataset.ep);
        btn.classList.toggle('ep-seen', epNum <= maxSeen);
    });
}

let pendingUnmarkEpisodeId = null;
let pendingUnmarkEpNum = null;

function openUnmarkModal(episodeId, epNum) {
    pendingUnmarkEpisodeId = episodeId;
    pendingUnmarkEpNum = epNum;
    document.getElementById('unmark-modal-msg').textContent =
        'Estás marcando como no visto un episodio que no es el último que has visto. Hacer esto desmarcará los episodios posteriores a este.';
    document.getElementById('unmark-modal').style.display = 'flex';
}

function closeUnmarkModal() {
    document.getElementById('unmark-modal').style.display = 'none';
    pendingUnmarkEpisodeId = null;
    pendingUnmarkEpNum = null;
}

function doUnmark(episodeId, cascadeFrom) {
    fetch('ajax/player.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=unmark_seen&episode_id=${episodeId}&content_id=${window.contentId}&cascade_from=${cascadeFrom}`
    })
    .then(res => res.text())
    .then(raw => {
        let data; try { data = JSON.parse(raw); } catch(e) { console.error('Parse error:', raw); return; }
        if (data.success) {
            const btn = document.getElementById('btn-visto');
            const icon = btn ? btn.querySelector('i') : null;
            maxSeen = cascadeFrom - 1;
            if (window.currentEpNum > maxSeen) {
                if (btn) btn.classList.remove('active');
                if (icon) icon.className = 'far fa-eye';
            }
            updateSidebarDimming();
        } else {
            console.error('Unmark error:', data.message);
        }
    })
    .catch(err => console.error('Fetch error:', err));
}

// Modal button: edit progress manually (prompt for episode number)
document.getElementById('unmark-confirm-btn').addEventListener('click', function() {
    closeUnmarkModal();
    const target = parseInt(prompt('¿Hasta qué episodio has visto? (escribe el número de episodio)'));
    if (!isNaN(target) && target >= 0) {
        doUnmark(pendingUnmarkEpisodeId || window.episodeId, target + 1);
    }
});

// Modal: close on backdrop click
document.getElementById('unmark-modal').addEventListener('click', function(e) {
    if (e.target === this) closeUnmarkModal();
});

// "Solo desmarcar este episodio" = unmark from current episode onwards (cascade)
document.getElementById('unmark-this-only-btn').addEventListener('click', function() {
    const epId  = pendingUnmarkEpisodeId;
    const epNum = pendingUnmarkEpNum;
    closeUnmarkModal();
    doUnmark(epId, epNum);
});

function toggleSeen(episodeId) {
    if (!window.isLoggedIn) {
        alert('Debes iniciar sesión para marcar como visto.');
        return;
    }
    
    const btn = document.getElementById('btn-visto');
    const icon = btn ? btn.querySelector('i') : null;
    if (!btn) return;

    if (btn.classList.contains('active')) {
        // Show warning only if this episode is NOT the highest seen (intermediate unmark)
        if (window.currentEpNum < maxSeen) {
            openUnmarkModal(episodeId, window.currentEpNum);
        } else {
            // This IS the highest seen episode — unmark directly, no warning needed
            doUnmark(episodeId, window.currentEpNum);
        }
        return;
    }

    // Marking as seen: bulk-mark all prior
    fetch('ajax/player.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=toggle_seen&episode_id=${episodeId}`
    })
    .then(res => res.text())
    .then(raw => {
        let data; try { data = JSON.parse(raw); } catch(e) { console.error('Response not JSON:', raw); return; }
        if (data.success && data.is_seen) {
            btn.classList.add('active');
            if (icon) icon.className = 'fas fa-eye';
            maxSeen = Math.max(maxSeen, data.marked_up_to || window.currentEpNum);
            updateSidebarDimming();
        } else if (!data.success) {
            console.error('Error marking seen:', data.message);
        }
    })
    .catch(err => console.error('Fetch error:', err));
}
</script>
<script src="assets/js/comments.js?v=4"></script>
