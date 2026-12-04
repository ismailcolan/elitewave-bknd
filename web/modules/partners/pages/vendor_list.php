<?php
require_once dirname(__DIR__, 3) . '/include/connect.php';
require_once EW_WEB_ROOT . '/include/function.php';
require_once EW_WEB_ROOT . '/include/vendor_master_helpers.php';
require_once EW_WEB_ROOT . '/include/ew_master_usage_helpers.php';

ew_vendor_ensure_table($conn);

$data = array();
$query = 'SELECT * FROM vendor_master ORDER BY vendor_code_id ASC, vendor_id ASC';
$result = mysqli_query($conn, $query);
if ($result) {
	while ($row1 = mysqli_fetch_array($result)) {
		$data[] = $row1;
	}
}
?>
<!DOCTYPE html>
<html>

<head>
	<?php include EW_WEB_ROOT . '/include/title.php'; ?>
	<?php include EW_WEB_ROOT . '/include/css_js.php'; ?>
	<meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" name="viewport">
	<style>
		.table td.actions .action-buttons {
			width: 100px;
		}

		.dataTable th.sorting:after,
		.dataTable th.sorting_desc:after {
			top: 17px;
			right: 3px;
		}

		.dataTable th.sorting:before,
		.dataTable th.sorting_asc:after {
			top: 10px;
			right: 3px;
		}

		.paging_full_numbers {
			width: 50%;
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
					<div class="ew-page-v2">
						<div class="ew-page-head">
							<div class="ew-page-head-left">
								<h1 class="ew-page-title">Vendor Master</h1>
							</div>
						</div>
						<div class="ew-card ew-erp-list">
							<div class="ew-card-toolbar">
								<h2>Vendor List</h2>
								<div class="ew-toolbar-right">
									<div class="ew-list-toolbar__tools"></div>
									<a href="vendor.php?create=1" class="ew-btn-v2 ew-btn-v2-primary">Create <i class="fa fa-plus"></i></a>
								</div>
							</div>
							<div class="ew-table-wrap widget-content padded clearfix new_dept">
							<table class="table table-bordered table-striped" id="dataTable1">
								<thead>
									<tr>
										<th class="table-title" style="width:5%">S.No</th>
										<th class="table-title" style="width:12%">Vendor Code</th>
										<th class="table-title" style="width:20%">Vendor Name</th>
										<th class="table-title" style="width:15%">Vendor Type</th>
										<th class="table-title" style="width:14%">Contact Person</th>
										<th class="table-title" style="width:14%">GSTIN / UIN</th>
										<th class="table-title" style="width:10%">Status</th>
										<th class="table-title" style="width:11%">Action</th>
									</tr>
								</thead>
								<tbody>
									<?php
									foreach ($data as $row) {
									?>
										<tr>
											<td class="text-center ew-vendor-serial"></td>
											<td><?php echo htmlspecialchars($row['vendor_code']); ?></td>
											<td><?php echo htmlspecialchars($row['vendor_name']); ?></td>
											<td><?php echo htmlspecialchars(ew_vendor_type_label($conn, $row['vendor_type'])); ?></td>
											<td><?php echo htmlspecialchars($row['contact_person']); ?></td>
											<td><?php
												$gst_disp = trim((string) ($row['gstin'] ?? ''));
												echo $gst_disp !== '' ? htmlspecialchars($gst_disp) : '—';
											?></td>
											<td class="ew-vendor-status"><?php echo ((int) $row['status'] === 0) ? 'Active' : 'Inactive'; ?></td>
											<td class="actions center-content">
												<div class="action-buttons">
													<?php echo ew_master_edit_action_html(array(
														'in_use' => false,
														'mode' => 'link',
														'href' => 'vendor.php?key=' . md5($row['vendor_id']),
														'link_class' => 'table-actions btn-edit',
													)); ?>
													<?php if ((int) $row['status'] === 0) { ?>
														<a class="table-actions btn-active" data-status="<?php echo $row['status']; ?>" title="InActive" id="<?php echo $row['vendor_id']; ?>"><i class="fa fa-check"></i></a>
													<?php } else { ?>
														<a class="table-actions btn-active" style="color:red;" data-status="<?php echo $row['status']; ?>" title="Active" id="<?php echo $row['vendor_id']; ?>"><i class="fa fa-times"></i></a>
													<?php } ?>
												</div>
											</td>
										</tr>
									<?php
									}
									?>
								</tbody>
							</table>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php require_once EW_WEB_ROOT . '/include/footer.php'; ?>
	</div>

	<script type="text/javascript">
		function ewRenumberVendorListSerial(oSettings) {
			var start = 0;
			if (oSettings && typeof oSettings._iDisplayStart !== 'undefined') {
				start = oSettings._iDisplayStart;
			}
			$('#dataTable1 tbody tr:visible').each(function(idx) {
				$(this).find('td.ew-vendor-serial').text(start + idx + 1);
			});
		}

		$(document).ready(function() {
			var $vendorTable = $('#dataTable1');
			if ($vendorTable.length && $.fn.dataTable && $.fn.dataTable.fnIsDataTable && $.fn.dataTable.fnIsDataTable($vendorTable[0])) {
				$vendorTable.dataTable().fnDestroy();
			}
			$vendorTable.dataTable({
				sPaginationType: 'full_numbers',
				aaSorting: [[1, 'asc']],
				oSearch: {
					sSearch: '',
					bSmart: false,
					bRegex: false,
					bCaseInsensitive: true
				},
				aoColumnDefs: [{
					bSortable: false,
					aTargets: [0, -1]
				}],
				fnDrawCallback: function(oSettings) {
					ewRenumberVendorListSerial(oSettings);
				}
			});
			ewRenumberVendorListSerial($vendorTable.dataTable().fnSettings());

			$(document).on('click', '.btn-active', function() {
					var $btn = $(this);
					if ($btn.data('busy')) {
						return;
					}
					var status1 = '';
					var msg = '';
					var label = '';
					var status = String($btn.attr('data-status'));
					if (status === '1') {
						status1 = '0';
						msg = 'Activated';
						label = 'Active';
					} else {
						status1 = '1';
						msg = 'In-Activated';
						label = 'Inactive';
					}
					$btn.data('busy', 1);
					$('.form-data-saving').show();
					$.post('save_details.php', {
						form_name: 'inacv_vendor',
						tbl_id: $btn.attr('id'),
						status: status1
					}, function(data) {
						$btn.data('busy', 0);
						$('.form-data-saving').hide();
						if (String(data).trim() == '1') {
							var $row = $btn.closest('tr');
							$row.find('td.ew-vendor-status').text(label);
							$btn.attr('data-status', status1);
							if (status1 === '1') {
								$btn.attr('title', 'Active').css('color', 'red');
								$btn.find('i').attr('class', 'fa fa-times');
							} else {
								$btn.attr('title', 'InActive').css('color', '');
								$btn.find('i').attr('class', 'fa fa-check');
							}
							if ($.fn.dataTable && $.fn.dataTable.fnIsDataTable($vendorTable[0])) {
								var dt = $vendorTable.dataTable();
								var pos = dt.fnGetPosition($row[0]);
								if (pos !== null && typeof pos !== 'undefined') {
									dt.fnUpdate(label, pos, 6, false, false);
								}
							}
							$('#alert-status').text('');
							$('#alert-message').text('Vendor Is ' + msg + '...');
							$('#alert-container').addClass('alert-success').slideDown(800).fadeTo(1000, 500).slideUp(800, function() {
								$('#alert-container').hide();
								$('#alert-container').removeClass('alert-success');
							});
						} else {
							$('#alert-status').text('Alert !!! ');
							$('#alert-message').text('Vendor status update failed');
							$('#alert-container').addClass('alert-danger').slideDown(800).fadeTo(1000, 500).slideUp(800, function() {
								$('#alert-container').hide();
								$('#alert-container').removeClass('alert-danger');
							});
						}
					}).fail(function() {
						$btn.data('busy', 0);
						$('.form-data-saving').hide();
					});
				});
			});
	</script>
</body>

</html>
