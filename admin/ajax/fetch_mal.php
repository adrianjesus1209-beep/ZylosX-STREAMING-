<?php
// admin/ajax/fetch_mal.php — Consulta Jikan API (MAL mirror) sin API Key
require_once '../../config/db.php';
require_once '../../includes/auth.php';
requireStaff();

header('Content-Type: application/json; charset=utf-8');

// Extraer MAL ID desde URL o número directo
$input = trim($_GET['mal'] ?? '');
if (empty($input)) {
    echo json_encode(['success' => false, 'message' => 'No se proporcionó URL o ID de MAL.']);
    exit;
}

// Detectar si es URL or ID puro
$mal_id = 0;
if (is_numeric($input)) {
    $mal_id = (int)$input;
} elseif (preg_match('/myanimelist\.net\/anime\/(\d+)/i', $input, $m)) {
    $mal_id = (int)$m[1];
}

if ($mal_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'No se pudo extraer un ID válido de MAL desde el enlace proporcionado.']);
    exit;
}

// Llamada a Jikan v4
$url = "https://api.jikan.moe/v4/anime/{$mal_id}";
$ctx = stream_context_create([
    'http' => [
        'timeout' => 8,
        'header'  => "User-Agent: ZylosX-Admin/1.0\r\n"
    ]
]);
$response = @file_get_contents($url, false, $ctx);

if ($response === false) {
    echo json_encode(['success' => false, 'message' => 'No se pudo conectar con la API de MyAnimeList. Verifica tu conexión o intenta en unos segundos.']);
    exit;
}

$data = json_decode($response, true);
if (!isset($data['data'])) {
    echo json_encode(['success' => false, 'message' => 'La API no devolvió datos válidos. El ID puede ser incorrecto.']);
    exit;
}

$a = $data['data'];

// ── Mapeo de tipo ─────────────────────────────────────────
$type_map = ['TV' => 'anime', 'Movie' => 'movie', 'OVA' => 'anime', 'ONA' => 'anime', 'Special' => 'anime'];
$type = $type_map[$a['type'] ?? ''] ?? 'anime';

// ── Mapeo de estado ────────────────────────────────────────
$status_raw = $a['status'] ?? '';
if (str_contains($status_raw, 'Currently Airing')) $status = 'ongoing';
elseif (str_contains($status_raw, 'Finished'))    $status = 'finished';
elseif (str_contains($status_raw, 'Upcoming') || str_contains($status_raw, 'Not yet')) $status = 'upcoming';
else                                               $status = 'finished';

// ── Temporada ──────────────────────────────────────────────
$season_map = ['winter' => 'Winter', 'spring' => 'Spring', 'summer' => 'Summer', 'fall' => 'Fall'];
$season = $season_map[strtolower($a['season'] ?? '')] ?? 'Winter';

// ── Géneros (filtramos los que tenemos en el sistema) ──────
$system_genres = [
    'Acción','Aventura','Comedia','Drama','Fantasía','Romance',
    'Ciencia Ficción','Terror','Suspenso','Misterio',
    'Sobrenatural','Psicológico','Histórico','Militar',
    'Mecha','Deportes','Artes Marciales','Magia',
    'Recuentos de la vida','Escolar','Isekai','Harem',
    'Ecchi','Música','Juegos','Parodia',
    'Shonen','Shojo','Seinen','Josei',
    'Gore','Vampiros','Idols','Carreras'
];
$genre_map = [
    'Action'           => 'Acción',
    'Adventure'        => 'Aventura',
    'Comedy'           => 'Comedia',
    'Drama'            => 'Drama',
    'Fantasy'          => 'Fantasía',
    'Romance'          => 'Romance',
    'Sci-Fi'           => 'Ciencia Ficción',
    'Science Fiction'  => 'Ciencia Ficción',
    'Horror'           => 'Terror',
    'Thriller'         => 'Suspenso',
    'Suspense'         => 'Suspenso',
    'Mystery'          => 'Misterio',
    'Supernatural'     => 'Sobrenatural',
    'Psychological'    => 'Psicológico',
    'Historical'       => 'Histórico',
    'History'          => 'Histórico',
    'Military'         => 'Militar',
    'Mecha'            => 'Mecha',
    'Sports'           => 'Deportes',
    'Martial Arts'     => 'Artes Marciales',
    'Magic'            => 'Magia',
    'Slice of Life'    => 'Recuentos de la vida',
    'School'           => 'Escolar',
    'Isekai'           => 'Isekai',
    'Harem'            => 'Harem',
    'Ecchi'            => 'Ecchi',
    'Music'            => 'Música',
    'Game'             => 'Juegos',
    'Parody'           => 'Parodia',
    'Shounen'          => 'Shonen',
    'Shoujo'           => 'Shojo',
    'Seinen'           => 'Seinen',
    'Josei'            => 'Josei',
    'Gore'             => 'Gore',
    'Vampire'          => 'Vampiros',
    'Idol'             => 'Idols',
    'Racing'           => 'Carreras',
];
$genres = [];
foreach (($a['genres'] ?? []) as $g) {
    $mapped = $genre_map[$g['name']] ?? null;
    if ($mapped && in_array($mapped, $system_genres)) $genres[] = $mapped;
}
foreach (($a['themes'] ?? []) as $g) {
    $mapped = $genre_map[$g['name']] ?? null;
    if ($mapped && in_array($mapped, $system_genres) && !in_array($mapped, $genres)) $genres[] = $mapped;
}

// ── Día de emisión ─────────────────────────────────────────
$day_map = ['Mondays'=>'Lunes','Tuesdays'=>'Martes','Wednesdays'=>'Miércoles','Thursdays'=>'Jueves','Fridays'=>'Viernes','Saturdays'=>'Sábado','Sundays'=>'Domingo'];
$broadcast_day = $day_map[$a['broadcast']['day'] ?? ''] ?? '';

// ── Respuesta final ────────────────────────────────────────
echo json_encode([
    'success'       => true,
    'mal_id'        => $mal_id,
    'title'         => $a['title'] ?? '',
    'title_english' => $a['title_english'] ?? ($a['title_japanese'] ?? ''),
    'type'          => $type,
    'status'        => $status,
    'season'        => $season,
    'year'          => $a['year'] ?? date('Y'),
    'genres'        => $genres,
    'poster'        => $a['images']['jpg']['large_image_url'] ?? '',
    'total_episodes'=> (int)($a['episodes'] ?? 0),
    'studio'        => implode(', ', array_column($a['studios'] ?? [], 'name')),
    'broadcast_day' => $broadcast_day,
    'broadcast_time'=> $a['broadcast']['time'] ?? '',
    'score'         => $a['score'] ? number_format((float)$a['score'], 2) : '',
    'duration'      => preg_replace('/[^0-9]/', '', $a['duration'] ?? ''),
    'synopsis'      => $a['synopsis'] ?? '',
    'mal_url'       => "https://myanimelist.net/anime/{$mal_id}",
]);
