<?php
require_once('include/connect.php');
require_once('include/function.php');
require_once('include/rbac.php');
require_once('include/rbac_matrix.php');

if (empty($_SESSION['user_id'])) {
	header('Location: login.php');
	exit;
}
if (!rbac_can_manage_matrix($conn)) {
	header('Location: dashboard.php');
	exit;
}

$ready = rbac_tables_ready($conn);
if ($ready) {
	rbac_ensure_session($conn);
}
$labels = rbac_role_labels();
$moduleNames = rbac_module_names();
$catalog = rbac_screen_catalog();
$byMod = array();
foreach ($catalog as $row) {
	$byMod[$row[1]][] = $row;
}
$modOrder = array_keys($moduleNames);
$enforce = $ready ? rbac_is_enforcing($conn) : false;
?>
<!DOCTYPE html>
<html>
<head>
	<?php include('include/title.php'); ?>
	<?php include('include/css_js.php'); ?>
	<meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" name="viewport">
	<style>
		/* Keep app sidebar fixed while this page scrolls */
		body.page-header-fixed .dual-sidebar {
			position: fixed !important;
			top: var(--top-bar-h, 70px);
			left: 0;
			bottom: 0;
			z-index: 1050;
		}
		.ew-rbac-page {
			--rbac-track: #cbd5e1;
			--rbac-on: #0a1e3d;
			--rbac-off: #94a3b8;
			--rbac-head: #dbe7f5;
			--rbac-border: #d7e2ef;
			padding-bottom: 88px;
		}
		.ew-rbac-page .ew-card-toolbar h2 { margin: 0; }
		.ew-rbac-roles-row {
			display: flex; flex-wrap: wrap; gap: 10px;
			align-items: center; justify-content: space-between;
			margin: 0 0 16px; padding: 4px 4px 4px 4px;
			background: #f1f5f9; border-radius: 10px;
		}
		.ew-rbac-roles {
			display: flex; flex-wrap: wrap; gap: 8px;
			align-items: center; min-width: 0; flex: 1 1 auto;
		}
		.ew-rbac-roles .ew-role-tab {
			border: 0 !important; background: transparent !important;
			color: #475569 !important; font-weight: 600;
			border-radius: 8px !important; padding: 8px 14px !important;
			box-shadow: none !important;
		}
		.ew-rbac-roles .ew-role-tab:hover { background: #e2e8f0 !important; color: #0a1e3d !important; }
		.ew-rbac-roles .ew-role-tab.active {
			background: #0a1e3d !important; color: #fff !important;
		}
		.ew-rbac-roles-search {
			flex: 0 0 auto;
			padding: 4px;
		}
		.ew-rbac-roles-search .form-control {
			width: 240px; max-width: 42vw; height: 36px; border-radius: 8px;
			margin: 0;
		}
		.ew-rbac-sa {
			display: none; margin: 0 0 14px; padding: 10px 12px;
			border-radius: 8px; background: #eff6ff; color: #1e3a8a;
			font-size: 13px; font-weight: 500;
		}
		.ew-rbac-status { margin: 0; font-size: 13px; color: #64748b; }

		/* Accordion modules */
		.ew-rbac-acc { display: flex; flex-direction: column; gap: 12px; }
		.ew-rbac-acc-item {
			border: 1px solid var(--rbac-border);
			border-radius: 10px;
			background: #fff;
			overflow: hidden;
		}
		.ew-rbac-acc-item.is-search-hide { display: none; }
		.ew-rbac-acc-head {
			display: grid;
			grid-template-columns: 36px minmax(160px, 1fr) auto;
			gap: 10px;
			align-items: center;
			padding: 12px 14px;
			background: #f8fafc;
			border-bottom: 1px solid transparent;
		}
		.ew-rbac-acc-item.is-open > .ew-rbac-acc-head {
			border-bottom-color: var(--rbac-border);
			background: #f3f7fb;
		}
		.ew-rbac-acc-chevron {
			width: 28px; height: 28px;
			border: 1px solid #c9d6e5;
			border-radius: 6px;
			background: #fff;
			color: #0a1e3d;
			display: inline-flex;
			align-items: center;
			justify-content: center;
			cursor: pointer;
			padding: 0;
			line-height: 1;
			transition: transform .15s ease, background .15s ease;
		}
		.ew-rbac-acc-chevron:hover { background: #eef4fa; }
		.ew-rbac-acc-item.is-open > .ew-rbac-acc-head .ew-rbac-acc-chevron {
			transform: rotate(180deg);
		}
		.ew-rbac-acc-title {
			font-weight: 700; color: #0a1e3d; font-size: 14px;
			display: flex; flex-direction: column; gap: 2px;
		}
		.ew-rbac-acc-title small {
			font-weight: 500; font-size: 11px; color: #64748b;
		}
		.ew-rbac-acc-perms {
			display: flex; flex-wrap: wrap; gap: 14px 18px;
			align-items: center; justify-content: flex-end;
		}
		.ew-rbac-acc-perm {
			display: inline-flex; flex-direction: column; align-items: center; gap: 4px;
			min-width: 52px;
		}
		.ew-rbac-acc-perm span {
			font-size: 10px; font-weight: 700; letter-spacing: .04em;
			text-transform: uppercase; color: #64748b;
		}
		.ew-rbac-acc-body { display: none; padding: 0 12px 14px; }
		.ew-rbac-acc-item.is-open > .ew-rbac-acc-body { display: block; }
		.ew-rbac-acc-subhead {
			margin: 12px 2px 8px;
			font-size: 13px; font-weight: 700; color: #0a1e3d;
		}
		.ew-rbac-screen-table {
			width: 100%; margin: 0; border-collapse: collapse;
			border: 1px solid var(--rbac-border); border-radius: 8px; overflow: hidden;
		}
		.ew-rbac-screen-table thead th {
			background: var(--rbac-head);
			color: #0a1e3d;
			font-size: 11px; font-weight: 700;
			letter-spacing: .03em; text-transform: uppercase;
			padding: 10px 12px; border: 0; text-align: left;
		}
		.ew-rbac-screen-table thead th.col-perm { text-align: center; width: 88px; }
		.ew-rbac-screen-table tbody td {
			padding: 10px 12px; border-top: 1px solid #eef2f7;
			vertical-align: middle; background: #fff;
		}
		.ew-rbac-screen-table tbody tr:nth-child(even) td { background: #fbfdff; }
		.ew-rbac-screen-table .screen-label { font-weight: 500; color: #1e293b; }
		.ew-rbac-screen-table td.perm-cell { text-align: center; }
		.ew-rbac-screen-table tr.row-screen.is-hidden { display: none; }

		/* Toggle switch */
		.ew-switch {
			position: relative; display: inline-block;
			width: 40px; height: 22px; vertical-align: middle;
		}
		.ew-switch input { opacity: 0; width: 0; height: 0; position: absolute; }
		.ew-switch .ew-switch-slider {
			position: absolute; inset: 0; cursor: pointer;
			background: var(--rbac-track); border-radius: 999px;
			transition: .18s ease;
		}
		.ew-switch .ew-switch-slider:before {
			content: ""; position: absolute;
			height: 16px; width: 16px; left: 3px; top: 3px;
			background: #fff; border-radius: 50%;
			box-shadow: 0 1px 2px rgba(15, 23, 42, .2);
			transition: .18s ease;
		}
		.ew-switch input:checked + .ew-switch-slider { background: var(--rbac-on); }
		.ew-switch input:checked + .ew-switch-slider:before { transform: translateX(18px); }
		.ew-switch input:disabled + .ew-switch-slider { opacity: .45; cursor: not-allowed; }
		.ew-switch--sm { width: 36px; height: 20px; }
		.ew-switch--sm .ew-switch-slider:before { height: 14px; width: 14px; left: 3px; top: 3px; }
		.ew-switch--sm input:checked + .ew-switch-slider:before { transform: translateX(16px); }

		/* Sticky save bar — sit beside fixed sidebar, not over it */
		.ew-rbac-sticky-bar {
			position: fixed;
			left: var(--sidebar-width, 292px);
			right: 0; bottom: 0;
			z-index: 1040;
			display: flex; flex-wrap: wrap; gap: 12px;
			align-items: center; justify-content: space-between;
			padding: 12px 20px;
			background: rgba(255, 255, 255, .96);
			border-top: 1px solid #d7e2ef;
			box-shadow: 0 -6px 20px rgba(15, 23, 42, .08);
			backdrop-filter: blur(8px);
		}
		body.sidebar-collapsed .ew-rbac-sticky-bar,
		.dual-sidebar.collapsed ~ * .ew-rbac-sticky-bar,
		body:has(.dual-sidebar.collapsed) .ew-rbac-sticky-bar {
			left: var(--sidebar-collapsed, 72px);
		}
		.ew-rbac-sticky-bar .ew-btn-v2 { min-width: 160px; }
		@media (max-width: 991px) {
			.ew-rbac-acc-head {
				grid-template-columns: 36px 1fr;
			}
			.ew-rbac-acc-perms {
				grid-column: 1 / -1;
				justify-content: flex-start;
			}
			.ew-rbac-roles-search { width: 100%; padding: 0 4px 4px; }
			.ew-rbac-roles-search .form-control { width: 100%; max-width: none; }
			.ew-rbac-sticky-bar {
				left: 0;
				padding: 12px 14px;
			}
		}
	</style>
</head>
<body class="page-header-fixed bg-1">
<div class="modal-shiftfix">
	<div class="navbar navbar-fixed-top scroll-hide">
		<?php require_once('include/header.php'); require_once('include/menu.php'); ?>
	</div>
	<div class="container-fluid main-content new_dpt_bottom">
		<div class="row">
			<div class="col-md-12">
				<div class="ew-page-v2 ew-rbac-page">
					<div class="ew-page-head">
						<div class="ew-page-head-left">
							<h1 class="ew-page-title">Role Permissions</h1>
						</div>
					</div>
					<div class="ew-card ew-erp-list">
						<div class="ew-card-toolbar">
							<h2>Permissions matrix</h2>
							<div class="ew-toolbar-right">
								<a href="rbac_install.php" class="ew-btn-v2 ew-btn-v2-outline">Install / repair</a>
							</div>
						</div>
						<div class="ew-table-wrap widget-content padded clearfix new_dept">
							<?php if (!$ready) { ?>
								<p class="ew-rbac-status">RBAC is not installed. Use <strong>Install / repair</strong> to create tables.</p>
							<?php } else { ?>
								<div class="ew-rbac-roles-row">
									<div class="ew-rbac-roles" id="roleTabs"></div>
									<div class="ew-rbac-roles-search">
										<input type="search" id="screenSearch" class="form-control" placeholder="Search module or screen" autocomplete="off">
									</div>
								</div>
								<p id="saNotice" class="ew-rbac-sa">Super Admin always has full access. Matrix is read-only for this role.</p>
								<input type="hidden" id="enforceToggle" value="<?php echo $enforce ? '1' : '0'; ?>">

								<div class="ew-rbac-acc" id="permTable">
									<?php foreach ($modOrder as $mod) {
										if (empty($byMod[$mod])) {
											continue;
										}
										$mName = htmlspecialchars($moduleNames[$mod]);
										$modEsc = htmlspecialchars($mod);
										$screenCount = count($byMod[$mod]);
										?>
										<div class="ew-rbac-acc-item row-module" data-module="<?php echo $modEsc; ?>">
											<div class="ew-rbac-acc-head">
												<button type="button" class="ew-rbac-acc-chevron" data-mod="<?php echo $modEsc; ?>" aria-label="Toggle <?php echo $mName; ?>">
													<i class="fa fa-chevron-down" aria-hidden="true"></i>
												</button>
												<div class="ew-rbac-acc-title">
													<?php echo $mName; ?>
													<small><?php echo (int) $screenCount; ?> screens</small>
												</div>
												<div class="ew-rbac-acc-perms">
													<?php foreach (array('view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete') as $perm => $permLabel) { ?>
													<label class="ew-rbac-acc-perm">
														<span><?php echo $permLabel; ?></span>
														<span class="ew-switch">
															<input type="checkbox" class="mod-perm" data-module="<?php echo $modEsc; ?>" data-perm="<?php echo $perm; ?>">
															<span class="ew-switch-slider"></span>
														</span>
													</label>
													<?php } ?>
												</div>
											</div>
											<div class="ew-rbac-acc-body">
												<div class="ew-rbac-acc-subhead">Screens · <?php echo $mName; ?></div>
												<table class="ew-rbac-screen-table">
													<thead>
														<tr>
															<th>Screen</th>
															<th class="col-perm">View</th>
															<th class="col-perm">Create</th>
															<th class="col-perm">Edit</th>
															<th class="col-perm">Delete</th>
														</tr>
													</thead>
													<tbody>
														<?php foreach ($byMod[$mod] as $scr) {
															$page = $scr[0];
															$label = $scr[2];
															$pageEsc = htmlspecialchars($page);
															?>
															<tr class="row-screen" data-module="<?php echo $modEsc; ?>" data-screen="<?php echo $pageEsc; ?>">
																<td>
																	<span class="screen-label"><?php echo htmlspecialchars($label); ?></span>
																</td>
																<?php foreach (array('view', 'create', 'edit', 'delete') as $perm) { ?>
																<td class="perm-cell">
																	<label class="ew-switch ew-switch--sm">
																		<input type="checkbox" class="scr-perm" data-screen="<?php echo $pageEsc; ?>" data-perm="<?php echo $perm; ?>">
																		<span class="ew-switch-slider"></span>
																	</label>
																</td>
																<?php } ?>
															</tr>
														<?php } ?>
													</tbody>
												</table>
											</div>
										</div>
									<?php } ?>
								</div>

								<div class="ew-rbac-sticky-bar">
									<p id="rbacStatus" class="ew-rbac-status"></p>
									<button type="button" class="ew-btn-v2 ew-btn-v2-primary" id="saveMatrix">Save permissions</button>
								</div>
							<?php } ?>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php require_once('include/footer.php'); ?>
	</div>
</div>
<?php if ($ready) { ?>
<script>
(function ($) {
	var ROLES = <?php echo json_encode(array_keys($labels)); ?>;
	var ROLE_LABELS = <?php echo json_encode($labels); ?>;
	var currentRole = 'AD';
	var matrix = { modules: {}, overrides: {} };

	function buildTabs() {
		var $tabs = $('#roleTabs').empty();
		ROLES.forEach(function (code) {
			var label = ROLE_LABELS[code] || code;
			if (code === 'SA') label += ' · fixed';
			var $b = $('<button type="button" class="ew-btn-v2 ew-role-tab"/>')
				.toggleClass('active', code === currentRole)
				.attr('data-role', code)
				.text(label);
			$tabs.append($b);
		});
	}

	function setMatrixDisabled(disabled) {
		$('#permTable input[type=checkbox]').prop('disabled', disabled);
		$('#saveMatrix').prop('disabled', disabled);
		$('#saNotice').toggle(!!disabled);
	}

	function applyMatrixToUi() {
		$('.mod-perm').each(function () {
			var mod = $(this).data('module');
			var perm = $(this).data('perm');
			var flags = matrix.modules[mod] || {};
			$(this).prop('checked', !!Number(flags[perm]));
		});
		$('.scr-perm').each(function () {
			var screen = $(this).data('screen');
			var perm = $(this).data('perm');
			var ov = matrix.overrides[screen];
			var mod = $(this).closest('.row-screen').data('module') || $(this).closest('.ew-rbac-acc-item').data('module');
			var flags = matrix.modules[mod] || {};
			if (ov && Number(ov.use_module_default) === 0) {
				$(this).prop('checked', !!Number(ov[perm]));
			} else {
				$(this).prop('checked', !!Number(flags[perm]));
			}
		});
	}

	function syncStickyBarOffset() {
		var $side = $('.dual-sidebar').first();
		var left = 0;
		if ($side.length && window.matchMedia('(min-width: 992px)').matches) {
			left = $side.outerWidth() || 0;
		}
		$('.ew-rbac-sticky-bar').css('left', left + 'px');
	}

	function loadRole(role) {
		currentRole = role;
		buildTabs();
		$('.ew-rbac-acc-item').removeClass('is-open');
		$('#rbacStatus').text('Loading…');
		$.getJSON('rbac_api.php', { cmd: 'get_matrix', role: role }, function (res) {
			if (!res || !res.ok) {
				$('#rbacStatus').text((res && res.message) || 'Load failed');
				return;
			}
			if (res.fixed) {
				setMatrixDisabled(true);
				matrix = { modules: {}, overrides: {} };
				$('#enforceToggle').val(res.enforce ? '1' : '0');
				$('#rbacStatus').text('Super Admin — full access');
				return;
			}
			setMatrixDisabled(false);
			matrix.modules = res.modules || {};
			matrix.overrides = res.overrides || {};
			$('#enforceToggle').val(res.enforce ? '1' : '0');
			applyMatrixToUi();
			$('#rbacStatus').text('Editing ' + (ROLE_LABELS[role] || role));
		}).fail(function () {
			$('#rbacStatus').text('Load failed');
		});
	}

	$(document).on('click', '.ew-role-tab', function () {
		loadRole($(this).data('role'));
	});

	$(document).on('click', '.ew-rbac-acc-chevron', function (e) {
		e.preventDefault();
		e.stopPropagation();
		var mod = $(this).data('mod');
		$('.ew-rbac-acc-item[data-module="'+mod+'"]').toggleClass('is-open');
	});

	$(document).on('click', '.ew-rbac-acc-head', function (e) {
		if ($(e.target).closest('label, input, .ew-switch, .ew-rbac-acc-chevron').length) return;
		$(this).find('.ew-rbac-acc-chevron').trigger('click');
	});

	$(document).on('change', '.mod-perm', function () {
		var mod = $(this).data('module');
		var perm = $(this).data('perm');
		var on = $(this).is(':checked') ? 1 : 0;
		if (!matrix.modules[mod]) matrix.modules[mod] = {};
		matrix.modules[mod][perm] = on;
		// Module toggle is master: sync every screen in this module for this permission.
		$('.ew-rbac-acc-item[data-module="'+mod+'"] .scr-perm[data-perm="'+perm+'"]').each(function () {
			var screen = $(this).data('screen');
			$(this).prop('checked', !!on);
			if (!matrix.overrides[screen]) {
				matrix.overrides[screen] = { use_module_default: 0, view: 0, create: 0, edit: 0, delete: 0 };
			}
			matrix.overrides[screen].use_module_default = 0;
			matrix.overrides[screen][perm] = on;
			// Turning module View off clears all screen actions for that module.
			if (perm === 'view' && !on) {
				['create', 'edit', 'delete'].forEach(function (p) {
					matrix.modules[mod][p] = 0;
					matrix.overrides[screen][p] = 0;
					$('.ew-rbac-acc-item[data-module="'+mod+'"] .mod-perm[data-perm="'+p+'"]').prop('checked', false);
					$('.ew-rbac-acc-item[data-module="'+mod+'"] .scr-perm[data-perm="'+p+'"][data-screen="'+screen+'"]').prop('checked', false);
				});
			}
		});
		if (perm === 'view' && !on) {
			['create', 'edit', 'delete'].forEach(function (p) {
				matrix.modules[mod][p] = 0;
				$('.ew-rbac-acc-item[data-module="'+mod+'"] .mod-perm[data-perm="'+p+'"]').prop('checked', false);
				$('.ew-rbac-acc-item[data-module="'+mod+'"] .scr-perm[data-perm="'+p+'"]').prop('checked', false);
			});
		}
	});

	$(document).on('change', '.scr-perm', function () {
		var screen = $(this).data('screen');
		if (!matrix.overrides[screen]) {
			matrix.overrides[screen] = { use_module_default: 0, view: 0, create: 0, edit: 0, delete: 0 };
		}
		matrix.overrides[screen].use_module_default = 0;
		$(this).closest('tr.row-screen').find('.scr-perm').each(function () {
			matrix.overrides[screen][$(this).data('perm')] = $(this).is(':checked') ? 1 : 0;
		});
	});

	$('#screenSearch').on('input', function () {
		var q = $.trim($(this).val()).toLowerCase();
		$('.ew-rbac-acc-item').each(function () {
			var $item = $(this);
			var modText = ($item.find('.ew-rbac-acc-title').text() || '').toLowerCase();
			var anyScreen = false;
			$item.find('tr.row-screen').each(function () {
				var text = $(this).text().toLowerCase();
				var match = q === '' || text.indexOf(q) !== -1 || modText.indexOf(q) !== -1;
				$(this).toggleClass('is-hidden', !match);
				if (match) anyScreen = true;
			});
			var showMod = q === '' || anyScreen || modText.indexOf(q) !== -1;
			$item.toggleClass('is-search-hide', !showMod);
			// Keep modules closed by default; only reveal matches when searching.
			if (q === '') {
				$item.removeClass('is-open');
			} else if (showMod) {
				$item.addClass('is-open');
			}
		});
	});

	function collectScreenOverridesFromUi() {
		var modules = collectModulesFromUi();
		var overrides = {};
		$('tr.row-screen').each(function () {
			var screen = $(this).attr('data-screen');
			var mod = $(this).attr('data-module');
			if (!screen) return;
			var row = { use_module_default: 0, view: 0, create: 0, edit: 0, delete: 0 };
			$(this).find('.scr-perm').each(function () {
				var perm = $(this).attr('data-perm') || $(this).data('perm');
				if (!perm) return;
				row[perm] = $(this).is(':checked') ? 1 : 0;
			});
			// Module View off wins over screen toggles.
			if (mod && modules[mod] && !Number(modules[mod].view)) {
				row = { use_module_default: 0, view: 0, create: 0, edit: 0, delete: 0 };
			}
			overrides[screen] = row;
		});
		return overrides;
	}

	function collectModulesFromUi() {
		var modules = {};
		$('.ew-rbac-acc-item.row-module').each(function () {
			var mod = $(this).attr('data-module');
			if (!mod) return;
			modules[mod] = { view: 0, create: 0, edit: 0, delete: 0 };
			$(this).find('.mod-perm').each(function () {
				var perm = $(this).attr('data-perm') || $(this).data('perm');
				if (!perm) return;
				modules[mod][perm] = $(this).is(':checked') ? 1 : 0;
			});
		});
		return modules;
	}

	$('#saveMatrix').on('click', function () {
		if (currentRole === 'SA') return;
		var $btn = $(this).prop('disabled', true);
		$('#rbacStatus').text('Saving…');
		matrix.modules = collectModulesFromUi();
		matrix.overrides = collectScreenOverridesFromUi();
		var payload = {
			role: currentRole,
			modules: matrix.modules,
			overrides: matrix.overrides,
			enforce: $('#enforceToggle').val() === '1' ? 1 : 0
		};
		$.ajax({
			url: 'rbac_api.php?cmd=save_matrix',
			method: 'POST',
			contentType: 'application/json',
			data: JSON.stringify(payload),
			success: function (res) {
				if (res && res.ok) {
					$('#rbacStatus').text('Saved');
					if (typeof ewToast === 'function') ewToast('Permissions saved', 'success');
				} else {
					$('#rbacStatus').text((res && res.message) || 'Save failed');
				}
			},
			error: function () { $('#rbacStatus').text('Save failed'); },
			complete: function () { $btn.prop('disabled', false); }
		});
	});

	$(window).on('resize', syncStickyBarOffset);
	$(document).on('click', '#sidebarToggle, .sidebar-toggle, [data-sidebar-toggle]', function () {
		setTimeout(syncStickyBarOffset, 280);
	});
	var sideEl = document.querySelector('.dual-sidebar');
	if (sideEl && typeof MutationObserver !== 'undefined') {
		new MutationObserver(syncStickyBarOffset).observe(sideEl, { attributes: true, attributeFilter: ['class'] });
	}

	buildTabs();
	loadRole('AD');
	syncStickyBarOffset();
})(jQuery);
</script>
<?php } ?>
</body>
</html>
