<?php
require_once EW_WEB_ROOT . '/include/ew_quotation_module_flag.php';
ew_quotation_module_deny_web();
require_once dirname(__DIR__, 3) . '/include/connect.php';
require_once EW_WEB_ROOT . '/include/function.php';
require_once EW_WEB_ROOT . '/include/vehicle_type_helpers.php';
require_once EW_WEB_ROOT . '/include/quotation_destination_master.php';

ew_vehicle_type_ensure_schema($conn);
quotation_dest_master_ensure_tables($conn);

$singleton = quotation_dest_master_get_singleton($conn);
$id = $singleton ? (int) $singleton['master_id'] : 0;

$page_title_suffix = '';
$extra_city_ids = array();
if ($id > 0) {
	$page_title_suffix = trim((string) ($singleton['master_name'] ?? ''));
	$dest_rows_form = quotation_dest_master_hydrate_rows_for_form($conn, $id);
	$extra_city_ids = quotation_dest_master_city_ids($conn, $id);
} else {
	$dest_rows_form = quotation_default_destination_rows_for_form();
}

$modes = quotation_mode_transport_catalog($conn);
$dest_row_count = count($dest_rows_form);
$md_compact_cities = quotation_destination_rows_use_compact_cities($dest_row_count);
$city_catalog = $md_compact_cities
	? quotation_city_state_catalog($conn, $extra_city_ids, true)
	: quotation_city_state_catalog($conn, $extra_city_ids);
$city_catalog_template = quotation_city_state_catalog($conn, $extra_city_ids);
$vehicle_types = ew_vehicle_type_list($conn, true);
$delivery_days_opts = quotation_delivery_days_options();
$empty_row = quotation_default_destination_rows_for_form()[0];
$vehicle_json = array();
foreach ($vehicle_types as $vt) {
	$vid = (int) ($vt['vehicle_type_id'] ?? 0);
	if ($vid <= 0) {
		continue;
	}
	$vehicle_json[$vid] = array(
		'label' => function_exists('quotation_vehicle_type_dropdown_label')
			? quotation_vehicle_type_dropdown_label($conn, $vid, $vt['type_name'] ?? '')
			: trim((string) ($vt['type_name'] ?? '')),
	);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<?php include EW_WEB_ROOT . '/include/title.php'; ?>
	<?php include EW_WEB_ROOT . '/include/css_js.php'; ?>
	<meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" name="viewport">
	<style>
		#md_dest_table input.form-control, #md_dest_table select.form-control { height: 34px; font-size: 12px; padding: 4px 6px; }
		#md_dest_table .md-row-actions { width: 72px; white-space: nowrap; vertical-align: middle; text-align: center !important; }
		.md-row-action .md-row-btn {
			display: inline-flex; align-items: center; justify-content: center;
			width: 28px; height: 28px; border: 1px solid #cbd5e1; border-radius: 6px;
			background: var(--ewd-card, #fff); cursor: pointer; padding: 0; line-height: 1;
		}
		.md-row-action .md-row-btn + .md-row-btn { margin-left: 4px; }
		.md-row-action .md-row-btn.is-add { color: var(--ewd-success, #059669); border-color: var(--ewd-border, #86efac); }
		.md-row-action .md-row-btn.is-add:hover { background: var(--ewd-surface, #ecfdf5); }
		.md-row-action .md-row-btn.is-remove { color: var(--ewd-danger, #dc2626); border-color: #fca5a5; }
		.md-row-action .md-row-btn.is-remove:hover { background: var(--ewd-surface, #fef2f2); }
		.ew-dest-master-footer { padding: 16px 24px 24px; margin-top: 16px; border-top: 1px solid var(--ewd-border, #e2e8f0); }
		#md_dest_table th .req { color: var(--ewd-danger, #dc2626); font-weight: 700; }
		#md_dest_table .md-field-error { border-color: #dc2626 !important; background-color: var(--ewd-surface, #fef2f2) !important; }
		#md_dest_table select.md-field-error.select2-hidden-accessible + .select2-container .select2-selection--single {
			border-color: #dc2626 !important;
			background-color: var(--ewd-surface, #fef2f2) !important;
		}
		#md_dest_table tr.ew-dest-master-page-hidden { display: none; }
		#md_dest_pagination .paginate_button {
			cursor: pointer;
			font-family: inherit;
			line-height: 1;
		}
		#md_dest_pagination .paginate_button:disabled {
			opacity: .45;
			cursor: default;
			pointer-events: none;
		}
		#md_dest_pagination .paginate_ellipsis {
			pointer-events: none;
			border-color: transparent !important;
			background: transparent !important;
		}
	</style>
</head>
<body class="page-header-fixed bg-1">
<div class="modal-shiftfix">
	<div class="navbar navbar-fixed-top scroll-hide">
		<?php require_once EW_WEB_ROOT . '/include/header.php'; require_once EW_WEB_ROOT . '/include/menu.php'; ?>
	</div>
	<div class="container-fluid main-content new_dpt_bottom">
		<div class="row">
			<div class="col-md-12">
				<div class="ew-page-v2 ew-page-v2--invoice">
					<div class="ew-page-head">
						<div class="ew-page-head-left">
							<a href="quotation_consignor_multi_dest_list.php" class="ew-back-btn"><i class="fa fa-arrow-left"></i></a>
							<h1 class="ew-page-title">Quotation Master</h1>
						</div>
					</div>

					<form id="dest_master_form">
						<input type="hidden" name="form_name" value="save_quotation_dest_master" />
						<input type="hidden" name="master_id" id="master_id" value="<?php echo (int) $id; ?>" />
						<div id="response" class="alert alert-danger" style="display:none;margin:0 16px 12px;"><div class="message" style="text-align:center"></div></div>

						<div class="ew-card ew-invoice-details-card">
							<h2 class="ew-card-section-title">Destinations &amp; charges</h2>
<p class="ew-field-hint" style="margin:0 0 10px;"></p>							
							<div class="ew-table-wrap ew-dest-master-table-wrap">
								<table class="table table-bordered table-condensed ew-form-drag-table" id="md_dest_table">
									<thead>
										<tr>
											<th style="min-width:180px;">Origin (City — State)</th>
											<th style="min-width:180px;">Destination (City — State)</th>
											<th style="min-width:120px;">Mode</th>
											<th style="min-width:180px;">Source of transport</th>
											<th style="min-width:110px;">Delivery days <span class="req">*</span></th>
											<th style="min-width:100px;">Weight</th>
											<th>Freight charges <span class="req">*</span></th>
											<th>Pickup &amp; Delivery <span class="req">*</span></th>
											<th class="text-center md-row-actions col-actions" title="Add / remove row"> </th>
										</tr>
									</thead>
									<tbody id="md_dest_tbody">
										<?php foreach ($dest_rows_form as $dr) {
											echo quotation_render_destination_row_html($conn, $dr, $city_catalog, $modes, $vehicle_types, $delivery_days_opts, true, array(), array(), $md_compact_cities);
										} ?>
									</tbody>
								</table>
							</div>
							<div class="ew-table-footer ew-dest-master-table-footer ew-erp-list ew-list-layout-ready" id="md_dest_table_footer">
								<div class="ew-table-footer-left ew-dt-footer-left">
									<div class="ew-dt-footer-meta">
										<div class="dataTables_info ew-dt-info" id="md_dest_pager_info"></div>
										<div class="dataTables_length ew-dt-length">
											<label><select id="md_dest_page_size" class="ew-page-size" aria-label="Rows per page">
												<option value="10">10</option>
												<option value="25" selected>25</option>
												<option value="50">50</option>
											</select></label>
										</div>
									</div>
								</div>
								<div class="ew-dt-footer-right ew-pagination" id="md_dest_pagination" aria-label="Destination row pages"></div>
							</div>
							<div class="ew-form-footer ew-invoice-form-footer ew-dest-master-footer">
								<button type="button" class="ew-btn-v2 ew-btn-v2-primary btn-save-dest-master" id="btn_save_dest_master">Submit</button>
							</div>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php require_once EW_WEB_ROOT . '/include/footer.php'; ?>
	</div>
</div>

<div id="md_row_template" style="display:none;">
	<table><tbody><?php echo quotation_render_destination_row_html($conn, $empty_row, $city_catalog_template, $modes, $vehicle_types, $delivery_days_opts, true, array(), array(), false); ?></tbody></table>
</div>

<script>
window.QUOTATION_DEST_MASTER_ONLY = true;
window.QUOTATION_DEST_MASTER_MAX_ROWS = <?php echo (int) QUOTATION_DEST_MASTER_MAX_ROWS; ?>;
window.QUOTATION_VEHICLE_MAP = <?php echo json_encode($vehicle_json); ?>;
</script>
<script src="javascripts/ew-remote-source.js?v=20261114search"></script>
<script src="javascripts/quotation-consignor-multi-dest-form.js?v=20261202bulk"></script>
<script src="javascripts/quotation-destination-master-form.js?v=20261202bulk"></script>
</body>
</html>
