<?php

require_once __DIR__ . '/../PhpSpreadsheet/vendor/autoload.php';
require_once __DIR__ . '/vehicle_type_helpers.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * @return array<int, string>
 */
function ew_vehicle_type_master_export_headers()
{
    return array(
        'S.No',
        'Code',
        'Type Name',
        'Vehicle Category',
        'Dimensions',
        'Body Type',
        'Capacity',
        'Volume Capacity',
        'No. of Axles',
        'No. of Wheels',
        'Description',
        'Status',
        'Geo Scope',
        'Created At',
        'Updated At',
    );
}

/**
 * @return array{count:int,path:string}
 */
function ew_vehicle_type_master_export_xlsx($conn, $savePath = null)
{
    ew_vehicle_type_ensure_schema($conn);
    $rows = ew_vehicle_type_list($conn, false);

    $headers = ew_vehicle_type_master_export_headers();
    $sheet = new Spreadsheet();
    $ws = $sheet->getActiveSheet();
    $ws->setTitle('Vehicle Type Master');

    foreach ($headers as $i => $h) {
        $ws->setCellValueByColumnAndRow($i + 1, 1, $h);
    }

    $rowNum = 2;
    $sno = 1;
    foreach ($rows as $row) {
        $statusLabel = ((int) ($row['status'] ?? 0) === 0) ? 'Active' : 'Inactive';
        $vol = $row['volume_capacity'] ?? '';
        if ($vol !== '' && $vol !== null) {
            $vu = trim((string) ($row['volume_uom'] ?? 'CBM'));
            $vol = rtrim(rtrim(number_format((float) $vol, 3, '.', ''), '0'), '.') . ($vu !== '' ? ' ' . $vu : '');
        }

        $values = array(
            $sno,
            $row['type_code'] ?? '',
            $row['type_name'] ?? '',
            $row['vehicle_category'] ?? '',
            ew_vehicle_type_format_dimensions_compact($row),
            ew_vehicle_type_body_label($row['body_type'] ?? ''),
            ew_vehicle_type_format_capacity($row),
            $vol,
            $row['num_axles'] ?? '',
            $row['num_wheels'] ?? '',
            $row['description'] ?? '',
            $statusLabel,
            $row['geo_scope'] ?? '',
            $row['created_at'] ?? '',
            $row['updated_at'] ?? '',
        );
        foreach ($values as $col => $val) {
            $ws->setCellValueByColumnAndRow($col + 1, $rowNum, $val);
        }
        $rowNum++;
        $sno++;
    }

    $count = $rowNum - 2;
    $writer = new Xlsx($sheet);

    if ($savePath !== null) {
        $writer->save($savePath);
        return array('count' => $count, 'path' => $savePath);
    }

    $tmp = tempnam(sys_get_temp_dir(), 'ew_vt_xlsx_');
    if ($tmp === false) {
        throw new RuntimeException('Could not create temp file.');
    }
    $writer->save($tmp);
    return array('count' => $count, 'path' => $tmp);
}

function ew_vehicle_type_master_export_filename()
{
    return 'vehicle_type_master_' . date('Y-m-d_His') . '.xlsx';
}