<?php
// admin/manage_themes.php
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

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'save') {
        $theme_id = $_POST['theme_id'];
        $name = $_POST['name'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $id = $_POST['id'];
        $external_url = trim($_POST['external_url']);

        // Handle Image Upload or External URL
        $preview_image = $_POST['current_image'];
        
        if (isset($_FILES['preview_image']) && $_FILES['preview_image']['error'] === UPLOAD_ERR_OK) {
            // Priority 1: Local File Upload
            $ext = pathinfo($_FILES['preview_image']['name'], PATHINFO_EXTENSION);
            $filename = 'theme_' . $theme_id . '_' . time() . '.' . $ext;
            $target = '../uploads/themes/' . $filename;
            
            if (move_uploaded_file($_FILES['preview_image']['tmp_name'], $target)) {
                $preview_image = 'uploads/themes/' . $filename;
            }
        } elseif (!empty($external_url)) {
            // Priority 2: External ImgBB/Direct Link
            $preview_image = resolveImgBB($external_url);
        }

        if ($id) {
            // Update
            $stmt = $pdo->prepare("UPDATE themes SET theme_id=?, name=?, preview_image=?, is_active=? WHERE id=?");
            $stmt->execute([$theme_id, $name, $preview_image, $is_active, $id]);
            $message = "Tema actualizado correctamente.";
        } else {
            // Insert
            $stmt = $pdo->prepare("INSERT INTO themes (theme_id, name, preview_image, is_active) VALUES (?, ?, ?, ?)");
            $stmt->execute([$theme_id, $name, $preview_image, $is_active]);
            $message = "Nuevo tema añadido.";
        }
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM themes WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header("Location: manage_themes.php?msg=deleted");
    exit;
}

$search = $_GET['search'] ?? '';
if ($search) {
    $stmt = $pdo->prepare("SELECT * FROM themes WHERE name LIKE ? OR theme_id LIKE ? ORDER BY id ASC");
    $stmt->execute(["%$search%", "%$search%"]);
    $themes = $stmt->fetchAll();
} else {
    $themes = $pdo->query("SELECT * FROM themes ORDER BY id ASC")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="es" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <title>Gestionar Temas - ZylosX Admin</title>
    <link rel="icon" type="image/png" href="../logos/Icono.avif?v=1.3">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .theme-card-admin {
            background: var(--admin-card);
            border: 1px solid var(--admin-border);
            border-radius: var(--admin-radius);
            overflow: hidden;
            display: flex;
            align-items: center;
            gap: 1.5rem;
            padding: 1.2rem;
            margin-bottom: 1rem;
            transition: all 0.2s;
        }
        .theme-card-admin:hover {
            border-color: var(--admin-accent);
            transform: translateY(-2px);
        }
        .theme-preview-admin {
            width: 80px;
            height: 80px;
            border-radius: 12px;
            object-fit: cover;
            background: #1e212d;
            border: 1px solid var(--admin-border);
        }
        .theme-info-admin {
            flex-grow: 1;
        }
        .theme-status-tag {
            font-size: 0.75rem;
            padding: 2px 8px;
            border-radius: 4px;
            font-weight: 700;
        }
        .status-active { background: rgba(0, 255, 102, 0.1); color: #00ff66; }
        .status-inactive { background: rgba(255, 255, 255, 0.05); color: var(--admin-text-muted); }

        .media-toggle-btn {
            font-size: 0.7rem;
            padding: 2px 8px;
            border-radius: 4px;
            background: rgba(255, 255, 255, 0.05);
            color: var(--admin-text-muted);
            cursor: pointer;
            border: 1px solid transparent;
            transition: all 0.2s;
        }
        .media-toggle-btn.active {
            background: rgba(0, 255, 213, 0.1);
            color: var(--admin-accent);
            border-color: rgba(0, 255, 213, 0.3);
        }
        .global-settings-card {
            background: rgba(13, 17, 23, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .hex-circle {
            width: 18px;
            height: 18px;
            border-radius: 50%;
            border: 1px solid rgba(255,255,255,0.1);
            display: inline-block;
            box-shadow: 0 4px 10px rgba(0,0,0,0.5);
        }
        .palette-container {
            display: flex;
            gap: -5px;
        }
        .palette-container .hex-circle {
            margin-left: -5px;
            transition: transform 0.2s;
        }
        .palette-container .hex-circle:first-child {
            margin-left: 0;
        }
        .palette-container .hex-circle:hover {
            transform: translateY(-2px);
            z-index: 10;
        }
    </style>
</head>
<body class="admin-body">
    
    <?php include 'includes/sidebar.php'; ?>

    <main class="admin-main">
        <header class="admin-header">
            <div>
                <a href="index.php" class="back-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                    Volver al Panel
                </a>
                <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 5px;">
                    <h1 style="margin: 0;">Gestión de Temas Visuales</h1>
                    <button class="admin-guide-trigger" onclick="openAdminGuide('themes')" title="Guía de sección">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    </button>
                </div>
                <p style="color: var(--admin-text-muted); font-size: 0.9rem; margin: 0;">Configura los temas disponibles y sus imágenes de vista previa.</p>
            </div>
            <div style="display: flex; gap: 12px; align-items: center;">
                <form method="GET" style="display: flex; gap: 8px;">
                    <div class="admin-search-vignette">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" name="search" placeholder="Buscar tema..." value="<?php echo htmlspecialchars($search); ?>" autocomplete="off">
                    </div>
                </form>
                <button class="btn-admin btn-admin-primary" onclick="openThemeModal('add')" style="height: 42px;">
                    <i class="fas fa-plus"></i> Añadir Tema
                </button>
            </div>
        </header>

        <?php if($message || isset($_GET['msg'])): 
            $msg_text = $message ?: 'Acción completada con éxito.';
            $alert_type = (strpos($msg_text, 'Error') !== false) ? 'error' : 'success';
            $alert_icon = ($alert_type === 'error') ? 'fa-exclamation-circle' : 'fa-check-circle';
        ?>
            <div class="admin-alert admin-alert-<?php echo $alert_type; ?>">
                <i class="fas <?php echo $alert_icon; ?>"></i>
                <div class="admin-alert-content"><?php echo $msg_text; ?></div>
            </div>
        <?php endif; ?>



        <div class="themes-list">
            <?php foreach($themes as $t): ?>
            <div class="theme-card-admin">
                <?php 
                    $img_src = $t['preview_image'] ?: 'assets/img/no-preview.png';
                    $final_src = (strpos($img_src, 'http') === 0) ? $img_src : '../' . $img_src;
                ?>
                <img src="<?php echo $final_src; ?>" class="theme-preview-admin" onerror="this.src='https://placehold.co/80x80?text=Sin+Vista'">
                <div class="theme-info-admin">
                    <h3 style="margin: 0 0 0.3rem;"><?php echo htmlspecialchars($t['name']); ?> </h3>
                    <code style="font-size: 0.75rem; background: rgba(0,255,213,0.1); color: #00ffd5; padding: 2px 8px; border-radius: 4px; border: 1px solid rgba(0,255,213,0.2);">#<?php echo htmlspecialchars($t['theme_id']); ?></code>
                    
                    <div style="margin-top: 0.8rem; display: flex; align-items: center; gap: 15px;">
                        <?php if($t['is_active']): ?>
                            <span style="font-size: 0.75rem; color: #00ff66; font-weight: 700; text-transform: uppercase; display: flex; align-items: center; gap: 4px;">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" style="width: 12px; height: 12px;"><polyline points="20 6 9 17 4 12"/></svg> Activo
                            </span>
                        <?php else: ?>
                            <span style="font-size: 0.75rem; color: #8b949e; font-weight: 700; text-transform: uppercase; display: flex; align-items: center; gap: 4px;">Inactivo</span>
                        <?php endif; ?>

                        <div class="palette-container">
                            <?php 
                                // Mock palettes based on name generic seed
                                $hex = substr(md5($t['name']), 0, 6);
                                $hex2 = substr(md5($t['theme_id']), 0, 6);
                                $hex3 = substr(md5($t['name'].$t['theme_id']), 0, 6);
                                echo '<span class="hex-circle" style="background:#'.$hex.'" title="#'.$hex.'"></span>';
                                echo '<span class="hex-circle" style="background:#'.$hex2.'" title="#'.$hex2.'"></span>';
                                echo '<span class="hex-circle" style="background:#'.$hex3.'" title="#'.$hex3.'"></span>';
                            ?>
                        </div>
                    </div>
                </div>
                <div style="display: flex; gap: 8px;">
                    <label class="toggle-switch" style="margin-right: 15px;">
                        <input type="checkbox" <?php echo $t['is_active'] ? 'checked' : ''; ?> onchange="toggleThemeStatus(<?php echo $t['id']; ?>, this)">
                        <span class="toggle-slider"></span>
                    </label>
                    <button class="btn-admin btn-admin-secondary btn-icon" title="Editar" onclick='openThemeModal("edit", <?php echo json_encode($t); ?>)'>
                        <i class="fas fa-edit"></i>
                    </button>
                    <a href="?delete=<?php echo $t['id']; ?>" class="btn-admin btn-admin-secondary btn-icon" title="Eliminar" onclick="return confirm('¿Eliminar este tema?')">
                        <i class="fas fa-trash" style="color: #ff4d4d;"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </main>

    <!-- Modal Form -->
    <div id="theme-modal" class="admin-overlay">
        <div class="admin-modal" style="max-width: 500px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1.5rem;">
                <h2 id="modal-title" style="margin: 0;">Añadir Tema</h2>
                <button type="button" class="close-overlay" onclick="toggleThemeModal()" style="background:none; border:none; color:var(--admin-text-muted); font-size:1.5rem; cursor:pointer; line-height:1;">&times;</button>
            </div>
            <form id="theme-form" method="POST" enctype="multipart/form-data" style="margin-top: 2rem;">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" id="theme-id" value="">
                <input type="hidden" name="current_image" id="current-image" value="">

                <div class="admin-grid grid-2">
                    <div class="admin-form-group">
                        <label>Nombre del Tema</label>
                        <input type="text" name="name" id="f-name" class="admin-input" required placeholder="Ej: Cyberpunk">
                    </div>
                    <div class="admin-form-group">
                        <label>Theme ID (CSS)</label>
                        <input type="text" name="theme_id" id="f-theme-id" class="admin-input" required placeholder="Ej: cyber">
                    </div>
                </div>

                <div class="admin-form-group">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <label>Imagen de Vista Previa</label>
                        <div style="display: flex; gap: 10px;">
                            <span onclick="toggleTab('file')" id="btn-file" class="media-toggle-btn active">Archivo</span>
                            <span onclick="toggleTab('link')" id="btn-link" class="media-toggle-btn">Link</span>
                        </div>
                    </div>
                    
                    <div id="input-file">
                        <input type="file" name="preview_image" class="admin-input" accept="image/*" onchange="previewFile(this)">
                        <p style="font-size: 0.75rem; color: var(--admin-text-muted); margin-top: 0.4rem;">Archivo local desde tu dispositivo.</p>
                    </div>

                    <div id="input-link" style="display: none;">
                        <input type="text" name="external_url" id="f-external-url" class="admin-input" placeholder="https://ibb.co/..." oninput="updatePreview(this.value)">
                        <p style="font-size: 0.75rem; color: var(--admin-text-muted); margin-top: 0.4rem;">Link directo o visor de ImgBB.</p>
                    </div>
                </div>

                <div style="margin: 1rem 0; text-align: center;">
                    <img id="img-preview" src="" style="width: 120px; height: 120px; border-radius: 12px; object-fit: cover; display: none; border: 1px solid var(--admin-border); margin: 0 auto;">
                </div>

                <div class="admin-form-group">
                    <label style="cursor: pointer; display: flex; align-items: center; gap: 10px;">
                        <input type="checkbox" name="is_active" id="f-active" checked style="width: 18px; height: 18px; accent-color: var(--admin-accent);">
                        Tema habilitado
                    </label>
                </div>

                <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                    <button type="submit" class="btn-admin btn-admin-primary" style="flex:1; justify-content: center;">Guardar Tema</button>
                    <button type="button" class="btn-admin btn-admin-secondary" style="flex:1; justify-content: center;" onclick="toggleThemeModal()">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleThemeStatus(id, checkbox) {
            const status = checkbox.checked ? 1 : 0;
            const formData = new FormData();
            formData.append('id', id);
            formData.append('status', status);

            fetch('ajax/toggle_theme_status.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showToast(status ? 'Tema activado' : 'Tema desactivado');
                } else {
                    showToast(data.message || 'Error al cambiar estado', 'error');
                    checkbox.checked = !checkbox.checked; // Revert
                }
            })
            .catch(() => {
                showToast('Error de conexión', 'error');
                checkbox.checked = !checkbox.checked; // Revert
            });
        }

        function toggleThemeModal() {
            const m = document.getElementById('theme-modal');
            m.style.display = m.style.display === 'flex' ? 'none' : 'flex';
        }

        function toggleTab(type) {
            document.getElementById('input-file').style.display = type === 'file' ? 'block' : 'none';
            document.getElementById('input-link').style.display = type === 'link' ? 'block' : 'none';
            document.getElementById('btn-file').classList.toggle('active', type === 'file');
            document.getElementById('btn-link').classList.toggle('active', type === 'link');
        }

        function openThemeModal(mode, data = null) {
            const title = document.getElementById('modal-title');
            const form = document.getElementById('theme-form');
            const imgPreview = document.getElementById('img-preview');

            form.reset();
            toggleTab('file');

            if (mode === 'edit' && data) {
                title.innerText = 'Editar Tema';
                document.getElementById('theme-id').value = data.id;
                document.getElementById('f-name').value = data.name;
                document.getElementById('f-theme-id').value = data.theme_id;
                document.getElementById('f-active').checked = data.is_active == 1;
                document.getElementById('current-image').value = data.preview_image;
                
                if (data.preview_image) {
                    const isExternal = data.preview_image.startsWith('http');
                    imgPreview.src = isExternal ? data.preview_image : '../' + data.preview_image;
                    imgPreview.style.display = 'block';
                    
                    if (isExternal) {
                        toggleTab('link');
                        document.getElementById('f-external-url').value = data.preview_image;
                    }
                } else {
                    imgPreview.style.display = 'none';
                }
            } else {
                title.innerText = 'Añadir Tema';
                document.getElementById('theme-id').value = '';
                document.getElementById('current-image').value = '';
                imgPreview.style.display = 'none';
            }
            toggleThemeModal();
        }

        function updatePreview(url) {
            const preview = document.getElementById('img-preview');
            if (url) {
                preview.src = url;
                preview.style.display = 'block';
            } else {
                preview.style.display = 'none';
            }
        }

        function previewFile(input) {
            const preview = document.getElementById('img-preview');
            const file = input.files[0];
            const reader = new FileReader();

            reader.onloadend = function () {
                preview.src = reader.result;
                preview.style.display = 'block';
            }

            if (file) {
                reader.readAsDataURL(file);
            } else {
                preview.src = "";
                preview.style.display = 'none';
            }
        }
    </script>
    <?php include 'includes/modals.php'; ?>
</body>
</html>
