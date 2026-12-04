<?php
/**
 * routes/: ew_app_routes.php + dispatch.php only (single map).
 * web root: thin symlinks (T) → routes/dispatch.php until Nginx uses dispatch directly.
 * Usage: php routes/regenerate.php
 */
$webRoot = dirname(__DIR__);
$routesDir = __DIR__;

$map = array();
$moduleMap = array();
$it = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator($webRoot . '/modules', FilesystemIterator::SKIP_DOTS)
);
foreach ($it as $file) {
	if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
		continue;
	}
	$rel = str_replace('\\', '/', substr($file->getPathname(), strlen($webRoot) + 1));
	if (substr_count($rel, '/') !== 3 || strpos($rel, 'modules/') !== 0) {
		continue;
	}
	$parts = explode('/', $rel);
	$mod = $parts[1];
	$name = $file->getFilename();
	$map[$name] = $rel;
	$moduleMap[$mod . '/' . $name] = $rel;
}
ksort($map);
ksort($moduleMap);

$lines = array(
	'<?php',
	'/** Auto-generated: module/script.php and script.php => path under EW_WEB_ROOT. */',
	'return array(',
);
foreach ($moduleMap as $key => $rel) {
	$lines[] = "\t" . var_export($key, true) . ' => ' . var_export($rel, true) . ',';
}
foreach ($map as $name => $rel) {
	$lines[] = "\t" . var_export($name, true) . ' => ' . var_export($rel, true) . ',';
}
$lines[] = ');';
$lines[] = '';

$mapFile = $routesDir . '/ew_app_routes.php';
if (file_put_contents($mapFile, implode("\n", $lines) . "\n") === false) {
	fwrite(STDERR, "write failed: $mapFile\n");
	exit(1);
}

$keepInRoutes = array('regenerate.php', 'dispatch.php', 'ew_app_routes.php');
$removed = 0;
foreach (glob($routesDir . '/*.php') ?: array() as $path) {
	$name = basename($path);
	if (in_array($name, $keepInRoutes, true)) {
		continue;
	}
	if (@unlink($path)) {
		$removed++;
	}
}

$keepAtRoot = array(
	'index.php', 'login.php', 'logout.php', 'forgot_password.php',
	'fetch_details.php', 'save_details.php', 'profile_settings.php', 'profile_settings_save.php',
	'appMail.php', 'autocomplete_list.php', 'bill_wise_data.php', 'expense.php',
	'expense_category.php', 'expense_list.php', 'expense_report.php', 'expense_setup.php',
	'expense_vendor.php', 'import_india_city_master_cli.php', 'mcon.php', 'pdf.php',
	'petty_cash_local.php', 'rating.php', 'user-dashboard.php',
);

$noRootLinks = getenv('EW_NO_ROOT_LINKS') === '1' || getenv('EW_NO_ROOT_LINKS') === 'true';
$dispatchLink = 'routes/dispatch.php';
$links = 0;
$errors = 0;

foreach (array_keys($map) as $name) {
	if (in_array($name, $keepAtRoot, true)) {
		continue;
	}
	$rootPath = $webRoot . '/' . $name;
	if ($noRootLinks) {
		if (is_link($rootPath)) {
			@unlink($rootPath);
		}
		continue;
	}
	if (is_link($rootPath) || is_file($rootPath)) {
		@unlink($rootPath);
	}
	if (@symlink($dispatchLink, $rootPath) === false) {
		fwrite(STDERR, "symlink failed: $rootPath\n");
		$errors++;
		continue;
	}
	$links++;
}

echo count($map) . " routes in ew_app_routes.php; removed $removed copies in routes/; root → dispatch.php links: $links\n";
if ($noRootLinks) {
	echo "Nginx can use routes/dispatch.php only (see IT-HANDOFF-ADMIN-URL-AND-ROUTING.md)\n";
}
exit($errors > 0 ? 1 : 0);