<?php
// index.php
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions_images.php';
require_once 'includes/constants.php';

$type = isset($_GET['type']) ? $_GET['type'] : 'anime';
$page = isset($_GET['page']) ? $_GET['page'] : 'home';

// PERFORMANCE OPTIMIZATION: Early Data Fetching for Preloading
$critical_assets = [
    'banner' => null,
    'thumbnails' => []
];

if ($page === 'home' || $page === '') {
    // Fetch first banner for preloading
    try {
        $first_banner = $pdo->query("SELECT banner_url, (SELECT banner FROM content WHERE id = CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(link_url, 'id=', -1), '&', 1) AS UNSIGNED) AND publication_status = 'published') as content_banner FROM hero_banners WHERE is_active = 1 ORDER BY order_index ASC, id DESC LIMIT 1")->fetch();
        if ($first_banner) {
            $critical_assets['banner'] = !empty($first_banner['banner_url']) ? $first_banner['banner_url'] : $first_banner['content_banner'];
        }
        
        // Fetch first row of episodes for preloading (only from published content)
        $early_eps = $pdo->query("SELECT e.thumbnail, c.poster FROM episodes e JOIN content c ON e.content_id = c.id WHERE c.publication_status = 'published' ORDER BY e.created_at DESC LIMIT 6")->fetchAll();
        foreach ($early_eps as $ep) {
            $critical_assets['thumbnails'][] = !empty($ep['thumbnail']) ? $ep['thumbnail'] : $ep['poster'];
        }
    } catch (Exception $e) { /* Fail silently */ }
}

?>
<!DOCTYPE html>
<html lang="es" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <title>ZylosX</title>

    <!-- PERFORMANCE: CDN Preconnection -->
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">
    <link rel="dns-prefetch" href="https://cdnjs.cloudflare.com">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://unpkg.com">
    <link rel="preconnect" href="https://v.animethemes.moe">

    <!-- PERFORMANCE: Critical Media Preloading -->
    <?php if ($critical_assets['banner']): ?>
        <link rel="preload" as="image" href="<?php echo htmlspecialchars(str_starts_with($critical_assets['banner'], 'ajax/crop_sprite') ? 'admin/' . $critical_assets['banner'] : $critical_assets['banner']); ?>">
    <?php endif; ?>
    <?php foreach (array_slice($critical_assets['thumbnails'], 0, 4) as $thumb): if($thumb): ?>
        <link rel="preload" as="image" href="<?php echo htmlspecialchars(str_starts_with($thumb, 'ajax/crop_sprite') ? 'admin/' . $thumb : $thumb); ?>">
    <?php endif; endforeach; ?>

    <?php if ($page === 'home' || $page === ''): ?>
        <link rel="stylesheet" href="https://unpkg.com/swiper/swiper-bundle.min.css">
        <script src="https://unpkg.com/swiper/swiper-bundle.min.js" defer></script>
    <?php endif; ?>

    <!-- Favicon -->
    <link rel="icon" type="image/webp" href="logos/Icono.avif?v=1.3">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <?php if (in_array($page, ['details', 'player', 'profile'])): ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/viewerjs/1.11.6/viewer.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/viewerjs/1.11.6/viewer.min.js" defer></script>
    <?php endif; ?>
    <!-- Prevent Theme FOUC -->
    <script>
        (function() {
            try {
                var theme = localStorage.getItem('theme') || 'dark';
                document.documentElement.setAttribute('data-theme', theme);
            } catch (e) {}
        })();
    </script>
</head>
<body>

<!-- YouTube-style Top Progress Bar -->
<div id="top-progress-bar"></div>

<?php include 'includes/header.php'; ?>

<main id="main-content">
    <?php
    switch ($page) {
        case 'home':
            include 'views/home.php';
            break;
        case 'catalog':
            include 'views/catalog.php';
            break;
        case 'schedule':
            include 'views/schedule.php';
            break;
        case 'details':
            include 'views/details.php';
            break;
        case 'player':
            include 'views/player.php';
            break;
        case 'profile':
            include 'views/profile.php';
            break;
        case 'lists':
            include 'views/lists.php';
            break;
        default:
            include 'views/home.php';
            break;
    }
    ?>
</main>

<?php include 'includes/footer.php'; ?>

<!-- Login Modal -->
<div id="login-overlay" class="overlay-container">
    <div class="overlay-content login-modal-box">
        <div class="login-header">
            <h2>Iniciar Sesión</h2>
            <button class="close-overlay" onclick="toggleOverlay('login-overlay')" style="position:static;">&times;</button>
        </div>
        <div class="login-header-line"></div>
        <div class="login-body">
            <div id="login-error" class="login-error-msg"></div>
            <form id="login-form" onsubmit="handleLogin(event)">
                <div class="form-group-modern">
                    <label>Correo electrónico</label>
                    <input type="text" name="username" id="login-username" placeholder="Usuario o correo electrónico" required>
                </div>
                <div class="form-group-modern">
                    <label>Contraseña</label>
                    <div class="password-wrapper-modern">
                        <input type="password" name="password" id="login-password" placeholder="••••••" required>
                        <i class="far fa-eye-slash toggle-password" onclick="togglePasswordVisibility('login-password', this)"></i>
                    </div>
                </div>
                
                <div class="form-options">
                    <label class="checkbox-container">
                        <input type="checkbox" name="remember" id="remember-me">
                        <span class="checkmark"></span>
                        Recuérdame
                    </label>
                    <a href="#" class="forgot-link">Olvidé mi contraseña</a>
                </div>

                <button type="submit" class="btn-login-submit">Iniciar sesión</button>
            </form>

            <div class="login-footer">
                <p>¿Aun no tienes una cuenta? <a href="#" onclick="toggleOverlay('login-overlay'); toggleOverlay('signup-overlay'); return false;">Registrarme</a></p>
            </div>

            <div class="login-divider">
                <div class="divider-center">
                    <i class="fas fa-star-four"></i>
                </div>
            </div>

            <div class="social-login-group">
                <button class="btn-social google" onclick="showComingSoon()">
                    <img src="https://www.gstatic.com/images/branding/product/1x/gsa_512dp.png" alt="Google">
                    Entrar con tu cuenta Google
                </button>
                <button class="btn-social discord" onclick="showComingSoon()">
                    <i class="fab fa-discord"></i>
                    Entrar con tu cuenta Discord
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Signup Modal -->
<div id="signup-overlay" class="overlay-container">
    <div class="overlay-content login-modal-box">
        <div class="login-header">
            <h2>Crear Cuenta</h2>
            <button class="close-overlay" onclick="toggleOverlay('signup-overlay')" style="position:static;">&times;</button>
        </div>
        <div class="login-header-line"></div>
        <div class="login-body">
            <div id="signup-error" class="login-error-msg"></div>
            <form id="signup-form" onsubmit="handleSignup(event)">
                <div class="form-group-modern">
                    <label>Usuario</label>
                    <input type="text" name="username" placeholder="Tu nombre de usuario" required>
                </div>
                <div class="form-group-modern">
                    <label>Correo electrónico</label>
                    <input type="email" name="email" placeholder="correo@ejemplo.com" required>
                </div>
                <div class="form-group-modern">
                    <label>Contraseña</label>
                    <div class="password-wrapper-modern">
                        <input type="password" name="password" id="signup-password" placeholder="••••••••" required>
                        <i class="far fa-eye-slash toggle-password" onclick="togglePasswordVisibility('signup-password', this)"></i>
                    </div>
                </div>
                <div class="form-group-modern">
                    <label>Confirmar Contraseña</label>
                    <div class="password-wrapper-modern">
                        <input type="password" name="confirm" id="signup-confirm" placeholder="••••••••" required>
                        <i class="far fa-eye-slash toggle-password" onclick="togglePasswordVisibility('signup-confirm', this)"></i>
                    </div>
                </div>

                <button type="submit" class="btn-login-submit" style="margin-top: 1rem;">Registrarse</button>
            </form>

            <div class="login-footer">
                <p>¿Ya tienes cuenta? <a href="#" onclick="toggleOverlay('signup-overlay'); toggleOverlay('login-overlay'); return false;">Inicia sesión</a></p>
            </div>

            <div class="login-divider">
                <div class="divider-center">
                    <i class="fas fa-star-four"></i>
                </div>
            </div>

            <div class="social-login-group">
                <button class="btn-social google" onclick="showComingSoon()">
                    <img src="https://www.gstatic.com/images/branding/product/1x/gsa_512dp.png" alt="Google">
                    Entrar con tu cuenta Google
                </button>
                <button class="btn-social discord" onclick="showComingSoon()">
                    <i class="fab fa-discord"></i>
                    Entrar con tu cuenta Discord
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Theme Selection Overlay -->
<div id="theme-overlay" class="overlay-container">
    <div class="overlay-content" style="max-width: 850px;">
        <button class="close-overlay" onclick="toggleOverlay('theme-overlay')">&times;</button>
        <h2 style="margin-bottom: 2.5rem;">Selecciona un Tema</h2>
        <div id="themes-grid" class="theme-grid">
            <!-- Loaded via PHP/AJAX -->
            <div class="loader-social"></div>
        </div>
    </div>
</div>

<!-- Social Contacts Overlay -->
<div id="social-overlay" class="overlay-container">
    <div class="overlay-content">
        <button class="close-overlay" onclick="toggleOverlay('social-overlay')">&times;</button>
        <h2>Nuestros Contactos</h2>
        <div id="social-links-grid" class="social-grid">
            <!-- Loaded via PHP/AJAX -->
            <div class="loader-social"></div>
        </div>
    </div>
</div>

<!-- Mobile Search Overlay (only used on small screens) -->
<div id="mobile-search-overlay" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.85); z-index:20000; backdrop-filter:blur(10px); padding: 1rem; box-sizing: border-box; flex-direction: column; align-items: stretch;">
    <!-- Mobile Search Row -->
    <div style="display:flex; align-items:center; gap:12px; margin-top: 60px;">
        <i class="fas fa-search" style="color:var(--accent); font-size:1.1rem;"></i>
        <input type="text" id="mobile-search-input" placeholder="Buscar contenido..." autocomplete="off"
               style="background:transparent; border:none; color:var(--text-primary); width:100%; height:100%; outline:none; font-size:1rem;">
        <button onclick="closeMobileSearch()" style="background:none; border:none; color:var(--text-secondary); font-size:1.2rem; cursor:pointer; padding:4px;">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <div id="mobile-search-results" style="margin-top:1rem; overflow-y:auto; flex:1;"></div>
</div>

<!-- Coming Soon Overlay -->
<div id="coming-soon-overlay" class="overlay-container">
    <div class="overlay-content coming-soon-box">
        <i class="fas fa-clock" style="font-size: 4rem; color: var(--accent); margin-bottom: 1.5rem; display: block;"></i>
        <h2 style="margin-bottom: 1rem;">Próximamente</h2>
        <p style="color: var(--text-secondary); font-size: 1.1rem;">Esta sección estará disponible muy pronto.<br>Te redirigiremos al catálogo de Animes.</p>
        <div class="redirect-loader"></div>
    </div>
</div>

<!-- Toast Notification Container -->
<div id="toast-container" class="toast-container"></div>

<!-- Dynamic Preview Modal (Netflix Style) -->
<div id="preview-overlay" class="overlay-container preview-overlay" onclick="if(event.target === this) closePreview()">
    <div class="preview-modal-content">
        <button class="close-preview" onclick="event.stopPropagation(); closePreview()">&times;</button>
        
        <div class="preview-video-container">
            <div id="trailer-player-box">
                <div id="yt-player-target"></div>
            </div>
            <div class="preview-video-overlay" id="preview-video-ui">
                <div class="preview-main-info">
                    <h2 id="preview-title" class="preview-title">NOMBRE DEL ANIME</h2>
                    <div class="preview-main-actions">
                        <button id="preview-link-btn" class="btn-preview-primary">
                            <i class="fas fa-play"></i> Ver ahora
                        </button>
                        <button id="preview-fav-btn" class="btn-preview-secondary" onclick="toggleFavorite(this.dataset.id)">
                            <i id="preview-fav-icon" class="fas fa-heart"></i> <span id="preview-fav-text">Favoritos</span>
                        </button>
                    </div>
                </div>
                <div class="preview-video-controls">
                    <div id="preview-play-btn" class="preview-ctrl-btn" onclick="togglePreviewPlayback()">
                        <i id="preview-play-icon" class="fas fa-pause"></i>
                    </div>
                    <div class="preview-ctrl-btn" onclick="togglePreviewMute()">
                        <i id="preview-mute-icon" class="fas fa-volume-up"></i>
                    </div>
                </div>
            </div><!-- /preview-video-overlay -->
        </div><!-- /preview-video-container -->

        <div class="preview-details-container">
            <div class="preview-details-left">
                <div class="preview-meta-row">
                    <span id="preview-year" class="meta-year">2026</span>
                    <span id="preview-duration" class="meta-duration">24 min</span>
                    <span class="meta-quality">HD</span>
                </div>
                <p id="preview-description" class="preview-synopsis">
                    Cargando sinopsis...
                </p>
            </div>
            <div class="preview-details-right">
                <div class="preview-info-item">
                    <span class="info-label">Géneros:</span>
                    <span id="preview-genres" class="info-value">Acción, Animación, Fantasía</span>
                </div>
                <div class="preview-info-item">
                    <span class="info-label">Dirección:</span>
                    <span id="preview-director" class="info-value">Daisuke Suzuki</span>
                </div>
            </div>
        </div>
    </div>
</div>


<script src="assets/js/theme.js"></script>
<script>
let globalViewer = null;
let isMuted = false;
let isPaused = false;
let currentBannerURL = null;
window._zylosModalClosing = false; // Guard flag to prevent card clicks after modal close

async function openPreview(id) {
    const overlay = document.getElementById('preview-overlay');
    if (!overlay) return;

    // Reset UI

    document.getElementById('preview-video-ui').style.display = 'flex';
    document.getElementById('preview-title').innerText = 'Cargando...';
    document.getElementById('preview-description').innerText = '';
    
    document.getElementById('trailer-player-box').innerHTML = '';

    overlay.style.display = 'flex';
    document.body.classList.add('no-scroll');

    try {
        const response = await fetch(`ajax/get_content_details.php?id=${id}`);
        const result = await response.json();

        if (result.success) {
            const data = result.data;
            document.getElementById('preview-title').innerText = data.title;
            let desc = data.description || 'Sin sinopsis disponible.';
            if (desc.length > 300) {
                desc = desc.substring(0, 300) + '...';
            }
            document.getElementById('preview-description').innerText = desc;
            currentBannerURL = data.banner;
            document.getElementById('preview-year').innerText = data.release_year;
            document.getElementById('preview-duration').innerText = data.duration || 'N/A';
            document.getElementById('preview-genres').innerText = data.category || 'N/A';
            document.getElementById('preview-director').innerText = data.director || 'N/A';
            
            // FAVORITES: Set initial button state
            const favBtn = document.getElementById('preview-fav-btn');
            favBtn.dataset.id = data.id;
            const favIcon = document.getElementById('preview-fav-icon');
            const favText = document.getElementById('preview-fav-text');
            if (data.in_user_list) {
                favIcon.className = 'fas fa-check';
                favText.innerText = 'En mi lista';
            } else {
                favIcon.className = 'fas fa-heart';
                favText.innerText = 'Favoritos';
            }
            
            // Ver Ahora link → siempre va a la página de detalles del anime
            const linkBtn = document.getElementById('preview-link-btn');
            linkBtn.onclick = () => window.location.href = `index.php?page=details&id=${data.id}`;

            // Add Context Menu Protection to Container
            document.getElementById('preview-video-ui').oncontextmenu = () => false;
            document.getElementById('trailer-player-box').oncontextmenu = () => false;

            // Load direct video trailer (AnimeThemes)
            if (data.trailer_url) {
                const url = data.trailer_url;
                const box = document.getElementById('trailer-player-box');
                box.innerHTML = `
                    <div style="position:absolute;inset:0;z-index:5;" oncontextmenu="return false;"></div>
                    <video id="webm-player" src="${url}" preload="auto" autoplay loop muted style="width:100%;height:100%;object-fit:cover;" playsinline oncontextmenu="return false;"></video>
                `;
                const vid = document.getElementById('webm-player');
                vid.muted = true;
                isMuted = true;
                document.getElementById('preview-mute-icon').className = 'fas fa-volume-mute';
                vid.play().catch(e => console.warn('Autoplay prevented or video failed:', e));
            } else {
                showStaticFallback(data.banner);
            }
        } else {
            showToast('Error al cargar detalles');
            closePreview();
        }
    } catch (e) {
        showToast('Error de conexión');
        closePreview();
    }
}

function showStaticFallback(banner) {
    const box = document.getElementById('trailer-player-box');
    box.innerHTML = `
        <div style="position:relative; width:100%; height:100%;">
            <img src="${banner}" style="width:100%; height:100%; object-fit:cover; opacity:0.5;">
            <div style="position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center; background:rgba(0,0,0,0.4); backdrop-filter:blur(2px);">
                <i class="fas fa-film" style="font-size:4rem; color:#00ffd5; margin-bottom:1rem; filter:drop-shadow(0 0 20px rgba(0,255,213,0.5));"></i>
                <h3 style="color:#fff; font-size:1.2rem; margin-bottom:1.5rem; font-weight:700;">Sin Tráiler Disponible</h3>
            </div>
        </div>
    `;
}

function closePreview() {
    const overlay = document.getElementById('preview-overlay');
    if (overlay) {
        // Create an invisible absorber div to catch the stray click that bleeds through the closed modal
        const absorber = document.createElement('div');
        absorber.style.cssText = 'position:fixed;inset:0;z-index:99999;cursor:default;';
        document.body.appendChild(absorber);
        setTimeout(() => absorber.remove(), 350);

        window._zylosModalClosing = true;
        setTimeout(() => { window._zylosModalClosing = false; }, 400);

        overlay.style.display = 'none';
        document.body.classList.remove('no-scroll');

        document.getElementById('trailer-player-box').innerHTML = '';
    }
}

function togglePreviewMute() {
    const icon = document.getElementById('preview-mute-icon');
    isMuted = !isMuted;
    const webmVid = document.getElementById('webm-player');
    if (webmVid) {
        webmVid.muted = isMuted;
        icon.className = isMuted ? 'fas fa-volume-mute' : 'fas fa-volume-up';
    }
}

function togglePreviewPlayback() {
    const icon = document.getElementById('preview-play-icon');
    const webmVid = document.getElementById('webm-player');
    if (!webmVid) return;

    if (webmVid.paused) {
        webmVid.play();
        icon.className = 'fas fa-pause';
        isPaused = false;
    } else {
        webmVid.pause();
        icon.className = 'fas fa-play';
        isPaused = true;
    }
}

async function toggleFavorite(id) {
    if (!id) return;
    
    const formData = new FormData();
    formData.append('content_id', id);
    formData.append('status', 'watching'); 

    try {
        const response = await fetch('ajax/toggle_list.php', {
            method: 'POST',
            body: formData
        });
        const res = await response.json();

        if (res.success) {
            const icon = document.getElementById('preview-fav-icon');
            const text = document.getElementById('preview-fav-text');
            
            if (res.action === 'added') {
                icon.className = 'fas fa-check';
                text.innerText = 'En mi lista';
                showToast('Añadido a Mis Listas');
            } else {
                icon.className = 'fas fa-heart';
                text.innerText = 'Favoritos';
                showToast('Eliminado de Mis Listas');
            }
        } else if (res.message === 'not_logged_in') {
            showToast('Inicia sesión para usar esta función');
            toggleOverlay('login-overlay');
        } else {
            showToast('Error al actualizar lista');
        }
    } catch (e) {
        showToast('Error de conexión');
    }
}


function showToast(message, duration = 4000) {
    const container = document.getElementById('toast-container');
    if (!container) return;

    // Replace any existing toasts so they don't stack up
    container.innerHTML = '';

    const toast = document.createElement('div');
    toast.className = 'toast-item';
    toast.innerHTML = `
        <div class="toast-icon">
            <i class="fas fa-exclamation"></i>
        </div>
        <div class="toast-message">${message}</div>
    `;

    container.appendChild(toast);

    // Auto-remove after duration
    setTimeout(() => {
        toast.classList.add('exiting');
        toast.addEventListener('animationend', () => toast.remove());
    }, duration);
}

function openImageViewer(imgElement) {
    if (globalViewer) {
        globalViewer.destroy();
    }
    
    globalViewer = new Viewer(imgElement, {
        navbar: false,
        toolbar: {
            zoomIn: 4,
            zoomOut: 4,
            oneToOne: 4,
            reset: 0,
            prev: 0,
            play: 0,
            next: 0,
            rotateLeft: 4,
            rotateRight: 4,
            flipHorizontal: 4,
            flipVertical: 4,
        },
        title: false,
        tooltip: true,
        movable: true,
        zoomable: true,
        rotatable: true,
        scalable: true,
        transition: true,
        fullscreen: true,
        keyboard: true,
    });
    
    globalViewer.show();
}

function expandComment(btn) {
    const wrapper = btn.previousElementSibling;
    if (wrapper && wrapper.classList.contains('comment-expand-wrapper')) {
        wrapper.classList.remove('truncated');
        wrapper.classList.add('expanded');
    }
}

function checkTruncation(wrapperId) {
    const wrapper = document.getElementById(wrapperId);
    if (!wrapper) return;

    const doCheck = () => {
        if (wrapper.scrollHeight > 255) { // 250px + small buffer
            wrapper.classList.add('truncated');
        }
    };

    // Check immediately
    doCheck();

    // Also check after images load
    const imgs = wrapper.getElementsByTagName('img');
    for (let img of imgs) {
        if (img.complete) {
            doCheck();
        } else {
            img.onload = doCheck;
        }
    }
}
</script>
<script>
// =====================================================================
// MOBILE SEARCH OVERLAY
// =====================================================================
function handleMobileSearchTap(event) {
    // On mobile (<= 900px) open the dedicated search overlay
    if (window.innerWidth <= 900) {
        event.preventDefault();
        event.stopPropagation();
        const overlay = document.getElementById('mobile-search-overlay');
        if (overlay) {
            overlay.style.display = 'flex';
            document.body.classList.add('no-scroll');
            setTimeout(() => {
                const input = document.getElementById('mobile-search-input');
                if (input) input.focus();
            }, 100);
        }
        return;
    }
    // On desktop — focus the real input
    const input = document.getElementById('global-search-input');
    if (input) input.focus();
}

function closeMobileSearch() {
    const overlay = document.getElementById('mobile-search-overlay');
    if (overlay) {
        overlay.style.display = 'none';
        document.body.classList.remove('no-scroll');
    }
    const input = document.getElementById('mobile-search-input');
    if (input) { input.value = ''; }
    const results = document.getElementById('mobile-search-results');
    if (results) results.innerHTML = '';
}

// Wire live search to the mobile input — mirrors PC behavior exactly
document.addEventListener('DOMContentLoaded', () => {
    const mobileInput = document.getElementById('mobile-search-input');
    const mobileResults = document.getElementById('mobile-search-results');
    if (!mobileInput || !mobileResults) return;

    let mSearchTimer = null;
    mobileInput.addEventListener('input', () => {
        clearTimeout(mSearchTimer);
        const q = mobileInput.value.trim();
        if (q.length < 1) { mobileResults.innerHTML = ''; return; }
        mSearchTimer = setTimeout(() => {
            // Use the same ?search= parameter as the PC version
            fetch('ajax/global_search.php?search=' + encodeURIComponent(q))
                .then(r => r.text())
                .then(html => {
                    mobileResults.innerHTML = html;
                    // Close overlay when clicking any result or "see all" link
                    mobileResults.querySelectorAll('a').forEach(link => {
                        link.addEventListener('click', closeMobileSearch);
                    });
                }).catch(() => {});
        }, 300);
    });
});
</script>
<script>
function togglePasswordVisibility(inputId, icon) {
    const input = document.getElementById(inputId);
    if (!input) return;
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    }
}

function toggleOverlay(id) {
    const el = document.getElementById(id);
    if (!el) return;
    
    const isShowing = el.style.display === 'flex';
    const contactBtn = document.getElementById('nav-contactos');
    const themeBtn = document.getElementById('theme-toggle');

    if (isShowing) {
        el.style.display = 'none';
        document.body.classList.remove('no-scroll');
        if (id === 'social-overlay' && contactBtn) contactBtn.classList.remove('active');
        if (id === 'theme-overlay' && themeBtn) themeBtn.classList.remove('active');
    } else {
        el.style.display = 'flex';
        document.body.classList.add('no-scroll');
        if (id === 'social-overlay') {
            if (contactBtn) contactBtn.classList.add('active');
            loadSocialLinks();
        }
        if (id === 'theme-overlay') {
            if (themeBtn) themeBtn.classList.add('active');
            loadThemes();
        }
    }
}

async function loadSocialLinks() {
    const grid = document.getElementById('social-links-grid');
    try {
        const response = await fetch('ajax/get_social_links.php');
        const html = await response.text();
        grid.innerHTML = html;
    } catch (e) {
        grid.innerHTML = '<p>Error al cargar enlaces.</p>';
    }
}

async function loadThemes() {
    const grid = document.getElementById('themes-grid');
    try {
        const response = await fetch('ajax/get_themes.php');
        const html = await response.text();
        grid.innerHTML = html;
        
        // Highlight active theme
        const currentTheme = document.documentElement.getAttribute('data-theme') || 'dark';
        setTimeout(() => {
            const items = grid.querySelectorAll('.theme-grid-item');
            items.forEach(item => {
                if (item.getAttribute('onclick').includes(`'${currentTheme}'`)) {
                    item.classList.add('active');
                }
            });
        }, 50);
    } catch (e) {
        grid.innerHTML = '<p>Error al cargar temas.</p>';
    }
}

async function handleLogin(e) {
    e.preventDefault();
    const form = e.target;
    const errorEl = document.getElementById('login-error');
    const submitBtn = form.querySelector('.btn-login-submit');
    
    errorEl.style.display = 'none';
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span>Verificando...</span>';

    try {
        const formData = new FormData(form);
        const response = await fetch('ajax/login_process.php', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();

        if (data.success) {
            location.reload(); // Reload to update header state
        } else {
            errorEl.textContent = data.message;
            errorEl.style.display = 'block';
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<span>Entrar</span><i class="fas fa-sign-in-alt"></i>';
        }
    } catch (err) {
        errorEl.textContent = 'Error de conexión. Inténtalo de nuevo.';
        errorEl.style.display = 'block';
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<span>Entrar</span><i class="fas fa-sign-in-alt"></i>';
    }
}

async function handleSignup(e) {
    e.preventDefault();
    const form = e.target;
    const errorEl = document.getElementById('signup-error');
    const submitBtn = form.querySelector('.btn-login-submit');

    errorEl.style.display = 'none';
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span>Registrando...</span>';

    try {
        const formData = new FormData(form);
        const response = await fetch('ajax/signup_process.php', {
            method: 'POST',
            body: formData
        });
        
        let data;
        try {
            data = await response.json();
        } catch (jsonErr) {
            console.error("JSON Parse Error:", jsonErr);
            throw new Error('El servidor devolvió una respuesta inválida.');
        }

        if (data.success) {
            location.reload(); // Reload immediately upon successful signup and login
        } else {
            errorEl.textContent = data.message;
            errorEl.style.display = 'block';
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<span>Registrarse</span>';
        }
    } catch (err) {
        errorEl.textContent = err.message || 'Error de conexión. Inténtalo de nuevo.';
        errorEl.style.display = 'block';
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<span>Registrarse</span>';
    }
}

// YouTube-style Progress Bar & Page Entrance
(function() {
    const bar = document.getElementById('top-progress-bar');
    
    // Initial jump to show activity
    setTimeout(() => {
        if (bar) bar.style.width = '30%';
    }, 50);

    window.addEventListener('load', () => {
        if (bar) {
            bar.style.width = '100%';
            setTimeout(() => {
                bar.style.opacity = '0';
                document.body.classList.add('page-ready');
                setTimeout(() => {
                    bar.style.display = 'none';
                }, 500);
            }, 200);
        } else {
            document.body.classList.add('page-ready');
        }
    });
})();

// Remember Me Logic: Pre-fill form if cookies exist
document.addEventListener('DOMContentLoaded', () => {
    const getCookie = (name) => {
        const value = `; ${document.cookie}`;
        const parts = value.split(`; ${name}=`);
        if (parts.length === 2) return parts.pop().split(';').shift();
    };

    const rememberUser = getCookie('remember_user');
    const rememberCheck = getCookie('remember_check');

    if (rememberUser) {
        const userInput = document.getElementById('login-username');
        const checkInput = document.getElementById('remember-me');
        
        if (userInput) userInput.value = decodeURIComponent(rememberUser);
        if (checkInput && rememberCheck === '1') checkInput.checked = true;
    }
});
</script>
<script src="assets/js/router.js" defer></script>
<script>
// =====================================================================
// PERFORMANCE: Anticipated Navigation (Lightweight Engine)
// =====================================================================
(function() {
    const prefetch = (url) => {
        if (!url || (!url.includes('page=details') && !url.includes('page=player'))) return;
        if (document.querySelector(`link[rel="prefetch"][href="${url}"]`)) return;
        const link = document.createElement('link');
        link.rel = 'prefetch';
        link.href = url;
        document.head.appendChild(link);
    };
    
    let timer;
    const handleTrigger = (e) => {
        const a = e.target.closest('a');
        if (a && a.href && a.href.includes('index.php')) {
            const relUrl = a.getAttribute('href');
            // Only prefetch if user stays over the element for 60ms
            clearTimeout(timer);
            timer = setTimeout(() => {
                prefetch(relUrl);
                
                // PERFORMANCE: Pre-warm Video Metadata
                const urlParams = new URLSearchParams(relUrl.split('?')[1]);
                const contentId = urlParams.get('id');
                if (contentId && relUrl.includes('page=details')) {
                    fetch(`ajax/get_content_details.php?id=${contentId}`).then(r => r.json()).then(res => {
                        if (res.success && res.data.trailer_url) {
                            // Warming up the trailer connection
                            const link = document.createElement('link');
                            link.rel = 'preconnect';
                            link.href = new URL(res.data.trailer_url).origin;
                            document.head.appendChild(link);
                        }
                    }).catch(() => {});
                }
            }, 60);
        }
    };

    document.addEventListener('mouseover', handleTrigger, {passive: true});
    document.addEventListener('touchstart', handleTrigger, {passive: true});
})();
</script>
</body>
</html>
