<?php
// admin/manage_users.php
require_once '../config/db.php';
require_once '../includes/auth.php';
requireStaff();

// Check if user is the ONLY admin (any admin type)
$admin_count_query = $pdo->query("SELECT COUNT(*) FROM users WHERE role LIKE '%Admin%'");
$total_admins = $admin_count_query->fetchColumn();

$message = '';

if (isset($_POST['action']) && $_POST['action'] === 'change_role') {
    if (!isAdmin()) {
        $message = "Error: Solo los administradores pueden cambiar rangos.";
    } else {
        $user_id = (int)$_POST['user_id'];
        $new_role = $_POST['role'];
        
        if (!canModifyUser($user_id)) {
            $message = "Error: Acceso Denegado: No tienes autoridad suficiente para modificar este perfil.";
        } else {
            // Check if assigning a role beyond current user's power
            $myPower = getRolePower($_SESSION['role']);
            $newRolePower = getRolePower($new_role);
            
            if ($newRolePower >= $myPower) {
                $message = "Error: No puedes asignar un rango igual o superior al tuyo.";
            } else {
                // Prevent degrading the last admin
                $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $current_user_role = $stmt->fetchColumn();
                $is_target_admin = strpos($current_user_role, 'Admin') !== false;
                $is_new_admin = strpos($new_role, 'Admin') !== false;
                
                if ($is_target_admin && !$is_new_admin && $total_admins <= 1) {
                    $message = "Error: No puedes degradar al único administrador del sistema.";
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
                    $stmt->execute([$new_role, $user_id]);
                    $message = "Rol de usuario actualizado a '$new_role'.";
                }
            }
        }
    }
}

if (isset($_POST['action']) && $_POST['action'] === 'change_status') {
    if (!isAdmin()) {
        $message = "Error: Solo los administradores pueden cambiar estados.";
    } else {
        $user_id = (int)$_POST['user_id'];
        $new_status = $_POST['status']; // 'active' or 'banned'
        
        if (!canModifyUser($user_id)) {
            $message = "Error: Acceso Denegado: No tienes autoridad suficiente.";
        } else {
            $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $target_role = $stmt->fetchColumn();
            
            if (strpos($target_role, 'Admin') !== false && $new_status === 'banned') {
                $message = "Error: No puedes banear a un Administrador.";
            } else {
                $is_banned = ($new_status === 'banned') ? 1 : 0;
                $pdo->prepare("UPDATE users SET is_banned = ? WHERE id = ?")->execute([$is_banned, $user_id]);
                $message = ($is_banned) ? "Usuario suspendido correctamente." : "Usuario reactivado correctamente.";
            }
        }
    }
}

if (isset($_POST['action']) && $_POST['action'] === 'set_premium') {
    if (!isAdmin()) {
        $message = "Error: Solo los administradores pueden gestionar Premium.";
    } else {
        $user_id = (int)$_POST['user_id'];
        $is_premium = ($_POST['premium'] === '1') ? 1 : 0;
        if (!canModifyUser($user_id)) {
            $message = "Error: Acceso Denegado.";
        } else {
            $pdo->prepare("UPDATE users SET is_premium = ? WHERE id = ?")->execute([$is_premium, $user_id]);
            $message = "Tipo de suscripción actualizado.";
        }
    }
}

// Fetch counts for the 3 blocks (textual)
$staff_count = $pdo->query("SELECT COUNT(*) FROM users WHERE (role LIKE '%Admin%' OR role = 'Staff') AND is_banned = 0")->fetchColumn();
$miembro_count = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'Miembro' AND is_premium = 0 AND is_banned = 0")->fetchColumn();
$premium_count = $pdo->query("SELECT COUNT(*) FROM users WHERE is_premium = 1 AND is_banned = 0")->fetchColumn();
$banned_count = $pdo->query("SELECT COUNT(*) FROM users WHERE is_banned = 1")->fetchColumn();
$total_active = $pdo->query("SELECT COUNT(*) FROM users WHERE is_banned = 0")->fetchColumn();

$current_role = $_GET['role'] ?? 'all';
$search_role = $_GET['search_role'] ?? '';

// Search logic
$search = $_GET['search'] ?? '';
$query = "SELECT * FROM users";
$where_clauses = [];
$params = [];

if ($search) {
    $where_clauses[] = "(username LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($search_role) {
    $where_clauses[] = "role = ?";
    $params[] = $search_role;
}

if ($current_role === 'banned') {
    $where_clauses[] = "is_banned = 1";
} elseif ($current_role === 'staff') {
    $where_clauses[] = "(role LIKE '%Admin%' OR role = 'Staff') AND is_banned = 0";
} elseif ($current_role === 'user') {
    $where_clauses[] = "role = 'Miembro' AND is_premium = 0 AND is_banned = 0";
} elseif ($current_role === 'premium') {
    $where_clauses[] = "is_premium = 1 AND is_banned = 0";
} else {
    // All Active (default)
    $where_clauses[] = "is_banned = 0";
}

// Hierarchy Protection: Staff cannot see Admins
if (!isAdmin()) {
    $where_clauses[] = "role NOT LIKE '%Admin%'";
}

if (!empty($where_clauses)) {
    $query .= " WHERE " . implode(" AND ", $where_clauses);
}

$query .= " ORDER BY 
    (CASE 
        WHEN LOWER(role) = 'super admin' THEN 10
        WHEN LOWER(role) = 'senior admin' THEN 9
        WHEN LOWER(role) = 'admin' THEN 8
        WHEN LOWER(role) = 'staff' THEN 5
        WHEN LOWER(role) = 'moderator' OR LOWER(role) = 'editor' THEN 5
        ELSE 1 
    END) DESC,
    is_premium DESC,
    created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Prepare split lists for 'user' tab
$premium_users = [];
$standard_users = [];
if ($current_role === 'user') {
    foreach ($users as $u) {
        if ($u['is_premium']) $premium_users[] = $u;
        else $standard_users[] = $u;
    }
}
?>
<!DOCTYPE html>
<html lang="es" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <title>Gestionar Usuarios - ZylosX Admin</title>
    <link rel="icon" type="image/png" href="../logos/Icono.avif?v=1.3">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .role-badge { 
            padding: 4px 12px; 
            border-radius: 8px; 
            font-size: 0.7rem; 
            font-weight: 800; 
            text-transform: uppercase; 
            letter-spacing: 0.8px;
            display: inline-block;
            text-align: center;
            min-width: 80px;
        }
        .role-admin { background: rgba(255, 68, 68, 0.12); color: #ff4444; border: 1px solid rgba(255, 68, 68, 0.25); }
        .role-staff { background: rgba(255, 165, 0, 0.12); color: #ffa500; border: 1px solid rgba(255, 165, 0, 0.25); }
        .role-user { background: rgba(255, 255, 255, 0.05); color: var(--admin-text-muted); border: 1px solid rgba(255, 255, 255, 0.15); }
        
        .role-select-compact {
            background: rgba(0,0,0,0.2) !important;
            border: 1px solid rgba(255,255,255,0.1) !important;
            color: #fff !important;
            font-size: 0.75rem !important;
            height: 28px !important;
            padding: 0 8px !important;
            border-radius: 6px !important;
            cursor: pointer;
            transition: all 0.3s;
            width: 110px !important;
        }
        .role-select-compact:hover {
            border-color: var(--admin-accent) !important;
            background: rgba(0, 255, 213, 0.05) !important;
        }
        
        .premium-tag {
            color: #ffcc00;
            background: rgba(255, 204, 0, 0.1);
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 0.65rem;
            font-weight: 800;
            text-transform: uppercase;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        /* Toast notifications */
        .admin-toast {
            position: fixed;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%) translateY(100px);
            background: rgba(13, 17, 23, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(0, 255, 213, 0.2);
            color: #fff;
            padding: 12px 24px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 12px;
            z-index: 10000;
            box-shadow: 0 10px 40px rgba(0,0,0,0.5);
            transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            opacity: 0;
            pointer-events: none;
        }
        .admin-toast.show {
            transform: translateX(-50%) translateY(0);
            opacity: 1;
        }
        .admin-toast-success i { color: #00ff66; }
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
                        <h1 style="margin: 0;">Gestión de Usuarios</h1>
                        <button class="admin-guide-trigger" onclick="openAdminGuide('users')" title="Guía de sección">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                        </button>
                    </div>
                </div>
                <div style="display: flex; gap: 10px; flex: 1; max-width: 600px;">
                    <div class="admin-search-vignette" style="flex: 1;">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" id="user-search-input" placeholder="Nombre o email..." value="<?php echo htmlspecialchars($search); ?>" autocomplete="off">
                    </div>
                    <select id="role-filter-select" class="admin-input custom-select" style="width: 170px;" onchange="updateFilters()">
                        <option value="" data-icon="fas fa-users">Cualquier Rango</option>
                        <option value="Super Admin" data-icon="fas fa-crown" data-color="#ff4444" <?php echo ($search_role === 'Super Admin') ? 'selected' : ''; ?>>Super Admin</option>
                        <option value="Senior Admin" data-icon="fas fa-shield-alt" data-color="#ffa500" <?php echo ($search_role === 'Senior Admin') ? 'selected' : ''; ?>>Senior Admin</option>
                        <option value="Staff" data-icon="fas fa-user-shield" data-color="#00ffcc" <?php echo ($search_role === 'Staff') ? 'selected' : ''; ?>>Staff</option>
                        <option value="Miembro" data-icon="fas fa-user" <?php echo ($search_role === 'Miembro') ? 'selected' : ''; ?>>Miembro</option>
                    </select>
                </div>
            </header>

            <div class="admin-tabs" style="display: flex; gap: 8px;">
                <button class="admin-tab-btn <?php echo $current_role === 'all' ? 'active' : ''; ?>" data-role="all" onclick="filterByRole('all')">
                    <i class="fas fa-users" style="margin-right: 6px;"></i> Usuarios Activos <span style="opacity: 0.6; margin-left: 5px;"><?php echo $total_active; ?></span>
                </button>
                <button class="admin-tab-btn <?php echo $current_role === 'staff' ? 'active' : ''; ?>" data-role="staff" onclick="filterByRole('staff')">
                    <i class="fas fa-shield-alt" style="margin-right: 6px;"></i> Staff <span style="opacity: 0.6; margin-left: 5px;"><?php echo $staff_count; ?></span>
                </button>
                <div style="display: flex; gap: 0;">
                    <button class="admin-tab-btn <?php echo $current_role === 'user' ? 'active' : ''; ?>" data-role="user" onclick="filterByRole('user')" style="border-top-right-radius: 0; border-bottom-right-radius: 0; border-right: none;">
                        <i class="far fa-user" style="margin-right: 6px;"></i> Estándar <span style="opacity: 0.6; margin-left: 5px;"><?php echo $miembro_count; ?></span>
                    </button>
                    <button class="admin-tab-btn <?php echo $current_role === 'premium' ? 'active' : ''; ?>" data-role="premium" onclick="filterByRole('premium')" style="border-top-left-radius: 0; border-bottom-left-radius: 0;">
                        <i class="fas fa-crown" style="margin-right: 6px;"></i> Premium <span style="opacity: 0.6; margin-left: 5px;"><?php echo $premium_count; ?></span>
                    </button>
                </div>
                <button class="admin-tab-btn <?php echo $current_role === 'banned' ? 'active' : ''; ?>" data-role="banned" onclick="filterByRole('banned')">
                    <i class="fas fa-ban" style="margin-right: 6px;"></i> Lista Negra <span style="opacity: 0.6; margin-left: 5px;"><?php echo $banned_count; ?></span>
                </button>
            </div>

        <?php if($message): 
            $alert_type = (strpos($message, 'Error') !== false) ? 'error' : 'success';
            $alert_icon = ($alert_type === 'error') ? 'fa-exclamation-circle' : 'fa-check-circle';
        ?>
            <div class="admin-alert admin-alert-<?php echo $alert_type; ?>">
                <i class="fas <?php echo $alert_icon; ?>"></i>
                <div class="admin-alert-content"><?php echo $message; ?></div>
            </div>
        <?php endif; ?>

        <?php if ($current_role === 'user' || $current_role === 'premium'): ?>
            <div class="admin-table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Usuario</th>
                            <th>Email</th>
                            <th>Rol</th>
                            <th>Estado</th>
                            <th style="text-align: right;">Membresía</th>
                        </tr>
                    </thead>
                    <tbody id="user-table-body">
                        <?php if (empty($users)): ?>
                            <tr><td colspan="5" style="padding: 2rem; text-align: center; color: var(--admin-text-muted);">No se encontraron miembros.</td></tr>
                        <?php else: ?>
                            <?php foreach($users as $u): 
                                $can_modify = canModifyUser($u['id']);
                                $is_current_user = ($u['id'] == $_SESSION['user_id']);
                            ?>
                            <tr class="<?php echo $is_current_user ? 'current-user-row' : ''; ?>">
                                <?php include 'includes/user_row_cells.php'; ?>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <!-- Default Single Container (Staff, All, Banned) -->
            <div class="admin-table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Usuario</th>
                            <th>Email</th>
                            <th>Rol</th>
                            <th>Estado</th>
                            <th style="text-align: right;">Membresía</th>
                        </tr>
                    </thead>
                    <tbody id="user-table-body">
                        <?php if (empty($users)): ?>
                            <tr><td colspan="5" style="padding: 2rem; text-align: center; color: var(--admin-text-muted);">No se encontraron usuarios.</td></tr>
                        <?php else: ?>
                            <?php foreach($users as $u): 
                                $can_modify = canModifyUser($u['id']);
                                $is_current_user = ($u['id'] == $_SESSION['user_id']);
                            ?>
                            <tr class="<?php echo $is_current_user ? 'current-user-row' : ''; ?>">
                                <?php include 'includes/user_row_cells.php'; ?>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <script>
            const searchInput = document.getElementById('user-search-input');
            const roleFilterSelect = document.getElementById('role-filter-select');
            let searchTimeout;

            function updateFilters() {
                const search = searchInput.value.trim();
                const searchRole = roleFilterSelect.value;
                const activeTab = document.querySelector('.admin-tab-btn.active').dataset.role;
                location.href = `?role=${activeTab}&search=${encodeURIComponent(search)}&search_role=${encodeURIComponent(searchRole)}`;
            }

            if (searchInput) {
                searchInput.addEventListener('input', function() {
                    clearTimeout(searchTimeout);
                    searchTimeout = setTimeout(updateFilters, 500);
                });
            }

            function filterByRole(role) {
                const search = searchInput.value.trim();
                const searchRole = roleFilterSelect.value;
                location.href = `?role=${role}&search=${encodeURIComponent(search)}&search_role=${encodeURIComponent(searchRole)}`;
            }

        </script>
        </div>
    </main>

    <?php include 'includes/modals.php'; ?>
    <script src="../assets/js/admin-select.js"></script>
    <script>
        <?php if($message): ?>
            showToast("<?php echo addslashes($message); ?>");
        <?php endif; ?>
    </script>
</body>
</html>
