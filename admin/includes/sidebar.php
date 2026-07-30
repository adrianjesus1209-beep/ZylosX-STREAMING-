<?php
// admin/includes/sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="admin-sidebar">
    <a href="index.php" class="admin-logo" style="display: flex; align-items: center; gap: 10px; text-decoration: none; margin-bottom: 1.5rem;">
        <div style="height: 35px; display: flex; align-items: center;">
            <img src="../logos/Logo_modo_oscuro.avif" class="main-logo" style="height: 100%; width: auto;">
        </div>
        <span>ADMIN</span>
    </a>

    <?php
    global $pdo;
    $sidebar_avatar = 'avatar.png';
    if (isset($_SESSION['user_id']) && isset($pdo)) {
        $stmt_av = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
        $stmt_av->execute([$_SESSION['user_id']]);
        if ($db_avatar = $stmt_av->fetchColumn()) {
            $sidebar_avatar = $db_avatar;
        }
    }
    ?>
    <div style="padding: 0 1rem 1.5rem 1rem; margin-top: -0.5rem; margin-bottom: 1rem; border-bottom: 1px solid var(--admin-border); display: flex; align-items: center; gap: 12px;">
        <img src="../uploads/avatars/<?php echo htmlspecialchars($sidebar_avatar); ?>" style="width: 42px; height: 42px; border-radius: 50%; object-fit: cover; border: 2px solid var(--admin-border);" onerror="this.src='../assets/images/avatar.png'">
        <div style="display: flex; flex-direction: column;">
            <div style="font-weight: 700; color: #fff; font-size: 1.05rem; margin-bottom: 2px;">
                <?php echo htmlspecialchars($_SESSION['username'] ?? 'Usuario'); ?>
            </div>
            <div style="font-size: 0.7rem; color: var(--admin-accent); text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px;">
                <?php echo htmlspecialchars($_SESSION['role'] ?? 'Admin'); ?>
            </div>
        </div>
    </div>

    <nav class="admin-nav">
        <a href="index.php" class="nav-item <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
            <i class="fas fa-chart-line"></i> <span class="nav-label">Dashboard</span>
        </a>
        <a href="manage_content.php" class="nav-item <?php echo ($current_page == 'manage_content.php' || $current_page == 'manage_episodes.php') ? 'active' : ''; ?>">
            <i class="fas fa-play-circle"></i> <span class="nav-label">Contenido</span>
        </a>
        <?php if (isAdmin()): ?>
        <a href="manage_hero.php" class="nav-item <?php echo $current_page == 'manage_hero.php' ? 'active' : ''; ?>">
            <i class="fas fa-images"></i> <span class="nav-label">Carrusel Principal</span>
        </a>
        <a href="manage_users.php" class="nav-item <?php echo $current_page == 'manage_users.php' ? 'active' : ''; ?>">
            <i class="fas fa-users-cog"></i> <span class="nav-label">Usuarios</span>
        </a>
        <a href="manage_themes.php" class="nav-item <?php echo $current_page == 'manage_themes.php' ? 'active' : ''; ?>">
            <i class="fas fa-palette"></i> <span class="nav-label">Temas</span>
        </a>
        <a href="settings.php" class="nav-item <?php echo $current_page == 'settings.php' ? 'active' : ''; ?>">
            <i class="fas fa-cog"></i> <span class="nav-label">Ajustes</span>
        </a>
        <?php endif; ?>
        
        <div style="margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid var(--admin-border);">
            <a href="../index.php" class="nav-item">
                <i class="fas fa-external-link-alt"></i> Ver Sitio
            </a>
            <a href="../logout.php" class="nav-item" style="color: #ff4444;">
                <i class="fas fa-sign-out-alt"></i> Salir
            </a>
        </div>
    </nav>
</aside>
