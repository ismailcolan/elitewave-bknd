<?php

require_once dirname(__DIR__, 3) . '/include/connect.php';
require_once EW_WEB_ROOT . '/include/function.php';
require_once EW_WEB_ROOT . '/include/gstr1_classification_service.php';
require_once EW_WEB_ROOT . '/include/gstr1_filing_json.php';

$gstin = isset($_REQUEST['gstin']) ? gst_tax_normalize_gstin($_REQUEST['gstin']) : '';
$from = isset($_REQUEST['from_date']) ? trim((string) $_REQUEST['from_date']) : '';
$to = isset($_REQUEST['to_date']) ? trim((string) $_REQUEST['to_date']) : '';
$filing_ready_only = !empty($_REQUEST['filing_ready_only']);
$block_errors = !isset($_REQUEST['allow_validation_errors']) || $_REQUEST['allow_validation_errors'] !== '1';

if ($gstin === '') {
	$opts = gstr1_company_gstin_options($conn);
	if (!empty($opts[0]['gstin'])) {
		$gstin = $opts[0]['gstin'];
	}
}

$pack = gstr1_classify_period($conn, $gstin, $from, $to);
if (!empty($pack['error'])) {
	header('Content-Type: application/json; charset=utf-8');
	echo json_encode(array('ok' => false, 'error' => $pack['error']));
	exit;
}

$built = gstr1_build_filing_json($conn, $pack, array('filing_ready_only' => $filing_ready_only));
$validation = $built['validation'] ?? array('ok' => true);

if ($block_errors && empty($validation['ok'])) {
	header('Content-Type: application/json; charset=utf-8');
	echo json_encode(array(
		'ok' => false,
		'error' => 'Filing validation failed.',
		'validation' => $validation,
	));
	exit;
}

$body = $built['filing'] ?? array();
$fp = gstr1_filing_period_fp($pack['period']);
$suffix = $filing_ready_only ? '_strict' : '';
$fname = preg_replace('/[^A-Z0-9]/', '', strtoupper($gstin)) . '_GSTR1_' . strtoupper($fp) . $suffix . '.json';

header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $fname . '"');
echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
exit;