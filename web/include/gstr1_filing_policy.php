<?php

require_once __DIR__ . '/gstr1_settings.php';
require_once __DIR__ . '/gst_tax_functions.php';

/**
 * Ensure optional filing columns / settings exist.
 */
function gstr1_ensure_filing_schema($conn)
{
	gstr1_ensure_schema($conn);
	$col = mysqli_query($conn, "SHOW COLUMNS FROM billing_invoice_master LIKE 'gstr1_filing_exclude'");
	if ($col && mysqli_num_rows($col) === 0) {
		mysqli_query($conn, "ALTER TABLE billing_invoice_master ADD COLUMN gstr1_filing_exclude TINYINT(1) NOT NULL DEFAULT 0 AFTER cancel_reason");
	}
	$cn_col = mysqli_query($conn, "SHOW COLUMNS FROM billing_note_master LIKE 'gstr1_filing_exclude'");
	if ($cn_col && mysqli_num_rows($cn_col) === 0) {
		mysqli_query($conn, "ALTER TABLE billing_note_master ADD COLUMN gstr1_filing_exclude TINYINT(1) NOT NULL DEFAULT 0 AFTER status");
	}
}

function gstr1_filing_include_action_pending($conn)
{
	return gstr1_setting_get($conn, 'filing_include_action_pending', '1') === '1';
}

/**
 * Vouchers eligible for outward filing JSON (real-time from classified pack).
 */
function gstr1_filing_select_vouchers($conn, array $vouchers, array $options = array())
{
	gstr1_ensure_filing_schema($conn);
	$include_pending = isset($options['include_action_pending'])
		? !empty($options['include_action_pending'])
		: gstr1_filing_include_action_pending($conn);

	$b2b = array();
	$cdnr = array();
	$skipped = array();

	foreach ($vouchers as $v) {
		$type = $v['voucher_type_key'] ?? '';
		$bucket = $v['bucket'] ?? '';
		$section = $v['gstr_section'] ?? '';

		if (!empty($v['cancelled'])) {
			$skipped[] = array('voucher_no' => $v['voucher_no'] ?? '', 'reason' => 'cancelled');
			continue;
		}
		if ($bucket === 'uncertain' || $bucket === 'excluded') {
			$skipped[] = array('voucher_no' => $v['voucher_no'] ?? '', 'reason' => $bucket);
			continue;
		}
		if ($bucket !== 'included') {
			continue;
		}
		if (!empty($v['gstr1_filing_exclude'])) {
			$skipped[] = array('voucher_no' => $v['voucher_no'] ?? '', 'reason' => 'manual_exclude');
			continue;
		}

		if (in_array($type, array('gta_booking_gross_receipt', 'gst_booking_gross_receipt'), true)) {
			if ($section !== '4A') {
				continue;
			}
			$gstin = $v['party_gstin'] ?? '';
			if ($gstin === '' || !gst_tax_is_valid_gstin($gstin)) {
				$skipped[] = array('voucher_no' => $v['voucher_no'] ?? '', 'reason' => 'invalid_gstin');
				continue;
			}
			if (!$include_pending && ($v['included_sub'] ?? '') === 'action_pending') {
				$skipped[] = array('voucher_no' => $v['voucher_no'] ?? '', 'reason' => 'action_pending');
				continue;
			}
			$b2b[] = $v;
			continue;
		}

		if ($type === 'credit_note' && $section === '9B') {
			if (!$include_pending && ($v['included_sub'] ?? '') === 'action_pending') {
				$skipped[] = array('voucher_no' => $v['voucher_no'] ?? '', 'reason' => 'action_pending');
				continue;
			}
			$cdnr[] = $v;
		}
	}

	return array(
		'b2b' => $b2b,
		'cdnr' => $cdnr,
		'skipped' => $skipped,
	);
}

/**
 * Validate filing pack before export (errors block export, warnings allow).
 */
function gstr1_filing_validate(array $filing_body, array $selected, array $skipped)
{
	$errors = array();
	$warnings = array();

	if (empty($filing_body['gstin'])) {
		$errors[] = 'Filer GSTIN is missing.';
	}
	if (empty($filing_body['fp'])) {
		$errors[] = 'Return period (fp) could not be derived.';
	}

	$b2b_count = 0;
	foreach ($filing_body['b2b'] ?? array() as $party) {
		$b2b_count += count($party['inv'] ?? array());
	}
	if ($b2b_count === 0 && empty($filing_body['cdnr'] ?? array())) {
		$warnings[] = 'No B2B invoices or CDNR notes selected for this period.';
	}

	foreach ($selected['b2b'] as $v) {
		if (($v['included_sub'] ?? '') === 'action_pending') {
			$warnings[] = 'Action pending: ' . ($v['voucher_no'] ?? '') . ' (review tax split / master data before portal upload).';
		}
		foreach ($v['exception_fields'] ?? array() as $ex) {
			if (($v['included_sub'] ?? '') === 'action_pending') {
				continue;
			}
			$warnings[] = ($v['voucher_no'] ?? 'Voucher') . ': ' . ($ex['message'] ?? 'Validation note');
		}
	}

	foreach ($skipped as $s) {
		if (($s['reason'] ?? '') === 'manual_exclude') {
			$warnings[] = 'Excluded from filing: ' . ($s['voucher_no'] ?? '');
		}
	}

	$hsn_rows = $filing_body['hsn']['hsn_b2b'] ?? array();
	$b2b_tx = 0.0;
	foreach ($filing_body['b2b'] ?? array() as $party) {
		foreach ($party['inv'] ?? array() as $inv) {
			foreach ($inv['itms'] ?? array() as $it) {
				$b2b_tx += (float) ($it['itm_det']['txval'] ?? 0);
			}
		}
	}
	$hsn_tx = 0.0;
	foreach ($hsn_rows as $h) {
		$hsn_tx += (float) ($h['txval'] ?? 0);
	}
	if (abs($b2b_tx - $hsn_tx) > 0.05 && $b2b_tx > 0) {
		$warnings[] = 'B2B taxable total (' . round($b2b_tx, 2) . ') differs from HSN taxable (' . round($hsn_tx, 2) . ').';
	}

	return array(
		'ok' => empty($errors),
		'errors' => $errors,
		'warnings' => $warnings,
		'counts' => array(
			'b2b_invoices' => $b2b_count,
			'cdnr_notes' => count($filing_body['cdnr'] ?? array()),
			'skipped' => count($skipped),
		),
	);
}