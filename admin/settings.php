<?php
// admin/settings.php
require_once '../config/db.php';
require_once '../includes/auth.php';
requireAdmin();

$message = '';

// Handle Settings Update (General)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_general'])) {
    foreach ($_POST['settings'] as $key => $value) {
        $stmt = $pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
        $stmt->execute([$value, $key]);
    }
    $message = "Configuración general actualizada.";
}

// Handle Video Servers CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_server'])) {
    if ($_POST['action_server'] === 'add') {
        $stmt = $pdo->prepare("INSERT INTO video_servers (name, icon, is_active) VALUES (?, ?, ?)");
        $stmt->execute([$_POST['name'], $_POST['icon'], isset($_POST['is_active']) ? 1 : 0]);
        $message = "Servidor de video añadido.";
    } elseif ($_POST['action_server'] === 'edit') {
        $stmt = $pdo->prepare("UPDATE video_servers SET name=?, icon=?, is_active=? WHERE id=?");
        $stmt->execute([$_POST['name'], $_POST['icon'], isset($_POST['is_active']) ? 1 : 0, $_POST['id']]);
        $message = "Servidor de video actualizado.";
    }
}

if (isset($_GET['delete_server'])) {
    $stmt = $pdo->prepare("DELETE FROM video_servers WHERE id = ?");
    $stmt->execute([$_GET['delete_server']]);
    $message = "Servidor de video eliminado.";
}

// Handle Social Links CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_social'])) {
    if ($_POST['action_social'] === 'add') {
        $stmt = $pdo->prepare("INSERT INTO social_links (name, icon, url, is_active) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_POST['name'], $_POST['icon'], $_POST['url'], isset($_POST['is_active']) ? 1 : 0]);
        $message = "Enlace social añadido.";
    } elseif ($_POST['action_social'] === 'edit') {
        $stmt = $pdo->prepare("UPDATE social_links SET name=?, icon=?, url=?, is_active=? WHERE id=?");
        $stmt->execute([$_POST['name'], $_POST['icon'], $_POST['url'], isset($_POST['is_active']) ? 1 : 0, $_POST['id']]);
        $message = "Enlace social actualizado.";
    }
}

if (isset($_GET['delete_social'])) {
    $stmt = $pdo->prepare("DELETE FROM social_links WHERE id = ?");
    $stmt->execute([$_GET['delete_social']]);
    $message = "Enlace social eliminado.";
}

// Fetch all settings
$settingsRaw = $pdo->query("SELECT * FROM settings")->fetchAll();
$settings = [];
foreach ($settingsRaw as $s) {
    $settings[$s['setting_key']] = $s['setting_value'];
}

// Fetch social links
$social_links = $pdo->query("SELECT * FROM social_links ORDER BY id ASC")->fetchAll();

// Fetch video servers
$video_servers = $pdo->query("SELECT * FROM video_servers ORDER BY id ASC")->fetchAll();

?>
<!DOCTYPE html>
<html lang="es" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <title>Ajustes - ZylosX Admin</title>
    <link rel="icon" type="image/png" href="../logos/Icono.avif?v=1.3">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .social-link-item i {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.05);
            color: var(--admin-accent);
            font-size: 1.1rem;
        }
        .section-separator {
            margin: 3rem 0;
            height: 1px;
            background: linear-gradient(to right, var(--admin-border), transparent);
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
                    <h1 style="margin: 0;">Ajustes del Sistema</h1>
                    <button class="admin-guide-trigger" onclick="openAdminGuide('settings')" title="Guía de sección">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    </button>
                </div>
                <p style="color: var(--admin-text-muted); font-size: 0.9rem; margin: 0;">Configuración general y redes sociales.</p>
            </div>
            <button class="btn-admin btn-admin-primary" onclick="openSocialModal('add')">
                <i class="fas fa-plus"></i> Añadir Red Social
            </button>
        </header>

        <?php if($message): 
            $alert_type = (strpos($message, 'Error') !== false || strpos($message, 'error') !== false) ? 'error' : 'success';
            $alert_icon = ($alert_type === 'error') ? 'fa-exclamation-circle' : 'fa-check-circle';
        ?>
            <div class="admin-alert admin-alert-<?php echo $alert_type; ?>">
                <i class="fas <?php echo $alert_icon; ?>"></i>
                <div class="admin-alert-content"><?php echo $message; ?></div>
            </div>
        <?php endif; ?>

        <div style="max-width: 1000px;">

            <!-- Social Links -->
            <h2 style="font-size: 1.1rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-share-alt" style="color: var(--admin-accent);"></i> Redes Sociales
            </h2>

            <div class="admin-table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th style="width: 60px;">Red</th>
                            <th>Nombre</th>
                            <th>URL</th>
                            <th>Estado</th>
                            <th style="text-align: right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($social_links as $l): ?>
                        <tr>
                            <td class="social-link-item"><i class="<?php echo htmlspecialchars($l['icon']); ?>"></i></td>
                            <td><strong><?php echo htmlspecialchars($l['name']); ?></strong></td>
                            <td><a href="<?php echo htmlspecialchars($l['url']); ?>" target="_blank" style="color: var(--admin-text-muted); font-size: 0.85rem;"><?php echo htmlspecialchars($l['url']); ?></a></td>
                            <td>
                                <?php if($l['is_active']): ?>
                                    <span style="color: #00ff66; font-size: 0.85rem;"><i class="fas fa-circle" style="font-size: 0.5rem; vertical-align: middle; margin-right: 5px;"></i> Activo</span>
                                <?php else: ?>
                                    <span style="color: var(--admin-text-muted); font-size: 0.85rem;"><i class="fas fa-circle" style="font-size: 0.5rem; vertical-align: middle; margin-right: 5px;"></i> Oculto</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: right;">
                                <div style="display: flex; gap: 8px; justify-content: flex-end;">
                                    <button onclick='openSocialModal("edit", <?php echo json_encode($l); ?>)' class="btn-admin btn-admin-secondary btn-icon" title="Editar"><i class="fas fa-pen"></i></button>
                                    <a href="?delete_social=<?php echo $l['id']; ?>" class="btn-admin btn-admin-secondary btn-icon" style="color: #ff4444;" onclick="return confirm('¿Seguro?')" title="Eliminar"><i class="fas fa-trash"></i></a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($social_links)): ?>
                            <tr><td colspan="5" style="padding: 3rem; text-align: center; color: var(--admin-text-muted);">No hay redes sociales configuradas.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="section-separator"></div>

            <!-- Video Servers -->
            <h2 style="font-size: 1.1rem; margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center;">
                <span style="display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-video" style="color: var(--admin-accent);"></i> Servidores de Video
                </span>
                <button class="btn-admin btn-admin-primary" style="font-size: 0.75rem; padding: 6px 12px;" onclick="openServerModal('add')">
                    <i class="fas fa-plus"></i> Añadir Servidor
                </button>
            </h2>

            <div class="admin-table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th style="width: 60px;">Icono</th>
                            <th>Nombre</th>
                            <th>Estado</th>
                            <th style="text-align: right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($video_servers as $s): ?>
                        <tr>
                            <td class="social-link-item"><i class="<?php echo htmlspecialchars($s['icon'] ?: 'fas fa-play'); ?>"></i></td>
                            <td><strong><?php echo htmlspecialchars($s['name']); ?></strong></td>
                            <td>
                                <?php if($s['is_active']): ?>
                                    <span style="color: #00ff66; font-size: 0.85rem;"><i class="fas fa-circle" style="font-size: 0.5rem; vertical-align: middle; margin-right: 5px;"></i> Activo</span>
                                <?php else: ?>
                                    <span style="color: var(--admin-text-muted); font-size: 0.85rem;"><i class="fas fa-circle" style="font-size: 0.5rem; vertical-align: middle; margin-right: 5px;"></i> Desactivado</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: right;">
                                <div style="display: flex; gap: 8px; justify-content: flex-end;">
                                    <button onclick='openServerModal("edit", <?php echo json_encode($s); ?>)' class="btn-admin btn-admin-secondary btn-icon" title="Editar"><i class="fas fa-pen"></i></button>
                                    <a href="?delete_server=<?php echo $s['id']; ?>" class="btn-admin btn-admin-secondary btn-icon" style="color: #ff4444;" onclick="return confirm('¿Seguro?')" title="Eliminar"><i class="fas fa-trash"></i></a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($video_servers)): ?>
                            <tr><td colspan="4" style="padding: 3rem; text-align: center; color: var(--admin-text-muted);">No hay servidores configurados.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modal Form Social -->
    <div id="social-modal" class="admin-overlay" onclick="if(event.target == this) toggleSocialModal()">
        <div class="admin-modal" style="max-width: 450px;">
            <h2 id="modal-title-social" style="margin-top: 0;">Añadir Red Social</h2>
            <form method="POST" id="social-form" style="margin-top: 2rem;">
                <input type="hidden" name="action_social" id="form-action-social" value="add">
                <input type="hidden" name="id" id="social-id">
                
                <div class="admin-form-group">
                    <label>Nombre de la Red</label>
                    <input type="text" name="name" id="f-name" class="admin-input" required placeholder="Ej: Discord, Instagram">
                </div>
                <div class="admin-form-group">
                    <label>Icono (Clase FontAwesome)</label>
                    <input type="text" name="icon" id="f-icon" class="admin-input" required placeholder="fab fa-discord">
                </div>
                <div class="admin-form-group">
                    <label>URL de Destino</label>
                    <input type="text" name="url" id="f-url" class="admin-input" required placeholder="https://...">
                </div>
                
                <div class="admin-form-group" style="padding-top: 1rem;">
                    <label style="cursor: pointer; display: flex; align-items: center; gap: 10px; color: var(--admin-text-main);">
                        <input type="checkbox" name="is_active" id="f-active" checked style="width: 20px; height: 20px; accent-color: var(--admin-accent);">
                        Mostrar enlace públicamente
                    </label>
                </div>

                <div style="display: flex; gap: 1rem; margin-top: 2.5rem;">
                    <button type="submit" class="btn-admin btn-admin-primary" style="flex:1; justify-content: center;">Guardar Enlace</button>
                    <button type="button" class="btn-admin btn-admin-secondary" style="flex:1; justify-content: center;" onclick="toggleSocialModal()">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Form Video Server -->
    <div id="server-modal" class="admin-overlay" onclick="if(event.target == this) toggleServerModal()">
        <div class="admin-modal" style="max-width: 450px;">
            <h2 id="modal-title-server" style="margin-top: 0;">Añadir Servidor</h2>
            <form method="POST" id="server-form" style="margin-top: 2rem;">
                <input type="hidden" name="action_server" id="form-action-server" value="add">
                <input type="hidden" name="id" id="server-id">
                
                <div class="admin-form-group">
                    <label>Nombre del Servidor</label>
                    <input type="text" name="name" id="fs-name" class="admin-input" required placeholder="Ej: DoodStream, StreamWish">
                </div>
                <div class="admin-form-group">
                    <label>Icono (Clase FontAwesome)</label>
                    <input type="text" name="icon" id="fs-icon" class="admin-input" required placeholder="fas fa-play-circle" value="fas fa-play-circle">
                </div>
                
                <div class="admin-form-group" style="padding-top: 1rem;">
                    <label style="cursor: pointer; display: flex; align-items: center; gap: 10px; color: var(--admin-text-main);">
                        <input type="checkbox" name="is_active" id="fs-active" checked style="width: 20px; height: 20px; accent-color: var(--admin-accent);">
                        Habilitar servidor
                    </label>
                </div>

                <div style="display: flex; gap: 1rem; margin-top: 2.5rem;">
                    <button type="submit" class="btn-admin btn-admin-primary" style="flex:1; justify-content: center;">Guardar Servidor</button>
                    <button type="button" class="btn-admin btn-admin-secondary" style="flex:1; justify-content: center;" onclick="toggleServerModal()">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleSocialModal() {
            const m = document.getElementById('social-modal');
            m.style.display = m.style.display === 'flex' ? 'none' : 'flex';
        }

        function openSocialModal(mode, data = null) {
            const title = document.getElementById('modal-title-social');
            const action = document.getElementById('form-action-social');
            const form = document.getElementById('social-form');
            
            if (mode === 'edit' && data) {
                title.innerText = 'Editar Red Social';
                action.value = 'edit';
                document.getElementById('social-id').value = data.id;
                document.getElementById('f-name').value = data.name;
                document.getElementById('f-icon').value = data.icon;
                document.getElementById('f-url').value = data.url;
                document.getElementById('f-active').checked = data.is_active == 1;
            } else {
                title.innerText = 'Añadir Red Social';
                action.value = 'add';
                form.reset();
                document.getElementById('social-id').value = '';
                document.getElementById('f-active').checked = true;
            }
            
            toggleSocialModal();
        }

        function toggleServerModal() {
            const m = document.getElementById('server-modal');
            m.style.display = m.style.display === 'flex' ? 'none' : 'flex';
        }

        function openServerModal(mode, data = null) {
            const title = document.getElementById('modal-title-server');
            const action = document.getElementById('form-action-server');
            const form = document.getElementById('server-form');
            
            if (mode === 'edit' && data) {
                title.innerText = 'Editar Servidor';
                action.value = 'edit';
                document.getElementById('server-id').value = data.id;
                document.getElementById('fs-name').value = data.name;
                document.getElementById('fs-icon').value = data.icon;
                document.getElementById('fs-active').checked = data.is_active == 1;
            } else {
                title.innerText = 'Añadir Servidor';
                action.value = 'add';
                form.reset();
                document.getElementById('server-id').value = '';
                document.getElementById('fs-active').checked = true;
                document.getElementById('fs-icon').value = 'fas fa-play-circle';
            }
            
            toggleServerModal();
        }
    </script>
    <?php include 'includes/modals.php'; ?>
</body>
</html>
