<?php
// includes/header.php
?>
<header>
    <div class="header-inner">
        <div class="logo-group" style="display: flex; align-items: center;">
            <a href="index.php">
                <div id="header-logo" style="height: 45px; display: flex; align-items: center;">
                    <img src="logos/Logo_modo_oscuro.avif" id="main-header-logo" class="main-logo" style="height: 100%; width: auto;">
                    <script>
                        (function() {
                            try {
                                var theme = localStorage.getItem('theme') || 'dark';
                                var logoSrc = 'Logo_modo_oscuro.avif';
                                var isAdmin = window.location.pathname.includes('/admin/');
                                var pathPrefix = isAdmin ? '../logos/' : 'logos/';

                                if (theme === 'light') logoSrc = 'Logo_modo_claro.avif';
                                else if (theme === 'cyber') logoSrc = 'Logo_modo_cyber.avif';
                                else if (theme === 'orange' || theme === 'naranja') logoSrc = 'Logo_modo_naranja.avif';
                                else if (theme === 'red' || theme === 'rojo') logoSrc = 'Logo_modo_rojo.avif';
                                else if (theme === 'green' || theme === 'verde') logoSrc = 'Logo_modo_verde.avif';
                                else if (theme === 'violet' || theme === 'violeta') logoSrc = 'Logo_modo_violeta.avif';
                                else logoSrc = 'Logo_modo_oscuro.avif';

                                document.getElementById('main-header-logo').src = pathPrefix + logoSrc;
                            } catch (e) {}
                        })();
                    </script>
                </div>
            </a>
            <div class="header-separator"></div>
            <div class="custom-header-dropdown">
                <div class="header-drop-trigger" onclick="this.parentElement.classList.toggle('active')">
                    <span class="trigger-label">
                        <?php 
                        $types = [
                            'anime' => 'Animes',
                            'movie' => 'Películas',
                            'series' => 'Series',
                            'book' => 'Libros',
                            'comic' => 'Comics/Mangas'
                        ];
                        echo $types[$type] ?? 'Animes';
                        ?>
                    </span>
                    <i class="fas fa-chevron-down" style="margin-left: 10px; font-size: 0.7rem; opacity: 0.6;"></i>
                </div>
                <div class="header-drop-menu">
                    <?php foreach($types as $key => $lbl): ?>
                        <?php if($key === 'anime'): ?>
                            <a href="index.php?type=anime" class="<?php echo $type == $key ? 'active' : ''; ?>">
                                <?php echo $lbl; ?>
                            </a>
                        <?php else: ?>
                            <a href="javascript:void(0)" onclick="showComingSoon()" class="<?php echo $type == $key ? 'active' : ''; ?>">
                                <?php echo $lbl; ?>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>





    <div class="search-bar" id="header-search-bar" onclick="handleMobileSearchTap(event)">
        <i class="fas fa-search search-icon-inside"></i>
        <input type="text" id="global-search-input" placeholder="Buscar contenido..." autocomplete="off">
        <button class="nav-btn btn-filter-trigger" onclick="toggleOverlay('filter-overlay')" id="filter-btn-desktop"><i class="fas fa-sliders-h"></i></button>
        <div id="global-search-results" class="search-results-dropdown"></div>
    </div>

    <div class="nav-icons">
        <!-- Action Menu Group (Mobile Only) -->
        <div class="mobile-actions-group">
            <button class="nav-btn btn-more-actions" onclick="this.parentElement.classList.toggle('active')" title="Más opciones">
                <i class="fas fa-cog"></i>
                <span>Menú</span>
            </button>
            <div class="mobile-actions-dropdown">
                <button class="nav-btn <?php echo ($page === 'social' ? 'active' : ''); ?>" id="nav-contactos" title="Contactos" onclick="toggleOverlay('social-overlay')">
                    <i class="fas fa-address-book"></i>
                    <span>Contactos</span>
                </button>
                <div class="theme-dropdown-container">
                    <button class="nav-btn" id="theme-toggle" title="Cambiar Tema" onclick="toggleOverlay('theme-overlay')">
                        <i class="fas fa-palette"></i>
                        <span>Tema</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="notification-dropdown-container" id="nav-avisos-container">
            <button class="nav-btn" title="Notificaciones" onclick="this.parentElement.classList.toggle('active'); if(this.parentElement.classList.contains('active')) fetchNotifications();">
                <i class="fas fa-bell"></i>
                <span>Avisos</span>
                <span id="notif-badge-count" class="notif-badge" style="display:none;">0</span>
            </button>
            <div class="notification-dropdown-menu">
                <div class="notif-header">
                    <h3>Notificaciones</h3>
                    <a href="#" class="notif-read-all" onclick="markAllRead(event)">Leer todo</a>
                </div>
                <div class="notif-list">
                    <div style="padding: 2rem; text-align: center; color: var(--text-secondary); font-size: 0.9rem;">
                        No tienes notificaciones nuevas
                    </div>
                </div>
            </div>
        </div>

        <!-- Static icons (Hidden on mobile via parent classes or CSS) -->
        <button class="nav-btn desktop-only <?php echo ($page === 'schedule' ? 'active' : ''); ?>" id="nav-horario" title="Horario" onclick="location.href='index.php?page=schedule'">
            <i class="fas fa-calendar-alt"></i>
            <span>Horario</span>
        </button>
        <button class="nav-btn desktop-only <?php echo ($page === 'catalog' ? 'active' : ''); ?>" id="nav-catalogo" title="Catálogo" onclick="location.href='index.php?page=catalog'">
            <i class="fas fa-list"></i>
            <span>Catálogo</span>
        </button>
        <a href="index.php?page=vip" class="btn-vip-v2" title="VIP">
            <i class="fas fa-crown"></i>
            <span>VIP</span>
        </a>
        
        <div class="user-profile">
            <?php 
            if(isLoggedIn()): 
                // Fetch fresh data for avatar
                $stmt = $pdo->prepare("SELECT avatar, display_name, username, role FROM users WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $uData = $stmt->fetch();
                
                $defaultAvatar = 'assets/images/avatar.png';
                
                $headAvatar = !empty($uData['avatar']) && file_exists('uploads/avatars/' . $uData['avatar']) 
                    ? 'uploads/avatars/' . $uData['avatar'] 
                    : $defaultAvatar;
                    
                $isDataUri = strpos($headAvatar, 'data:image') === 0;
                $finalHeadSrc = $headAvatar . ($isDataUri ? '' : '?t=' . time());
            ?>
                <div class="profile-dropdown-v2">
                    <div class="profile-trigger-v2" onclick="this.parentElement.classList.toggle('active')">
                        <div class="avatar-holder-v2">
                            <?php if ($headAvatar === $defaultAvatar): ?>
                                <div class="default-avatar-icon">
                                    <i class="fas fa-user"></i>
                                </div>
                            <?php else: ?>
                                <img src="<?php echo $finalHeadSrc; ?>" class="header-avatar-v2">
                            <?php endif; ?>
                        </div>
                        <i class="fas fa-chevron-down trigger-arrow"></i>
                    </div>
                    
                    <div class="dropdown-menu-v2">
                        <div class="menu-header-v2">
                            <div class="header-avatar-wrapper">
                                <?php if ($headAvatar === $defaultAvatar): ?>
                                    <div class="default-avatar-icon" style="font-size: 1.5rem; border-radius: 50%; border: 2px solid var(--accent); box-shadow: 0 0 15px rgba(var(--accent-rgb), 0.3);">
                                        <i class="fas fa-user"></i>
                                    </div>
                                <?php else: ?>
                                    <img src="<?php echo $finalHeadSrc; ?>" class="menu-avatar-v2">
                                <?php endif; ?>
                            </div>
                            <div class="header-user-details">
                                <strong id="header-display-name-v2"><?php echo htmlspecialchars($uData['display_name'] ?? $uData['username'] ?? 'Usuario'); ?></strong>
                                <?php
                                $rol_display = $uData['role'] ?? 'Miembro';
                                ?>
                                <span><?php echo htmlspecialchars($rol_display); ?></span>
                            </div>
                        </div>
                        
                        <div class="menu-items-v2">
                            <?php if(isStaff()): ?>
                                <a href="admin/index.php" class="item-admin"><i class="fas fa-user-shield"></i> Panel Admin</a>
                            <?php endif; ?>
                            <a href="index.php?page=profile"><i class="fas fa-user"></i> Mi Cuenta</a>
                            <a href="index.php?page=lists"><i class="fas fa-list"></i> Mis Listas</a>
                            <div class="menu-divider-v2"></div>
                            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <a href="javascript:void(0)" onclick="toggleOverlay('login-overlay')" class="nav-btn login-btn-custom" title="Iniciar Sesión">
                    <div class="icon-box">
                        <i class="fas fa-user"></i>
                    </div>
                </a>
            <?php endif; ?>
        </div>
        </div>
    </div>
</header>

<!-- Advanced Filter Overlay -->
<div id="filter-overlay" class="overlay-container" style="display: none;">
    <div class="overlay-content">
        <div class="filter-modal-header">
            <h2>Filtros Avanzados</h2>
            <button class="close-overlay" onclick="toggleOverlay('filter-overlay')" style="position:static;">&times;</button>
        </div>
        <div class="filter-modal-body">
            <form id="advanced-filter-form">
                <div class="filter-grid-header">
                    <div class="filter-group-header">
                        <span class="filter-section-title">Básico</span>
                        <div style="margin-bottom: 15px;">
                            <label>Tipo</label>
                            <select name="type" class="filter-select-modern">
                                <option value="anime">TV Anime</option>
                                <option value="movie">Película</option>
                                <option value="ova">OVA</option>
                                <option value="special">Especial</option>
                            </select>
                        </div>
                        <div>
                            <label>Estado</label>
                            <select name="status" class="filter-select-modern">
                                <option value="">Cualquiera</option>
                                <option value="ongoing">En emisión</option>
                                <option value="finished">Finalizado</option>
                                <option value="upcoming">Próximamente</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="filter-group-header">
                        <span class="filter-section-title">Emisión</span>
                        <div style="margin-bottom: 15px;">
                            <label>Temporada</label>
                            <select name="season" class="filter-select-modern">
                                <option value="">Todas</option>
                                <option value="Temporada Invierno">Invierno</option>
                                <option value="Temporada Primavera">Primavera</option>
                                <option value="Temporada Verano">Verano</option>
                                <option value="Temporada Otoño">Otoño</option>
                            </select>
                        </div>
                        <div>
                            <label>Día de Emisión</label>
                            <select name="broadcast_day" class="filter-select-modern">
                                <option value="">Cualquier día</option>
                                <option value="Lunes">Lunes</option>
                                <option value="Martes">Martes</option>
                                <option value="Miércoles">Miércoles</option>
                                <option value="Jueves">Jueves</option>
                                <option value="Viernes">Viernes</option>
                                <option value="Sábado">Sábado</option>
                                <option value="Domingo">Domingo</option>
                            </select>
                        </div>
                    </div>
                </div>

                <span class="filter-section-title">Géneros</span>
                <div class="modal-genre-grid">
                    <?php 
                    $modal_genres = ['Acción', 'Aventura', 'Ciencia Ficción', 'Comedia', 'Deportes', 'Drama', 'Fantasía', 'Misterio', 'Romance', 'Seinen', 'Shounen', 'Sobrenatural', 'Terror'];
                    foreach($modal_genres as $g): ?>
                        <label class="modal-genre-item">
                            <input type="checkbox" name="genres[]" value="<?php echo mb_strtolower($g, 'UTF-8'); ?>">
                            <span><?php echo $g; ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </form>
        </div>
        <div class="filter-modal-footer">
            <button type="button" class="btn-filter-reset" onclick="document.getElementById('advanced-filter-form').reset()">Limpiar</button>
            <button type="button" class="btn-filter-apply" onclick="applyAdvancedFilters()">Aplicar Filtros</button>
        </div>
    </div>
</div>

<script>
function applyAdvancedFilters() {
    const form = document.getElementById('advanced-filter-form');
    const formData = new FormData(form);
    // Use the current URL as base to maintain subfolders (like /ZylosX/)
    let url = new URL('index.php', window.location.href);
    url.searchParams.set('page', 'catalog');
    
    if (formData.get('type')) url.searchParams.set('type', formData.get('type'));
    if (formData.get('status')) url.searchParams.set('status', formData.get('status'));
    if (formData.get('season')) url.searchParams.set('season', formData.get('season'));
    if (formData.get('broadcast_day')) url.searchParams.set('broadcast_day', formData.get('broadcast_day'));
    
    const genres = [];
    form.querySelectorAll('input[name="genres[]"]:checked').forEach(cb => {
        genres.push(cb.value);
    });
    if (genres.length > 0) url.searchParams.set('genre', genres.join(','));
    
    // Also keep current search if any
    const globalSearch = document.getElementById('global-search-input');
    if (globalSearch && globalSearch.value.trim() !== '') {
        url.searchParams.set('search', globalSearch.value.trim());
    }

    window.location.href = url.toString();
}
function showComingSoon() {
    // Hide login overlay if open
    const loginOverlay = document.getElementById('login-overlay');
    if (loginOverlay) loginOverlay.style.display = 'none';

    const overlay = document.getElementById('coming-soon-overlay');
    if (overlay) {
        overlay.style.display = 'flex';
        // Close header dropdown if open
        const dropdown = document.querySelector('.custom-header-dropdown');
        if (dropdown) dropdown.classList.remove('active');
        
        // Auto-close after 2.5 seconds WITHOUT redirecting
        setTimeout(() => {
            overlay.style.display = 'none';
        }, 2500);
    }
}

document.addEventListener('click', function(e) {
    const dropdown = document.querySelector('.custom-header-dropdown');
    if (dropdown && !dropdown.contains(e.target)) {
        dropdown.classList.remove('active');
    }
    
    const profileDrop = document.querySelector('.profile-dropdown-v2');
    if (profileDrop && !profileDrop.contains(e.target)) {
        profileDrop.classList.remove('active');
    }

    const searchResults = document.getElementById('global-search-results');
    const searchInput = document.getElementById('global-search-input');
    if (searchResults && !searchResults.contains(e.target) && e.target !== searchInput) {
        searchResults.classList.remove('active');
    }

    const mobileActions = document.querySelector('.mobile-actions-group');
    if (mobileActions && !mobileActions.contains(e.target)) {
        mobileActions.classList.remove('active');
    }
});

// Global Search JS
(function() {
    const input = document.getElementById('global-search-input');
    const results = document.getElementById('global-search-results');
    let timeout;

    if (input && results) {
        input.addEventListener('input', function() {
            clearTimeout(timeout);
            const query = this.value.trim();

            if (query.length < 1) {
                results.classList.remove('active');
                return;
            }

            timeout = setTimeout(() => {
                fetch(`ajax/global_search.php?search=${encodeURIComponent(query)}`)
                    .then(response => response.text())
                    .then(html => {
                        results.innerHTML = html;
                        results.classList.add('active');
                    })
                    .catch(err => console.error('Global search error:', err));
            }, 300);
        });

        input.addEventListener('focus', function() {
            if (this.value.trim().length >= 1 && results.innerHTML.trim() !== '') {
                results.classList.add('active');
            }
        });

        input.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const query = this.value.trim();
                if (query.length > 0) {
                    const url = 'index.php?page=catalog&search=' + encodeURIComponent(query);
                    if (window.zylosNavigate) {
                        window.zylosNavigate(url);
                    } else {
                        window.location.href = url;
                    }
                }
            }
        });
    }
})();
</script>

<script>
// Common relative time formatter
function timeAgo(dateString) {
    if (!dateString) return '';
    const now = new Date();
    const past = new Date(dateString.replace(/-/g, '/')); // Compatibility with Safari/mobile
    const msPerMinute = 60 * 1000;
    const msPerHour = msPerMinute * 60;
    const msPerDay = msPerHour * 24;
    const msPerWeek = msPerDay * 7;
    const msPerMonth = msPerDay * 30;
    const msPerYear = msPerDay * 365;

    const elapsed = now - past;

    if (elapsed < msPerMinute) {
         const seconds = Math.max(0, Math.round(elapsed/1000));
         return seconds <= 5 ? 'hace un momento' : `hace ${seconds} segundos`;
    } else if (elapsed < msPerHour) {
         const mins = Math.round(elapsed/msPerMinute);
         return 'hace ' + mins + (mins === 1 ? ' minuto' : ' minutos');
    } else if (elapsed < msPerHour * 24) {
         const hours = Math.round(elapsed/msPerHour);
         return 'hace ' + hours + (hours === 1 ? ' hora' : ' horas');
    } else if (elapsed < msPerWeek) {
         const days = Math.round(elapsed/msPerDay);
         return 'hace ' + days + (days === 1 ? ' día' : ' días');
    } else if (elapsed < msPerMonth) {
         const weeks = Math.round(elapsed/msPerWeek);
         return 'hace ' + weeks + (weeks === 1 ? ' semana' : ' semanas');
    } else if (elapsed < msPerYear) {
         const months = Math.round(elapsed/msPerMonth);
         return 'hace ' + months + (months === 1 ? ' mes' : ' meses');
    } else {
         const years = Math.round(elapsed/msPerYear);
         return 'hace ' + years + (years === 1 ? ' año' : ' años');
    }
}

// Notifications Logic
(function() {
    const badge = document.getElementById('notif-badge-count');
    const list = document.querySelector('.notif-list');
    let lastUnreadCount = 0;

    window.fetchNotifications = function() {
        fetch('ajax/notifications.php?action=get')
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            
            // Update badge
            if (data.unread_count > 0) {
                badge.textContent = data.unread_count > 9 ? '9+' : data.unread_count;
                badge.style.display = 'flex';
                // Play subtle sound or animation if count increased?
            } else {
                badge.style.display = 'none';
            }
            
            // Populate list if open or just update data
                if (data.notifications.length > 0) {
                    const reactionVerbs = {
                        'like': 'le gusta',
                        'love': 'le encanta',
                        'haha': 'le divierte',
                        'wow': 'le asombra',
                        'sad': 'le entristece',
                        'angry': 'le enoja'
                    };

                    list.innerHTML = data.notifications.map(n => `
                        <a href="index.php?page=${n.episode_id ? 'player' : 'details'}&id=${n.content_id}${n.episode_id ? '&ep='+n.episode_number : ''}#comment-${n.comment_id}" 
                           class="notif-item ${n.is_read == 0 ? 'unread' : ''}" 
                           onclick="markRead(${n.id})">
                            <div class="notif-avatar">
                                <img src="${n.sender_avatar}" alt="${n.sender_name}">
                            </div>
                            <div class="notif-body">
                                <div class="notif-text">
                                    <strong>${n.sender_name}</strong> ${n.type === 'reply' ? 'ha respondido a' : 
                                                                     (reactionVerbs[n.type] || 'ha reaccionado a')} tu comentario: 
                                    <span style="opacity:0.7">"${n.comment_snippet}"</span>
                                </div>
                                <div class="notif-time">${timeAgo(n.created_at)}</div>
                            </div>
                            ${n.is_read == 0 ? '<div class="notif-dot"></div>' : ''}
                        </a>
                    `).join('');
            } else {
                list.innerHTML = '<div style="padding: 2rem; text-align: center; color: var(--text-secondary); font-size: 0.9rem;">No tienes notificaciones todavía</div>';
            }
        });
    };

    window.markRead = function(id) {
        const fd = new FormData();
        fd.append('action', 'mark_read');
        fd.append('id', id);
        fetch('ajax/notifications.php', { method: 'POST', body: fd }).then(() => fetchNotifications());
    };

    window.markAllRead = function(e) {
        e.preventDefault();
        const fd = new FormData();
        fd.append('action', 'mark_read');
        fetch('ajax/notifications.php', { method: 'POST', body: fd }).then(() => fetchNotifications());
    };

    // Initial check
    <?php if(isLoggedIn()): ?>
    fetchNotifications();
    // Poll every 30 seconds
    setInterval(fetchNotifications, 30000);
    <?php endif; ?>
})();
</script>
