<?php

error_reporting(0);
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../../include/connect.php';
require_once __DIR__ . '/../../include/public_website_helpers.php';

if (!public_website_verify_token()) {
    http_response_code(403);
    echo json_encode(array('ok' => false, 'message' => 'Unauthorized.'));
    exit;
}

$sectionRaw = trim((string) ($_GET['section'] ?? ''));
$sections = array();
if ($sectionRaw !== '') {
    foreach (explode(',', $sectionRaw) as $part) {
        $part = strtolower(trim($part));
        if ($part !== '') {
            $sections[] = $part;
        }
    }
}

$payload = public_website_payload($conn, $sections);
echo json_encode($payload);
exit;