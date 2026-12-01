<?php

require_once __DIR__ . '/../PhpSpreadsheet/vendor/autoload.php';
require_once __DIR__ . '/ew_geo_scope.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * @param 'train'|'flight' $entity
 * @return array<int, string>
 */
function ew_carrier_master_export_headers($entity)
{
    if ($entity === 'flight') {
        return array(
            'S.No',
            'Flight Name',
            'Flight Number',
            'Journey Hours',
            'Record Status',
            'Geo Scope',
            'Created At',
            'Updated At',
        );
    }

    return array(
        'S.No',
        'Train Name',
        'Train Number',
        'Journey Hours',
        'Record Status',
        'Geo Scope',
        'Created At',
        'Updated At',
    );
}

/**
 * @param 'train'|'flight' $entity
 * @return array{count:int,path:string}
 */
function ew_carrier_master_export_xlsx($conn, $entity, $savePath = null)
{
    $entity = ($entity === 'train') ? 'train' : 'flight';
    ew_geo_scope_ensure_column($conn, $entity);

    $id_col = $entity === 'flight' ? 'flight_id' : 'train_id';
    $name_col = $entity === 'flight' ? 'flight_name' : 'train_name';
    $number_col = $entity === 'flight' ? 'flight_number' : 'train_number';

    $where = '1=1';
    if ($entity === 'flight') {
        $where = ew_geo_scope_where($conn);
    }

    $sql = "SELECT `$name_col`, `$number_col`, journey_hours, status, geo_scope, created_at, updated_at "
        . "FROM `$entity` WHERE $where ORDER BY `$name_col` ASC, `$number_col` ASC";

    $res = mysqli_query($conn, $sql);
    if (!$res) {
        throw new RuntimeException(mysqli_error($conn));
    }

    $headers = ew_carrier_master_export_headers($entity);
    $sheet = new Spreadsheet();
    $ws = $sheet->getActiveSheet();
    $ws->setTitle($entity === 'flight' ? 'Flight Master' : 'Train Master');

    foreach ($headers as $i => $h) {
        $ws->setCellValueByColumnAndRow($i + 1, 1, $h);
    }

    $rowNum = 2;
    $sno = 1;
    while ($row = mysqli_fetch_assoc($res)) {
        $recordStatus = ((int) ($row['status'] ?? 0) === 0) ? 'Active' : 'Inactive';
        $values = array(
            $sno,
            $row[$name_col] ?? '',
            $row[$number_col] ?? '',
            $row['journey_hours'] ?? '',
            $recordStatus,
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

    $tmp = tempnam(sys_get_temp_dir(), 'ew_' . $entity . '_xlsx_');
    if ($tmp === false) {
        throw new RuntimeException('Could not create temp file.');
    }
    $writer->save($tmp);
    return array('count' => $count, 'path' => $tmp);
}

function ew_train_master_export_filename()
{
    return 'train_master_' . date('Y-m-d_His') . '.xlsx';
}

function ew_flight_master_export_filename($scope = 'domestic')
{
    $scope = preg_replace('/[^a-z]/', '', strtolower((string) $scope));
    if ($scope === '') {
        $scope = 'domestic';
    }
    return 'flight_master_' . $scope . '_' . date('Y-m-d_His') . '.xlsx';
}