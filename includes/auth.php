<?php
// includes/auth.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getAuthLevel() {
    if (!isLoggedIn()) return 0;
    
    static $cache = null;
    if ($cache !== null) return $cache;
    
    global $pdo;
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $role = $stmt->fetchColumn() ?: 'Miembro';
    
    $_SESSION['role'] = $role;

    if ($role === 'Super Admin' || $role === 'Senior Admin' || $role === 'Admin') return $cache = 3;
    if ($role === 'Staff') return $cache = 2;
    if ($role === 'Miembro') return $cache = 1;
    
    // Legacy support
    if ($role === 'admin') return $cache = 3;
    if ($role === 'staff' || $role === 'moderator' || $role === 'editor') return $cache = 2;
    return $cache = 1;
}

function getRolePower($role) {
    // Default powers: 
    // 10 = Super Admin (Root)
    // 9 = Senior Admin
    // 8 = Junior Admin
    // 5 = Staff
    // 1 = Miembro
    $clean_role = strtolower(trim($role));
    switch($clean_role) {
        case 'super admin': return 10;
        case 'senior admin': return 9;
        case 'staff': return 5;
        case 'miembro': return 1;
        
        // Legacy
        case 'admin': return 8;
        case 'moderator': case 'editor': return 5;
        default: return 1;
    }
}

function canModifyUser($targetUserId) {
    if (!isLoggedIn()) return false;
    
    global $pdo;
    
    // Always fetch current user's role and target's role from DB for absolute truth
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $myRole = $stmt->fetchColumn() ?: 'Miembro';
    
    $stmt->execute([$targetUserId]);
    $targetRole = $stmt->fetchColumn() ?: 'Miembro';
    
    $myPower = getRolePower($myRole);
    $targetPower = getRolePower($targetRole);
    
    // 1. Super Admin Rule: Power over anyone strictly lower (Power < 10)
    // We compare strings first for case-insensitivity or specific names
    if (trim($myRole) === 'Super Admin') {
        return $targetPower < 10;
    }
    
    // 2. Standard Admin Rule: Power ONLY over Staff and Miembros (Power < 8)
    if (stripos($myRole, 'Admin') !== false) {
        return $targetPower < 8;
    }
    
    return false;
}

function isAdmin() {
    return getAuthLevel() === 3;
}

function isStaff() {
    return getAuthLevel() >= 2;
}

function requireLogin() {
    if (!isLoggedIn()) {
        $path = (strpos($_SERVER['PHP_SELF'], 'admin') !== false) ? '../index.php' : 'index.php';
        header("Location: $path");
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        if (isStaff()) {
            http_response_code(403);
            die("<div style='font-family: sans-serif; text-align: center; padding: 50px;'><h1>Error 403: Acceso Denegado</h1><p>No tienes privilegios suficientes para acceder a esta sección.</p><a href='index.php'>Volver al Panel</a></div>");
        } else {
            header("Location: ../index.php");
            exit();
        }
    }
}

function requireStaff() {
    requireLogin();
    if (!isStaff()) {
        header("Location: ../index.php");
        exit();
    }
}
?>
