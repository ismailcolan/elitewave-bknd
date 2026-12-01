<?php
/**
 * JSON API for Role Permissions matrix. AD/SA only.
 */
require_once('include/connect.php');
require_once('include/function.php');
require_once('include/rbac_save.php');

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) {
	echo json_encode(array('ok' => 0, 'message' => 'Not logged in'));
	exit;
}

if (!rbac_can_manage_matrix($conn)) {
	echo json_encode(array('ok' => 0, 'message' => 'Access denied'));
	exit;
}

$cmd = isset($_REQUEST['cmd']) ? trim((string) $_REQUEST['cmd']) : '';

if ($cmd === 'ensure') {
	$r = rbac_ensure_schema($conn);
	echo json_encode(array('ok' => !empty($r['ok']) ? 1 : 0, 'message' => $r['message'] ?? ''));
	exit;
}

if (!rbac_tables_ready($conn)) {
	echo json_encode(array('ok' => 0, 'message' => 'RBAC not installed. Open RBAC Install first.', 'need_install' => 1));
	exit;
}

if ($cmd === 'get_matrix') {
	$role = isset($_GET['role']) ? rbac_normalize_role($_GET['role']) : 'AD';
	if ($role === 'SA') {
		echo json_encode(array('ok' => 1, 'role' => 'SA', 'fixed' => 1, 'enforce' => rbac_is_enforcing($conn) ? 1 : 0));
		exit;
	}
	$payload = rbac_fetch_matrix_payload($conn, $role);
	$payload['ok'] = 1;
	echo json_encode($payload);
	exit;
}

if ($cmd === 'save_matrix' && $_SERVER['REQUEST_METHOD'] === 'POST') {
	$raw = file_get_contents('php://input');
	$data = json_decode($raw, true);
	if (!is_array($data)) {
		$data = $_POST;
	}
	$role = rbac_normalize_role($data['role'] ?? '');
	$modules = isset($data['modules']) && is_array($data['modules']) ? $data['modules'] : array();
	$r = rbac_save_module_perms($conn, $role, $modules);
	if (!empty($data['overrides']) && is_array($data['overrides'])) {
		foreach ($data['overrides'] as $screen => $ov) {
			$useDef = !empty($ov['use_module_default']);
			rbac_save_screen_override($conn, $role, $screen, $useDef, $ov);
		}
	}
	if (isset($data['enforce'])) {
		rbac_set_setting($conn, rbac_setting_key_enforce(), !empty($data['enforce']) ? '1' : '0');
	}
	rbac_bump_permissions_version($conn);
	rbac_load_session_permissions($conn);
	$_SESSION['rbac_perm_version'] = rbac_permissions_version($conn);
	echo json_encode(array('ok' => !empty($r['ok']) ? 1 : 0, 'message' => $r['message'] ?? 'Saved'));
	exit;
}

if ($cmd === 'set_enforce' && $_SERVER['REQUEST_METHOD'] === 'POST') {
	$on = isset($_POST['enforce']) ? (int) $_POST['enforce'] : 0;
	rbac_set_setting($conn, rbac_setting_key_enforce(), $on ? '1' : '0');
	rbac_bump_permissions_version($conn);
	echo json_encode(array('ok' => 1, 'enforce' => $on ? 1 : 0));
	exit;
}

echo json_encode(array('ok' => 0, 'message' => 'Unknown command'));
