<?php
// includes/footer.php
?>
<footer class="main-footer">
    <div class="section-container" style="padding: 1.1rem 2rem;">
        <div class="footer-compact-row">
            <div class="footer-info">
            <div style="height: 45px; display: flex; align-items: center; margin-right: 15px;">
                <img src="logos/Logo_modo_oscuro.avif" class="main-logo" style="height: 100%; width: auto;">
            </div>
            <div class="footer-text-group">
                <span class="footer-copyright">
                    <span class="copyright-symbol">&copy;</span> <?php echo date('Y'); ?> ZylosX.
                </span>
                <span class="footer-dev-note">
                    Desarrollado por una sola persona para fans 
                    <span class="footer-x-mark">X</span>
                </span>
            </div>
            </div>
            
            <div class="footer-legal-links">
                <a href="index.php?page=terms" class="footer-pill-btn">Términos y condiciones</a>
                <a href="index.php?page=privacy" class="footer-pill-btn">Política de privacidad</a>
            </div>
        </div>
    </div>
</footer>

<!-- App Bottom Navigation (Hybrid Mobile/Tablet) -->
<nav class="app-bottom-nav">
    <a href="index.php?page=home" class="bottom-nav-item <?php echo (empty($_GET['page']) || $_GET['page'] === 'home' ? 'active' : ''); ?>">
        <i class="fas fa-home"></i>
        <span>Inicio</span>
    </a>
    <a href="index.php?page=catalog" class="bottom-nav-item <?php echo (isset($_GET['page']) && $_GET['page'] === 'catalog' ? 'active' : ''); ?>">
        <i class="fas fa-layer-group"></i>
        <span>Catálogo</span>
    </a>
    <a href="index.php?page=schedule" class="bottom-nav-item <?php echo (isset($_GET['page']) && $_GET['page'] === 'schedule' ? 'active' : ''); ?>">
        <i class="far fa-calendar-alt"></i>
        <span>Horario</span>
    </a>
    <a href="index.php?page=lists" class="bottom-nav-item <?php echo (isset($_GET['page']) && $_GET['page'] === 'lists' ? 'active' : ''); ?>">
        <i class="fas fa-list"></i>
        <span>Mis Listas</span>
    </a>
    <?php if(isLoggedIn()): ?>
    <a href="javascript:void(0)" onclick="toggleOverlay('mobile-profile-overlay')" class="bottom-nav-item <?php echo (isset($_GET['page']) && $_GET['page'] === 'profile' ? 'active' : ''); ?>">
        <i class="far fa-user"></i>
        <span>Mi cuenta</span>
    </a>
    <?php else: ?>
    <a href="javascript:void(0)" onclick="toggleOverlay('login-overlay')" class="bottom-nav-item">
        <i class="far fa-user"></i>
        <span>Ingresar</span>
    </a>
    <?php endif; ?>
</nav>

<?php if(isLoggedIn()): ?>
<!-- Mobile Profile Overlay -->
<div id="mobile-profile-overlay" class="overlay-container" style="display: none; align-items: flex-end;">
    <div class="overlay-content profile-mobile-modal">
        <div class="profile-mobile-header-actions">
            <button class="close-overlay" onclick="toggleOverlay('mobile-profile-overlay')">&times;</button>
        </div>
        <div class="dropdown-menu-v2 mobile-menu-override">
            <div class="menu-header-v2">
                <div class="header-avatar-wrapper">
                    <?php if (isset($headAvatar) && $headAvatar === (isset($defaultAvatar) ? $defaultAvatar : 'assets/images/avatar.png')): ?>
                        <div class="default-avatar-icon" style="font-size: 1.5rem; border-radius: 50%; border: 2px solid var(--accent); box-shadow: 0 0 15px rgba(var(--accent-rgb), 0.3);">
                            <i class="fas fa-user"></i>
                        </div>
                    <?php elseif(isset($finalHeadSrc)): ?>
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
            
            <div class="menu-items-v2" style="margin-top: 15px;">
                <?php if(isAdmin()): ?>
                    <a href="admin/index.php" class="item-admin"><i class="fas fa-user-shield"></i> Panel Admin</a>
                <?php endif; ?>
                <a href="index.php?page=profile"><i class="fas fa-user"></i> Mi Cuenta</a>
                <a href="index.php?page=lists"><i class="fas fa-list"></i> Mis Listas</a>
                <div class="menu-divider-v2"></div>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
