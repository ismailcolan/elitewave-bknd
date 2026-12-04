<?php

require_once __DIR__ . '/vehicle_type_helpers.php';
require_once __DIR__ . '/quotation_multi_mode.php';
require_once __DIR__ . '/chatbot_quote_request_helpers.php';

function ew_public_vehicle_catalog_ensure_quote_columns($conn)
{
    chatbot_quote_request_ensure_table($conn);
    $cols = array(
        'vehicle_type_code' => "VARCHAR(20) NOT NULL DEFAULT '' AFTER mode_label",
        'vehicle_type_name' => "VARCHAR(200) NOT NULL DEFAULT '' AFTER vehicle_type_code",
        'origin_pin' => "VARCHAR(10) NOT NULL DEFAULT '' AFTER destination_text",
        'destination_pin' => "VARCHAR(10) NOT NULL DEFAULT '' AFTER origin_pin",
        'package_length' => "DECIMAL(12,3) DEFAULT NULL AFTER weight",
        'package_width' => "DECIMAL(12,3) DEFAULT NULL AFTER package_length",
        'package_height' => "DECIMAL(12,3) DEFAULT NULL AFTER package_width",
        'package_dim_uom' => "VARCHAR(10) NOT NULL DEFAULT 'FT' AFTER package_height",
    );
    foreach ($cols as $name => $ddl) {
        $q = mysqli_query($conn, "SHOW COLUMNS FROM chatbot_quote_request LIKE '$name'");
        if ($q && mysqli_num_rows($q) > 0) {
            continue;
        }
        mysqli_query($conn, "ALTER TABLE chatbot_quote_request ADD COLUMN $name $ddl");
    }
}

function ew_public_vehicle_road_categories()
{
    return array(
        'LCV', 'HCV', 'MCV', 'TRUCK', 'MULTI_AXLE_TRUCK', 'TRAILER',
        'CONTAINER', 'TANKER', 'SPECIAL_VEHICLE', 'OTHER',
    );
}

function ew_public_vehicle_is_road_row(array $row)
{
    $cat = strtoupper(trim((string) ($row['vehicle_category'] ?? '')));
    $exclude = array('TWO_WHEELER', 'THREE_WHEELER');
    if (in_array($cat, $exclude, true)) {
        return false;
    }
    if ($cat === '') {
        return true;
    }
    return in_array($cat, ew_public_vehicle_road_categories(), true);
}

function ew_public_vehicle_mode_road_default($conn)
{
    foreach (quotation_mode_transport_catalog($conn) as $mode) {
        $group = trim((string) ($mode['mode_group'] ?? ''));
        $name = trim((string) ($mode['mode_type'] ?? ''));
        if (quotation_mode_is_road_cargo_group($group) && stripos($name, 'Road Freight') !== false) {
            return array(
                'id' => (int) $mode['mode_id'],
                'name' => $name,
                'mode_group' => $group,
            );
        }
    }
    foreach (quotation_mode_transport_catalog($conn) as $mode) {
        if (quotation_mode_is_road_cargo_group(trim((string) ($mode['mode_group'] ?? '')))) {
            return array(
                'id' => (int) $mode['mode_id'],
                'name' => trim((string) ($mode['mode_type'] ?? 'Road Transport')),
                'mode_group' => trim((string) ($mode['mode_group'] ?? '')),
            );
        }
    }
    return array('id' => 0, 'name' => 'Road Transport', 'mode_group' => 'Road Cargo');
}

function ew_public_vehicle_mode_by_kind($conn, $kind)
{
    $kind = strtolower(trim((string) $kind));
    foreach (quotation_mode_transport_catalog($conn) as $mode) {
        $group = trim((string) ($mode['mode_group'] ?? ''));
        $name = trim((string) ($mode['mode_type'] ?? ''));
        $src = quotation_mode_source_kind($group);
        if ($kind === 'road' && $src === 'road') {
            if (stripos($name, 'Road Freight') !== false || stripos($name, 'Truck') !== false) {
                return array('id' => (int) $mode['mode_id'], 'name' => $name);
            }
        }
        if ($kind === 'rail' && $src === 'train') {
            if (stripos($name, 'train') !== false || stripos($name, 'rail') !== false) {
                return array('id' => (int) $mode['mode_id'], 'name' => $name);
            }
        }
        if ($kind === 'air' && $src === 'flight') {
            return array('id' => (int) $mode['mode_id'], 'name' => $name);
        }
    }
    foreach (quotation_mode_transport_catalog($conn) as $mode) {
        $group = trim((string) ($mode['mode_group'] ?? ''));
        $src = quotation_mode_source_kind($group);
        if ($kind === 'road' && $src === 'road') {
            return array('id' => (int) $mode['mode_id'], 'name' => trim((string) ($mode['mode_type'] ?? 'Road')));
        }
        if ($kind === 'rail' && $src === 'train') {
            return array('id' => (int) $mode['mode_id'], 'name' => trim((string) ($mode['mode_type'] ?? 'Rail')));
        }
        if ($kind === 'air' && $src === 'flight') {
            return array('id' => (int) $mode['mode_id'], 'name' => trim((string) ($mode['mode_type'] ?? 'Air')));
        }
    }
    return array('id' => 0, 'name' => ucfirst($kind) . ' Transport');
}

function ew_public_vehicle_catalog_item(array $row)
{
    $code = trim((string) ($row['type_code'] ?? ''));
    $capacityNumeric = is_numeric($row['capacity'] ?? null) ? (float) $row['capacity'] : null;
    $lengthNumeric = is_numeric($row['dim_length'] ?? null) ? (float) $row['dim_length'] : null;
    return array(
        'vehicle_type_id' => (int) ($row['vehicle_type_id'] ?? 0),
        'type_code' => $code,
        'type_name' => trim((string) ($row['type_name'] ?? '')),
        'vehicle_category' => trim((string) ($row['vehicle_category'] ?? '')),
        'category_label' => ew_vehicle_type_category_label($row['vehicle_category'] ?? ''),
        'body_type' => trim((string) ($row['body_type'] ?? '')),
        'body_label' => ew_vehicle_type_body_label($row['body_type'] ?? ''),
        'dimensions' => ew_vehicle_type_format_dimensions_compact($row),
        'dimensions_display' => ew_vehicle_type_format_dimensions_cbm_display($row),
        'payload' => ew_vehicle_type_format_capacity($row),
        'capacity' => $capacityNumeric,
        'capacity_uom' => trim((string) ($row['capacity_uom'] ?? '')),
        'dim_length' => $lengthNumeric,
        'dim_width' => is_numeric($row['dim_width'] ?? null) ? (float) $row['dim_width'] : null,
        'dim_height' => is_numeric($row['dim_height'] ?? null) ? (float) $row['dim_height'] : null,
        'dimension_uom' => trim((string) ($row['dimension_uom'] ?? 'FT')),
        'description' => trim((string) ($row['description'] ?? '')),
        'image_code' => $code,
        'image_folder' => 'vehicles',
        'slug' => $code,
    );
}

function ew_public_vehicle_catalog_road_list($conn)
{
    $items = array();
    foreach (ew_vehicle_type_list($conn, true) as $row) {
        if (!ew_public_vehicle_is_road_row($row)) {
            continue;
        }
        $items[] = ew_public_vehicle_catalog_item($row);
    }
    return $items;
}

function ew_public_vehicle_capacity_to_kg($capacity, $uom)
{
    if (!is_numeric($capacity) || (float) $capacity <= 0) {
        return null;
    }
    $n = (float) $capacity;
    $u = strtoupper(trim((string) $uom));
    if ($u === 'KG') {
        return $n;
    }
    if ($u === 'TON' || $u === 'T') {
        return $n * 1000.0;
    }
    return $n * 1000.0;
}

function ew_public_vehicle_weight_fits(array $vehicle, $weightKg)
{
    $weightKg = (float) $weightKg;
    if ($weightKg <= 0) {
        return true;
    }
    $max = ew_public_vehicle_capacity_to_kg($vehicle['capacity'] ?? null, $vehicle['capacity_uom'] ?? '');
    if ($max === null) {
        return true;
    }
    return $weightKg <= $max + 0.001;
}

function ew_public_vehicle_package_fits(array $vehicle, $l, $w, $h, $uom = 'FT')
{
    if (!is_numeric($l) || !is_numeric($w) || !is_numeric($h)) {
        return true;
    }
    $l = (float) $l;
    $w = (float) $w;
    $h = (float) $h;
    if ($l <= 0 && $w <= 0 && $h <= 0) {
        return true;
    }
    $vu = strtoupper(trim((string) ($vehicle['dimension_uom'] ?? 'FT')));
    $pu = strtoupper(trim((string) $uom));
    if ($pu !== $vu) {
        if ($pu === 'CM' && $vu === 'FT') {
            $l /= 30.48;
            $w /= 30.48;
            $h /= 30.48;
        } elseif ($pu === 'IN' && $vu === 'FT') {
            $l /= 12.0;
            $w /= 12.0;
            $h /= 12.0;
        }
    }
    $vl = (float) ($vehicle['dim_length'] ?? 0);
    $vw = (float) ($vehicle['dim_width'] ?? 0);
    $vh = (float) ($vehicle['dim_height'] ?? 0);
    if ($vl <= 0 || $vw <= 0 || $vh <= 0) {
        return true;
    }
    $pkg = array($l, $w, $h);
    sort($pkg, SORT_NUMERIC);
    $veh = array($vl, $vw, $vh);
    sort($veh, SORT_NUMERIC);
    return $pkg[0] <= $veh[0] + 0.01 && $pkg[1] <= $veh[1] + 0.01 && $pkg[2] <= $veh[2] + 0.01;
}

function ew_public_vehicle_suggest($conn, array $input)
{
    $weightKg = (float) ($input['weight_kg'] ?? 0);
    $l = $input['package_length'] ?? null;
    $w = $input['package_width'] ?? null;
    $h = $input['package_height'] ?? null;
    $uom = trim((string) ($input['package_dim_uom'] ?? 'FT'));
    $catalog = ew_public_vehicle_catalog_road_list($conn);
    $fits = array();
    foreach ($catalog as $item) {
        if (!ew_public_vehicle_weight_fits($item, $weightKg)) {
            continue;
        }
        if (!ew_public_vehicle_package_fits($item, $l, $w, $h, $uom)) {
            continue;
        }
        $fits[] = $item;
    }
    usort($fits, function ($a, $b) use ($weightKg) {
        $ca = ew_public_vehicle_capacity_to_kg($a['capacity'] ?? null, $a['capacity_uom'] ?? '') ?? PHP_FLOAT_MAX;
        $cb = ew_public_vehicle_capacity_to_kg($b['capacity'] ?? null, $b['capacity_uom'] ?? '') ?? PHP_FLOAT_MAX;
        if ($weightKg > 0) {
            $da = abs($ca - $weightKg);
            $db = abs($cb - $weightKg);
            if (abs($da - $db) > 0.01) {
                return $da <=> $db;
            }
        }
        return strcmp($a['type_name'], $b['type_name']);
    });
    return array_slice($fits, 0, 12);
}

/**
 * Usage-weighted type codes from quotations, chatbot quotes, and recent bookings.
 */
function ew_public_vehicle_usage_ranked_codes($conn, $limit = 12)
{
    static $ranked = null;
    if ($ranked !== null) {
        return array_slice($ranked, 0, max(1, (int) $limit));
    }

    $counts = array();

    $addCount = function ($code, $n) use (&$counts) {
        $code = strtoupper(trim((string) $code));
        if ($code === '' || $n <= 0) {
            return;
        }
        if (!isset($counts[$code])) {
            $counts[$code] = 0;
        }
        $counts[$code] += (int) $n;
    };

    $q = @mysqli_query(
        $conn,
        'SELECT r.vehicle_type_id, COUNT(*) AS c
         FROM rate_quotation_destination_rows r
         WHERE r.vehicle_type_id > 0
         GROUP BY r.vehicle_type_id'
    );
    if ($q) {
        while ($row = mysqli_fetch_assoc($q)) {
            $vt = ew_vehicle_type_get($conn, (int) ($row['vehicle_type_id'] ?? 0));
            if ($vt && !empty($vt['type_code'])) {
                $addCount($vt['type_code'], (int) ($row['c'] ?? 0));
            }
        }
    }

    $tblCheck = @mysqli_query($conn, "SHOW TABLES LIKE 'quotation_destination_master'");
    if ($tblCheck && mysqli_num_rows($tblCheck) > 0) {
        $q2 = @mysqli_query(
            $conn,
            'SELECT vehicle_type_id, COUNT(*) AS c
             FROM quotation_destination_master
             WHERE vehicle_type_id > 0
             GROUP BY vehicle_type_id'
        );
        if ($q2) {
            while ($row = mysqli_fetch_assoc($q2)) {
                $vt = ew_vehicle_type_get($conn, (int) ($row['vehicle_type_id'] ?? 0));
                if ($vt && !empty($vt['type_code'])) {
                    $addCount($vt['type_code'], (int) ($row['c'] ?? 0));
                }
            }
        }
    }

    $q3 = @mysqli_query(
        $conn,
        "SELECT UPPER(TRIM(vehicle_type_code)) AS code, COUNT(*) AS c
         FROM chatbot_quote_request
         WHERE TRIM(vehicle_type_code) != ''
         GROUP BY UPPER(TRIM(vehicle_type_code))"
    );
    if ($q3) {
        while ($row = mysqli_fetch_assoc($q3)) {
            $addCount($row['code'] ?? '', (int) ($row['c'] ?? 0));
        }
    }

    require_once __DIR__ . '/transaction_list_query.php';
    $minYear = (int) date('Y') - 4;
    foreach (transaction_list_booking_tables($conn, 0) as $meta) {
        if ((int) ($meta['year'] ?? 0) < $minYear) {
            continue;
        }
        $tbl = preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($meta['name'] ?? ''));
        if ($tbl === '') {
            continue;
        }
        $sql = "SELECT ftl_type, COUNT(*) AS c FROM `$tbl`
            WHERE TRIM(IFNULL(ftl_type, '')) != ''
            GROUP BY ftl_type";
        $tq = @mysqli_query($conn, $sql);
        if (!$tq) {
            continue;
        }
        while ($row = mysqli_fetch_assoc($tq)) {
            $code = ew_public_vehicle_code_from_ftl_type($conn, $row['ftl_type'] ?? '');
            if ($code !== '') {
                $addCount($code, (int) ($row['c'] ?? 0));
            }
        }
    }

    arsort($counts, SORT_NUMERIC);
    $ranked = array_keys($counts);
    return array_slice($ranked, 0, max(1, (int) $limit));
}

function ew_public_vehicle_code_from_ftl_type($conn, $ftl_type)
{
    $raw = trim((string) $ftl_type);
    if ($raw === '') {
        return '';
    }
    if (preg_match('/\b(EWVT\d{3,})\b/i', $raw, $m)) {
        return strtoupper($m[1]);
    }
    $upper = strtoupper($raw);
    if (preg_match('/^EWVT\d+$/', $upper)) {
        return $upper;
    }
    if (ctype_digit($raw) && (int) $raw > 0) {
        $vt = ew_vehicle_type_get($conn, (int) $raw);
        return $vt && !empty($vt['type_code']) ? strtoupper(trim((string) $vt['type_code'])) : '';
    }
    $esc = mysqli_real_escape_string($conn, $raw);
    $q = @mysqli_query(
        $conn,
        "SELECT type_code FROM vehicle_type_master
         WHERE status=0 AND (type_code='$esc' OR type_name='$esc')
         ORDER BY vehicle_type_id ASC LIMIT 1"
    );
    if ($q && ($row = mysqli_fetch_assoc($q)) && !empty($row['type_code'])) {
        return strtoupper(trim((string) $row['type_code']));
    }
    return '';
}

function ew_public_vehicle_pick_featured_road(array $vehicles, array $rankedCodes, $limit = 4)
{
    $limit = max(1, (int) $limit);
    $byCode = array();
    foreach ($vehicles as $v) {
        $code = strtoupper(trim((string) ($v['type_code'] ?? '')));
        if ($code !== '') {
            $byCode[$code] = $v;
        }
    }
    $featured = array();
    foreach ($rankedCodes as $code) {
        $code = strtoupper(trim((string) $code));
        if ($code === '' || !isset($byCode[$code])) {
            continue;
        }
        $featured[] = $byCode[$code];
        if (count($featured) >= $limit) {
            break;
        }
    }
    if (count($featured) < $limit) {
        foreach (ew_public_vehicle_featured_codes_fallback() as $code) {
            if (count($featured) >= $limit) {
                break;
            }
            if (!isset($byCode[$code])) {
                continue;
            }
            $exists = false;
            foreach ($featured as $f) {
                if (strtoupper((string) ($f['type_code'] ?? '')) === $code) {
                    $exists = true;
                    break;
                }
            }
            if (!$exists) {
                $featured[] = $byCode[$code];
            }
        }
    }
    if (count($featured) < $limit) {
        foreach ($vehicles as $item) {
            if (count($featured) >= $limit) {
                break;
            }
            $exists = false;
            foreach ($featured as $f) {
                if (($f['type_code'] ?? '') === ($item['type_code'] ?? '')) {
                    $exists = true;
                    break;
                }
            }
            if (!$exists) {
                $featured[] = $item;
            }
        }
    }
    return array_slice($featured, 0, $limit);
}

function ew_public_vehicle_featured_road_list($conn, array $vehicles, $limit = 4)
{
    $ranked = ew_public_vehicle_usage_ranked_codes($conn, 12);
    return ew_public_vehicle_pick_featured_road($vehicles, $ranked, $limit);
}

/** Fallback when usage data is sparse (legacy homepage defaults). */
function ew_public_vehicle_featured_codes_fallback()
{
    return array('EWVT001', 'EWVT003', 'EWVT032', 'EWVT002');
}

function ew_public_vehicle_featured_codes()
{
    return ew_public_vehicle_featured_codes_fallback();
}

function ew_public_rail_service_manifest()
{
    return array(
        array('slug' => 'rajdhani-express', 'title' => 'Rajdhani Express', 'subtitle' => 'Premium long-distance rail freight'),
        array('slug' => 'shatabdi-express', 'title' => 'Shatabdi Express', 'subtitle' => 'Day-time intercity cargo service'),
        array('slug' => 'duronto-express', 'title' => 'Duronto Express', 'subtitle' => 'Non-stop point-to-point trains'),
        array('slug' => 'garib-rath', 'title' => 'Garib Rath', 'subtitle' => 'Value-focused long-distance option'),
        array('slug' => 'humsafar-express', 'title' => 'Humsafar Express', 'subtitle' => 'Fully air-conditioned rake service'),
        array('slug' => 'superfast-express', 'title' => 'Superfast Express', 'subtitle' => 'Faster schedule priority trains'),
        array('slug' => 'sampark-kranti', 'title' => 'Sampark Kranti', 'subtitle' => 'Regional connectivity services'),
        array('slug' => 'mail-express', 'title' => 'Mail / Express', 'subtitle' => 'Scheduled mail and parcel movement'),
        array('slug' => 'intercity-express', 'title' => 'Intercity Express', 'subtitle' => 'Shorter intercity lanes'),
        array('slug' => 'express', 'title' => 'Express', 'subtitle' => 'General express train category'),
        array('slug' => 'special-train', 'title' => 'Special Train', 'subtitle' => 'Seasonal and project-specific rakes'),
    );
}

function ew_public_flight_service_manifest()
{
    return array(
        array('slug' => 'air-india', 'title' => 'Air India', 'subtitle' => 'National carrier cargo lanes'),
        array('slug' => 'air-india-express', 'title' => 'Air India Express', 'subtitle' => 'Regional and LCC network'),
        array('slug' => 'indigo', 'title' => 'IndiGo', 'subtitle' => 'High-frequency domestic belly cargo'),
        array('slug' => 'spicejet', 'title' => 'SpiceJet', 'subtitle' => 'Pan-India air freight partners'),
        array('slug' => 'akasa-air', 'title' => 'Akasa Air', 'subtitle' => 'Growing domestic network'),
        array('slug' => 'alliance-air', 'title' => 'Alliance Air', 'subtitle' => 'Regional airport connectivity'),
    );
}

function ew_public_service_catalog_item(array $entry, $imageFolder)
{
    $slug = trim((string) ($entry['slug'] ?? ''));
    return array(
        'vehicle_type_id' => 0,
        'type_code' => strtoupper(str_replace('-', '_', $slug)),
        'slug' => $slug,
        'type_name' => trim((string) ($entry['title'] ?? '')),
        'vehicle_category' => '',
        'category_label' => '',
        'body_type' => '',
        'body_label' => trim((string) ($entry['subtitle'] ?? '')),
        'dimensions' => trim((string) ($entry['detail'] ?? '')),
        'dimensions_display' => trim((string) ($entry['detail'] ?? '')),
        'payload' => '',
        'capacity' => null,
        'capacity_uom' => '',
        'dim_length' => null,
        'dim_width' => null,
        'dim_height' => null,
        'dimension_uom' => '',
        'description' => trim((string) ($entry['subtitle'] ?? '')),
        'image_code' => $slug,
        'image_folder' => $imageFolder,
    );
}

function ew_public_rail_catalog_list()
{
    $items = array();
    foreach (ew_public_rail_service_manifest() as $row) {
        $items[] = ew_public_service_catalog_item($row, 'trains');
    }
    return $items;
}

function ew_public_flight_catalog_list()
{
    $items = array();
    foreach (ew_public_flight_service_manifest() as $row) {
        $items[] = ew_public_service_catalog_item($row, 'flights');
    }
    return $items;
}

function ew_public_rail_featured_slugs()
{
    return array('rajdhani-express', 'humsafar-express', 'shatabdi-express', 'duronto-express');
}

function ew_public_flight_featured_slugs()
{
    return array('air-india', 'indigo', 'spicejet', 'akasa-air');
}

function ew_public_featured_from_list(array $items, array $slugs, $limit = 4)
{
    $bySlug = array();
    foreach ($items as $item) {
        $bySlug[$item['slug'] ?? ''] = $item;
    }
    $featured = array();
    foreach ($slugs as $slug) {
        if (isset($bySlug[$slug])) {
            $featured[] = $bySlug[$slug];
        }
    }
    if (count($featured) < $limit) {
        foreach ($items as $item) {
            if (count($featured) >= $limit) {
                break;
            }
            $exists = false;
            foreach ($featured as $f) {
                if (($f['slug'] ?? '') === ($item['slug'] ?? '')) {
                    $exists = true;
                    break;
                }
            }
            if (!$exists) {
                $featured[] = $item;
            }
        }
    }
    return array_slice($featured, 0, $limit);
}