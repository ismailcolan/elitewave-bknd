<?php
/**
 * RBAC matrix save helpers.
 */

require_once __DIR__ . '/rbac.php';

function rbac_save_module_perms($conn, $role_code, array $modules)
{
	$role_code = rbac_normalize_role($role_code);
	if ($role_code === 'SA' || $role_code === '') {
		return array('ok' => false, 'message' => 'Cannot save Super Admin matrix.');
	}
	$role_esc = mysqli_real_escape_string($conn, $role_code);
	foreach ($modules as $mod => $flags) {
		$mod = preg_replace('/[^a-z0-9_]/', '', (string) $mod);
		if ($mod === '') {
			continue;
		}
		$mod_esc = mysqli_real_escape_string($conn, $mod);
		$v = !empty($flags['view']) ? 1 : 0;
		$c = !empty($flags['create']) ? 1 : 0;
		$e = !empty($flags['edit']) ? 1 : 0;
		$d = !empty($flags['delete']) ? 1 : 0;
		mysqli_query($conn, "INSERT INTO ew_role_permission (role_code, module_code, can_view, can_create, can_edit, can_delete)
			VALUES ('$role_esc', '$mod_esc', $v, $c, $e, $d)
			ON DUPLICATE KEY UPDATE can_view=$v, can_create=$c, can_edit=$e, can_delete=$d");
	}
	return array('ok' => true);
}

function rbac_save_screen_override($conn, $role_code, $screen_code, $use_default, array $flags = array())
{
	$role_code = rbac_normalize_role($role_code);
	if ($role_code === 'SA' || $role_code === '') {
		return array('ok' => false, 'message' => 'Invalid role');
	}
	$role_esc = mysqli_real_escape_string($conn, $role_code);
	$screen_esc = mysqli_real_escape_string($conn, basename($screen_code));
	$use_default = $use_default ? 1 : 0;
	if ($use_default) {
		mysqli_query($conn, "DELETE FROM ew_role_screen_permission WHERE role_code='$role_esc' AND screen_code='$screen_esc'");
		mysqli_query($conn, "INSERT INTO ew_role_screen_permission
			(role_code, screen_code, use_module_default, can_view, can_create, can_edit, can_delete)
			VALUES ('$role_esc', '$screen_esc', 1, NULL, NULL, NULL, NULL)");
		return array('ok' => true);
	}
	$v = !empty($flags['view']) ? 1 : 0;
	$c = !empty($flags['create']) ? 1 : 0;
	$e = !empty($flags['edit']) ? 1 : 0;
	$d = !empty($flags['delete']) ? 1 : 0;
	mysqli_query($conn, "INSERT INTO ew_role_screen_permission
		(role_code, screen_code, use_module_default, can_view, can_create, can_edit, can_delete)
		VALUES ('$role_esc', '$screen_esc', 0, $v, $c, $e, $d)
		ON DUPLICATE KEY UPDATE use_module_default=0, can_view=$v, can_create=$c, can_edit=$e, can_delete=$d");
	return array('ok' => true);
}

function rbac_fetch_matrix_payload($conn, $role_code)
{
	$role_code = rbac_normalize_role($role_code);
	$modules = array();
	$role_esc = mysqli_real_escape_string($conn, $role_code);
	$q = mysqli_query($conn, "SELECT module_code, can_view, can_create, can_edit, can_delete
		FROM ew_role_permission WHERE role_code='$role_esc'");
	if ($q) {
		while ($row = mysqli_fetch_assoc($q)) {
			$modules[$row['module_code']] = array(
				'view' => (int) $row['can_view'],
				'create' => (int) $row['can_create'],
				'edit' => (int) $row['can_edit'],
				'delete' => (int) $row['can_delete'],
			);
		}
	}
	$overrides = array();
	$oq = mysqli_query($conn, "SELECT screen_code, use_module_default, can_view, can_create, can_edit, can_delete
		FROM ew_role_screen_permission WHERE role_code='$role_esc'");
	if ($oq) {
		while ($row = mysqli_fetch_assoc($oq)) {
			$overrides[$row['screen_code']] = array(
				'use_module_default' => (int) $row['use_module_default'],
				'view' => $row['can_view'] === null ? null : (int) $row['can_view'],
				'create' => $row['can_create'] === null ? null : (int) $row['can_create'],
				'edit' => $row['can_edit'] === null ? null : (int) $row['can_edit'],
				'delete' => $row['can_delete'] === null ? null : (int) $row['can_delete'],
			);
		}
	}
	return array(
		'role' => $role_code,
		'modules' => $modules,
		'overrides' => $overrides,
		'enforce' => rbac_is_enforcing($conn) ? 1 : 0,
	);
}
