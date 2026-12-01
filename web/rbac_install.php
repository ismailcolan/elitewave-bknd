<?php
/**
 * One-time / safe re-run RBAC schema install. AD or SA only.
 */
require_once('include/connect.php');
require_once('include/function.php');
require_once('include/rbac.php');

if (empty($_SESSION['user_id'])) {
	header('Location: login.php');
	exit;
}

if (!rbac_can_manage_matrix($conn)) {
	header('Location: dashboard.php');
	exit;
}

$message = '';
$ok = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$result = rbac_ensure_schema($conn);
	$ok = !empty($result['ok']);
	$message = $ok ? 'RBAC tables installed and seeded. Enforce is OFF — existing menus unchanged until you enable it on Role Permissions.' : ('Install failed: ' . ($result['message'] ?? 'unknown'));
	if ($ok) {
		rbac_load_session_permissions($conn);
	}
}

$ready = rbac_tables_ready($conn);
?>
<!DOCTYPE html>
<html>
<head>
	<?php include('include/title.php'); ?>
	<?php include('include/css_js.php'); ?>
	<meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" name="viewport">
</head>
<body class="page-header-fixed bg-1">
<div class="modal-shiftfix">
	<div class="navbar navbar-fixed-top scroll-hide">
		<?php require_once('include/header.php'); require_once('include/menu.php'); ?>
	</div>
	<div class="container-fluid main-content new_dpt_bottom">
		<div class="row">
			<div class="col-md-12">
				<div class="ew-page-v2">
					<div class="ew-page-head">
						<div class="ew-page-head-left">
							<h1 class="ew-page-title">RBAC Install</h1>
						</div>
					</div>
					<div class="ew-card ew-erp-list">
						<div class="ew-card-toolbar">
							<h2>Install role tables</h2>
						</div>
						<div class="widget-content padded clearfix" style="padding:20px;">
							<p>Creates RBAC tables and seeds roles <strong>SA, AD, EX, DR, CL</strong> from the approved matrix. Does not change live menu behavior until Enforce is turned on.</p>
							<p>Status: <?php echo $ready ? '<span style="color:#15803D;font-weight:600;">Installed</span>' : '<span style="color:#B45309;font-weight:600;">Not installed</span>'; ?></p>
							<?php if ($message !== '') { ?>
								<div class="alert <?php echo $ok ? 'alert-success' : 'alert-danger'; ?>"><?php echo htmlspecialchars($message); ?></div>
							<?php } ?>
							<form method="post">
								<button type="submit" class="ew-btn-v2 ew-btn-v2-primary"><?php echo $ready ? 'Re-seed / repair' : 'Install RBAC'; ?></button>
								<a href="role_permissions.php" class="ew-btn-v2" style="margin-left:8px;">Open Role Permissions</a>
							</form>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php require_once('include/footer.php'); ?>
	</div>
</div>
</body>
</html>
