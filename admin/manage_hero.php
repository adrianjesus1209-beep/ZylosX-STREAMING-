<?php
// admin/manage_hero.php
require_once '../config/db.php';
require_once '../includes/auth.php';
requireStaff();

$message = '';

// Helper to resolve ImgBB viewer links to direct links
function resolveImgBB($url) {
    if (empty($url)) return $url;
    if (preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $url) || !strpos($url, 'ibb.co/')) {
        return $url;
    }
    try {
        $context = stream_context_create(['http' => ['timeout' => 5]]);
        $html = @file_get_contents($url, false, $context);
        if ($html && preg_match('/<meta property="og:image" content="(.*?)"/', $html, $matches)) {
            return $matches[1];
        }
    } catch (Exception $e) {}
    return $url;
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'save' || $_POST['action'] === 'add' || $_POST['action'] === 'edit') {
        $banner_url = trim($_POST['banner_url']);
        $link_url = trim($_POST['link_url']);
        $title = trim($_POST['title']);
        $description = isset($_POST['description']) ? trim($_POST['description']) : '';
        $banner_position = isset($_POST['banner_position']) ? (int)$_POST['banner_position'] : 50;
        $order_index = isset($_POST['order_index']) ? (int)$_POST['order_index'] : 1;
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

        // If banner is empty but we have an internal link, fetch from content table
        if (empty($banner_url) && preg_match('/id=(\d+)/', $link_url, $matches)) {
            $content_id = $matches[1];
            $c_stmt = $pdo->prepare("SELECT title, description, banner, poster FROM content WHERE id = ?");
            $c_stmt->execute([$content_id]);
            $c_data = $c_stmt->fetch();
            if ($c_data) {
                if (empty($title)) $title = $c_data['title'];
                if (empty($description)) $description = $c_data['description'];
                $banner_url = !empty($c_data['banner']) ? $c_data['banner'] : '';
            }
        }

        $banner_url = resolveImgBB($banner_url);

        // Validation: Prevent duplicate order priority
        $dup_stmt = $pdo->prepare("SELECT title FROM hero_banners WHERE order_index = ? AND id != ?");
        $dup_stmt->execute([$order_index, $id]);
        $duplicate = $dup_stmt->fetch();
        
        if ($duplicate) {
            $message = "Error: El puesto #$order_index ya está siendo usado por '{$duplicate['title']}'. ¡Elige otro!";
        } else {
            if ($id) {
                // Update
                $stmt = $pdo->prepare("UPDATE hero_banners SET title=?, description=?, banner_url=?, link_url=?, banner_position=?, order_index=? WHERE id=?");
                $stmt->execute([$title, $description, $banner_url, $link_url, $banner_position, $order_index, $id]);
                $message = "Banner actualizado con éxito.";
            } else {
                // Insert (Limit to 6 check)
                $count = $pdo->query("SELECT COUNT(*) FROM hero_banners")->fetchColumn();
                if ($count < 6) {
                    $stmt = $pdo->prepare("INSERT INTO hero_banners (title, description, banner_url, link_url, banner_position, order_index) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$title, $description, $banner_url, $link_url, $banner_position, $order_index]);
                    $message = "Banner añadido con éxito.";
                } else {
                    $message = "Error: Límite máximo de 6 banners alcanzado.";
                }
            }
        }
    } elseif ($_POST['action'] === 'toggle') {
        $stmt = $pdo->prepare("UPDATE hero_banners SET is_active = NOT is_active WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        exit;
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM hero_banners WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header("Location: manage_hero.php?msg=deleted");
    exit;
}

$total_count = $pdo->query("SELECT COUNT(*) FROM hero_banners")->fetchColumn();
$search = $_GET['search'] ?? '';
if ($search) {
    $stmt = $pdo->prepare("SELECT * FROM hero_banners WHERE title LIKE ? OR description LIKE ? ORDER BY order_index ASC, id DESC");
    $stmt->execute(["%$search%", "%$search%"]);
    $banners = $stmt->fetchAll();
} else {
    $banners = $pdo->query("SELECT * FROM hero_banners ORDER BY order_index ASC, id DESC")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="es" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <title>Gestionar Carrusel Principal - ZylosX Admin</title>
    <link rel="icon" type="image/png" href="../logos/Icono.avif?v=1.3">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .banner-card-admin {
            background: var(--admin-card);
            border: 1px solid var(--admin-border);
            border-radius: var(--admin-radius);
            overflow: hidden;
            display: flex;
            gap: 1.5rem;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            transition: transform 0.2s;
        }
        .banner-card-admin:hover {
            border-color: var(--admin-accent);
        }
        .banner-thumb {
            width: 200px;
            height: 110px;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid var(--admin-border);
        }
        .banner-info {
            flex-grow: 1;
        }
        .banner-actions {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            justify-content: center;
        }
        .btn-smart-action {
            background: rgba(0, 255, 213, 0.1);
            color: var(--admin-accent);
            padding: 0 1.5rem;
            border-radius: 8px;
            display: flex;
            align-items: center;
            font-size: 0.8rem;
            font-weight: 700;
            border: 1px solid rgba(0, 255, 213, 0.2);
            cursor: pointer;
            transition: all 0.2s;
            white-space: nowrap;
        }
        .btn-smart-action:hover {
            background: var(--admin-accent);
            color: #000;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 255, 213, 0.3);
        }
        .btn-smart-action:active {
            transform: translateY(0);
        }
    </style>
</head>
<body class="admin-body">
    
    <?php include 'includes/sidebar.php'; ?>

    <main class="admin-main">
        <div class="admin-content-wrapper">
            <header class="admin-header">
                <div>
                    <a href="index.php" class="back-link">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                        Volver al Panel
                    </a>
                    <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 5px;">
                        <h1 style="margin: 0;">Carrusel de Inicio (Hero)</h1>
                        <button class="admin-guide-trigger" onclick="openAdminGuide('hero')" title="Guía de sección">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                        </button>
                    </div>
                    <p style="color: var(--admin-text-muted); font-size: 0.9rem;">Gestiona hasta 6 banners principales para la página de inicio en su respectivo orden de prioridad.</p>
                </div>
                <div style="display: flex; gap: 12px; align-items: center;">
                    <form method="GET" style="display: flex; gap: 8px;">
                        <div class="admin-search-vignette">
                            <i class="fas fa-search search-icon"></i>
                            <input type="text" name="search" placeholder="Buscar banner..." value="<?php echo htmlspecialchars($search); ?>" autocomplete="off">
                        </div>
                    </form>
                    <?php if($total_count < 6): ?>
                    <button class="btn-admin btn-admin-primary" onclick="openHeroModal('add')" style="height: 42px;">
                        <i class="fas fa-plus"></i> Añadir Banner
                    </button>
                    <?php else: ?>
                    <span style="color: var(--admin-text-muted); font-size: 0.8rem;"><i class="fas fa-info-circle"></i> Límite alcanzado (6/6)</span>
                    <?php endif; ?>
                </div>
            </header>

        <?php if($message || isset($_GET['msg'])): 
            $msg_text = $message ?: (isset($_GET['msg']) && $_GET['msg'] == 'deleted' ? 'Banner eliminado correctamente.' : '');
            if($msg_text):
                $alert_type = (strpos($msg_text, 'Error') !== false) ? 'error' : 'success';
                $alert_icon = ($alert_type === 'error') ? 'fa-exclamation-circle' : 'fa-check-circle';
        ?>
            <div class="admin-alert admin-alert-<?php echo $alert_type; ?>">
                <i class="fas <?php echo $alert_icon; ?>"></i>
                <div class="admin-alert-content"><?php echo $msg_text; ?></div>
            </div>
            <?php endif; ?>
        <?php endif; ?>

        <div class="banners-list">
            <?php foreach($banners as $b): ?>
            <div class="banner-card-admin <?php echo !$b['is_active'] ? 'is-inactive' : ''; ?>" id="banner-<?php echo $b['id']; ?>">
                <?php 
                    $b_url = $b['banner_url'];
                    $b_src = (strpos($b_url, 'http') === 0) ? $b_url : '../' . $b_url;
                ?>
                <img src="<?php echo $b_src; ?>" class="banner-thumb" onerror="this.src='https://placehold.co/200x110?text=Error+Imagen'">
                <div class="banner-info">
                    <h3 style="margin: 0 0 0.5rem;"><?php echo htmlspecialchars($b['title']); ?></h3>
                    <p style="margin: 0; font-size: 0.85rem; color: var(--admin-text-muted); max-width: 400px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                        <?php echo htmlspecialchars($b['description']); ?>
                    </p>
                    <div style="margin-top: 1rem; display: flex; gap: 1rem; font-size: 0.75rem; align-items: center;">
                        <span style="background: rgba(255,165,0,0.15); color: #ffa500; padding: 4px 10px; border-radius: 6px; border: 1px solid rgba(255,165,0,0.3); font-weight: bold;">
                            Orden: #<?php echo htmlspecialchars($b['order_index']); ?>
                        </span>
                        <span style="background: rgba(255,255,255,0.05); padding: 4px 10px; border-radius: 6px; border: 1px solid rgba(255,255,255,0.05);">
                            Enfoque img: <strong><?php echo htmlspecialchars($b['banner_position']); ?>%</strong>
                        </span>
                        <span><i class="fas fa-link" style="color: var(--admin-accent);"></i> <?php echo htmlspecialchars($b['link_url']); ?></span>
                    </div>
                </div>
                <div class="banner-actions" style="align-items: flex-end;">
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 10px;">
                        <span style="font-size: 0.75rem; font-weight: 700; color: #8b949e; text-transform: uppercase;">Estado</span>
                        <label class="toggle-switch">
                            <input type="checkbox" <?php echo $b['is_active'] ? 'checked' : ''; ?> onchange="toggleBannerStatus(<?php echo $b['id']; ?>)">
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                    <div style="display: flex; gap: 8px;">
                        <button class="btn-admin btn-admin-secondary btn-icon" title="Editar" 
                                onclick='openHeroModal("edit", <?php echo htmlspecialchars(json_encode([
                                    "id" => $b["id"],
                                    "title" => $b["title"],
                                    "description" => $b["description"],
                                    "banner_url" => $b["banner_url"],
                                    "link_url" => $b["link_url"],
                                    "banner_position" => $b["banner_position"],
                                    "order_index" => $b["order_index"]
                                ]), ENT_QUOTES, "UTF-8"); ?>)'>
                            <i class="fas fa-edit"></i>
                        </button>
                        <button type="button" class="btn-admin btn-admin-secondary btn-icon" title="Eliminar" onclick="confirmDeleteHero(<?php echo $b['id']; ?>)">
                            <i class="fas fa-trash" style="color: #ff4d4d;"></i>
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

            <?php if(empty($banners)): ?>
            <div style="text-align: center; padding: 4rem; opacity: 0.5;">
                <i class="fas fa-images" style="font-size: 3rem; display: block; margin-bottom: 1rem;"></i>
                No hay banners configurados. El carrusel se verá vacío.
            </div>
            <?php endif; ?>
        </div>
        </div>
        </div>
    </main>

    <!-- Modal Form -->
    <div id="hero-modal" class="admin-overlay">
        <div class="admin-modal">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 2rem;">
                <h2 id="modal-title" style="margin: 0;">Añadir Banner</h2>
                <button type="button" class="close-overlay" onclick="toggleHeroModal()" style="background:none; border:none; color:var(--admin-text-muted); font-size:1.5rem; cursor:pointer; line-height:1;">&times;</button>
            </div>
            <form id="hero-form" method="POST">
                <input type="hidden" name="action" id="form-action" value="add">
                <input type="hidden" name="id" id="hero-id" value="">

                <div id="modal-desc" style="font-size: 0.85rem; color: var(--admin-text-muted); margin-bottom: 1.5rem;">
                    Vincula un anime para autocompletar o rellena los campos manualmente.
                </div>

                <!-- Single Smart Tab approach -->
                <div id="tab-hero-smart" class="active" style="display: flex; flex-direction: column; gap: 1rem;">
                    <div class="admin-form-group">
                        <label>Vincular a Anime (Enlace Rápido u Opcional)</label>
                        <div id="quick-link-wrapper" style="position: relative; margin-bottom: 8px;">
                            <i class="fas fa-search" style="position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: var(--admin-text-muted);"></i>
                            <input type="text" id="quick-link-search" class="admin-input" style="width: 100%; padding-left: 40px;" placeholder="Escribe para filtrar anime..." onkeyup="filterAnimeList()" onclick="document.getElementById('quick-link-dropdown').style.display='block'">
                            
                            <div id="quick-link-dropdown" style="display: none; position: absolute; top: 100%; left: 0; right: 0; background: #0d1117; border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; max-height: 200px; overflow-y: auto; z-index: 100; box-shadow: 0 10px 30px rgba(0,0,0,0.8); margin-top: 5px;">
                                <?php
                                $titles_query = $pdo->query("SELECT id, title, publication_status FROM content ORDER BY title ASC");
                                while($t = $titles_query->fetch(PDO::FETCH_ASSOC)) {
                                    $prefix = $t['publication_status'] === 'draft' ? '[BORRADOR] ' : '';
                                    echo "<div class='anime-dd-item' data-title='" . htmlspecialchars(strtolower($t['title'])) . "' onclick='selectAnimeLink({$t['id']}, " . json_encode($t['title']) . ")' style='padding: 10px 15px; cursor: pointer; color: #8b949e; font-size: 0.85rem; border-bottom: 1px solid rgba(255,255,255,0.05); transition: all 0.2s;' onmouseover=\"this.style.background='rgba(0, 255, 213, 0.1)'; this.style.color='#fff';\" onmouseout=\"this.style.background='transparent'; this.style.color='#8b949e';\">" . htmlspecialchars($prefix . $t['title']) . "</div>";
                                }
                                ?>
                                <div id="anime-dd-empty" style="display:none; padding: 10px 15px; color: #ff4444; font-size: 0.85rem;">No hay resultados</div>
                            </div>
                        </div>
                        <div style="display: flex; gap: 8px;">
                            <input type="text" name="link_url" id="f-link" class="admin-input" style="flex: 2;" placeholder="URL técnica (Ej: index.php?page=details&id=...)" oninput="autoFillHero(true)">
                            <button type="button" onclick="autoFillHero(false)" class="btn-smart-action" style="flex: 1; justify-content: center;" title="Forzar autocompletado">
                                <i class="fas fa-magic"></i>&nbsp;SMART
                            </button>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr; gap: 1rem;">
                        <div class="admin-form-group">
                            <label>Título Manual</label>
                            <input type="text" name="title" id="f-title" class="admin-input" placeholder="Se llenará solo si usas un link">
                        </div>
                    </div>

                    <div class="admin-form-group">
                        <label>URL Banner/Imagen (Manual)</label>
                        <input type="text" name="banner_url" id="f-banner" class="admin-input" placeholder="Solo si quieres usar una imagen distinta" oninput="updateHeroPreview(this.value)">
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="admin-form-group">
                            <label>Orden en el Carrusel (Prioridad)</label>
                            <select name="order_index" id="f-order" class="admin-input">
                                <option value="1">1 (Se mostrará primero)</option>
                                <option value="2">2 (Segundo lugar)</option>
                                <option value="3">3 (Tercer lugar)</option>
                                <option value="4">4 (Cuarto lugar)</option>
                                <option value="5">5 (Quinto lugar)</option>
                                <option value="6">6 (Último lugar)</option>
                            </select>
                        </div>
                        <div class="admin-form-group">
                            <label>Enfoque (Vertical): <span id="pos-val" style="color: var(--admin-accent);">50%</span></label>
                            <input type="range" name="banner_position" id="f-pos" class="admin-input" min="0" max="100" value="50" oninput="document.getElementById('pos-val').innerText = this.value + '%'; updateHeroPreview(document.getElementById('f-banner').value)">
                            <small style="color: var(--admin-text-muted); font-size: 0.7rem; display:block; margin-top:2px;">Mueve para centrar la cara del personaje.</small>
                        </div>
                    </div>

                    <div style="text-align: center; margin-top: 10px;">
                        <img id="hero-preview" src="" style="width: 100%; height: 150px; border-radius: 12px; object-fit: cover; display: none; border: 1px solid rgba(255,255,255,0.1); box-shadow: 0 10px 30px rgba(0,0,0,0.5); object-position: center 50%;">
                    </div>
                </div>

                <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                    <button type="submit" class="btn-admin btn-admin-primary" style="flex:1; justify-content: center;">Guardar Banner</button>
                    <button type="button" class="btn-admin btn-admin-secondary" style="flex:1; justify-content: center;" onclick="toggleHeroModal()">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function updateHeroPreview(url) {
            const img = document.getElementById('hero-preview');
            const pos = document.getElementById('f-pos').value;
            if (url) {
                const src = url.startsWith('http') ? url : '../' + url;
                img.src = src;
                img.style.display = 'block';
                img.style.objectPosition = `center ${pos}%`;
            } else {
                img.style.display = 'none';
            }
        }

        // Custom Dropdown Search Logic
        function filterAnimeList() {
            const input = document.getElementById('quick-link-search').value.toLowerCase();
            const items = document.querySelectorAll('.anime-dd-item');
            let hasResults = false;
            
            document.getElementById('quick-link-dropdown').style.display = 'block';
            
            items.forEach(item => {
                const title = item.getAttribute('data-title');
                if (title.indexOf(input) > -1) {
                    item.style.display = 'block';
                    hasResults = true;
                } else {
                    item.style.display = 'none';
                }
            });
            
            document.getElementById('anime-dd-empty').style.display = hasResults ? 'none' : 'block';
        }

        function selectAnimeLink(id, title) {
            document.getElementById('quick-link-search').value = title;
            document.getElementById('f-link').value = 'index.php?page=details&id=' + id;
            document.getElementById('quick-link-dropdown').style.display = 'none';
            autoFillHero(false);
        }

        document.addEventListener('click', function(e) {
            const wrapper = document.getElementById('quick-link-wrapper');
            if (wrapper && !wrapper.contains(e.target)) {
                document.getElementById('quick-link-dropdown').style.display = 'none';
            }
        });

        function toggleHeroModal() {
            const m = document.getElementById('hero-modal');
            m.style.display = m.style.display === 'flex' ? 'none' : 'flex';
        }

        function confirmDeleteHero(id) {
            showConfirmModal({
                title: 'Eliminar Banner',
                text: '¿Estás completamente seguro de que deseas remover este banner del carrusel estelar? Esta acción es irreversible.',
                icon: 'fa-trash-alt',
                onConfirm: function() {
                    window.location.href = '?delete=' + id;
                }
            });
        }

        function openHeroModal(mode, data = null) {
            const title = document.getElementById('modal-title');
            const action = document.getElementById('form-action');
            const form = document.getElementById('hero-form');
            const preview = document.getElementById('hero-preview');

            if (mode === 'edit' && data) {
                title.innerText = 'Editar Banner';
                action.value = 'edit';
                document.getElementById('hero-id').value = data.id;
                document.getElementById('f-title').value = data.title || '';
                document.getElementById('f-banner').value = data.banner_url || '';
                document.getElementById('f-link').value = data.link_url || '';
                document.getElementById('f-pos').value = data.banner_position || 50;
                document.getElementById('f-order').value = data.order_index || 1;
                document.getElementById('pos-val').innerText = (data.banner_position || 50) + '%';
                updateHeroPreview(data.banner_url || '');
                // Store initial ID to prevent auto-fill from overwriting during edit
                document.getElementById('f-link').dataset.lastAutoId = (data.link_url.match(/id=(\d+)/) || [])[1] || '';
            } else {
                title.innerText = 'Añadir Nuevo Banner';
                action.value = 'add';
                form.reset();
                document.getElementById('hero-id').value = '';
                preview.style.display = 'none';
            }
            toggleHeroModal();
        }
        async function autoFillHero(isAuto = false) {
            const linkField = document.getElementById('f-link');
            const bannerField = document.getElementById('f-banner');
            
            // Check if user pasted the link in either field
            const linkVal = linkField.value;
            const bannerVal = bannerField.value;
            
            // Regex to find ID in link
            const idRegex = /id=(\d+)/;
            const matchLink = linkVal.match(idRegex);
            const matchBanner = bannerVal.match(idRegex);
            
            // If banner field contains a link instead of an image, we use that ID and clear the field
            let id = null;
            if (matchBanner) {
                id = matchBanner[1];
                if (!linkVal) linkField.value = bannerVal; // Sync if empty
                bannerField.value = ''; // Clear because it's not an image
            } else if (matchLink) {
                id = matchLink[1];
            }
            
            if (!id) return;

            // Don't auto-fetch if we already fetched this ID unless it's a manual click
            if(isAuto && linkField.dataset.lastAutoId === id) return;
            linkField.dataset.lastAutoId = id;

            try {
                const response = await fetch(`ajax/get_content_data.php?id=${id}`);
                const data = await response.json();

                if (data.error) {
                    if(!isAuto) alert('Error: ' + data.error);
                    return;
                }

                const fTitle = document.getElementById('f-title');

                // If it's a manual click (SMART button), force update. If auto, only fill if empty.
                if (!isAuto || !fTitle.value) fTitle.value = data.title;
                
                // NOTA: Se ha eliminado la inyección automática del banner URL a petición 
                // para evitar sobreescribir la URL manual con las imágenes de baja calidad de MAL.
                
            } catch (e) {
                if(!isAuto) alert('Error al conectar con el servidor.');
            }
        }
    </script>
    <?php include 'includes/modals.php'; ?>
    <!-- Custom JS for Toggle -->
    <script>
        function toggleBannerStatus(id) {
            const formData = new FormData();
            formData.append('action', 'toggle');
            formData.append('id', id);

            fetch('', { method: 'POST', body: formData })
                .then(r => r.text())
                .then(res => {
                    const card = document.getElementById('banner-' + id);
                    if (card) {
                        card.classList.toggle('is-inactive');
                        // Show subtle toast
                        showAdminToast("Estado del banner actualizado", "success");
                    }
                })
                .catch(e => {
                    console.error("Error toggling status:", e);
                    showAdminToast("Error al actualizar el estado", "error");
                });
        }
        
        function showAdminToast(msg, type) {
            const toast = document.createElement('div');
            toast.className = `admin-toast admin-toast-${type}`;
            toast.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'} admin-toast-icon"></i> <span>${msg}</span>`;
            document.body.appendChild(toast);
            
            // Force reflow
            void toast.offsetWidth;
            
            toast.classList.add('show');
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 400);
            }, 3000);
        }
    </script>
    <style>
        .admin-toast { position: fixed; bottom: 30px; left: 50%; transform: translateX(-50%) translateY(100px); background: #161b22; border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 12px 24px; border-radius: 12px; display: flex; align-items: center; gap: 12px; z-index: 20000; box-shadow: 0 10px 30px rgba(0,0,0,0.5); transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); opacity: 0; pointer-events: none; }
        .admin-toast.show { transform: translateX(-50%) translateY(0); opacity: 1; }
        .admin-toast-icon { font-size: 1.1rem; }
        .admin-toast-success .admin-toast-icon { color: #00ff66; }
        .admin-toast-error .admin-toast-icon { color: #ff4444; }
    </style>
</body>
</html>
