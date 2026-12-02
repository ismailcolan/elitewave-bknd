<?php

/**
 * Compare built filing JSON to a reference (e.g. portal download).
 */
function gstr1_filing_compare(array $built, array $reference)
{
	$diff = array(
		'b2b_invoices' => array('built' => 0, 'reference' => 0, 'missing_in_built' => array(), 'extra_in_built' => array()),
		'hsn' => array(),
		'doc_issue' => array(),
	);

	$built_inums = gstr1_filing_flat_invoices($built);
	$ref_inums = gstr1_filing_flat_invoices($reference);
	$diff['b2b_invoices']['built'] = count($built_inums);
	$diff['b2b_invoices']['reference'] = count($ref_inums);
	$diff['b2b_invoices']['extra_in_built'] = array_values(array_diff($built_inums, $ref_inums));
	$diff['b2b_invoices']['missing_in_built'] = array_values(array_diff($ref_inums, $built_inums));

	$built_hsn = gstr1_filing_hsn_map($built);
	$ref_hsn = gstr1_filing_hsn_map($reference);
	foreach (array_unique(array_merge(array_keys($built_hsn), array_keys($ref_hsn))) as $sac) {
		$b = $built_hsn[$sac] ?? null;
		$r = $ref_hsn[$sac] ?? null;
		if ($b === null || $r === null) {
			$diff['hsn'][] = array('sac' => $sac, 'note' => $b === null ? 'missing_in_built' : 'extra_in_built');
			continue;
		}
		foreach (array('txval', 'iamt', 'camt', 'samt') as $f) {
			if (abs((float) ($b[$f] ?? 0) - (float) ($r[$f] ?? 0)) > 0.05) {
				$diff['hsn'][] = array('sac' => $sac, 'field' => $f, 'built' => $b[$f], 'reference' => $r[$f]);
			}
		}
	}

	$diff['doc_issue'] = gstr1_filing_doc_issue_diff($built, $reference);

	$match = empty($diff['b2b_invoices']['extra_in_built'])
		&& empty($diff['b2b_invoices']['missing_in_built'])
		&& empty($diff['hsn'])
		&& empty($diff['doc_issue']);

	return array('match' => $match, 'diff' => $diff);
}

function gstr1_filing_flat_invoices(array $body)
{
	$out = array();
	foreach ($body['b2b'] ?? array() as $party) {
		foreach ($party['inv'] ?? array() as $inv) {
			$out[] = $inv['inum'] ?? '';
		}
	}
	sort($out);
	return $out;
}

function gstr1_filing_hsn_map(array $body)
{
	$map = array();
	foreach ($body['hsn']['hsn_b2b'] ?? array() as $row) {
		$map[$row['hsn_sc'] ?? ''] = $row;
	}
	return $map;
}

function gstr1_filing_doc_issue_diff(array $built, array $reference)
{
	$notes = array();
	$b_docs = gstr1_filing_doc_issue_flat($built);
	$r_docs = gstr1_filing_doc_issue_flat($reference);
	$keys = array_unique(array_merge(array_keys($b_docs), array_keys($r_docs)));
	foreach ($keys as $k) {
		$b = $b_docs[$k] ?? null;
		$r = $r_docs[$k] ?? null;
		if ($b === null || $r === null) {
			$notes[] = array('key' => $k, 'note' => 'section_missing');
			continue;
		}
		foreach (array('from', 'to', 'net_issue', 'cancel') as $f) {
			if ((string) ($b[$f] ?? '') !== (string) ($r[$f] ?? '')) {
				$notes[] = array('key' => $k, 'field' => $f, 'built' => $b[$f] ?? '', 'reference' => $r[$f] ?? '');
			}
		}
	}
	return $notes;
}

function gstr1_filing_doc_issue_flat(array $body)
{
	$flat = array();
	foreach ($body['doc_issue']['doc_det'] ?? array() as $det) {
		$doc_num = $det['doc_num'] ?? '';
		foreach ($det['docs'] ?? array() as $d) {
			$key = $doc_num . ':' . ($d['num'] ?? '') . ':' . ($d['from'] ?? '');
			$flat[$key] = $d;
		}
	}
	return $flat;
}

function gstr1_filing_load_reference_file($path)
{
	if (!is_readable($path)) {
		return array('error' => 'Reference file not readable.');
	}
	$raw = file_get_contents($path);
	$decoded = json_decode($raw, true);
	if (!is_array($decoded)) {
		return array('error' => 'Invalid JSON in reference file.');
	}
	return array('body' => $decoded);
}