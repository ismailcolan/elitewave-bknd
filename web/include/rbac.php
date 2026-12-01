<?php
/**
 * RBAC runtime helpers.
 * Menu visibility always follows the matrix when tables exist.
 * Page guard blocks only when rbac_enforce=1.
 */

require_once __DIR__ . '/rbac_config.php';
require_once __DIR__ . '/rbac_schema.php';

function rbac_current_role()
{
	$raw = isset($_SESSION['role']) ? $_SESSION['role'] : '';
	return rbac_normalize_role($raw);
}

function rbac_is_super()
{
	return rbac_current_role() === 'SA';
}

/** AD may manage matrix when no SA users exist yet (bootstrap). */
function rbac_can_manage_matrix($conn)
{
	static $cached = null;
	static $cached_role = null;
	$role = rbac_current_role();
	if ($cached !== null && $cached_role === $role) {
		return $cached;
	}
	$cached_role = $role;
	if ($role === 'SA') {
		$cached = true;
		return true;
	}
	if ($role !== 'AD') {
		$cached = false;
		return false;
	}
	if (!rbac_tables_ready($conn)) {
		$cached = true;
		return true;
	}
	$q = @mysqli_query($conn, "SELECT 1 FROM users WHERE role='SA' AND status=0 LIMIT 1");
	$has_sa = $q && mysqli_num_rows($q) > 0;
	$cached = !$has_sa;
	return $cached;
}

function rbac_is_enforcing($conn)
{
	if (!rbac_tables_ready($conn)) {
		return false;
	}
	return rbac_get_setting($conn, rbac_setting_key_enforce(), '0') === '1';
}

/**
 * Load effective screen permissions into session for current role.
 * Structure: $_SESSION['rbac_screens'][screen] = ['view'=>0|1,'create'=>..,'edit'=>..,'delete'=>..]
 */
function rbac_load_session_permissions($conn)
{
	unset($_SESSION['rbac_screens'], $_SESSION['rbac_modules'], $_SESSION['rbac_loaded']);
	if (!rbac_tables_ready($conn)) {
		$_SESSION['rbac_loaded'] = 0;
		return;
	}

	$role = rbac_current_role();
	$_SESSION['rbac_role'] = $role;
	$_SESSION['rbac_loaded'] = 1;

	if ($role === 'SA') {
		$_SESSION['rbac_screens'] = array('_all' => 1);
		$_SESSION['rbac_modules'] = array('_all' => 1);
		$_SESSION['rbac_module_menu'] = array('_all' => 1);
		$_SESSION['rbac_screen_module'] = array();
		return;
	}

	$modules = array();
	$role_esc = mysqli_real_escape_string($conn, $role);
	$mq = mysqli_query($conn, "SELECT module_code, can_view, can_create, can_edit, can_delete
		FROM ew_role_permission WHERE role_code='$role_esc'");
	if ($mq) {
		while ($row = mysqli_fetch_assoc($mq)) {
			$modules[$row['module_code']] = array(
				'view' => (int) $row['can_view'],
				'create' => (int) $row['can_create'],
				'edit' => (int) $row['can_edit'],
				'delete' => (int) $row['can_delete'],
			);
		}
	}
	$_SESSION['rbac_modules'] = $modules;

	$screens = array();
	$screen_module = array();
	// Module rail visibility follows module View only (not stale screen overrides).
	$module_menu = array();
	foreach ($modules as $mod_code => $flags) {
		if (!empty($flags['view'])) {
			$module_menu[$mod_code] = 1;
		}
	}

	$sq = mysqli_query($conn, "SELECT screen_code, module_code, super_only FROM ew_app_screen");
	$overrides = array();
	$oq = mysqli_query($conn, "SELECT screen_code, use_module_default, can_view, can_create, can_edit, can_delete
		FROM ew_role_screen_permission WHERE role_code='$role_esc'");
	if ($oq) {
		while ($row = mysqli_fetch_assoc($oq)) {
			$overrides[$row['screen_code']] = $row;
		}
	}

	if ($sq) {
		while ($scr = mysqli_fetch_assoc($sq)) {
			$code = $scr['screen_code'];
			$mod = $scr['module_code'];
			$screen_module[$code] = $mod;
			if ((int) $scr['super_only'] === 1 && $role !== 'SA') {
				$screens[$code] = array('view' => 0, 'create' => 0, 'edit' => 0, 'delete' => 0);
				continue;
			}
			// Module View off → all screens in that module are off.
			if (empty($modules[$mod]['view'])) {
				$screens[$code] = array('view' => 0, 'create' => 0, 'edit' => 0, 'delete' => 0);
				continue;
			}
			$base = isset($modules[$mod]) ? $modules[$mod] : array('view' => 0, 'create' => 0, 'edit' => 0, 'delete' => 0);
			if (isset($overrides[$code]) && (int) $overrides[$code]['use_module_default'] === 0) {
				$o = $overrides[$code];
				$screens[$code] = array(
					'view' => (int) $o['can_view'],
					'create' => (int) $o['can_create'],
					'edit' => (int) $o['can_edit'],
					'delete' => (int) $o['can_delete'],
				);
			} else {
				$screens[$code] = $base;
			}
		}
	}
	$_SESSION['rbac_screens'] = $screens;
	$_SESSION['rbac_screen_module'] = $screen_module;
	$_SESSION['rbac_module_menu'] = $module_menu;
}

function rbac_permissions_version($conn)
{
	return (string) rbac_get_setting($conn, 'rbac_perm_version', '0');
}

function rbac_bump_permissions_version($conn)
{
	$ver = (string) time();
	rbac_set_setting($conn, 'rbac_perm_version', $ver);
	return $ver;
}

function rbac_ensure_session($conn)
{
	static $done_role = null;
	static $done_ver = null;
	$role = rbac_current_role();
	$ready = rbac_tables_ready($conn);
	$ver = $ready ? rbac_permissions_version($conn) : '0';

	// Fast path within the same request.
	if ($done_role === $role && $done_ver === $ver && !empty($_SESSION['rbac_loaded'])) {
		return;
	}

	$same_role = !empty($_SESSION['rbac_loaded'])
		&& isset($_SESSION['rbac_role'])
		&& $_SESSION['rbac_role'] === $role;
	$same_ver = isset($_SESSION['rbac_perm_version']) && (string) $_SESSION['rbac_perm_version'] === $ver;
	if ($same_role && $same_ver) {
		$done_role = $role;
		$done_ver = $ver;
		return;
	}
	rbac_load_session_permissions($conn);
	$_SESSION['rbac_perm_version'] = $ver;
	$done_role = $role;
	$done_ver = $ver;
}

/**
 * Matrix permission check (ignores enforce flag). Used by menu + page guard.
 * @param string $action view|create|edit|delete
 */
function rbac_permission($conn, $screen, $action = 'view')
{
	$action = strtolower((string) $action);
	if (!in_array($action, array('view', 'create', 'edit', 'delete'), true)) {
		$action = 'view';
	}

	// Session already loaded → skip tables_ready SHOW TABLES path.
	if (empty($_SESSION['rbac_loaded'])) {
		if (!rbac_tables_ready($conn)) {
			return true;
		}
	}

	rbac_ensure_session($conn);

	if (!empty($_SESSION['rbac_screens']['_all']) || rbac_is_super()) {
		return true;
	}

	$screen = basename((string) $screen);
	if ($screen === '' || $screen === 'login.php' || $screen === 'index.php' || $screen === 'logout.php') {
		return true;
	}

	// Parent module View off → deny catalog screens (and known module mapping).
	if (!empty($_SESSION['rbac_screen_module'][$screen])) {
		$mod = $_SESSION['rbac_screen_module'][$screen];
		if (empty($_SESSION['rbac_modules']['_all']) && empty($_SESSION['rbac_modules'][$mod]['view'])) {
			return false;
		}
	}

	// Unknown screen → allow (ajax/helpers not in catalog).
	if (empty($_SESSION['rbac_screens']) || !isset($_SESSION['rbac_screens'][$screen])) {
		return true;
	}

	return !empty($_SESSION['rbac_screens'][$screen][$action]);
}

/**
 * Page access: when not enforcing, allow; when enforcing, use matrix.
 */
function rbac_can($conn, $screen, $action = 'view')
{
	if (!rbac_is_enforcing($conn)) {
		return true;
	}
	return rbac_permission($conn, $screen, $action);
}

function rbac_can_view_screen($conn, $screen)
{
	return rbac_can($conn, $screen, 'view');
}

function rbac_module_visible($conn, $module_code)
{
	if (empty($_SESSION['rbac_loaded']) && !rbac_tables_ready($conn)) {
		return true;
	}
	rbac_ensure_session($conn);
	if (rbac_is_super() || !empty($_SESSION['rbac_modules']['_all']) || !empty($_SESSION['rbac_module_menu']['_all'])) {
		return true;
	}
	$module_code = (string) $module_code;
	// Module View toggle is the master switch for the rail + panel.
	return !empty($_SESSION['rbac_modules'][$module_code]['view']);
}

/** Soft page guard — no-op unless enforcing. */
function rbac_guard_page($conn, $page = null)
{
	if (!rbac_is_enforcing($conn)) {
		return;
	}
	if ($page === null) {
		$page = isset($_SERVER['PHP_SELF']) ? basename($_SERVER['PHP_SELF']) : '';
	}
	$page = basename((string) $page);
	if ($page === '' || $page === 'login.php' || $page === 'rbac_install.php') {
		return;
	}
	if (rbac_permission($conn, $page, 'view')) {
		return;
	}
	if (!headers_sent()) {
		header('Location: dashboard.php?rbac_denied=1');
	}
	exit;
}

/** Menu link: always follows matrix when RBAC tables exist. */
function ew_rbac_show($page)
{
	global $conn;
	if (!isset($conn) || !($conn instanceof mysqli)) {
		return true;
	}
	return rbac_permission($conn, $page, 'view');
}

/** Menu module rail/panel: always follows matrix when RBAC tables exist. */
function ew_rbac_mod($module_code)
{
	global $conn;
	if (!isset($conn) || !($conn instanceof mysqli)) {
		return true;
	}
	return rbac_module_visible($conn, $module_code);
}

/**
 * Current-page CRUD flags from matrix (SA = all true).
 * @return array{view:bool,create:bool,edit:bool,delete:bool,page:string}
 */
function ew_rbac_flags($page = null)
{
	global $conn;
	$page = $page !== null ? basename((string) $page) : (isset($_SERVER['PHP_SELF']) ? basename($_SERVER['PHP_SELF']) : '');
	$allow = array('view' => true, 'create' => true, 'edit' => true, 'delete' => true, 'page' => $page);
	if (!isset($conn) || !($conn instanceof mysqli)) {
		return $allow;
	}
	if (empty($_SESSION['rbac_loaded']) && !rbac_tables_ready($conn)) {
		return $allow;
	}
	rbac_ensure_session($conn);
	if (!empty($_SESSION['rbac_screens']['_all']) || rbac_is_super()) {
		return $allow;
	}
	$flags = isset($_SESSION['rbac_screens'][$page]) ? $_SESSION['rbac_screens'][$page] : null;
	if ($flags === null) {
		return $allow; // unknown screen — do not lock UI
	}
	return array(
		'view' => !empty($flags['view']),
		'create' => !empty($flags['create']),
		'edit' => !empty($flags['edit']),
		'delete' => !empty($flags['delete']),
		'page' => $page,
	);
}

function ew_rbac_can($action, $page = null)
{
	$flags = ew_rbac_flags($page);
	$action = strtolower((string) $action);
	return !empty($flags[$action]);
}

function ew_rbac_can_create($page = null) { return ew_rbac_can('create', $page); }
function ew_rbac_can_edit($page = null) { return ew_rbac_can('edit', $page); }
function ew_rbac_can_delete($page = null) { return ew_rbac_can('delete', $page); }

/** HTML for delete icon — empty when role lacks delete. */
function ew_rbac_delete_action_html($html, $page = null)
{
	return ew_rbac_can_delete($page) ? $html : '';
}

/** HTML for edit control — empty when role lacks edit. */
function ew_rbac_edit_action_html($html, $page = null)
{
	return ew_rbac_can_edit($page) ? $html : '';
}

/**
 * Map save_details form_name to screen + action.
 * Patterns: add_ = create; edit_/inacv_/save_ = edit; del_/delete_ = delete.
 */
function rbac_form_screen_map()
{
	return array(
		'branch' => 'branch.php',
		'country' => 'country.php',
		'state' => 'state.php',
		'city' => 'city.php',
		'hub' => 'hub.php',
		'role' => 'role_permissions.php',
		'train' => 'train.php',
		'flight' => 'flight.php',
		'mode_of_transportation' => 'mode_of_transportation.php',
		'mode' => 'mode_of_transportation.php',
		'client' => 'client_list.php',
		'user' => 'user_list.php',
		'consignment' => 'consignment_mode.php',
		'package' => 'package_type.php',
		'expense_type' => 'expense_type_master.php',
		'expense_category' => 'expense_type_master.php',
		'expense_group' => 'expense_group_master.php',
		'company_bank' => 'company_bank.php',
		'vendor_type' => 'vendor_list.php',
		'vendor' => 'vendor_list.php',
		'vehicle_type' => 'vehicle_type_master.php',
		'cfs_master' => 'cfs_master.php',
		'quotation_dest_master' => 'quotation_destination_master.php',
		'rate_quotation' => 'quotation_list.php',
		'marketing_bulk_send' => 'marketing_bulk_email_list.php',
		'vehicle' => 'vehicle_list.php',
		'delivery_status' => 'delivery_status.php',
		'client_branch' => 'client_branch_list.php',
		'gst_tax' => 'gst_tax_master.php',
		'pod' => 'pod_list.php',
		'pickup' => 'user-requestpickup-list.php',
		'expected_delivery' => 'expected_delivery_list.php',
		'consigner_payment' => 'consigner_payment_list.php',
		'rate_calc' => 'rate_calc_list.php',
		'draft' => 'user-draftconsignment.php',
	);
}

/**
 * @return bool true = allowed
 */
function rbac_guard_form_action($conn, $form_name)
{
	$form_name = trim((string) $form_name);
	if ($form_name === '' || $form_name === 'login' || $form_name === 'recover'
		|| $form_name === 'forgot_password' || $form_name === 'password_change'
		|| $form_name === 'verify_login_otp') {
		return true;
	}
	if (!rbac_tables_ready($conn) || rbac_is_super()) {
		return true;
	}

	$action = null;
	$entity = null;
	if (strpos($form_name, 'delete_') === 0) {
		$action = 'delete';
		$entity = substr($form_name, 7);
	} elseif (strpos($form_name, 'del_') === 0) {
		$action = 'delete';
		$entity = substr($form_name, 4);
	} elseif (strpos($form_name, 'add_') === 0) {
		$action = 'create';
		$entity = substr($form_name, 4);
	} elseif (strpos($form_name, 'edit_') === 0) {
		$action = 'edit';
		$entity = substr($form_name, 5);
	} elseif (strpos($form_name, 'inacv_') === 0) {
		$action = 'edit';
		$entity = substr($form_name, 6);
	} elseif (strpos($form_name, 'save_') === 0) {
		$action = 'edit';
		$entity = substr($form_name, 5);
	} elseif ($form_name === 'marketing_bulk_send') {
		$action = 'create';
		$entity = 'marketing_bulk_send';
	} elseif ($form_name === 'rate_quotation_workflow') {
		$action = 'edit';
		$entity = 'rate_quotation';
	} else {
		return true;
	}

	$map = rbac_form_screen_map();
	$screen = isset($map[$entity]) ? $map[$entity] : '';
	if ($screen === '' && !empty($_SERVER['HTTP_REFERER'])) {
		$path = parse_url($_SERVER['HTTP_REFERER'], PHP_URL_PATH);
		$screen = $path ? basename($path) : '';
	}
	if ($screen === '' || $screen === 'save_details.php') {
		return true;
	}
	return rbac_permission($conn, $screen, $action);
}

function rbac_deny_form_response()
{
	if (!headers_sent()) {
		header('Content-Type: text/plain; charset=utf-8');
	}
	echo '403-rbac';
	exit;
}
