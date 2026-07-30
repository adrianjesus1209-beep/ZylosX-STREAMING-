<?php
// background_image_processor.php

// Ensures script is run from CLI only
if (php_sapi_name() !== 'cli') {
    exit('Access Denied');
}

if (!isset($argv[1])) {
    exit('Missing image path argument.');
}

$imgPath = $argv[1];

if (!file_exists($imgPath)) {
    exit("File not found: " . $imgPath);
}

// Ensure the extension exists
$info = pathinfo($imgPath);
if (!isset($info['extension'])) {
    exit("File has no extension: " . $imgPath);
}

$ext = strtolower($info['extension']);
if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
    exit("Unsupported extension: " . $ext);
}

$baseName = $info['dirname'] . DIRECTORY_SEPARATOR . $info['filename'];
$avifPath = $baseName . '.avif';
$webpPath = $baseName . '.webp';

// We try to use Imagick if available, else fallback to GD (GD avif is slow, but at least it will happen in background)
$imagickAvailable = extension_loaded('imagick') && class_exists('Imagick');

try {
    if ($imagickAvailable) {
        $imagickClass = '\Imagick';
        /** @var mixed $image */
        $image = new $imagickClass($imgPath);
        
        // Generate WebP
        if (!file_exists($webpPath)) {
            $webpImage = clone $image;
            $webpImage->setImageFormat('webp');
            $webpImage->setImageCompressionQuality(80);
            $webpImage->setOption('webp:lossless', 'false');
            $webpImage->writeImage($webpPath);
            $webpImage->clear();
        }

        // Generate AVIF (requires ImageMagick compiled with libheif/libavif)
        if (!file_exists($avifPath) && in_array('AVIF', $imagickClass::queryFormats())) {
            $avifImage = clone $image;
            $avifImage->setImageFormat('avif');
            // Advanced AVIF compression args if needed
            $avifImage->setImageCompressionQuality(65); 
            $avifImage->writeImage($avifPath);
            $avifImage->clear();
        }
        
        $image->clear();
        
    } else {
        // Fallback to GD
        switch ($ext) {
            case 'jpg':
            case 'jpeg':
                $img = @imagecreatefromjpeg($imgPath);
                break;
            case 'png':
                $img = @imagecreatefrompng($imgPath);
                break;
            case 'webp':
                $img = @imagecreatefromwebp($imgPath);
                break;
            default:
                $img = false;
        }

        if ($img !== false) {
            // Generate WebP
            if (!file_exists($webpPath) && function_exists('imagewebp')) {
                // For PNGs preserve transparency
                if ($ext === 'png') {
                    imagepalettetotruecolor($img);
                    imagealphablending($img, true);
                    imagesavealpha($img, true);
                }
                imagewebp($img, $webpPath, 80);
            }

            // Generate AVIF
            if (!file_exists($avifPath) && function_exists('imageavif')) {
                // Set truecolor for AVIF 
                imagepalettetotruecolor($img);
                imageavif($img, $avifPath, 65);
            }

            imagedestroy($img);
        }
    }
} catch (Exception $e) {
    // Log error in production, e.g. error_log($e->getMessage());
    exit("Error processing image: " . $e->getMessage());
}

exit(0);
