<?php
/**
 * RBAC configuration — roles SA / AD / EX / DR / CL.
 * Non-breaking: enforce is off until tables exist and setting is enabled.
 */

if (!defined('EW_RBAC_ROLES')) {
	define('EW_RBAC_ROLES', 'SA,AD,EX,DR,CL');
}

/** Legacy users.role USER maps to Executive (EX) for permissions. */
function rbac_role_labels()
{
	return array(
		'SA' => 'Super Admin',
		'AD' => 'Admin',
		'EX' => 'Executive',
		'DR' => 'Driver',
		'CL' => 'Customer',
	);
}

function rbac_normalize_role($role)
{
	$role = strtoupper(trim((string) $role));
	if ($role === 'USER') {
		return 'EX';
	}
	$allowed = array('SA', 'AD', 'EX', 'DR', 'CL');
	return in_array($role, $allowed, true) ? $role : $role;
}

/** Label for UI (header, lists). */
function rbac_role_display_label($role)
{
	$raw = strtoupper(trim((string) $role));
	$labels = rbac_role_labels();
	if ($raw === 'USER') {
		return 'Executive';
	}
	$code = rbac_normalize_role($raw);
	if (isset($labels[$code])) {
		return $labels[$code];
	}
	return $raw !== '' ? $raw : 'User';
}

/** True for Super Admin or Admin — full internal access (legacy AD checks). */
function rbac_is_admin_equivalent($role = null)
{
	if ($role === null) {
		$role = isset($_SESSION['role']) ? $_SESSION['role'] : '';
	}
	$code = rbac_normalize_role($role);
	return ($code === 'SA' || $code === 'AD');
}

/** Staff ops dashboard / booking tools (legacy AD + USER, plus SA + EX). */
function rbac_is_staff_dashboard_role($role = null)
{
	if ($role === null) {
		$role = isset($_SESSION['role']) ? $_SESSION['role'] : '';
	}
	$raw = strtoupper(trim((string) $role));
	if (in_array($raw, array('AD', 'USER', 'SA', 'EX'), true)) {
		return true;
	}
	$code = rbac_normalize_role($raw);
	return in_array($code, array('SA', 'AD', 'EX'), true);
}

function rbac_setting_key_enforce()
{
	return 'rbac_enforce';
}
