<?php
require_once dirname(__DIR__, 3) . '/include/connect.php';
require_once EW_WEB_ROOT . '/include/function.php';
require_once EW_WEB_ROOT . '/include/vendor_master_helpers.php';

ew_vendor_ensure_table($conn);

$key = $_REQUEST['key'] ?? '';
$row = array(
	'vendor_name' => '',
	'vendor_code' => '',
	'contact_person' => '',
	'contact_designation' => '',
	'address1' => '',
	'address2' => '',
	'state' => '',
	'city' => '',
	'pincode' => '',
	'vendor_type' => '',
	'email' => '',
	'email_alt' => '',
	'website' => '',
	'contact_no' => '',
	'contact_no2' => '',
	'gst_registered' => 0,
	'gstin' => '',
	'gst_exemption' => 0,
	'tds_applicable' => 0,
	'gst_rate' => '',
	'gst_tax_id' => 0,
	'tds_rate' => '',
	'tds_tax_id' => 0,
	'pan_no' => '',
	'status' => 0,
	'mode_of_transport' => '',
	'service_type' => '',
	'operating_from' => '',
	'operating_to' => '',
	'payment_terms' => '',
	'credit_days' => '',
	'account_holder_name' => '',
	'bank_name' => '',
	'account_number' => '',
	'ifsc' => '',
	'bank_branch' => '',
);
$is_edit = ($key != '');
if (!$is_edit && empty($_GET['create'])) {
	header('Location:vendor_list.php');
	exit;
}
if ($is_edit) {
	$vendor_query = "SELECT * FROM vendor_master WHERE md5(vendor_id)='" . mysqli_real_escape_string($conn, $key) . "'";
	$vendor_result = mysqli_query($conn, $vendor_query);
	if (!$vendor_result || mysqli_num_rows($vendor_result) == 0) {
		header('Location:vendor_list.php');
		exit;
	}
	$row = mysqli_fetch_array($vendor_result);
	if (empty($row['gst_registered']) && !empty($row['gstin'])) {
		$row['gst_registered'] = 1;
	}
	$vendor_id = (int) ($row['vendor_id'] ?? 0);
	$bank_accounts = ew_vendor_resolve_bank_accounts($conn, $vendor_id, $row);
} else {
	$next = ew_vendor_next_code($conn);
	$row['vendor_code'] = $next['vendor_code'];
	$bank_accounts = array();
}

if (empty($bank_accounts)) {
	$bank_accounts[] = array(
		'account_holder_name' => '',
		'bank_name' => '',
		'account_number' => '',
		'account_number_confirm' => '',
		'ifsc' => '',
		'bank_branch' => '',
		'account_type' => '',
		'account_role' => 'PRIMARY',
	);
}
?>
<!DOCTYPE html>
<html>

<head>
	<?php include EW_WEB_ROOT . '/include/title.php'; ?>
	<?php include EW_WEB_ROOT . '/include/css_js.php'; ?>
	<meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" name="viewport">
	<style>
		.ew-form-grid--vendor .ew-section-label {
			margin-top: 8px;
		}

		.ew-form-grid--vendor .ew-section-label:first-child {
			margin-top: 0;
		}

		.ew-page-v2 .ew-form-grid--vendor {
			grid-template-columns: repeat(3, minmax(0, 1fr));
		}

		@media (max-width: 991px) {
			.ew-page-v2 .ew-form-grid--vendor {
				grid-template-columns: repeat(2, minmax(0, 1fr));
			}
		}

		@media (max-width: 640px) {
			.ew-page-v2 .ew-form-grid--vendor {
				grid-template-columns: 1fr;
			}
		}

		.vendor-type-wrap {
			display: flex;
			gap: 8px;
			align-items: center;
		}

		.vendor-type-wrap select {
			flex: 1;
			min-width: 0;
		}

		.vendor-type-wrap .btn-add-inline {
			flex: 0 0 auto;
			height: 34px;
			padding: 0 12px;
			white-space: nowrap;
		}

		.vendor-type-wrap .select2-container {
			flex: 1;
			min-width: 0;
		}

		.ew-vt-select-row {
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 8px;
			min-height: 28px;
		}

		.ew-vt-select-label {
			flex: 1;
			min-width: 0;
			overflow: hidden;
			text-overflow: ellipsis;
			white-space: nowrap;
		}

		.ew-vt-select-actions {
			display: inline-flex;
			align-items: center;
			gap: 4px;
			flex-shrink: 0;
		}

		.ew-vt-action {
			border: none;
			background: var(--ewd-surface, #e8edf3);
			color: var(--ewd-text, #0A1E3D);
			width: 26px;
			height: 26px;
			border-radius: 4px;
			padding: 0;
			cursor: pointer;
			line-height: 1;
		}

		.ew-vt-action:hover {
			background: var(--ewd-surface, #dde7f0);
		}

		.ew-vt-del-btn {
			color: var(--ewd-danger, #b91c1c);
			background: var(--ewd-danger-soft, #fee2e2);
		}

		.ew-vt-del-btn:hover {
			background: var(--ewd-danger-soft, #fecaca);
		}

		.vendor-yesno-row {
			display: flex;
			align-items: center;
			gap: 16px;
			min-height: 40px;
		}

		.vendor-yesno-row label {
			display: inline-flex;
			align-items: center;
			gap: 6px;
			margin: 0;
			font-weight: 500;
			cursor: pointer;
		}

		.ew-field.vendor-conditional-field {
			display: none;
		}

		.ew-field.vendor-conditional-field.visible {
			display: block;
		}

		.ew-vendor-bank-block {
			grid-column: 1 / -1;
		}

		.ew-vendor-bank-note {
			margin: 0 0 12px;
			font-size: 13px;
			color: var(--ew-text-muted, var(--ewd-muted, #6B7A8D));
		}

		.bank-accounts-wrap {
			display: flex;
			flex-direction: column;
			gap: 14px;
		}

		.bank-account-row {
			border: 1px solid var(--ew-border-light, var(--ewd-border, #E9ECF0));
			border-radius: 8px;
			padding: 16px;
			background: var(--ewd-surface, #FAFBFC);
		}

		.ew-form-grid--bank {
			display: grid;
			grid-template-columns: repeat(3, minmax(0, 1fr));
			gap: 16px;
		}

		.bank-role-row {
			display: flex;
			align-items: center;
			justify-content: space-between;
			margin-top: 12px;
			flex-wrap: wrap;
			gap: 10px;
		}

		.bank-role-options label {
			font-weight: 500;
			margin-right: 16px;
			cursor: pointer;
		}

		.btn-remove-bank {
			color: var(--ewd-danger, #c0392b);
			background: none;
			border: none;
			font-size: 13px;
			padding: 0;
		}

		.btn-remove-bank:hover {
			text-decoration: underline;
		}

		@media (max-width: 991px) {
			.ew-form-grid--bank {
				grid-template-columns: repeat(2, minmax(0, 1fr));
			}
		}

		@media (max-width: 640px) {
			.ew-form-grid--bank {
				grid-template-columns: 1fr;
			}
		}
	</style>
</head>

<body class="page-header-fixed bg-1">
	<div class="modal-shiftfix">
		<div class="navbar navbar-fixed-top scroll-hide">
			<?php
			require_once EW_WEB_ROOT . '/include/header.php';
			require_once EW_WEB_ROOT . '/include/menu.php';
			?>
		</div>
		<div class="container-fluid main-content new_dpt_bottom">
			<div class="row">
				<div class="col-md-12">
					<div class="ew-page-v2">
						<div class="ew-page-head">
							<div class="ew-page-head-left">
								<a href="vendor_list.php" class="ew-back-btn"><i class="fa fa-arrow-left"></i></a>
								<h1 class="ew-page-title"><?php echo $is_edit ? 'Edit Vendor' : 'Add Vendor'; ?></h1>
							</div>
							<div class="ew-toolbar-right">
								<a href="vendor_list.php" class="ew-btn-v2 ew-btn-v2-outline">View List</a>
							</div>
						</div>
						<div class="ew-card">
							<div class="ew-form-body">
							<form id="vendor_form">
								<input type="hidden" id="form_name" name="form_name" value="add_vendor">
								<input type="hidden" id="edit_id" name="edit_id" value="<?php echo htmlspecialchars($key); ?>">

								<div id="response" class="alert alert-danger" style="display:none;">
									<div class="message" style="text-align:center"></div>
								</div>

								<div class="ew-form-grid ew-form-grid--vendor">
									<div class="ew-section-label">Vendor Information</div>
									<div class="ew-field">
										<label class="control-label">Vendor Name <span style="color:red;">*</span> :</label>
										<input type="text" id="vendor_name" name="vendor_name" value="<?php echo htmlspecialchars($row['vendor_name']); ?>" class="form-control" required autocomplete="off" />
										<span class="name_dup-check"></span>
									</div>
									<div class="ew-field">
										<label class="control-label">State <span style="color:red;">*</span> :</label>
										<select name="state" id="state" class="form-control" required>
											<option value="">Select State</option>
											<?php
											$state_query = "SELECT * FROM state WHERE status=0 ORDER BY state_name";
											$state_result = mysqli_query($conn, $state_query);
											while ($state_row = mysqli_fetch_array($state_result)) {
											?>
												<option value="<?php echo $state_row['state_id']; ?>" <?php if ($row['state'] == $state_row['state_id']) echo 'selected'; ?>><?php echo htmlspecialchars($state_row['state_name']); ?></option>
											<?php } ?>
										</select>
									</div>
									<div class="ew-field">
										<label class="control-label">Vendor Code :</label>
										<input type="text" name="vendor_code" id="vendor_code" value="<?php echo htmlspecialchars($row['vendor_code']); ?>" class="form-control" readonly autocomplete="off" />
									</div>
									<div class="ew-field">
										<label class="control-label">City <span style="color:red;">*</span> :</label>
										<select name="city" id="city" class="form-control" required>
											<option value="">Select City</option>
											<?php
											if (!empty($row['state'])) {
												$city_query = "SELECT * FROM city WHERE status=0 AND state='" . (int) $row['state'] . "' ORDER BY city_name";
												$city_result = mysqli_query($conn, $city_query);
												while ($city_row = mysqli_fetch_array($city_result)) {
											?>
													<option value="<?php echo $city_row['city_id']; ?>" <?php if ($row['city'] == $city_row['city_id']) echo 'selected'; ?>><?php echo htmlspecialchars($city_row['city_name']); ?></option>
											<?php }
											} ?>
										</select>
									</div>
									<div class="ew-field">
										<label class="control-label">Vendor Type <span style="color:red;">*</span> :</label>
										<div class="vendor-type-wrap">
											<select name="vendor_type" id="vendor_type" class="form-control" required>
												<?php echo ew_vendor_type_select_html($conn, $row['vendor_type']); ?>
											</select>
											<button type="button" class="ew-btn-v2 ew-btn-v2-outline btn-add-inline" id="btn_add_vendor_type" title="Add new vendor type">+ Add</button>
										</div>
									</div>
									<div class="ew-field">
										<label class="control-label">Pincode :</label>
										<input type="text" name="pincode" id="pincode" minlength="6" maxlength="6" value="<?php echo htmlspecialchars($row['pincode']); ?>" class="form-control" onkeypress="return (event.charCode == 8 || event.charCode == 0) ? null : event.charCode >= 48 && event.charCode <= 57" onpaste="return ewNumericPaste(event,this);" autocomplete="off" />
									</div>
									<div class="ew-field">
										<label class="control-label">Address 1 <span style="color:red;">*</span> :</label>
										<input type="text" name="address1" id="address1" class="form-control" value="<?php echo htmlspecialchars($row['address1']); ?>" required autocomplete="off" />
									</div>
									<div class="ew-field">
										<label class="control-label">Address 2 :</label>
										<input type="text" name="address2" id="address2" value="<?php echo htmlspecialchars($row['address2']); ?>" class="form-control" autocomplete="off" />
									</div>
									<div class="ew-field">
										<label class="control-label">Status :</label>
										<select name="status" id="status" class="form-control">
											<option value="0" <?php if ((int) $row['status'] === 0) echo 'selected'; ?>>Active</option>
											<option value="1" <?php if ((int) $row['status'] === 1) echo 'selected'; ?>>Inactive</option>
										</select>
									</div>

									<div class="ew-section-label">Primary Contact Person</div>
									<div class="ew-field">
										<label class="control-label">Primary Contact Person <span style="color:red;">*</span> :</label>
										<input type="text" name="contact_person" id="contact_person" value="<?php echo htmlspecialchars($row['contact_person']); ?>" class="form-control" required autocomplete="off" />
									</div>
									<div class="ew-field">
										<label class="control-label">Email :</label>
										<input type="email" name="email" id="email" value="<?php echo htmlspecialchars($row['email']); ?>" class="form-control" autocomplete="off" />
									</div>
									<div class="ew-field">
										<label class="control-label">Designation :</label>
										<input type="text" name="contact_designation" id="contact_designation" value="<?php echo htmlspecialchars($row['contact_designation'] ?? ''); ?>" class="form-control" autocomplete="off" />
									</div>
									<div class="ew-field">
										<label class="control-label">Mobile No <span style="color:red;">*</span> :</label>
										<input type="text" name="contact_no" pattern="\d{10}" minlength="10" maxlength="10" id="contact_no" value="<?php echo htmlspecialchars($row['contact_no']); ?>" class="form-control" required autocomplete="off" onpaste="return ewNumericPaste(event,this);" />
									</div>
									<div class="ew-field">
										<label class="control-label">Alternate Email :</label>
										<input type="email" name="email_alt" id="email_alt" value="<?php echo htmlspecialchars($row['email_alt']); ?>" class="form-control" autocomplete="off" />
									</div>
									<div class="ew-field">
										<label class="control-label">Website :</label>
										<input type="text" name="website" id="website" value="<?php echo htmlspecialchars($row['website'] ?? ''); ?>" class="form-control" placeholder="https://example.com" autocomplete="off" />
									</div>
									<div class="ew-field">
										<label class="control-label">Alternate Mobile :</label>
										<input type="text" name="contact_no2" id="contact_no2" pattern="\d{10}" minlength="10" maxlength="10" value="<?php echo htmlspecialchars($row['contact_no2']); ?>" class="form-control" autocomplete="off" onpaste="return ewNumericPaste(event,this);" />
									</div>

									<div class="ew-section-label">Tax &amp; Registration</div>
									<div class="ew-field">
										<label class="control-label">GST Registered :</label>
										<div class="vendor-yesno-row">
											<label><input type="radio" name="gst_registered" value="1" class="gst-registered-toggle" <?php echo ((int) ($row['gst_registered'] ?? 0) === 1) ? 'checked' : ''; ?>> Yes</label>
											<label><input type="radio" name="gst_registered" value="0" class="gst-registered-toggle" <?php echo ((int) ($row['gst_registered'] ?? 0) !== 1) ? 'checked' : ''; ?>> No</label>
										</div>
									</div>
									<div class="ew-field">
										<label class="control-label">TDS Applicable :</label>
										<div class="vendor-yesno-row">
											<label><input type="radio" name="tds_applicable" value="1" class="tds-applicable-toggle" <?php echo ((int) ($row['tds_applicable'] ?? 0) === 1) ? 'checked' : ''; ?>> Yes</label>
											<label><input type="radio" name="tds_applicable" value="0" class="tds-applicable-toggle" <?php echo ((int) ($row['tds_applicable'] ?? 0) !== 1) ? 'checked' : ''; ?>> No</label>
										</div>
									</div>
									<div class="ew-field">
										<label class="control-label">GST Exemption :</label>
										<div class="vendor-yesno-row">
											<label><input type="radio" name="gst_exemption" value="1" <?php echo ((int) ($row['gst_exemption'] ?? 0) === 1) ? 'checked' : ''; ?>> Yes</label>
											<label><input type="radio" name="gst_exemption" value="0" <?php echo ((int) ($row['gst_exemption'] ?? 0) !== 1) ? 'checked' : ''; ?>> No</label>
										</div>
									</div>
									<div class="ew-field vendor-conditional-field gstin-wrap<?php echo ((int) ($row['gst_registered'] ?? 0) === 1) ? ' visible' : ''; ?>">
										<label class="control-label">GSTIN <span style="color:red;">*</span> :</label>
										<input type="text" style="text-transform:uppercase" name="gstin" id="gstin" maxlength="15" placeholder="e.g. 29AABCU9603R1ZM" class="form-control" value="<?php echo htmlspecialchars($row['gstin']); ?>" autocomplete="off" />
										<span class="gst_dup-check"></span>
									</div>
									<div class="ew-field vendor-conditional-field gst-rate-wrap<?php echo ((int) ($row['gst_registered'] ?? 0) === 1) ? ' visible' : ''; ?>">
										<label class="control-label">GST Rate (Tax Master) <span class="gst-rate-req" style="color:red;">*</span> :</label>
										<select name="gst_tax_id" id="vendor_gst_tax_id" class="form-control">
											<?php echo ew_vendor_gst_tax_select_html($conn, (int) ($row['gst_tax_id'] ?? 0), $row['gst_rate'] ?? null); ?>
										</select>
										<small class="text-muted gst-rate-hint" style="display:none;">Exempt vendor — GST profile optional (0% applies).</small>
									</div>
									<div class="ew-field vendor-conditional-field tds-rate-wrap<?php echo ((int) ($row['tds_applicable'] ?? 0) === 1) ? ' visible' : ''; ?>">
										<label class="control-label">TDS Rate (Tax Master) <span style="color:red;">*</span> :</label>
										<select name="tds_tax_id" id="vendor_tds_tax_id" class="form-control">
											<?php echo ew_vendor_tds_tax_select_html($conn, (int) ($row['tds_tax_id'] ?? 0), $row['tds_rate'] ?? null); ?>
										</select>
									</div>
									<div class="ew-field">
										<label class="control-label">PAN No :</label>
										<input type="text" style="text-transform:uppercase" name="pan_no" id="pan_no" maxlength="10" class="form-control" value="<?php echo htmlspecialchars($row['pan_no']); ?>" autocomplete="off" />
										<span class="pan_dup-check"></span>
									</div>

									<div class="ew-section-label">Payment Terms</div>
									<div class="ew-field">
										<label class="control-label">Payment Terms :</label>
										<input type="text" name="payment_terms" id="payment_terms" value="<?php echo htmlspecialchars($row['payment_terms']); ?>" class="form-control" autocomplete="off" />
									</div>
									<div class="ew-field">
										<label class="control-label">Credit Days :</label>
										<input type="number" min="0" name="credit_days" id="credit_days" value="<?php echo htmlspecialchars($row['credit_days']); ?>" class="form-control" autocomplete="off" />
									</div>

									<div class="ew-section-label">Bank &amp; Payment Details</div>
									<div class="ew-vendor-bank-block">
										<p class="ew-vendor-bank-note">Bank details are optional. If you add an account, fill all fields for that row and mark one as <strong>Primary</strong>.</p>
										<div class="bank-accounts-wrap" id="bank_accounts_wrap">
											<?php foreach ($bank_accounts as $idx => $acc) {
												$role = strtoupper($acc['account_role'] ?? 'OTHER');
											?>
											<div class="bank-account-row" data-index="<?php echo (int) $idx; ?>">
												<div class="ew-form-grid ew-form-grid--bank">
													<div class="ew-field">
														<label class="control-label">Account Holder Name :</label>
														<input type="text" name="bank_accounts[<?php echo (int) $idx; ?>][account_holder_name]" value="<?php echo htmlspecialchars($acc['account_holder_name'] ?? ''); ?>" class="form-control" autocomplete="off" />
													</div>
													<div class="ew-field">
														<label class="control-label">Bank Name :</label>
														<input type="text" name="bank_accounts[<?php echo (int) $idx; ?>][bank_name]" value="<?php echo htmlspecialchars($acc['bank_name'] ?? ''); ?>" class="form-control" autocomplete="off" />
													</div>
													<div class="ew-field">
														<label class="control-label">Branch Name :</label>
														<input type="text" name="bank_accounts[<?php echo (int) $idx; ?>][bank_branch]" value="<?php echo htmlspecialchars($acc['bank_branch'] ?? ''); ?>" class="form-control" autocomplete="off" />
													</div>
													<div class="ew-field">
														<label class="control-label">Account Type :</label>
														<select name="bank_accounts[<?php echo (int) $idx; ?>][account_type]" class="form-control">
															<?php echo ew_vendor_account_type_select_html($acc['account_type'] ?? ''); ?>
														</select>
													</div>
													<div class="ew-field">
														<label class="control-label">Account Number :</label>
														<input type="text" name="bank_accounts[<?php echo (int) $idx; ?>][account_number]" value="<?php echo htmlspecialchars($acc['account_number'] ?? ''); ?>" class="form-control bank-account-number" autocomplete="off" />
													</div>
													<div class="ew-field">
														<label class="control-label">Confirm Account Number :</label>
														<input type="text" name="bank_accounts[<?php echo (int) $idx; ?>][account_number_confirm]" value="<?php echo htmlspecialchars($acc['account_number_confirm'] ?? ($acc['account_number'] ?? '')); ?>" class="form-control bank-account-confirm" autocomplete="off" />
													</div>
													<div class="ew-field">
														<label class="control-label">IFSC Code :</label>
														<input type="text" style="text-transform:uppercase" name="bank_accounts[<?php echo (int) $idx; ?>][ifsc]" maxlength="11" value="<?php echo htmlspecialchars($acc['ifsc'] ?? ''); ?>" class="form-control bank-ifsc" autocomplete="off" />
													</div>
												</div>
												<div class="bank-role-row">
													<div class="bank-role-options">
														<label><input type="checkbox" class="bank-primary-cb" name="bank_accounts[<?php echo (int) $idx; ?>][is_primary]" value="1" <?php echo ($role === 'PRIMARY') ? 'checked' : ''; ?>> Primary Bank Account</label>
														<label><input type="checkbox" class="bank-secondary-cb" name="bank_accounts[<?php echo (int) $idx; ?>][is_secondary]" value="1" <?php echo ($role === 'SECONDARY') ? 'checked' : ''; ?>> Secondary</label>
													</div>
													<button type="button" class="btn-remove-bank" <?php echo ($idx === 0 && count($bank_accounts) === 1) ? 'style="display:none;"' : ''; ?>>Remove account</button>
												</div>
											</div>
											<?php } ?>
										</div>
										<button type="button" class="ew-btn-v2 ew-btn-v2-outline" id="btn_add_bank_account" style="margin-top:10px;"><i class="fa fa-plus"></i> Add Bank Account</button>
									</div>
								</div>

							</form>
							</div>
							<div class="ew-form-footer">
								<a class="ew-btn-v2 ew-btn-v2-outline btn-reset" href="vendor_list.php">Cancel</a>
								<?php if (!$is_edit) { ?>
									<button class="ew-btn-v2 ew-btn-v2-primary" type="button" id="save"><i class="fa fa-save"></i> Submit</button>
								<?php } else { ?>
									<button class="ew-btn-v2 ew-btn-v2-primary" type="button" id="update"><i class="fa fa-save"></i> Update</button>
								<?php } ?>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php require_once EW_WEB_ROOT . '/include/footer.php'; ?>
	</div>

	<div class="ew-v2-modal-backdrop" id="vendorTypeModal">
		<div class="ew-v2-modal">
			<div class="ew-v2-modal-head">
				<h3 id="vendorTypeModalTitle">Add Vendor Type</h3>
				<button type="button" class="ew-v2-modal-close" data-ew-v2-close aria-label="Close">&times;</button>
			</div>
			<div class="ew-v2-modal-body">
				<form id="quick_vendor_type_form">
					<input type="hidden" id="vendor_type_edit_id" value="">
					<input type="hidden" id="vendor_type_form_name" value="add_vendor_type">
					<div id="vendor_type_msg" class="alert alert-danger" style="display:none;">
						<div class="message" style="text-align:center"></div>
					</div>
					<div class="form-group">
						<label class="control-label">Type Name <span style="color:red;">*</span> :</label>
						<input type="text" class="form-control" id="quick_vendor_type_name" maxlength="100" required autocomplete="off" placeholder="e.g. Custom Broker" />
					</div>
				</form>
			</div>
			<div class="ew-v2-modal-foot">
				<button type="button" class="btn btn-default-outline" data-ew-v2-close>Cancel</button>
				<button type="button" class="btn btn-primary" id="vendor_type_modal_save">Save &amp; Select</button>
			</div>
		</div>
	</div>

	<script type="text/template" id="bank-row-template">
	<div class="bank-account-row" data-index="__INDEX__">
		<div class="ew-form-grid ew-form-grid--bank">
			<div class="ew-field"><label class="control-label">Account Holder Name :</label><input type="text" name="bank_accounts[__INDEX__][account_holder_name]" class="form-control" autocomplete="off" /></div>
			<div class="ew-field"><label class="control-label">Bank Name :</label><input type="text" name="bank_accounts[__INDEX__][bank_name]" class="form-control" autocomplete="off" /></div>
			<div class="ew-field"><label class="control-label">Branch Name :</label><input type="text" name="bank_accounts[__INDEX__][bank_branch]" class="form-control" autocomplete="off" /></div>
			<div class="ew-field"><label class="control-label">Account Type :</label><select name="bank_accounts[__INDEX__][account_type]" class="form-control"><?php echo ew_vendor_account_type_select_html(''); ?></select></div>
			<div class="ew-field"><label class="control-label">Account Number :</label><input type="text" name="bank_accounts[__INDEX__][account_number]" class="form-control bank-account-number" autocomplete="off" /></div>
			<div class="ew-field"><label class="control-label">Confirm Account Number :</label><input type="text" name="bank_accounts[__INDEX__][account_number_confirm]" class="form-control bank-account-confirm" autocomplete="off" /></div>
			<div class="ew-field"><label class="control-label">IFSC Code :</label><input type="text" style="text-transform:uppercase" name="bank_accounts[__INDEX__][ifsc]" maxlength="11" class="form-control bank-ifsc" autocomplete="off" /></div>
		</div>
		<div class="bank-role-row">
			<div class="bank-role-options">
				<label><input type="checkbox" class="bank-primary-cb" name="bank_accounts[__INDEX__][is_primary]" value="1"> Primary Bank Account</label>
				<label><input type="checkbox" class="bank-secondary-cb" name="bank_accounts[__INDEX__][is_secondary]" value="1"> Secondary</label>
			</div>
			<button type="button" class="btn-remove-bank">Remove account</button>
		</div>
	</div>
	</script>

	<script type="text/javascript">
		$(document).ready(function() {
			var dup_name = true;
			var dup_gst = true;
			var dup_pan = true;
			var bankRowIndex = $('#bank_accounts_wrap .bank-account-row').length;

			function toggleVendorTaxFields() {
				var gstYes = $('input[name="gst_registered"]:checked').val() === '1';
				var tdsYes = $('input[name="tds_applicable"]:checked').val() === '1';
				var gstExempt = $('input[name="gst_exemption"]:checked').val() === '1';
				$('.gstin-wrap, .gst-rate-wrap').toggleClass('visible', gstYes);
				if (!gstYes) {
					$('#gstin').val('');
					$('#vendor_gst_tax_id').val('');
					$('.gst_dup-check').html('');
					dup_gst = true;
				}
				$('.tds-rate-wrap').toggleClass('visible', tdsYes);
				if (!tdsYes) {
					$('#vendor_tds_tax_id').val('');
				}
				if (gstYes && gstExempt) {
					$('.gst-rate-req').hide();
					$('.gst-rate-hint').show();
				} else {
					$('.gst-rate-req').show();
					$('.gst-rate-hint').hide();
				}
				$('#vendor_gst_tax_id').prop('disabled', !gstYes);
				$('#vendor_tds_tax_id').prop('disabled', !tdsYes);
			}

			function bankRowIsEmpty($row) {
				var fields = [
					$row.find('[name*="[account_holder_name]"]').val(),
					$row.find('[name*="[bank_name]"]').val(),
					$row.find('[name*="[bank_branch]"]').val(),
					$row.find('[name*="[account_type]"]').val(),
					$row.find('.bank-account-number').val(),
					$row.find('.bank-account-confirm').val(),
					$row.find('.bank-ifsc').val()
				];
				for (var i = 0; i < fields.length; i++) {
					if ($.trim(fields[i]) !== '') {
						return false;
					}
				}
				return true;
			}

			function validateBankAccountsClient() {
				var hasPrimary = false;
				var hasAnyBankData = false;
				var rows = $('#bank_accounts_wrap .bank-account-row');
				var ok = true;
				rows.each(function(i) {
					var $row = $(this);
					if (bankRowIsEmpty($row)) {
						return true;
					}
					hasAnyBankData = true;
					var holder = $.trim($row.find('[name*="[account_holder_name]"]').val());
					var bank = $.trim($row.find('[name*="[bank_name]"]').val());
					var branch = $.trim($row.find('[name*="[bank_branch]"]').val());
					var accType = $.trim($row.find('[name*="[account_type]"]').val());
					var num = $.trim($row.find('.bank-account-number').val());
					var conf = $.trim($row.find('.bank-account-confirm').val());
					var ifsc = $.trim($row.find('.bank-ifsc').val());
					if (!holder || !bank || !branch || !accType || !num || !conf || !ifsc) {
						alert('Bank row ' + (i + 1) + ': fill all bank fields or clear the row.');
						ok = false;
						return false;
					}
					if (num !== conf) {
						alert('Account number and confirm account number must match in bank row ' + (i + 1) + '.');
						ok = false;
						return false;
					}
					if ($row.find('.bank-primary-cb').is(':checked')) {
						hasPrimary = true;
					}
				});
				if (!ok) {
					return false;
				}
				if (!hasAnyBankData) {
					return true;
				}
				if (!hasPrimary) {
					alert('Mark one bank account as Primary.');
					return false;
				}
				return true;
			}

			$(document).on('change', '.gst-registered-toggle, .tds-applicable-toggle, input[name="gst_exemption"]', toggleVendorTaxFields);
			toggleVendorTaxFields();

			function refreshBankRemoveButtons() {
				var rows = $('#bank_accounts_wrap .bank-account-row');
				if (rows.length <= 1) {
					rows.find('.btn-remove-bank').hide();
				} else {
					rows.find('.btn-remove-bank').show();
				}
			}

			function reindexBankRows() {
				$('#bank_accounts_wrap .bank-account-row').each(function(i) {
					$(this).attr('data-index', i);
					$(this).find('[name^="bank_accounts["]').each(function() {
						var name = $(this).attr('name');
						if (!name) return;
						$(this).attr('name', name.replace(/bank_accounts\[\d+\]/, 'bank_accounts[' + i + ']'));
					});
				});
				bankRowIndex = $('#bank_accounts_wrap .bank-account-row').length;
				refreshBankRemoveButtons();
			}

			function formatVendorTypeSelection(item) {
				return item.text || '';
			}

			function formatVendorTypeResult(item) {
				if (!item.id) {
					return $('<div>').text(item.text).html();
				}
				var typeId = $(item.element).attr('data-vendor-type-id') || '';
				var safeLabel = $('<div>').text(item.text).html();
				var safeCode = $('<div>').text(item.id).html();
				return '<div class="ew-vt-select-row">' +
					'<span class="ew-vt-select-label">' + safeLabel + '</span>' +
					'<span class="ew-vt-select-actions">' +
					'<button type="button" class="ew-vt-action ew-vt-edit-btn" data-vendor-type-id="' + typeId + '" data-type-code="' + safeCode + '" title="Edit"><i class="fa fa-pencil"></i></button>' +
					'<button type="button" class="ew-vt-action ew-vt-del-btn" data-vendor-type-id="' + typeId + '" data-type-code="' + safeCode + '" title="Delete"><i class="fa fa-trash-o"></i></button>' +
					'</span></div>';
			}

			function initVendorTypeSelect2() {
				var $el = $('#vendor_type');
				if (!$el.length) {
					return;
				}
				if ($el.data('select2')) {
					$el.select2('destroy');
				}
				$el.select2({
					width: '100%',
					placeholder: 'Select Vendor Type',
					allowClear: false,
					minimumResultsForSearch: 0,
					formatResult: formatVendorTypeResult,
					formatSelection: formatVendorTypeSelection,
					escapeMarkup: function(m) { return m; }
				});
			}

			function reloadVendorTypes(selected, cb) {
				var keep = selected || $('#vendor_type').val();
				$.get('fetch_details.php', {
					cmd: 'get_vendor_type_options',
					selected: keep
				}, function(html) {
					$('#vendor_type').html(html);
					initVendorTypeSelect2();
					if (keep) {
						$('#vendor_type').select2('val', keep);
					}
					if (typeof cb === 'function') {
						cb();
					}
				});
			}

			function resetVendorTypeModal() {
				$('#vendor_type_form_name').val('add_vendor_type');
				$('#vendor_type_edit_id').val('');
				$('#quick_vendor_type_name').val('');
				$('#vendor_type_msg').hide().find('.message').text('');
				$('#vendorTypeModalTitle').text('Add Vendor Type');
				$('#vendor_type_modal_save').text('Save & Select');
			}

			function openVendorTypeModalAdd() {
				resetVendorTypeModal();
				ewV2OpenModal('vendorTypeModal');
				setTimeout(function() { $('#quick_vendor_type_name').focus(); }, 120);
			}

			function openVendorTypeModalEdit(vendorTypeId) {
				$.getJSON('fetch_details.php', {
					cmd: 'get_vendor_type_details',
					vendor_type_id: vendorTypeId
				}, function(data) {
					if (!data || !data.ok) {
						alert(data && data.message ? data.message : 'Could not load vendor type.');
						return;
					}
					$('#vendor_type_form_name').val('edit_vendor_type');
					$('#vendor_type_edit_id').val(data.vendor_type_id);
					$('#quick_vendor_type_name').val(data.type_name || '');
					$('#vendor_type_msg').hide().find('.message').text('');
					$('#vendorTypeModalTitle').text('Edit Vendor Type');
					$('#vendor_type_modal_save').text('Update');
					ewV2OpenModal('vendorTypeModal');
					setTimeout(function() { $('#quick_vendor_type_name').focus(); }, 120);
				});
			}

			initVendorTypeSelect2();

			function deleteVendorTypeById(typeId, typeCode) {
				$.post('save_details.php', {
					form_name: 'delete_vendor_type',
					vendor_type_id: typeId
				}, function(res) {
					var data = res;
					if (typeof res === 'string') {
						try { data = JSON.parse(res); } catch (err) { data = {}; }
					}
					if (!data.ok) {
						alert(data.message || 'Could not delete vendor type.');
						return;
					}
					var cur = $('#vendor_type').val();
					if (cur === typeCode) {
						cur = '';
					}
					reloadVendorTypes(cur);
					if (typeof ewFormToast === 'function') {
						ewFormToast(data.message || 'Deleted.', 'success', 4000);
					}
				}, 'json').fail(function() {
					alert('Network error. Please try again.');
				});
			}

			function confirmDeleteVendorType(typeId, typeCode) {
				var opened = false;
				if (typeof ewConfirmDelete === 'function') {
					opened = ewConfirmDelete({
						title: 'Delete vendor type',
						message: 'Remove this vendor type from the list?',
						onConfirm: function() { deleteVendorTypeById(typeId, typeCode); }
					});
				}
				if (!opened && window.confirm('Remove this vendor type from the list?')) {
					deleteVendorTypeById(typeId, typeCode);
				}
			}

			/* Select2 traps events inside .select2-drop — use capture so edit/delete work */
			document.addEventListener('mouseup', function(e) {
				var target = e.target;
				if (!target || !target.closest) {
					return;
				}
				var editBtn = target.closest('.ew-vt-edit-btn');
				var delBtn = target.closest('.ew-vt-del-btn');
				var btn = editBtn || delBtn;
				if (!btn || !btn.closest('.select2-drop')) {
					return;
				}
				e.preventDefault();
				e.stopPropagation();
				e.stopImmediatePropagation();

				var typeId = btn.getAttribute('data-vendor-type-id');
				var typeCode = btn.getAttribute('data-type-code') || '';

				if ($('#vendor_type').data('select2')) {
					$('#vendor_type').select2('close');
				}

				if (editBtn) {
					if (!typeId) {
						alert('Unable to edit this vendor type.');
						return;
					}
					openVendorTypeModalEdit(typeId);
					return;
				}
				if (!typeId) {
					alert('Unable to delete this vendor type.');
					return;
				}
				confirmDeleteVendorType(typeId, typeCode);
			}, true);

			$('#btn_add_vendor_type').on('click', function() {
				openVendorTypeModalAdd();
			});

			$('#vendor_type_modal_save').on('click', function() {
				var name = $.trim($('#quick_vendor_type_name').val());
				if (!name) {
					$('#vendor_type_msg .message').text('Enter vendor type name.');
					$('#vendor_type_msg').show();
					return;
				}
				var formName = $('#vendor_type_form_name').val() || 'add_vendor_type';
				var payload = {
					form_name: formName,
					type_name: name
				};
				if (formName === 'edit_vendor_type') {
					payload.vendor_type_id = $('#vendor_type_edit_id').val();
				}
				var $btn = $(this);
				$btn.prop('disabled', true);
				$.post('save_details.php', payload, function(res) {
					$btn.prop('disabled', false);
					var data = res;
					if (typeof res === 'string') {
						try { data = JSON.parse(res); } catch (e) { data = {}; }
					}
					if (data.ok) {
						reloadVendorTypes(data.type_code);
						ewV2CloseModal('vendorTypeModal');
						if (typeof ewFormToast === 'function') {
							ewFormToast(data.message || 'Saved.', 'success', 4000);
						}
					} else {
						$('#vendor_type_msg .message').text(data.message || 'Save failed.');
						$('#vendor_type_msg').show();
					}
				}, 'json').fail(function() {
					$btn.prop('disabled', false);
					$('#vendor_type_msg .message').text('Network error. Please try again.');
					$('#vendor_type_msg').show();
				});
			});

			$('#btn_add_bank_account').on('click', function() {
				var tpl = $('#bank-row-template').html();
				var html = tpl.replace(/__INDEX__/g, String(bankRowIndex));
				$('#bank_accounts_wrap').append(html);
				bankRowIndex++;
				refreshBankRemoveButtons();
			});

			$(document).on('click', '.btn-remove-bank', function() {
				$(this).closest('.bank-account-row').remove();
				reindexBankRows();
			});

			$(document).on('change', '.bank-primary-cb', function() {
				if ($(this).is(':checked')) {
					var $row = $(this).closest('.bank-account-row');
					$('.bank-primary-cb').not(this).prop('checked', false);
					$row.find('.bank-secondary-cb').prop('checked', false);
				}
			});

			$(document).on('change', '.bank-secondary-cb', function() {
				if ($(this).is(':checked')) {
					var $row = $(this).closest('.bank-account-row');
					$('.bank-secondary-cb').not(this).prop('checked', false);
					$row.find('.bank-primary-cb').prop('checked', false);
				}
			});

			refreshBankRemoveButtons();

			function isNumber(evt, element) {
				var charCode = (evt.which) ? evt.which : event.keyCode;
				if ((charCode != 45 || $(element).val().indexOf('-') != -1) &&
					(charCode != 46 || $(element).val().indexOf('.') != -1) &&
					(charCode < 48 || charCode > 57)) {
					return false;
				}
				return true;
			}

			$('#pincode,#contact_no,#contact_no2').keypress(function(event) {
				return isNumber(event, this);
			});

			function normalizeGst(val) {
				return $.trim(val).toUpperCase().replace(/[^A-Z0-9]/g, '');
			}

			function check_vendor_duplicate(cmd, fieldVal, targetClass, flagName) {
				var edit_id = $('#edit_id').val();
				$.ajax({
					cache: false,
					url: 'check_existing.php',
					type: 'GET',
					dataType: 'json',
					async: false,
					data: {
						cmd: cmd,
						value: fieldVal,
						edit_id: edit_id
					},
					success: function(result) {
						if (result[0] == 1) {
							$(targetClass).html(result[1]).css('color', '#f00');
							if (flagName === 'name') dup_name = false;
							if (flagName === 'gst') dup_gst = false;
							if (flagName === 'pan') dup_pan = false;
						} else {
							if (result[1]) {
								$(targetClass).html(result[1]).css('color', 'green');
							} else {
								$(targetClass).html('');
							}
							if (flagName === 'name') dup_name = true;
							if (flagName === 'gst') dup_gst = true;
							if (flagName === 'pan') dup_pan = true;
						}
					}
				});
			}

			function validate_vendor_fields() {
				dup_name = true;
				dup_gst = true;
				dup_pan = true;

				var vendor_name = $.trim($('#vendor_name').val());
				if (vendor_name !== '') {
					check_vendor_duplicate('chk_vendor_name', vendor_name, '.name_dup-check', 'name');
				}

				var gstRegistered = $('input[name="gst_registered"]:checked').val() === '1';
				var gstin = normalizeGst($('#gstin').val());
				$('#gstin').val(gstin);
				if (gstRegistered) {
					if (gstin === '') {
						dup_gst = false;
					} else {
						check_vendor_duplicate('chk_vendor_gstin', gstin, '.gst_dup-check', 'gst');
					}
				} else {
					$('.gst_dup-check').html('');
					dup_gst = true;
				}

				var pan_no = $.trim($('#pan_no').val()).toUpperCase();
				$('#pan_no').val(pan_no);
				if (pan_no !== '') {
					check_vendor_duplicate('chk_vendor_pan', pan_no, '.pan_dup-check', 'pan');
				}

				return dup_name && dup_gst && dup_pan;
			}

			$(document).on('blur', '#vendor_name', function() {
				check_vendor_duplicate('chk_vendor_name', $.trim($(this).val()), '.name_dup-check', 'name');
			});
			$(document).on('blur', '#gstin', function() {
				if ($('input[name="gst_registered"]:checked').val() !== '1') {
					return;
				}
				var gstin = normalizeGst($(this).val());
				$(this).val(gstin);
				if (gstin === '') {
					$('.gst_dup-check').html('');
					dup_gst = false;
					return;
				}
				check_vendor_duplicate('chk_vendor_gstin', gstin, '.gst_dup-check', 'gst');
			});
			$(document).on('blur', '#pan_no', function() {
				var pan = $.trim($(this).val()).toUpperCase();
				$(this).val(pan);
				check_vendor_duplicate('chk_vendor_pan', pan, '.pan_dup-check', 'pan');
			});

			$(document).on('change', '#state', function() {
				var state_id = $(this).val();
				$.ajax({
					url: 'fetch_details.php',
					type: 'post',
					data: {
						cmd: 'get_city_name',
						state_id: state_id
					},
					success: function(result) {
						$('#city').html(result);
					}
				});
			});

			function submit_vendor(btn) {
				toggleVendorTaxFields();
				if ($('input[name="gst_registered"]:checked').val() === '1' && normalizeGst($('#gstin').val()) === '') {
					alert('GSTIN is required when vendor is GST registered.');
					return false;
				}
				if ($('input[name="gst_registered"]:checked').val() === '1' && $('input[name="gst_exemption"]:checked').val() !== '1') {
					if (!$('#vendor_gst_tax_id').val()) {
						alert('Select GST rate from GST Tax Master.');
						return false;
					}
				}
				if ($('input[name="tds_applicable"]:checked').val() === '1' && !$('#vendor_tds_tax_id').val()) {
					alert('Select TDS rate from GST Tax Master.');
					return false;
				}
				$('#vendor_gst_tax_id, #vendor_tds_tax_id').prop('disabled', false);
				if (!validateBankAccountsClient()) {
					return false;
				}
				if (!validate_vendor_fields()) {
					return false;
				}
				if (!$('#vendor_form').valid()) {
					return false;
				}
				$(btn).attr('disabled', true);
				$.ajax({
					url: 'save_details.php',
					type: 'post',
					data: $('#vendor_form').serialize(),
					success: function(result) {
						if ($.trim(result) == '1') {
							$('.form-data-saving').hide();
							$('#alert-status').text('');
							$('#alert-message').text('Saved Successfully');
							$('#alert-container').addClass('alert-success').slideDown();
							setTimeout(function() {
								window.location.href = 'vendor_list.php';
							}, 1000);
						} else {
							$(btn).attr('disabled', false);
							$('#response .message').text(result || 'Save failed. Please try again.');
							$('#response').show();
						}
					},
					error: function(jqxhr) {
						$(btn).attr('disabled', false);
						console.log(jqxhr.responseText);
					}
				});
			}

			$(document).on('click', '#save', function() {
				submit_vendor(this);
			});
			$(document).on('click', '#update', function() {
				$('#form_name').val('add_vendor');
				submit_vendor(this);
			});
		});
	</script>
</body>

</html>
