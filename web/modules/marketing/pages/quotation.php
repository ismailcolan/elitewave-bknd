<?php
require_once EW_WEB_ROOT . '/include/ew_quotation_module_flag.php';
ew_quotation_module_deny_web();
require_once dirname(__DIR__, 3) . '/include/connect.php';
require_once EW_WEB_ROOT . '/include/function.php';
require_once EW_WEB_ROOT . '/include/quotation_functions.php';
require_once EW_WEB_ROOT . '/include/vehicle_type_helpers.php';
require_once EW_WEB_ROOT . '/include/cfs_master_helpers.php';
ew_cfs_master_ensure_schema($conn);
ensure_rate_quotation_tables($conn);
ew_vehicle_type_ensure_schema($conn);

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$is_create = !empty($_GET['create']);
if ($id <= 0 && !$is_create) {
	header('Location: quotation_list.php');
	exit;
}

$master = null;
$lines = quotation_default_lines();
$quote_no = quotation_preview_number($conn);
$quote_date = date('d-m-Y');
$valid_till = date('d-m-Y', strtotime('+7 days'));

if ($id > 0) {
	$master = quotation_get($conn, $id);
	if (!$master) {
		header('Location: quotation_list.php');
		exit;
	}
	if (quotation_is_consignor_multi_dest_quote_type($master['quote_type'] ?? '')) {
		header('Location: quotation_consignor_multi_dest.php?id=' . $id);
		exit;
	}
	if (quotation_is_multi_mode_quote_type($master['quote_type'] ?? '')) {
		header('Location: quotation_all_modes.php?id=' . $id);
		exit;
	}
	$db_lines = quotation_get_lines($conn, $id);
	if ($db_lines) {
		$lines = array();
		foreach ($db_lines as $ln) {
			$lines[] = array(
				'charge_label' => $ln['charge_label'],
				'amount' => rtrim(rtrim(number_format((float) $ln['amount'], 2, '.', ''), '0'), '.'),
				'is_taxable' => (int) $ln['is_taxable'],
				'remarks' => $ln['remarks'] ?? '',
			);
		}
	}
	$quote_no = $master['quote_no'];
	$quote_date = $master['quote_date'];
	$valid_till = $master['valid_till'] ?: $valid_till;
} else {
	$master = array(
		'quotation_id' => 0,
		'status' => 'draft',
		'quote_type' => 'door_to_door',
		'subject' => '',
		'party_id' => 0,
		'party_name' => '',
		'customer_mode' => 'new',
		'origin_city_id' => 0,
		'destination_city_id' => 0,
		'attn_name' => '',
		'party_email' => '',
		'party_mobile' => '',
		'origin_text' => '',
		'loading_type' => '2_point',
		'mode_of_transportation' => 0,
		'train_id' => 0,
		'flight_id' => 0,
		'journey_hours' => '',
		'destination_name' => '',
		'unloading_at' => '',
		'delivery_address' => '',
		'vehicle_type_id' => 0,
		'gst_rate' => 18,
		'terms_notes' => 'We look forward to your confirmation and the opportunity to serve you.',
		'cfs_port_factory' => '',
		'part_number' => '',
		'license_number' => '',
		'aadhar_number' => '',
		'rc_number' => '',
		'quotation_approval' => '',
		'freight_paid_by' => '',
		'payment_terms' => '30_days',
		'taxable_value' => 0,
		'gst_amount' => 0,
		'total_amount' => 0,
	);
	$chatbot_request_id = isset($_GET['chatbot_quote_request_id']) ? (int) $_GET['chatbot_quote_request_id'] : 0;
	if ($is_create && $chatbot_request_id > 0) {
		require_once EW_WEB_ROOT . '/include/chatbot_quote_request_helpers.php';
		$chatReq = chatbot_quote_request_get($conn, $chatbot_request_id);
		if ($chatReq) {
			$master['party_name'] = $chatReq['company_name'] ?? '';
			$master['party_email'] = $chatReq['email'] ?? '';
			$master['party_mobile'] = $chatReq['contact_mobile'] ?? '';
			$master['origin_city_id'] = (int) ($chatReq['origin_city_id'] ?? 0);
			$master['destination_city_id'] = (int) ($chatReq['destination_city_id'] ?? 0);
			$master['destination_name'] = $chatReq['destination_text'] ?? '';
			$master['mode_of_transportation'] = (int) ($chatReq['mode_id'] ?? 0);
			$master['attn_name'] = $chatReq['company_name'] ?? '';
			$master['subject'] = 'Quotation from chatbot request ' . ($chatReq['request_no'] ?? '');
			$note = 'Chatbot request ' . ($chatReq['request_no'] ?? '') . '. Weight: ' . ($chatReq['weight'] ?? '');
			if (($chatReq['transhipment_type'] ?? '') === 'multiple_location' && !empty($chatReq['locations'])) {
				$extra = array();
				foreach ($chatReq['locations'] as $loc) {
					$extra[] = $loc['label'] ?? '';
				}
				$note .= ' Extra locations: ' . implode(', ', $extra);
			}
			$master['terms_notes'] = $note;
		}
	}
}

$status = $master['status'] ?? 'draft';
$editable = quotation_is_editable($status);
$form_editable = quotation_form_editable($status);
$can_pdf = in_array($status, array('approved', 'sent', 'customer_confirmed', 'converted'), true);

$clients_q = mysqli_query($conn, "SELECT client_id, client_company_name FROM client WHERE status=0 ORDER BY client_company_name ASC");
$cities_q = mysqli_query($conn, "SELECT city_id, city_name FROM city WHERE status=0 ORDER BY city_name ASC");
$modes_q = mysqli_query($conn, "SELECT mode_id, mode_type FROM mode_of_transportation WHERE status=0 ORDER BY mode_type ASC");

$customer_mode = trim((string) ($master['customer_mode'] ?? ''));
if ($customer_mode !== 'existing' && $customer_mode !== 'new') {
	$customer_mode = ((int) ($master['party_id'] ?? 0) > 0 && trim((string) ($master['party_name'] ?? '')) === '') ? 'existing' : 'new';
}
if ($customer_mode === 'new' && (int) ($master['party_id'] ?? 0) > 0 && trim((string) ($master['party_name'] ?? '')) === '') {
	$customer_mode = 'existing';
}
if ($customer_mode === 'existing' && trim((string) ($master['party_name'] ?? '')) === '' && (int) ($master['party_id'] ?? 0) > 0) {
	$master['party_name'] = quotation_party_name($conn, (int) $master['party_id']);
}
// Train / flight lists are searched on demand (quotation_transport_search.php) — not preloaded.
$source_trains = array();
$source_flights = array();
$mode_kind_map = quotation_mode_kind_map($conn);
$vehicle_types = ew_vehicle_type_list($conn, true);
$vehicle_json = array();
foreach ($vehicle_types as $vt) {
	$snap = quotation_vehicle_snapshot($conn, (int) $vt['vehicle_type_id']);
	$vehicle_json[(int) $vt['vehicle_type_id']] = array(
		'label' => $vt['type_name'],
		'dim_display' => $snap['dim_display'],
	);
}

$dim_display = quotation_dim_display($master);
if ($dim_display === '' && !empty($master['vehicle_type_id'])) {
	$dim_display = quotation_vehicle_snapshot($conn, (int) $master['vehicle_type_id'])['dim_display'];
}

function ew_quotation_status_pill_class($status)
{
	$map = array(
		'pending_approval' => 'pending_approval',
		'approved' => 'approved',
		'customer_confirmed' => 'customer_confirmed',
		'rejected' => 'rejected',
	);
	return $map[$status] ?? '';
}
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
		.ew-page-v2--invoice .ew-form-grid--quotation .span-3 { grid-column: span 3; }
		.ew-page-v2--invoice .ew-form-grid--quotation .span-4 { grid-column: span 4; }
		.ew-status-pill { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; background: var(--ewd-surface, #e2e8f0); color: var(--ewd-link, #334155); margin-right: 8px; }
		.ew-status-pill.pending_approval { background: var(--ewd-warning-soft, #fef3c7); color: var(--ewd-warning, #92400e); }
		.ew-status-pill.approved, .ew-status-pill.customer_confirmed { background: var(--ewd-success-soft, #dcfce7); color: var(--ewd-success, #166534); }
		.ew-status-pill.rejected { background: var(--ewd-danger-soft, #fee2e2); color: var(--ewd-danger, #991b1b); }
		.ew-quotation-layout { display: grid; grid-template-columns: 1fr 380px; gap: 16px; align-items: start; }
		@media (max-width: 1200px) { .ew-quotation-layout { grid-template-columns: 1fr; } }
		.ew-letter-preview { background: var(--ewd-card, #fff); border: 1px solid var(--ewd-border, #d8e0ea); border-radius: 8px; padding: 20px 22px; font-size: 13px; line-height: 1.55; color: var(--ewd-text, #1e293b); max-height: calc(100vh - 120px); overflow-y: auto; position: sticky; top: 12px; }
		.ew-letter-preview h4 { text-align: center; font-size: 14px; font-weight: 700; text-decoration: underline; margin: 0 0 16px; }
		.ew-letter-preview table.charges { width: 100%; margin: 8px 0; border-collapse: collapse; }
		.ew-letter-preview table.charges td { padding: 3px 0; border-bottom: 1px solid var(--ewd-border, #e2e8f0); }
		.ew-letter-preview table.charges td:last-child { text-align: right; white-space: nowrap; font-weight: 600; }
		.ew-letter-preview .pv-section { margin: 12px 0 6px; font-size: 12px; font-weight: 700; color: var(--ewd-text, #021659); border-bottom: 2px solid #021659; padding-bottom: 3px; }
		.ew-letter-preview .pv-kv { margin: 4px 0; font-size: 12px; }
		.ew-letter-preview .pv-kv b { color: var(--ewd-text, #021659); }
		.ew-field-pair { display: flex; gap: 8px; }
		.ew-field-pair .form-control:first-child { flex: 1; min-width: 0; }
		.ew-field-pair .uom-select { flex: 0 0 100px; max-width: 120px; }
		.ew-dim-readonly { background: var(--ewd-surface, #f1f5f9); font-size: 12px; color: var(--ewd-text2, #475569); padding: 8px 10px; border-radius: 6px; border: 1px solid var(--ewd-border, #e2e8f0); min-height: 34px; }
		#charges_table input.form-control, #charges_table select.form-control { height: 34px; }
		.quotation-readonly .form-control:not([readonly]) { pointer-events: none; background: var(--ewd-surface, #f8fafc); }
		.ew-cfs-location-row { display: flex; flex-wrap: wrap; gap: 8px; align-items: stretch; }
		.ew-cfs-kind-select { flex: 0 0 132px; max-width: 160px; }
		.ew-cfs-location-row .ew-cfs-value-field { flex: 1 1 180px; min-width: 0; }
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
							<a href="quotation_list.php" class="ew-back-btn"><i class="fa fa-arrow-left"></i></a>
							<h1 class="ew-page-title"><?php echo $id > 0 ? 'Quotation/Proforma Invoice' : 'Create Quotation/Proforma Invoice'; ?></h1>
						</div>
						<div class="ew-toolbar-right">
							<span class="ew-status-pill <?php echo ew_quotation_status_pill_class($status); ?>"><?php echo htmlspecialchars(quotation_status_label($status)); ?></span>
							<a href="quotation_list.php" class="ew-btn-v2 ew-btn-v2-outline">View List</a>
							<?php if ($can_pdf) { ?>
								<a href="quotation_pdf.php?id=<?php echo (int) $id; ?>" target="_blank" class="ew-btn-v2 ew-btn-v2-outline"><i class="fa fa-file"></i> PDF</a>
							<?php } ?>
						</div>
					</div>

					<form id="quotation_form">
						<input type="hidden" name="form_name" value="save_rate_quotation" />
						<input type="hidden" name="quotation_id" id="quotation_id" value="<?php echo (int) $id; ?>" />
						<input type="hidden" name="quotation_action" id="quotation_action" value="save_draft" />
						<?php if ($is_create && !empty($chatbot_request_id)) { ?>
						<input type="hidden" name="chatbot_quote_request_id" id="chatbot_quote_request_id" value="<?php echo (int) $chatbot_request_id; ?>" />
						<?php } ?>

						<div id="response" class="alert alert-danger" style="display:none;margin:0 16px 12px;"><div class="message" style="text-align:center"></div></div>

						<div class="ew-quotation-layout">
							<div class="<?php echo $form_editable ? '' : 'quotation-readonly'; ?>">

								<div class="ew-card ew-invoice-details-card">
									<h2 class="ew-card-section-title">Quotation details</h2>
									<div class="ew-form-body">
										<div class="ew-form-grid ew-form-grid--invoice ew-form-grid--quotation">
											<div class="ew-field">
												<label>Quote no</label>
												<div class="ew-invoice-no-display" id="quote_no_display"><?php echo htmlspecialchars($quote_no); ?></div>
											</div>
											<div class="ew-field">
												<label>Quote date <span class="req">*</span></label>
												<?php echo ew_date_input(array('name' => 'quote_date', 'id' => 'quote_date', 'value' => $quote_date, 'required' => true, 'readonly' => !$form_editable)); ?>
											</div>
											<div class="ew-field">
												<label>Valid till</label>
												<?php echo ew_date_input(array('name' => 'valid_till', 'id' => 'valid_till', 'value' => $valid_till, 'readonly' => !$form_editable)); ?>
											</div>
											<div class="ew-field">
												<label>Quote type</label>
												<select name="quote_type" id="quote_type" class="form-control">
													<?php foreach (quotation_standard_quote_type_options() as $k => $lbl) {
														$sel = (($master['quote_type'] ?? '') === $k) ? ' selected' : '';
														echo '<option value="' . htmlspecialchars($k) . '"' . $sel . '>' . htmlspecialchars($lbl) . '</option>';
													} ?>
												</select>
											</div>
											<div class="ew-field span-4">
												<label>Subject</label>
												<input type="text" name="subject" id="subject" class="form-control pv-bind" value="<?php echo htmlspecialchars($master['subject'] ?? ''); ?>" />
											</div>
											<div class="ew-field span-4">
												<label>Dear Sir / Madam</label>
												<textarea name="letter_body" id="letter_body" class="form-control pv-bind" rows="3" <?php echo $form_editable ? '' : 'readonly'; ?>><?php echo htmlspecialchars(quotation_letter_body_for($master)); ?></textarea>
											</div>
										</div>
									</div>
								</div>

								<div class="ew-card ew-invoice-details-card">
									<h2 class="ew-card-section-title">Customer &amp; attention</h2>
									<div class="ew-form-body">
										<div class="ew-form-grid ew-form-grid--invoice ew-form-grid--quotation">
											<div class="ew-field span-4">
												<label>Customer type</label>
												<div class="ew-yesno-row" style="margin-top:4px;">
													<label><input type="radio" name="customer_mode" value="new" <?php echo $customer_mode === 'new' ? 'checked' : ''; ?> <?php echo $form_editable ? '' : 'disabled'; ?>> New client (not in system)</label>
													<label><input type="radio" name="customer_mode" value="existing" <?php echo $customer_mode === 'existing' ? 'checked' : ''; ?> <?php echo $form_editable ? '' : 'disabled'; ?>> Existing client</label>
												</div>
											</div>
											<div class="ew-field span-2 ew-customer-new" style="<?php echo $customer_mode === 'existing' ? 'display:none;' : ''; ?>">
												<label>To (Customer / Company) <span class="req">*</span></label>
												<input type="text" name="party_name" id="party_name" class="form-control pv-bind" maxlength="255" value="<?php echo htmlspecialchars($master['party_name'] ?? ''); ?>" placeholder="e.g. Astormueller Shoes, Bangalore" />
											</div>
											<div class="ew-field span-2 ew-customer-existing" style="<?php echo $customer_mode === 'new' ? 'display:none;' : ''; ?>">
												<label>To (Customer) <span class="req">*</span></label>
												<select name="party_id" id="party_id" class="form-control" <?php echo $form_editable ? '' : 'disabled'; ?>>
													<option value="">Select customer</option>
													<?php
													mysqli_data_seek($clients_q, 0);
													while ($c = mysqli_fetch_assoc($clients_q)) {
														$name = function_exists('ew_client_decrypt_name') ? ew_client_decrypt_name($c['client_company_name']) : $c['client_company_name'];
														$sel = ((int) $master['party_id'] === (int) $c['client_id']) ? ' selected' : '';
														echo '<option value="' . (int) $c['client_id'] . '"' . $sel . '>' . htmlspecialchars($name) . '</option>';
													}
													?>
												</select>
												<p class="ew-field-hint">Contact details auto-fill from Client master; you can edit below.</p>
											</div>
											<div class="ew-field span-2">
												<label>Kind Attn. <span class="req">*</span></label>
												<input type="text" name="attn_name" id="attn_name" class="form-control pv-bind" value="<?php echo htmlspecialchars($master['attn_name'] ?? ''); ?>" />
											</div>
											<div class="ew-field span-2">
												<label>Email</label>
												<input type="email" name="party_email" id="party_email" class="form-control" value="<?php echo htmlspecialchars($master['party_email'] ?? ''); ?>" />
											</div>
											<div class="ew-field span-2">
												<label>Mobile</label>
												<input type="text" name="party_mobile" id="party_mobile" class="form-control" value="<?php echo htmlspecialchars($master['party_mobile'] ?? ''); ?>" />
											</div>
										</div>
									</div>
								</div>

								<div class="ew-card ew-invoice-details-card">
									<h2 class="ew-card-section-title">Route &amp; delivery</h2>
									<div class="ew-form-body">
										<div class="ew-form-grid ew-form-grid--invoice ew-form-grid--quotation">
											<div class="ew-field">
												<label>Origin city <span class="req">*</span></label>
												<select name="origin_city_id" id="origin_city_id" class="form-control pv-bind-city">
													<option value="">Select city</option>
													<?php
													while ($city = mysqli_fetch_assoc($cities_q)) {
														$sel = ((int) ($master['origin_city_id'] ?? 0) === (int) $city['city_id']) ? ' selected' : '';
														echo '<option value="' . (int) $city['city_id'] . '"' . $sel . '>' . htmlspecialchars($city['city_name']) . '</option>';
													}
													?>
												</select>
											</div>
											<div class="ew-field">
												<label>Loading</label>
												<select name="loading_type" id="loading_type" class="form-control pv-bind-select">
													<?php foreach (quotation_loading_type_options() as $k => $lbl) {
														$sel = (($master['loading_type'] ?? '') === $k) ? ' selected' : '';
														echo '<option value="' . htmlspecialchars($k) . '"' . $sel . '>' . htmlspecialchars($lbl) . '</option>';
													} ?>
												</select>
											</div>
											<div class="ew-field">
												<label>Mode of transport <span class="req">*</span></label>
												<select name="mode_of_transportation" id="mode_of_transportation" class="form-control pv-bind-select"<?php echo $form_editable ? ' required' : ''; ?>>
													<option value="">Select mode</option>
													<?php
													if ($modes_q) {
														while ($mode_row = mysqli_fetch_assoc($modes_q)) {
															$sel = ((int) ($master['mode_of_transportation'] ?? 0) === (int) $mode_row['mode_id']) ? ' selected' : '';
															echo '<option value="' . (int) $mode_row['mode_id'] . '"' . $sel . '>' . htmlspecialchars($mode_row['mode_type']) . '</option>';
														}
													}
													?>
												</select>
											</div>
											<div class="ew-field">
												<label>Destination city <span class="req">*</span></label>
												<select name="destination_city_id" id="destination_city_id" class="form-control pv-bind-city">
													<option value="">Select city</option>
													<?php
													mysqli_data_seek($cities_q, 0);
													while ($city = mysqli_fetch_assoc($cities_q)) {
														$sel = ((int) ($master['destination_city_id'] ?? 0) === (int) $city['city_id']) ? ' selected' : '';
														echo '<option value="' . (int) $city['city_id'] . '"' . $sel . '>' . htmlspecialchars($city['city_name']) . '</option>';
													}
													?>
												</select>
											</div>
											<div class="ew-field span-2">
												<label>Consignee / delivery party <span class="req">*</span></label>
												<input type="text" name="destination_name" id="destination_name" class="form-control pv-bind" value="<?php echo htmlspecialchars($master['destination_name'] ?? ''); ?>" placeholder="e.g. Nuvora Retail Private Limited, New Delhi" />
											</div>
											<div class="ew-field">
												<label>Unloading at</label>
												<input type="text" name="unloading_at" id="unloading_at" class="form-control pv-bind" value="<?php echo htmlspecialchars($master['unloading_at'] ?? ''); ?>" placeholder="Defaults to destination city" />
											</div>
											<div class="ew-field span-3">
												<label>Delivery address</label>
												<textarea name="delivery_address" id="delivery_address" class="form-control pv-bind" rows="3"><?php echo htmlspecialchars($master['delivery_address'] ?? ''); ?></textarea>
											</div>
											<div class="ew-field span-2">
												<label>CFS / Port / Factory / Warehouse</label>
												<?php echo ew_booking_cfs_controls_html($conn, $master['cfs_port_factory'] ?? '', array(
													'hidden_name' => 'cfs_port_factory',
													'hidden_id' => 'cfs_port_factory',
												)); ?>
											</div>
											<div class="ew-field span-2">
												<label>Part Number / Article Name / Article Number</label>
												<input type="text" name="part_number" id="part_number" class="form-control pv-bind" value="<?php echo htmlspecialchars($master['part_number'] ?? ''); ?>" autocomplete="off" />
											</div>
											<div class="ew-field">
												<label>License number</label>
												<input type="text" name="license_number" id="license_number" class="form-control pv-bind" value="<?php echo htmlspecialchars($master['license_number'] ?? ''); ?>" autocomplete="off" maxlength="80" />
											</div>
											<div class="ew-field">
												<label>Aadhar number</label>
												<input type="text" name="aadhar_number" id="aadhar_number" class="form-control pv-bind" value="<?php echo htmlspecialchars($master['aadhar_number'] ?? ''); ?>" autocomplete="off" maxlength="20" inputmode="numeric" />
											</div>
											<div class="ew-field">
												<label>RC number</label>
												<input type="text" name="rc_number" id="rc_number" class="form-control pv-bind" value="<?php echo htmlspecialchars($master['rc_number'] ?? ''); ?>" autocomplete="off" maxlength="80" />
											</div>
										</div>
									</div>
								</div>

								<div class="ew-card ew-invoice-details-card" id="vehicle_spec_card">
									<h2 class="ew-card-section-title" id="vehicle_spec_title">Vehicle specification</h2>
									<div class="ew-form-body">
										<div class="ew-form-grid ew-form-grid--invoice ew-form-grid--quotation">
											<div class="ew-field span-2" id="quote_train_wrap" style="display:none;">
												<label>Train</label>
												<?php echo quotation_remote_source_select_html($conn, 'train', 'name="train_id" id="quote_train_id" class="form-control"', (int) ($master['train_id'] ?? 0), 'Select train'); ?>
											</div>
											<div class="ew-field span-2" id="quote_flight_wrap" style="display:none;">
												<label>Flight</label>
												<?php echo quotation_remote_source_select_html($conn, 'flight', 'name="flight_id" id="quote_flight_id" class="form-control"', (int) ($master['flight_id'] ?? 0), 'Select flight'); ?>
											</div>
											<div class="ew-field" id="quote_hours_wrap">
												<label>Hours</label>
												<input type="text" name="journey_hours" id="quote_journey_hours" class="form-control" value="<?php echo htmlspecialchars($master['journey_hours'] ?? ''); ?>" placeholder="Enter hours" autocomplete="off" />
											</div>
											<div class="ew-field span-2">
												<label id="vehicle_type_label">Vehicle type</label>
												<select name="vehicle_type_id" id="vehicle_type_id" class="form-control" data-remote-source="vehicle" data-search-local="1">
													<option value="">Select vehicle type</option>
													<?php foreach ($vehicle_types as $vt) {
														$sel = ((int) ($master['vehicle_type_id'] ?? 0) === (int) $vt['vehicle_type_id']) ? ' selected' : '';
														echo '<option value="' . (int) $vt['vehicle_type_id'] . '"' . $sel . '>' . htmlspecialchars($vt['type_name']) . '</option>';
													} ?>
												</select>
											</div>
											<div class="ew-field span-2">
												<label>Dimensions</label>
												<div class="ew-dim-readonly" id="vehicle_dims"><?php echo htmlspecialchars($dim_display ?: '—'); ?></div>
											</div>
										</div>
									</div>
								</div>

								<div class="ew-card ew-invoice-details-card" id="charges_tax_card">
									<h2 class="ew-card-section-title">Charges &amp; tax</h2>
									<div class="ew-form-body">
										<div class="ew-table-wrap">
											<table class="table table-bordered" id="charges_table">
												<thead>
													<tr>
														<th>Charge head</th>
														<th style="width:22%">Amount (₹)</th>
														<th style="width:18%">Taxable</th>
														<th>Remarks <span class="text-muted" style="font-weight:normal;font-size:11px;">(policy no. for Insurance line)</span></th>
													</tr>
												</thead>
												<tbody id="charges_tbody">
													<?php foreach ($lines as $ln) { ?>
														<tr>
															<td><input type="text" name="charge_label[]" class="form-control charge-label" value="<?php echo htmlspecialchars($ln['charge_label']); ?>" /></td>
															<td><input type="text" name="charge_amount[]" class="form-control charge-amt" value="<?php echo htmlspecialchars($ln['amount']); ?>" onpaste="return ewNumericPaste(event,this);" /></td>
															<td>
																<select name="charge_taxable[]" class="form-control charge-tax">
																	<option value="1" <?php echo !empty($ln['is_taxable']) ? 'selected' : ''; ?>>Yes</option>
																	<option value="0" <?php echo empty($ln['is_taxable']) ? 'selected' : ''; ?>>No</option>
																</select>
															</td>
															<td><input type="text" name="charge_remarks[]" class="form-control charge-remarks" value="<?php echo htmlspecialchars($ln['remarks']); ?>" placeholder="<?php echo quotation_is_insurance_charge_label($ln['charge_label'] ?? '') ? 'Insurance / policy number' : ''; ?>" /></td>
														</tr>
													<?php } ?>
												</tbody>
											</table>
										</div>
										<?php if ($form_editable) { ?>
											<button type="button" class="ew-btn-v2 ew-btn-v2-outline" id="btn_add_charge_line" style="margin-bottom:12px;"><i class="fa fa-plus"></i> Add line</button>
										<?php } ?>
										<h3 class="ew-card-section-subtitle" style="margin:8px 0 10px;font-size:14px;font-weight:600;">Commercial summary fields</h3>
										<div class="ew-form-grid ew-form-grid--invoice ew-form-grid--quotation">
											<div class="ew-field span-2">
												<label>Quotation approval</label>
												<select name="quotation_approval" id="quotation_approval" class="form-control pv-bind-select">
													<option value="">Select option</option>
													<?php
													$qa = trim((string) ($master['quotation_approval'] ?? ''));
													$qa_opts = quotation_quotation_approval_options();
													if ($qa !== '' && !isset($qa_opts[$qa])) {
														$qa_opts = array($qa => $qa) + $qa_opts;
													}
													foreach ($qa_opts as $k => $lbl) {
														$sel = ($qa === (string) $k) ? ' selected' : '';
														echo '<option value="' . htmlspecialchars($k, ENT_QUOTES, 'UTF-8') . '"' . $sel . '>' . htmlspecialchars($lbl) . '</option>';
													}
													?>
												</select>
											</div>
											<div class="ew-field">
												<label>Payment terms</label>
												<select name="payment_terms" id="payment_terms" class="form-control pv-bind-select">
													<?php
													$pt = trim((string) ($master['payment_terms'] ?? '30_days'));
													$pt_opts = quotation_payment_terms_options();
													if ($pt !== '' && !isset($pt_opts[$pt]) && $pt !== 'immediate' && $pt !== 'other') {
														$pt_opts = array($pt => quotation_payment_terms_label($pt)) + $pt_opts;
													}
													if ($pt === 'immediate' || $pt === 'other') {
														$pt_opts = array($pt => quotation_payment_terms_label($pt)) + $pt_opts;
													}
													foreach ($pt_opts as $k => $lbl) {
														$sel = ($pt === (string) $k) ? ' selected' : '';
														echo '<option value="' . htmlspecialchars($k, ENT_QUOTES, 'UTF-8') . '"' . $sel . '>' . htmlspecialchars($lbl) . '</option>';
													}
													?>
												</select>
											</div>
										</div>
										<div class="ew-form-grid ew-form-grid--invoice ew-form-grid--quotation" style="margin-top:12px;">
											<div class="ew-field">
												<label>Taxable value (₹)</label>
												<input type="text" class="form-control" id="taxable_value" readonly value="<?php echo htmlspecialchars($master['taxable_value'] ?? '0'); ?>" />
											</div>
											<div class="ew-field">
												<label>GST %</label>
												<select name="gst_rate" id="gst_rate" class="form-control">
													<?php foreach (array(0, 5, 12, 18, 28) as $g) {
														$sel = ((float) ($master['gst_rate'] ?? 18) === (float) $g) ? ' selected' : '';
														echo '<option value="' . $g . '"' . $sel . '>' . $g . '</option>';
													} ?>
												</select>
											</div>
											<input type="hidden" id="gst_amount" value="" />
											<div class="ew-field">
												<label>Total (₹)</label>
												<input type="text" class="form-control" id="total_amount" readonly style="font-weight:700;" />
											</div>
											<div class="ew-field span-4">
												<label>Terms &amp; notes</label>
												<textarea name="terms_notes" id="terms_notes" class="form-control pv-bind" rows="2"><?php echo htmlspecialchars($master['terms_notes'] ?? ''); ?></textarea>
											</div>
										</div>
									</div>
									<?php require EW_WEB_ROOT . '/include/quotation_form_footer.php'; ?>
								</div>
							</div>

							<aside class="ew-letter-preview" id="letter_preview" aria-live="polite"></aside>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php require_once EW_WEB_ROOT . '/include/footer.php'; ?>
	</div>
</div>

<div class="ew-v2-modal-backdrop" id="rejectQuotationModal">
	<div class="ew-v2-modal">
		<div class="ew-v2-modal-head">
			<h3>Reject quotation</h3>
			<button type="button" class="ew-v2-modal-close" data-ew-v2-close>&times;</button>
		</div>
		<div class="ew-v2-modal-body">
			<label>Remarks <span style="color:red">*</span></label>
			<textarea id="reject_remarks" class="form-control" rows="3"></textarea>
		</div>
		<div class="ew-v2-modal-foot">
			<button type="button" class="btn btn-default-outline" data-ew-v2-close>Close</button>
			<button type="button" class="btn btn-primary" id="confirm_reject">Reject</button>
		</div>
	</div>
</div>

<script>
window.QUOTATION_VEHICLE_MAP = <?php echo json_encode($vehicle_json); ?>;
window.QUOTATION_MODE_KIND = <?php echo json_encode($mode_kind_map); ?>;
window.QUOTATION_LOADING_LABELS = <?php echo json_encode(quotation_loading_type_options()); ?>;
window.QUOTATION_PAYMENT_LABELS = <?php echo json_encode(quotation_payment_terms_options()); ?>;
window.QUOTATION_LETTER_INTRO = <?php echo json_encode(quotation_letter_intro_text()); ?>;
window.QUOTATION_MULTI_MODE_TYPES = [];
window.QUOTATION_ALL_MODES_SCREEN = false;
</script>
<script src="javascripts/ew-remote-source.js?v=20261114search"></script>
<script src="javascripts/quotation-form.js?v=20261111remote"></script>
<?php echo quotation_customer_approve_modal_html(); ?>
<?php echo quotation_customer_approve_script('quotation_list.php?tab=approved'); ?>
</body>
</html>
