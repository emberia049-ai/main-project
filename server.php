<?php

/**
 * Laravel - A PHP Framework For Web Artisans
 *
 * @package  Laravel
 * @author   Taylor Otwell <taylor@laravel.com>
 */

$uri = urldecode(
    parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)
);

// If request starts with /public/, serve the static file directly from public directory with high-performance caching
if (str_starts_with($uri, '/public/')) {
    $relativePath = substr($uri, 8);
    $filePath = __DIR__.'/public/'.$relativePath;

    if (file_exists($filePath) && !is_dir($filePath)) {
        $mimeTypes = [
            'css'   => 'text/css',
            'js'    => 'application/javascript',
            'png'   => 'image/png',
            'jpg'   => 'image/jpeg',
            'jpeg'  => 'image/jpeg',
            'gif'   => 'image/gif',
            'webp'  => 'image/webp',
            'svg'   => 'image/svg+xml',
            'ico'   => 'image/x-icon',
            'otf'   => 'font/otf',
            'ttf'   => 'font/ttf',
            'woff'  => 'font/woff',
            'woff2' => 'font/woff2',
            'json'  => 'application/json',
        ];

        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $contentType = $mimeTypes[$extension] ?? (mime_content_type($filePath) ?: 'application/octet-stream');

        $mtime = filemtime($filePath);
        $size = filesize($filePath);
        $etag = '"' . md5($filePath . $mtime . $size) . '"';

        // HTTP/304 Not Modified conditional check
        if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim($_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
            http_response_code(304);
            exit;
        }

        header('Content-Type: '.$contentType);
        header('Content-Length: '.$size);
        header('Etag: '.$etag);
        header('Cache-Control: public, max-age=31536000, immutable');
        header('X-Content-Type-Options: nosniff');
        header('Access-Control-Allow-Origin: *');
        readfile($filePath);
        exit;
    }
}

if ($uri !== '/' && file_exists(__DIR__.'/public'.$uri) && !is_dir(__DIR__.'/public'.$uri)) {
    return false;
}

if (file_exists(__DIR__.'/public/index.php')) {
    require_once __DIR__.'/public/index.php';
} else {
    require_once __DIR__.'/index.php';
}
