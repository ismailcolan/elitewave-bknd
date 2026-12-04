<?php
/**
 * Fix stored inter→intra (TN Bill To) on bookings, then sync final tax invoices (DB only; no PDF regen).
 *
 *   php web/tools/gst_fix_intra_mismatch.php              # dry-run
 *   php web/tools/gst_fix_intra_mismatch.php --apply      # write DB
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');
mysqli_report(MYSQLI_REPORT_OFF);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(1);
}

$apply = in_array('--apply', $argv ?? array(), true);

require dirname(__DIR__) . '/include/connect.php';
require dirname(__DIR__) . '/include/function.php';
require dirname(__DIR__) . '/include/gst_tax_functions.php';
require dirname(__DIR__) . '/include/billing_functions.php';

ensure_billing_tables($conn);

$company_state = gst_tax_supplier_state_id($conn);
$tables = array();
$q = mysqli_query($conn, 'SHOW TABLES LIKE "transaction_%_%"');
while ($q && ($r = mysqli_fetch_array($q))) {
    $t = (string) $r[0];
    if (preg_match('/^transaction_[1-4]_\d{4}$/', $t)) {
        $tables[] = $t;
    }
}

$candidates = array();
$skipped = array();

foreach ($tables as $t) {
    $gq = mysqli_query($conn, "SELECT * FROM `$t` WHERE COALESCE(booking_status,'') <> '1'");
    if (!$gq) {
        continue;
    }
    while ($row = mysqli_fetch_assoc($gq)) {
        $grn = trim((string) ($row['grn_no'] ?? ''));
        if ($grn === '') {
            continue;
        }
        $fix = gst_tax_intra_fixup_breakup_for_row($conn, $row, $company_state);
        if ($fix === null) {
            continue;
        }
        if (!empty($fix['error'])) {
            $skipped[] = array('grn' => $grn, 'table' => $t, 'reason' => $fix['error'], 'detail' => $fix);
            continue;
        }
        $candidates[] = array(
            'table' => $t,
            'transaction_id' => (int) ($row['transaction_id'] ?? 0),
            'grn' => $grn,
            'breakup' => $fix,
            'old_total' => (float) ($row['total'] ?? 0),
            'paid' => (float) ($row['paid_amount'] ?? 0),
        );
    }
}

echo ($apply ? 'APPLY' : 'DRY-RUN') . ": intra GST fix for TN Bill To (inter→intra)\n";
echo 'Candidates: ' . count($candidates) . ', skipped validation: ' . count($skipped) . "\n";

if (count($skipped)) {
    echo "\nSkipped (no change):\n";
    foreach ($skipped as $s) {
        echo $s['grn'] . "\t" . $s['reason'] . "\n";
    }
}

if (!$apply) {
    echo "\nBooking preview (first 15):\n";
    echo "GCN\tTable\tIGST→CGST\tIGST→SGST\n";
    $n = 0;
    foreach ($candidates as $c) {
        $b = $c['breakup'];
        echo $c['grn'] . "\t" . $c['table'] . "\t" . $b['cgst_amount'] . "\t" . $b['sgst_amount'] . "\n";
        if (++$n >= 15) {
            break;
        }
    }
    echo "\nRe-run with --apply to update bookings + sync invoices.\n";
    exit(0);
}

mysqli_autocommit($conn, false);
$ok_bookings = 0;
$invoice_ids = array();

try {
    foreach ($candidates as $c) {
        $t = preg_replace('/[^a-zA-Z0-9_]/', '', $c['table']);
        $tid = (int) $c['transaction_id'];
        $b = $c['breakup'];
        if ($t === '' || $tid <= 0) {
            throw new RuntimeException('Invalid row ' . $c['grn']);
        }

        $has_bill_state = false;
        $cq = mysqli_query($conn, "SHOW COLUMNS FROM `$t` LIKE 'bill_to_state_id'");
        if ($cq && mysqli_num_rows($cq) > 0) {
            $has_bill_state = true;
        }

        $gst_type = mysqli_real_escape_string($conn, 'intra');
        $gst_tax_code = mysqli_real_escape_string($conn, $b['gst_tax_code'] ?? '');
        $gst_tax_id = (int) ($b['gst_tax_id'] ?? 0);
        $total = (float) ($b['grand_total'] ?? 0);
        $paid = (float) ($c['paid'] ?? 0);
        $balance = $total - $paid;
        $words = mysqli_real_escape_string($conn, gst_tax_report_amount_in_words($total));

        $set_bill = $has_bill_state ? ", bill_to_state_id='" . (int) ($b['bill_to_state_id'] ?? 0) . "'" : '';

        $sql = "UPDATE `$t` SET
            gst_type='$gst_type',
            gst_tax_id='$gst_tax_id',
            gst_tax_code='$gst_tax_code',
            gst_rate='" . (float) ($b['gst_rate'] ?? 0) . "',
            cgst_rate='" . (float) ($b['cgst_rate'] ?? 0) . "',
            sgst_rate='" . (float) ($b['sgst_rate'] ?? 0) . "',
            igst_rate='0',
            cess_rate='" . (float) ($b['cess_rate'] ?? 0) . "',
            cgst_amount='" . (float) ($b['cgst_amount'] ?? 0) . "',
            sgst_amount='" . (float) ($b['sgst_amount'] ?? 0) . "',
            igst_amount='0',
            cess_amount='" . (float) ($b['cess_amount'] ?? 0) . "',
            gst_amount='" . (float) ($b['gst_amount'] ?? 0) . "',
            taxable_value='" . (float) ($b['taxable_value'] ?? 0) . "',
            total='$total',
            balance='$balance',
            total_words='$words'
            $set_bill
            WHERE transaction_id='$tid'";

        if (!mysqli_query($conn, $sql)) {
            throw new RuntimeException('Booking update failed ' . $c['grn'] . ': ' . mysqli_error($conn));
        }
        ++$ok_bookings;

        $esc_t = mysqli_real_escape_string($conn, $t);
        $iq = mysqli_query($conn, "SELECT DISTINCT d.billing_invoice_id
            FROM billing_invoice_details d
            INNER JOIN billing_invoice_master m ON m.billing_invoice_id = d.billing_invoice_id
            WHERE d.trans_table='$esc_t' AND d.transaction_id='$tid'
            AND m.status='final' AND COALESCE(m.is_active,1)=1");
        if ($iq) {
            while ($ir = mysqli_fetch_assoc($iq)) {
                $invoice_ids[(int) $ir['billing_invoice_id']] = true;
            }
        }
    }

    $synced = 0;
    $sync_failed = array();
    foreach (array_keys($invoice_ids) as $billing_invoice_id) {
        if (billing_invoice_sync_gst_from_rules($conn, $billing_invoice_id, 0)) {
            ++$synced;
            continue;
        }
        if (billing_invoice_sync_gst_from_booking_stored($conn, $billing_invoice_id, 0)) {
            ++$synced;
        } else {
            $sync_failed[] = $billing_invoice_id;
        }
    }

    mysqli_commit($conn);
    echo "Updated bookings: $ok_bookings\n";
    echo 'Final invoices synced (GST columns): ' . $synced . ' of ' . count($invoice_ids) . "\n";
    if (count($sync_failed)) {
        echo 'Invoices unchanged after sync (already matched rules/booking): ' . implode(',', $sync_failed) . "\n";
    }
} catch (Throwable $e) {
    mysqli_rollback($conn);
    fwrite(STDERR, 'ROLLBACK: ' . $e->getMessage() . "\n");
    exit(1);
} finally {
    mysqli_autocommit($conn, true);
}