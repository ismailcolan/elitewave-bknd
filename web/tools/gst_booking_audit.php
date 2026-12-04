<?php
/**
 * CLI: audit booking gst_type vs Bill To place of supply vs company supplier state.
 * Usage: php web/tools/gst_booking_audit.php
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');
mysqli_report(MYSQLI_REPORT_OFF);

require dirname(__DIR__) . '/include/connect.php';
require dirname(__DIR__) . '/include/gst_tax_functions.php';

function gst_audit_table_has_column(mysqli $conn, string $table, string $column): bool
{
    $column = mysqli_real_escape_string($conn, $column);
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $q = mysqli_query($conn, "SHOW COLUMNS FROM `$table` LIKE '$column'");

    return (bool) ($q && mysqli_num_rows($q) > 0);
}

$supplier = gst_tax_supplier_state_id($conn);
$tables = [];
$q = mysqli_query($conn, 'SHOW TABLES LIKE "transaction_%_%"');
while ($q && ($r = mysqli_fetch_array($q))) {
    $t = (string) $r[0];
    if (preg_match('/^transaction_[1-4]_\d{4}$/', $t)) {
        $tables[] = $t;
    }
}

$ok = [];
$wrong = [];
$skipped = [];
$no_gst = [];
$sql_fail = [];

foreach ($tables as $t) {
    if (!gst_audit_table_has_column($conn, $t, 'gst_type')) {
        continue;
    }

    $billToExpr = gst_audit_table_has_column($conn, $t, 'bill_to_branch_id')
        ? 'bill_to_branch_id'
        : '0 AS bill_to_branch_id';
    $consignorBranchExpr = gst_audit_table_has_column($conn, $t, 'consignor_branch_id')
        ? 'consignor_branch_id'
        : '0 AS consignor_branch_id';
    $consigneeBranchExpr = gst_audit_table_has_column($conn, $t, 'consignee_branch_id')
        ? 'consignee_branch_id'
        : '0 AS consignee_branch_id';

    $sql = "SELECT transaction_id, grn_no, grn_date, mode_of_consignment,
        consigner, consignee, $consignorBranchExpr, $consigneeBranchExpr, $billToExpr,
        gst_type, state, con_state, origin, destination, gst_no, con_gst_no,
        taxable_value, gst_amount, cgst_amount, sgst_amount, igst_amount
        FROM `$t` WHERE COALESCE(booking_status,'') <> '1'";

    $gq = mysqli_query($conn, $sql);
    if (!$gq) {
        $sql_fail[] = ['table' => $t, 'error' => mysqli_error($conn)];
        continue;
    }

    while ($row = mysqli_fetch_assoc($gq)) {
        $grn = trim((string) ($row['grn_no'] ?? ''));
        if ($grn === '') {
            continue;
        }
        $stored = strtolower(trim((string) ($row['gst_type'] ?? '')));
        if ($stored === '') {
            $stored = '(empty)';
        }
        $taxable = (float) ($row['taxable_value'] ?? 0);
        if ($taxable <= 0 && (float) ($row['gst_amount'] ?? 0) <= 0) {
            $no_gst[] = $grn;
            continue;
        }
        $post = [
            'consignor' => (int) $row['consigner'],
            'consignee' => (int) $row['consignee'],
            'mode_of_consignment' => (int) $row['mode_of_consignment'],
            'bill_to_branch' => (int) ($row['bill_to_branch_id'] ?? 0),
            'consignor_branch' => (int) ($row['consignor_branch_id'] ?? 0),
            'consignee_branch' => (int) ($row['consignee_branch_id'] ?? 0),
            'gst_no' => $row['gst_no'] ?? '',
            'con_gst' => $row['con_gst_no'] ?? '',
            'state' => (int) ($row['state'] ?? 0),
            'con_state' => (int) ($row['con_state'] ?? 0),
            'origin' => (int) ($row['origin'] ?? 0),
            'destination' => (int) ($row['destination'] ?? 0),
        ];
        $bid = gst_tax_booking_billed_customer_id($post);
        $br = gst_tax_booking_row_from_post($post);
        $br['con_state'] = (int) ($row['con_state'] ?? 0);
        $ctx = gst_tax_invoice_place_of_supply_context($conn, $bid, $br);
        $expected = strtolower(trim((string) ($ctx['gst_type'] ?? '')));
        if ($expected === '') {
            if (in_array($stored, ['exempt', 'non_gst'], true)) {
                $ok[] = $grn;
                continue;
            }
            $skipped[] = ['grn' => $grn, 'stored' => $stored];
            continue;
        }
        if ($stored === $expected) {
            $ok[] = $grn;
        } else {
            $wrong[] = [
                'grn' => $grn,
                'date' => $row['grn_date'] ?? '',
                'stored' => $stored,
                'expected' => $expected,
                'mode' => (int) $row['mode_of_consignment'],
                'pos' => (int) ($ctx['pos_state_id'] ?? 0),
                'supplier' => (int) ($ctx['supplier_state_id'] ?? 0),
                'igst' => (float) ($row['igst_amount'] ?? 0),
                'cgst' => (float) ($row['cgst_amount'] ?? 0),
                'sgst' => (float) ($row['sgst_amount'] ?? 0),
            ];
        }
    }
}

sort($ok);
usort($wrong, static function ($a, $b) {
    return strcmp((string) $a['grn'], (string) $b['grn']);
});

echo "GST booking audit (Bill To GSTIN vs company state)\n";
echo "Company supplier state_id: $supplier (Tamil Nadu)\n";
echo str_repeat('-', 60) . "\n";
echo 'Bookings with correct GST type (intra/inter): ' . count($ok) . "\n";
echo 'Bookings with WRONG stored gst_type: ' . count($wrong) . "\n";
echo 'Skipped (could not determine expected type): ' . count($skipped) . "\n";
echo 'No taxable value / no GST amount: ' . count($no_gst) . "\n";
if (count($sql_fail)) {
    echo 'Tables skipped (SQL error): ' . count($sql_fail) . "\n";
}
echo str_repeat('-', 60) . "\n\n";

echo "=== WRONG / MISMATCHED GCNs (stored ≠ expected) ===\n";
echo "GCN\tDate\tStored\tShould be\tMode\tSup\tPOS\tCGST\tSGST\tIGST\n";
foreach ($wrong as $w) {
    echo $w['grn'] . "\t" . $w['date'] . "\t" . $w['stored'] . "\t" . $w['expected'] . "\t" . $w['mode'];
    echo "\t" . $w['supplier'] . "\t" . $w['pos'] . "\t" . number_format($w['cgst'], 2);
    echo "\t" . number_format($w['sgst'], 2) . "\t" . number_format($w['igst'], 2) . "\n";
}

if (count($skipped)) {
    echo "\n=== SKIPPED GCNs (missing Bill To state/GSTIN) ===\n";
    foreach ($skipped as $s) {
        echo $s['grn'] . "\tstored=" . $s['stored'] . "\n";
    }
}

echo "\n=== CORRECT GCN NUMBERS (" . count($ok) . ") ===\n";
foreach ($ok as $g) {
    echo $g . "\n";
}