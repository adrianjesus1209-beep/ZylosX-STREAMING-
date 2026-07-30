<?php
// views/schedule.php
require_once 'config/db.php';

$days = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
$current_day = isset($_GET['day']) ? $_GET['day'] : $days[date('N') - 1]; // Default to today

// Fetch content scheduled for the current day
$stmt = $pdo->prepare("SELECT id, poster, title, type, broadcast_time, description FROM content WHERE broadcast_day = ? AND status IN ('ongoing', 'upcoming') AND publication_status = 'published' ORDER BY title ASC");
$stmt->execute([$current_day]);
$schedule_items = $stmt->fetchAll();

$type_map = TYPE_LABELS;
?>
<section class="section-container">
    <h1>Horario</h1>
    <div class="alert warn" style="margin: 1.5rem 0; padding: 1rem; background: rgba(255, 193, 7, 0.1); border-left: 4px solid #ffc107; border-radius: 4px;">
        <p style="color: #ffc107; font-size: 0.9rem;"><strong>Aviso:</strong> Los horarios que se muestran aquí son referenciales y pueden variar.</p>
    </div>

    <div class="day-selector">
        <?php foreach($days as $index => $day): ?>
            <a href="index.php?page=schedule&day=<?php echo urlencode($day); ?>" 
               class="day-btn <?php echo $current_day == $day ? 'active' : ''; ?>"
               style="text-decoration: none;">
               <?php echo $day; ?>
            </a>
        <?php endforeach; ?>
        <span style="margin-left: auto; color: var(--text-secondary); font-size: 0.9rem;">Hora local: <strong id="local-clock">--:-- --</strong></span>
    </div>

    <script>
    function updateClock() {
        const now = new Date();
        const options = { hour: '2-digit', minute: '2-digit', hour12: true };
        const timeStr = now.toLocaleTimeString('es-ES', options);
        document.getElementById('local-clock').textContent = timeStr;
    }
    updateClock();
    setInterval(updateClock, 30000); // Update every 30 seconds
    </script>

    <div class="content-grid">
        <?php if(empty($schedule_items)): ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 4rem; color: var(--text-secondary); background: rgba(255,255,255,0.02); border-radius: 12px; border: 1px dashed var(--border);">
                <i class="fas fa-calendar-times" style="font-size: 3.5rem; display: block; margin-bottom: 1.5rem; opacity: 0.5;"></i>
                <h3 style="color: var(--text-primary); margin-bottom: 0.5rem;">No hay animes programados</h3>
                <p>Aún no hay contenido en emisión configurado para el día <strong><?php echo htmlspecialchars($current_day); ?></strong>.</p>
            </div>
        <?php else: ?>
            <?php foreach($schedule_items as $item): ?>
                <div class="card">
                    <a href="index.php?page=details&id=<?php echo $item['id']; ?>" style="text-decoration: none; color: inherit;">
                        <div class="card-img-container">
                            <img src="<?php echo $item['poster'] ?: 'https://placehold.co/220x320?text=No+Poster'; ?>" 
                                 alt="<?php echo htmlspecialchars($item['title']); ?>"
                                 onerror="this.src='https://placehold.co/220x320?text=No+Disponible'">
                            
                            <span class="type-badge type-badge-bottom"><?php echo $type_map[$item['type']] ?? ucfirst($item['type']); ?></span>
                            
                            <?php if(!empty($item['broadcast_time'])): ?>
                                <span class="broadcast-badge">
                                    <i class="fas fa-clock"></i> 
                                    <?php echo date("g:i a", strtotime($item['broadcast_time'])); ?>
                                </span>
                            <?php endif; ?>
                            
                            <div class="card-overlay">
                                <div class="overlay-info">
                                    <span class="overlay-type"><?php echo ucfirst($item['type']); ?></span>
                                    <h3 class="overlay-title"><?php echo htmlspecialchars($item['title']); ?></h3>
                                    <p class="overlay-desc"><?php echo htmlspecialchars(mb_strimwidth($item['description'], 0, 100, "...")); ?></p>
                                    <div class="btn-play-mini">
                                        <i class="fas fa-play"></i> Ver ahora
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-info">
                            <div class="card-title"><?php echo htmlspecialchars($item['title']); ?></div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>


