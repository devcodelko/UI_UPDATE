<?php
/**
 * Varion Consulting - Built-in PHP Development Server Router
 * Used when running via: php -S localhost:8000 router.php
 */
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Serve direct static files (images, css, js) as-is
if ($uri !== '/' && file_exists(__DIR__ . $uri) && !is_dir(__DIR__ . $uri)) {
    return false;
}

// Redirect direct .php requests to extensionless (GET/HEAD only)
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && preg_match('/\.php$/', $uri)) {
    $cleanUri = preg_replace('/\.php$/', '', $uri);
    $query = !empty($_SERVER['QUERY_STRING']) ? ('?' . $_SERVER['QUERY_STRING']) : '';
    header('Location: ' . $cleanUri . $query, true, 301);
    exit;
}

// Check root index
if ($uri === '/' || $uri === '' || $uri === '/index') {
    require __DIR__ . '/index.php';
    exit;
}

// Check admin index
if ($uri === '/admin' || $uri === '/admin/' || $uri === '/admin/index') {
    require __DIR__ . '/admin/index.php';
    exit;
}

// Check root PHP file
if (file_exists(__DIR__ . $uri . '.php')) {
    require __DIR__ . $uri . '.php';
    exit;
}

// Check admin PHP file
if (file_exists(__DIR__ . '/admin' . $uri . '.php')) {
    require __DIR__ . '/admin' . $uri . '.php';
    exit;
}

// Dynamic Custom Pages fallback
if (preg_match('/^\/([A-Za-z0-9\-_]+)\/?$/', $uri, $m)) {
    $_GET['slug'] = $m[1];
    require __DIR__ . '/page.php';
    exit;
}

// Default fallback
return false;
