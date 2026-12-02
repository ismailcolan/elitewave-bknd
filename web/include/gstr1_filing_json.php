<?php

require_once __DIR__ . '/gstr1_helpers.php';
require_once __DIR__ . '/gstr1_aggregates.php';
require_once __DIR__ . '/gstr1_filing_policy.php';
require_once __DIR__ . '/gstr1_collect_vouchers.php';

function gstr1_filing_period_fp(array $period)
{
	$to = $period['to_mysql'] ?? '';
	if ($to === '') {
		return '';
	}
	$dt = DateTime::createFromFormat('Y-m-d', $to);
	if (!$dt) {
		return '';
	}
	return $dt->format('m') . $dt->format('Y');
}

/**
 * Build GSTR-1 filing JSON from classified period (real-time).
 */
function gstr1_build_filing_json($conn, array $pack, array $options = array())
{
	$ctx = $pack['context'] ?? array();
	$period = $pack['period'] ?? array();
	$vouchers = $pack['vouchers'] ?? array();

	$opts = array(
		'include_action_pending' => isset($options['filing_ready_only']) && $options['filing_ready_only']
			? false
			: (isset($options['include_action_pending']) ? !empty($options['include_action_pending']) : null),
	);
	$selected = gstr1_filing_select_vouchers($conn, $vouchers, $opts);
	$b2b_rows = $selected['b2b'];
	$cdnr_rows = $selected['cdnr'];

	$b2b = gstr1_filing_json_b2b($b2b_rows);
	$hsn = gstr1_filing_json_hsn($b2b_rows, $cdnr_rows);
	$invoice_nos = gstr1_filing_invoice_numbers($b2b_rows);
	$doc_issue = gstr1_filing_json_doc_issue($conn, $period, $invoice_nos);
	$cdnr = gstr1_filing_json_cdnr($cdnr_rows);

	$body = array(
		'gstin' => $ctx['gstin'] ?? '',
		'fp' => gstr1_filing_period_fp($period),
		'b2b' => $b2b,
		'hsn' => $hsn,
		'doc_issue' => $doc_issue,
	);
	if (!empty($cdnr)) {
		$body['cdnr'] = $cdnr;
	}

	$validation = gstr1_filing_validate($body, $selected, $selected['skipped']);

	return array(
		'filing' => $body,
		'validation' => $validation,
		'meta' => array(
			'generated_at' => date('c'),
			'b2b_invoice_count' => $validation['counts']['b2b_invoices'] ?? 0,
			'cdnr_count' => $validation['counts']['cdnr_notes'] ?? 0,
			'skipped_count' => $validation['counts']['skipped'] ?? 0,
			'include_action_pending' => gstr1_filing_include_action_pending($conn),
		),
	);
}

function gstr1_filing_invoice_numbers(array $b2b_rows)
{
	$out = array();
	foreach ($b2b_rows as $v) {
		$no = trim((string) ($v['voucher_no'] ?? ''));
		if ($no !== '') {
			$out[] = $no;
		}
	}
	return $out;
}

function gstr1_filing_json_inv_count(array $b2b)
{
	$n = 0;
	foreach ($b2b as $party) {
		$n += count($party['inv'] ?? array());
	}
	return $n;
}

function gstr1_filing_json_b2b(array $vouchers)
{
	$by_ctin = array();
	foreach ($vouchers as $v) {
		$ctin = $v['party_gstin'];
		if (!isset($by_ctin[$ctin])) {
			$by_ctin[$ctin] = array('ctin' => $ctin, 'inv' => array());
		}
		$taxable = round((float) ($v['taxable'] ?? 0), 2);
		$igst = round((float) ($v['igst'] ?? 0), 2);
		$cgst = round((float) ($v['cgst'] ?? 0), 2);
		$sgst = round((float) ($v['sgst'] ?? 0), 2);
		$cess = round((float) ($v['cess'] ?? 0), 2);
		$val = round((float) ($v['invoice_amount'] ?? 0), 2);
		$rate = ($taxable > 0.009) ? round(((float) ($v['gst'] ?? 0) / $taxable) * 100, 2) : 0;
		$pos = $v['pos_state_code'] ?? '';
		if ($pos === '' && $ctin !== '') {
			$pos = substr($ctin, 0, 2);
		}
		$by_ctin[$ctin]['inv'][] = array(
			'inum' => $v['voucher_no'] ?? '',
			'idt' => $v['voucher_date'] ?? '',
			'val' => $val,
			'pos' => $pos,
			'rchrg' => 'N',
			'inv_typ' => 'R',
			'itms' => array(
				array(
					'num' => 1,
					'itm_det' => array(
						'txval' => $taxable,
						'rt' => $rate,
						'iamt' => $igst,
						'camt' => $cgst,
						'samt' => $sgst,
						'csamt' => $cess,
					),
				),
			),
		);
	}
	usort($by_ctin, function ($a, $b) {
		return strcmp($a['ctin'], $b['ctin']);
	});
	return array_values($by_ctin);
}

function gstr1_filing_json_cdnr(array $vouchers)
{
	$by_ctin = array();
	foreach ($vouchers as $v) {
		$ctin = $v['party_gstin'] ?? '';
		if ($ctin === '' || !gst_tax_is_valid_gstin($ctin)) {
			continue;
		}
		if (!isset($by_ctin[$ctin])) {
			$by_ctin[$ctin] = array('ctin' => $ctin, 'nt' => array());
		}
		$taxable = round(abs((float) ($v['taxable'] ?? 0)), 2);
		$igst = round(abs((float) ($v['igst'] ?? 0)), 2);
		$cgst = round(abs((float) ($v['cgst'] ?? 0)), 2);
		$sgst = round(abs((float) ($v['sgst'] ?? 0)), 2);
		$cess = round(abs((float) ($v['cess'] ?? 0)), 2);
		$val = round(abs((float) ($v['invoice_amount'] ?? 0)), 2);
		$rate = ($taxable > 0.009) ? round(abs((float) ($v['gst'] ?? 0)) / $taxable * 100, 2) : 0;
		$by_ctin[$ctin]['nt'][] = array(
			'ntty' => 'C',
			'nt_num' => $v['voucher_no'] ?? '',
			'nt_dt' => $v['voucher_date'] ?? '',
			'val' => $val,
			'pos' => $v['pos_state_code'] ?? substr($ctin, 0, 2),
			'rchrg' => 'N',
			'inv_typ' => 'R',
			'inum' => $v['against_invoice_no'] ?? '',
			'idt' => $v['against_invoice_date'] ?? '',
			'itms' => array(
				array(
					'num' => 1,
					'itm_det' => array(
						'txval' => $taxable,
						'rt' => $rate,
						'iamt' => $igst,
						'camt' => $cgst,
						'samt' => $sgst,
						'csamt' => $cess,
					),
				),
			),
		);
	}
	return array_values($by_ctin);
}

/**
 * HSN B2B: one row per SAC (portal-style), rate = weighted % on taxable.
 */
function gstr1_filing_json_hsn(array $b2b_vouchers, array $cdnr_vouchers = array())
{
	$buckets = array();
	$merge = array_merge($b2b_vouchers, $cdnr_vouchers);
	foreach ($merge as $v) {
		$sign = (($v['voucher_type_key'] ?? '') === 'credit_note') ? -1 : 1;
		$sac_info = gstr1_sac_for_invoice_series($v['invoice_series'] ?: 'GTA');
		$sac = $sac_info['sac'];
		if (!isset($buckets[$sac])) {
			$buckets[$sac] = array(
				'hsn_sc' => $sac,
				'txval' => 0.0,
				'iamt' => 0.0,
				'camt' => 0.0,
				'samt' => 0.0,
				'csamt' => 0.0,
				'desc' => '',
				'user_desc' => ($v['invoice_series'] ?? '') === 'GST' ? 'Multimodal Transport of Goods by Rail' : 'GTA',
				'uqc' => 'NA',
				'qty' => 0,
				'rt' => 18,
			);
		}
		$buckets[$sac]['txval'] += $sign * (float) ($v['taxable'] ?? 0);
		$buckets[$sac]['iamt'] += $sign * (float) ($v['igst'] ?? 0);
		$buckets[$sac]['camt'] += $sign * (float) ($v['cgst'] ?? 0);
		$buckets[$sac]['samt'] += $sign * (float) ($v['sgst'] ?? 0);
		$buckets[$sac]['csamt'] += $sign * (float) ($v['cess'] ?? 0);
	}
	$rows = array();
	$num = 1;
	ksort($buckets);
	foreach ($buckets as $sac => $row) {
		foreach (array('txval', 'iamt', 'camt', 'samt', 'csamt') as $f) {
			$row[$f] = round($row[$f], 2);
		}
		if ($row['txval'] > 0.009) {
			$row['rt'] = (int) round((($row['iamt'] + $row['camt'] + $row['samt'] + $row['csamt']) / $row['txval']) * 100, 0);
		}
		$row['num'] = $num++;
		$rows[] = $row;
	}
	return array('hsn_b2b' => $rows);
}

/**
 * Document summary from invoices included in this filing export (+ cancelled in same series range).
 */
function gstr1_filing_json_doc_issue($conn, array $period, array $filing_invoice_nos)
{
	if (empty($filing_invoice_nos)) {
		return array('doc_det' => array());
	}
	$from_esc = mysqli_real_escape_string($conn, $period['from_mysql'] ?? '');
	$to_esc = mysqli_real_escape_string($conn, $period['to_mysql'] ?? '');
	$date_sql = gstr1_date_between_sql('m.invoice_date', $from_esc, $to_esc);

	$by_series = array('GST' => array(), 'GTA' => array());
	foreach ($filing_invoice_nos as $no) {
		if (strpos($no, 'GST/') === 0) {
			$by_series['GST'][] = $no;
		} elseif (strpos($no, 'GTA/') === 0) {
			$by_series['GTA'][] = $no;
		}
	}

	$docs_type1 = array();
	foreach (array('GST' => 1, 'GTA' => 2) as $series => $doc_num) {
		if (empty($by_series[$series])) {
			continue;
		}
		sort($by_series[$series]);
		$range = gstr1_filing_doc_range_for_series($conn, $date_sql, $series, $by_series[$series]);
		if ($range !== null) {
			$range['num'] = $doc_num;
			$docs_type1[] = $range;
		}
	}
	$out = array();
	if (!empty($docs_type1)) {
		$out[] = array('doc_num' => 1, 'docs' => $docs_type1);
	}
	$rcm = gstr1_filing_doc_range($conn, $date_sql, 'RCM', array());
	if ($rcm !== null) {
		$rcm['num'] = 1;
		$out[] = array('doc_num' => 2, 'docs' => array($rcm));
	}
	return array('doc_det' => $out);
}

function gstr1_filing_doc_range_for_series($conn, $date_sql, $series, array $net_invoice_nos)
{
	$series_esc = mysqli_real_escape_string($conn, $series);
	$like = mysqli_real_escape_string($conn, $series . '/%');
	$min_no = $net_invoice_nos[0];
	$max_no = $net_invoice_nos[count($net_invoice_nos) - 1];

	$sql = "SELECT invoice_no, status FROM billing_invoice_master m
		WHERE $date_sql AND (m.invoice_series='$series_esc' OR m.invoice_no LIKE '$like')
		AND m.status IN ('final','cancelled')
		ORDER BY m.invoice_no";
	$q = mysqli_query($conn, $sql);
	$cancel = 0;
	$in_range = array();
	if ($q) {
		while ($r = mysqli_fetch_assoc($q)) {
			$no = trim((string) ($r['invoice_no'] ?? ''));
			if ($no < $min_no || $no > $max_no) {
				continue;
			}
			if (strtolower((string) ($r['status'] ?? '')) === 'cancelled') {
				$cancel++;
			} elseif (in_array($no, $net_invoice_nos, true)) {
				$in_range[] = $no;
			}
		}
	}
	if (empty($in_range) && $cancel === 0) {
		return null;
	}
	sort($in_range);
	$from = $in_range ? $in_range[0] : $min_no;
	$to = $in_range ? $in_range[count($in_range) - 1] : $max_no;
	$net = count($in_range);
	return array(
		'from' => $from,
		'to' => $to,
		'totnum' => $net + $cancel,
		'cancel' => $cancel,
		'net_issue' => $net,
	);
}

function gstr1_filing_doc_range($conn, $date_sql, $series, array $filing_invoice_nos)
{
	$series_esc = mysqli_real_escape_string($conn, $series);
	$like = mysqli_real_escape_string($conn, $series . '/%');
	$sql = "SELECT invoice_no, status FROM billing_invoice_master m
		WHERE $date_sql AND (m.invoice_series='$series_esc' OR m.invoice_no LIKE '$like')
		AND m.status IN ('final','cancelled')
		ORDER BY STR_TO_DATE(m.invoice_date,'%d-%m-%Y'), m.invoice_no";
	$q = mysqli_query($conn, $sql);
	if (!$q) {
		return null;
	}
	$final = array();
	$cancel = 0;
	while ($r = mysqli_fetch_assoc($q)) {
		$no = trim((string) ($r['invoice_no'] ?? ''));
		if ($no === '') {
			continue;
		}
		if (!empty($filing_invoice_nos) && !in_array($no, $filing_invoice_nos, true)) {
			if (strtolower((string) ($r['status'] ?? '')) !== 'cancelled') {
				continue;
			}
		}
		if (strtolower((string) ($r['status'] ?? '')) === 'cancelled') {
			$cancel++;
		} else {
			$final[] = $no;
		}
	}
	if (empty($final) && $cancel === 0) {
		return null;
	}
	sort($final);
	$from = $final ? $final[0] : '';
	$to = $final ? $final[count($final) - 1] : $from;
	$net = count($final);
	return array(
		'from' => $from,
		'to' => $to,
		'totnum' => $net + $cancel,
		'cancel' => $cancel,
		'net_issue' => $net,
	);
}