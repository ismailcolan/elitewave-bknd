<?php

error_reporting(0);
header('Content-Type: application/json');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../../include/connect.php';
require_once __DIR__ . '/../../include/public_vehicle_catalog_helpers.php';

$expected = getenv('CHAT_INTERNAL_TOKEN');
if ($expected === false || $expected === '') {
    $expected = 'ew360-chat-internal-7f3a9c2e';
}
$given = $_SERVER['HTTP_X_CHAT_TOKEN'] ?? '';
if (!is_string($given) || !hash_equals($expected, $given)) {
    http_response_code(403);
    echo json_encode(array('ok' => false, 'message' => 'Unauthorized.'));
    exit;
}

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

if ($method === 'GET') {
    $scope = strtolower(trim((string) ($_GET['scope'] ?? 'road')));
    $roadMode = ew_public_vehicle_mode_road_default($conn);
    $payload = array(
        'ok' => true,
        'scope' => $scope,
        'road_mode' => $roadMode,
        'rail_mode' => ew_public_vehicle_mode_by_kind($conn, 'rail'),
        'air_mode' => ew_public_vehicle_mode_by_kind($conn, 'air'),
        'filter_options' => array(
            'body_types' => ew_vehicle_type_body_types(),
        ),
    );
    if ($scope === 'road') {
        $payload['vehicles'] = ew_public_vehicle_catalog_road_list($conn);
        $featured = array();
        $byCode = array();
        foreach ($payload['vehicles'] as $v) {
            $byCode[$v['type_code']] = $v;
        }
        foreach (ew_public_vehicle_featured_codes() as $code) {
            if (isset($byCode[$code])) {
                $featured[] = $byCode[$code];
            }
        }
        if (count($featured) < 4) {
            foreach ($payload['vehicles'] as $v) {
                if (count($featured) >= 4) {
                    break;
                }
                $exists = false;
                foreach ($featured as $f) {
                    if ($f['type_code'] === $v['type_code']) {
                        $exists = true;
                        break;
                    }
                }
                if (!$exists) {
                    $featured[] = $v;
                }
            }
        }
        $payload['featured'] = array_slice($featured, 0, 4);
    } elseif ($scope === 'rail') {
        $payload['vehicles'] = ew_public_rail_catalog_list();
        $payload['featured'] = ew_public_featured_from_list($payload['vehicles'], ew_public_rail_featured_slugs(), 4);
    } elseif ($scope === 'air') {
        $payload['vehicles'] = ew_public_flight_catalog_list();
        $payload['featured'] = ew_public_featured_from_list($payload['vehicles'], ew_public_flight_featured_slugs(), 4);
    } else {
        $payload['vehicles'] = array();
        $payload['featured'] = array();
    }
    echo json_encode($payload);
    exit;
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        http_response_code(422);
        echo json_encode(array('ok' => false, 'message' => 'Invalid request.'));
        exit;
    }
    $action = strtolower(trim((string) ($input['action'] ?? 'suggest')));
    if ($action !== 'suggest') {
        http_response_code(422);
        echo json_encode(array('ok' => false, 'message' => 'Unknown action.'));
        exit;
    }
    $suggestions = ew_public_vehicle_suggest($conn, $input);
    echo json_encode(array(
        'ok' => true,
        'suggestions' => $suggestions,
        'count' => count($suggestions),
        'road_mode' => ew_public_vehicle_mode_road_default($conn),
    ));
    exit;
}

http_response_code(405);
echo json_encode(array('ok' => false, 'message' => 'Method not allowed.'));
exit;