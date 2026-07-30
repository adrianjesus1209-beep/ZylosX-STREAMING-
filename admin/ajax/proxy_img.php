<?php
// Simple image proxy for ZylosX Admin to bypass hotlinking protection
require_once '../../config/db.php';
require_once '../../includes/auth.php';

// Allow access if session exists OR if specifically coming from the local site (Referer check)
$is_local = isset($_SERVER['HTTP_REFERER']) && (strpos($_SERVER['HTTP_REFERER'], @$_SERVER['HTTP_HOST']) !== false);

if (!isStaff() && !$is_local) {
    header('HTTP/1.1 403 Forbidden');
    header('X-Proxy-Error: AUTH_REQUIRED');
    exit('Error 403: Sesión administrativa requerida para el proxy.');
}

$url = isset($_GET['url']) ? $_GET['url'] : '';

if (empty($url)) {
    exit('No URL provided');
}

// Security: Only allow common video/image server domains
$allowed_domains = [
    'doodcdn.co', 'streamwish.to', 'filemoon.sx', 'voe.sx', 'myvidplay.com', 
    'vidplay.online', 'vidmoly.to', 'movsh.to', 'vidhide.pro', 'vidhide.bz',
    'playmogo.com', 'mogoer.com', 'wsrv.nl', 'weserv.nl',
    'images.weserv.nl',
    'ibb.co', 'i.ibb.co', 'googleusercontent.com', 'imgur.com', 'imageshack.com',
    'myanimelist.net', 'img1.ak.crunchyroll.com'
];
$parsed_url = parse_url($url);
$host = isset($parsed_url['host']) ? $parsed_url['host'] : '';

$is_allowed = false;
foreach($allowed_domains as $domain) {
    if (strpos($host, $domain) !== false) {
        $is_allowed = true;
        break;
    }
}

// Deep Scan Mode (Scraping the embed for a poster)
if (isset($_GET['scan']) && $is_allowed) {
    $referer_base = 'https://' . $host . '/';
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36');
    curl_setopt($ch, CURLOPT_REFERER, $referer_base);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
        'Accept-Language: es-ES,es;q=0.9,en;q=0.8',
        'Cache-Control: no-cache',
        'Origin: ' . $referer_base,
        'Sec-Fetch-Dest: iframe',
        'Sec-Fetch-Mode: navigate',
        'Sec-Fetch-Site: same-origin',
        'Upgrade-Insecure-Requests: 1',
    ]);
    $html = curl_exec($ch);
    curl_close($ch);

    if ($html) {
        $patterns = [
            '/["\']poster["\']\s*:\s*["\'](https?:[^"\']+)["\']/i',
            '/["\']image["\']\s*:\s*["\'](https?:[^"\']+)["\']/i',
            '/["\']thumbnail["\']\s*:\s*["\'](https?:[^"\']+)["\']/i',
            '/["\']cover["\']\s*:\s*["\'](https?:[^"\']+)["\']/i',
            '/og:image["\'] content=["\'](https?:[^"\']+)["\']/i',
            '/poster=["\'](https?:[^"\']+)["\']/i',
        ];
        $found_url = null;
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $html, $matches)) {
                $found_url = $matches[1];
                break;
            }
        }
        if ($found_url) {
            if (strpos($found_url, '//') === 0) $found_url = 'https:' . $found_url;
            echo json_encode(['success' => true, 'thumbnail' => $found_url]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Poster not found', 'html_len' => strlen($html)]);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Could not fetch page']);
    }
    exit;
}

if (!$is_allowed && strpos($host, 'placehold.co') === false) {
    exit('Domain not allowed');
}

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
curl_setopt($ch, CURLOPT_ENCODING, ""); // Handle gzip
curl_setopt($ch, CURLOPT_REFERER, 'https://' . $host . '/'); 
curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/123.0.0.0 Safari/537.36');
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Accept: image/avif,image/webp,image/apng,image/svg+xml,image/*,*/*;q=0.8',
    'Accept-Language: es-ES,es;q=0.9,en;q=0.8',
    'Cache-Control: no-cache',
    'Pragma: no-cache',
    'Sec-Fetch-Dest: image',
    'Sec-Fetch-Mode: no-cors',
    'Sec-Fetch-Site: same-site',   // Changed from cross-site to same-site
]);

$image_data = curl_exec($ch);
$content_type = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($image_data && $http_code === 200) {
    header('Content-Type: ' . $content_type);
    echo $image_data;
} else {
    header('HTTP/1.0 404 Not Found');
    echo 'Image not found (HTTP ' . $http_code . ')';
}
?>
