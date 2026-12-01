<?php
/**
 * RBAC schema ensure + seed. Safe to call repeatedly.
 */

require_once __DIR__ . '/rbac_config.php';
require_once __DIR__ . '/rbac_matrix.php';

function rbac_table_exists($conn, $table)
{
	static $cache = array();
	$table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
	if ($table === '') {
		return false;
	}
	if (array_key_exists($table, $cache)) {
		return $cache[$table];
	}
	$q = @mysqli_query($conn, "SHOW TABLES LIKE '" . mysqli_real_escape_string($conn, $table) . "'");
	$cache[$table] = ($q && mysqli_num_rows($q) > 0);
	return $cache[$table];
}

function rbac_tables_ready($conn)
{
	static $ready = null;
	if ($ready !== null) {
		return $ready;
	}
	$ready = rbac_table_exists($conn, 'ew_app_role')
		&& rbac_table_exists($conn, 'ew_app_module')
		&& rbac_table_exists($conn, 'ew_app_screen')
		&& rbac_table_exists($conn, 'ew_role_permission')
		&& rbac_table_exists($conn, 'ew_role_screen_permission')
		&& rbac_table_exists($conn, 'ew_rbac_setting');
	return $ready;
}

function rbac_ensure_schema($conn)
{
	$stmts = array(
		"CREATE TABLE IF NOT EXISTS ew_app_role (
			role_code VARCHAR(8) NOT NULL PRIMARY KEY,
			role_name VARCHAR(64) NOT NULL,
			status TINYINT NOT NULL DEFAULT 1,
			sort_order INT NOT NULL DEFAULT 0
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
		"CREATE TABLE IF NOT EXISTS ew_app_module (
			module_code VARCHAR(32) NOT NULL PRIMARY KEY,
			module_name VARCHAR(64) NOT NULL,
			sort_order INT NOT NULL DEFAULT 0,
			status TINYINT NOT NULL DEFAULT 1
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
		"CREATE TABLE IF NOT EXISTS ew_app_screen (
			screen_code VARCHAR(128) NOT NULL PRIMARY KEY,
			module_code VARCHAR(32) NOT NULL,
			screen_label VARCHAR(160) NOT NULL,
			page_script VARCHAR(128) NOT NULL,
			show_in_menu TINYINT NOT NULL DEFAULT 1,
			super_only TINYINT NOT NULL DEFAULT 0,
			sort_order INT NOT NULL DEFAULT 0,
			KEY idx_module (module_code)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
		"CREATE TABLE IF NOT EXISTS ew_role_permission (
			role_code VARCHAR(8) NOT NULL,
			module_code VARCHAR(32) NOT NULL,
			can_view TINYINT NOT NULL DEFAULT 0,
			can_create TINYINT NOT NULL DEFAULT 0,
			can_edit TINYINT NOT NULL DEFAULT 0,
			can_delete TINYINT NOT NULL DEFAULT 0,
			PRIMARY KEY (role_code, module_code)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
		"CREATE TABLE IF NOT EXISTS ew_role_screen_permission (
			role_code VARCHAR(8) NOT NULL,
			screen_code VARCHAR(128) NOT NULL,
			use_module_default TINYINT NOT NULL DEFAULT 1,
			can_view TINYINT NULL,
			can_create TINYINT NULL,
			can_edit TINYINT NULL,
			can_delete TINYINT NULL,
			PRIMARY KEY (role_code, screen_code)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
		"CREATE TABLE IF NOT EXISTS ew_super_page (
			page_script VARCHAR(128) NOT NULL PRIMARY KEY
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
		"CREATE TABLE IF NOT EXISTS ew_rbac_setting (
			setting_key VARCHAR(64) NOT NULL PRIMARY KEY,
			setting_value VARCHAR(255) NOT NULL DEFAULT ''
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
	);

	foreach ($stmts as $sql) {
		if (!mysqli_query($conn, $sql)) {
			return array('ok' => false, 'message' => mysqli_error($conn));
		}
	}

	return rbac_seed_defaults($conn);
}

function rbac_seed_defaults($conn)
{
	$labels = rbac_role_labels();
	$order = 10;
	foreach ($labels as $code => $name) {
		$code_esc = mysqli_real_escape_string($conn, $code);
		$name_esc = mysqli_real_escape_string($conn, $name);
		mysqli_query($conn, "INSERT IGNORE INTO ew_app_role (role_code, role_name, status, sort_order)
			VALUES ('$code_esc', '$name_esc', 1, $order)");
		$order += 10;
	}

	$modules = rbac_module_names();
	$mi = 10;
	foreach ($modules as $code => $name) {
		$code_esc = mysqli_real_escape_string($conn, $code);
		$name_esc = mysqli_real_escape_string($conn, $name);
		mysqli_query($conn, "INSERT IGNORE INTO ew_app_module (module_code, module_name, sort_order, status)
			VALUES ('$code_esc', '$name_esc', $mi, 1)");
		$mi += 10;
	}

	$si = 10;
	foreach (rbac_screen_catalog() as $row) {
		list($page, $module, $label, $menu, $super) = $row;
		$page_esc = mysqli_real_escape_string($conn, $page);
		$mod_esc = mysqli_real_escape_string($conn, $module);
		$label_esc = mysqli_real_escape_string($conn, $label);
		$menu = (int) $menu;
		$super = (int) $super;
		mysqli_query($conn, "INSERT IGNORE INTO ew_app_screen
			(screen_code, module_code, screen_label, page_script, show_in_menu, super_only, sort_order)
			VALUES ('$page_esc', '$mod_esc', '$label_esc', '$page_esc', $menu, $super, $si)");
		$si += 10;
	}

	foreach (rbac_super_only_pages() as $page) {
		$page_esc = mysqli_real_escape_string($conn, $page);
		mysqli_query($conn, "INSERT IGNORE INTO ew_super_page (page_script) VALUES ('$page_esc')");
	}

	$matrix = rbac_default_module_matrix();
	foreach ($matrix as $role => $mods) {
		$role_esc = mysqli_real_escape_string($conn, $role);
		foreach ($mods as $mod => $flags) {
			$mod_esc = mysqli_real_escape_string($conn, $mod);
			$v = (int) $flags[0];
			$c = (int) $flags[1];
			$e = (int) $flags[2];
			$d = (int) $flags[3];
			mysqli_query($conn, "INSERT IGNORE INTO ew_role_permission
				(role_code, module_code, can_view, can_create, can_edit, can_delete)
				VALUES ('$role_esc', '$mod_esc', $v, $c, $e, $d)");
		}
	}

	if (function_exists('rbac_default_screen_overrides')) {
		foreach (rbac_default_screen_overrides() as $role => $screens) {
			$role_esc = mysqli_real_escape_string($conn, $role);
			foreach ($screens as $screen => $flags) {
				$scr_esc = mysqli_real_escape_string($conn, $screen);
				$v = (int) $flags[0];
				$c = (int) $flags[1];
				$e = (int) $flags[2];
				$d = (int) $flags[3];
				mysqli_query($conn, "INSERT IGNORE INTO ew_role_screen_permission
					(role_code, screen_code, use_module_default, can_view, can_create, can_edit, can_delete)
					VALUES ('$role_esc', '$scr_esc', 0, $v, $c, $e, $d)");
			}
		}
	}

	// Enforce OFF by default on fresh install (staging may already have it ON).
	$key = mysqli_real_escape_string($conn, rbac_setting_key_enforce());
	mysqli_query($conn, "INSERT IGNORE INTO ew_rbac_setting (setting_key, setting_value) VALUES ('$key', '0')");

	return array('ok' => true, 'message' => 'RBAC schema ready');
}

function rbac_get_setting($conn, $key, $default = '')
{
	if (!isset($GLOBALS['_ew_rbac_setting_cache']) || !is_array($GLOBALS['_ew_rbac_setting_cache'])) {
		$GLOBALS['_ew_rbac_setting_cache'] = array();
	}
	$key = (string) $key;
	if (array_key_exists($key, $GLOBALS['_ew_rbac_setting_cache'])) {
		return $GLOBALS['_ew_rbac_setting_cache'][$key];
	}
	if (!rbac_tables_ready($conn)) {
		$GLOBALS['_ew_rbac_setting_cache'][$key] = $default;
		return $default;
	}
	$key_esc = mysqli_real_escape_string($conn, $key);
	$q = mysqli_query($conn, "SELECT setting_value FROM ew_rbac_setting WHERE setting_key='$key_esc' LIMIT 1");
	if ($q && ($row = mysqli_fetch_assoc($q))) {
		$GLOBALS['_ew_rbac_setting_cache'][$key] = (string) $row['setting_value'];
		return $GLOBALS['_ew_rbac_setting_cache'][$key];
	}
	$GLOBALS['_ew_rbac_setting_cache'][$key] = $default;
	return $default;
}

function rbac_set_setting($conn, $key, $value)
{
	$key_esc = mysqli_real_escape_string($conn, $key);
	$val_esc = mysqli_real_escape_string($conn, (string) $value);
	$ok = (bool) mysqli_query($conn, "INSERT INTO ew_rbac_setting (setting_key, setting_value) VALUES ('$key_esc', '$val_esc')
		ON DUPLICATE KEY UPDATE setting_value='$val_esc'");
	if (!isset($GLOBALS['_ew_rbac_setting_cache']) || !is_array($GLOBALS['_ew_rbac_setting_cache'])) {
		$GLOBALS['_ew_rbac_setting_cache'] = array();
	}
	$GLOBALS['_ew_rbac_setting_cache'][(string) $key] = (string) $value;
	return $ok;
}
