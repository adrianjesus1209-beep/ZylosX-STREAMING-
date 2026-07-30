<?php
/**
 * crop_sprite.php - Sprite Sheet Frame Extractor for ZylosX Admin
 * Fetches a DoodStream/thumbcdn "splash" sprite sheet and crops it into individual frames
 */
require_once '../../config/db.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

requireStaff();


$url = isset($_GET['url']) ? trim($_GET['url']) : '';
$frame_index = isset($_GET['frame']) ? intval($_GET['frame']) : -1; // -1 = return all as JSON

if (empty($url)) {
    echo json_encode(['success' => false, 'error' => 'URL requerida']);
    exit;
}

// Only allow thumbcdn and doodcdn
$parsed = parse_url($url);
$host = $parsed['host'] ?? '';
$allowed = ['thumbcdn.com', 'doodcdn.co', 'img.doodcdn.co', 'playmogo.com', 'mogoer.com'];
$ok = false;
foreach ($allowed as $d) {
    if (strpos($host, $d) !== false) { $ok = true; break; }
}
if (!$ok) {
    echo json_encode(['success' => false, 'error' => 'Dominio no permitido']);
    exit;
}

// Fetch the sprite image
$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
    CURLOPT_REFERER => 'https://' . $host . '/',
    CURLOPT_HTTPHEADER => [
        'Accept: image/avif,image/webp,image/apng,image/*,*/*;q=0.8',
        'Accept-Language: es-ES,es;q=0.9,en;q=0.8',
        'Sec-Fetch-Dest: image',
        'Sec-Fetch-Mode: no-cors',
        'Sec-Fetch-Site: same-site',
    ],
]);
$image_data = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curl_err = curl_error($ch);
curl_close($ch);

if (!$image_data || $http_code !== 200) {
    echo json_encode(['success' => false, 'error' => "No se pudo descargar (HTTP $http_code). cURL: $curl_err"]);
    exit;
}

// Create GD image from raw data
$source = @imagecreatefromstring($image_data);
if (!$source) {
    echo json_encode(['success' => false, 'error' => 'No se pudo procesar la imagen. Puede que no sea un JPEG válido.']);
    exit;
}

$total_w = imagesx($source);
$total_h = imagesy($source);

// Auto-detect grid: DoodStream typically uses 4x4 or 5x5
// We check which grid size produces frames with a ~16:9 aspect ratio
function detectGrid($w, $h) {
    $candidates = [[4,4], [5,5], [3,4], [4,3], [5,4], [4,5], [6,4], [4,6], [3,3]];
    foreach ($candidates as [$cols, $rows]) {
        $fw = $w / $cols;
        $fh = $h / $rows;
        $ratio = $fw / $fh;
        // Accept if close to 16:9 (1.77) or 4:3 (1.33)
        if (abs($ratio - 1.777) < 0.2 || abs($ratio - 1.333) < 0.2) {
            return [$cols, $rows];
        }
    }
    return [4, 4]; // Default fallback
}

[$cols, $rows] = detectGrid($total_w, $total_h);
$frame_w = intval($total_w / $cols);
$frame_h = intval($total_h / $rows);
$total_frames = $cols * $rows;

// If requesting a single frame as JPEG (for direct img src)
if ($frame_index >= 0 && $frame_index < $total_frames) {
    $col = $frame_index % $cols;
    $row = intval($frame_index / $cols);
    
    $frame = imagecreatetruecolor($frame_w, $frame_h);
    imagecopy($frame, $source, 0, 0, $col * $frame_w, $row * $frame_h, $frame_w, $frame_h);
    
    header('Content-Type: image/jpeg');
    imagejpeg($frame, null, 88);
    imagedestroy($frame);
    imagedestroy($source);
    exit;
}

// Return all frames as base64 data URIs in JSON
$frames = [];
for ($i = 0; $i < $total_frames; $i++) {
    $col = $i % $cols;
    $row = intval($i / $cols);
    
    $frame = imagecreatetruecolor($frame_w, $frame_h);
    imagecopy($frame, $source, 0, 0, $col * $frame_w, $row * $frame_h, $frame_w, $frame_h);
    
    ob_start();
    imagejpeg($frame, null, 82);
    $jpeg_data = ob_get_clean();
    imagedestroy($frame);
    
    $frames[] = 'data:image/jpeg;base64,' . base64_encode($jpeg_data);
}

imagedestroy($source);

echo json_encode([
    'success' => true,
    'frames' => $frames,
    'grid' => ['cols' => $cols, 'rows' => $rows, 'total' => $total_frames],
    'frame_size' => ['w' => $frame_w, 'h' => $frame_h],
    'source_url' => $url
]);
