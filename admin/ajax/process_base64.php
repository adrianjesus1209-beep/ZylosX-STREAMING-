<?php
/**
 * Helper to process Base64 encoded Canvas WebP images.
 * Can be included by other PHP files so they can seamlessly integrate it into their POST handlers.
 */
function processBase64Upload($base64Data, $destinationFolder = 'uploads/posters', $prefix = 'img_') {
    // Check if it's actually a base64 encoded image
    if (empty($base64Data) || !str_starts_with($base64Data, 'data:image/')) {
        return $base64Data; // Return as-is (e.g. if it's just a normal http URL or already a path)
    }

    try {
        list($typeStr, $data) = explode(';', $base64Data);
        list(, $data)      = explode(',', $data);
        $data = base64_decode($data);
        
        if ($data === false) {
            return $base64Data;
        }

        // Ensure the directory exists
        $absoluteDir = __DIR__ . '/../../' . $destinationFolder;
        if (!is_dir($absoluteDir)) {
            mkdir($absoluteDir, 0755, true);
        }

        // Generate a unique filename
        $filename = uniqid($prefix . time() . '_') . '.webp';
        $finalPath = $destinationFolder . '/' . $filename;
        $absolutePath = $absoluteDir . '/' . $filename;

        // Save the file
        file_put_contents($absolutePath, $data);

        return $finalPath; // The relative path we save in the DB (e.g. uploads/posters/img_123.webp)
    } catch (Exception $e) {
        error_log("Base64 WebP Upload Error: " . $e->getMessage());
        return $base64Data;
    }
}
?>
