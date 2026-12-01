<?php

/**
 * Customer (CL) booking ownership: users.company_name = client.client_id;
 * bookings match when consigner OR consignee equals that client id.
 */

function ew_client_session_client_id()
{
	return isset($_SESSION['company_id']) ? trim((string) $_SESSION['company_id']) : '';
}

function ew_role_requires_client_booking_scope($role = null)
{
	if ($role === null) {
		$role = function_exists('rbac_current_role') ? rbac_current_role() : (isset($_SESSION['role']) ? $_SESSION['role'] : '');
	}
	if (function_exists('rbac_is_admin_equivalent') && rbac_is_admin_equivalent($role)) {
		return false;
	}
	if ($role === 'AD' || $role === 'SA') {
		return false;
	}
	$cid = ew_client_session_client_id();
	return $cid !== '' && $cid !== '0';
}

function ew_client_owns_booking($row, $clientId = null)
{
	if ($clientId === null) {
		$clientId = ew_client_session_client_id();
	}
	if ($clientId === '' || $clientId === '0') {
		return false;
	}
	$clientId = (string) $clientId;
	$consigner = trim((string) ($row['consigner'] ?? ''));
	$consignee = trim((string) ($row['consignee'] ?? ''));
	return ($consigner !== '' && $consigner === $clientId)
		|| ($consignee !== '' && $consignee === $clientId);
}

/**
 * @param mysqli $conn
 * @param string $tableAlias Table alias (e.g. "t") or empty for unqualified columns.
 */
function ew_client_booking_scope_sql($conn, $tableAlias = 't')
{
	if (!ew_role_requires_client_booking_scope()) {
		return '';
	}
	$company_id = mysqli_real_escape_string($conn, ew_client_session_client_id());
	$a = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $tableAlias);
	$prefix = ($a !== '') ? $a . '.' : '';
	return " AND ({$prefix}consigner='$company_id' OR {$prefix}consignee='$company_id')";
}

function ew_client_deny_unless_owns_booking($row)
{
	if (!ew_role_requires_client_booking_scope()) {
		return;
	}
	if (!ew_client_owns_booking($row)) {
		http_response_code(403);
		header('Content-Type: text/plain; charset=UTF-8');
		echo 'You do not have access to this consignment.';
		exit;
	}
}

function ew_user_session_bootstrap_from_row($row, $conn = null)
{
	$_SESSION['LAST_ACTIVITY'] = time();
	$_SESSION['role'] = $row['role'];
	$_SESSION['user_id'] = $row['user_id'];
	$_SESSION['company_id'] = isset($row['company_name']) ? $row['company_name'] : '';
	if (array_key_exists('user_name', $row)) {
		$_SESSION['user_name'] = $row['user_name'];
	}
	if (array_key_exists('email', $row)) {
		$_SESSION['email'] = $row['email'];
	}
	if ($conn && function_exists('rbac_load_session_permissions')) {
		rbac_load_session_permissions($conn);
	} elseif ($conn && function_exists('rbac_ensure_session')) {
		rbac_ensure_session($conn);
	}
}

function ew_is_customer_login_role()
{
	$role = function_exists('rbac_current_role') ? rbac_current_role() : (isset($_SESSION['role']) ? $_SESSION['role'] : '');
	return $role === 'CL';
}

/**
 * @param mysqli $conn
 * @param string $grn_no
 */
function ew_client_user_owns_grn($conn, $grn_no)
{
	if (!ew_role_requires_client_booking_scope()) {
		return true;
	}
	$grn_esc = mysqli_real_escape_string($conn, $grn_no);
	$scope = ew_client_booking_scope_sql($conn, '');
	$tables = mysqli_query($conn, 'SELECT table_name FROM transaction_tbls');
	if (!$tables) {
		return false;
	}
	while ($t = mysqli_fetch_assoc($tables)) {
		$tbl = 'transaction_' . preg_replace('/[^0-9_]/', '', $t['table_name']);
		if ($tbl === 'transaction_') {
			continue;
		}
		$sql = "SELECT 1 FROM `$tbl` WHERE grn_no='$grn_esc' $scope LIMIT 1";
		$res = @mysqli_query($conn, $sql);
		if ($res && mysqli_num_rows($res) > 0) {
			return true;
		}
	}
	return false;
}