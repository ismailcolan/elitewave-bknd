<?php
require_once EW_WEB_ROOT . '/include/ew_quotation_module_flag.php';
ew_quotation_module_deny_web();
require_once dirname(__DIR__, 3) . '/include/connect.php';
require_once EW_WEB_ROOT . '/include/function.php';
require_once EW_WEB_ROOT . '/include/quotation_functions.php';
require_once EW_WEB_ROOT . '/include/vehicle_type_helpers.php';
require_once EW_WEB_ROOT . '/include/quotation_consignor_multi_dest.php';
require_once EW_WEB_ROOT . '/include/quotation_destination_master.php';

ensure_rate_quotation_tables($conn);
ew_vehicle_type_ensure_schema($conn);

$quote_type_fixed = 'consignor_multi_destination';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$is_create = !empty($_GET['create']);
if ($id <= 0 && !$is_create) {
	header('Location: quotation_consignor_multi_dest_list.php');
	exit;
}

$quote_no = quotation_preview_number($conn);
$quote_date = date('d-m-Y');
$valid_till = date('d-m-Y', strtotime('+7 days'));

if ($id > 0) {
	$master = quotation_get($conn, $id);
	if (!$master) {
		header('Location: quotation_consignor_multi_dest_list.php');
		exit;
	}
	if (quotation_is_multi_mode_quote_type($master['quote_type'] ?? '')) {
		header('Location: quotation_all_modes.php?id=' . $id);
		exit;
	}
	if (!quotation_is_consignor_multi_dest_quote_type($master['quote_type'] ?? '')) {
		header('Location: quotation.php?id=' . $id);
		exit;
	}
	$quote_no = $master['quote_no'];
	$quote_date = $master['quote_date'];
	$valid_till = $master['valid_till'] ?: $valid_till;
} else {
	$master = array(
		'quotation_id' => 0,
		'status' => 'draft',
		'quote_type' => $quote_type_fixed,
		'subject' => '',
		'party_id' => 0,
		'party_name' => '',
		'customer_mode' => 'new',
		'attn_name' => '',
		'party_email' => '',
		'party_mobile' => '',
		'gst_rate' => 18,
		'terms_notes' => 'We look forward to your confirmation and the opportunity to serve you.',
		'cfs_port_factory' => '',
		'part_number' => '',
		'quotation_approval' => '',
		'freight_paid_by' => '',
		'payment_terms' => '30_days',
		'taxable_value' => 0,
		'total_amount' => 0,
	);
}

$status = $master['status'] ?? 'draft';
$editable = quotation_is_editable($status);
$form_editable = quotation_form_editable($status);
$can_pdf = in_array($status, array('approved', 'sent', 'customer_confirmed', 'converted'), true);

$clients_q = mysqli_query($conn, "SELECT client_id, client_company_name FROM client WHERE status=0 ORDER BY client_company_name ASC");
$customer_mode = trim((string) ($master['customer_mode'] ?? ''));
if ($customer_mode !== 'existing' && $customer_mode !== 'new') {
	$customer_mode = ((int) ($master['party_id'] ?? 0) > 0 && trim((string) ($master['party_name'] ?? '')) === '') ? 'existing' : 'new';
}
if ($customer_mode === 'existing' && trim((string) ($master['party_name'] ?? '')) === '' && (int) ($master['party_id'] ?? 0) > 0) {
	$master['party_name'] = quotation_party_name($conn, (int) $master['party_id']);
}

$vehicle_types = ew_vehicle_type_list($conn, true);
$vehicle_json = array();
foreach ($vehicle_types as $vt) {
	$snap = quotation_vehicle_snapshot($conn, (int) $vt['vehicle_type_id']);
	$vid = (int) $vt['vehicle_type_id'];
	$vehicle_json[$vid] = array(
		'label' => quotation_vehicle_type_dropdown_label($conn, $vid, $vt['type_name'] ?? ''),
		'dim_display' => $snap['dim_display'],
	);
}
$modes = quotation_mode_transport_catalog($conn);
$extra_city_ids = array();
if ($id > 0) {
	foreach (quotation_get_destination_rows($conn, $id) as $dest_row) {
		foreach (array('origin_city_id', 'destination_city_id') as $col) {
			$cid = (int) ($dest_row[$col] ?? 0);
			if ($cid > 0) {
				$extra_city_ids[$cid] = $cid;
			}
		}
	}
}
$dest_rows_form = quotation_hydrate_destination_rows_for_form($conn, $id > 0 ? $id : 0);
$dest_row_count = count($dest_rows_form);
$md_compact_cities = quotation_destination_rows_use_compact_cities($dest_row_count);
$city_catalog = $md_compact_cities
	? quotation_city_state_catalog($conn, array_values($extra_city_ids), true)
	: quotation_city_state_catalog($conn, array_values($extra_city_ids));
$city_catalog_template = quotation_city_state_catalog($conn, array_values($extra_city_ids));
$delivery_days_opts = quotation_delivery_days_options();
$empty_row = quotation_default_destination_rows_for_form()[0];
$dest_masters = $form_editable ? quotation_dest_master_list_for_picker($conn) : array();
$dest_master_singleton_id = $dest_masters ? (int) ($dest_masters[0]['master_id'] ?? 0) : 0;
$prev_dest_quotations = $form_editable ? quotation_multi_dest_copy_picker_list($conn, $id) : array();
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<?php include EW_WEB_ROOT . '/include/title.php'; ?>
	<?php include EW_WEB_ROOT . '/include/css_js.php'; ?>
	<meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" name="viewport">
	<style>
		.ew-page-v2--invoice .ew-form-grid--quotation { grid-template-columns: repeat(4, minmax(0, 1fr)); }
		.ew-page-v2--invoice .ew-form-grid--quotation .span-2 { grid-column: span 2; }
		.ew-page-v2--invoice .ew-form-grid--quotation .span-4 { grid-column: span 4; }
		.ew-status-pill { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; background: var(--ewd-surface, #e2e8f0); color: var(--ewd-link, #334155); margin-right: 8px; }
		.ew-quotation-layout { display: block; }
		.ew-letter-preview-host { display: none !important; }
		.ew-letter-preview,
		#quotationPreviewModalBody.ew-letter-preview { background: var(--ewd-card, #fff); border: 1px solid var(--ewd-border, #d8e0ea); border-radius: 8px; padding: 20px 22px; font-size: 13px; line-height: 1.55; color: var(--ewd-text, #1e293b); }
		#quotationPreviewModal .ew-v2-modal-body.ew-letter-preview { border: none; border-radius: 0; max-height: min(75vh, 720px); overflow-y: auto; }
		.ew-letter-preview h4 { text-align: center; font-size: 14px; font-weight: 700; text-decoration: underline; margin: 0 0 16px; }
		.ew-letter-preview table.charges { width: 100%; border-collapse: collapse; font-size: 11px; }
		.ew-letter-preview .pv-section { margin: 12px 0 6px; font-size: 12px; font-weight: 700; color: var(--ewd-text, #021659); border-bottom: 2px solid #021659; }
		#md_dest_table input.form-control, #md_dest_table select.form-control { height: 34px; font-size: 12px; padding: 4px 6px; }
		#md_dest_table .md-row-total { background: var(--ewd-surface, #f1f5f9); font-weight: 700; text-align: right; }
		#md_dest_table .md-row-actions { width: 72px; white-space: nowrap; vertical-align: middle; }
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
		.quotation-readonly .form-control:not([readonly]) { pointer-events: none; background: var(--ewd-surface, #f8fafc); }
		#md_dest_table .md-field-error { border-color: #dc2626 !important; background-color: var(--ewd-surface, #fef2f2) !important; }
		#md_dest_table select.md-field-error.select2-hidden-accessible + .select2-container .select2-selection--single {
			border-color: #dc2626 !important;
			background-color: var(--ewd-surface, #fef2f2) !important;
		}
		#md_dest_table tr.ew-dest-master-page-hidden { display: none; }
		#md_dest_table tr.ew-md-origin-excluded { display: none !important; }
		#md_dest_pagination .paginate_button { cursor: pointer; font-family: inherit; line-height: 1; }
		#md_dest_pagination .paginate_button:disabled { opacity: .45; cursor: default; pointer-events: none; }
		#md_dest_pagination .paginate_ellipsis { pointer-events: none; border-color: transparent !important; background: transparent !important; }
		#md_dest_table_footer.md-dest-bulk-hidden { display: none !important; }
		.md-origin-filter-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-top: 4px; }
		.md-origin-dd { position: relative; min-width: 240px; max-width: 320px; flex: 0 1 280px; }
		.md-dest-filter-wrap { min-width: 240px; max-width: 320px; flex: 0 1 280px; }
		.md-dest-filter-wrap .select2-container { width: 100% !important; }
		.md-dest-filter-wrap .select2-container .select2-selection--single,
		.md-dest-filter-wrap select.form-control { height: 36px; border-color: #cbd5e1; border-radius: 6px; font-size: 13px; }
		.md-dest-filter-wrap .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 34px; }
		.md-dest-filter-wrap .select2-container--default .select2-selection--single .select2-selection__arrow { height: 34px; }
		.md-origin-dd-toggle {
			width: 100%; display: flex; align-items: center; justify-content: space-between; gap: 8px;
			height: 36px; padding: 0 12px; border: 1px solid #cbd5e1; border-radius: 6px;
			background: var(--ewd-card, #fff); color: var(--ewd-text, #1e293b);
			font-size: 13px; cursor: pointer; text-align: left;
		}
		.md-origin-dd-toggle:hover { border-color: #94a3b8; }
		.md-origin-dd.is-open .md-origin-dd-toggle { border-color: #021659; box-shadow: 0 0 0 2px rgba(2, 22, 89, 0.12); }
		.md-origin-dd-label { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
		.md-origin-dd-caret { font-size: 11px; color: #64748b; transition: transform .15s ease; flex-shrink: 0; }
		.md-origin-dd.is-open .md-origin-dd-caret { transform: rotate(180deg); }
		.ew-card.ew-card--overflow-visible { overflow: visible !important; }
		.md-origin-dd-panel {
			display: none; position: absolute; top: calc(100% + 4px); left: 0; right: 0; z-index: 200;
			background: var(--ewd-card, #fff); border: 1px solid #cbd5e1; border-radius: 8px;
			box-shadow: 0 10px 25px rgba(15, 23, 42, 0.14); padding: 8px;
		}
		.md-origin-dd.is-open .md-origin-dd-panel { display: block; }
		.md-origin-dd-search-wrap { margin-bottom: 6px; }
		.md-origin-dd-search { height: 32px !important; font-size: 12px !important; }
		.md-origin-dd-actions {
			display: flex; align-items: center; justify-content: space-between; gap: 8px;
			padding: 4px 2px 6px; border-bottom: 1px solid #e2e8f0; margin-bottom: 4px;
		}
		.md-origin-dd-action-btn {
			background: none; border: none; padding: 2px 4px; font-size: 12px; font-weight: 600;
			color: #021659; cursor: pointer; border-radius: 4px;
		}
		.md-origin-dd-action-btn:hover { background: #eff6ff; text-decoration: underline; }
		.md-origin-dd-action-btn--clear { color: #dc2626; }
		.md-origin-dd-action-btn--clear:hover { background: #fef2f2; }
		.md-origin-dd-list { max-height: 230px; overflow-y: auto; padding: 2px 0; }
		.md-origin-dd-item {
			display: flex; align-items: center; gap: 8px; padding: 5px 6px; margin: 0;
			border-radius: 5px; cursor: pointer; font-size: 12.5px; font-weight: 400; color: #1e293b;
		}
		.md-origin-dd-item:hover { background: #f1f5f9; }
		.md-origin-dd-item input[type="checkbox"] { margin: 0; flex-shrink: 0; cursor: pointer; }
		.md-origin-dd-item-name { flex: 1 1 auto; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
		.md-origin-dd-item-count { font-size: 11px; color: #64748b; flex-shrink: 0; }
		.md-origin-dd-empty { padding: 10px 6px; text-align: center; font-size: 12px; color: #64748b; }
		.md-origin-count-badge {
			display: inline-flex; align-items: center; padding: 5px 10px; border-radius: 999px;
			font-size: 12px; font-weight: 600; background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe;
		}
		.md-origin-count-badge.is-empty { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }
		.md-origin-empty-warn {
			margin-top: 8px; padding: 8px 12px; border-radius: 6px; font-size: 12.5px; font-weight: 600;
			background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;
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
							<h1 class="ew-page-title"><?php echo $id > 0 ? 'Quotation/Proforma Invoice' : 'Create Quotation/Proforma Invoice'; ?></h1>
						</div>
						<div class="ew-toolbar-right">
							<span class="ew-status-pill"><?php echo htmlspecialchars(quotation_status_label($status)); ?></span>
							<a href="quotation_consignor_multi_dest_list.php" class="ew-btn-v2 ew-btn-v2-outline">View List</a>
							<?php if ($can_pdf) { ?>
								<a href="quotation_pdf.php?id=<?php echo (int) $id; ?>" target="_blank" class="ew-btn-v2 ew-btn-v2-outline"><i class="fa fa-file"></i> PDF</a>
							<?php } ?>
						</div>
					</div>

					<form id="quotation_form">
						<input type="hidden" name="form_name" value="save_rate_quotation" />
						<input type="hidden" name="quotation_id" id="quotation_id" value="<?php echo (int) $id; ?>" />
						<input type="hidden" name="quotation_action" id="quotation_action" value="save_draft" />
						<input type="hidden" name="quote_type" value="<?php echo htmlspecialchars($quote_type_fixed); ?>" />

						<div id="response" class="alert alert-danger" style="display:none;margin:0 16px 12px;"><div class="message" style="text-align:center"></div></div>

						<div class="ew-quotation-layout">
							<div class="<?php echo $form_editable ? '' : 'quotation-readonly'; ?>">

								<div class="ew-card ew-invoice-details-card">
									<h2 class="ew-card-section-title">Quotation details</h2>
									<div class="ew-form-body">
										<div class="ew-form-grid ew-form-grid--invoice ew-form-grid--quotation">
											<div class="ew-field"><label>Quote no</label><div class="ew-invoice-no-display"><?php echo htmlspecialchars($quote_no); ?></div></div>
											<div class="ew-field"><label>Quote date <span class="req">*</span></label><?php echo ew_date_input(array('name' => 'quote_date', 'id' => 'quote_date', 'value' => $quote_date, 'required' => true, 'readonly' => !$form_editable)); ?></div>
											<div class="ew-field"><label>Valid till</label><?php echo ew_date_input(array('name' => 'valid_till', 'id' => 'valid_till', 'value' => $valid_till, 'readonly' => !$form_editable)); ?></div>
											<div class="ew-field span-4"><label>Subject</label><input type="text" name="subject" id="subject" class="form-control pv-bind" value="<?php echo htmlspecialchars($master['subject'] ?? ''); ?>" /></div>
											<div class="ew-field span-4"><label>Dear Sir / Madam</label><textarea name="letter_body" id="letter_body" class="form-control pv-bind" rows="3" <?php echo $form_editable ? '' : 'readonly'; ?>><?php echo htmlspecialchars(quotation_letter_body_for($master)); ?></textarea></div>
										</div>
									</div>
								</div>

								<div class="ew-card ew-invoice-details-card">
									<h2 class="ew-card-section-title">Consignor &amp; attention</h2>
									<div class="ew-form-body">
										<div class="ew-form-grid ew-form-grid--invoice ew-form-grid--quotation">
											<div class="ew-field span-4">
												<label>Customer type</label>
												<div class="ew-yesno-row" style="margin-top:4px;">
													<label><input type="radio" name="customer_mode" value="new" <?php echo $customer_mode === 'new' ? 'checked' : ''; ?> <?php echo $form_editable ? '' : 'disabled'; ?>> New consignor (not in system)</label>
													<label><input type="radio" name="customer_mode" value="existing" <?php echo $customer_mode === 'existing' ? 'checked' : ''; ?> <?php echo $form_editable ? '' : 'disabled'; ?>> Existing consignor</label>
												</div>
											</div>
											<div class="ew-field span-2 ew-customer-new" style="<?php echo $customer_mode === 'existing' ? 'display:none;' : ''; ?>">
												<label>Consignor (Company) <span class="req">*</span></label>
												<input type="text" name="party_name" id="party_name" class="form-control pv-bind" value="<?php echo htmlspecialchars($master['party_name'] ?? ''); ?>" />
											</div>
											<div class="ew-field span-2 ew-customer-existing" style="<?php echo $customer_mode === 'new' ? 'display:none;' : ''; ?>">
												<label>Consignor <span class="req">*</span></label>
												<select name="party_id" id="party_id" class="form-control" <?php echo $form_editable ? '' : 'disabled'; ?>>
													<option value="">Select consignor</option>
													<?php while ($c = mysqli_fetch_assoc($clients_q)) {
														$name = function_exists('ew_client_decrypt_name') ? ew_client_decrypt_name($c['client_company_name']) : $c['client_company_name'];
														$sel = ((int) $master['party_id'] === (int) $c['client_id']) ? ' selected' : '';
														echo '<option value="' . (int) $c['client_id'] . '"' . $sel . '>' . htmlspecialchars($name) . '</option>';
													} ?>
												</select>
											</div>
											<div class="ew-field span-2"><label>Kind Attn. <span class="req">*</span></label><input type="text" name="attn_name" id="attn_name" class="form-control pv-bind" value="<?php echo htmlspecialchars($master['attn_name'] ?? ''); ?>" /></div>
											<div class="ew-field span-2"><label>Email</label><input type="email" name="party_email" id="party_email" class="form-control" value="<?php echo htmlspecialchars($master['party_email'] ?? ''); ?>" /></div>
											<div class="ew-field span-2"><label>Mobile</label><input type="text" name="party_mobile" id="party_mobile" class="form-control" value="<?php echo htmlspecialchars($master['party_mobile'] ?? ''); ?>" /></div>
										</div>
									</div>
								</div>

								<div class="ew-card ew-invoice-details-card ew-card--overflow-visible">
									<h2 class="ew-card-section-title">Destinations &amp; charges</h2>
									<?php if ($form_editable) { ?>
									<input type="hidden" id="md_dest_master_id" value="<?php echo (int) $dest_master_singleton_id; ?>" />
									<div class="ew-form-body" style="padding-bottom:12px;">
										<div class="ew-form-grid ew-form-grid--invoice ew-form-grid--quotation">
											<?php if ($id <= 0 && $is_create) { ?>
											<div class="ew-field span-4">
												<label>How to fill destination rows</label>
												<div class="ew-yesno-row" style="margin-top:4px;">
													<label><input type="radio" name="md_dest_entry_mode" value="manual" checked> Enter new rows manually</label>
													<label><input type="radio" name="md_dest_entry_mode" value="master"> Pre-filled from Quotation Master</label>
												</div>
												<p class="ew-field-hint" style="margin:6px 0 0;">Manual starts with a blank row. Pre-filled copies Quotation Master into this quotation only.</p>
											</div>
											<?php } ?>
											<div class="ew-field span-4" id="md_origin_filter_wrap" style="margin-top:6px;">
												<label id="md_filter_bar_label">Copy from previous quotation</label>
												<div class="md-origin-filter-bar">
													<div class="md-origin-dd md-filter-only-item" id="md_origin_dd" style="display:none;">
														<button type="button" class="md-origin-dd-toggle" id="md_origin_dd_toggle" aria-haspopup="listbox" aria-expanded="false">
															<span class="md-origin-dd-label" id="md_origin_dd_label">All origins selected</span>
															<i class="fa fa-chevron-down md-origin-dd-caret" aria-hidden="true"></i>
														</button>
														<div class="md-origin-dd-panel" id="md_origin_dd_panel" role="listbox" aria-multiselectable="true">
															<div class="md-origin-dd-search-wrap">
																<input type="text" class="form-control md-origin-dd-search" id="md_origin_dd_search" placeholder="Search origins..." autocomplete="off" />
															</div>
															<div class="md-origin-dd-actions">
																<button type="button" class="md-origin-dd-action-btn" id="md_origin_select_all">Select All Origins</button>
																<button type="button" class="md-origin-dd-action-btn md-origin-dd-action-btn--clear" id="md_origin_clear_all">Clear Selection</button>
															</div>
															<div class="md-origin-dd-list" id="md_origin_dd_list"></div>
															<div class="md-origin-dd-empty" id="md_origin_dd_empty" style="display:none;">No matching origins</div>
														</div>
													</div>
													<div class="md-dest-filter-wrap md-filter-only-item" style="display:none;">
														<select id="md_dest_filter_select" class="form-control" aria-label="Set Destination" data-placeholder="Default Destination (Master)">
															<option value=""></option>
															<?php foreach ($city_catalog_template as $c_opt) {
																$cid_opt = (int) ($c_opt['city_id'] ?? 0);
																$clbl_opt = (string) ($c_opt['label'] ?? '');
																if ($cid_opt <= 0 || $clbl_opt === '') {
																	continue;
																}
																?>
																<option value="<?php echo $cid_opt; ?>"><?php echo htmlspecialchars($clbl_opt, ENT_QUOTES, 'UTF-8'); ?></option>
															<?php } ?>
														</select>
													</div>
													<div class="md-origin-dd md-filter-only-item" id="md_mode_dd" style="display:none;">
														<button type="button" class="md-origin-dd-toggle" id="md_mode_dd_toggle" aria-haspopup="listbox" aria-expanded="false">
															<span class="md-origin-dd-label" id="md_mode_dd_label">All modes selected</span>
															<i class="fa fa-chevron-down md-origin-dd-caret" aria-hidden="true"></i>
														</button>
														<div class="md-origin-dd-panel" id="md_mode_dd_panel" role="listbox" aria-multiselectable="true">
															<div class="md-origin-dd-search-wrap">
																<input type="text" class="form-control md-origin-dd-search" id="md_mode_dd_search" placeholder="Search modes..." autocomplete="off" />
															</div>
															<div class="md-origin-dd-actions">
																<button type="button" class="md-origin-dd-action-btn" id="md_mode_select_all">Select All Modes</button>
																<button type="button" class="md-origin-dd-action-btn md-origin-dd-action-btn--clear" id="md_mode_clear_all">Clear Selection</button>
															</div>
															<div class="md-origin-dd-list" id="md_mode_dd_list"></div>
															<div class="md-origin-dd-empty" id="md_mode_dd_empty" style="display:none;">No matching modes</div>
														</div>
													</div>
													<div class="md-dest-filter-wrap" id="md_copy_prev_quote_wrap">
														<select id="md_copy_prev_quote_select" class="form-control" aria-label="Copy from previous quotation" data-placeholder="Copy from previous quotation...">
															<option value=""></option>
															<?php foreach ($prev_dest_quotations as $pq) {
																$pq_id = (int) ($pq['quotation_id'] ?? 0);
																if ($pq_id <= 0) {
																	continue;
																}
																$pq_label = trim((string) ($pq['quote_no'] ?? ('#' . $pq_id)));
																if (!empty($pq['party_name'])) {
																	$pq_label .= ' — ' . $pq['party_name'];
																}
																$pq_label .= ' (' . (int) ($pq['row_count'] ?? 0) . ' rows)';
																?>
																<option value="<?php echo $pq_id; ?>"><?php echo htmlspecialchars($pq_label, ENT_QUOTES, 'UTF-8'); ?></option>
															<?php } ?>
														</select>
													</div>
													<span class="md-origin-count-badge md-filter-only-item" id="md_origin_count_badge" style="display:none;"></span>
												</div>
												<div class="md-origin-empty-warn" id="md_origin_empty_warn" style="display:none;">
													<i class="fa fa-exclamation-triangle" aria-hidden="true"></i> <span id="md_origin_empty_warn_text">Select at least one origin</span>
												</div>
											</div>
										</div>
									</div>
									<?php } ?>
									<div class="ew-table-wrap">
										<table class="table table-bordered table-condensed" id="md_dest_table">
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
													<?php if ($form_editable) { ?><th class="text-center md-row-actions"> </th><?php } ?>
												</tr>
											</thead>
											<tbody id="md_dest_tbody">
												<?php foreach ($dest_rows_form as $dr) {
													echo quotation_render_destination_row_html($conn, $dr, $city_catalog, $modes, $vehicle_types, $delivery_days_opts, $form_editable, array(), array(), $md_compact_cities);
												} ?>
											</tbody>
										</table>
									</div>
									<div class="ew-table-footer ew-dest-master-table-footer ew-erp-list ew-list-layout-ready md-dest-bulk-hidden" id="md_dest_table_footer">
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
								</div>

								<div class="ew-card ew-invoice-details-card">
									<h2 class="ew-card-section-title">CFS Details</h2>
									<div class="ew-form-body">
										<div class="ew-form-grid ew-form-grid--invoice ew-form-grid--quotation">
											<div class="ew-field span-2"><label>CFS / Port / Factory / Warehouse</label><input type="text" name="cfs_port_factory" id="cfs_port_factory" class="form-control pv-bind" value="<?php echo htmlspecialchars($master['cfs_port_factory'] ?? ''); ?>" /></div>
											<div class="ew-field span-2"><label>Article No.</label><input type="text" name="part_number" id="part_number" class="form-control pv-bind" value="<?php echo htmlspecialchars($master['part_number'] ?? ''); ?>" /></div>
											<div class="ew-field span-2"><label>Quotation approval</label><select name="quotation_approval" id="quotation_approval" class="form-control pv-bind-select"><option value="">Select</option><?php foreach (quotation_quotation_approval_options() as $k => $lbl) {
												$sel = (($master['quotation_approval'] ?? '') === $k) ? ' selected' : '';
												echo '<option value="' . htmlspecialchars($k, ENT_QUOTES, 'UTF-8') . '"' . $sel . '>' . htmlspecialchars($lbl) . '</option>';
											} ?></select></div>
											<div class="ew-field"><label>Freight paid by</label><select name="freight_paid_by" id="freight_paid_by" class="form-control pv-bind-select"><option value="">Select</option><?php foreach (quotation_consignment_mode_options($conn) as $k => $lbl) {
												if ($lbl === '') continue;
												$sel = (($master['freight_paid_by'] ?? '') === (string) $k) ? ' selected' : '';
												echo '<option value="' . htmlspecialchars($k, ENT_QUOTES, 'UTF-8') . '"' . $sel . '>' . htmlspecialchars($lbl) . '</option>';
											} ?></select></div>
											<div class="ew-field"><label>Payment terms</label><select name="payment_terms" id="payment_terms" class="form-control pv-bind-select"><?php foreach (quotation_payment_terms_options() as $k => $lbl) {
												$sel = (($master['payment_terms'] ?? '30_days') === (string) $k) ? ' selected' : '';
												echo '<option value="' . htmlspecialchars($k, ENT_QUOTES, 'UTF-8') . '"' . $sel . '>' . htmlspecialchars($lbl) . '</option>';
											} ?></select></div>
										</div>
										<input type="hidden" name="gst_rate" id="gst_rate" value="<?php echo htmlspecialchars((string) ($master['gst_rate'] ?? 18)); ?>" />
										<input type="hidden" id="taxable_value" value="" />
										<input type="hidden" id="gst_amount" value="" />
										<input type="hidden" id="total_amount" value="" />
										<div class="ew-form-grid ew-form-grid--invoice ew-form-grid--quotation" style="margin-top:12px;">
											<div class="ew-field span-4"><label>Terms &amp; notes</label><textarea name="terms_notes" id="terms_notes" class="form-control pv-bind" rows="2"><?php echo htmlspecialchars($master['terms_notes'] ?? ''); ?></textarea></div>
										</div>
									</div>
									<?php require EW_WEB_ROOT . '/include/quotation_form_footer.php'; ?>
								</div>
							</div>
							<aside class="ew-letter-preview ew-letter-preview-host" id="letter_preview" aria-hidden="true"></aside>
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

<div class="ew-v2-modal-backdrop" id="quotationPreviewModal">
	<div class="ew-v2-modal ew-v2-modal--lg">
		<div class="ew-v2-modal-head">
			<h3>Quotation preview</h3>
			<button type="button" class="ew-v2-modal-close" data-ew-v2-close>&times;</button>
		</div>
		<div class="ew-v2-modal-body ew-letter-preview" id="quotationPreviewModalBody"></div>
		<div class="ew-v2-modal-foot">
			<button type="button" class="btn btn-default-outline" data-ew-v2-close>Close</button>
		</div>
	</div>
</div>

<div class="ew-v2-modal-backdrop" id="rejectQuotationModal">
	<div class="ew-v2-modal">
		<div class="ew-v2-modal-head"><h3>Reject quotation</h3><button type="button" class="ew-v2-modal-close" data-ew-v2-close>&times;</button></div>
		<div class="ew-v2-modal-body"><label>Remarks <span style="color:red">*</span></label><textarea id="reject_remarks" class="form-control" rows="3"></textarea></div>
		<div class="ew-v2-modal-foot"><button type="button" class="btn btn-default-outline" data-ew-v2-close>Close</button><button type="button" class="btn btn-primary" id="confirm_reject">Reject</button></div>
	</div>
</div>

<script>
window.QUOTATION_LETTER_INTRO = <?php echo json_encode(quotation_letter_intro_text()); ?>;
window.QUOTATION_VEHICLE_MAP = <?php echo json_encode($vehicle_json); ?>;
window.QUOTATION_PAYMENT_LABELS = <?php echo json_encode(quotation_payment_terms_options()); ?>;
window.QUOTATION_PREVIEW_IN_MODAL = true;
window.QUOTATION_RETURN_PAGE = 'quotation_consignor_multi_dest.php';
window.QUOTATION_DEST_MASTER_SINGLETON_ID = <?php echo (int) $dest_master_singleton_id; ?>;
window.QUOTATION_DEST_MASTER_MAX_ROWS = <?php echo (int) quotation_destination_max_rows(); ?>;
</script>
<script src="javascripts/ew-remote-source.js?v=20261114search"></script>
<script src="javascripts/quotation-consignor-multi-dest-form.js?v=20261204copy"></script>
<?php echo quotation_customer_approve_modal_html(); ?>
<?php echo quotation_customer_approve_script('quotation_consignor_multi_dest_list.php?tab=approved'); ?>
</body>
</html>
