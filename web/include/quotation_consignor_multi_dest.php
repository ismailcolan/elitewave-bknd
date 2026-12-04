<?php

require_once __DIR__ . '/vehicle_type_helpers.php';
require_once __DIR__ . '/quotation_multi_mode.php';

/** Cap destination rows on Master Quotation + Multi Destination Quotation (server + UI). */
if (!defined('QUOTATION_DESTINATION_MAX_ROWS')) {
	define('QUOTATION_DESTINATION_MAX_ROWS', 2000);
}
if (!defined('QUOTATION_DEST_MASTER_MAX_ROWS')) {
	define('QUOTATION_DEST_MASTER_MAX_ROWS', QUOTATION_DESTINATION_MAX_ROWS);
}

function quotation_destination_max_rows()
{
	return (int) (defined('QUOTATION_DESTINATION_MAX_ROWS') ? QUOTATION_DESTINATION_MAX_ROWS : 2000);
}

function quotation_consignor_multi_dest_quote_types()
{
	return array(
		'consignor_multi_destination' => 'Consignor — Multiple Destinations',
	);
}

function quotation_is_consignor_multi_dest_quote_type($quote_type)
{
	$quote_type = trim((string) $quote_type);
	return isset(quotation_consignor_multi_dest_quote_types()[$quote_type]);
}

function quotation_destination_row_total($freight, $doc = 0, $others = 0, $tempo = 0)
{
	return round((float) $freight + (float) $tempo, 2);
}

function quotation_ensure_destination_rows_table($conn)
{
	mysqli_query($conn, "CREATE TABLE IF NOT EXISTS rate_quotation_destination_rows (
		row_id INT(11) NOT NULL AUTO_INCREMENT,
		quotation_id INT(11) NOT NULL,
		sort_no INT(11) NOT NULL DEFAULT 0,
		origin_city_id INT(11) NOT NULL DEFAULT 0,
		destination_city_id INT(11) NOT NULL DEFAULT 0,
		mode_id INT(11) NOT NULL DEFAULT 0,
		vehicle_type_id INT(11) DEFAULT NULL,
		delivery_days VARCHAR(40) DEFAULT NULL,
		freight_charges DECIMAL(14,2) NOT NULL DEFAULT 0,
		doc_charges DECIMAL(14,2) NOT NULL DEFAULT 0,
		others DECIMAL(14,2) NOT NULL DEFAULT 0,
		row_total DECIMAL(14,2) NOT NULL DEFAULT 0,
		PRIMARY KEY (row_id),
		KEY idx_rq_dest_row (quotation_id)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
	$chk = @mysqli_query($conn, "SHOW COLUMNS FROM rate_quotation_destination_rows LIKE 'vehicle_text'");
	if (!$chk || mysqli_num_rows($chk) === 0) {
		@mysqli_query($conn, 'ALTER TABLE rate_quotation_destination_rows ADD COLUMN vehicle_text VARCHAR(200) DEFAULT NULL AFTER vehicle_type_id');
	}
	$chk_tempo = @mysqli_query($conn, "SHOW COLUMNS FROM rate_quotation_destination_rows LIKE 'tempo_charges'");
	if (!$chk_tempo || mysqli_num_rows($chk_tempo) === 0) {
		@mysqli_query($conn, 'ALTER TABLE rate_quotation_destination_rows ADD COLUMN tempo_charges DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER freight_charges');
	}
	$chk_origin = @mysqli_query($conn, "SHOW COLUMNS FROM rate_quotation_destination_rows LIKE 'origin_city_id'");
	if (!$chk_origin || mysqli_num_rows($chk_origin) === 0) {
		@mysqli_query($conn, 'ALTER TABLE rate_quotation_destination_rows ADD COLUMN origin_city_id INT(11) NOT NULL DEFAULT 0 AFTER sort_no');
	}
	quotation_ensure_table_weight_column($conn, 'rate_quotation_destination_rows');
}

if (!defined('QUOTATION_DEST_BULK_ROW_THRESHOLD')) {
	define('QUOTATION_DEST_BULK_ROW_THRESHOLD', 25);
}

function quotation_destination_rows_use_compact_cities($row_count)
{
	return (int) $row_count > QUOTATION_DEST_BULK_ROW_THRESHOLD;
}

function quotation_city_state_catalog($conn, $extra_city_ids = null, $ids_only = false)
{
	if ($ids_only && is_array($extra_city_ids) && $extra_city_ids !== array()) {
		$ids = array();
		foreach ($extra_city_ids as $id) {
			$id = (int) $id;
			if ($id > 0) {
				$ids[$id] = $id;
			}
		}
		if ($ids === array()) {
			return array();
		}
		$id_list = implode(',', $ids);
		$rows = array();
		$q = @mysqli_query($conn, "SELECT c.city_id, c.city_name, c.state AS state_id, s.state_name
			FROM city c
			LEFT JOIN state s ON s.state_id = c.state
			WHERE c.city_id IN ($id_list)
			ORDER BY s.state_name ASC, c.city_name ASC");
		if ($q) {
			while ($r = mysqli_fetch_assoc($q)) {
				$city = trim((string) ($r['city_name'] ?? ''));
				$state = trim((string) ($r['state_name'] ?? ''));
				$label = $state !== '' ? ($city . ' — ' . $state) : $city;
				if ($label === '') {
					$label = 'City #' . (int) $r['city_id'];
				}
				$rows[] = array(
					'city_id' => (int) $r['city_id'],
					'state_id' => (int) ($r['state_id'] ?? 0),
					'label' => $label,
				);
			}
		}
		return $rows;
	}

	$rows = array();
	$seen = array();
	$sql = "SELECT c.city_id, c.city_name, c.state AS state_id, s.state_name
		FROM city c
		LEFT JOIN state s ON s.state_id = c.state
		WHERE c.status=0
		ORDER BY s.state_name ASC, c.city_name ASC";
	$q = @mysqli_query($conn, $sql);
	if ($q) {
		while ($r = mysqli_fetch_assoc($q)) {
			$cid = (int) $r['city_id'];
			$city = trim((string) ($r['city_name'] ?? ''));
			$state = trim((string) ($r['state_name'] ?? ''));
			$label = $state !== '' ? ($city . ' — ' . $state) : $city;
			$rows[] = array(
				'city_id' => $cid,
				'state_id' => (int) ($r['state_id'] ?? 0),
				'label' => $label,
			);
			$seen[$cid] = true;
		}
	}
	// Keep saved destination cities visible even if later marked inactive.
	if (is_array($extra_city_ids) && $extra_city_ids !== array()) {
		$ids = array();
		foreach ($extra_city_ids as $id) {
			$id = (int) $id;
			if ($id > 0 && empty($seen[$id])) {
				$ids[$id] = $id;
			}
		}
		if ($ids !== array()) {
			$id_list = implode(',', $ids);
			$eq = @mysqli_query($conn, "SELECT c.city_id, c.city_name, c.state AS state_id, s.state_name
				FROM city c
				LEFT JOIN state s ON s.state_id = c.state
				WHERE c.city_id IN ($id_list)");
			if ($eq) {
				while ($r = mysqli_fetch_assoc($eq)) {
					$cid = (int) $r['city_id'];
					if (!empty($seen[$cid])) {
						continue;
					}
					$city = trim((string) ($r['city_name'] ?? ''));
					$state = trim((string) ($r['state_name'] ?? ''));
					$label = $state !== '' ? ($city . ' — ' . $state) : $city;
					if ($label === '') {
						$label = 'City #' . $cid;
					}
					$rows[] = array(
						'city_id' => $cid,
						'state_id' => (int) ($r['state_id'] ?? 0),
						'label' => $label,
					);
					$seen[$cid] = true;
				}
			}
		}
	}
	return $rows;
}

function quotation_city_state_label($conn, $city_id)
{
	$city_id = (int) $city_id;
	if ($city_id <= 0) {
		return '—';
	}
	if (function_exists('get_city_state_name')) {
		$lbl = trim((string) get_city_state_name($conn, $city_id));
		return $lbl !== '' ? $lbl : '—';
	}
	return quotation_city_name($conn, $city_id);
}

function quotation_get_destination_rows($conn, $quotation_id)
{
	quotation_ensure_destination_rows_table($conn);
	$quotation_id = (int) $quotation_id;
	$rows = array();
	$q = mysqli_query($conn, "SELECT * FROM rate_quotation_destination_rows WHERE quotation_id='$quotation_id' ORDER BY sort_no ASC, row_id ASC");
	if ($q) {
		while ($r = mysqli_fetch_assoc($q)) {
			$rows[] = $r;
		}
	}
	return $rows;
}

function quotation_default_destination_rows_for_form()
{
	return array(
		array(
			'origin_city_id' => 0,
			'destination_city_id' => 0,
			'mode_id' => 0,
			'vehicle_type_id' => 0,
			'vehicle_text' => '',
			'mode_group' => '',
			'delivery_days' => '',
			'weight' => '',
			'freight_charges' => '',
			'tempo_charges' => '',
			'doc_charges' => '',
			'others' => '',
			'row_total' => 0,
		),
	);
}

function quotation_hydrate_destination_rows_for_form($conn, $quotation_id)
{
	$stored = quotation_get_destination_rows($conn, $quotation_id);
	if ($stored === array()) {
		return quotation_default_destination_rows_for_form();
	}
	$catalog = quotation_mode_transport_catalog($conn);
	$by_mode = array();
	foreach ($catalog as $m) {
		$by_mode[(int) $m['mode_id']] = $m;
	}
	$out = array();
	foreach ($stored as $row) {
		$mid = (int) ($row['mode_id'] ?? 0);
		$meta = $by_mode[$mid] ?? array('mode_group' => '');
		$out[] = array(
			'origin_city_id' => (int) ($row['origin_city_id'] ?? 0),
			'destination_city_id' => (int) ($row['destination_city_id'] ?? 0),
			'mode_id' => $mid,
			'mode_group' => trim((string) ($meta['mode_group'] ?? '')),
			'vehicle_type_id' => (int) ($row['vehicle_type_id'] ?? 0),
			'vehicle_text' => trim((string) ($row['vehicle_text'] ?? '')),
			'delivery_days' => $row['delivery_days'] ?? '',
			'weight' => trim((string) ($row['weight'] ?? '')),
			'freight_charges' => rtrim(rtrim(number_format((float) ($row['freight_charges'] ?? 0), 2, '.', ''), '0'), '.'),
			'tempo_charges' => rtrim(rtrim(number_format((float) ($row['tempo_charges'] ?? 0), 2, '.', ''), '0'), '.'),
			'doc_charges' => rtrim(rtrim(number_format((float) ($row['doc_charges'] ?? 0), 2, '.', ''), '0'), '.'),
			'others' => rtrim(rtrim(number_format((float) ($row['others'] ?? 0), 2, '.', ''), '0'), '.'),
			'row_total' => (float) ($row['row_total'] ?? 0),
		);
	}
	return $out;
}

function quotation_parse_destination_rows_from_post($conn, $payload)
{
	/* Multi-destination quotation & master: JSON avoids PHP max_input_vars (~1000) when 100+ rows × many fields. */
	if (!empty($payload['md_rows_json'])) {
		$decoded = json_decode((string) $payload['md_rows_json'], true);
		if (!is_array($decoded)) {
			return array('ok' => false, 'message' => 'Could not read destination rows. Please try again.');
		}
		$payload = array_merge($payload, array(
			'md_origin_city_id' => array(),
			'md_city_id' => array(),
			'md_mode_id' => array(),
			'md_vehicle_type_id' => array(),
			'md_train_id' => array(),
			'md_flight_id' => array(),
			'md_delivery_days' => array(),
			'md_weight' => array(),
			'md_freight' => array(),
			'md_tempo' => array(),
		));
		foreach ($decoded as $item) {
			if (!is_array($item)) {
				continue;
			}
			$payload['md_origin_city_id'][] = $item['origin_city_id'] ?? 0;
			$payload['md_city_id'][] = $item['city_id'] ?? 0;
			$payload['md_mode_id'][] = $item['mode_id'] ?? 0;
			$payload['md_vehicle_type_id'][] = $item['vehicle_type_id'] ?? 0;
			$payload['md_train_id'][] = $item['train_id'] ?? 0;
			$payload['md_flight_id'][] = $item['flight_id'] ?? 0;
			$payload['md_delivery_days'][] = $item['delivery_days'] ?? '';
			$payload['md_weight'][] = $item['weight'] ?? '';
			$payload['md_freight'][] = $item['freight'] ?? '';
			$payload['md_tempo'][] = $item['tempo'] ?? '';
		}
		unset($payload['md_rows_json']);
	}

	$origins = $payload['md_origin_city_id'] ?? array();
	if (!is_array($origins)) {
		$origins = array();
	}
	$cities = $payload['md_city_id'] ?? array();
	if (!is_array($cities)) {
		$cities = array();
	}
	$modes = $payload['md_mode_id'] ?? array();
	$vehicles = $payload['md_vehicle_type_id'] ?? array();
	$train_ids = $payload['md_train_id'] ?? array();
	$flight_ids = $payload['md_flight_id'] ?? array();
	$days = $payload['md_delivery_days'] ?? array();
	$weights = $payload['md_weight'] ?? array();
	$mode_catalog = quotation_mode_transport_catalog($conn);
	$mode_groups = array();
	foreach ($mode_catalog as $m) {
		$mode_groups[(int) $m['mode_id']] = trim((string) ($m['mode_group'] ?? ''));
	}
	$freight = $payload['md_freight'] ?? array();
	$tempo = $payload['md_tempo'] ?? array();

	$rows = array();
	$n = max(count($origins), count($cities));
	for ($i = 0; $i < $n; $i++) {
		$origin_id = (int) ($origins[$i] ?? 0);
		$city_id = (int) ($cities[$i] ?? 0);
		$mode_id = (int) ($modes[$i] ?? 0);
		$f = quotation_parse_money_field($freight[$i] ?? 0);
		$tempo_amt = quotation_parse_money_field($tempo[$i] ?? 0);
		$row_total = quotation_destination_row_total($f, 0, 0, $tempo_amt);
		if ($origin_id <= 0 && $city_id <= 0 && $mode_id <= 0) {
			continue;
		}
		$row_no = $i + 1;
		if ($origin_id <= 0) {
			return array('ok' => false, 'message' => 'Select origin (city — state) for row ' . $row_no . '.');
		}
		if ($city_id <= 0) {
			return array('ok' => false, 'message' => 'Select destination (city — state) for row ' . $row_no . '.');
		}
		if ($mode_id <= 0) {
			return array('ok' => false, 'message' => 'Select mode of transport for row ' . $row_no . '.');
		}
		$day_val = trim((string) ($days[$i] ?? ''));
		if ($day_val === '') {
			return array('ok' => false, 'message' => 'Select delivery days for row ' . $row_no . '.');
		}
		$freight_raw = trim((string) ($freight[$i] ?? ''));
		if ($freight_raw === '') {
			return array('ok' => false, 'message' => 'Enter freight charges for row ' . $row_no . '.');
		}
		$tempo_raw = trim((string) ($tempo[$i] ?? ''));
		if ($tempo_raw === '') {
			return array('ok' => false, 'message' => 'Enter pickup & delivery charges for row ' . $row_no . '.');
		}
		$mode_group = $mode_groups[$mode_id] ?? '';
		$kind = quotation_mode_source_kind($mode_group);
		$vt_id = 0;
		$vtxt = '';
		if ($kind === 'road') {
			$vt_id = (int) ($vehicles[$i] ?? 0);
		} elseif ($kind === 'train') {
			$tid = (int) ($train_ids[$i] ?? 0);
			$vtxt = $tid > 0 ? ('train:' . $tid) : '';
		} elseif ($kind === 'flight') {
			$fid = (int) ($flight_ids[$i] ?? 0);
			$vtxt = $fid > 0 ? ('flight:' . $fid) : '';
		}
		$rows[] = array(
			'origin_city_id' => $origin_id,
			'destination_city_id' => $city_id,
			'mode_id' => $mode_id,
			'vehicle_type_id' => $vt_id,
			'vehicle_text' => $vtxt,
			'delivery_days' => trim((string) ($days[$i] ?? '')),
			'weight' => trim((string) ($weights[$i] ?? '')),
			'freight_charges' => $f,
			'tempo_charges' => $tempo_amt,
			'doc_charges' => 0,
			'others' => 0,
			'row_total' => $row_total,
		);
	}
	if ($rows === array()) {
		return array('ok' => false, 'message' => 'Add at least one complete destination row.');
	}
	$max_rows = quotation_destination_max_rows();
	if (count($rows) > $max_rows) {
		return array('ok' => false, 'message' => 'Maximum ' . $max_rows . ' destination rows allowed.');
	}
	return array('ok' => true, 'rows' => $rows);
}

function quotation_save_destination_rows($conn, $quotation_id, $rows)
{
	quotation_ensure_destination_rows_table($conn);
	$quotation_id = (int) $quotation_id;
	mysqli_query($conn, "DELETE FROM rate_quotation_destination_rows WHERE quotation_id='$quotation_id'");
	$esc = function ($v) use ($conn) {
		return mysqli_real_escape_string($conn, (string) $v);
	};
	$sort = 0;
	foreach ($rows as $row) {
		$sort += 10;
		$vt = (int) ($row['vehicle_type_id'] ?? 0);
		$vt_sql = $vt > 0 ? "'$vt'" : 'NULL';
		$vtxt_sql = "'" . $esc($row['vehicle_text'] ?? '') . "'";
		mysqli_query($conn, "INSERT INTO rate_quotation_destination_rows (
			quotation_id, sort_no, origin_city_id, destination_city_id, mode_id, vehicle_type_id, vehicle_text, delivery_days, weight,
			freight_charges, tempo_charges, doc_charges, others, row_total
		) VALUES (
			'$quotation_id', '$sort', '" . (int) ($row['origin_city_id'] ?? 0) . "', '" . (int) $row['destination_city_id'] . "', '" . (int) $row['mode_id'] . "', $vt_sql, $vtxt_sql,
			'" . $esc($row['delivery_days'] ?? '') . "',
			'" . $esc($row['weight'] ?? '') . "',
			'" . $esc(number_format((float) $row['freight_charges'], 2, '.', '')) . "',
			'" . $esc(number_format((float) ($row['tempo_charges'] ?? 0), 2, '.', '')) . "',
			'" . $esc(number_format((float) $row['doc_charges'], 2, '.', '')) . "',
			'" . $esc(number_format((float) $row['others'], 2, '.', '')) . "',
			'" . $esc(number_format((float) $row['row_total'], 2, '.', '')) . "'
		)");
	}
}

function quotation_destination_rows_taxable_total($rows)
{
	$sum = 0.0;
	foreach ($rows as $row) {
		$sum += (float) ($row['row_total'] ?? 0);
	}
	return round($sum, 2);
}

function quotation_destination_rows_for_display($conn, $quotation_id)
{
	$stored = quotation_get_destination_rows($conn, $quotation_id);
	$modes = quotation_mode_transport_catalog($conn);
	$mode_names = array();
	foreach ($modes as $m) {
		$mode_names[(int) $m['mode_id']] = $m['mode_type'];
	}
	$out = array();
	foreach ($stored as $row) {
		if ((float) ($row['row_total'] ?? 0) <= 0) {
			continue;
		}
		$mid = (int) ($row['mode_id'] ?? 0);
		$row['mode_type'] = $mode_names[$mid] ?? '';
		$row['origin_label'] = quotation_city_state_label($conn, (int) ($row['origin_city_id'] ?? 0));
		$row['destination_label'] = quotation_city_state_label($conn, (int) ($row['destination_city_id'] ?? 0));
		$row['vehicle_display'] = quotation_mode_row_vehicle_display($conn, $row);
		$row['delivery_days_label'] = quotation_delivery_days_label($row['delivery_days'] ?? '');
		$out[] = $row;
	}
	return $out;
}

/** Short label for list screens: cities + destination count. */
function quotation_consignor_multi_dest_destinations_summary($conn, $quotation_id)
{
	$rows = quotation_get_destination_rows($conn, (int) $quotation_id);
	$n = count($rows);
	if ($n === 0) {
		return array('label' => '—', 'title' => '');
	}
	$labels = array();
	foreach ($rows as $r) {
		$lbl = quotation_city_state_label($conn, (int) ($r['destination_city_id'] ?? 0));
		if ($lbl !== '—') {
			$labels[] = $lbl;
		}
	}
	$labels = array_values(array_unique($labels));
	$title = implode(', ', $labels);
	if ($n === 1 && $title !== '') {
		return array('label' => $title, 'title' => $title);
	}
	if ($title !== '') {
		$shown = array_slice($labels, 0, 2);
		$label = implode(', ', $shown);
		if (count($labels) > 2) {
			$label .= ' …';
		}
		$label .= ' (' . $n . ' destinations)';
		return array('label' => $label, 'title' => $title);
	}
	return array('label' => $n . ' destination' . ($n === 1 ? '' : 's'), 'title' => '');
}

function quotation_consignor_multi_dest_email_table_html($conn, $quotation_id, $max_rows = 0)
{
	$rows = quotation_destination_rows_for_display($conn, $quotation_id);
	if ($rows === array()) {
		return '';
	}
	$total = count($rows);
	$max_rows = (int) $max_rows;
	if ($max_rows > 0 && $total > $max_rows) {
		$rows = array_slice($rows, 0, $max_rows);
	}
	$th = 'padding:8px 10px;background:#021659;color:#fff;font-size:13px;font-weight:bold;border:1px solid #021659;text-align:left;';
	$td = 'padding:7px 10px;border:1px solid #cbd5e1;font-size:13px;color:#1a1a1a;vertical-align:top;';
	$html = '<table cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;margin:12px 0 16px;">'
		. '<tr>'
		. '<th style="' . $th . '">Origin</th>'
		. '<th style="' . $th . '">Destination</th>'
		. '<th style="' . $th . '">Mode</th>'
		. '<th style="' . $th . '">Source of transport</th>'
		. '<th style="' . $th . '">Days</th>'
		. '<th style="' . $th . '">Weight</th>'
		. '<th style="' . $th . 'text-align:right;">Freight</th>'
		. '<th style="' . $th . 'text-align:right;">Pickup &amp; Delivery</th>'
		. '</tr>';
	foreach ($rows as $r) {
		$fmt = function ($n) {
			return '&#8377; ' . htmlspecialchars(quotation_format_money_display($n), ENT_QUOTES, 'UTF-8') . ' /-';
		};
		$html .= '<tr>'
			. '<td style="' . $td . '">' . htmlspecialchars($r['origin_label'] ?? '—', ENT_QUOTES, 'UTF-8') . '</td>'
			. '<td style="' . $td . '">' . htmlspecialchars($r['destination_label'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>'
			. '<td style="' . $td . '">' . htmlspecialchars($r['mode_type'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>'
			. '<td style="' . $td . '">' . htmlspecialchars($r['vehicle_display'] ?? '—', ENT_QUOTES, 'UTF-8') . '</td>'
			. '<td style="' . $td . '">' . htmlspecialchars($r['delivery_days_label'] ?? '—', ENT_QUOTES, 'UTF-8') . '</td>'
			. '<td style="' . $td . '">' . htmlspecialchars(trim((string) ($r['weight'] ?? '')) !== '' ? $r['weight'] : '—', ENT_QUOTES, 'UTF-8') . '</td>'
			. '<td style="' . $td . 'text-align:right;">' . $fmt($r['freight_charges'] ?? 0) . '</td>'
			. '<td style="' . $td . 'text-align:right;">' . $fmt($r['tempo_charges'] ?? 0) . '</td>'
			. '</tr>';
	}
	$html .= '</table>';
	if ($max_rows > 0 && $total > $max_rows) {
		$html .= '<p style="margin:10px 0 0;font-size:14px;line-height:20px;color:#475569;">Showing '
			. (int) $max_rows . ' of ' . (int) $total . ' destinations. Open the <b>attached PDF</b> for the complete quotation.</p>';
	}
	return $html;
}

function quotation_md_city_select_options($conn, $city_catalog, $selected_id, $compact_cities)
{
	echo '<option value="">City — State</option>';
	$selected_id = (int) $selected_id;
	if ($compact_cities) {
		if ($selected_id <= 0) {
			return;
		}
		$label = '';
		foreach ($city_catalog as $c) {
			if ((int) ($c['city_id'] ?? 0) === $selected_id) {
				$label = (string) ($c['label'] ?? '');
				break;
			}
		}
		if ($label === '' && $conn && function_exists('quotation_city_state_label')) {
			$label = quotation_city_state_label($conn, $selected_id);
		}
		if ($label === '' || $label === '—') {
			$label = 'City #' . $selected_id;
		}
		echo '<option value="' . $selected_id . '" selected>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</option>';
		return;
	}
	foreach ($city_catalog as $c) {
		$sel = ($selected_id === (int) $c['city_id']) ? ' selected' : '';
		echo '<option value="' . (int) $c['city_id'] . '"' . $sel . '>' . htmlspecialchars($c['label']) . '</option>';
	}
}

function quotation_render_destination_row_html($conn, $row, $city_catalog, $modes, $vehicle_types, $delivery_days_opts, $form_editable, $trains = array(), $flights = array(), $compact_cities = false)
{
	$origin_id = (int) ($row['origin_city_id'] ?? 0);
	$city_id = (int) ($row['destination_city_id'] ?? 0);
	$mode_id = (int) ($row['mode_id'] ?? 0);
	$mode_group = trim((string) ($row['mode_group'] ?? ''));
	if ($mode_group === '' && $mode_id > 0) {
		foreach ($modes as $m) {
			if ((int) $m['mode_id'] === $mode_id) {
				$mode_group = trim((string) ($m['mode_group'] ?? ''));
				break;
			}
		}
	}
	// Train / flight options are loaded on demand (quotation_transport_search.php).
	ob_start();
	?>
	<tr class="md-row" data-mode-group="<?php echo htmlspecialchars($mode_group, ENT_QUOTES, 'UTF-8'); ?>">
		<td>
			<select name="md_origin_city_id[]" class="form-control md-origin-city md-city" <?php echo $form_editable ? '' : 'disabled'; ?>>
				<?php quotation_md_city_select_options($conn, $city_catalog, $origin_id, $compact_cities); ?>
			</select>
		</td>
		<td>
			<select name="md_city_id[]" class="form-control md-dest-city md-city" <?php echo $form_editable ? '' : 'disabled'; ?>>
				<?php quotation_md_city_select_options($conn, $city_catalog, $city_id, $compact_cities); ?>
			</select>
		</td>
		<td>
			<select name="md_mode_id[]" class="form-control md-mode" <?php echo $form_editable ? '' : 'disabled'; ?>>
				<option value="">Mode</option>
				<?php foreach ($modes as $m) {
					$sel = ($mode_id === (int) $m['mode_id']) ? ' selected' : '';
					$grp = htmlspecialchars($m['mode_group'] ?? '', ENT_QUOTES, 'UTF-8');
					echo '<option value="' . (int) $m['mode_id'] . '" data-mode-group="' . $grp . '"' . $sel . '>' . htmlspecialchars($m['mode_type']) . '</option>';
				} ?>
			</select>
		</td>
		<td class="md-vehicle-cell">
			<?php echo quotation_source_selects_html($conn, 'md', $row, $vehicle_types, $trains, $flights, $form_editable, $mode_group); ?>
		</td>
		<td>
			<select name="md_delivery_days[]" class="form-control md-days md-req" <?php echo $form_editable ? 'required' : 'disabled'; ?>>
				<option value="">Days</option>
				<?php foreach ($delivery_days_opts as $dk => $dl) {
					$sel = (($row['delivery_days'] ?? '') === $dk) ? ' selected' : '';
					echo '<option value="' . htmlspecialchars($dk, ENT_QUOTES, 'UTF-8') . '"' . $sel . '>' . htmlspecialchars($dl) . '</option>';
				} ?>
			</select>
		</td>
		<td><input type="text" name="md_weight[]" class="form-control md-weight" value="<?php echo htmlspecialchars($row['weight'] ?? ''); ?>" maxlength="120" autocomplete="off" <?php echo $form_editable ? '' : 'readonly'; ?> /></td>
		<td><input type="text" name="md_freight[]" class="form-control md-amt md-req" value="<?php echo htmlspecialchars($row['freight_charges'] ?? ''); ?>" onpaste="return ewNumericPaste(event,this);" <?php echo $form_editable ? 'required' : 'readonly'; ?> /></td>
		<td><input type="text" name="md_tempo[]" class="form-control md-amt md-tempo md-req" value="<?php echo htmlspecialchars($row['tempo_charges'] ?? ''); ?>" onpaste="return ewNumericPaste(event,this);" <?php echo $form_editable ? 'required' : 'readonly'; ?> /></td>
		<?php if ($form_editable) { ?>
			<td class="md-row-actions text-center">
				<div class="md-row-action">
					<button type="button" class="md-row-btn is-add btn-md-add-row" title="Add destination row"><i class="fa fa-plus"></i></button>
					<button type="button" class="md-row-btn is-remove btn-md-remove-row" title="Remove row"><i class="fa fa-minus"></i></button>
				</div>
			</td>
		<?php } ?>
	</tr>
	<?php
	return ob_get_clean();
}

function quotation_multi_dest_copy_picker_list($conn, $exclude_quotation_id = 0, $limit = 100)
{
	quotation_ensure_destination_rows_table($conn);
	$exclude_quotation_id = (int) $exclude_quotation_id;
	$limit = max(1, min(300, (int) $limit));
	$where = $exclude_quotation_id > 0 ? "AND q.quotation_id <> '$exclude_quotation_id'" : '';
	$sql = "SELECT q.quotation_id, q.quote_no, q.party_name, q.quote_date, COUNT(r.row_id) AS row_count
		FROM rate_quotation_master q
		INNER JOIN rate_quotation_destination_rows r ON r.quotation_id = q.quotation_id
		WHERE q.status <> 'cancelled' $where
		GROUP BY q.quotation_id
		ORDER BY q.quotation_id DESC
		LIMIT $limit";
	$res = @mysqli_query($conn, $sql);
	$out = array();
	if ($res) {
		while ($r = mysqli_fetch_assoc($res)) {
			$out[] = array(
				'quotation_id' => (int) ($r['quotation_id'] ?? 0),
				'quote_no' => trim((string) ($r['quote_no'] ?? '')),
				'party_name' => trim((string) ($r['party_name'] ?? '')),
				'quote_date' => trim((string) ($r['quote_date'] ?? '')),
				'row_count' => (int) ($r['row_count'] ?? 0),
			);
		}
	}
	return $out;
}

function quotation_multi_dest_rows_html_by_quotation_id($conn, $quotation_id, $form_editable = true)
{
	$quotation_id = (int) $quotation_id;
	if ($quotation_id <= 0) {
		return '';
	}
	$rows = quotation_hydrate_destination_rows_for_form($conn, $quotation_id);
	if (empty($rows)) {
		return '';
	}
	$extra_city_ids = array();
	foreach ($rows as $dr) {
		if (!empty($dr['origin_city_id'])) {
			$extra_city_ids[(int) $dr['origin_city_id']] = (int) $dr['origin_city_id'];
		}
		if (!empty($dr['destination_city_id'])) {
			$extra_city_ids[(int) $dr['destination_city_id']] = (int) $dr['destination_city_id'];
		}
	}
	$compact_cities = quotation_destination_rows_use_compact_cities(count($rows));
	$city_catalog = $compact_cities
		? quotation_city_state_catalog($conn, array_values($extra_city_ids), true)
		: quotation_city_state_catalog($conn, array_values($extra_city_ids));
	require_once __DIR__ . '/vehicle_type_helpers.php';
	$modes = quotation_mode_transport_catalog($conn);
	$vehicle_types = ew_vehicle_type_list($conn, true);
	$delivery_days_opts = quotation_delivery_days_options();
	$html = '';
	foreach ($rows as $dr) {
		$html .= quotation_render_destination_row_html($conn, $dr, $city_catalog, $modes, $vehicle_types, $delivery_days_opts, $form_editable, array(), array(), $compact_cities);
	}
	return $html;
}
