<?php

const TYPE_LABELS = [
    'anime'   => 'TV Anime',
    'movie'   => 'Película',
    'series'  => 'Serie',
    'manga'   => 'Manga',
    'comic'   => 'Cómic',
    'book'    => 'Libro',
    'ova'     => 'OVA',
    'special' => 'Especial',
];

const STATUS_LABELS = [
    'ongoing'   => 'En emisión',
    'finished'  => 'Finalizado',
    'upcoming'  => 'Próximamente',
    'hiatus'    => 'En pausa',
];

const GENRE_LABELS = [
    'action'             => 'Acción',
    'adventure'          => 'Aventura',
    'sci-fi'             => 'Ciencia Ficción',
    'comedy'             => 'Comedia',
    'sports'             => 'Deportes',
    'drama'              => 'Drama',
    'fantasy'            => 'Fantasía',
    'mystery'            => 'Misterio',
    'slice of life'      => 'Recuentos de la Vida',
    'romance'            => 'Romance',
    'supernatural'       => 'Sobrenatural',
    'suspense'           => 'Suspenso',
    'horror'             => 'Terror',
    'school'             => 'Escolares',
    'thriller'           => 'Suspenso',
    'historical'         => 'Histórico',
    'seinen'             => 'Seinen',
    'shoujo'             => 'Shoujo',
    'shounen'            => 'Shounen',
    'mecha'              => 'Mecha',
    'isekai'             => 'Isekai',
    'psychological'      => 'Psicológico',
    'music'              => 'Música',
    'parody'             => 'Parodia',
    'military'           => 'Militar',
    'superpower'         => 'Superpoderes',
    'ecchi'              => 'Ecchi',
    'gore'               => 'Gore',
    'harem'              => 'Harem',
    'josei'              => 'Josei',
    'kids'               => 'Infantil',
    'magical girl'       => 'Mahou Shoujo',
    'martial arts'       => 'Artes Marciales',
    'police'             => 'Policiaco',
];

function display_type($type) {
    return TYPE_LABELS[$type] ?? ucfirst($type);
}

function display_status($status) {
    return STATUS_LABELS[$status] ?? ucfirst($status);
}

function display_genre($genre) {
    $low = mb_strtolower(trim($genre), 'UTF-8');
    return GENRE_LABELS[$low] ?? $genre;
}

if (!function_exists('time_elapsed_string_es')) {
    function time_elapsed_string_es($datetime) {
        if (!$datetime) return '';
        $now = new DateTime;
        $ago = new DateTime($datetime);
        $diff = $now->diff($ago);

        if ($diff->d == 0 && $diff->m == 0 && $diff->y == 0) {
            if ($diff->h > 0) return 'hace ' . $diff->h . ' h';
            if ($diff->i > 0) return 'hace ' . $diff->i . ' min';
            return 'hace momentos';
        }

        if ($diff->y > 0) return 'hace ' . $diff->y . ' años';
        if ($diff->days > 0) {
            if ($diff->days == 1) return 'hace 1 día';
            return 'hace ' . $diff->days . ' días';
        }
        return 'hace 0 días';
    }
}

function get_avatar_url($userId, $avatarFilename) {
    static $cache = [];
    $key = $userId . '|' . $avatarFilename;
    if (isset($cache[$key])) return $cache[$key];
    $path = 'uploads/avatars/' . $avatarFilename;
    if ($avatarFilename && file_exists($path) && !str_contains($avatarFilename, 'default')) {
        $cache[$key] = $path . '?v=' . filemtime($path);
    } else {
        $cache[$key] = 'assets/images/avatar.png';
    }
    return $cache[$key];
}
