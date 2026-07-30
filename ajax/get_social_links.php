<?php
// ajax/get_social_links.php
require_once '../config/db.php';

try {
    $stmt = $pdo->query("SELECT * FROM social_links WHERE is_active = 1");
    $links = $stmt->fetchAll();

    if (empty($links)) {
        echo "<p style='color: var(--text-secondary);'>No hay contactos configurados.</p>";
    } else {
        $socials = [];
        $donations = [];
        
        $get_icon_html = function($name, $fallback_class) {
            $map = [
                'discord' => 'logos:discord-icon',
                'whatsapp' => 'logos:whatsapp-icon',
                'youtube' => 'logos:youtube-icon',
                'instagram' => 'skill-icons:instagram',
                'tiktok' => 'logos:tiktok-icon',
                'patreon' => 'logos:patreon',
                'paypal' => 'logos:paypal',
                'twitter' => 'logos:twitter',
                'x' => 'logos:twitter',
                'facebook' => 'logos:facebook',
                'telegram' => 'logos:telegram',
                'twitch' => 'logos:twitch',
                'github' => 'logos:github-icon'
            ];
            $key = strtolower(trim($name));
            if (isset($map[$key])) {
                $url = "https://api.iconify.design/" . $map[$key] . ".svg";
                return "<img src='{$url}' alt='{$name} logo' class='external-social-icon' loading='lazy'>";
            }
            return "<i class='" . htmlspecialchars($fallback_class) . "'></i>";
        };
        
        foreach ($links as $link) {
            $name_low = strtolower(trim($link['name']));
            if ($name_low === 'patreon' || $name_low === 'paypal') {
                $donations[] = $link;
            } else {
                $socials[] = $link;
            }
        }

        // Render Socials First
        foreach ($socials as $link) {
            $brand_class = 'social-' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $link['name']));
            echo "
            <a href='" . htmlspecialchars($link['url']) . "' target='_blank' class='social-item " . $brand_class . "'>
                " . $get_icon_html($link['name'], $link['icon']) . "
                <span>" . htmlspecialchars($link['name']) . "</span>
            </a>";
        }

        // Render Donations Section if not empty
        if (!empty($donations)) {
            echo '<div class="social-divider"><span>Donaciones</span></div>';
            foreach ($donations as $link) {
                $brand_class = 'social-' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $link['name']));
                echo "
                <a href='" . htmlspecialchars($link['url']) . "' target='_blank' class='social-item " . $brand_class . "'>
                    " . $get_icon_html($link['name'], $link['icon']) . "
                    <span>" . htmlspecialchars($link['name']) . "</span>
                </a>";
            }
        }
    }
} catch (Exception $e) {
    echo "<p>Error: " . $e->getMessage() . "</p>";
}
?>
