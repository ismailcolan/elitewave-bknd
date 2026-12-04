<?php
/**
 * Front controller for module-based and legacy flat URLs:
 *   /admin/{module}/{script}.php  -> ew_module + ew_script
 *   /admin/{script}.php           -> ew_script (backward compatible)
 */
if (!defined('EW_WEB_ROOT')) {
	define('EW_WEB_ROOT', dirname(__DIR__));
}

$module = isset($_GET['ew_module']) ? trim((string) $_GET['ew_module']) : '';
$script = isset($_GET['ew_script']) ? trim((string) $_GET['ew_script']) : '';

if ($script === '') {
	$path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
	if ($path !== null && $path !== '') {
		if (preg_match('#^/(?:admin|web)/([a-z0-9_]+)/([A-Za-z0-9_\-\.]+\.php)$#', $path, $m)) {
			if ($module === '') {
				$module = $m[1];
			}
			$script = $m[2];
		} else {
			$script = basename($path);
		}
	}
}

if ($script === '' || !preg_match('/^[A-Za-z0-9_\-\.]+\.php$/', $script)) {
	http_response_code(404);
	exit('Not found');
}
if ($module !== '' && !preg_match('/^[a-z0-9_]+$/', $module)) {
	http_response_code(404);
	exit('Not found');
}

/** @var array<string,string> $routes */
$routes = require __DIR__ . '/ew_app_routes.php';

$relTarget = null;
if ($module !== '' && isset($routes[$module . '/' . $script])) {
	$relTarget = $routes[$module . '/' . $script];
} elseif ($module === '' && isset($routes[$script])) {
	$relTarget = $routes[$script];
}

if ($relTarget === null) {
	http_response_code(404);
	exit('Not found');
}

$target = EW_WEB_ROOT . '/' . $relTarget;
if (!is_file($target)) {
	http_response_code(404);
	exit('Not found');
}

chdir(EW_WEB_ROOT);
require $target;
