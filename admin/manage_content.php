<?php
// admin/manage_content.php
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
    require_once 'ajax/process_base64.php';
    
    // 1. Resolve ImgBB if it's an ImgBB link
    // 2. Or Process Base64 if it's coming from Cropper Canvas
    $poster_raw = resolveImgBB($_POST['poster']);
    $poster = processBase64Upload($poster_raw, 'uploads/posters', 'poster_');
    
    $banner_raw = resolveImgBB($_POST['banner']);
    $banner = processBase64Upload($banner_raw, 'uploads/banners', 'banner_');

    if(empty(trim($banner))) {
        $banner = $poster; // Fallback to poster
    }
    $time = $_POST['broadcast_time_val'] ?? '';
    $ampm = $_POST['broadcast_time_ampm'] ?? '';
    $combined_time = "";
    if(!empty($time)) {
        $combined_time = date("H:i", strtotime("$time $ampm"));
    }

    if ($_POST['action'] === 'add') {
        $stmt = $pdo->prepare("INSERT INTO content (title, alternative_title, description, type, category, status, release_year, season, broadcast_day, broadcast_time, poster, banner, mal_rating, trailer_url, duration, director, total_episodes, mal_id, publication_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft')");
        $stmt->execute([$_POST['title'], $_POST['alternative_title'], $_POST['description'], $_POST['type'], $_POST['category'], $_POST['status'], $_POST['release_year'], $_POST['season'], $_POST['broadcast_day'], $combined_time, $poster, $banner, $_POST['mal_rating'], $_POST['trailer_url'], $_POST['duration'], $_POST['director'], $_POST['total_episodes'], $_POST['mal_id'] ?: null]);
        $message = "Contenido guardado como BORRADOR con éxito.";
    } elseif ($_POST['action'] === 'edit') {
        $stmt = $pdo->prepare("UPDATE content SET title=?, alternative_title=?, description=?, type=?, category=?, status=?, release_year=?, season=?, broadcast_day=?, broadcast_time=?, poster=?, banner=?, mal_rating=?, trailer_url=?, duration=?, director=?, total_episodes=?, mal_id=? WHERE id=?");
        $stmt->execute([$_POST['title'], $_POST['alternative_title'], $_POST['description'], $_POST['type'], $_POST['category'], $_POST['status'], $_POST['release_year'], $_POST['season'], $_POST['broadcast_day'], $combined_time, $poster, $banner, $_POST['mal_rating'], $_POST['trailer_url'], $_POST['duration'], $_POST['director'], $_POST['total_episodes'], $_POST['mal_id'] ?: null, $_POST['id']]);
        $message = "Contenido actualizado con éxito.";
    }
}

// Handle Publish/Unpublish
if (isset($_GET['publish'])) {
    $id = (int)$_GET['publish'];
    $pdo->prepare("UPDATE content SET publication_status = 'published' WHERE id = ?")->execute([$id]);
    $message = "Título publicado con éxito!";
}
if (isset($_GET['unpublish'])) {
    $id = (int)$_GET['unpublish'];
    $pdo->prepare("UPDATE content SET publication_status = 'draft' WHERE id = ?")->execute([$id]);
    $message = "Título movido a borradores.";
}

// Handle Delete
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM episodes WHERE content_id = ?")->execute([$del_id]);
    $pdo->prepare("DELETE FROM hero_banners WHERE link_url LIKE ?")->execute(["%id=$del_id%"]);
    $stmt = $pdo->prepare("DELETE FROM content WHERE id = ?");
    if ($stmt->execute([$del_id])) {
        $message = "Contenido eliminado con éxito.";
    }
}

// Handle Search & Tabs
$current_tab = $_GET['tab'] ?? 'published';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$where_clauses = ["publication_status = ?"];
$query_params = [$current_tab];
if (!empty($search)) {
    $where_clauses[] = "(title LIKE ? OR alternative_title LIKE ?)";
    $query_params[] = "%$search%";
    $query_params[] = "%$search%";
}
$where_str = " WHERE " . implode(" AND ", $where_clauses);
$stmt = $pdo->prepare("SELECT * FROM content $where_str ORDER BY created_at DESC");
$stmt->execute($query_params);
$contents = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <title>ZylosX Admin - Contenido</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css">
    <style>
        .form-section-title { font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; color: var(--admin-accent); margin: 2rem 0 1rem; padding-bottom: 5px; border-bottom: 1px solid rgba(0, 255, 213, 0.2); }
        .form-section-title:first-child { margin-top: 0; }
        .type-badge { display: inline-block; padding: 4px 10px; border-radius: 6px; font-size: 0.7rem; font-weight: 700; background: rgba(255, 255, 255, 0.05); color: var(--admin-text-muted); text-transform: uppercase; }
        .status-ongoing { color: #00ff66; background: rgba(0, 255, 100, 0.1); }
        .status-finished { color: #ff4d4d; background: rgba(255, 68, 68, 0.12); }
        .overlay-container { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.85); backdrop-filter: blur(8px); z-index: 10000; justify-content: center; align-items: center; }
        .overlay-content { max-width: 800px; width: 90%; background: #0d1117; border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 20px; padding: 0; overflow: hidden; position: relative; box-shadow: 0 25px 60px rgba(0,0,0,0.8); animation: modalPop 0.3s cubic-bezier(0.18, 0.89, 0.32, 1.28); }
        @keyframes modalPop { from { opacity: 0; transform: scale(0.95); } to { opacity: 1; transform: scale(1); } }
        .filter-modal-header { padding: 1.5rem 2rem; background: rgba(255, 255, 255, 0.03); border-bottom: 1px solid rgba(255, 255, 255, 0.08); display: flex; justify-content: space-between; align-items: center; }
        .filter-modal-header h2 { margin: 0; font-size: 1.4rem; color: #fff; font-weight: 700; }
        .close-overlay { background: none; border: none; color: #8b949e; font-size: 1.5rem; cursor: pointer; transition: color 0.2s; }
        .close-overlay:hover { color: #fff; }
        .filter-modal-body { padding: 2.5rem; max-height: 70vh; overflow-y: auto; }
        .filter-section-title { font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1.5px; color: #00ffd5; margin-bottom: 1.5rem; display: block; font-weight: 800; opacity: 0.9; }
        .filter-grid-header { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 2.5rem; margin-bottom: 3rem; }
        .filter-group-header label { display: block; color: #8b949e; font-size: 0.85rem; margin-bottom: 10px; font-weight: 600; }
        .filter-select-modern { width: 100%; background: rgba(255, 255, 255, 0.04); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 10px; color: #fff; padding: 12px 15px; padding-right: 40px; outline: none; transition: all 0.2s; font-size: 0.95rem; cursor: pointer; appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='white'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 1rem center; background-size: 1.2em; }
        .filter-select-modern:hover { background-color: rgba(255, 255, 255, 0.08); border-color: rgba(0, 255, 213, 0.3); }
        .filter-select-modern:focus { border-color: #00ffd5; background-color: rgba(255, 255, 255, 0.1); box-shadow: 0 0 15px rgba(0, 255, 213, 0.1); }
        .filter-select-modern option { background-color: #0d1117; color: #fff; }
        .modal-genre-grid { display: flex; flex-wrap: wrap; gap: 10px; }
        .modal-genre-pill { display: inline-flex; align-items: center; padding: 8px 16px; background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 20px; cursor: pointer; transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1); font-size: 0.85rem; color: #8b949e; user-select: none; }
        .modal-genre-pill:hover { background: rgba(255, 255, 255, 0.07); color: #fff; transform: translateY(-1px); }
        .modal-genre-pill input { display: none; }
        .modal-genre-pill.active { background: rgba(0, 255, 213, 0.1); border-color: #00ffd5; color: #00ffd5; box-shadow: 0 4px 15px rgba(0, 255, 213, 0.15); }
        .filter-modal-footer { padding: 1.5rem 2.5rem; background: rgba(255, 255, 255, 0.02); border-top: 1px solid rgba(255, 255, 255, 0.08); display: flex; gap: 1.5rem; }
        .btn-filter-apply { flex: 2; background: #00ffd5; color: #000; border: none; padding: 14px; border-radius: 12px; font-weight: 800; cursor: pointer; transition: all 0.3s; font-size: 1rem; display: flex; align-items: center; justify-content: center; gap: 10px; }
        .btn-filter-apply:hover { transform: translateY(-3px); box-shadow: 0 10px 30px rgba(0, 255, 213, 0.4); }
        .btn-filter-reset { flex: 1; background: rgba(255, 255, 255, 0.05); color: #fff; border: 1px solid rgba(255, 255, 255, 0.1); padding: 14px; border-radius: 12px; font-weight: 700; cursor: pointer; transition: all 0.2s; }
        .confirm-icon-unpublish { background: rgba(255, 165, 0, 0.1); color: #ffa500; border: 2px solid rgba(255, 165, 0, 0.2); }
        .confirm-icon-delete { background: rgba(255, 68, 68, 0.1); color: #ff4444; border: 2px solid rgba(255, 68, 68, 0.2); }
        .confirm-icon-publish { background: rgba(0, 255, 213, 0.1); color: #00ffd5; border: 2px solid rgba(0, 255, 213, 0.2); }
        .confirm-icon-wrapper { width: 70px; height: 70px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; margin: 0 auto 1.5rem; }
        .confirm-modal-content { max-width: 420px !important; padding: 0 !important; }
        .confirm-modal-body { padding: 2.5rem; text-align: center; }
        .confirm-title { color: #fff; margin-bottom: 0.8rem; font-size: 1.25rem; }
        .btn-admin-danger { background: #ff4444 !important; color: #fff !important; }
        .btn-admin-danger:hover { background: #cc0000 !important; box-shadow: 0 0 20px rgba(255, 68, 68, 0.4) !important; }
        .confirm-text { color: var(--admin-text-muted); font-size: 0.95rem; line-height: 1.5; margin-bottom: 2rem; }
        .confirm-anime-name { color: #fff; font-weight: 700; }
        .confirm-btns { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .admin-toast { position: fixed; bottom: 30px; left: 50%; transform: translateX(-50%) translateY(100px); background: #161b22; border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 12px 24px; border-radius: 12px; display: flex; align-items: center; gap: 12px; z-index: 20000; box-shadow: 0 10px 30px rgba(0,0,0,0.5); transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); opacity: 0; pointer-events: none; }
        .admin-toast.show { transform: translateX(-50%) translateY(0); opacity: 1; }
        .admin-toast-icon { font-size: 1.1rem; }
        .admin-toast-success .admin-toast-icon { color: #00ff66; }
        .admin-toast-error .admin-toast-icon { color: #ff4444; }

        /* Stepper Modal Fixes */
        .step-page { display: none; margin-top: 1.5rem; animation: modalPop 0.3s cubic-bezier(0.18, 0.89, 0.32, 1.28); }
        .step-page.active { display: block; }
        .modal-stepper-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 2rem; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 1rem; }
        .modal-stepper-header h2 { margin: 0 0 10px 0; font-size: 1.5rem; }
        .stepper-progress { display: flex; gap: 8px; }
        .step-indicator { width: 35px; height: 6px; background: rgba(255,255,255,0.1); border-radius: 3px; transition: all 0.3s; }
        .step-indicator.active { background: var(--admin-accent); box-shadow: 0 0 10px rgba(0, 255, 213, 0.4); }
        .btn-icon {
            background: rgba(255,255,255,0.05); border: none; color: #8b949e;
            width: 36px; height: 36px; border-radius: 50%; cursor: pointer;
            transition: background 0.22s, box-shadow 0.22s, color 0.22s;
            display: flex; align-items: center; justify-content: center;
            box-sizing: border-box; /* border never changes button size */
            flex-shrink: 0;
        }
        .btn-icon:hover { color: #fff; background: rgba(255,255,255,0.1); }
        .btn-publish {
            background: rgba(0,255,102,0.12); color: #00ff66;
            border: 1px solid rgba(0,255,102,0.35);
            box-shadow: 0 0 12px rgba(0,255,102,0.2);
            transition: background 0.22s, box-shadow 0.22s, color 0.22s, border-color 0.22s;
        }
        .btn-publish:hover {
            background: rgba(0,255,102,0.28) !important;
            color: #00ff66 !important;
            border-color: #00ff66 !important;
            box-shadow: 0 0 24px rgba(0,255,102,0.55) !important;
        }
        .btn-publish:active { box-shadow: 0 0 38px rgba(0,255,102,0.75) !important; }
        /* Ocultar (eye-slash) */
        .btn-unpublish { transition: background 0.22s, box-shadow 0.22s, color 0.22s, border-color 0.22s; }
        .btn-unpublish:hover { background: rgba(255,165,0,0.2) !important; color: #ffa500 !important; border: 1px solid rgba(255,165,0,0.45) !important; box-shadow: 0 0 18px rgba(255,165,0,0.4) !important; }
        .btn-unpublish:active { box-shadow: 0 0 28px rgba(255,165,0,0.6) !important; }
        /* Episodios (list) */
        .btn-episodes { transition: background 0.22s, box-shadow 0.22s, color 0.22s, border-color 0.22s; }
        .btn-episodes:hover { background: rgba(0,213,255,0.2) !important; color: #00d5ff !important; border: 1px solid rgba(0,213,255,0.45) !important; box-shadow: 0 0 18px rgba(0,213,255,0.4) !important; }
        .btn-episodes:active { box-shadow: 0 0 28px rgba(0,213,255,0.6) !important; }
        /* Editar (pencil) */
        .btn-edit { transition: background 0.22s, box-shadow 0.22s, color 0.22s, border-color 0.22s; }
        .btn-edit:hover { background: rgba(255,255,255,0.18) !important; color: #fff !important; border: 1px solid rgba(255,255,255,0.35) !important; box-shadow: 0 0 16px rgba(255,255,255,0.2) !important; }
        .btn-edit:active { box-shadow: 0 0 24px rgba(255,255,255,0.35) !important; }
        .step-footer { display: flex; justify-content: space-between; margin-top: 2.5rem; padding-top: 1.5rem; border-top: 1px solid rgba(255,255,255,0.05); }
        .admin-modal-wide { max-width: 700px; }
        
        .inline-filter { width: auto; min-width: 140px; padding: 0 30px 0 15px; height: 42px; border-radius: 8px; background-position: right 0.7rem center; font-size: 0.85rem; }
        
        .filter-dropdown-menu { display: none; position: absolute; top: 100%; right: 0; margin-top: 10px; background: #161b22; border: 1px solid rgba(0, 255, 213, 0.2); border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.8); width: 280px; z-index: 1000; text-align: left; }
        .filter-dropdown-menu.show { display: block; animation: fadeDown 0.2s cubic-bezier(0.18, 0.89, 0.32, 1.28); }
        .filter-dropdown-menu label { color: var(--admin-text-muted); font-size: 0.8rem; margin-bottom: 5px; display: block; font-weight: 600; text-transform: uppercase; }
        .filter-dropdown-menu select { width: 100%; margin-bottom: 15px; }
        @keyframes fadeDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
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
                        <h1 style="margin: 0;">Gestión de Contenido</h1>
                        <button class="admin-guide-trigger" onclick="openAdminGuide('content')" title="Guía de sección">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                        </button>
                    </div>
                    <p style="color: var(--admin-text-muted); font-size: 0.9rem;">Administra todos los títulos y episodios de la plataforma.</p>
                </div>
                <div style="display: flex; gap: 12px; align-items: center;">
                    <form method="GET" style="display: flex; gap: 8px; flex-wrap: nowrap; align-items: center;" id="admin-search-form" onsubmit="return false;">
                        <input type="hidden" name="tab" id="current-tab-input" value="<?php echo htmlspecialchars($current_tab); ?>">
                        <div class="admin-search-vignette" style="min-width: 250px;">
                            <i class="fas fa-search search-icon"></i>
                            <input type="text" name="search" id="admin-search-input" placeholder="Buscar por título..." value="<?php echo htmlspecialchars($search); ?>" autocomplete="off" oninput="applyAdminFilters()">
                        </div>
                        <div style="position: relative;">
                            <button type="button" class="btn-admin btn-admin-secondary" onclick="document.getElementById('filter-dropdown-menu').classList.toggle('show');" title="Filtros Múltiples">
                                <i class="fas fa-sliders-h" style="margin-right: 5px;"></i> Filtros <i class="fas fa-chevron-down" style="font-size:0.7rem; margin-left:5px; color:#8b949e;"></i>
                            </button>
                            <div id="filter-dropdown-menu" class="filter-dropdown-menu">
                                <div style="padding: 20px;">
                                    <label>Tipo de Contenido</label>
                                    <select id="adv-filter-type" class="admin-input custom-select" onchange="applyAdminFilters()">
                                        <option value="">Cualquiera</option>
                                        <option value="anime">Anime</option>
                                        <option value="movie">Película</option>
                                    </select>
                                    
                                    <label>Estado de Emisión</label>
                                    <select id="adv-filter-status" class="admin-input custom-select" onchange="applyAdminFilters()">
                                        <option value="">Cualquiera</option>
                                        <option value="ongoing">En Emisión</option>
                                        <option value="finished">Finalizado</option>
                                    </select>
                                    
                                    <label>Temporada de Estreno</label>
                                    <select id="adv-filter-season" class="admin-input custom-select" onchange="applyAdminFilters()" style="margin-bottom: 0;">
                                        <option value="">Cualquiera</option>
                                        <option value="Winter">Invierno (Winter)</option>
                                        <option value="Spring">Primavera (Spring)</option>
                                        <option value="Summer">Verano (Summer)</option>
                                        <option value="Fall">Otoño (Fall)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </form>
                    <button class="btn-admin btn-admin-primary" onclick="openModal('add')" style="height: 42px;"><i class="fas fa-plus"></i> Nuevo Título</button>
                </div>
            </header>
            <nav class="admin-tabs">
                <?php 
                $count_pub = $pdo->query("SELECT COUNT(*) FROM content WHERE publication_status = 'published'")->fetchColumn();
                $count_draft = $pdo->query("SELECT COUNT(*) FROM content WHERE publication_status = 'draft'")->fetchColumn();
                ?>
                <a href="?tab=published" class="admin-tab-btn <?php echo $current_tab === 'published' ? 'active' : ''; ?>" style="text-decoration: none;">
                    Publicados <span><?php echo $count_pub; ?></span>
                </a>
                <a href="?tab=draft" class="admin-tab-btn <?php echo $current_tab === 'draft' ? 'active' : ''; ?>" style="text-decoration: none;">
                    Borradores <span><?php echo $count_draft; ?></span>
                </a>
            </nav>
            <?php if($message): 
                $alert_type = (strpos($message, 'Error') !== false || strpos($message, 'inválido') !== false) ? 'error' : 'success';
                $alert_icon = ($alert_type === 'error') ? 'fa-exclamation-circle' : 'fa-check-circle';
            ?>
                <div class="admin-alert admin-alert-<?php echo $alert_type; ?>">
                    <i class="fas <?php echo $alert_icon; ?>"></i>
                    <div class="admin-alert-content"><?php echo $message; ?></div>
                </div>
            <?php endif; ?>
            <div class="admin-table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th style="width:55px;">ID</th>
                            <th>Título (Episodios)</th>
                            <th style="width:90px;">Tipo</th>
                            <th style="width:120px;">Estado</th>
                            <th style="width:175px; text-align:right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="content-table-body">
                        <?php if(empty($contents)): ?>
                            <tr><td colspan="5" style="padding: 3rem; text-align: center; color: var(--admin-text-muted);">No hay contenido en esta sección.</td></tr>
                        <?php endif; ?>
                        <?php foreach($contents as $c): 
                            $epCountStmt = $pdo->prepare("SELECT COUNT(*) FROM episodes WHERE content_id = ?");
                            $epCountStmt->execute([$c['id']]);
                            $current_episodes = $epCountStmt->fetchColumn();
                            $total_episodes = ($c['total_episodes'] > 0) ? $c['total_episodes'] : '?';
                        ?>
                        <tr id="row-<?php echo $c['id']; ?>">
                            <td><span style="color: var(--admin-text-muted); font-family: monospace;">#<?php echo $c['id']; ?></span></td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <img src="<?php echo $c['poster']; ?>" style="width: 35px; height: 50px; border-radius: 4px; object-fit: cover;" onerror="this.src='https://placehold.co/35x50'">
                                    <div>
                                        <strong style="display: block; font-size: 0.95rem; margin-bottom: 2px;" class="row-title"><?php echo htmlspecialchars($c['title']); ?></strong>
                                        <span style="font-size: 0.75rem; color: var(--admin-text-muted); font-family: monospace;">Episodios: <?php echo $current_episodes; ?> / <?php echo $total_episodes; ?></span>
                                    </div>
                                </div>
                            </td>
                            <td><span class="type-badge"><?php echo $c['type']; ?></span></td>
                            <td><span class="type-badge <?php echo $c['status'] == 'ongoing' ? 'status-ongoing' : ($c['status'] == 'finished' ? 'status-finished' : ''); ?>">
                                <?php $map = ['ongoing' => 'En emisión', 'finished' => 'Finalizado', 'upcoming' => 'Próximamente']; echo $map[$c['status']] ?? ucfirst($c['status']); ?>
                            </span></td>

                            <td style="text-align: right;">
                                <div style="display: flex; gap: 8px; justify-content: flex-end;">
                                    <?php if($c['publication_status'] === 'draft'): ?>
                                        <button type="button" class="btn-admin btn-icon btn-publish" title="Publicar" onclick="contentAction('publish', <?php echo $c['id']; ?>, '<?php echo addslashes($c['title']); ?>')"><i class="fas fa-rocket"></i></button>
                                        <button type="button" class="btn-admin btn-admin-secondary btn-icon btn-admin-danger" title="Eliminar Permanentemente" onclick="contentAction('delete', <?php echo $c['id']; ?>, '<?php echo addslashes($c['title']); ?>')"><i class="fas fa-trash-alt"></i></button>
                                    <?php else: ?>
                                        <button type="button" class="btn-admin btn-icon btn-unpublish" title="Ocultar" onclick="contentAction('unpublish', <?php echo $c['id']; ?>, '<?php echo addslashes($c['title']); ?>')"><i class="fas fa-eye-slash"></i></button>
                                    <?php endif; ?>
                                    <a href="manage_episodes.php?content_id=<?php echo $c['id']; ?>" class="btn-admin btn-icon btn-episodes" title="Episodios"><i class="fas fa-list"></i></a>
                                    <a href="javascript:void(0)" onclick='openModal("edit", <?php echo htmlspecialchars(json_encode($c), ENT_QUOTES, "UTF-8"); ?>)' class="btn-admin btn-icon btn-edit" title="Editar"><i class="fas fa-pen"></i></a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Progressive Content Modal -->
    <div id="content-modal" class="admin-overlay" style="display:none">
        <div class="admin-modal admin-modal-wide">
            <div class="modal-stepper-header">
                <div><h2 id="modal-title">Añadir Nuevo Título</h2><div class="stepper-progress"><div class="step-indicator active" id="dot-1"></div><div class="step-indicator" id="dot-2"></div><div class="step-indicator" id="dot-3"></div><div class="step-indicator" id="dot-4"></div><div class="step-indicator" id="dot-5"></div></div></div>
                <button type="button" class="btn-admin btn-icon" onclick="toggleModal('content-modal')"><i class="fas fa-times"></i></button>
            </div>
            <form method="POST" id="content-form" class="stepper-body">
                <input type="hidden" name="action" id="form-action" value="add"><input type="hidden" name="id" id="content-id"><input type="hidden" name="category" id="f-category">
                
                <div class="step-page active" id="step-1">
                    <div class="form-section-title">Paso 1: Identificación Básica</div>

                    <!-- MAL Autofill Block -->
                    <div id="mal-autofill-block" style="background: rgba(0,255,213,0.05); border: 1px solid rgba(0,255,213,0.25); border-radius: 12px; padding: 16px 18px; margin-bottom: 20px;">
                        <label style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; color: var(--admin-accent); font-weight: 700; display: block; margin-bottom: 8px;">
                            <i class="fas fa-magic" style="margin-right:6px;"></i> Autocompletar desde MyAnimeList
                        </label>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <input type="text" id="mal-url-input" class="admin-input" style="flex: 1;" placeholder="Pega la URL o el ID de MAL — Ej: https://myanimelist.net/anime/5114">
                            <button type="button" onclick="fillFromMAL()" id="btn-mal-fill"
                                style="background:#00ffd5; color:#000; font-weight:800; border:none; padding: 10px 18px; border-radius:10px; cursor:pointer; white-space:nowrap; transition: opacity 0.2s; flex-shrink:0;">
                                <i class="fas fa-bolt"></i> Autocompletar
                            </button>
                        </div>
                        <div id="mal-status-msg" style="font-size:0.8rem; margin-top:8px; display:none;"></div>
                    </div>

                    <!-- Sync button (only shown in edit mode) -->
                    <div id="mal-sync-block" style="display:none; background: rgba(255,165,0,0.07); border: 1px solid rgba(255,165,0,0.25); border-radius: 12px; padding: 14px 18px; margin-bottom: 20px;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 15px;">
                            <div style="flex: 1; min-width: 250px;">
                                <span style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; color: #ffa500; font-weight: 700;">
                                    <i class="fas fa-sync-alt" style="margin-right:6px;"></i> Sincronización Selectiva
                                </span>
                                <p style="margin: 4px 0 8px; font-size: 0.78rem; color: var(--admin-text-muted);">Si no está vinculado, pega el enlace de MAL aquí para corregir y sincronizar episodios, estado, etc.</p>
                                <input type="text" id="mal-sync-input" class="admin-input" style="height: 38px; font-size: 0.85rem;" placeholder="Ej: https://myanimelist.net/anime/5114">
                            </div>
                            <button type="button" onclick="syncFromMAL()" id="btn-mal-sync"
                                style="background: rgba(255,165,0,0.2); color: #ffa500; border: 1px solid rgba(255,165,0,0.4); font-weight:700; padding: 0 16px; border-radius:10px; cursor:pointer; white-space:nowrap; transition: all 0.2s; flex-shrink:0; height: 38px;">
                                <i class="fas fa-sync-alt"></i> Sincronizar
                            </button>
                        </div>
                    </div>

                    <div class="admin-form-group"><label>Nombre Oficial del Título* (Requerido)</label><input type="text" name="title" id="f-title" class="admin-input" placeholder="Ej: Shingeki no Kyojin" required oninput="validateProgress()"></div>
                    <div class="admin-form-group"><label>Título Alternativo (Inglés / Romaji)</label><input type="text" name="alternative_title" id="f-alt-title" class="admin-input" placeholder="Ej: Attack on Titan (Opcional)"></div>
                    <div class="admin-form-group"><label>Formato de la Obra</label><select name="type" id="f-type" class="admin-input"><option value="anime">Serie de Anime</option><option value="movie">Película (Movie)</option></select></div>
                    <!-- Hidden MAL ID stored for sync -->
                    <input type="hidden" id="f-mal-id" name="mal_id" value="">
                </div>

                <div class="step-page" id="step-2">
                    <div class="form-section-title">Paso 2: Clasificación y Fechas</div>
                    <div class="admin-form-group"><label>Estado Actual de Emisión</label><select name="status" id="f-status" class="admin-input"><option value="ongoing">En Emisión (Periódico)</option><option value="finished">Finalizado (Completado)</option><option value="upcoming">Próximamente (Por estrenar)</option></select></div>
                    <div class="admin-form-grid">
                        <div class="admin-form-group"><label>Año de Salida</label><input type="number" name="release_year" id="f-year" class="admin-input" placeholder="Ej: 2024" value="<?php echo date('Y'); ?>"></div>
                        <div class="admin-form-group"><label>Temporada (Japón)</label><select name="season" id="f-season" class="admin-input"><option value="Winter">Invierno (Enero - Marzo)</option><option value="Spring">Primavera (Abril - Junio)</option><option value="Summer">Verano (Julio - Sept.</option><option value="Fall">Otoño (Octubre - Dic.</option></select></div>
                    </div>
                    <div class="form-section-title" style="margin-top: 1.5rem; font-size: 0.7rem;">Selecciona los Géneros Principales</div>
                    <div class="modal-genre-grid" id="genre-selector">
                        <?php 
                        $all_genres = [
                            // Core
                            'Acción','Aventura','Comedia','Drama','Fantasía','Romance',
                            'Ciencia Ficción','Terror','Suspenso','Misterio',
                            // Tone & Setting
                            'Sobrenatural','Psicológico','Histórico','Militar',
                            'Mecha','Deportes','Artes Marciales','Magia',
                            // Life & Social
                            'Recuentos de la vida','Escolar','Isekai','Harem',
                            'Ecchi','Música','Juegos','Parodia',
                            // Demographics
                            'Shonen','Shojo','Seinen','Josei',
                            // Extra
                            'Gore','Vampiros','Idols','Carreras'
                        ];
                        foreach($all_genres as $g): ?>
                            <div class="modal-genre-pill" onclick="toggleGenre(this, '<?php echo $g; ?>')"><?php echo $g; ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="step-page" id="step-3">
                    <div class="form-section-title">Paso 3: Recursos Visuales (Multimedia)</div>
                    <div style="display: flex; gap: 20px; flex-wrap: wrap;">
                        <div style="flex: 1; min-width: 320px;">
                            <div class="admin-form-group" style="margin-bottom: 22px;">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                                    <label style="margin-bottom:0; flex:1;">URL del Poster* (Obligatorio)</label>
                                    <span onclick="openAdminGuide('media_help')" style="color:#000; background:#00ffd5; padding:4px 10px; border-radius:12px; cursor:pointer; font-size:0.7rem; font-weight:700; text-transform:none; letter-spacing:0; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'"><i class="fas fa-question-circle"></i> Guía Completa</span>
                                </div>
                                <input type="text" name="poster" id="f-poster" class="admin-input" placeholder="Ej: https://img.zylosx.com/portada.webp" required oninput="updatePreviews(); validateProgress()">
                            </div>
                            <div class="admin-form-group" style="margin-bottom: 22px;">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                                    <label style="margin-bottom:0; flex:1;">URL del Banner (Fondo)</label>
                                    <span onclick="openAdminGuide('media_help')" style="color:#000; background:#00ffd5; padding:4px 10px; border-radius:12px; cursor:pointer; font-size:0.7rem; font-weight:700; text-transform:none; letter-spacing:0; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'"><i class="fas fa-lightbulb"></i> Consejo / Guía</span>
                                </div>
                                <input type="text" name="banner" id="f-banner" class="admin-input" placeholder="Ej: https://img.zylosx.com/banner.webp (Opcional)" oninput="updatePreviews()">
                            </div>
                            <div class="admin-form-group">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                                    <label style="margin-bottom:0; flex:1;">Tráiler (Video MP4 / WebM)</label>
                                    <span onclick="openAdminGuide('media_help')" style="color:#000; background:#00ffd5; padding:4px 10px; border-radius:12px; cursor:pointer; font-size:0.7rem; font-weight:700; text-transform:none; letter-spacing:0; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'"><i class="fas fa-question-circle"></i> Guía Completa</span>
                                </div>
                                <input type="text" name="trailer_url" id="f-trailer" class="admin-input" placeholder="Ej: https://v.animethemes.moe/xxxxx.webm" oninput="updatePreviews()">
                            </div>
                        </div>
                        <div style="flex: 1; min-width: 320px; display: flex; flex-direction: column; gap: 15px; padding: 15px; background: rgba(255,255,255,0.02); border-radius: 12px; border: 1px dashed rgba(255,255,255,0.05);">
                            <div style="display: flex; gap: 15px;">
                                <div style="display: flex; flex-direction: column; gap: 8px;">
                                    <div style="width: 140px; height: 210px; background: rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; display: flex; align-items: center; justify-content: center; overflow: hidden; position: relative;">
                                        <span style="color: var(--admin-text-muted); font-size: 0.65rem; position: absolute; z-index: 1;">Poster</span>
                                        <img id="preview-poster" src="" style="display: block; max-width: 100%; height: 100%; object-fit: cover; position: relative; z-index: 2;" onerror="this.style.display='none'">
                                    </div>
                                </div>
                                <div style="flex: 1; display: flex; flex-direction: column; gap: 8px;">
                                    <div style="flex: 1; height: 210px; background: rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; display: flex; align-items: center; justify-content: center; overflow: hidden; position: relative;">
                                        <span style="color: var(--admin-text-muted); font-size: 0.8rem; position: absolute; z-index: 1;">Banner</span>
                                        <img id="preview-banner" src="" style="display: block; max-width: 100%; height: 100%; object-fit: cover; position: relative; z-index: 2;" onerror="this.style.display='none'">
                                    </div>
                                </div>
                            </div>
                            <div style="width: 100%; height: 170px; background: rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; display: flex; align-items: center; justify-content: center; overflow: hidden; position: relative;">
                                <span style="color: var(--admin-text-muted); font-size: 0.8rem; position: absolute; z-index: 1;">Previsualización de Tráiler / Video</span>
                                <video id="preview-trailer-vid" controls style="width: 100%; height: 100%; display: none; position: relative; z-index: 2; object-fit: cover; background:#000;"></video>
                                <iframe id="preview-trailer-yt" style="width: 100%; height: 100%; display: none; position: relative; z-index: 2; border: none;" allowfullscreen></iframe>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="step-page" id="step-4">
                    <div class="form-section-title">Paso 4: Detalles de Producción</div>
                    <div class="admin-form-grid">
                        <div class="admin-form-group"><label>Estudio / Director Ejecutivo</label><input type="text" name="director" id="f-director" class="admin-input" placeholder="Ej: MAPPA, Ufotable, Bones..."></div>
                        <div class="admin-form-group"><label>Cantidad de Episodios Previstos</label><input type="number" name="total_episodes" id="f-total-ep" class="admin-input" placeholder="Ej: 12 (Escribe 0 si no se conoce)" value="0"></div>
                    </div>
                    <div class="admin-form-grid">
                        <div class="admin-form-group"><label>Día Semanal de Estreno</label><select name="broadcast_day" id="f-broadcast-day" class="admin-input"><option value="">Terminado / Ninguno</option><option value="Lunes">Todos los Lunes</option><option value="Martes">Todos los Martes</option><option value="Miércoles">Todos los Miércoles</option><option value="Jueves">Todos los Jueves</option><option value="Viernes">Todos los Viernes</option><option value="Sábado">Todos los Sábados</option><option value="Domingo">Todos los Domingos</option></select></div>
                        <div class="admin-form-group"><label>Hora Habitual (Sitio Local)</label>
                            <div style="display:flex; gap:5px;">
                                <input type="text" name="broadcast_time_val" id="f-broadcast-time" class="admin-input" placeholder="05:30" style="flex:2;">
                                <select name="broadcast_time_ampm" id="f-broadcast-ampm" class="admin-input" style="flex:1;"><option value="AM">AM</option><option value="PM">PM</option></select>
                            </div>
                        </div>
                    </div>
                    <div class="admin-form-grid">
                        <div class="admin-form-group"><label>Calificación M.A.L (Opcional)</label><input type="text" name="mal_rating" id="f-mal" class="admin-input" placeholder="Ej: 8.50"></div>
                        <div class="admin-form-group"><label>Duración por Episodio (Mins)</label><input type="text" name="duration" id="f-duration" class="admin-input" placeholder="Ej: 24"></div>
                    </div>
                    <div class="admin-form-group">
                        <label>Sinopsis o Resumen Textual</label>
                        <textarea name="description" id="f-desc" class="admin-input" rows="4" placeholder="Ej: En un mundo donde la humanidad está al borde de la extinción y los titanes han conquistado..."></textarea>
                        <p id="desc-lang-hint" style="display:none; margin: 6px 0 0; font-size: 0.78rem; color: #ffa500;">
                            <i class="fas fa-language"></i> La sinopsis fue importada en <strong>inglés</strong> desde MAL. Tradúcela o adáptala antes de guardar.
                        </p>
                    </div>
                </div>

                <div class="step-page" id="step-5">
                    <div class="form-section-title">Paso 5: Revisión de la Obra</div>
                    <div id="content-review-summary" style="background: rgba(0, 255, 213, 0.05); padding: 25px; border-radius: 12px; border: 1px solid rgba(0, 255, 213, 0.2); margin-bottom: 20px;">
                        <p style="color: var(--admin-text-muted); text-align: center;">Revisa minuciosamente los datos ingresados antes de crear el registro de emisión.</p>
                    </div>
                    <div class="tutorial-hint" style="background: rgba(255, 165, 0, 0.08); border-left: 4px solid #ffa500; font-size: 0.9rem;">
                        <i class="fas fa-exclamation-triangle" style="color: #ffa500; font-size: 1.2rem;"></i>
                        <span style="color:#fff; line-height: 1.4;">Los títulos se guardarán de forma predeterminada como <strong>Borradores Invisibles</strong>. Una vez guardado, el sitio te redirigirá a la cabecera principal donde deberás hacer clic en el botón [Publicar / Cohete] para poner todo el proyecto activo.</span>
                    </div>
                </div>
            </form>
            <div class="step-footer">
                <button type="button" class="btn-admin" id="btn-prev" onclick="changeContentStep(-1)" style="background: rgba(255,255,255,0.05); color: #8b949e; border: 1px solid rgba(255,255,255,0.1);"><i class="fas fa-arrow-left" style="margin-right:8px;"></i> Anterior</button>
                <div style="display: flex; gap: 10px;">
                    <button type="button" class="btn-admin btn-admin-primary" id="btn-next" onclick="changeContentStep(1)">Siguiente <i class="fas fa-arrow-right" style="margin-left:8px;"></i></button>
                    <button type="submit" form="content-form" class="btn-admin" id="btn-save" style="display:none; background: #00ff66; color: #000; font-weight: 800; border: none; box-shadow: 0 0 15px rgba(0, 255, 102, 0.4);"><i class="fas fa-save" style="margin-right:8px;"></i> Guardar Título</button>
                </div>
            </div>
        </div>
    </div>



    <div id="admin-toast" class="admin-toast">
        <i id="toast-icon" class="fas fa-check-circle"></i>
        <span id="toast-message">Cargando...</span>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
    <script>
        let currentContentStep = 1;

        function changeContentStep(n) {
            let next = currentContentStep + n;
            if (next < 1 || next > 5) return;

            if (next === 5) {
                const title = document.getElementById('f-title').value;
                const type = document.getElementById('f-type').value;
                document.getElementById('content-review-summary').innerHTML = `
                    <div style="display: flex; gap: 15px; align-items: center;">
                        <img src="${document.getElementById('f-poster').value}" style="width: 60px; height: 85px; border-radius: 8px; object-fit: cover;">
                        <div>
                            <strong style="display: block; font-size: 1.1rem; color: #fff;">${title}</strong>
                            <span class="type-badge" style="margin-top: 5px;">${type}</span>
                        </div>
                    </div>
                `;
            }

            document.querySelectorAll('.step-page').forEach(p => p.classList.remove('active'));
            document.querySelectorAll('.step-indicator').forEach(d => d.classList.remove('active'));
            
            currentContentStep = next;
            document.getElementById('step-' + currentContentStep).classList.add('active');
            for(let i=1; i<=currentContentStep; i++) {
                document.getElementById('dot-' + i).classList.add('active');
            }

            document.getElementById('btn-prev').style.visibility = (currentContentStep === 1) ? 'hidden' : 'visible';
            document.getElementById('btn-next').style.display = (currentContentStep === 5) ? 'none' : 'block';
            document.getElementById('btn-save').style.display = (currentContentStep === 5) ? 'block' : 'none';

            // Fix: Re-init cropper when Step 3 becomes visible with a micro-delay for layout settling
            if (currentContentStep === 3) {
                setTimeout(() => {
                    updatePreviews();
                }, 100);
            }

            validateProgress();
        }

        function validateProgress() {
            let isValid = false;
            const title = document.getElementById('f-title').value.trim();
            const poster = document.getElementById('f-poster').value.trim();

            if (currentContentStep === 1) isValid = title.length > 0;
            else if (currentContentStep === 2) isValid = true;
            else if (currentContentStep === 3) isValid = poster.length > 10;
            else if (currentContentStep === 4) isValid = true;
            else if (currentContentStep === 5) isValid = true;

            document.getElementById('btn-next').disabled = !isValid;
            document.getElementById('btn-save').disabled = !isValid;
        }

        function toggleOverlay(id) {
            const e = document.getElementById(id);
            e.style.display = (e.style.display === 'flex') ? 'none' : 'flex';
        }

        function toggleModal(id) {
            const m = document.getElementById(id);
            const isOpening = m.style.display !== 'flex';
            m.style.display = isOpening ? 'flex' : 'none';
            
            if (isOpening) {
                currentContentStep = 1;
                changeContentStep(0);
            }
        }

        function openModal(mode, data = null) {
            const f = document.getElementById('content-form');
            f.reset();
            // Show appropriate MAL block
            document.getElementById('mal-autofill-block').style.display = (mode === 'add') ? 'block' : 'none';
            document.getElementById('mal-sync-block').style.display = (mode === 'edit') ? 'block' : 'none';
            document.getElementById('mal-status-msg').style.display = 'none';
            document.getElementById('mal-url-input').value = '';

            if (mode === 'edit' && data) {
                document.getElementById('modal-title').innerText = 'Editar Título';
                document.getElementById('form-action').value = 'edit';
                document.getElementById('content-id').value = data.id;
                document.getElementById('f-mal-id').value = data.mal_id || '';
                document.getElementById('mal-sync-input').value = data.mal_id || ''; // Autofill the sync box
                document.getElementById('f-title').value = data.title;
                document.getElementById('f-alt-title').value = data.alternative_title || '';
                document.getElementById('f-type').value = data.type;
                document.getElementById('f-status').value = data.status;
                document.getElementById('f-year').value = data.release_year;
                document.getElementById('f-season').value = data.season || 'Winter';
                document.getElementById('f-poster').value = data.poster;
                document.getElementById('f-banner').value = data.banner || '';
                document.getElementById('f-trailer').value = data.trailer_url || '';
                document.getElementById('f-mal').value = data.mal_rating || '';
                document.getElementById('f-duration').value = data.duration || '';
                document.getElementById('f-desc').value = data.description || '';
                document.getElementById('f-director').value = data.director || '';
                document.getElementById('f-total-ep').value = data.total_episodes || 0;
                document.getElementById('f-broadcast-day').value = data.broadcast_day || '';
                if (data.broadcast_time) {
                    const parts = data.broadcast_time.split(':');
                    if(parts.length >= 2) {
                        let h = parseInt(parts[0]);
                        const ampm = h >= 12 ? 'PM' : 'AM';
                        h = h % 12; if(h === 0) h = 12;
                        document.getElementById('f-broadcast-time').value = h.toString().padStart(2,'0') + ':' + parts[1];
                        document.getElementById('f-broadcast-ampm').value = ampm;
                    }
                } else {
                    document.getElementById('f-broadcast-time').value = '';
                    document.getElementById('f-broadcast-ampm').value = 'AM';
                }
                document.getElementById('f-category').value = data.category || '';
                const selectedGenres = (data.category || '').split(',').map(s => s.trim());
                document.querySelectorAll('.modal-genre-pill').forEach(pill => {
                    pill.classList.toggle('active', selectedGenres.includes(pill.innerText.trim()));
                });
            } else {
                document.getElementById('modal-title').innerText = 'Nuevo Título (Guardar como Borrador)';
                document.getElementById('form-action').value = 'add';
                document.getElementById('f-mal-id').value = '';
                document.getElementById('f-category').value = '';
                document.querySelectorAll('.modal-genre-pill').forEach(pill => pill.classList.remove('active'));
            }
            updatePreviews();
            toggleModal('content-modal');
        }

        // ── Fill ALL fields from MAL (used on new titles) ──────────────────
        async function fillFromMAL() {
            const input = document.getElementById('mal-url-input').value.trim();
            if (!input) { malMsg('Pega una URL o ID de MAL primero.', 'warn'); return; }
            const btn = document.getElementById('btn-mal-fill');
            btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Consultando MAL...';
            malMsg('', 'hide');
            try {
                const res = await fetch(`ajax/fetch_mal.php?mal=${encodeURIComponent(input)}`);
                const d = await res.json();
                if (!d.success) { malMsg(d.message, 'error'); return; }
                applyMALData(d, 'full');
                malMsg(`✅ ¡Completado! Datos de <strong>${d.title}</strong> cargados. Revisa y ajusta la sinópsis antes de guardar.`, 'success');
            } catch(e) {
                malMsg('Error de conexión al intentar contactar MAL.', 'error');
            } finally {
                btn.disabled = false; btn.innerHTML = '<i class="fas fa-bolt"></i> Autocompletar';
            }
        }

        // ── Sync ONLY static fields (used on edit mode) ────────────────────
        async function syncFromMAL() {
            const malInput = document.getElementById('mal-sync-input')?.value.trim();
            if (!malInput) { showToast('Introduce una URL o ID de MAL primero.', 'error'); return; }
            const btn = document.getElementById('btn-mal-sync');
            btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sincronizando...';
            try {
                const res = await fetch(`ajax/fetch_mal.php?mal=${encodeURIComponent(malInput)}`);
                const d = await res.json();
                if (!d.success) { showToast(d.message, 'error'); return; }
                applyMALData(d, 'sync'); // sync = overwrite all except synopsis
                showToast(`Sincronizado con MAL: todos los datos autocorregidos (sinopsis respetada).`);
            } catch(e) {
                console.error("SYNC_ERROR:", e);
                alert("Error de JS o Red: " + e.message);
                showToast('Error al conectar con MAL.', 'error');
            } finally {
                btn.disabled = false; btn.innerHTML = '<i class="fas fa-sync-alt"></i> Sincronizar';
            }
        }

        // ── Shared applier: 'full' fills everything, 'sync' skips synopsis ─
        function applyMALData(d, mode) {
            document.getElementById('f-mal-id').value = d.mal_id;
            document.getElementById('f-poster').value = d.poster;
            document.getElementById('f-total-ep').value = d.total_episodes;
            document.getElementById('f-mal').value = d.score;
            document.getElementById('f-status').value = d.status;
            document.getElementById('f-duration').value = d.duration;

            // Update all fields always so old data gets corrected
            document.getElementById('f-title').value = d.title;
            document.getElementById('f-alt-title').value = d.title_english || '';
            document.getElementById('f-type').value = d.type;
            document.getElementById('f-year').value = d.year;
            document.getElementById('f-season').value = d.season;
            document.getElementById('f-director').value = d.studio;
            document.getElementById('f-broadcast-day').value = d.broadcast_day;
            document.getElementById('f-broadcast-time').value = d.broadcast_time;
            
            // Only overwrite synopsis if it's a completely new add (full)
            if (mode === 'full') {
                document.getElementById('f-desc').value = d.synopsis;
                document.getElementById('desc-lang-hint').style.display = d.synopsis ? 'block' : 'none';
            }

            // Activate genre pills ALWAYS
            const genres = d.genres || [];
            document.querySelectorAll('.modal-genre-pill').forEach(pill => {
                pill.classList.toggle('active', genres.includes(pill.innerText.trim()));
            });
            document.getElementById('f-category').value = genres.join(', ');
            validateProgress();
            updatePreviews();
        }

        function malMsg(msg, type) {
            const el = document.getElementById('mal-status-msg');
            if (type === 'hide' || !msg) { el.style.display = 'none'; return; }
            const colors = { success: '#00ff66', error: '#ff4444', warn: '#ffa500' };
            el.style.display = 'block';
            el.style.color = colors[type] || '#fff';
            el.innerHTML = msg;
        }

        function updatePreviews() {
            const p = document.getElementById('f-poster').value.trim();
            let b = document.getElementById('f-banner').value.trim();
            const t = document.getElementById('f-trailer').value.trim();
            
            // Visual fallback for banner if empty
            if(!b && p) {
                b = p;
            }
            
            // Fix relative paths dynamically AND route restrictive CORS domains through proxy
            function processImgUrl(url) {
                if (!url) return '';
                if (url.startsWith('uploads/')) return '../' + url;
                if (url.startsWith('data:')) return url;
                if (url.match(/myanimelist\.net|cdn\.myanimelist|doodcdn|thumbcdn|playmogo|mogoer/i) && !url.includes('proxy_img.php')) {
                    return 'ajax/proxy_img.php?url=' + encodeURIComponent(url);
                }
                return url;
            }

            const cleanP = processImgUrl(p);
            const cleanB = processImgUrl(b);

            const pImg = document.getElementById('preview-poster');
            const bImg = document.getElementById('preview-banner');

            // Handle Poster Preview (No Cropper)
            if (p) { 
                pImg.src = cleanP; 
                pImg.style.display = 'block'; 
            } else { 
                pImg.style.display = 'none'; pImg.src = ''; 
            }
            
            // Handle Banner Preview (No Cropper)
            if (b) { 
                bImg.src = cleanB; 
                bImg.style.display = 'block';
            } else { 
                bImg.style.display = 'none'; bImg.src = ''; 
            }
            
            const tVid = document.getElementById('preview-trailer-vid');
            const tYt = document.getElementById('preview-trailer-yt');
            
            tVid.style.display = 'none';
            tYt.style.display = 'none';
            tVid.src = '';
            tYt.src = '';
            
            if (t) {
                if (t.includes('youtube.com/') || t.includes('youtu.be/')) {
                    tYt.src = t;
                    tYt.style.display = 'block';
                } else {
                    tVid.src = t;
                    tVid.style.display = 'block';
                }
            }
        }

        function toggleGenre(pill, genre) {
            pill.classList.toggle('active');
            const activeGenres = Array.from(document.querySelectorAll('.modal-genre-pill.active')).map(p => p.innerText);
            document.getElementById('f-category').value = activeGenres.join(', ');
        }

        function contentAction(action, id, title) {
            const configs = {
                publish: {
                    title: '\u00bfPublicar T\u00edtulo?',
                    text: `Esta acci\u00f3n har\u00e1 que <strong class="confirm-anime-name">"${title}"</strong> sea visible para todos los usuarios.`,
                    icon: 'fa-rocket',
                    typeClass: 'confirm-icon-publish',
                    confirmText: 'Confirmar Publicaci\u00f3n',
                    btnClass: 'btn-admin-primary'
                },
                unpublish: {
                    title: '\u00bfOcultar T\u00edtulo?',
                    text: `<strong class="confirm-anime-name">"${title}"</strong> se mover\u00e1 a <strong>Borradores</strong> y dejar\u00e1 de ser visible para los usuarios.`,
                    icon: 'fa-eye-slash',
                    typeClass: 'confirm-icon-unpublish',
                    confirmText: 'Mover a Borradores',
                    btnClass: 'btn-admin-secondary',
                    btnStyle: 'background:#ffa500;color:#000;'
                },
                delete: {
                    title: '\u00bfEliminar Permanentemente?',
                    text: `\u00bfEliminar <strong class="confirm-anime-name">"${title}"</strong> para siempre?<br><strong style="color:#ff4444">Esta acci\u00f3n NO se puede deshacer.</strong>`,
                    icon: 'fa-trash-alt',
                    typeClass: 'confirm-icon-delete',
                    confirmText: 'Eliminar para Siempre',
                    btnClass: 'btn-admin-danger'
                }
            };

            const cfg = configs[action];
            if (!cfg) return;

            showConfirmModal({
                ...cfg,
                onConfirm: () => {
                    const endpoint = (action === 'delete') ? 'ajax/delete_content.php' : 'ajax/toggle_publication.php';
                    const formData = new FormData();
                    formData.append('id', id);
                    formData.append('action', action);

                    fetch(endpoint, { method: 'POST', body: formData })
                        .then(r => r.json())
                        .then(data => {
                            if (data.success) {
                                const msgs = { publish: 'T\u00edtulo publicado con \u00e9xito', unpublish: 'T\u00edtulo movido a borradores', delete: 'T\u00edtulo eliminado permanentemente' };
                                showToast(msgs[action] || 'Hecho');
                                setTimeout(() => location.reload(), 1000);
                            } else {
                                showToast(data.message || 'Error al procesar', 'error');
                            }
                        })
                        .catch(() => showToast('Error de conexi\u00f3n', 'error'));
                }
            });
        }

        function applyAdminFilters() {
            const search = document.getElementById('admin-search-input').value;
            const tab = document.getElementById('current-tab-input').value;
            const season = document.getElementById('adv-filter-season')?.value || '';
            const type = document.getElementById('adv-filter-type')?.value || '';
            const status = document.getElementById('adv-filter-status')?.value || '';
            
            fetch(`ajax/search_content.php?search=${encodeURIComponent(search)}&publication_status=${tab}&season=${encodeURIComponent(season)}&type=${encodeURIComponent(type)}&status=${encodeURIComponent(status)}`)
                .then(r => r.text())
                .then(html => {
                    document.getElementById('content-table-body').innerHTML = html;
                });
        }



    </script>
    <?php include 'includes/modals.php'; ?>
</body>
</html>