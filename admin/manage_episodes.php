<?php
// admin/manage_episodes.php
require_once '../config/db.php';
require_once '../includes/auth.php';
requireStaff();

$content_id = $_GET['content_id'] ?? null;
if (!$content_id) {
    header("Location: manage_content.php");
    exit;
}

// Fetch content info
$stmt = $pdo->prepare("SELECT title, mal_id FROM content WHERE id = ?");
$stmt->execute([$content_id]);
$content = $stmt->fetch();
if (!$content) {
    header("Location: manage_content.php");
    exit;
}

$message = '';

// Handle Delete
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM episodes WHERE id = ? AND content_id = ?")
        ->execute([$del_id, $content_id]);
    $message = "Episodio eliminado con éxito.";
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // Process potential Base64 WebP canvas crop
    require_once 'ajax/process_base64.php';
    $_POST['thumbnail'] = processBase64Upload($_POST['thumbnail'], 'uploads/episodes', 'thumb_');
    
    $pdo->beginTransaction();
    try {
        if ($_POST['action'] === 'add') {
            $stmt = $pdo->prepare("INSERT INTO episodes (content_id, number, title, thumbnail) VALUES (?, ?, ?, ?)");
            $stmt->execute([
                $content_id,
                $_POST['number'],
                $_POST['title'],
                $_POST['thumbnail']
            ]);
            $episode_id = $pdo->lastInsertId();
        } elseif ($_POST['action'] === 'edit') {
            $episode_id = (int)$_POST['id'];
            $stmt = $pdo->prepare("UPDATE episodes SET number=?, title=?, thumbnail=? WHERE id=?");
            $stmt->execute([
                $_POST['number'],
                $_POST['title'],
                $_POST['thumbnail'],
                $episode_id
            ]);
            // Clear existing links to sync new ones
            $pdo->prepare("DELETE FROM episode_links WHERE episode_id = ?")->execute([$episode_id]);
        }

        // Save new links
        if (isset($_POST['server']) && is_array($_POST['server'])) {
            $ins_link = $pdo->prepare("INSERT INTO episode_links (episode_id, server, language, url) VALUES (?, ?, ?, ?)");
            foreach ($_POST['server'] as $index => $server) {
                if (!empty($_POST['url'][$index])) {
                    $ins_link->execute([
                        $episode_id,
                        $server,
                        $_POST['language'][$index],
                        $_POST['url'][$index]
                    ]);
                }
            }
        }
        
        $pdo->commit();
        $message = ($_POST['action'] === 'add') ? "Episodio añadido con éxito." : "Episodio actualizado con éxito.";
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "Error: " . $e->getMessage();
    }
}

// Fetch episodes with their links
$search = $_GET['search'] ?? '';
$query = "SELECT * FROM episodes WHERE content_id = ?";
$params = [$content_id];
if ($search) {
    $query .= " AND (title LIKE ? OR number LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$query .= " ORDER BY number ASC";
$episodes = $pdo->prepare($query);
$episodes->execute($params);
$episodesList = $episodes->fetchAll();

// Fetch links for all episodes in a single query (avoids N+1)
if (!empty($episodesList)) {
    $ep_ids = array_column($episodesList, 'id');
    $placeholders = implode(',', array_fill(0, count($ep_ids), '?'));
    $l_stmt = $pdo->prepare("SELECT episode_id, server, language, url FROM episode_links WHERE episode_id IN ($placeholders)");
    $l_stmt->execute($ep_ids);
    $links_by_ep = [];
    foreach ($l_stmt->fetchAll() as $link) {
        $links_by_ep[$link['episode_id']][] = $link;
    }
    foreach ($episodesList as &$e) {
        $e['options'] = $links_by_ep[$e['id']] ?? [];
    }
    unset($e);
} else {
    // No episodes - nothing to fetch
}

// Fetch active video servers for the modal
$video_servers = $pdo->query("SELECT * FROM video_servers WHERE is_active = 1 ORDER BY name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <title>Gestionar Episodios - ZylosX Admin</title>
    <link rel="icon" type="image/png" href="../logos/Icono.avif?v=1.3">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css">
    <style>
        /* --- Progressive Stepper Styles --- */
        .admin-modal {
            overflow: hidden;
            display: flex;
            flex-direction: column;
            padding: 0 !important;
            max-height: 90vh;
        }

        .modal-stepper-header {
            background: rgba(0, 0, 0, 0.2);
            padding: 20px;
            border-bottom: 1px solid var(--admin-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .stepper-progress {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }

        .step-indicator {
            height: 4px;
            flex: 1;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 2px;
            position: relative;
            overflow: hidden;
        }

        .step-indicator.active::after {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 100%;
            background: var(--admin-accent);
            box-shadow: 0 0 10px var(--admin-accent);
        }

        .stepper-body {
            position: relative;
            flex: 1;
            overflow-y: auto;
            padding: 30px;
            scroll-behavior: smooth;
        }

        .step-page {
            display: none;
            animation: slideIn 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .step-page.active {
            display: block;
        }

        @keyframes slideIn {
            from { transform: translateX(30px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        .step-footer {
            padding: 20px 30px;
            border-top: 1px solid var(--admin-border);
            display: flex;
            justify-content: space-between;
            background: rgba(0, 0, 0, 0.1);
        }

        /* Gaming Aesthetic touches */
        .tutorial-hint {
            font-size: 0.75rem;
            color: var(--admin-text-muted);
            margin-top: 10px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .tutorial-hint i { color: var(--admin-accent); }

        .form-section-title {
            background: linear-gradient(90deg, rgba(0, 255, 213, 0.1) 0%, transparent 100%);
            border-left: 3px solid var(--admin-accent);
            padding: 8px 15px;
            border-bottom: none;
        }

        .thumb-preview-card {
            background: #000;
            border-radius: 12px;
            aspect-ratio: 16/9;
            max-width: 450px;
            margin: 15px auto 0 auto;
            overflow: hidden;
            border: 2px solid var(--admin-border);
            position: relative;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }

        .link-option-card {
            background: rgba(255,255,255,0.02);
            border: 1px solid var(--admin-border);
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            position: relative;
        }

        .thumb-preview-card img {
            display: block;
            max-width: 100%;
        }

        .thumb-preview-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            padding: 15px;
            background: linear-gradient(transparent, rgba(0,0,0,0.8));
            color: #fff;
            font-size: 0.8rem;
        }

        .episode-thumb {
            width: 100px;
            height: 56px;
            object-fit: cover;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.4);
            border: 1.5px solid rgba(255,255,255,0.08);
            transition: transform 0.2s;
        }
        .episode-thumb:hover { transform: scale(1.05); }

        .server-badge {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 0.65rem;
            color: var(--admin-text-muted);
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .lang-latino { color: #5cc2ff; border-color: rgba(92, 194, 255, 0.2); }
        .lang-sub { color: #5cffb0; border-color: rgba(92, 255, 176, 0.2); }
        .lang-castellano { color: #ffca28; border-color: rgba(255, 202, 40, 0.2); }

        /* --- Compact Server Dropdown UI --- */
        .server-chip-group {
            display: inline-flex;
            align-items: center;
            background: rgba(255, 255, 255, 0.03);
            border: 1.5px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 2px 10px;
            cursor: pointer;
            transition: all 0.2s;
            position: relative;
            user-select: none;
            gap: 8px;
            font-size: 0.75rem;
            color: #fff;
            max-width: 180px;
        }

        .server-chip-group:hover {
            background: rgba(255, 255, 255, 0.06);
            border-color: rgba(255, 255, 255, 0.2);
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
        }

        .server-chip-group.active {
            border-color: var(--admin-accent);
            background: rgba(0, 255, 213, 0.1);
            box-shadow: 0 0 15px rgba(0, 255, 213, 0.2);
        }

        /* Essential for table clipping */
        .admin-table-container { 
            overflow: visible !important; 
        }
        
        .admin-table { 
            border-collapse: separate !important; 
            border-spacing: 0;
        }

        .server-popover {
            position: fixed; /* Bypasses all parent clipping */
            display: none;
            z-index: 99999;
            background: #1a1b1f;
            border: 1px solid var(--admin-border);
            border-radius: 12px;
            width: 280px;
            padding: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,1);
            animation: popIn 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            pointer-events: auto;
        }

        .server-chip-group.active .server-popover {
            display: block;
        }

        @keyframes popIn {
            from { transform: scale(0.9); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }

        .server-popover-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px;
            border-radius: 8px;
            background: rgba(255,255,255,0.02);
            margin-bottom: 6px;
            border: 1px solid transparent;
        }

        .server-popover-item:last-child { margin-bottom: 0; }

        .server-popover-item i { width: 16px; text-align: center; font-size: 0.8rem; }
    </style>
</head>
<body class="admin-body">
    
    <?php include 'includes/sidebar.php'; ?>

    <main class="admin-main">
        <div class="admin-content-wrapper">
            <header class="admin-header">
                <div>
                    <a href="manage_content.php" class="back-link">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                        Volver a Contenido
                    </a>
                    <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 5px;">
                        <h1 style="margin: 0;">Episodios: <?php echo htmlspecialchars($content['title']); ?></h1>
                        <button class="admin-guide-trigger" onclick="openAdminGuide('episodes')" title="Guía de sección">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                        </button>
                    </div>
                </div>
                <div style="display: flex; gap: 12px; align-items: center;">
                    <form method="GET" style="display: flex; gap: 8px;">
                        <input type="hidden" name="content_id" value="<?php echo $content_id; ?>">
                        <div class="admin-search-vignette">
                            <i class="fas fa-search search-icon"></i>
                            <input type="text" name="search" id="ep-search" placeholder="Buscar episodio..." value="<?php echo htmlspecialchars($search); ?>" autocomplete="off" oninput="this.form.submit()">
                        </div>
                    </form>
                    <button class="btn-admin btn-admin-primary" onclick="openModal('add')" style="height: 42px;">
                        <i class="fas fa-plus"></i> Nuevo Episodio
                    </button>
                </div>
            </header>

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
                        <th style="width: 110px;">Miniatura</th>
                        <th style="width: 70px;">EP.</th>
                        <th>Título del Episodio</th>
                        <th>Servidores / Versiones</th>
                        <th style="width: 140px; text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody id="episodes-table-body">
                    <?php foreach($episodesList as $e): ?>
                    <tr id="ep-row-<?php echo $e['id']; ?>">
                        <td>
                            <div style="position: relative; width: 100px; height: 56px;">
                                <?php
                                    $tb_raw = $e['thumbnail'] ?? '';
                                    $tb_needs_proxy = $tb_raw && preg_match('/doodcdn|doodstream|thumbcdn|myvidplay|playmogo|mogoer|crop_sprite/i', $tb_raw);
                                    
                                    if ($tb_needs_proxy) {
                                        $tb_src = 'ajax/proxy_img.php?url=' . urlencode($tb_raw);
                                    } elseif (strpos($tb_raw, 'uploads/') === 0) {
                                        $tb_src = '../' . $tb_raw;
                                    } else {
                                        $tb_src = $tb_raw;
                                    }
                                ?>
                                <img src="<?php echo htmlspecialchars($tb_src); ?>" class="episode-thumb" style="object-position: <?php echo htmlspecialchars($e['thumb_position'] ?? '50% 50%'); ?>;" referrerpolicy="no-referrer" onerror="this.src='https://placehold.co/100x56/151521/3d444d?text=N/A'">
                            </div>
                        </td>
                        <td>
                            <span style="font-family: 'JetBrains Mono', monospace; font-weight: 800; color: var(--admin-accent); font-size: 1rem;">
                                #<?php echo $e['number']; ?>
                            </span>
                        </td>
                        <td>
                            <strong style="display: block; font-size: 0.95rem; margin-bottom: 2px;"><?php echo htmlspecialchars($e['title']); ?></strong>
                            <span style="font-size: 0.7rem; color: var(--admin-text-muted); text-transform: uppercase; letter-spacing: 0.5px;">Registrado en el sistema</span>
                        </td>
                        <td>
                            <?php if(empty($e['options'])): ?>
                                <span style="color:#ff4444; font-size: 0.7rem; font-weight: 700; background: rgba(255,68,68,0.05); padding: 4px 10px; border-radius: 20px; border: 1px dashed rgba(255,68,68,0.2);">
                                    <i class="fas fa-exclamation-triangle"></i> Sin enlaces
                                </span>
                            <?php else: 
                                // Group servers to show summary
                                $totalLinks = count($e['options']);
                                $langs = array_unique(array_column($e['options'], 'language'));
                            ?>
                                <div class="server-chip-group" data-ep-id="<?php echo $e['id']; ?>" onclick="toggleServerPopover(this, event)">
                                    <div style="display: flex; gap: 4px; align-items: center;">
                                        <i class="fas fa-layer-group" style="color: var(--admin-accent);"></i>
                                        <span style="font-weight: 700;"><?php echo $totalLinks; ?></span>
                                        <span style="opacity: 0.6;">Servers</span>
                                    </div>
                                    <div style="height: 12px; width: 1px; background: rgba(255,255,255,0.1);"></div>
                                    <div style="font-size: 0.65rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; opacity: 0.8;">
                                        <?php echo implode(', ', $langs); ?>
                                    </div>
                                    <i class="fas fa-chevron-down" style="font-size: 0.6rem; opacity: 0.4;"></i>
                                    
                                    <div class="server-popover" id="popover-ep-<?php echo $e['id']; ?>">
                                        <div style="color: var(--admin-text-muted); font-size: 0.65rem; margin-bottom: 10px; text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 5px;">Lista de Servidores</div>
                                        <div style="max-height: 300px; overflow-y: auto; padding-right: 5px;">
                                            <?php foreach($e['options'] as $link): 
                                                $lcls = 'lang-' . strtolower($link['language']);
                                                $licon = $link['language'] === 'Sub' ? 'fa-closed-captioning' : 'fa-microphone';
                                            ?>
                                                <div class="server-popover-item">
                                                    <i class="fas <?php echo $licon; ?> <?php echo $lcls; ?>"></i>
                                                    <div style="flex: 1;">
                                                        <div style="font-size: 0.8rem; font-weight: 700; color: #fff;"><?php echo htmlspecialchars($link['server']); ?></div>
                                                        <div style="font-size: 0.6rem; opacity: 0.5;"><?php echo htmlspecialchars($link['language']); ?> (Audio)</div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: right;">
                            <div style="display: flex; gap: 8px; justify-content: flex-end;">
                                <button type="button" onclick='openModal("edit", <?php echo htmlspecialchars(json_encode($e), ENT_QUOTES, "UTF-8"); ?>)' class="btn-admin btn-icon btn-edit" title="Editar"><i class="fas fa-pen"></i></button>
                                <button type="button" onclick="confirmDeleteEpisode(<?php echo $e['id']; ?>, '<?php echo addslashes($e['title']); ?>')" class="btn-admin btn-icon btn-admin-danger" title="Eliminar"><i class="fas fa-trash-alt"></i></button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($episodesList)): ?>
                        <tr><td colspan="5" style="padding: 4rem 1rem; text-align: center; color: var(--admin-text-muted);">
                            <i class="fas fa-folder-open" style="font-size: 2rem; display: block; margin-bottom: 15px; opacity: 0.2;"></i>
                            Aún no hay episodios para este título.
                        </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        </div>
    </main>

    <!-- Progressive Modal Form (4 Steps) -->
    <div class="admin-overlay" id="episode-modal-overlay" onclick="if(event.target == this) toggleModal('episode-modal-overlay')">
        <div class="admin-modal admin-modal-wide">
            <div class="modal-stepper-header">
                <div class="modal-header">
                    <h2 id="modal-title" style="margin: 0; font-size: 1.25rem;">
                        Nuevo Episodio <span style="font-size: 0.6rem; opacity: 0.3; font-weight: normal;">V3.0 Final ✨</span>
                    </h2>
                    <div class="stepper-progress">
                        <div class="step-indicator active" id="dot-1"></div>
                        <div class="step-indicator" id="dot-2"></div>
                        <div class="step-indicator" id="dot-3"></div>
                        <div class="step-indicator" id="dot-4"></div>
                    </div>
                </div>
                <button type="button" class="btn-admin btn-icon" onclick="toggleModal('episode-modal-overlay')" style="background:none;"><i class="fas fa-times"></i></button>
            </div>

            <form method="POST" id="episode-form" class="stepper-body">
                <input type="hidden" name="action" id="form-action" value="add">
                <input type="hidden" name="id" id="episode-id">
                
                <!-- STEP 1: Metadata -->
                <div class="step-page active" id="step-1">
                    <div class="form-section-title"><i class="fas fa-fingerprint"></i> Paso 1: Identificación Principal</div>
                    <div class="admin-grid" style="display: grid; grid-template-columns: 120px 1fr; gap: 20px; margin-top: 25px;">
                        <div class="admin-form-group">
                            <label><i class="fas fa-hashtag"></i> Número</label>
                            <input type="number" name="number" id="f-number" class="admin-input" required value="<?php echo count($episodesList)+1; ?>" style="text-align: center; font-weight: bold; font-family: 'JetBrains Mono', monospace;">
                        </div>
                        <div class="admin-form-group">
                            <label><i class="fas fa-heading"></i> Título del Episodio</label>
                            <input type="text" name="title" id="f-title" class="admin-input" required placeholder="Ej: El despertar de un poder oculto" oninput="validateCurrentStep()" style="font-size: 1.1rem;">
                        </div>
                    </div>
                    <div style="margin-top: 15px; padding: 12px; background: rgba(0,255,213,0.03); border-radius: 8px; border: 1px solid rgba(0,255,213,0.1);">
                        <p class="tutorial-hint" style="margin:0;"><i class="fas fa-lightbulb"></i> Procura que el título sea descriptivo para mejorar la experiencia del usuario.</p>
                    </div>
                </div>

                <!-- STEP 2: Media -->
                <div class="step-page" id="step-2">
                    <div class="form-section-title"><i class="fas fa-image"></i> Paso 2: Miniatura</div>
                    <div class="admin-grid grid-2" style="margin-top: 20px;">
                        <div class="admin-form-group">
                            <label><i class="fas fa-link"></i> URL o Subir Imagen Local</label>
                            <div style="display: flex; gap: 8px;">
                                <input type="text" name="thumbnail" id="f-thumb" class="admin-input" placeholder="https://..." oninput="handleThumbInput(this.value)" style="flex: 1;">
                                <button type="button" class="btn-admin btn-admin-secondary" onclick="document.getElementById('thumb-file-upload').click()" title="Subir desde la PC">
                                    <i class="fas fa-upload"></i> Subir
                                </button>
                                <input type="file" id="thumb-file-upload" accept="image/png, image/jpeg, image/webp" style="display: none;" onchange="handleLocalThumbUpload(this)">
                            </div>
                            <span style="font-size: 0.65rem; color: var(--admin-accent); margin-top: 5px; display: block;">
                                <i class="fas fa-keyboard"></i> <b>NUEVO:</b> También puedes tomar captura y hacer <b>Ctrl + V</b> en cualquier parte de la página.
                            </span>
                            
                            <div style="margin-top: 10px; display: flex; flex-direction: column; gap: 8px;">
                                <div style="display: flex; gap: 5px;">
                                    <input type="text" id="video-extractor-input" class="admin-input" style="height: 32px; font-size: 0.75rem;" placeholder="Pega link de video" oninput="if(this.value.length > 15) extractThumbnailFromVideo(this.value)">
                                    <button type="button" class="btn-admin btn-admin-secondary" style="height: 32px; font-size: 0.7rem; padding: 0 10px; white-space: nowrap;" onclick="extractThumbnailFromVideo()">
                                        <i class="fas fa-magic"></i> Escanear Video
                                    </button>
                                </div>
                                <span style="font-size: 0.65rem; color: var(--admin-text-muted);"><i class="fas fa-info-circle"></i> Al escanear, también se cargará una vista previa del video abajo.</span>
                            </div>
                        </div>
                        <!-- Enfoque de la imagen (Antiguas coordenadas X/Y) eliminadas -->
                    </div>
                    
                    <div class="thumb-preview-card" style="margin-bottom: 8px;">
                        <img id="thumb-preview-img" src="https://placehold.co/1280x720/1a1b1f/00ffd5?text=ZylosX+Preview" alt="Preview" referrerpolicy="no-referrer" onerror="handleThumbError(this)">
                        <div class="thumb-preview-overlay">
                            <i class="fas fa-crop-alt"></i> Creador de Miniatura: Arrastra para encuadrar
                        </div>
                    </div>
                    
                    <div id="cropper-controls" style="display: none; background: rgba(0,255,213,0.05); border: 1px dashed rgba(0,255,213,0.2); border-radius: 8px; padding: 12px; margin-bottom: 15px; flex-direction: column; gap: 10px;">
                        <div style="font-size: 0.75rem; color: #fff; font-weight: bold;">
                            <i class="fas fa-hand-pointer" style="color:var(--admin-accent);"></i> Control de Encuadre Dinámico
                        </div>
                        <div style="font-size: 0.7rem; color: var(--admin-text-muted);">
                            Haz clic y <strong>arrastra la imagen</strong> para escoger la zona de enfoque (el panel). Usa estos controles o la rueda del ratón para el zoom:
                        </div>
                        <div style="display: flex; gap: 8px; align-items: center; justify-content: space-between;">
                            <button type="button" class="btn-admin btn-admin-secondary" style="padding: 6px 15px; font-size: 0.8rem;" onclick="if(thumbCropper) thumbCropper.zoom(0.1)" title="Acercar"><i class="fas fa-search-plus"></i> Acercar</button>
                            <input type="range" id="zoom-slider" min="0.1" max="3" step="0.1" value="1" style="flex: 1; height: 4px;" oninput="if(thumbCropper) thumbCropper.zoomTo(parseFloat(this.value))">
                            <button type="button" class="btn-admin btn-admin-secondary" style="padding: 6px 15px; font-size: 0.8rem;" onclick="if(thumbCropper) thumbCropper.zoom(-0.1)" title="Alejar"><i class="fas fa-search-minus"></i> Alejar</button>
                            <button type="button" class="btn-admin btn-admin-danger" style="padding: 6px 15px; font-size: 0.8rem; background: rgba(255,68,68,0.1); border: 1px solid rgba(255,68,68,0.2);" onclick="if(thumbCropper){ thumbCropper.reset(); document.getElementById('zoom-slider').value=1; }" title="Resetear"><i class="fas fa-sync"></i> Reset</button>
                        </div>
                    </div>

                    <!-- Scene Gallery (Ad-Free) -->
                    <div id="scene-gallery-container" style="display: none; margin-top: 15px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                            <label style="font-size: 0.7rem; color: var(--admin-accent); font-weight: bold; margin: 0;">
                                <i class="fas fa-images"></i> Galería de Escenas (Sin Anuncios)
                            </label>
                            <span id="extraction-status" style="font-size: 0.6rem; color: #fff; background: rgba(0,255,213,0.1); padding: 2px 8px; border-radius: 4px; border: 1px solid rgba(0,255,213,0.2);">Listo</span>
                        </div>
                        <div id="scene-gallery-list" style="display: flex; gap: 8px; overflow-x: auto; padding-bottom: 10px; scrollbar-width: thin; border: 1px solid rgba(255,255,255,0.05); padding: 10px; border-radius: 8px; background: rgba(0,0,0,0.15); min-height: 90px; align-items: center; justify-content: center;">
                            <!-- Scenes will be injected here -->
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 8px;">
                            <span style="font-size: 0.6rem; color: var(--admin-text-muted);">Haz clic en una escena para seleccionarla.</span>
                            <button type="button" onclick="location.reload(true)" style="background: none; border: none; color: #ffca28; font-size: 0.6rem; cursor: pointer; text-decoration: underline;">¿No ves nada? Pulsa aquí para reparar</button>
                        </div>
                    </div>

                    <!-- Live Video Preview Section -->
                    <div id="video-live-preview-container" style="display: none; margin-top: 15px; border-radius: 12px; overflow: hidden; border: 1px solid rgba(255,255,255,0.05); background: #000; aspect-ratio: 16/9;">
                        <iframe id="video-live-preview-frame" src="" style="width: 100%; height: 100%; border: none;" allowfullscreen></iframe>
                    </div>
                </div>

                <!-- STEP 3: Servers -->
                <div class="step-page" id="step-3">
                    <div class="form-section-title" style="display: flex; justify-content: space-between; align-items: center;">
                        <span><i class="fas fa-server"></i> Paso 3: Servidores de Video</span>
                        <button type="button" class="btn-admin btn-admin-secondary" style="font-size: 0.6rem; padding: 4px 10px;" onclick="toggleFastImport()">
                            <i class="fas fa-bolt"></i> Importar Rápido
                        </button>
                    </div>

                    <!-- Fast Import Area (Hidden by default) -->
                    <div id="fast-import-area" style="display: none; margin-top: 15px; background: rgba(0,255,213,0.05); border: 1px dashed var(--admin-accent); padding: 15px; border-radius: 10px;">
                        <label style="font-size: 0.7rem; color: var(--admin-accent); font-weight: bold; display: block; margin-bottom: 8px;">Pega múltiples enlaces (uno por línea):</label>
                        <textarea id="fast-import-box" class="admin-input" style="height: 100px; font-size: 0.75rem; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.05);" placeholder="https://doodstream.com/...\nhttps://filemoon.sx/..."></textarea>
                        <div style="display: flex; gap: 10px; margin-top: 10px;">
                            <button type="button" class="btn-admin btn-admin-primary" style="flex: 1; font-size: 0.7rem;" onclick="processFastImport()">Procesar Lista</button>
                            <button type="button" class="btn-admin btn-admin-secondary" style="font-size: 0.7rem;" onclick="toggleFastImport()">Cancelar</button>
                        </div>
                    </div>

                    <div id="links-container" style="margin-top: 20px;">
                        <!-- Dynamic links rows -->
                    </div>
                    <button type="button" class="btn-admin btn-admin-secondary" style="width: 100%; margin-top: 10px; font-size: 0.8rem; border-style: dashed;" onclick="addLinkRow(); validateCurrentStep()">
                        <i class="fas fa-plus-circle"></i> Añadir Servidor Manualmente
                    </button>
                    <p class="tutorial-hint"><i class="fas fa-exclamation-triangle"></i> Debes añadir al menos un servidor con URL válida.</p>
                </div>

                <!-- STEP 4: Review -->
                <div class="step-page" id="step-4">
                    <div class="form-section-title"><i class="fas fa-clipboard-check"></i> Paso 4: Revisión Final</div>
                    <div id="review-summary" style="margin-top: 20px; display: flex; flex-direction: column; gap: 15px;">
                        <!-- Summary content injected by JS -->
                    </div>
                    <div style="background: rgba(255,165,0,0.1); border: 1px solid rgba(255,165,0,0.3); border-radius: 8px; padding: 12px; margin-top: 20px; font-size: 0.85rem; color: #ffca28;">
                        <i class="fas fa-info-circle"></i> Revisa que todo esté correcto antes de guardar.
                    </div>
                </div>
            </form>

            <div class="step-footer">
                <button type="button" class="btn-admin btn-admin-secondary" id="btn-prev" onclick="changeStep(-1)" style="visibility: hidden;">
                    <i class="fas fa-chevron-left"></i> Anterior
                </button>
                <div id="step-footer-actions">
                    <button type="button" class="btn-admin btn-admin-primary" id="btn-next" onclick="changeStep(1)" disabled>
                        Siguiente <i class="fas fa-chevron-right"></i>
                    </button>
                    <button type="submit" form="episode-form" class="btn-admin btn-admin-primary" id="btn-save" style="display: none;">
                        <i class="fas fa-save"></i> Confirmar y Guardar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
    <script>
        const PROXY_URL = 'ajax/proxy_img.php?v=' + Date.now() + '&url=';
        let currentStep = 1;
        const currentContentID = <?php echo $content_id; ?>;
        
        let thumbCropper = null;

        function confirmDeleteEpisode(id, title) {
            showConfirmModal({
                title: 'Eliminar Episodio',
                text: `¿Estás seguro de eliminar el episodio <span style="color:var(--admin-accent)">"${title}"</span>? Esta acción no se puede deshacer.`,
                icon: 'fa-trash-alt',
                confirmText: 'Sí, eliminar',
                onConfirm: function() {
                    window.location.href = `?content_id=${currentContentID}&delete=${id}`;
                }
            });
        }

        function changeStep(n) {
            const next = currentStep + n;
            if (next < 1 || next > 4) return;

            // Generate summary when going to step 4
            if (next === 4) generateSummary();

            // Hide all
            document.querySelectorAll('.step-page').forEach(p => p.classList.remove('active'));
            document.querySelectorAll('.step-indicator').forEach(d => d.classList.remove('active'));

            // Show target
            currentStep = next;
            document.getElementById(`step-${currentStep}`).classList.add('active');
            
            // Update indicators (fill progressively)
            for(let i=1; i<=currentStep; i++) {
                document.getElementById(`dot-${i}`).classList.add('active');
            }

            // Footer buttons
            document.getElementById('btn-prev').style.visibility = (currentStep === 1) ? 'hidden' : 'visible';
            
            // Fix: Always re-init cropper when Step 2 becomes visible (handles browser cache where onload never fires)
            if (currentStep === 2) {
                setTimeout(() => {
                    if (thumbCropper) { thumbCropper.destroy(); thumbCropper = null; }
                    const currentThumb = document.getElementById('f-thumb').value;
                    if (currentThumb) updateThumbPreview(currentThumb);
                }, 150);
            }

            if (currentStep === 4) {
                document.getElementById('btn-next').style.display = 'none';
                document.getElementById('btn-save').style.display = 'flex';
            } else {
                document.getElementById('btn-next').style.display = 'flex';
                document.getElementById('btn-save').style.display = 'none';
                validateCurrentStep(); // Check if next is allowed
            }

            // Scroll container to top
            document.querySelector('.stepper-body').scrollTop = 0;
        }

        function validateCurrentStep() {
            let isValid = false;
            if (currentStep === 1) {
                isValid = document.getElementById('f-title').value.trim().length > 0;
            } else if (currentStep === 2) {
                isValid = true; // Thumbnail is optional but encouraged
            } else if (currentStep === 3) {
                const urls = document.querySelectorAll('input[name="url[]"]');
                isValid = Array.from(urls).some(input => input.value.trim().length > 0);
            }

            document.getElementById('btn-next').disabled = !isValid;
        }

        function generateSummary() {
            const summary = document.getElementById('review-summary');
            const num = document.getElementById('f-number').value;
            const title = document.getElementById('f-title').value;
            const thumb = document.getElementById('f-thumb').value;
            
            const serverCount = Array.from(document.querySelectorAll('input[name="url[]"]'))
                                    .filter(i => i.value.trim()).length;

            summary.innerHTML = `
                <div style="background: rgba(0,255,213,0.03); padding: 20px; border-radius: 12px; border: 1px solid rgba(0,255,213,0.1); margin-bottom: 5px;">
                    <div style="display: flex; gap: 15px; align-items: center;">
                        <div style="width: 50px; height: 50px; background: var(--admin-accent); color: #000; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: 800;">
                            ${num}
                        </div>
                        <div>
                            <div style="color: var(--admin-accent); font-size: 0.65rem; text-transform: uppercase; font-weight: 700; letter-spacing: 1px;">Confirmar Episodio</div>
                            <div style="font-size: 1.2rem; font-weight: bold; color: #fff;">${title}</div>
                        </div>
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div style="background: rgba(255,255,255,0.02); padding: 15px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.05);">
                        <div style="color: var(--admin-text-muted); font-size: 0.6rem; text-transform: uppercase; margin-bottom: 5px;">Miniatura</div>
                        <div style="font-size: 0.8rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">${thumb ? '<i class="fas fa-image" style="color:#5cffb0"></i> Imagen cargada' : '<i class="fas fa-times" style="color:#ff4444"></i> Sin imagen'}</div>
                    </div>
                    <div style="background: rgba(255,255,255,0.02); padding: 15px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.05);">
                        <div style="color: var(--admin-text-muted); font-size: 0.6rem; text-transform: uppercase; margin-bottom: 5px;">Servidores</div>
                        <div style="font-size: 1rem; font-weight: bold; color: var(--admin-accent);">${serverCount} <span style="font-size: 0.8rem; font-weight: normal; color: #fff;">enlaces listos</span></div>
                    </div>
                </div>
            `;
        }

        function toggleFastImport() {
            const area = document.getElementById('fast-import-area');
            area.style.display = area.style.display === 'none' ? 'block' : 'none';
            if (area.style.display === 'block') document.getElementById('fast-import-box').focus();
        }

        function processFastImport() {
            const box = document.getElementById('fast-import-box');
            const lines = box.value.split('\n').map(l => l.trim()).filter(l => l.length > 5);
            
            if (lines.length === 0) {
                showAdminToast("No se encontraron enlaces válidos.", "error");
                return;
            }

            // Remove existing empty rows if any
            const containers = document.getElementById('links-container');
            const emptyRows = Array.from(containers.querySelectorAll('.link-option-card')).filter(row => {
                const input = row.querySelector('input[name="url[]"]');
                return input && !input.value.trim();
            });
            emptyRows.forEach(r => r.remove());

            lines.forEach(url => {
                let serverName = "Otro";
                if (url.includes('dood')) serverName = "DoodStream";
                else if (url.includes('filemoon')) serverName = "FileMoon";
                else if (url.includes('streamwish')) serverName = "StreamWish";
                else if (url.includes('voe')) serverName = "Voe";
                else if (url.includes('mixdrop')) serverName = "MixDrop";
                
                addLinkRow({
                    server: serverName,
                    language: "Latino", 
                    url: url
                });
            });

            box.value = '';
            toggleFastImport();
            validateCurrentStep();
            showAdminToast(`¡Importados ${lines.length} enlaces con éxito!`, "success");
        }

        /** Universal handler for the main thumbnail URL field */
        function handleThumbInput(val) {
            updateThumbPreview(val);
            validateCurrentStep();
            if (!val || val.length < 15) return;
            
            // Detect sprite/splash URLs (DoodStream/Playmogo collage)
            if (val.match(/thumbcdn\.com\/splash|thumbcdn\.com\/snaps|doodcdn\.co\/snaps/i)) {
                loadSpriteGallery(val);
                return;
            }
            // Detect video links
            if (val.match(/playmogo|mogoer|dood|streamwish|filemoon|voe|myvidplay|vidplay/i)) {
                extractThumbnailFromVideo(val);
            }
        }

        /** Fetches sprite, crops frames server-side, displays them in the gallery */
        async function loadSpriteGallery(spriteUrl) {
            const statusEl = document.getElementById('extraction-status');
            const container = document.getElementById('scene-gallery-container');
            const list = document.getElementById('scene-gallery-list');
            
            statusEl.innerText = '⏳ PROCESANDO SPRITE...';
            statusEl.style.color = 'var(--admin-accent)';
            list.innerHTML = '<div id="gallery-loader" style="flex:1;text-align:center;font-size:0.6rem;opacity:0.5;padding:10px;">🔨 Recortando fotogramas del sprite...</div>';
            container.style.display = 'block';
            
            try {
                const resp = await fetch(`ajax/crop_sprite.php?url=${encodeURIComponent(spriteUrl)}`);
                const data = await resp.json();
                
                if (!data.success) {
                    statusEl.innerText = '❌ ERROR: ' + data.error;
                    list.innerHTML = '<div style="flex:1;text-align:center;font-size:0.6rem;opacity:0.5;padding:10px;">No se pudo procesar el sprite.</div>';
                    return false;
                }
                
                list.innerHTML = '';
                list.style.justifyContent = 'flex-start';
                
                data.frames.forEach((frameDataUri, i) => {
                    const wrapper = document.createElement('div');
                    wrapper.style.cssText = 'flex-shrink:0;cursor:pointer;position:relative;';
                    
                    const img = document.createElement('img');
                    img.src = frameDataUri;
                    img.title = `Fotograma ${i + 1}`;
                    img.style.cssText = 'height:80px;border-radius:6px;border:2px solid transparent;transition:border 0.2s;display:block;';
                    
                    const lbl = document.createElement('div');
                    lbl.textContent = `#${i + 1}`;
                    lbl.style.cssText = 'font-size:0.5rem;text-align:center;opacity:0.5;margin-top:2px;';
                    
                    img.onclick = () => {
                        // Store the frame as a data URI — the form submit hook converts it to a saved WebP
                        document.getElementById('f-thumb').value = frameDataUri;
                        updateThumbPreview(frameDataUri);
                        list.querySelectorAll('img').forEach(el => el.style.borderColor = 'transparent');
                        img.style.borderColor = 'var(--admin-accent)';
                        showAdminToast(`Fotograma #${i+1} seleccionado`, 'success');
                    };
                    
                    wrapper.appendChild(img);
                    wrapper.appendChild(lbl);
                    list.appendChild(wrapper);
                    
                    // Auto-select first frame
                    if (i === 0) img.click();
                });
                
                statusEl.innerText = `✅ ${data.grid.total} FOTOGRAMAS LISTOS`;
                statusEl.style.background = 'rgba(0,255,213,0.2)';
                container.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                return true;

            } catch(e) {
                statusEl.innerText = '❌ ERROR DE RED';
                console.error('Sprite load error:', e);
                return false;
            }
        }

        function showAdminToast(msg, type) {

            const toast = document.createElement('div');
            toast.className = `admin-toast admin-toast-${type}`;
            toast.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'} admin-toast-icon"></i> <span>${msg}</span>`;
            document.body.appendChild(toast);
            void toast.offsetWidth;
            toast.classList.add('show');
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 400);
            }, 3000);
        }



        function updateThumbPreview(url) {
            const img = document.getElementById('thumb-preview-img');
            img.setAttribute('data-original-src', url);
            
            if (thumbCropper) {
                thumbCropper.destroy();
                thumbCropper = null;
                document.getElementById('cropper-controls').style.display = 'none';
            }

            if (url && url.length > 10) {
                // Route through local proxy for CDN/video servers that block hotlinking
                const needsProxy = url.match(/doodcdn|thumbcdn|doodstream|myvidplay|playmogo|mogoer|streamwish|filemoon|voe/i);
                
                if (needsProxy) {
                    img.src = PROXY_URL + encodeURIComponent(url);
                } else {
                    if (url.startsWith('uploads/')) {
                        img.src = '../' + url;
                    } else {
                        img.src = url; // Direct URL (ImgBB, full external CDN, etc.)
                    }
                }
                
                // ALWAYS INIT CROPPER when the image finishes loading (even for existing stored DB thumbnails!)
                img.onload = () => {
                    requestAnimationFrame(() => initCropper());
                    img.onload = null;
                };
            } else {
                img.src = 'https://placehold.co/1280x720/1a1b1f/00ffd5?text=ZylosX+Preview';
            }
        }
        
        function initCropper() {
            const img = document.getElementById('thumb-preview-img');
            if(img.src.includes('placehold.co') || img.src.includes('Error+de+Carga')) return;
            
            thumbCropper = new Cropper(img, {
                aspectRatio: 16 / 9,
                viewMode: 1,
                autoCropArea: 0.9,
                dragMode: 'move',
                background: false,
                zoomable: true,
                center: true,
                ready: function() {
                    const data = this.cropper.getCanvasData();
                    const initialRatio = data.width / data.naturalWidth;
                    const slider = document.getElementById('zoom-slider');
                    slider.min = initialRatio * 0.5;
                    slider.max = initialRatio * 4;
                    slider.step = initialRatio * 0.05;
                    slider.value = initialRatio;
                },
                zoom: function(e) {
                    document.getElementById('zoom-slider').value = e.detail.ratio;
                }
            });
            document.getElementById('cropper-controls').style.display = 'flex';
        }

        function handleThumbError(img) {
            const original = img.getAttribute('data-original-src');
            if (thumbCropper) { thumbCropper.destroy(); thumbCropper = null; }
            if (!original || original.includes('placehold.co')) return;

            // Try common fallbacks (Proxy will handle extensions, but we can help it)
            if (original.includes('/00001.jpg')) {
                // Try .webp via proxy
                if (!original.includes('.webp')) {
                    const newUrl = original.replace('.jpg', '.webp');
                    img.src = PROXY_URL + encodeURIComponent(newUrl);
                    return;
                }
            }
            
            if (original.includes('/i/')) {
                 const idMatch = original.match(/\/i\/([^\/]+)/);
                 const id = idMatch ? idMatch[1] : ""; 
                 const domainMatch = original.match(/https?:\/\/([^\/]+)/);
                 const domain = domainMatch ? domainMatch[1] : "";

                 if (id && !img.src.includes('splash')) {
                    const splashUrl = `https://${domain}/i/${id}/splash.jpg`;
                    img.src = PROXY_URL + encodeURIComponent(splashUrl);
                    return;
                 }
            }

            img.src = 'https://placehold.co/1280x720/1a1b1f/ff4444?text=Error+de+Carga';
        }


        function toggleModal(id) {
            const m = document.getElementById(id);
            const isOpen = m.style.display === 'flex';
            
            if (!isOpen) {
                currentStep = 1;
                changeStep(0); // Reset UI to step 1
            }
            
            m.style.display = isOpen ? 'none' : 'flex';
        }

        const activeServers = <?php echo json_encode($video_servers); ?>;

        function addLinkRow(data = null) {
            const container = document.getElementById('links-container');
            const row = document.createElement('div');
            row.className = 'link-option-card';
            row.style.borderLeft = '4px solid var(--admin-accent)';
            row.style.background = 'rgba(255,255,255,0.015)';
            
            let serverOptions = '<option value="">-- Seleccionar Servidor --</option>';
            activeServers.forEach(s => {
                const selected = data && data.server === s.name ? 'selected' : '';
                serverOptions += `<option value="${s.name}" ${selected}>${s.name}</option>`;
            });
            const otherSelected = data && !activeServers.some(s => s.name === data.server) ? 'selected' : '';
            if (data && otherSelected) {
                serverOptions += `<option value="${data.server}" selected>${data.server}</option>`;
            }
            serverOptions += '<option value="otro">Otro (Escribir...)</option>';

            row.innerHTML = `
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 12px;">
                    <div class="admin-form-group" style="margin: 0;">
                        <label style="font-size: 0.65rem; text-transform: uppercase; color: var(--admin-accent); margin-bottom: 6px; display: block; font-weight: 700;">Servidor de Origen</label>
                        <div class="server-select-wrapper" style="display: flex; gap: 5px;">
                            <select name="server_select[]" class="admin-input" onchange="handleServerSelect(this)" style="flex: 1; height: 38px; font-size: 0.85rem;">
                                ${serverOptions}
                            </select>
                            <input type="text" name="server[]" class="admin-input server-custom-input" 
                                   style="display: ${otherSelected ? 'block' : 'none'}; flex: 1; height: 38px; font-size: 0.85rem;" 
                                   placeholder="Nombre" 
                                   value="${data ? data.server : ''}" 
                                   ${otherSelected ? 'required' : ''}>
                        </div>
                    </div>
                    <div class="admin-form-group" style="margin: 0;">
                        <label style="font-size: 0.65rem; text-transform: uppercase; color: var(--admin-accent); margin-bottom: 6px; display: block; font-weight: 700;">Idioma / Audio</label>
                        <select name="language[]" class="admin-input" style="height: 38px; font-size: 0.85rem;">
                            <option value="Latino" ${data && data.language === 'Latino' ? 'selected' : ''}>Latino (ES-LA)</option>
                            <option value="Castellano" ${data && data.language === 'Castellano' ? 'selected' : ''}>Castellano (ES-ES)</option>
                            <option value="Sub" ${data && data.language === 'Sub' ? 'selected' : ''}>Subtitulado (SUB)</option>
                        </select>
                    </div>
                </div>
                <div style="display: flex; align-items: flex-end; gap: 12px; background: rgba(0,0,0,0.2); padding: 10px; border-radius: 8px;">
                    <div class="admin-form-group" style="flex: 1; margin: 0;">
                        <label style="font-size: 0.65rem; text-transform: uppercase; color: var(--admin-text-muted); margin-bottom: 4px; display: block;">Enlace Directo del Video (URL)</label>
                        <input type="text" name="url[]" class="admin-input" style="height: 34px; font-size: 0.8rem; background: transparent; border: none; border-bottom: 1px solid rgba(255,255,255,0.1); border-radius:0;" placeholder="Pega el link aquí..." value="${data ? data.url : ''}" required oninput="validateCurrentStep()">
                    </div>
                    <button type="button" class="btn-delete-link" title="Quitar Servidor" onclick="this.parentElement.parentElement.remove(); validateCurrentStep()" style="height: 34px; width: 34px; border-radius: 50%; background: rgba(255, 68, 68, 0.1); color: #ff4444; border: 1px solid rgba(255, 68, 68, 0.2); display: flex; align-items: center; justify-content: center; cursor: pointer; transition: all 0.2s; flex-shrink: 0;" onmouseover="this.style.background='#ff4444'; this.style.color='#fff';" onmouseout="this.style.background='rgba(255, 68, 68, 0.1)'; this.style.color='#ff4444';">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
            container.appendChild(row);
        }

        function handleServerSelect(select) {
            const customInput = select.parentElement.querySelector('.server-custom-input');
            if (select.value === 'otro') {
                customInput.style.display = 'block';
                customInput.required = true;
                customInput.value = '';
                customInput.focus();
            } else {
                customInput.style.display = 'none';
                customInput.required = false;
                customInput.value = select.value;
            }
        }

        function openModal(mode, data = null) {
            const modal = document.getElementById('episode-modal-overlay');
            const title = document.getElementById('modal-title');
            const action = document.getElementById('form-action');
            const form = document.getElementById('episode-form');
            const linksContainer = document.getElementById('links-container');
            
            linksContainer.innerHTML = ''; 
            
            if (mode === 'edit' && data) {
                title.innerText = 'Editar Episodio';
                action.value = 'edit';
                document.getElementById('episode-id').value = data.id;
                document.getElementById('f-number').value = data.number;
                document.getElementById('f-title').value = data.title;
                document.getElementById('f-thumb').value = data.thumbnail;
                updateThumbPreview(data.thumbnail);
                
                if (data.options && data.options.length > 0) {
                    data.options.forEach(opt => addLinkRow(opt));
                } else {
                    addLinkRow();
                }
            } else {
                title.innerText = 'Nuevo Episodio';
                action.value = 'add';
                form.reset();
                document.getElementById('episode-id').value = '';
                document.getElementById('f-number').value = document.querySelectorAll('#episodes-table-body tr[id^="ep-row-"]').length + 1;
                updateThumbPreview('');
                addLinkRow();
            }
            
            currentStep = 1;
            changeStep(0);
            toggleModal('episode-modal-overlay');
        }

        // --- NEW: Thumbnail Handlers (Upload and Paste) ---
        function handleThumbInput(url) {
            updateThumbPreview(url);
            validateCurrentStep();
        }

        function handleLocalThumbUpload(input) {
            if (input.files && input.files[0]) {
                const blobUrl = URL.createObjectURL(input.files[0]);
                document.getElementById('f-thumb').value = blobUrl;
                updateThumbPreview(blobUrl);
                showAdminToast("Imagen local lista para recortar", "success");
                validateCurrentStep();
            }
        }

        document.addEventListener('paste', function(e) {
            if (currentStep !== 2) return; 
            const items = e.clipboardData.items;
            for (let i = 0; i < items.length; i++) {
                if (items[i].type.indexOf('image') !== -1) {
                    const blob = items[i].getAsFile();
                    const blobUrl = URL.createObjectURL(blob);
                    
                    document.getElementById('f-thumb').value = blobUrl;
                    updateThumbPreview(blobUrl);
                    showAdminToast("Captura pegada y lista", "success");
                    validateCurrentStep();
                    e.preventDefault();
                    break;
                }
            }
        });

    // Single consolidated submit handler: sync dropdowns FIRST, then export Cropper if active
        document.getElementById('episode-form').addEventListener('submit', function(e) {
            // Step 1: Always sync server dropdown values into server[] POST fields
            document.querySelectorAll('.server-select-wrapper').forEach(function(wrapper) {
                const select = wrapper.querySelector('select[name="server_select[]"]');
                const customInput = wrapper.querySelector('.server-custom-input');
                if (select && customInput && select.value !== 'otro' && select.value !== '') {
                    customInput.value = select.value;
                }
            });

            // Step 2: If Cropper is active, intercept and export WebP first
            if (thumbCropper) {
                e.preventDefault();
                const btnSave = document.getElementById('btn-save');
                btnSave.disabled = true;
                btnSave.innerHTML = '<i class="fas fa-spinner fa-spin"></i> PROCESANDO...';
                try {
                    const canvas = thumbCropper.getCroppedCanvas({
                        width: 1280, height: 720,
                        fillColor: '#000',
                        imageSmoothingEnabled: true,
                        imageSmoothingQuality: 'high'
                    });
                    document.getElementById('f-thumb').value = canvas.toDataURL('image/webp', 0.85);
                    thumbCropper.destroy();
                    thumbCropper = null;
                    this.submit();
                } catch(err) {
                    console.error('Cropper export failed:', err);
                    showAdminToast('Error exportando la imagen. Revisa los permisos.', 'error');
                    btnSave.disabled = false;
                    btnSave.innerHTML = '<i class="fas fa-save"></i> Confirmar y Guardar';
                }
            }
            // If no cropper, form submits normally with dropdowns already synced
        });
        function toggleServerPopover(el, event) {
            event.stopPropagation();
            const epID = el.getAttribute('data-ep-id');
            const popover = document.getElementById('popover-ep-' + epID);
            const isActive = el.classList.contains('active');
            
            // Close all
            document.querySelectorAll('.server-chip-group').forEach(c => c.classList.remove('active'));
            document.querySelectorAll('.server-popover').forEach(p => p.style.display = 'none');

            if (!isActive && popover) {
                el.classList.add('active');
                
                // Portal: Ensure it's in body to avoid clipping
                if (popover.parentElement !== document.body) {
                    document.body.appendChild(popover);
                }
                
                popover.style.display = 'block';
                const rect = el.getBoundingClientRect();
                
                // Position fixed (relative to viewport)
                popover.style.top = (rect.bottom + 8) + 'px';
                popover.style.left = (rect.right - 280) + 'px';
                
                if (parseFloat(popover.style.left) < 10) popover.style.left = '10px';
            }
        }

        // Close on click outside
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.server-chip-group') && !e.target.closest('.server-popover')) {
                document.querySelectorAll('.server-chip-group').forEach(el => el.classList.remove('active'));
                document.querySelectorAll('.server-popover').forEach(p => p.style.display = 'none');
            }
        });
        
        window.addEventListener('scroll', () => {
            document.querySelectorAll('.server-chip-group').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.server-popover').forEach(p => p.style.display = 'none');
        }, { passive: true });
        
        window.addEventListener('resize', () => {
            document.querySelectorAll('.server-chip-group').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.server-popover').forEach(p => p.style.display = 'none');
        });
        async function extractThumbnailFromVideo(manualUrl = null) {
            const statusEl = document.getElementById('extraction-status');
            const inputField = document.getElementById('video-extractor-input');
            const input = (manualUrl || inputField.value).trim();
            if (!input) return; 
            
            // If it's a known video domain, proceed automatically
            const isVideo = input.match(/dood|streamwish|filemoon|voe|myvidplay|vidplay|playmogo|mogoer/i);
            if (!isVideo && manualUrl) return;

            statusEl.innerText = "⏳ ESCANEANDO VIDEO...";
            statusEl.style.color = "var(--admin-accent)";
            // Extract ID even if they paste the image folder link
            const idMatch = input.match(/\/(?:e|v|d|share|f|i)\/([a-zA-Z0-9_-]+)/i) || input.match(/\/([a-zA-Z0-9_-]+)(?:[\?#]|$)/i);
            const id = idMatch ? idMatch[1] : "";
            let domain = "";
            try { domain = new URL(input).hostname.replace('www.', ''); } catch(e) { domain = "myvidplay.com"; }

            // Load embed preview
            const videoPreview = document.getElementById('video-live-preview-container');
            const videoFrame = document.getElementById('video-live-preview-frame');
            videoPreview.style.display = 'block';
            videoFrame.src = input;

            // Generate Gallery first (always helpful)
            if (id && domain !== 'doodstream.com') {
                generateSceneGallery(domain, id);
            }

            try {
                // Use Proxy Deep Scan (server-side fetch to bypass CDN restrictions)
                const response = await fetch(`ajax/proxy_img.php?scan=1&url=${encodeURIComponent(input)}`);
                const data = await response.json();

                if (data.success && data.thumbnail) {
                    document.getElementById('f-thumb').value = data.thumbnail;
                    updateThumbPreview(data.thumbnail);
                    validateCurrentStep();
                    showAdminToast("¡Miniatura oficial detectada!", "success");
                    statusEl.innerText = "✅ MINIATURA ENCONTRADA";
                    if (id && domain !== 'doodstream.com') generateSceneGallery(domain, id);
                } else {
                    // Deep scan failed — fall back to guessing the frame URL
                    console.warn("Deep scan result:", data);
                    fallbackScanID(input);
                }
            } catch (error) {
                console.error("Scan error:", error);
                fallbackScanID(input);
            }
        }

        function fallbackScanID(input) {
            const idMatch = input.match(/\/(?:e|v|d|share|f)\/([a-zA-Z0-9_-]+)/i) || input.match(/\/([a-zA-Z0-9_-]+)(?:[\?#]|$)/i);
            const id = idMatch ? idMatch[1] : "";

            if (!id || id.length < 5) {
                 document.getElementById('extraction-status').innerText = "❌ LINK INVÁLIDO";
                 return;
            }

            let thumbUrl = "";
            let domain = "";
            
            try { 
                const urlObj = new URL(input);
                domain = urlObj.hostname.replace('www.', '');
            } catch(e) { domain = "myvidplay.com"; }

            // DoodStream and clones (Playmogo, mogoer)
            if (input.match(/dood|d0000d|playmogo|mogoer/)) {
                thumbUrl = `https://${domain}/snaps/${id}.jpg`;
                const splash1 = `https://thumbcdn.com/splash/${id}.jpg`;
                const splash2 = `https://img.doodcdn.co/splash/${id}.jpg`;
                const splashOriginal = `https://${domain}/splash/${id}.jpg`;
                const fallbackSnap = `https://${domain}/snaps/${id}.jpg`;
                
                document.getElementById('scene-gallery-container').style.display = 'block';
                document.getElementById('extraction-status').innerText = "🔨 EXTRAYENDO MAGIA...";
                
                // For clones like Playmogo, prioritize their true domain first
                const splashPriority = input.match(/playmogo|mogoer/) ? [splashOriginal, splash1, splash2] : [splash1, splash2, splashOriginal];
                
                loadSpriteGallery(splashPriority[0]).then(s1 => {
                    if (!s1) loadSpriteGallery(splashPriority[1]).then(s2 => {
                        if (!s2) loadSpriteGallery(splashPriority[2]).then(s3 => {
                            if (!s3) {
                                // Fallback to classic snaps if all splash URLs fail
                                document.getElementById('scene-gallery-list').innerHTML = ''; // clear errors
                                addSceneToGallery(fallbackSnap, "Snap Oficial");
                                addSceneToGallery(`https://thumbcdn.com/snaps/${id}.jpg`, "Snap Dood");
                                document.getElementById('extraction-status').innerText = "⚠️ SIN SPRITE (Modo Simple)";
                            }
                        });
                    });
                });
            } else if (input.match(/myvidplay|vidplay/)) {
                // VidPlay — try webp scenes
                thumbUrl = `https://${domain}/i/${id}/00001.webp`;
                generateSceneGallery(domain, id);
            } else {
                thumbUrl = `https://${domain}/i/${id}/00001.webp`;
                generateSceneGallery(domain, id);
            }

            document.getElementById('f-thumb').value = thumbUrl;
            updateThumbPreview(thumbUrl);
            validateCurrentStep();
            document.getElementById('extraction-status').innerText = "⚠️ FALLBACK ACTIVO";
        }

        function generateSceneGallery(domain, id) {
            const container = document.getElementById('scene-gallery-container');
            const list = document.getElementById('scene-gallery-list');
            list.innerHTML = '<div id="gallery-loader" style="flex:1;text-align:center;font-size:0.6rem;opacity:0.5;">🔨 Preparando escenas de ' + domain + '...</div>';
            container.style.display = 'block';
            document.getElementById('extraction-status').innerText = "🔨 GENERANDO GALERÍA...";

            const malId = <?php echo json_encode($content['mal_id'] ?? null); ?>;
            const epNum = document.getElementById('f-number').value;
            
            // Sync status indicator
            if (!malId) {
                const hint = document.createElement('div');
                hint.style.cssText = 'font-size: 0.65rem; color: #ffca28; background: rgba(255,202,40,0.1); padding: 8px; border-radius: 6px; margin-bottom: 10px; width: 100%; border: 1px solid rgba(255,202,40,0.2);';
                hint.innerHTML = '<i class="fas fa-exclamation-circle"></i> <b>MAL Sync Offline:</b> Este anime no tiene ID de MyAnimeList. <a href="manage_content.php" style="color:var(--admin-accent); text-decoration:none;">Ir a Catálogo →</a> y edita el título para vincular el ID de MAL.';
                list.appendChild(hint);
            }
            
            // Add regular scenes immediately (Don't wait for MAL)
            addRegularScenes(domain, id);

            // 1. Try to fetch MAL Episode Thumbnail (Highest Quality) as an enhancement
            if (malId && epNum) {
                fetch(`https://api.jikan.moe/v4/anime/${malId}/episodes/${epNum}`)
                    .then(r => r.json())
                    .then(data => {
                        if (data.data && data.data.images && data.data.images.jpg && data.data.images.jpg.image_url) {
                            addSceneToGallery(data.data.images.jpg.image_url, "MAL ✨", true, true); // Prepend
                        } else {
                            // Try searching episodes list for the image
                            fetch(`https://api.jikan.moe/v4/anime/${malId}/episodes`)
                                .then(r2 => r2.json())
                                .then(list => {
                                    const ep = list.data ? list.data.find(e => e.mal_id == epNum) : null;
                                    if (ep && ep.images && ep.images.jpg && ep.images.jpg.image_url) {
                                        addSceneToGallery(ep.images.jpg.image_url, "MAL ✨", true, true); // Prepend
                                    }
                                });
                        }
                    });
            } else {
                if (!malId) {} // No MAL ID detected, skip sync
            }
        }

        function addRegularScenes(domain, id) {
            // Try first 10 scenes from video server
            for (let i = 1; i <= 10; i++) {
                const num = i.toString().padStart(5, '0');
                const url = `https://${domain}/i/${id}/${num}.webp`;
                addSceneToGallery(url, "Escena " + i);
            }
            setTimeout(() => {
                document.getElementById('extraction-status').innerText = "✅ GALERÍA LISTA";
                document.getElementById('extraction-status').style.background = "rgba(0,255,213,0.2)";
                document.getElementById('scene-gallery-container').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }, 1000);
        }

        function addSceneToGallery(url, label, isSpecial = false, prepend = false) {
            const list = document.getElementById('scene-gallery-list');
            const loader = document.getElementById('gallery-loader');
            if(loader) loader.remove();
            
            // Layout set to start if images exist
            list.style.justifyContent = 'flex-start';
            
            // Try different proxy strategy: Secondary Weserv with different parameters
            const weservUrl = `https://images.weserv.nl/?url=${encodeURIComponent(url)}&output=jpg&nocr&il`;
            
            const wrapper = document.createElement('div');
            wrapper.style.cssText = 'display: flex; flex-direction: column; gap: 4px; align-items: center; flex-shrink: 0;';

            const img = document.createElement('img');
            img.src = weservUrl;
            img.style.cssText = `height: 60px; aspect-ratio: 16/9; object-fit: cover; border-radius: 6px; cursor: pointer; border: 2px solid ${isSpecial ? 'var(--admin-accent)' : 'transparent'}; transition: all 0.2s;`;
            
            if (isSpecial) {
                const badge = document.createElement('span');
                badge.textContent = "MAL ✨";
                badge.style.cssText = 'font-size: 0.5rem; background: var(--admin-accent); color: #000; padding: 1px 4px; border-radius: 3px; font-weight: 800;';
                wrapper.appendChild(badge);
            }

            img.onclick = () => {
               document.getElementById('f-thumb').value = url;
               updateThumbPreview(url);
               list.querySelectorAll('img').forEach(i => i.style.borderColor = 'transparent');
               img.style.borderColor = 'var(--admin-accent)';
               showAdminToast("Escena seleccionada", "success");
            };
            
            // Final Fallback: If Weserv fails, try the Local Proxy as last resort
            img.onerror = () => { 
                if (!img.src.includes('proxy_img.php')) {
                    img.src = PROXY_URL + encodeURIComponent(url);
                } else {
                    if (isSpecial) wrapper.style.display = 'none'; 
                    else img.style.display = 'none';
                }
            };
            
            wrapper.appendChild(img);
            if (prepend) list.prepend(wrapper);
            else list.appendChild(wrapper);
        }
    </script>
    <?php include 'includes/modals.php'; ?>
</body>
</html>
