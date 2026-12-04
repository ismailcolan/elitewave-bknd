<?php
require_once dirname(__DIR__, 3) . '/include/connect.php';
require_once EW_WEB_ROOT . '/include/function.php';
require_once EW_WEB_ROOT . '/include/bill_registration_register_functions.php';

while (ob_get_level()) {
    ob_end_clean();
}
header('Content-Type: application/json; charset=utf-8');

$filters = bill_registration_register_parse_filters($_REQUEST);
if (!empty($filters['error'])) {
    echo json_encode(array(
        'status' => 1,
        'message' => $filters['error'],
        'data' => array(),
        'summary' => bill_registration_register_empty_summary(),
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

$result = bill_registration_register_fetch_rows($conn, $filters);
echo json_encode(array(
    'status' => 0,
    'data' => $result['rows'],
    'summary' => $result['summary'],
), JSON_UNESCAPED_UNICODE);
