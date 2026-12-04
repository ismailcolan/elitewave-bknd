<?php
require_once dirname(__DIR__, 3) . '/include/connect.php';
require_once EW_WEB_ROOT . '/include/function.php';
require_once EW_WEB_ROOT . '/include/billing_functions.php';
require_once EW_WEB_ROOT . '/include/tax_invoice_pdf_builder.php';
require_once EW_WEB_ROOT . '/include/ew_pdf_browser_view.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    die('Invalid invoice.');
}

$sync_user = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
if (billing_invoice_sync_gst_from_rules($conn, $id, $sync_user)) {
    if (function_exists('tax_invoice_save_pdf')) {
        tax_invoice_save_pdf($conn, $id);
    }
}

$data = billing_get_invoice($conn, $id);
$inv_status = $data['master']['status'] ?? '';
if (!$data || ($inv_status !== 'final' && $inv_status !== 'cancelled')) {
    die('Invoice not available.');
}

ew_pdf_maybe_browser_shell('Tax Invoice — ' . ($data['master']['invoice_no'] ?? ''));

require_once dirname(__DIR__, 3) . '/vendor/autoload.php';

$html = tax_invoice_build_pdf_html($conn, $id);
if ($html === '') {
    die('Could not build invoice PDF.');
}

$mpdf = new \Mpdf\Mpdf(array(
    'mode' => 'utf-8',
    'format' => 'A4',
    'default_font' => 'freesans',
    'margin_left' => 5,
    'margin_right' => 5,
    'margin_top' => 5,
    'margin_bottom' => 5,
));
$mpdf->SetTitle('Tax Invoice - ' . $data['master']['invoice_no']);
$mpdf->SetAuthor('EliteWave360 Logistics');
if ($inv_status === 'cancelled') {
    $wm = dirname(__DIR__, 3) . '/images/pdf/cancel2.png';
    if (is_file($wm)) {
        $mpdf->SetWatermarkImage($wm, 0.35, '', array(60, 110));
        $mpdf->showWatermarkImage = true;
    }
}
$mpdf->WriteHTML($html);
$filename = 'Tax_Invoice_' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', $data['master']['invoice_no']) . '.pdf';
$download = isset($_GET['download']) && $_GET['download'] === '1';
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
$mpdf->Output($filename, $download ? 'D' : 'I');
