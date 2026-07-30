<?php
// ajax/get_themes.php
require_once '../config/db.php';

try {
    $stmt = $pdo->query("SELECT * FROM themes WHERE is_active = 1 ORDER BY id ASC");
    $themes = $stmt->fetchAll();

    if (empty($themes)) {
        echo "<p style='color: var(--text-secondary);'>No hay temas configurados.</p>";
    } else {
        foreach ($themes as $theme) {
            $prev = !empty($theme['preview_image']) ? $theme['preview_image'] : 'https://placehold.co/100x100?text=' . $theme['name'];
            $theme_class = 'theme-' . $theme['theme_id'];
            echo "
            <div class='theme-grid-item " . $theme_class . "' onclick='setTheme(\"" . htmlspecialchars($theme['theme_id']) . "\")'>
                <div class='theme-grid-preview'>
                    <img src='" . htmlspecialchars($prev) . "' alt='" . htmlspecialchars($theme['name']) . "'>
                </div>
                <span>" . htmlspecialchars($theme['name']) . "</span>
            </div>";
        }
    }
} catch (Exception $e) {
    echo "<p>Error: " . $e->getMessage() . "</p>";
}
?>
