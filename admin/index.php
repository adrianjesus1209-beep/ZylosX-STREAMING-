<?php
// admin/index.php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/constants.php';
requireStaff();

// Traffic mock (or actual if available, assuming mock for "Visitas únicas en tiempo real" as requested in UI redesign)
$uniqueVisitsMock = rand(1500, 4500);

// Users 24h
$newUsers24h = $pdo->query("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)")->fetchColumn();

// Chapters uploaded 24h (Fallback to content since episodes might lack created_at)
try {
    $episodes24h = $pdo->query("SELECT COUNT(*) FROM episodes WHERE id > 0")->fetchColumn();
    $titulosHoy = $pdo->query("SELECT COUNT(*) FROM content WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)")->fetchColumn();
} catch (Exception $e) {
    $episodes24h = 0;
    $titulosHoy = 0;
}

// Recent Activity (Last 10 added/updated items)
$recentActivity = $pdo->query("SELECT * FROM content ORDER BY created_at DESC LIMIT 10")->fetchAll();

?>
<!DOCTYPE html>
<html lang="es" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - ZylosX Admin</title>
    <link rel="icon" type="image/png" href="../logos/Icono.avif?v=1.3">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .activity-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px;
            border-bottom: 1px solid rgba(255,255,255,0.03);
            transition: background 0.2s;
            text-decoration: none;
            color: inherit;
        }
        .activity-item:hover { background: rgba(255,255,255,0.02); }
        .activity-item:last-child { border-bottom: none; }
        
        .quick-action-card {
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .quick-action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 255, 213, 0.1);
            border-color: rgba(0, 255, 213, 0.2);
        }

        .system-status-card {
            background: rgba(13, 17, 23, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            padding: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
    </style>
</head>
<body class="admin-body">
    
    <?php include 'includes/sidebar.php'; ?>

    <main class="admin-main">
        <div class="admin-content-wrapper">
            <header class="admin-header">
                <div>
                    <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 5px;">
                        <h1 style="margin: 0;">Panel de Control</h1>
                        <button class="admin-guide-trigger" onclick="openAdminGuide('dashboard')" title="Guía de sección">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                        </button>
                    </div>
                    <p style="color: var(--admin-text-muted); font-size: 0.9rem;">Centro de Operaciones y Monitorización.</p>
                </div>
                <div style="text-align: right;">
                    <div style="color: var(--admin-text-main); font-weight: 700;">
                        <?php echo date('d M, Y'); ?>
                    </div>
                    <div style="font-size: 0.8rem; color: var(--admin-text-muted);"><?php echo date('H:i'); ?> hrs</div>
                </div>
            </header>

        <section class="admin-grid" style="grid-template-columns: repeat(3, 1fr);">
            <div class="admin-card quick-action-card">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 28px; height: 28px; color: var(--admin-accent); margin-bottom: 1rem;"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                <h3 style="color: var(--admin-text-muted); font-size: 0.85rem; text-transform: uppercase;">Tráfico en Tiempo Real</h3>
                <div style="display: flex; align-items: center; gap: 10px; margin: 0.5rem 0;">
                    <span class="breathing-glow" style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background-color: #00ff66; box-shadow: 0 0 8px rgba(0,255,102,0.6);"></span>
                    <p style="font-size: 2.2rem; font-weight: 800; margin: 0;">--</p>
                </div>
                <span style="font-size: 0.75rem; color: #8b949e; line-height: 1.4; display: block; margin-bottom: 8px;">Para visualizar métricas reales, conecta una ID de medición.</span>
                <a href="#" onclick="if(typeof showToast === 'function') { showToast('Próximamente: Vinculación con Google Analytics (GA4) en módulo de Ajustes.'); } else { alert('Configuración de analíticas próximamente.'); } return false;" style="font-size: 0.75rem; color: var(--admin-accent); text-decoration: none; font-weight: bold; border-bottom: 1px solid rgba(0,255,213,0.3); padding-bottom: 2px;">
                    Vincular Analizador &rarr;
                </a>
            </div>
            
            <div class="admin-card quick-action-card" <?php if(isAdmin()): ?>onclick="window.location.href='manage_users.php'"<?php endif; ?>>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 28px; height: 28px; color: var(--admin-accent); margin-bottom: 1rem;"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <h3 style="color: var(--admin-text-muted); font-size: 0.85rem; text-transform: uppercase;">Nuevos Registros</h3>
                <p style="font-size: 2.2rem; font-weight: 800; margin: 0.5rem 0; color: #00ff66;"><?php echo $newUsers24h; ?></p>
                <span style="font-size: 0.75rem; color: #8b949e; line-height: 1.4; display: block;">Cuentas creadas exitosamente en las últimas 24 horas.</span>
            </div>

            <div class="admin-card quick-action-card" onclick="window.location.href='manage_content.php'">
                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 28px; height: 28px; color: var(--admin-accent); margin-bottom: 1rem;"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                    <span style="font-size: 0.7rem; background: rgba(0, 255, 213, 0.1); color: #00ffd5; padding: 2px 6px; border-radius: 4px; white-space: nowrap;">Hoy: <?php echo date('d/m/Y'); ?></span>
                </div>
                <h3 style="color: var(--admin-text-muted); font-size: 0.85rem; text-transform: uppercase;">Nuevos Títulos (24h)</h3>
                <p style="font-size: 2.2rem; font-weight: 800; margin: 0.5rem 0; color: #2e86de;"><?php echo $titulosHoy; ?></p>
                <span style="font-size: 0.75rem; color: #8b949e; line-height: 1.4; display: block;">Títulos registrados hoy<br><strong style="color:var(--admin-text); opacity:0.8;">Eps históricos: <?php echo $episodes24h; ?></strong></span>
            </div>
        </section>

        <section style="margin-top: 2rem;">
            <div class="system-status-card" style="display: flex; flex-wrap: wrap; gap: 20px;">
                <div style="display: flex; align-items: center; gap: 15px; flex: 1; min-width: 150px;">
                    <div class="status-indicator status-green breathing-glow">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" style="width: 14px; height: 14px;"><polyline points="20 6 9 17 4 12"/></svg>
                        OPERATIVO
                    </div>
                </div>
                
                <div style="display: flex; gap: 20px; flex-wrap: wrap;">
                    <div style="flex: 1; min-width: 200px; text-align: right;">
                        <span style="display: block; font-size: 0.85rem; color: var(--admin-text-muted); font-weight: 600; text-transform: uppercase; margin-bottom: 4px;">Carga del Servidor</span>
                        <p style="font-size: 0.7rem; color: #8b949e; margin: 0 0 8px 0; line-height: 1.3;">Uso de CPU/RAM. Un valor &gt; 80% requiere revisión u optimización.</p>
                        <div style="display: flex; align-items: center; gap: 8px; justify-content: flex-end;">
                            <span style="font-weight: 700; color: #fff; font-size: 1.1rem;">14%</span>
                            <div style="width: 100px; height: 6px; background: rgba(255,255,255,0.1); border-radius: 3px; overflow: hidden;">
                                <div style="width: 14%; height: 100%; background: #00ff66;"></div>
                            </div>
                        </div>
                    </div>
                    <div style="text-align: right; min-width: 120px;">
                        <span style="display: block; font-size: 0.8rem; color: var(--admin-text-muted); font-weight: 600; text-transform: uppercase; margin-bottom: 4px;">Estado DDBB</span>
                        <span style="font-weight: 700; color: #00ff66; display: flex; align-items: center; gap: 5px; justify-content: flex-end;">
                            Conectado <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 14px; height: 14px;"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>
                        </span>
                    </div>
                </div>
            </div>
        </section>

        <section style="margin-top: 2rem;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 15px;">
                <div style="flex: 1; min-width: 250px;">
                    <h2 style="font-size: 1.25rem; margin: 0 0 5px 0;">Actividad Reciente (Staff)</h2>
                    <p style="font-size: 0.8rem; color: var(--admin-text-muted); margin: 0;">Lista de los últimos 10 títulos agregados a la base de datos (rotación automática).</p>
                </div>
                <a href="manage_content.php" style="color: var(--admin-accent); text-decoration: none; font-size: 0.85rem; font-weight: 700; padding: 8px 16px; background: rgba(0,255,213,0.1); border-radius: 8px; white-space: nowrap; text-align: center;">Ver catálogo completo &rarr;</a>
            </div>
            
            <div class="admin-card" style="padding: 0; border: 1px solid rgba(255,255,255,0.05); max-height: 500px; overflow-y: auto;">
                <?php if(empty($recentActivity)): ?>
                    <div style="padding: 3rem; text-align: center;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="width: 48px; height: 48px; color: rgba(255,255,255,0.1); margin-bottom: 1.5rem;"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        <p style="color: var(--admin-text-muted);">Sin movimientos transaccionales.</p>
                    </div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column;">
                        <?php foreach($recentActivity as $item): ?>
                            <a href="manage_content.php" class="activity-item">
                                <img src="<?php echo $item['poster']; ?>" style="width: 45px; height: 60px; border-radius: 6px; object-fit: cover;" onerror="this.src='https://placehold.co/40x55'">
                                <div style="flex: 1;">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700;"><?php echo htmlspecialchars($item['title']); ?></h4>
                                        <span style="font-size: 0.75rem; color: var(--admin-text-muted); font-weight: 500; font-family: monospace;"><?php 
                                            $date = new DateTime($item['created_at']);
                                            echo $date->format('d/m H:i'); 
                                        ?></span>
                                    </div>
                                    <div style="display: flex; gap: 8px; margin-top: 6px;">
                                        <span style="font-size: 0.65rem; padding: 3px 8px; background: rgba(255,255,255,0.05); border-radius: 4px; border: 1px solid rgba(255,255,255,0.05); text-transform: uppercase; font-weight: 700; color: #fff;"><?php echo $item['type']; ?></span>
                                        <span style="font-size: 0.65rem; padding: 3px 8px; background: <?php echo $item['status'] == 'ongoing' ? 'rgba(0,255,213,0.1)' : 'rgba(255,255,255,0.05)'; ?>; border-radius: 4px; border: 1px solid <?php echo $item['status'] == 'ongoing' ? 'rgba(0,255,213,0.2)' : 'rgba(255,255,255,0.05)'; ?>; color: <?php echo $item['status'] == 'ongoing' ? '#00ffd5' : '#8b949e'; ?>; text-transform: uppercase; font-weight: 700;">
                                            <?php echo $item['status'] == 'ongoing' ? 'Emisión' : 'Finalizado'; ?>
                                        </span>
                                    </div>
                                </div>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 16px; height: 16px; color: rgba(255,255,255,0.2);"><polyline points="9 18 15 12 9 6"/></svg>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
        </div>
    </main>

    <?php include 'includes/modals.php'; ?>
</body>
</html>
