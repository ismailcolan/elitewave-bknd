<?php
$ew_favicon = 'images/elw_360_32_32-1.png';
if (defined('site_path') && isset($_SERVER['REQUEST_URI']) && strpos($_SERVER['REQUEST_URI'], '/web/') === 0) {
	$ew_favicon = '/web/images/elw_360_32_32-1.png';
} elseif (defined('site_path') && trim((string) site_path) !== '') {
	$ew_favicon = rtrim((string) site_path, '/') . '/images/elw_360_32_32-1.png';
}
?>
<link rel="shortcut icon" href="<?php echo htmlspecialchars($ew_favicon, ENT_QUOTES, 'UTF-8'); ?>">
<title>Elite Wave 360</title>
