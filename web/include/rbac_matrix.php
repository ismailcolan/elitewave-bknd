<?php
/**
 * RBAC module/screen catalog + default matrix (from rbac_ui_preview.data.js).
 */

function rbac_module_names()
{
	return array(
		'dashboard' => 'Dashboard',
		'marketing' => 'Marketing',
		'consignment' => 'Bookings',
		'expense' => 'Expense',
		'invoice' => 'Invoicing',
		'mis' => 'MIS Reports',
		'party' => 'Customers',
		'portal' => 'User Portal',
		'tools' => 'Tools & Users',
		'setup' => 'General Masters',
	);
}

/**
 * @return array[] each: page, module, label, show_in_menu (0|1), super_only (0|1)
 */
function rbac_screen_catalog()
{
	return array(
		array('dashboard.php', 'dashboard', 'Operations Dashboard', 1, 0),
		array('dashboard_booking.php', 'consignment', 'Consignment Bookings Dashboard', 1, 0),
		array('dashboard_invoice.php', 'invoice', 'Invoice Dashboard', 1, 0),
		array('dashboard_payments.php', 'invoice', 'Payments Dashboard', 1, 0),
		array('dashboard_pl.php', 'expense', 'Expenses & P&L Dashboard', 1, 0),

		array('quotation_list.php', 'marketing', 'Single Quotation — List', 1, 0),
		array('quotation.php', 'marketing', 'Single Quotation — Form', 0, 0),
		array('quotation_pdf.php', 'marketing', 'Single Quotation — PDF', 0, 0),
		array('quotation_all_modes_list.php', 'marketing', 'Multi Mode Quotation — List', 1, 0),
		array('quotation_all_modes.php', 'marketing', 'Multi Mode Quotation — Form', 0, 0),
		array('quotation_consignor_multi_dest_list.php', 'marketing', 'Multi Destination Quotation — List', 1, 0),
		array('quotation_consignor_multi_dest.php', 'marketing', 'Multi Destination Quotation — Form', 0, 0),
		array('quotation_destination_master_list.php', 'marketing', 'Quotation Masters — List', 1, 0),
		array('quotation_destination_master.php', 'marketing', 'Quotation Masters — Form', 0, 0),
		array('marketing_bulk_email_list.php', 'marketing', 'Marketing Bulk Email — List', 1, 0),
		array('marketing_bulk_email.php', 'marketing', 'Marketing Bulk Email — Form', 0, 0),

		array('transactions.php', 'consignment', 'Book a Consignment', 1, 0),
		array('transaction_list.php', 'consignment', 'List of Consignments', 1, 0),
		array('transactions_manual.php', 'consignment', 'Book Manual Consignment', 1, 0),
		array('track_consignment.php', 'consignment', 'Track Consignment', 1, 0),
		array('status_sheet_list.php', 'consignment', 'Consignment Status Sheet — List', 1, 0),
		array('status_sheet.php', 'consignment', 'Consignment Status Sheet', 0, 0),
		array('edit_status_sheet.php', 'consignment', 'Edit Status Sheet', 0, 0),
		array('trip_summary_list.php', 'consignment', 'Trip Summary Sheet — List', 1, 0),
		array('trip_summary.php', 'consignment', 'Trip Summary Sheet', 0, 0),
		array('trip_summary_print.php', 'consignment', 'Trip Summary — Print', 0, 0),
		array('transaction_status.php', 'consignment', 'GCN Transit Update', 1, 0),
		array('request_for_new_pickup.php', 'consignment', 'Request For Pickup', 1, 0),

		array('expense_gcn_list.php', 'expense', 'GCN Profit & Loss — List', 1, 0),
		array('expense_gcn.php', 'expense', 'GCN Profit & Loss — Form', 0, 0),
		array('expense_general_list.php', 'expense', 'Payment Voucher — List', 1, 0),
		array('expense_general.php', 'expense', 'Payment Voucher — Form', 0, 0),
		array('expense_bill_list.php', 'expense', 'Bill Registration — List', 1, 0),
		array('expense_bill.php', 'expense', 'Bill Registration — Form', 0, 0),

		array('proforma_invoice_list.php', 'invoice', 'Proforma Invoice — List', 1, 0),
		array('create_proforma_invoice.php', 'invoice', 'Proforma Invoice — Create', 0, 0),
		array('invoice_list.php', 'invoice', 'Tax Invoice — List', 1, 0),
		array('create_invoice.php', 'invoice', 'Tax Invoice — Create', 0, 0),
		array('pending_payments.php', 'invoice', 'Bill Wise (Pending Payments)', 1, 0),
		array('credit_note_list.php', 'invoice', 'Credit Note — List', 1, 0),
		array('create_credit_note.php', 'invoice', 'Credit Note — Create', 0, 0),
		array('receipt_list.php', 'invoice', 'Payment Receipt — List', 1, 0),
		array('create_receipt.php', 'invoice', 'Payment Receipt — Create', 0, 0),
		array('gst_tax_master.php', 'invoice', 'GST Tax Master', 1, 0),
		array('gst_tax_form.php', 'invoice', 'GST Tax Master — Form', 0, 0),

		array('consignment_report.php', 'mis', 'Booking Status Report', 1, 0),
		array('client_arrival_report.php', 'mis', 'Arrival Report', 1, 0),
		array('cargo_booking_report.php', 'mis', 'Cargo Booking Report', 1, 0),
		array('pending_delivery_report.php', 'mis', 'Pending Delivery Report', 1, 0),
		array('gst_tax_report.php', 'mis', 'GST Tax Report', 1, 0),
		array('invoice_register.php', 'mis', 'Invoice Register', 1, 0),
		array('proforma_invoice_register.php', 'mis', 'Proforma Invoice Register', 1, 0),
		array('pending_invoice_ageing.php', 'mis', 'Pending Invoice Ageing', 1, 0),
		array('receipt_register.php', 'mis', 'Receipt Register', 1, 0),
		array('pending_receipt_ageing.php', 'mis', 'Pending Receipt Ageing', 1, 0),
		array('client_payment_transactions.php', 'mis', 'Payment History', 1, 0),

		array('client_list.php', 'party', 'Customer — List', 1, 0),
		array('client.php', 'party', 'Customer — Form', 0, 0),
		array('client_branch_list.php', 'party', 'Customer Branch — List', 1, 0),
		array('client_branch.php', 'party', 'Customer Branch — Form', 0, 0),
		array('customer_mapping.php', 'party', 'Customer Mapping — List', 1, 0),
		array('customer_mapping_form.php', 'party', 'Customer Mapping — Form', 0, 0),
		array('vendor_list.php', 'party', 'Vendor — List', 1, 0),
		array('vendor.php', 'party', 'Vendor — Form', 0, 0),

		array('user-draftconsignment.php', 'portal', 'Draft Consignment List', 1, 0),
		array('user-inquiry.php', 'portal', 'User Inquiry List', 1, 0),
		array('user-approval.php', 'portal', 'User Approval', 1, 0),
		array('user-requestpickup-list.php', 'portal', 'Request For Pickup List', 1, 0),
		array('user_ftl_list.php', 'portal', 'Pending FTL Quotation', 1, 0),
		array('pod_list.php', 'portal', 'Proof of Delivery — List', 1, 0),
		array('pod_master.php', 'consignment', 'Upload Proof of Delivery', 1, 0),
		array('edit_pod_list.php', 'portal', 'Edit POD List', 0, 0),
		array('user_registration_request.php', 'portal', 'Registration Request', 1, 0),
		array('consigner_payment_list.php', 'portal', 'Client Charges — List', 1, 0),
		array('consigner_payment_form.php', 'portal', 'Client Charges — Form', 0, 0),
		array('rate_calc_list.php', 'portal', 'Rate List', 1, 0),
		array('rate_calculator_form.php', 'portal', 'Rate Calculator — Form', 0, 0),
		array('expected_delivery_list.php', 'portal', 'Expected Delivery — List', 1, 0),
		array('expected_delivery_form.php', 'portal', 'Expected Delivery — Form', 0, 0),

		array('qrcode_master.php', 'tools', 'Print QR Code', 1, 0),
		array('bulkmail.php', 'tools', 'Bulk Email', 1, 0),
		array('user_list.php', 'tools', 'Users — List', 1, 0),
		array('users.php', 'tools', 'Users — Form', 0, 0),
		array('role_permissions.php', 'tools', 'Role Permissions Matrix', 1, 1),
		array('database_backup.php', 'tools', 'Database Backup', 1, 1),

		array('company.php', 'setup', 'Company Details', 1, 0),
		array('company_bank.php', 'setup', 'Bank Details — List', 1, 0),
		array('company_bank_form.php', 'setup', 'Bank Details — Form', 0, 0),
		array('branch.php', 'setup', 'Branch Master', 1, 0),
		array('state.php', 'setup', 'State Master', 1, 0),
		array('city.php', 'setup', 'City Master', 1, 0),
		array('country.php', 'setup', 'Country Master', 1, 0),
		array('hub.php', 'setup', 'Warehouse / Hub Master', 1, 0),
		array('package_type.php', 'setup', 'Package Type Master', 1, 0),
		array('mode_of_transportation.php', 'setup', 'Mode of Transport Master', 1, 0),
		array('consignment_mode.php', 'setup', 'Consignment Mode Master', 1, 0),
		array('vehicle_list.php', 'setup', 'EW360 Vehicles — List', 1, 0),
		array('vehicle.php', 'setup', 'EW360 Vehicles — Form', 0, 0),
		array('vehicle_type_master.php', 'setup', 'Vehicle Type Master', 1, 0),
		array('vehicle_type.php', 'setup', 'Vehicle Type — Form', 0, 0),
		array('cfs_master.php', 'setup', 'CFS Master — List', 1, 0),
		array('cfs.php', 'setup', 'CFS Master — Form', 0, 0),
		array('train.php', 'setup', 'Train Master', 1, 0),
		array('flight.php', 'setup', 'Airlines Master', 1, 0),
		array('expense_group_master.php', 'setup', 'Expense Group GCN Master', 1, 0),
		array('expense_type_master.php', 'setup', 'Expense Type GCN Master', 1, 0),
		array('expense_type_form.php', 'setup', 'Expense Type GCN — Form', 0, 0),
	);
}

/** Module defaults [view, create, edit, delete] per role (not SA — SA is always full). */
function rbac_default_module_matrix()
{
	return array(
		'AD' => array(
			'dashboard' => array(1, 0, 0, 0),
			'marketing' => array(1, 1, 1, 0),
			'consignment' => array(1, 1, 1, 0),
			'expense' => array(1, 1, 1, 0),
			'invoice' => array(1, 1, 1, 0),
			'mis' => array(1, 0, 0, 0),
			'party' => array(1, 1, 1, 0),
			'portal' => array(1, 1, 1, 0),
			'tools' => array(1, 1, 1, 0),
			'setup' => array(1, 1, 1, 0),
		),
		'EX' => array(
			'dashboard' => array(1, 0, 0, 0),
			'marketing' => array(1, 1, 1, 0),
			'consignment' => array(1, 1, 1, 0),
			'invoice' => array(0, 0, 0, 0),
			'mis' => array(1, 0, 0, 0),
			'party' => array(0, 0, 0, 0),
			'portal' => array(1, 1, 1, 0),
			'tools' => array(0, 0, 0, 0),
			'setup' => array(0, 0, 0, 0),
			'expense' => array(0, 0, 0, 0),
		),
		'DR' => array(
			'dashboard' => array(1, 0, 0, 0),
			'consignment' => array(1, 0, 1, 0),
			'portal' => array(0, 0, 0, 0),
		),
		'CL' => array(
			'dashboard' => array(1, 0, 0, 0),
			'consignment' => array(1, 1, 0, 0),
			'portal' => array(0, 0, 0, 0),
			'mis' => array(1, 0, 0, 0),
			'invoice' => array(0, 0, 0, 0),
		),
	);
}

/**
 * Screen-level starter overrides (use_module_default=0).
 * Keeps Driver / Customer menus tight until edited in Role Permissions.
 * Format: role => screen => [view, create, edit, delete]
 */
function rbac_default_screen_overrides()
{
	$deny = array(0, 0, 0, 0);
	$view = array(1, 0, 0, 0);
	$edit = array(1, 0, 1, 0);

	$dr_deny_consignment = array(
		'transactions.php', 'transaction_list.php', 'transactions_manual.php',
		'status_sheet_list.php', 'status_sheet.php', 'edit_status_sheet.php',
		'trip_summary_list.php', 'trip_summary.php', 'trip_summary_print.php',
		'transaction_status.php', 'request_for_new_pickup.php', 'dashboard_booking.php',
	);
	$dr_deny_portal = array(
		'user-draftconsignment.php', 'user-inquiry.php', 'user-approval.php',
		'user-requestpickup-list.php', 'user_ftl_list.php', 'pod_list.php',
		'edit_pod_list.php', 'user_registration_request.php',
		'consigner_payment_list.php', 'consigner_payment_form.php',
		'rate_calc_list.php', 'rate_calculator_form.php',
		'expected_delivery_list.php', 'expected_delivery_form.php',
	);

	$dr = array(
		'track_consignment.php' => $view,
		'pod_master.php' => $edit,
	);
	foreach ($dr_deny_consignment as $p) {
		$dr[$p] = $deny;
	}
	foreach ($dr_deny_portal as $p) {
		$dr[$p] = $deny;
	}

	$cl_deny_mis = array(
		'gst_tax_report.php', 'client_payment_transactions.php', 'cargo_booking_report.php',
		'pending_delivery_report.php', 'invoice_register.php', 'proforma_invoice_register.php',
		'pending_invoice_ageing.php', 'receipt_register.php', 'pending_receipt_ageing.php',
	);
	$cl_deny_consignment = array(
		'transactions_manual.php', 'status_sheet_list.php', 'status_sheet.php', 'edit_status_sheet.php',
		'trip_summary_list.php', 'trip_summary.php', 'trip_summary_print.php',
		'transaction_status.php', 'pod_master.php',
	);
	$cl = array(
		'consignment_report.php' => $view,
		'client_arrival_report.php' => $view,
		'transactions.php' => array(1, 1, 0, 0),
		'transaction_list.php' => $view,
		'track_consignment.php' => $view,
		'request_for_new_pickup.php' => array(1, 1, 0, 0),
	);
	foreach ($cl_deny_mis as $p) {
		$cl[$p] = $deny;
	}
	foreach ($cl_deny_consignment as $p) {
		$cl[$p] = $deny;
	}

	$ex_deny = array(
		'transactions_manual.php' => $deny,
		'pod_master.php' => $deny,
		'client_list.php' => $deny,
		'client.php' => $deny,
		'client_branch_list.php' => $deny,
		'client_branch.php' => $deny,
		'customer_mapping.php' => $deny,
		'customer_mapping_form.php' => $deny,
		'vendor_list.php' => $deny,
		'vendor.php' => $deny,
	);

	return array(
		'DR' => $dr,
		'CL' => $cl,
		'EX' => $ex_deny,
	);
}

function rbac_super_only_pages()
{
	return array('role_permissions.php', 'database_backup.php');
}
