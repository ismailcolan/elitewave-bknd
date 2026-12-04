<?php

require_once __DIR__ . '/gst_tax_functions.php';
require_once __DIR__ . '/gst_tax_report_functions.php';
require_once __DIR__ . '/billing_note_functions.php';
require_once __DIR__ . '/billing_receipt_functions.php';

function ensure_billing_tables($conn)
{
    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS billing_invoice_master (
        billing_invoice_id INT AUTO_INCREMENT PRIMARY KEY,
        invoice_no VARCHAR(50) DEFAULT NULL,
        invoice_date VARCHAR(20) NOT NULL,
        customer_id INT NOT NULL DEFAULT 0,
        billing_type VARCHAR(30) DEFAULT NULL,
        status ENUM('draft','final','cancelled') NOT NULL DEFAULT 'draft',
        total_freight DECIMAL(14,2) NOT NULL DEFAULT 0,
        total_other DECIMAL(14,2) NOT NULL DEFAULT 0,
        taxable_value DECIMAL(14,2) NOT NULL DEFAULT 0,
        cgst_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
        sgst_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
        igst_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
        cess_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
        gst_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
        grand_total DECIMAL(14,2) NOT NULL DEFAULT 0,
        total_words TEXT,
        pdf_path VARCHAR(255) DEFAULT NULL,
        created_at DATETIME DEFAULT NULL,
        created_by INT DEFAULT NULL,
        updated_at DATETIME DEFAULT NULL,
        updated_by INT DEFAULT NULL,
        KEY idx_customer (customer_id),
        KEY idx_status (status),
        KEY idx_invoice_no (invoice_no)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $series_col = mysqli_query($conn, "SHOW COLUMNS FROM billing_invoice_master LIKE 'invoice_series'");
    if ($series_col && mysqli_num_rows($series_col) === 0) {
        mysqli_query($conn, "ALTER TABLE billing_invoice_master ADD COLUMN invoice_series VARCHAR(10) DEFAULT NULL AFTER billing_type");
    }
    $active_col = mysqli_query($conn, "SHOW COLUMNS FROM billing_invoice_master LIKE 'is_active'");
    if ($active_col && mysqli_num_rows($active_col) === 0) {
        mysqli_query($conn, "ALTER TABLE billing_invoice_master ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER status");
    }
    $cancel_reason_col = mysqli_query($conn, "SHOW COLUMNS FROM billing_invoice_master LIKE 'cancel_reason'");
    if ($cancel_reason_col && mysqli_num_rows($cancel_reason_col) === 0) {
        mysqli_query($conn, "ALTER TABLE billing_invoice_master ADD COLUMN cancel_reason VARCHAR(255) DEFAULT NULL AFTER is_active");
        mysqli_query($conn, "ALTER TABLE billing_invoice_master ADD COLUMN cancel_remarks TEXT DEFAULT NULL AFTER cancel_reason");
        mysqli_query($conn, "ALTER TABLE billing_invoice_master ADD COLUMN cancelled_at DATETIME DEFAULT NULL AFTER cancel_remarks");
        mysqli_query($conn, "ALTER TABLE billing_invoice_master ADD COLUMN cancelled_by INT DEFAULT NULL AFTER cancelled_at");
    }

    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS billing_invoice_series_seq (
        series_code VARCHAR(10) NOT NULL,
        fy_suffix VARCHAR(12) NOT NULL,
        last_seq INT NOT NULL DEFAULT 0,
        PRIMARY KEY (series_code, fy_suffix)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS billing_invoice_details (
        detail_id INT AUTO_INCREMENT PRIMARY KEY,
        billing_invoice_id INT NOT NULL,
        trans_table VARCHAR(80) NOT NULL,
        transaction_id INT NOT NULL,
        grn_no VARCHAR(50) NOT NULL,
        grn_date VARCHAR(20) DEFAULT NULL,
        consigner_id INT DEFAULT 0,
        consignee_id INT DEFAULT 0,
        packages INT DEFAULT 0,
        weight DECIMAL(12,2) DEFAULT 0,
        freight_amount DECIMAL(14,2) DEFAULT 0,
        other_charges DECIMAL(14,2) DEFAULT 0,
        taxable_value DECIMAL(14,2) DEFAULT 0,
        cgst_amount DECIMAL(14,2) DEFAULT 0,
        sgst_amount DECIMAL(14,2) DEFAULT 0,
        igst_amount DECIMAL(14,2) DEFAULT 0,
        cess_amount DECIMAL(14,2) DEFAULT 0,
        gst_amount DECIMAL(14,2) DEFAULT 0,
        total_amount DECIMAL(14,2) DEFAULT 0,
        billing_type VARCHAR(30) DEFAULT NULL,
        invoiced_amount DECIMAL(14,2) DEFAULT 0,
        created_at DATETIME DEFAULT NULL,
        KEY idx_invoice (billing_invoice_id),
        KEY idx_grn (grn_no),
        KEY idx_trans (trans_table, transaction_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    ensure_billing_note_tables($conn);
    ensure_billing_receipt_tables($conn);
}

function billing_format_money($val)
{
    return number_format((float) $val, 2, '.', '');
}

function billing_mode_label($mode_id, $conn)
{
    $mode_id = (int) $mode_id;
    $map = array(
        1 => 'TO PAY',
        2 => 'TBB',
        3 => 'PAID',
        4 => 'COD',
    );
    if (isset($map[$mode_id])) {
        return $map[$mode_id];
    }
    if ($mode_id > 0 && function_exists('consignment_mode')) {
        return consignment_mode($conn, $mode_id);
    }
    return '';
}

function billing_type_options()
{
    return array(
        'to_pay' => 'TO PAY',
        'cod' => 'COD',
        'tbb' => 'TBB',
        'paid' => 'PAID',
    );
}

function billing_type_groups()
{
    return array(
        'Receiver (Consignee)' => array('to_pay' => 'TO PAY', 'cod' => 'COD'),
        'Sender (Consignor)' => array('tbb' => 'TBB', 'paid' => 'PAID'),
    );
}

function billing_customer_role_for_type($billing_type)
{
    $billing_type = trim((string) $billing_type);
    if (in_array($billing_type, array('to_pay', 'cod'), true)) {
        return 'consignee';
    }
    if (in_array($billing_type, array('tbb', 'paid'), true)) {
        return 'consignor';
    }
    return '';
}

function billing_normalize_billing_type($billing_type)
{
    $billing_type = trim((string) $billing_type);
    $legacy = array('receiver' => 'to_pay', 'sender' => 'tbb');
    if (isset($legacy[$billing_type])) {
        return $legacy[$billing_type];
    }
    $opts = billing_type_options();
    return isset($opts[$billing_type]) ? $billing_type : 'to_pay';
}

function billing_type_from_mode($mode_id)
{
    $mode_id = (int) $mode_id;
    $map = array(1 => 'to_pay', 2 => 'tbb', 3 => 'paid', 4 => 'cod');
    return isset($map[$mode_id]) ? $map[$mode_id] : 'to_pay';
}

function billing_get_invoiced_amount($conn, $trans_table, $transaction_id, $exclude_invoice_id = 0)
{
    $trans_table = preg_replace('/[^a-zA-Z0-9_]/', '', $trans_table);
    $transaction_id = (int) $transaction_id;
    $exclude_invoice_id = (int) $exclude_invoice_id;
    $sql = "SELECT COALESCE(SUM(d.invoiced_amount),0) AS amt
        FROM billing_invoice_details d
        INNER JOIN billing_invoice_master m ON m.billing_invoice_id = d.billing_invoice_id
        WHERE d.trans_table='" . mysqli_real_escape_string($conn, $trans_table) . "'
        AND d.transaction_id='$transaction_id'
        AND m.status='final'";
    if ($exclude_invoice_id > 0) {
        $sql .= " AND m.billing_invoice_id!='$exclude_invoice_id'";
    }
    $q = mysqli_query($conn, $sql);
    if ($q && ($row = mysqli_fetch_assoc($q))) {
        return (float) $row['amt'];
    }
    return 0.0;
}

function billing_gcn_on_invoice($conn, $trans_table, $transaction_id, $exclude_invoice_id = 0)
{
    $trans_table = preg_replace('/[^a-zA-Z0-9_]/', '', $trans_table);
    $transaction_id = (int) $transaction_id;
    $exclude_invoice_id = (int) $exclude_invoice_id;
    $sql = "SELECT COUNT(*) AS c
        FROM billing_invoice_details d
        INNER JOIN billing_invoice_master m ON m.billing_invoice_id = d.billing_invoice_id
        WHERE d.trans_table='" . mysqli_real_escape_string($conn, $trans_table) . "'
        AND d.transaction_id='$transaction_id'
        AND m.status IN ('draft','final')";
    if ($exclude_invoice_id > 0) {
        $sql .= " AND m.billing_invoice_id!='$exclude_invoice_id'";
    }
    $q = mysqli_query($conn, $sql);
    if ($q && ($row = mysqli_fetch_assoc($q))) {
        return (int) $row['c'] > 0;
    }
    return false;
}

function billing_gcn_on_final_invoice($conn, $trans_table, $transaction_id, $exclude_invoice_id = 0)
{
    $trans_table = preg_replace('/[^a-zA-Z0-9_]/', '', $trans_table);
    $transaction_id = (int) $transaction_id;
    $exclude_invoice_id = (int) $exclude_invoice_id;
    $sql = "SELECT COUNT(*) AS c
        FROM billing_invoice_details d
        INNER JOIN billing_invoice_master m ON m.billing_invoice_id = d.billing_invoice_id
        WHERE d.trans_table='" . mysqli_real_escape_string($conn, $trans_table) . "'
        AND d.transaction_id='$transaction_id'
        AND m.status='final'";
    if ($exclude_invoice_id > 0) {
        $sql .= " AND m.billing_invoice_id!='$exclude_invoice_id'";
    }
    $q = mysqli_query($conn, $sql);
    if ($q && ($row = mysqli_fetch_assoc($q))) {
        return (int) $row['c'] > 0;
    }
    return false;
}

function billing_final_transaction_id_set($conn, $trans_table)
{
    static $cache = array();
    $trans_table = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $trans_table);
    if ($trans_table === '') {
        return array();
    }
    if (isset($cache[$trans_table])) {
        return $cache[$trans_table];
    }
    $set = array();
    $sql = "SELECT DISTINCT d.transaction_id AS tid
        FROM billing_invoice_details d
        INNER JOIN billing_invoice_master m ON m.billing_invoice_id = d.billing_invoice_id
        WHERE d.trans_table='" . mysqli_real_escape_string($conn, $trans_table) . "'
        AND m.status='final'";
    $q = mysqli_query($conn, $sql);
    if ($q) {
        while ($row = mysqli_fetch_assoc($q)) {
            $set[(int) $row['tid']] = true;
        }
    }
    $cache[$trans_table] = $set;
    return $set;
}

function booking_is_gcn_billed($conn, $trans_table, $transaction_id)
{
    $transaction_id = (int) $transaction_id;
    if ($transaction_id <= 0) {
        return false;
    }
    $set = billing_final_transaction_id_set($conn, $trans_table);
    return !empty($set[$transaction_id]);
}

function billing_gcn_final_conflict($conn, $trans_table, $transaction_id, $exclude_invoice_id = 0)
{
    $trans_table = preg_replace('/[^a-zA-Z0-9_]/', '', $trans_table);
    $transaction_id = (int) $transaction_id;
    $exclude_invoice_id = (int) $exclude_invoice_id;
    if ($trans_table === '' || $transaction_id <= 0) {
        return null;
    }
    $sql = "SELECT m.invoice_no, m.billing_invoice_id, m.status
        FROM billing_invoice_details d
        INNER JOIN billing_invoice_master m ON m.billing_invoice_id = d.billing_invoice_id
        WHERE d.trans_table='" . mysqli_real_escape_string($conn, $trans_table) . "'
        AND d.transaction_id='$transaction_id'
        AND m.status='final'
        AND COALESCE(m.is_active,1)=1";
    if ($exclude_invoice_id > 0) {
        $sql .= " AND m.billing_invoice_id!='$exclude_invoice_id'";
    }
    $sql .= ' ORDER BY m.billing_invoice_id DESC LIMIT 1';
    $q = mysqli_query($conn, $sql);
    if ($q && ($row = mysqli_fetch_assoc($q))) {
        return $row;
    }
    return null;
}

function billing_gcn_draft_conflict($conn, $trans_table, $transaction_id, $exclude_invoice_id = 0)
{
    $trans_table = preg_replace('/[^a-zA-Z0-9_]/', '', $trans_table);
    $transaction_id = (int) $transaction_id;
    $exclude_invoice_id = (int) $exclude_invoice_id;
    if ($trans_table === '' || $transaction_id <= 0) {
        return null;
    }
    $sql = "SELECT m.invoice_no, m.billing_invoice_id, m.status
        FROM billing_invoice_details d
        INNER JOIN billing_invoice_master m ON m.billing_invoice_id = d.billing_invoice_id
        WHERE d.trans_table='" . mysqli_real_escape_string($conn, $trans_table) . "'
        AND d.transaction_id='$transaction_id'
        AND m.status='draft'";
    if ($exclude_invoice_id > 0) {
        $sql .= " AND m.billing_invoice_id!='$exclude_invoice_id'";
    }
    $sql .= ' ORDER BY m.billing_invoice_id DESC LIMIT 1';
    $q = mysqli_query($conn, $sql);
    if ($q && ($row = mysqli_fetch_assoc($q))) {
        return $row;
    }
    return null;
}

function billing_gcn_on_current_invoice($conn, $trans_table, $transaction_id, $billing_invoice_id)
{
    $trans_table = preg_replace('/[^a-zA-Z0-9_]/', '', $trans_table);
    $transaction_id = (int) $transaction_id;
    $billing_invoice_id = (int) $billing_invoice_id;
    if ($trans_table === '' || $transaction_id <= 0 || $billing_invoice_id <= 0) {
        return false;
    }
    $sql = "SELECT COUNT(*) AS c FROM billing_invoice_details
        WHERE billing_invoice_id='$billing_invoice_id'
        AND trans_table='" . mysqli_real_escape_string($conn, $trans_table) . "'
        AND transaction_id='$transaction_id'";
    $q = mysqli_query($conn, $sql);
    if ($q && ($row = mysqli_fetch_assoc($q))) {
        return (int) $row['c'] > 0;
    }
    return false;
}

function billing_get_stored_detail_row($conn, $billing_invoice_id, $trans_table, $transaction_id)
{
    $billing_invoice_id = (int) $billing_invoice_id;
    $trans_table = preg_replace('/[^a-zA-Z0-9_]/', '', $trans_table);
    $transaction_id = (int) $transaction_id;
    if ($billing_invoice_id <= 0 || $trans_table === '' || $transaction_id <= 0) {
        return null;
    }
    $sql = "SELECT * FROM billing_invoice_details
        WHERE billing_invoice_id='$billing_invoice_id'
        AND trans_table='" . mysqli_real_escape_string($conn, $trans_table) . "'
        AND transaction_id='$transaction_id'
        LIMIT 1";
    $q = mysqli_query($conn, $sql);
    if ($q && ($row = mysqli_fetch_assoc($q))) {
        return $row;
    }
    return null;
}

function billing_invoice_display_label($row)
{
    if (!empty($row['invoice_no'])) {
        return $row['invoice_no'];
    }
    if (!empty($row['billing_invoice_id'])) {
        return 'Draft #' . (int) $row['billing_invoice_id'];
    }
    return 'another invoice';
}

function billing_validate_gcn_for_invoice($conn, $trans_table, $transaction_id, $customer_id, $billing_type, $edit_id)
{
    $trans_table = preg_replace('/[^a-zA-Z0-9_]/', '', $trans_table);
    $transaction_id = (int) $transaction_id;
    $customer_id = (int) $customer_id;
    $edit_id = (int) $edit_id;

    if ($trans_table === '' || $transaction_id <= 0) {
        return array('ok' => false, 'message' => 'Invalid GCN reference.');
    }

    $q = mysqli_query($conn, "SELECT transaction_id, grn_no, status, booking_status, consigner, consignee
        FROM `$trans_table` WHERE transaction_id='$transaction_id' LIMIT 1");
    if (!$q || !($booking = mysqli_fetch_assoc($q))) {
        return array('ok' => false, 'message' => 'GCN not found.');
    }
    if ((string) ($booking['booking_status'] ?? '') === '1') {
        return array('ok' => false, 'message' => 'GCN ' . ($booking['grn_no'] ?? '') . ' is cancelled.');
    }

    $final_conflict = billing_gcn_final_conflict($conn, $trans_table, $transaction_id, $edit_id);
    if ($final_conflict) {
        return array(
            'ok' => false,
            'message' => 'GCN ' . ($booking['grn_no'] ?? '') . ' is already billed on ' . billing_invoice_display_label($final_conflict) . '.',
            'has_conflict' => 1,
            'grn_no' => $booking['grn_no'] ?? '',
        );
    }

    $draft_conflict = billing_gcn_draft_conflict($conn, $trans_table, $transaction_id, $edit_id);
    if ($draft_conflict) {
        return array(
            'ok' => false,
            'message' => 'GCN ' . ($booking['grn_no'] ?? '') . ' is already on ' . billing_invoice_display_label($draft_conflict) . '. Remove it from that draft first.',
            'grn_no' => $booking['grn_no'] ?? '',
        );
    }

    $detail = billing_fetch_gcn_detail($conn, $trans_table, $transaction_id, $billing_type, $edit_id, -1, $customer_id);
    if (!$detail) {
        return array('ok' => false, 'message' => 'GCN ' . ($booking['grn_no'] ?? '') . ' is not available for invoicing.');
    }
    if ($customer_id > 0 && $detail['consigner_id'] !== $customer_id && $detail['consignee_id'] !== $customer_id) {
        return array('ok' => false, 'message' => 'GCN ' . $detail['grn_no'] . ' does not belong to the selected customer.');
    }

    return array('ok' => true, 'detail' => $detail);
}

function billing_line_from_detail_row($conn, $d, $exclude_invoice_id = 0)
{
    $trans_table = preg_replace('/[^a-zA-Z0-9_]/', '', $d['trans_table'] ?? '');
    $transaction_id = (int) ($d['transaction_id'] ?? 0);
    if ($trans_table === '' || $transaction_id <= 0) {
        return null;
    }

    $invoice_customer_id = 0;
    if ($exclude_invoice_id > 0) {
        $inv = billing_get_invoice($conn, $exclude_invoice_id);
        if ($inv && !empty($inv['master']['customer_id'])) {
            $invoice_customer_id = (int) $inv['master']['customer_id'];
        }
    }

    $detail = billing_fetch_gcn_detail($conn, $trans_table, $transaction_id, $d['billing_type'] ?? '', $exclude_invoice_id, -1, $invoice_customer_id);
    if ($detail) {
        return $detail;
    }

    $conflict = billing_gcn_final_conflict($conn, $trans_table, $transaction_id, $exclude_invoice_id);
    $bt = billing_normalize_billing_type($d['billing_type'] ?? '');
    $opts = billing_type_options();
    $sender = get_client_name($conn, $d['consigner_id'] ?? 0);
    $receiver = get_client_name($conn, $d['consignee_id'] ?? 0);
    $warning = $conflict
        ? ('Already billed on ' . billing_invoice_display_label($conflict) . '. Remove this GCN from the draft.')
        : 'GCN is not available for invoicing.';

    return array(
        'key' => $trans_table . '|' . $transaction_id,
        'trans_table' => $trans_table,
        'transaction_id' => $transaction_id,
        'grn_no' => $d['grn_no'] ?? '',
        'grn_date' => $d['grn_date'] ?? '',
        'sender' => $sender,
        'receiver' => $receiver,
        'consigner_id' => (int) ($d['consigner_id'] ?? 0),
        'consignee_id' => (int) ($d['consignee_id'] ?? 0),
        'packages' => (int) ($d['packages'] ?? 0),
        'weight' => billing_format_money($d['weight'] ?? 0),
        'freight_amount' => billing_format_money($d['freight_amount'] ?? 0),
        'other_charges' => billing_format_money($d['other_charges'] ?? 0),
        'taxable_value' => billing_format_money($d['taxable_value'] ?? 0),
        'cgst_amount' => billing_format_money($d['cgst_amount'] ?? 0),
        'sgst_amount' => billing_format_money($d['sgst_amount'] ?? 0),
        'igst_amount' => billing_format_money($d['igst_amount'] ?? 0),
        'cess_amount' => billing_format_money($d['cess_amount'] ?? 0),
        'gst_amount' => billing_format_money($d['gst_amount'] ?? 0),
        'total_amount' => billing_format_money($d['total_amount'] ?? 0),
        'billing_type' => $bt,
        'billing_type_label' => isset($opts[$bt]) ? $opts[$bt] : strtoupper($bt),
        'mode_label' => '',
        'invoiced_amount' => billing_format_money($d['invoiced_amount'] ?? $d['total_amount'] ?? 0),
        'line_warning' => $warning,
        'conflict_invoice_no' => $conflict['invoice_no'] ?? '',
        'has_conflict' => $conflict ? 1 : 0,
    );
}

function billing_should_exclude_gcn($conn, $trans_table, $transaction_id, $total = 0, $exclude_invoice_id = 0)
{
    // Once a GCN is on any invoice (draft or final), do not offer it again except on that same invoice.
    return billing_gcn_on_invoice($conn, $trans_table, $transaction_id, $exclude_invoice_id);
}

function billing_normalize_invoice_series($series)
{
    $series = strtoupper(trim((string) $series));
    return $series === 'GTA' ? 'GTA' : 'GST';
}

/** Mode group decides the series. Premium Air Cargo, Premium Train Cargo, and Urgent Delivery are GST. Every other mode is GTA. */
function billing_invoice_series_from_mode_names($mode_type, $mode_group)
{
    $type = strtolower(trim((string) $mode_type));
    $group = strtolower(trim((string) $mode_group));
    if ($type === '' && $group === '') {
        return '';
    }
    $blob = $group . ' ' . $type;
    if (strpos($blob, 'air') !== false || strpos($blob, 'flight') !== false
        || strpos($blob, 'train') !== false || strpos($blob, 'rail') !== false
        || strpos($blob, 'urgent') !== false) {
        return 'GST';
    }
    return 'GTA';
}

function billing_series_mode_ids($conn, $series)
{
    static $map = null;
    if ($map === null) {
        $map = array('GST' => array(), 'GTA' => array());
        $has_group = false;
        $chk = @mysqli_query($conn, "SHOW COLUMNS FROM mode_of_transportation LIKE 'mode_group'");
        if ($chk && mysqli_num_rows($chk) > 0) {
            $has_group = true;
        }
        $sql = $has_group
            ? 'SELECT mode_id, mode_type, mode_group FROM mode_of_transportation'
            : 'SELECT mode_id, mode_type FROM mode_of_transportation';
        $q = @mysqli_query($conn, $sql);
        if ($q) {
            while ($row = mysqli_fetch_assoc($q)) {
                $kind = billing_invoice_series_from_mode_names($row['mode_type'] ?? '', $row['mode_group'] ?? '');
                if ($kind !== '') {
                    $map[$kind][] = (int) $row['mode_id'];
                }
            }
        }
    }
    $series = billing_normalize_invoice_series($series);
    return $map[$series];
}

function billing_gcn_invoice_series($conn, $trans_table, $transaction_id)
{
    $trans_table = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $trans_table);
    $transaction_id = (int) $transaction_id;
    if ($trans_table === '' || $transaction_id <= 0) {
        return '';
    }
    $col = @mysqli_query($conn, "SHOW COLUMNS FROM `$trans_table` LIKE 'mode_of_transportation'");
    if (!$col || mysqli_num_rows($col) === 0) {
        return '';
    }
    $q = mysqli_query($conn, "SELECT mode_of_transportation FROM `$trans_table` WHERE transaction_id='$transaction_id' LIMIT 1");
    $row = $q ? mysqli_fetch_assoc($q) : null;
    if (!$row) {
        return '';
    }
    $mode_id = (int) ($row['mode_of_transportation'] ?? 0);
    foreach (array('GST', 'GTA') as $series) {
        if (in_array($mode_id, billing_series_mode_ids($conn, $series), true)) {
            return $series;
        }
    }
    return '';
}

function billing_invoice_no_series($invoice_no)
{
    $invoice_no = strtoupper(trim((string) $invoice_no));
    if (strpos($invoice_no, 'GTA/') === 0 || strpos($invoice_no, 'HRGTA') === 0) {
        return 'GTA';
    }
    if (strpos($invoice_no, 'GST/') === 0 || strpos($invoice_no, 'HRGST') === 0) {
        return 'GST';
    }
    return '';
}

function billing_indian_fy_suffix($invoice_date)
{
    $parts = explode('-', trim((string) $invoice_date));
    if (count($parts) !== 3) {
        $parts = explode('-', date('d-m-Y'));
    }
    $month = (int) $parts[1];
    $year = (int) $parts[2];
    if ($month >= 4) {
        $start = $year;
        $end = $year + 1;
    } else {
        $start = $year - 1;
        $end = $year;
    }
    return substr((string) $start, -2) . '-' . substr((string) $end, -2);
}

function billing_format_series_invoice_no($series, $seq, $fy_suffix)
{
    return billing_normalize_invoice_series($series) . '/' . sprintf('%04d', (int) $seq) . '/' . $fy_suffix;
}

function billing_max_series_invoice_seq($conn, $series, $fy_suffix)
{
    $series = billing_normalize_invoice_series($series);
    $fy_suffix = trim((string) $fy_suffix);
    $like = mysqli_real_escape_string($conn, $series . '/%/' . $fy_suffix);
    $max = 0;
    $q = mysqli_query($conn, "SELECT invoice_no FROM billing_invoice_master WHERE invoice_no LIKE '$like'");
    if ($q) {
        $pattern = '#^' . preg_quote($series, '#') . '/(\d+)/' . preg_quote($fy_suffix, '#') . '$#i';
        while ($row = mysqli_fetch_assoc($q)) {
            if (preg_match($pattern, trim((string) $row['invoice_no']), $m)) {
                $max = max($max, (int) $m[1]);
            }
        }
    }
    $series_esc = mysqli_real_escape_string($conn, $series);
    $fy_esc = mysqli_real_escape_string($conn, $fy_suffix);
    $sq = mysqli_query($conn, "SELECT last_seq FROM billing_invoice_series_seq WHERE series_code='$series_esc' AND fy_suffix='$fy_esc' LIMIT 1");
    if ($sq && ($srow = mysqli_fetch_assoc($sq))) {
        $max = max($max, (int) $srow['last_seq']);
    }
    return $max;
}

function billing_next_grouped_invoice_number($conn, $invoice_date, $series, $commit = false)
{
    ensure_billing_tables($conn);
    $series = billing_normalize_invoice_series($series);
    $fy_suffix = billing_indian_fy_suffix($invoice_date);
    $series_esc = mysqli_real_escape_string($conn, $series);
    $fy_esc = mysqli_real_escape_string($conn, $fy_suffix);

    if (!$commit) {
        $next = billing_max_series_invoice_seq($conn, $series, $fy_suffix) + 1;
        return billing_format_series_invoice_no($series, $next, $fy_suffix);
    }

    mysqli_begin_transaction($conn);
    mysqli_query($conn, "INSERT IGNORE INTO billing_invoice_series_seq (series_code, fy_suffix, last_seq) VALUES ('$series_esc','$fy_esc',0)");
    $lock = mysqli_query($conn, "SELECT last_seq FROM billing_invoice_series_seq WHERE series_code='$series_esc' AND fy_suffix='$fy_esc' LIMIT 1 FOR UPDATE");
    if (!$lock || !mysqli_fetch_assoc($lock)) {
        mysqli_rollback($conn);
        return '';
    }
    $next = billing_max_series_invoice_seq($conn, $series, $fy_suffix) + 1;
    $upd = mysqli_query($conn, "UPDATE billing_invoice_series_seq SET last_seq='$next' WHERE series_code='$series_esc' AND fy_suffix='$fy_esc'");
    if (!$upd) {
        mysqli_rollback($conn);
        return '';
    }
    mysqli_commit($conn);
    return billing_format_series_invoice_no($series, $next, $fy_suffix);
}

function billing_fy_suffix_from_date($invoice_date)
{
    $parts = explode('-', trim((string) $invoice_date));
    if (count($parts) !== 3) {
        $parts = explode('-', date('d-m-Y'));
    }
    $year = (int) $parts[2];
    $p_y = substr((string) ($year - 1), -2);
    $c_y = substr((string) $year, -2);

    return $p_y . '-' . $c_y;
}

function billing_format_trans_invoice_no($gst_text, $seq, $fy_suffix)
{
    return strtoupper(trim((string) $gst_text)) . '/' . sprintf('%05d', (int) $seq) . '/' . $fy_suffix;
}

function billing_parse_trans_invoice_seq($invoice_no, $gst_text, $fy_suffix)
{
    $invoice_no = trim((string) $invoice_no);
    $gst_text = strtoupper(trim((string) $gst_text));
    $fy_suffix = trim((string) $fy_suffix);
    if ($invoice_no === '' || $gst_text === '' || $fy_suffix === '') {
        return 0;
    }
    $pattern = '#^' . preg_quote($gst_text, '#') . '/(\d+)/' . preg_quote($fy_suffix, '#') . '$#i';
    if (!preg_match($pattern, $invoice_no, $m)) {
        return 0;
    }

    return (int) $m[1];
}

function billing_max_trans_invoice_seq_in_masters($conn, $gst_text, $fy_suffix)
{
    $gst_text = strtoupper(trim((string) $gst_text));
    $esc_prefix = mysqli_real_escape_string($conn, $gst_text . '/');
    $max = 0;
    $q = mysqli_query($conn, "SELECT invoice_no FROM billing_invoice_master
        WHERE invoice_no LIKE '$esc_prefix%'
          AND status != 'cancelled'");
    if ($q) {
        while ($row = mysqli_fetch_assoc($q)) {
            $seq = billing_parse_trans_invoice_seq($row['invoice_no'] ?? '', $gst_text, $fy_suffix);
            if ($seq > $max) {
                $max = $seq;
            }
        }
    }

    if ($gst_text === 'HRPRO') {
        $pq = @mysqli_query($conn, "SELECT proforma_no FROM billing_proforma_master
            WHERE proforma_no LIKE '$esc_prefix%' AND status != 'cancelled'");
        if ($pq) {
            while ($row = mysqli_fetch_assoc($pq)) {
                $seq = billing_parse_trans_invoice_seq($row['proforma_no'] ?? '', $gst_text, $fy_suffix);
                if ($seq > $max) {
                    $max = $seq;
                }
            }
        }
    }

    return $max;
}

function billing_max_trans_invoice_seq_in_bookings($conn, $gst_text, $fy_suffix)
{
    $gst_text = strtoupper(trim((string) $gst_text));
    $esc_prefix = mysqli_real_escape_string($conn, $gst_text . '/');
    $max = 0;
    $tables_q = mysqli_query($conn, 'SELECT table_name FROM transaction_tbls ORDER BY table_name DESC');
    if (!$tables_q) {
        return $max;
    }
    while ($tbl = mysqli_fetch_assoc($tables_q)) {
        $trans_table = 'transaction_' . preg_replace('/[^a-zA-Z0-9_]/', '', $tbl['table_name']);
        $chk = @mysqli_query($conn, "SHOW COLUMNS FROM `$trans_table` LIKE 'invoice_no'");
        if (!$chk || mysqli_num_rows($chk) === 0) {
            continue;
        }
        $sql = "SELECT invoice_no FROM `$trans_table`
            WHERE invoice_no IS NOT NULL AND invoice_no != '' AND invoice_no LIKE '$esc_prefix%'";
        $q = @mysqli_query($conn, $sql);
        if (!$q) {
            continue;
        }
        while ($row = mysqli_fetch_assoc($q)) {
            $seq = billing_parse_trans_invoice_seq($row['invoice_no'] ?? '', $gst_text, $fy_suffix);
            if ($seq > $max) {
                $max = $seq;
            }
        }
    }

    return $max;
}

function billing_max_trans_invoice_seq_used($conn, $gst_text, $fy_suffix)
{
    return max(
        billing_max_trans_invoice_seq_in_masters($conn, $gst_text, $fy_suffix),
        billing_max_trans_invoice_seq_in_bookings($conn, $gst_text, $fy_suffix)
    );
}

function billing_ensure_trans_invoice_sequence_rows($conn, $invoice_table, $fy_suffix, $created_by, $created_at)
{
    $fy_suffix = mysqli_real_escape_string($conn, $fy_suffix);
    $created_by = (int) $created_by;
    $created_at = mysqli_real_escape_string($conn, $created_at);
    $chk = mysqli_query($conn, "SELECT COUNT(*) AS c FROM `$invoice_table`");
    $count = 0;
    if ($chk && ($r = mysqli_fetch_assoc($chk))) {
        $count = (int) $r['c'];
    }
    if ($count === 0) {
        mysqli_query($conn, "INSERT INTO `$invoice_table`
            (`invoice_no`,`gst_text`,`gst_year`,`inv_type`,`created_at`,`created_by`)
            VALUES ('0','HRGST','$fy_suffix','GST','$created_at','$created_by'),
                   ('0','HRGTA','$fy_suffix','GTA','$created_at','$created_by'),
                   ('0','HROTH','$fy_suffix','OTHER','$created_at','$created_by'),
                   ('0','HRPRO','$fy_suffix','PROFORMA','$created_at','$created_by')");
        return;
    }
    foreach (array('OTHER' => 'HROTH', 'PROFORMA' => 'HRPRO') as $inv_type => $gst_text) {
        $type_esc = mysqli_real_escape_string($conn, $inv_type);
        $text_esc = mysqli_real_escape_string($conn, $gst_text);
        $exists = mysqli_query($conn, "SELECT 1 FROM `$invoice_table` WHERE inv_type='$type_esc' LIMIT 1");
        if ($exists && mysqli_num_rows($exists) === 0) {
            mysqli_query($conn, "INSERT INTO `$invoice_table`
                (`invoice_no`,`gst_text`,`gst_year`,`inv_type`,`created_at`,`created_by`)
                VALUES ('0','$text_esc','$fy_suffix','$type_esc','$created_at','$created_by')");
        }
    }
}

/**
 * Next grouped / GCN invoice number (HRGST, HRGTA, HROTH) without duplicate vs masters + bookings.
 *
 * @param bool $commit When true, increments year sequence row (use on save).
 */
function billing_next_trans_invoice_number($conn, $invoice_date, $created_by, $inv_type = 'GST', $commit = false)
{
    $inv_type = strtoupper(trim((string) $inv_type));
    if ($inv_type === '') {
        $inv_type = 'GST';
    }
    $fy_suffix = billing_fy_suffix_from_date($invoice_date);
    $created_at = date('Y-m-d H:i:s');
    $created_by = (int) $created_by;

    if (!function_exists('invoice_table_function')) {
        require_once __DIR__ . '/function.php';
    }
    $invoice_table = invoice_table_function($conn, $invoice_date);
    billing_ensure_trans_invoice_sequence_rows($conn, $invoice_table, $fy_suffix, $created_by, $created_at);

    $type_esc = mysqli_real_escape_string($conn, $inv_type);
    $lock_sql = $commit
        ? "SELECT * FROM `$invoice_table` WHERE inv_type='$type_esc' LIMIT 1 FOR UPDATE"
        : "SELECT * FROM `$invoice_table` WHERE inv_type='$type_esc' LIMIT 1";
    if ($commit) {
        mysqli_begin_transaction($conn);
    }
    $q = mysqli_query($conn, $lock_sql);
    $row = $q ? mysqli_fetch_assoc($q) : null;
    if (!$row) {
        if ($commit) {
            mysqli_rollback($conn);
        }

        return '';
    }

    $gst_text = strtoupper(trim((string) ($row['gst_text'] ?? 'HRGST')));
    if ($gst_text === '') {
        if ($inv_type === 'OTHER') {
            $gst_text = 'HROTH';
        } elseif ($inv_type === 'GTA') {
            $gst_text = 'HRGTA';
        } elseif ($inv_type === 'PROFORMA') {
            $gst_text = 'HRPRO';
        } else {
            $gst_text = 'HRGST';
        }
    }
    $fy_suffix = trim((string) ($row['gst_year'] ?? $fy_suffix));
    if ($fy_suffix === '') {
        $fy_suffix = billing_fy_suffix_from_date($invoice_date);
    }

    $counter_seq = (int) ($row['invoice_no'] ?? 0);
    $used_max = billing_max_trans_invoice_seq_used($conn, $gst_text, $fy_suffix);
    $next_seq = max($counter_seq, $used_max) + 1;
    $invoice_no = billing_format_trans_invoice_no($gst_text, $next_seq, $fy_suffix);

    if ($commit) {
        $upd = mysqli_query($conn, "UPDATE `$invoice_table` SET invoice_no='$next_seq', updated_by='$created_by', updated_at='$created_at' WHERE inv_type='$type_esc'");
        if (!$upd) {
            mysqli_rollback($conn);

            return '';
        }
        mysqli_commit($conn);
    }

    return $invoice_no;
}

function billing_invoice_number_exists($conn, $invoice_no, $exclude_billing_invoice_id = 0)
{
    $invoice_no = trim((string) $invoice_no);
    if ($invoice_no === '') {
        return false;
    }
    $esc = mysqli_real_escape_string($conn, $invoice_no);
    $exclude = (int) $exclude_billing_invoice_id;
    $sql = "SELECT billing_invoice_id FROM billing_invoice_master
        WHERE invoice_no='$esc' AND status != 'cancelled'";
    if ($exclude > 0) {
        $sql .= " AND billing_invoice_id!='$exclude'";
    }
    $sql .= ' LIMIT 1';
    $q = mysqli_query($conn, $sql);

    return ($q && mysqli_num_rows($q) > 0);
}

function billing_preview_invoice_number($conn, $invoice_date)
{
    return billing_next_trans_invoice_number($conn, $invoice_date, 0, 'GST', false);
}

function billing_allocate_invoice_number($conn, $invoice_date, $created_by)
{
    return billing_next_trans_invoice_number($conn, $invoice_date, $created_by, 'GST', true);
}

/** Used by single-GCN GST / GTA / Other PDF generation (same sequence tables). */
function billing_allocate_trans_invoice_number($conn, $invoice_date, $created_by, $inv_type)
{
    return billing_next_trans_invoice_number($conn, $invoice_date, $created_by, $inv_type, true);
}

function billing_parse_trans_key($key)
{
    $key = trim((string) $key);
    if ($key === '' || strpos($key, '|') === false) {
        return null;
    }
    $parts = explode('|', $key, 2);
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $parts[0]);
    $tid = (int) $parts[1];
    if ($table === '' || $tid <= 0) {
        return null;
    }
    return array('trans_table' => $table, 'transaction_id' => $tid);
}

function billing_fetch_delivered_gcns($conn, $customer_ids = array(), $exclude_invoice_id = 0, $billing_type = '', $invoice_series = '')
{
    ensure_billing_tables($conn);
    ensure_transaction_gst_columns($conn, 'transaction');
    $billing_type = billing_normalize_billing_type($billing_type);

    $customer_filter = '';
    if (!empty($customer_ids)) {
        $ids = array_filter(array_map('intval', $customer_ids));
        if (!empty($ids)) {
            $id_list = implode(',', $ids);
            // Show GCNs where customer is consignor or consignee (any status except cancelled).
            $customer_filter = " AND (t.consigner IN ($id_list) OR t.consignee IN ($id_list))";
        }
    }

    $invoice_series = strtoupper(trim((string) $invoice_series));
    $series_mode_sql = '';
    if ($invoice_series === 'GST' || $invoice_series === 'GTA') {
        $mode_ids = billing_series_mode_ids($conn, $invoice_series);
        $series_mode_sql = empty($mode_ids)
            ? ' AND 1=0'
            : ' AND t.mode_of_transportation IN (' . implode(',', $mode_ids) . ')';
    }

    $rows = array();
    $tables_q = mysqli_query($conn, 'SELECT table_name FROM transaction_tbls ORDER BY table_name DESC');
    if (!$tables_q) {
        return $rows;
    }

    while ($tbl = mysqli_fetch_assoc($tables_q)) {
        $trans_table = 'transaction_' . preg_replace('/[^a-zA-Z0-9_]/', '', $tbl['table_name']);
        $chk = @mysqli_query($conn, "SELECT 1 FROM `$trans_table` LIMIT 1");
        if (!$chk) {
            continue;
        }
        if (!gst_tax_report_table_has_gst_columns($conn, $trans_table)) {
            ensure_transaction_gst_columns($conn, $trans_table);
        }
        if ($series_mode_sql !== '') {
            $mode_col = @mysqli_query($conn, "SHOW COLUMNS FROM `$trans_table` LIKE 'mode_of_transportation'");
            if (!$mode_col || mysqli_num_rows($mode_col) === 0) {
                continue;
            }
        }

        $sql = "SELECT t.transaction_id, t.grn_no, t.grn_date, t.consigner, t.consignee,
            t.total, t.mode_of_consignment,
            t.frieght_amount, t.doc_amount, t.other_charge_amount, t.mamul_charge,
            t.vehicle_halting_charge, t.vehicle_loading_unloading, t.rajdhani_charges,
            t.taxable_value, t.gst_amount
            FROM `$trans_table` t
            WHERE (t.booking_status IS NULL OR t.booking_status='' OR t.booking_status!='1')
            $customer_filter
            $series_mode_sql
            ORDER BY STR_TO_DATE(t.grn_date,'%d-%m-%Y') DESC, t.grn_no DESC";

        $prev_report = mysqli_report(MYSQLI_REPORT_OFF);
        $q = mysqli_query($conn, $sql);
        mysqli_report($prev_report);
        if (!$q) {
            continue;
        }

        while ($row = mysqli_fetch_assoc($q)) {
            if (billing_should_exclude_gcn($conn, $trans_table, $row['transaction_id'], 0, $exclude_invoice_id)) {
                continue;
            }
            $total = (float) ($row['total'] ?? 0);
            $remaining = $total;
            $sender = get_client_name($conn, $row['consigner']);
            $receiver = get_client_name($conn, $row['consignee']);
            $label = $row['grn_no'] . ' | ' . $row['grn_date'] . ' | ' . $sender . ' | ' . $receiver . ' | ' . billing_format_money($remaining);

            $rows[] = array(
                'key' => $trans_table . '|' . $row['transaction_id'],
                'label' => $label,
                'grn_no' => $row['grn_no'],
                'grn_date' => $row['grn_date'],
                'amount' => billing_format_money($remaining),
                'consigner_id' => (int) $row['consigner'],
                'consignee_id' => (int) $row['consignee'],
            );
        }
    }

    if ($exclude_invoice_id > 0) {
        $existing = array();
        foreach ($rows as $row) {
            $existing[$row['key']] = true;
        }
        $dq = mysqli_query($conn, "SELECT * FROM billing_invoice_details WHERE billing_invoice_id='" . (int) $exclude_invoice_id . "' ORDER BY detail_id ASC");
        if ($dq) {
            while ($d = mysqli_fetch_assoc($dq)) {
                $key = preg_replace('/[^a-zA-Z0-9_]/', '', $d['trans_table']) . '|' . (int) $d['transaction_id'];
                if (isset($existing[$key])) {
                    continue;
                }
                $sender = get_client_name($conn, $d['consigner_id'] ?? 0);
                $receiver = get_client_name($conn, $d['consignee_id'] ?? 0);
                $conflict = billing_gcn_final_conflict($conn, $d['trans_table'], $d['transaction_id'], $exclude_invoice_id);
                $suffix = $conflict ? (' | Already on ' . billing_invoice_display_label($conflict)) : ' | On this draft';
                $rows[] = array(
                    'key' => $key,
                    'label' => ($d['grn_no'] ?? '') . ' | ' . ($d['grn_date'] ?? '') . ' | ' . $sender . ' | ' . $receiver . $suffix,
                    'grn_no' => $d['grn_no'] ?? '',
                    'grn_date' => $d['grn_date'] ?? '',
                    'amount' => billing_format_money($d['total_amount'] ?? 0),
                    'consigner_id' => (int) ($d['consigner_id'] ?? 0),
                    'consignee_id' => (int) ($d['consignee_id'] ?? 0),
                    'draft_line' => 1,
                    'has_conflict' => $conflict ? 1 : 0,
                    'selectable' => $conflict ? 0 : 1,
                );
            }
        }
    }

    return $rows;
}

function billing_invoice_lines_aggregate($conn, $trans_table, $transaction_id)
{
    $inv_tbl = str_replace('transaction_', 'transaction_invoice_', preg_replace('/[^a-zA-Z0-9_]/', '', $trans_table));
    $transaction_id = (int) $transaction_id;
    $agg = array('packages' => 0, 'weight' => 0.0, 'freight' => 0.0, 'rate' => 0.0);

    $select_rate = '';
    $rate_chk = @mysqli_query($conn, "SHOW COLUMNS FROM `$inv_tbl` LIKE 'frieght_rate'");
    if ($rate_chk && mysqli_num_rows($rate_chk) > 0) {
        $select_rate = ', frieght_rate';
    }
    $q = @mysqli_query($conn, "SELECT qty, charged_weight{$select_rate} FROM `$inv_tbl`
        WHERE transaction_id='$transaction_id'
        AND (type_of_pkge IS NULL OR type_of_pkge='' OR type_of_pkge!='Select Package Type')");
    if (!$q) {
        return $agg;
    }

    while ($line = mysqli_fetch_assoc($q)) {
        $qty = (int) ($line['qty'] ?? 0);
        $weight = (float) ($line['charged_weight'] ?? 0);
        $rate = (float) ($line['frieght_rate'] ?? 0);
        $agg['packages'] += $qty;
        $agg['weight'] += $weight;
        $agg['freight'] += round($weight * $rate, 2);
        if ($rate > 0) {
            $agg['rate'] = $rate;
        }
    }

    return $agg;
}

function billing_freight_from_row($row, $line_agg = null)
{
    $freight = (float) ($row['frieght_amount'] ?? 0);
    if ($freight <= 0 && is_array($line_agg) && (float) ($line_agg['freight'] ?? 0) > 0) {
        return round((float) $line_agg['freight'], 2);
    }
    if ($freight <= 0) {
        $weight = (float) ($row['consignment_weight'] ?? 0);
        if ($weight <= 0 && is_array($line_agg)) {
            $weight = (float) ($line_agg['weight'] ?? 0);
        }
        $rate = (float) ($row['frieght_rate'] ?? 0);
        if ($rate <= 0 && is_array($line_agg)) {
            $rate = (float) ($line_agg['rate'] ?? 0);
        }
        if ($weight > 0 && $rate > 0) {
            $freight = round($weight * $rate, 2);
        }
    }

    return $freight;
}

function billing_extra_charges_from_row($row)
{
    $loading = (float) ($row['vehicle_loading_unloading'] ?? 0);
    if ($loading <= 0) {
        $loading = (float) ($row['loading_unloading_amount'] ?? 0);
    }

    return round(
        (float) ($row['doc_amount'] ?? 0)
        + (float) ($row['cartage_amount'] ?? 0)
        + (float) ($row['other_charge_amount'] ?? 0)
        + (float) ($row['mamul_charge'] ?? 0)
        + (float) ($row['vehicle_halting_charge'] ?? 0)
        + $loading
        + (float) ($row['rajdhani_charges'] ?? 0),
        2
    );
}

function billing_amounts_from_booking_row($row, $line_agg = null)
{
    $freight = billing_freight_from_row($row, $line_agg);
    $extra = billing_extra_charges_from_row($row);
    $taxable = round((float) ($row['taxable_value'] ?? 0), 2);
    if ($taxable <= 0) {
        $taxable = round($freight + $extra, 2);
    }
    if ($freight <= 0 && $taxable > 0) {
        if ($extra > 0) {
            $freight = max(0, round($taxable - $extra, 2));
        } else {
            $freight = $taxable;
        }
    }
    $other = max(0, round($taxable - $freight, 2));

    return array(
        'freight' => $freight,
        'other' => $other,
        'taxable' => $taxable,
    );
}

function billing_fetch_gcn_detail($conn, $trans_table, $transaction_id, $billing_type = '', $exclude_invoice_id = 0, $exclude_proforma_id = -1, $invoice_customer_id = 0)
{
    $trans_table = preg_replace('/[^a-zA-Z0-9_]/', '', $trans_table);
    $transaction_id = (int) $transaction_id;
    if ($trans_table === '' || $transaction_id <= 0) {
        return null;
    }

    $q = mysqli_query($conn, "SELECT * FROM `$trans_table` WHERE transaction_id='$transaction_id' LIMIT 1");
    if (!$q || !($row = mysqli_fetch_assoc($q))) {
        return null;
    }
    // Cancelled bookings stay blocked; delivery status is not required for tax invoice.
    if ((string) ($row['booking_status'] ?? '') === '1') {
        return null;
    }

    if ($exclude_proforma_id >= 0) {
        if (!function_exists('billing_proforma_blocks_gcn_selection')) {
            require_once __DIR__ . '/billing_proforma_functions.php';
        }
        if (billing_proforma_blocks_gcn_selection($conn, $trans_table, $transaction_id, $exclude_proforma_id)) {
            return null;
        }
    } elseif (billing_should_exclude_gcn($conn, $trans_table, $transaction_id, 0, $exclude_invoice_id)) {
        return null;
    }

    $packages = (int) ($row['no_of_pkge'] ?? 0);
    $weight = (float) ($row['consignment_weight'] ?? 0);
    $line_agg = billing_invoice_lines_aggregate($conn, $trans_table, $transaction_id);
    if ($packages <= 0 && (int) ($line_agg['packages'] ?? 0) > 0) {
        $packages = (int) $line_agg['packages'];
    }
    if ($weight <= 0 && (float) ($line_agg['weight'] ?? 0) > 0) {
        $weight = (float) $line_agg['weight'];
    }
    if ($packages <= 0 || $weight <= 0) {
        $inv_tbl = str_replace('transaction_', 'transaction_invoice_', $trans_table);
        $iq = @mysqli_query($conn, "SELECT SUM(qty) AS pq, SUM(charged_weight) AS pw FROM `$inv_tbl` WHERE transaction_id='$transaction_id'");
        if ($iq && ($ir = mysqli_fetch_assoc($iq))) {
            if ($packages <= 0) {
                $packages = (int) ($ir['pq'] ?? 0);
            }
            if ($weight <= 0) {
                $weight = (float) ($ir['pw'] ?? 0);
            }
        }
    }

    $row_calc = $row;
    $row_calc['consignment_weight'] = $weight;

    $amounts = billing_amounts_from_booking_row($row_calc, $line_agg);
    $freight = $amounts['freight'];
    $other = $amounts['other'];
    $taxable = $amounts['taxable'];

    $invoice_customer_id = (int) $invoice_customer_id;
    if ($invoice_customer_id <= 0) {
        $invoice_customer_id = (int) ($row['consigner'] ?? 0);
        if ($invoice_customer_id <= 0) {
            $invoice_customer_id = (int) ($row['consignee'] ?? 0);
        }
    }

    $gst_recalc = gst_tax_recalc_booking_for_freight_invoice($conn, $row, $invoice_customer_id, $taxable);
    $cgst = (float) ($gst_recalc['cgst_amount'] ?? 0);
    $sgst = (float) ($gst_recalc['sgst_amount'] ?? 0);
    $igst = (float) ($gst_recalc['igst_amount'] ?? 0);
    $cess = (float) ($gst_recalc['cess_amount'] ?? 0);
    $gst = (float) ($gst_recalc['gst_amount'] ?? 0);
    $taxable = (float) ($gst_recalc['taxable_value'] ?? $taxable);
    $line_total = (float) ($gst_recalc['grand_total'] ?? 0);
    if ($line_total <= 0) {
        $line_total = $taxable + $gst;
    }
    $gst_warnings = isset($gst_recalc['gst_warnings']) && is_array($gst_recalc['gst_warnings'])
        ? $gst_recalc['gst_warnings']
        : array();

    if ($billing_type === '') {
        $billing_type = billing_type_from_mode($row['mode_of_consignment'] ?? 0);
    } else {
        $billing_type = billing_normalize_billing_type($billing_type);
    }

    $opts = billing_type_options();
    return array(
        'key' => $trans_table . '|' . $transaction_id,
        'trans_table' => $trans_table,
        'transaction_id' => $transaction_id,
        'grn_no' => $row['grn_no'],
        'grn_date' => $row['grn_date'],
        'sender' => get_client_name($conn, $row['consigner']),
        'receiver' => get_client_name($conn, $row['consignee']),
        'consigner_id' => (int) $row['consigner'],
        'consignee_id' => (int) $row['consignee'],
        'packages' => $packages,
        'weight' => billing_format_money($weight),
        'freight_amount' => billing_format_money($freight),
        'other_charges' => billing_format_money($other),
        'taxable_value' => billing_format_money($taxable),
        'cgst_amount' => billing_format_money($cgst),
        'sgst_amount' => billing_format_money($sgst),
        'igst_amount' => billing_format_money($igst),
        'cess_amount' => billing_format_money($cess),
        'gst_amount' => billing_format_money($gst),
        'total_amount' => billing_format_money($line_total),
        'billing_type' => $billing_type,
        'billing_type_label' => isset($opts[$billing_type]) ? $opts[$billing_type] : strtoupper($billing_type),
        'mode_label' => billing_mode_label($row['mode_of_consignment'] ?? 0, $conn),
        'invoiced_amount' => billing_format_money($line_total),
        'invoice_gst_type' => $gst_recalc['gst_type'] ?? '',
        'gst_warnings' => $gst_warnings,
    );
}

function billing_sum_lines($lines)
{
    $sum = array(
        'total_freight' => 0,
        'total_other' => 0,
        'taxable_value' => 0,
        'cgst_amount' => 0,
        'sgst_amount' => 0,
        'igst_amount' => 0,
        'cess_amount' => 0,
        'gst_amount' => 0,
        'grand_total' => 0,
    );
    foreach ($lines as $line) {
        $sum['total_freight'] += (float) ($line['freight_amount'] ?? 0);
        $sum['total_other'] += (float) ($line['other_charges'] ?? 0);
        $sum['taxable_value'] += (float) ($line['taxable_value'] ?? 0);
        $sum['cgst_amount'] += (float) ($line['cgst_amount'] ?? 0);
        $sum['sgst_amount'] += (float) ($line['sgst_amount'] ?? 0);
        $sum['igst_amount'] += (float) ($line['igst_amount'] ?? 0);
        $sum['cess_amount'] += (float) ($line['cess_amount'] ?? 0);
        $sum['gst_amount'] += (float) ($line['gst_amount'] ?? 0);
        $sum['grand_total'] += (float) ($line['total_amount'] ?? 0);
    }
    foreach ($sum as $k => $v) {
        $sum[$k] = billing_format_money($v);
    }
    return $sum;
}

/**
 * Recompute CGST/SGST/IGST from freight rules and persist to invoice master + detail rows.
 */
function billing_invoice_sync_gst_from_rules($conn, $billing_invoice_id, $user_id = 0)
{
    $billing_invoice_id = (int) $billing_invoice_id;
    $user_id = (int) $user_id;
    if ($billing_invoice_id <= 0) {
        return false;
    }

    $data = billing_get_invoice($conn, $billing_invoice_id);
    if (!$data) {
        return false;
    }
    $status = $data['master']['status'] ?? '';
    if ($status === 'cancelled') {
        return false;
    }

    $customer_id = (int) ($data['master']['customer_id'] ?? 0);
    $recalc_lines = array();
    foreach ($data['details'] as $d) {
        $tbl = preg_replace('/[^a-zA-Z0-9_]/', '', $d['trans_table'] ?? '');
        $tid = (int) ($d['transaction_id'] ?? 0);
        if ($tbl === '' || $tid <= 0) {
            continue;
        }
        $line = billing_fetch_gcn_detail($conn, $tbl, $tid, $d['billing_type'] ?? '', $billing_invoice_id, -1, $customer_id);
        if (!$line) {
            continue;
        }
        $line['detail_id'] = (int) ($d['detail_id'] ?? 0);
        $recalc_lines[] = $line;
    }
    if (empty($recalc_lines)) {
        return false;
    }

    $totals = billing_sum_lines($recalc_lines);
    $master = $data['master'];

    $old_cgst = (float) ($master['cgst_amount'] ?? 0);
    $old_sgst = (float) ($master['sgst_amount'] ?? 0);
    $old_igst = (float) ($master['igst_amount'] ?? 0);
    $new_cgst = (float) ($totals['cgst_amount'] ?? 0);
    $new_sgst = (float) ($totals['sgst_amount'] ?? 0);
    $new_igst = (float) ($totals['igst_amount'] ?? 0);

    $changed = (abs($old_cgst - $new_cgst) > 0.009)
        || (abs($old_sgst - $new_sgst) > 0.009)
        || (abs($old_igst - $new_igst) > 0.009);

    if (!$changed) {
        foreach ($recalc_lines as $line) {
            $detail_id = (int) ($line['detail_id'] ?? 0);
            if ($detail_id <= 0) {
                continue;
            }
            foreach ($data['details'] as $d) {
                if ((int) ($d['detail_id'] ?? 0) !== $detail_id) {
                    continue;
                }
                if (abs((float) ($d['cgst_amount'] ?? 0) - (float) ($line['cgst_amount'] ?? 0)) > 0.009
                    || abs((float) ($d['igst_amount'] ?? 0) - (float) ($line['igst_amount'] ?? 0)) > 0.009) {
                    $changed = true;
                }
                break;
            }
        }
    }

    if (!$changed) {
        return false;
    }

    $now = date('Y-m-d H:i:s');
    $esc_words = mysqli_real_escape_string($conn, gst_tax_report_amount_in_words((float) $totals['grand_total']));

    mysqli_query($conn, "UPDATE billing_invoice_master SET
        total_freight='{$totals['total_freight']}',
        total_other='{$totals['total_other']}',
        taxable_value='{$totals['taxable_value']}',
        cgst_amount='{$totals['cgst_amount']}',
        sgst_amount='{$totals['sgst_amount']}',
        igst_amount='{$totals['igst_amount']}',
        cess_amount='{$totals['cess_amount']}',
        gst_amount='{$totals['gst_amount']}',
        grand_total='{$totals['grand_total']}',
        total_words='$esc_words',
        updated_at='$now',
        updated_by='$user_id'
        WHERE billing_invoice_id='$billing_invoice_id'");

    foreach ($recalc_lines as $line) {
        $detail_id = (int) ($line['detail_id'] ?? 0);
        if ($detail_id <= 0) {
            continue;
        }
        mysqli_query($conn, "UPDATE billing_invoice_details SET
            freight_amount='{$line['freight_amount']}',
            other_charges='{$line['other_charges']}',
            taxable_value='{$line['taxable_value']}',
            cgst_amount='{$line['cgst_amount']}',
            sgst_amount='{$line['sgst_amount']}',
            igst_amount='{$line['igst_amount']}',
            cess_amount='{$line['cess_amount']}',
            gst_amount='{$line['gst_amount']}',
            total_amount='{$line['total_amount']}',
            invoiced_amount='{$line['invoiced_amount']}'
            WHERE detail_id='$detail_id'");
    }

    return true;
}

/**
 * Push CGST/SGST/IGST from each linked GCN row onto invoice detail + master totals.
 * Use when booking gst_type/amounts were corrected but invoice customer_id implies a different rule path.
 */
function billing_invoice_sync_gst_from_booking_stored($conn, $billing_invoice_id, $user_id = 0)
{
    $billing_invoice_id = (int) $billing_invoice_id;
    $user_id = (int) $user_id;
    if ($billing_invoice_id <= 0) {
        return false;
    }

    $data = billing_get_invoice($conn, $billing_invoice_id);
    if (!$data) {
        return false;
    }
    if (($data['master']['status'] ?? '') === 'cancelled') {
        return false;
    }

    $recalc_lines = array();
    foreach ($data['details'] as $d) {
        $tbl = preg_replace('/[^a-zA-Z0-9_]/', '', $d['trans_table'] ?? '');
        $tid = (int) ($d['transaction_id'] ?? 0);
        if ($tbl === '' || $tid <= 0) {
            continue;
        }
        $q = mysqli_query($conn, "SELECT * FROM `$tbl` WHERE transaction_id='$tid' LIMIT 1");
        if (!$q || !($row = mysqli_fetch_assoc($q))) {
            continue;
        }
        $line_agg = billing_invoice_lines_aggregate($conn, $tbl, $tid);
        $amounts = billing_amounts_from_booking_row($row, $line_agg);
        $taxable = billing_format_money($amounts['taxable']);
        $cgst = billing_format_money($row['cgst_amount'] ?? 0);
        $sgst = billing_format_money($row['sgst_amount'] ?? 0);
        $igst = billing_format_money($row['igst_amount'] ?? 0);
        $cess = billing_format_money($row['cess_amount'] ?? 0);
        $gst = billing_format_money($row['gst_amount'] ?? 0);
        $line_total = billing_format_money((float) $taxable + (float) $gst);

        $recalc_lines[] = array(
            'detail_id' => (int) ($d['detail_id'] ?? 0),
            'freight_amount' => billing_format_money($amounts['freight']),
            'other_charges' => billing_format_money($amounts['other']),
            'taxable_value' => $taxable,
            'cgst_amount' => $cgst,
            'sgst_amount' => $sgst,
            'igst_amount' => $igst,
            'cess_amount' => $cess,
            'gst_amount' => $gst,
            'total_amount' => $line_total,
            'invoiced_amount' => $line_total,
        );
    }

    if (empty($recalc_lines)) {
        return false;
    }

    $totals = billing_sum_lines($recalc_lines);
    $now = date('Y-m-d H:i:s');
    $esc_words = mysqli_real_escape_string($conn, gst_tax_report_amount_in_words((float) $totals['grand_total']));

    mysqli_query($conn, "UPDATE billing_invoice_master SET
        total_freight='{$totals['total_freight']}',
        total_other='{$totals['total_other']}',
        taxable_value='{$totals['taxable_value']}',
        cgst_amount='{$totals['cgst_amount']}',
        sgst_amount='{$totals['sgst_amount']}',
        igst_amount='{$totals['igst_amount']}',
        cess_amount='{$totals['cess_amount']}',
        gst_amount='{$totals['gst_amount']}',
        grand_total='{$totals['grand_total']}',
        total_words='$esc_words',
        updated_at='$now',
        updated_by='$user_id'
        WHERE billing_invoice_id='$billing_invoice_id'");

    foreach ($recalc_lines as $line) {
        $detail_id = (int) ($line['detail_id'] ?? 0);
        if ($detail_id <= 0) {
            continue;
        }
        mysqli_query($conn, "UPDATE billing_invoice_details SET
            freight_amount='{$line['freight_amount']}',
            other_charges='{$line['other_charges']}',
            taxable_value='{$line['taxable_value']}',
            cgst_amount='{$line['cgst_amount']}',
            sgst_amount='{$line['sgst_amount']}',
            igst_amount='{$line['igst_amount']}',
            cess_amount='{$line['cess_amount']}',
            gst_amount='{$line['gst_amount']}',
            total_amount='{$line['total_amount']}',
            invoiced_amount='{$line['invoiced_amount']}'
            WHERE detail_id='$detail_id'");
    }

    return true;
}

function billing_get_invoice($conn, $billing_invoice_id)
{
    $billing_invoice_id = (int) $billing_invoice_id;
    $q = mysqli_query($conn, "SELECT * FROM billing_invoice_master WHERE billing_invoice_id='$billing_invoice_id' LIMIT 1");
    if (!$q || !($master = mysqli_fetch_assoc($q))) {
        return null;
    }
    $details = array();
    $dq = mysqli_query($conn, "SELECT * FROM billing_invoice_details WHERE billing_invoice_id='$billing_invoice_id' ORDER BY detail_id ASC");
    if ($dq) {
        while ($d = mysqli_fetch_assoc($dq)) {
            $details[] = $d;
        }
    }
    return array('master' => $master, 'details' => $details);
}

function billing_save_invoice($conn, $payload, $user_id)
{
    ensure_billing_tables($conn);

    $invoice_date = trim($payload['invoice_date'] ?? date('d-m-Y'));
    $customer_id = (int) ($payload['customer_id'] ?? 0);
    $invoice_series = billing_normalize_invoice_series($payload['invoice_series'] ?? 'GST');
    $billing_type_raw = trim($payload['billing_type'] ?? '');
    $status = ($payload['status'] ?? 'draft') === 'final' ? 'final' : 'draft';
    $edit_id = (int) ($payload['billing_invoice_id'] ?? 0);
    $lines = isset($payload['lines']) && is_array($payload['lines']) ? $payload['lines'] : array();
    $now = date('Y-m-d H:i:s');
    $user_id = (int) $user_id;

    if ($customer_id <= 0) {
        return array('status' => 1, 'message' => 'Please select a customer.');
    }
    if (empty($lines)) {
        return array('status' => 1, 'message' => 'Please select at least one GCN.');
    }

    $parsed_lines = array();
    $seen = array();
    foreach ($lines as $line) {
        $key = isset($line['key']) ? $line['key'] : '';
        $parsed = billing_parse_trans_key($key);
        if (!$parsed) {
            continue;
        }
        if (isset($seen[$key])) {
            return array('status' => 1, 'message' => 'Duplicate GCN selected: ' . ($line['grn_no'] ?? $key));
        }
        $seen[$key] = true;
        $bt = trim($line['billing_type'] ?? $billing_type_raw);
        $validated = billing_validate_gcn_for_invoice($conn, $parsed['trans_table'], $parsed['transaction_id'], $customer_id, $bt, $edit_id);
        if (empty($validated['ok'])) {
            return array('status' => 1, 'message' => $validated['message'] ?? ('GCN not available for invoicing: ' . ($line['grn_no'] ?? $key)));
        }
        $gcn_series = billing_gcn_invoice_series($conn, $parsed['trans_table'], $parsed['transaction_id']);
        if ($gcn_series !== $invoice_series) {
            $series_label = $invoice_series === 'GTA' ? 'roadways' : 'Premium Air, Train, or Urgent';
            return array('status' => 1, 'message' => 'GCN ' . ($line['grn_no'] ?? '') . ' is not a ' . $series_label . ' consignment.');
        }
        $parsed_lines[] = $validated['detail'];
    }

    if (empty($parsed_lines)) {
        return array('status' => 1, 'message' => 'No valid GCN lines to save.');
    }

    if ($status === 'final') {
        $gst_errors = array();
        foreach ($parsed_lines as $pline) {
            $tbl = preg_replace('/[^a-zA-Z0-9_]/', '', $pline['trans_table'] ?? '');
            $tid = (int) ($pline['transaction_id'] ?? 0);
            if ($tbl === '' || $tid <= 0) {
                continue;
            }
            $bq = mysqli_query($conn, "SELECT * FROM `$tbl` WHERE transaction_id='$tid' LIMIT 1");
            if (!$bq || !($brow = mysqli_fetch_assoc($bq))) {
                continue;
            }
            $ctx = gst_tax_invoice_place_of_supply_context($conn, $customer_id, $brow);
            foreach (gst_tax_invoice_finalize_errors($conn, $ctx) as $err) {
                $gst_errors[$err] = true;
            }
        }
        if (!empty($gst_errors)) {
            $grn = $parsed_lines[0]['grn_no'] ?? '';

            return array(
                'status' => 1,
                'message' => 'GST validation failed before issuing invoice'
                    . ($grn !== '' ? ' (e.g. GCN ' . $grn . ')' : '')
                    . ': ' . implode(' ', array_keys($gst_errors)),
            );
        }
    }

    if ($billing_type_raw === '') {
        $billing_type = mysqli_real_escape_string($conn, billing_normalize_billing_type($parsed_lines[0]['billing_type'] ?? ''));
    } else {
        $billing_type = mysqli_real_escape_string($conn, billing_normalize_billing_type($billing_type_raw));
    }

    $totals = billing_sum_lines($parsed_lines);
    $total_words = gst_tax_report_amount_in_words((float) $totals['grand_total']);

    $invoice_no = '';
    $existing = $edit_id > 0 ? billing_get_invoice($conn, $edit_id) : null;
    if ($existing && !empty($existing['master']['invoice_no'])) {
        $invoice_no = trim((string) $existing['master']['invoice_no']);
        if ($existing['master']['status'] === 'final' && $status === 'draft') {
            return array('status' => 1, 'message' => 'Final invoice cannot be moved back to draft.');
        }
    }
    if ($invoice_no === '' && ($status === 'final' || $status === 'draft')) {
        $invoice_no = billing_next_grouped_invoice_number($conn, $invoice_date, $invoice_series, true);
    }
    $saved_series = billing_invoice_no_series($invoice_no);
    if ($saved_series !== '' && $saved_series !== $invoice_series && strpos(strtoupper($invoice_no), 'HR') !== 0) {
        return array('status' => 1, 'message' => 'This invoice number belongs to the ' . $saved_series . ' series.');
    }
    if ($invoice_no === '' && $status === 'final') {
        return array('status' => 1, 'message' => 'Could not generate invoice number.');
    }
    if ($invoice_no !== '' && billing_invoice_number_exists($conn, $invoice_no, $edit_id)) {
        return array('status' => 1, 'message' => 'Invoice number already exists. Refresh the page and try again.');
    }

    $esc_date = mysqli_real_escape_string($conn, $invoice_date);
    $esc_no = mysqli_real_escape_string($conn, $invoice_no);
    $esc_words = mysqli_real_escape_string($conn, $total_words);

    if ($edit_id > 0) {
        $existing = billing_get_invoice($conn, $edit_id);
        if (!$existing || $existing['master']['status'] === 'cancelled') {
            return array('status' => 1, 'message' => 'Invoice not found.');
        }
        if ($existing['master']['status'] === 'final' && $status === 'draft') {
            return array('status' => 1, 'message' => 'Final invoice cannot be moved back to draft.');
        }
        mysqli_query($conn, "UPDATE billing_invoice_master SET
            invoice_no='$esc_no',
            invoice_date='$esc_date',
            customer_id='$customer_id',
            billing_type='$billing_type',
            invoice_series='$invoice_series',
            status='$status',
            total_freight='{$totals['total_freight']}',
            total_other='{$totals['total_other']}',
            taxable_value='{$totals['taxable_value']}',
            cgst_amount='{$totals['cgst_amount']}',
            sgst_amount='{$totals['sgst_amount']}',
            igst_amount='{$totals['igst_amount']}',
            cess_amount='{$totals['cess_amount']}',
            gst_amount='{$totals['gst_amount']}',
            grand_total='{$totals['grand_total']}',
            total_words='$esc_words',
            updated_at='$now',
            updated_by='$user_id'
            WHERE billing_invoice_id='$edit_id'");
        mysqli_query($conn, "DELETE FROM billing_invoice_details WHERE billing_invoice_id='$edit_id'");
        $billing_invoice_id = $edit_id;
    } else {
        mysqli_query($conn, "INSERT INTO billing_invoice_master
            (invoice_no, invoice_date, customer_id, billing_type, invoice_series, status,
             total_freight, total_other, taxable_value, cgst_amount, sgst_amount, igst_amount, cess_amount, gst_amount, grand_total, total_words, created_at, created_by, updated_at, updated_by)
            VALUES
            ('$esc_no','$esc_date','$customer_id','$billing_type','$invoice_series','$status',
             '{$totals['total_freight']}','{$totals['total_other']}','{$totals['taxable_value']}',
             '{$totals['cgst_amount']}','{$totals['sgst_amount']}','{$totals['igst_amount']}','{$totals['cess_amount']}','{$totals['gst_amount']}','{$totals['grand_total']}','$esc_words','$now','$user_id','$now','$user_id')");
        $billing_invoice_id = (int) mysqli_insert_id($conn);
    }

    foreach ($parsed_lines as $line) {
        $esc_tbl = mysqli_real_escape_string($conn, $line['trans_table']);
        $esc_grn = mysqli_real_escape_string($conn, $line['grn_no']);
        $esc_gdate = mysqli_real_escape_string($conn, $line['grn_date']);
        $esc_bt = mysqli_real_escape_string($conn, $line['billing_type']);
        mysqli_query($conn, "INSERT INTO billing_invoice_details
            (billing_invoice_id, trans_table, transaction_id, grn_no, grn_date, consigner_id, consignee_id,
             packages, weight, freight_amount, other_charges, taxable_value, cgst_amount, sgst_amount, igst_amount,
             cess_amount, gst_amount, total_amount, billing_type, invoiced_amount, created_at)
            VALUES
            ('$billing_invoice_id','$esc_tbl','{$line['transaction_id']}','$esc_grn','$esc_gdate',
             '{$line['consigner_id']}','{$line['consignee_id']}','{$line['packages']}','{$line['weight']}',
             '{$line['freight_amount']}','{$line['other_charges']}','{$line['taxable_value']}',
             '{$line['cgst_amount']}','{$line['sgst_amount']}','{$line['igst_amount']}','{$line['cess_amount']}',
             '{$line['gst_amount']}','{$line['total_amount']}','$esc_bt','{$line['invoiced_amount']}','$now')");
    }

    return array(
        'status' => 0,
        'message' => $status === 'final' ? 'Invoice generated successfully.' : 'Draft saved successfully.',
        'billing_invoice_id' => $billing_invoice_id,
        'invoice_no' => $invoice_no,
        'invoice_status' => $status,
    );
}

function billing_invoice_is_active(array $master)
{
    if (($master['status'] ?? '') === 'cancelled') {
        return false;
    }
    return (int) ($master['is_active'] ?? 1) === 1;
}

function billing_set_invoice_active($conn, $billing_invoice_id, $is_active, $user_id)
{
    $billing_invoice_id = (int) $billing_invoice_id;
    $user_id = (int) $user_id;
    $is_active = ((int) $is_active) === 1 ? 1 : 0;
    if ($billing_invoice_id <= 0) {
        return array('status' => 1, 'message' => 'Invalid invoice.');
    }
    $inv = billing_get_invoice($conn, $billing_invoice_id);
    if (!$inv) {
        return array('status' => 1, 'message' => 'Invoice not found.');
    }
    $st = $inv['master']['status'] ?? '';
    if ($st === 'cancelled') {
        return array('status' => 1, 'message' => 'This invoice cannot be activated or deactivated.');
    }
    if ($st !== 'final' && $st !== 'draft') {
        return array('status' => 1, 'message' => 'This invoice cannot be updated.');
    }
    $now = date('Y-m-d H:i:s');
    $ok = mysqli_query($conn, "UPDATE billing_invoice_master SET
        is_active='$is_active',
        updated_at='$now',
        updated_by='$user_id'
        WHERE billing_invoice_id='$billing_invoice_id'
        AND status IN ('draft','final')");
    if (!$ok || mysqli_affected_rows($conn) < 1) {
        return array('status' => 1, 'message' => 'Could not update invoice status.');
    }
    return array(
        'status' => 0,
        'message' => $is_active ? 'Invoice activated.' : 'Invoice deactivated.',
        'billing_invoice_id' => $billing_invoice_id,
        'is_active' => $is_active,
    );
}

function billing_cancel_invoice($conn, $billing_invoice_id, $reason, $remarks, $user_id)
{
    $billing_invoice_id = (int) $billing_invoice_id;
    $user_id = (int) $user_id;
    $reason = trim((string) $reason);
    $remarks = trim((string) $remarks);
    if ($billing_invoice_id <= 0) {
        return array('status' => 1, 'message' => 'Invalid invoice.');
    }
    if ($reason === '') {
        return array('status' => 1, 'message' => 'Please select a cancellation reason.');
    }
    if ($reason === 'Other' && $remarks === '') {
        return array('status' => 1, 'message' => 'Please enter details for reason Other.');
    }
    $inv = billing_get_invoice($conn, $billing_invoice_id);
    if (!$inv) {
        return array('status' => 1, 'message' => 'Invoice not found.');
    }
    $st = $inv['master']['status'] ?? '';
    if ($st === 'cancelled') {
        return array('status' => 1, 'message' => 'This invoice is already cancelled.');
    }
    if ($st !== 'final' && $st !== 'draft') {
        return array('status' => 1, 'message' => 'This invoice cannot be cancelled.');
    }
    $now = date('Y-m-d H:i:s');
    $esc_reason = mysqli_real_escape_string($conn, $reason);
    $esc_remarks = mysqli_real_escape_string($conn, $remarks);
    $ok = mysqli_query($conn, "UPDATE billing_invoice_master SET
        status='cancelled',
        is_active=0,
        cancel_reason='$esc_reason',
        cancel_remarks='$esc_remarks',
        cancelled_at='$now',
        cancelled_by='$user_id',
        updated_at='$now',
        updated_by='$user_id'
        WHERE billing_invoice_id='$billing_invoice_id'
        AND status IN ('draft','final')");
    if (!$ok || mysqli_affected_rows($conn) < 1) {
        return array('status' => 1, 'message' => 'Could not cancel invoice.');
    }
    return array(
        'status' => 0,
        'message' => 'Invoice cancelled.',
        'billing_invoice_id' => $billing_invoice_id,
    );
}
