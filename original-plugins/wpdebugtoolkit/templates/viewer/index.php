<?php
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'; frame-ancestors 'none'");
}

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__FILE__) . '/');
}

$viewer_version = defined('DBTK_VERSION') ? DBTK_VERSION : '1.0.0';
$cache_bust = @filemtime(__DIR__ . '/assets/index.js') ?: time();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Debug Toolkit Viewer</title>
    <link href="./assets/style.css?v=<?php echo $cache_bust; ?>" rel="stylesheet">
</head>
<body>
    <div id="root"></div>
    <script type="module" src="./assets/index.js?v=<?php echo $cache_bust; ?>"></script>
</body>
</html> 