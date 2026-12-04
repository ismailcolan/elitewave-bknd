<?php
require_once dirname(__DIR__, 3) . '/include/connect.php';
require_once EW_WEB_ROOT . '/include/function.php';
require_once EW_WEB_ROOT . '/include/gst_tax_functions.php';
require_once EW_WEB_ROOT . '/include/ew_master_usage_helpers.php';

ensure_gst_tax_master_table($conn);

$tax_rows = gst_tax_fetch_list($conn, array(
    'search' => '',
    'status' => 'all',
    'gst_rate' => 'all',
    'deleted' => 'active',
));
$gst_tax_usage = ew_master_usage_map($conn, 'gst_tax', array_column($tax_rows, 'gst_tax_id'));
?>
<!DOCTYPE html>
<html>

<head>
    <?php include EW_WEB_ROOT . '/include/title.php'; ?>
    <?php include EW_WEB_ROOT . '/include/css_js.php'; ?>
    <meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" name="viewport">
    <style>
        .gst_tax_tab {
            width: 100% !important;
            max-width: 100% !important;
        }

        .gst_tax_tab .pct {
            text-align: right;
        }

        .ew-page-v2 .ew-table-wrap table.gst_tax_tab {
            border-left: 1px solid var(--panel-border, #C5D3E0) !important;
            border-right: 1px solid var(--panel-border, #C5D3E0) !important;
            border-bottom: 1px solid var(--panel-border, #C5D3E0) !important;
        }

        .ew-page-v2 .ew-card.ew-erp-list .ew-table-wrap {
            padding: 12px 16px 0;
        }

        #gstTaxTable_wrapper .dataTables_length,
        #gstTaxTable_wrapper .dataTables_filter {
            display: none !important;
        }

        #gstTaxSearchClear {
            margin-left: 8px;
        }
    </style>
</head>

<body class="page-header-fixed bg-1">
    <div class="modal-shiftfix">
        <div class="navbar navbar-fixed-top scroll-hide">
            <?php
            require_once EW_WEB_ROOT . '/include/header.php';
            require_once EW_WEB_ROOT . '/include/menu.php';
            ?>
        </div>

        <div class="container-fluid main-content new_dpt_bottom">
            <div class="row">
                <div class="col-md-12">
                    <div class="ew-page-v2 ew-page-v2--wide-table">
                        <div class="ew-page-head">
                            <div class="ew-page-head-left">
                                <h1 class="ew-page-title">GST Tax Master</h1>
                            </div>
                        </div>
                        <div class="ew-card ew-erp-list">
                            <div class="ew-card-toolbar">
                                <h2>All GST Tax Rates</h2>
                                <div class="ew-toolbar-right">
                                    <div class="ew-list-toolbar__tools">
                                        <div class="ew-search-wrap">
                                            <i class="fa fa-search" aria-hidden="true"></i>
                                            <input type="text" class="ew-search-input form-control" id="gstTaxSearch"
                                                placeholder="Search Tax Code / Tax Name" autocomplete="off">
                                        </div>
                                        <button type="button" class="ew-btn-v2 ew-btn-v2-outline" id="gstTaxSearchClear" style="display:none;">Clear</button>
                                    </div>
                                    <a href="gst_tax_form.php?create=1" class="ew-btn-v2 ew-btn-v2-primary">Create <i class="fa fa-plus"></i></a>
                                </div>
                            </div>
                            <div class="ew-table-wrap widget-content padded clearfix new_dept">
                            <table class="table table-bordered table-striped gst_tax_tab" id="gstTaxTable">
                                <thead>
                                    <tr>
                                        <th class="table-title" style="width:5%">S.No</th>
                                        <th class="table-title" style="width:10%">Tax Code</th>
                                        <th class="table-title" style="width:14%">Tax Name</th>
                                        <th class="table-title pct" style="width:8%">GST %</th>
                                        <th class="table-title pct" style="width:8%">CGST %</th>
                                        <th class="table-title pct" style="width:10%">SGST/UTGST %</th>
                                        <th class="table-title pct" style="width:8%">IGST %</th>
                                        <th class="table-title pct" style="width:7%">Cess %</th>
                                        <th class="table-title pct" style="width:7%">TDS %</th>
                                        <th class="table-title" style="width:7%">Status</th>
                                        <th class="table-title sorting_disabled" style="width:11%">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $i = 1;
                                    if (empty($tax_rows)) {
                                        echo '<tr><td colspan="11" class="text-center">No records found.</td></tr>';
                                    } else {
                                        foreach ($tax_rows as $row) {
                                            $is_deleted = (int) $row['is_deleted'] === 1;
                                            $is_active = (int) $row['status'] === 1;
                                            if ($is_deleted) {
                                                $status_label = 'Deleted';
                                            } elseif ($is_active) {
                                                $status_label = 'Active';
                                            } else {
                                                $status_label = 'Inactive';
                                            }
                                            ?>
                                            <tr>
                                                <td class="text-center"><?php echo $i; ?></td>
                                                <td><?php echo htmlspecialchars($row['tax_code']); ?></td>
                                                <td><?php echo htmlspecialchars($row['tax_name']); ?></td>
                                                <td class="pct"><?php echo gst_tax_format_rate($row['gst_rate']); ?></td>
                                                <td class="pct"><?php echo gst_tax_format_rate($row['cgst_rate']); ?></td>
                                                <td class="pct"><?php echo gst_tax_format_rate($row['sgst_rate']); ?></td>
                                                <td class="pct"><?php echo gst_tax_format_rate($row['igst_rate']); ?></td>
                                                <td class="pct"><?php echo gst_tax_format_rate($row['cess_rate']); ?></td>
                                                <td class="pct"><?php echo gst_tax_format_rate($row['tds_rate'] ?? 0); ?></td>
                                                <td><?php echo $status_label; ?></td>
                                                <td class="actions center-content">
                                                    <div class="action-buttons">
                                                        <?php if (!$is_deleted) { ?>
                                                            <?php echo ew_master_edit_action_html(array(
                                                                'in_use' => !empty($gst_tax_usage[(int) $row['gst_tax_id']]),
                                                                'mode' => 'link',
                                                                'href' => 'gst_tax_form.php?id=' . (int) $row['gst_tax_id'],
                                                                'link_class' => 'table-actions btn-edit',
                                                            )); ?>
                                                            <?php if ($is_active) { ?>
                                                                <a class="table-actions btn-active" style="color:red;" data-status="1" title="Deactivate" id="<?php echo (int) $row['gst_tax_id']; ?>"><i class="fa fa-times"></i></a>
                                                            <?php } else { ?>
                                                                <a class="table-actions btn-active" data-status="0" title="Activate" id="<?php echo (int) $row['gst_tax_id']; ?>"><i class="fa fa-check"></i></a>
                                                            <?php } ?>
                                                            <a title="Delete" href="#myModal" class="table-actions btn-trash" data-toggle="modal" id="<?php echo (int) $row['gst_tax_id']; ?>"><i class="fa fa-trash-o"></i></a>
                                                        <?php } else { ?>
                                                            <a title="Restore" class="table-actions btn-restore" id="<?php echo (int) $row['gst_tax_id']; ?>"><i class="fa fa-undo"></i></a>
                                                        <?php } ?>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php
                                            $i++;
                                        }
                                    }
                                    ?>
                                </tbody>
                            </table>
                            </div>
                            <div class="ew-table-footer gst-tax-table-footer">
                                <div class="ew-table-footer-left ew-dt-footer-left" id="gstTaxFooterLeft"></div>
                                <div class="ew-dt-footer-right ew-pagination" id="gstTaxFooterRight"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php require_once EW_WEB_ROOT . '/include/footer.php'; ?>
        </div>

        <script type="text/javascript">
            $(document).ready(function() {
                var gstTaxTable = null;

                if ($.fn.dataTable) {
                    gstTaxTable = $('#gstTaxTable').dataTable({
                        sPaginationType: 'full_numbers',
                        bFilter: false,
                        bLengthChange: false,
                        sDom: 'rtip',
                        aoColumnDefs: [{
                            bSortable: false,
                            aTargets: [0, -1]
                        }],
                        fnDrawCallback: function() {
                            var $wrapper = $('#gstTaxTable_wrapper');
                            $wrapper.find('.dataTables_info').appendTo('#gstTaxFooterLeft');
                            $wrapper.find('.dataTables_paginate').appendTo('#gstTaxFooterRight');
                        }
                    });
                    var $wrapper = $('#gstTaxTable_wrapper');
                    $wrapper.find('.dataTables_info').appendTo('#gstTaxFooterLeft');
                    $wrapper.find('.dataTables_paginate').appendTo('#gstTaxFooterRight');
                }

                var $gstSearch = $('#gstTaxSearch');
                var $gstClear = $('#gstTaxSearchClear');

                function applyGstSearch() {
                    var term = ($gstSearch.val() || '').toLowerCase().trim();
                    var visibleCount = 0;

                    $('#gstTaxTable tbody tr').each(function() {
                        var $row = $(this);
                        if ($row.find('td[colspan]').length) {
                            $row.hide();
                            return;
                        }
                        var code = $row.find('td').eq(1).text().toLowerCase();
                        var name = $row.find('td').eq(2).text().toLowerCase();
                        var match = !term || code.indexOf(term) !== -1 || name.indexOf(term) !== -1;
                        $row.toggle(match);
                        if (match) {
                            visibleCount++;
                        }
                    });

                    var $emptyRow = $('#gstTaxTable tbody tr.gst-search-empty');
                    if (visibleCount === 0) {
                        if (!$emptyRow.length) {
                            $('#gstTaxTable tbody').append(
                                '<tr class="gst-search-empty"><td colspan="11" class="text-center">No records found.</td></tr>'
                            );
                        }
                    } else {
                        $emptyRow.remove();
                    }

                    $gstClear.toggle(term.length > 0);
                }

                $gstSearch.on('keyup input', applyGstSearch);

                $gstClear.on('click', function() {
                    $gstSearch.val('').focus();
                    applyGstSearch();
                });

                function showAlert(success, message) {
                    ewFormToast(message, success ? 'success' : 'error', 5000);
                }

                $(document).on('click', '.btn-trash', function() {
                    $('.btn-confirm-delete').attr('id', $(this).attr('id'));
                });

                $(document).on('click', '.btn-confirm-delete', function() {
                    $.post('save_details.php', {
                        form_name: 'soft_delete_gst_tax_master',
                        tbl_id: $(this).attr('id')
                    }, function(data) {
                        var result = data;
                        try { result = typeof data === 'string' ? JSON.parse(data) : data; } catch (e) {}
                        if (result && result.status == 1) {
                            showAlert(true, result.message || 'Deleted successfully.');
                            setTimeout(function() { location.reload(); }, 1200);
                        } else {
                            showAlert(false, (result && result.message) ? result.message : 'Delete failed.');
                        }
                    });
                });

                $(document).on('click', '.btn-active', function() {
                    var id = $(this).attr('id');
                    var current = $(this).attr('data-status');
                    var newStatus = current == '1' ? 0 : 1;
                    var msg = newStatus == 1 ? 'Activated' : 'Deactivated';
                    $.post('save_details.php', {
                        form_name: 'toggle_gst_tax_status',
                        tbl_id: id,
                        status: newStatus
                    }, function(data) {
                        var result = data;
                        try { result = typeof data === 'string' ? JSON.parse(data) : data; } catch (e) {}
                        if (result && result.status == 1) {
                            showAlert(true, 'GST Tax ' + msg + ' successfully.');
                            setTimeout(function() { location.reload(); }, 1200);
                        } else {
                            showAlert(false, (result && result.message) ? result.message : 'Status update failed.');
                        }
                    });
                });

                $(document).on('click', '.btn-restore', function() {
                    $.post('save_details.php', {
                        form_name: 'restore_gst_tax_master',
                        tbl_id: $(this).attr('id')
                    }, function(data) {
                        var result = data;
                        try { result = typeof data === 'string' ? JSON.parse(data) : data; } catch (e) {}
                        if (result && result.status == 1) {
                            showAlert(true, result.message || 'Restored successfully.');
                            setTimeout(function() { location.reload(); }, 1200);
                        } else {
                            showAlert(false, (result && result.message) ? result.message : 'Restore failed.');
                        }
                    });
                });
            });

            $(window).load(function() {
                $('.loading-page').hide();
            });
        </script>

        <div class="alert" id="alert-container" style="display:none;">
            <button type="button" class="close" data-dismiss="alert">x</button>
            <strong id="alert-status"></strong>
            <span id="alert-message"></span>
        </div>

        <div class="modal fade popup_close" id="myModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button aria-hidden="true" class="close" data-dismiss="modal" type="button">&times;</button>
                        <h4 class="modal-title" style="color:#fff">Alert!</h4>
                    </div>
                    <div class="modal-body">
                        <h5 text-align="center">Do you want to delete this GST tax record? (Soft delete — can be restored later)</h5>
                        <div class="modal-footer">
                            <button class="btn btn-primary btn-confirm-delete" data-dismiss="modal" type="button" id="">Yes</button>
                            <button class="btn btn-default-outline" data-dismiss="modal" type="button">No</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>
