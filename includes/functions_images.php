<?php
// includes/functions_images.php

/**
 * Helper to render <picture> tags for optimal image delivery (AVIF/WebP + Fallback).
 *
 * @param string $src Original image path (fallback)
 * @param string $alt Image description
 * @param string $class CSS classes for the img tag
 * @param string $id ID for the img tag
 * @param string $style Inline styles for the img tag
 * @param string $loading Loading attribute (lazy, eager)
 * @param string $fetchpriority Fetch priority (high, low, auto)
 * @return string HTML <picture> element
 */
function render_picture($src, $alt = '', $class = '', $id = '', $style = '', $loading = 'lazy', $fetchpriority = 'auto') {
    if (empty($src)) return '';
    
    // Fix for sprite crop endpoint (saved relative to admin folder)
    if (str_starts_with($src, 'ajax/crop_sprite.php')) {
        $src = 'admin/' . $src;
        // Proceed as external/proxy URL (don't attempt to find .webp/.avif variants)
        $attrs = [];
        if ($class) $attrs[] = "class='$class'";
        if ($id) $attrs[] = "id='$id'";
        if ($style) $attrs[] = "style='$style'";
        $attrs[] = "loading='$loading'";
        if ($fetchpriority !== 'auto') $attrs[] = "fetchpriority='$fetchpriority'";
        return "<img src='{$src}' alt='{$alt}' " . implode(' ', $attrs) . ">";
    }

    if (str_starts_with($src, 'http://') || str_starts_with($src, 'https://')) {
        $attrs = [];
        if ($class) $attrs[] = "class='$class'";
        if ($id) $attrs[] = "id='$id'";
        if ($style) $attrs[] = "style='$style'";
        $attrs[] = "loading='$loading'";
        if ($fetchpriority !== 'auto') $attrs[] = "fetchpriority='$fetchpriority'";
        return "<img src='{$src}' alt='{$alt}' " . implode(' ', $attrs) . ">";
    }

    $info = pathinfo($src);
    // Remove query params if any (e.g. ?v=123)
    $filename = explode('?', $info['filename'] ?? '')[0];
    $dirname = rtrim($info['dirname'] ?? '.', '/');
    
    // Construct base path without extension
    $base = $dirname . '/' . $filename;

    $attrs = [];
    if ($class) $attrs[] = "class='$class'";
    if ($id) $attrs[] = "id='$id'";
    if ($style) $attrs[] = "style='$style'";
    $attrs[] = "loading='$loading'";
    if ($fetchpriority !== 'auto') $attrs[] = "fetchpriority='$fetchpriority'";
    
    $attrStr = implode(' ', $attrs);
    
    $sources = '';
    static $exists_cache = [];
    if ($exists_cache["{$base}.avif"] ?? ($exists_cache["{$base}.avif"] = file_exists("{$base}.avif"))) {
        $sources .= "<source srcset='{$base}.avif' type='image/avif'>\n";
    }
    if ($exists_cache["{$base}.webp"] ?? ($exists_cache["{$base}.webp"] = file_exists("{$base}.webp"))) {
        $sources .= "<source srcset='{$base}.webp' type='image/webp'>\n";
    }

    return "
    <picture>
        {$sources}
        <img src='{$src}' alt='{$alt}' {$attrStr}>
    </picture>";
}

/**
 * Triggers background processing for an image
 */
function process_image_background($filePath) {
    if (!file_exists($filePath)) return false;
    
    $absolutePath = realpath($filePath);
    if (!$absolutePath) return false;
    
    // Asynchronous execution without blocking
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        pclose(popen('start /B php ' . __DIR__ . '/../background_image_processor.php ' . escapeshellarg($absolutePath), 'r'));
    } else {
        exec('php ' . __DIR__ . '/../background_image_processor.php ' . escapeshellarg($absolutePath) . ' > /dev/null 2>&1 &');
    }
    return true;
}
?>
