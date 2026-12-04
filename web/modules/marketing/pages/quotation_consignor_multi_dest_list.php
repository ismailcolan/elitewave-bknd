<?php
require_once EW_WEB_ROOT . '/include/ew_quotation_module_flag.php';
ew_quotation_module_deny_web();
require_once dirname(__DIR__, 3) . '/include/connect.php';
require_once EW_WEB_ROOT . '/include/function.php';
require_once EW_WEB_ROOT . '/include/quotation_functions.php';

ensure_rate_quotation_tables($conn);
$tab = quotation_list_tab();
$rows = quotation_list_rows($conn, $tab, 'consignor_multi_dest');
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<?php include EW_WEB_ROOT . '/include/title.php'; ?>
	<title>Multi-destination Quotation/Proforma Invoice — Elite Wave 360</title>
	<?php include EW_WEB_ROOT . '/include/css_js.php'; ?>
	<meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" name="viewport">
	<style>
		.ew-status-chip { font-size: 11px; font-weight: 600; padding: 3px 8px; border-radius: 999px; background: var(--ewd-surface, #e2e8f0); color: var(--ewd-link, #334155); }
		.ew-status-chip.pending_approval, .ew-status-chip.sent, .ew-status-chip.approved { background: var(--ewd-warning-soft, #fef3c7); color: var(--ewd-warning, #92400e); }
		.ew-status-chip.customer_confirmed, .ew-status-chip.converted { background: var(--ewd-success-soft, #dcfce7); color: var(--ewd-success, #166534); }
		.ew-status-chip.rejected { background: var(--ewd-danger-soft, #fee2e2); color: var(--ewd-danger, #991b1b); }
		<?php echo quotation_list_tab_css(); ?>
		#quotation_cmd_list_table .col-destinations { max-width: 280px; }
		#quotation_cmd_list_table .col-destinations .dest-summary {
			display: block;
			overflow: hidden;
			text-overflow: ellipsis;
			white-space: nowrap;
			font-size: 13px;
			color: var(--ew-text-secondary, var(--ewd-text2, #475569));
		}
	</style>
</head>
<body class="page-header-fixed bg-1">
<div class="modal-shiftfix">
	<div class="navbar navbar-fixed-top scroll-hide">
		<?php require_once EW_WEB_ROOT . '/include/header.php'; require_once EW_WEB_ROOT . '/include/menu.php'; ?>
	</div>
	<div class="container-fluid main-content new_dpt_bottom">
		<div class="row">
			<div class="col-md-12">
				<div class="ew-page-v2 ew-page-v2--wide-table">
					<div class="ew-page-head">
						<div class="ew-page-head-left"><h1 class="ew-page-title">Quotation/Proforma Invoice</h1></div>
					</div>
					<div class="ew-card ew-erp-list">
						<?php echo quotation_list_tabs_html('quotation_consignor_multi_dest_list.php', $tab); ?>
						<div class="ew-card-toolbar">
							<h2>Quotation list</h2>
							<div class="ew-toolbar-right">
								<a href="quotation_consignor_multi_dest.php?create=1" class="ew-btn-v2 ew-btn-v2-primary">Create <i class="fa fa-plus"></i></a>
							</div>
						</div>
						<div class="ew-table-wrap widget-content padded clearfix">
							<table class="table table-bordered table-striped" id="quotation_cmd_list_table">
								<thead>
									<tr>
										<th class="text-center" style="width:4%">S.No</th>
										<th style="width:12%">Quote No</th>
										<th style="width:9%">Date</th>
										<th style="width:18%">Consignor</th>
										<th class="col-destinations">Destinations</th>
										<th style="width:11%">Status</th>
										<th class="text-center sorting_disabled" style="width:10%">Action</th>
									</tr>
								</thead>
								<tbody>
									<?php
									$i = 1;
									foreach ($rows as $r) {
										$st = $r['status'];
										$dest = quotation_consignor_multi_dest_destinations_summary($conn, (int) $r['quotation_id']);
										?>
										<tr>
											<td class="text-center"><?php echo $i++; ?></td>
											<td><?php echo htmlspecialchars($r['quote_no']); ?></td>
											<td><?php echo htmlspecialchars($r['quote_date']); ?></td>
											<td><?php echo htmlspecialchars($r['party_display'] ?? ''); ?></td>
											<td class="col-destinations">
												<span class="dest-summary"<?php echo $dest['title'] !== '' ? ' title="' . htmlspecialchars($dest['title'], ENT_QUOTES, 'UTF-8') . '"' : ''; ?>><?php echo htmlspecialchars($dest['label']); ?></span>
											</td>
											<td><?php echo quotation_list_status_chip_html($st, $tab); ?></td>
											<td class="actions center-content">
												<div class="action-buttons">
													<a title="Edit / View" class="table-actions" href="quotation_consignor_multi_dest.php?id=<?php echo (int) $r['quotation_id']; ?>"><i class="fa fa-pencil"></i></a>
													<?php if (in_array($st, array('approved', 'sent', 'customer_confirmed', 'converted'), true)) { ?>
														<a title="PDF" class="table-actions act-dl" target="_blank" href="quotation_pdf.php?id=<?php echo (int) $r['quotation_id']; ?>"><i class="fa fa-file"></i></a>
													<?php } ?>
													<?php echo quotation_list_approve_action_html($r); ?>
													<?php if (in_array($st, array('draft', 'rejected', 'cancelled'), true)) { ?>
														<a title="Delete" href="javascript:void(0);" class="table-actions btn-delete-quotation" data-id="<?php echo (int) $r['quotation_id']; ?>"><i class="fa fa-trash-o"></i></a>
													<?php } ?>
												</div>
											</td>
										</tr>
									<?php } ?>
								</tbody>
							</table>
						</div>
						<div class="ew-table-footer">
							<div class="ew-table-footer-left ew-dt-footer-left"></div>
							<div class="ew-dt-footer-right ew-pagination"></div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php require_once EW_WEB_ROOT . '/include/footer.php'; ?>
	</div>
</div>
<?php echo quotation_customer_approve_modal_html(); ?>
<?php echo quotation_customer_approve_script('quotation_consignor_multi_dest_list.php?tab=approved'); ?>
<script>
$(function() {
	$('#quotation_cmd_list_table').DataTable({
		order: [[1, 'desc']],
		columnDefs: [
			{ orderable: false, targets: [0, 7] }
		],
		language: {
			emptyTable: 'No quotations yet. Use Create to add a consignor multi-destination quote.',
			zeroRecords: 'No quotations match your search.'
		}
	});
	if (typeof window.applyEwListLayout === 'function') {
		window.applyEwListLayout();
	}
	$(document).on('click', '.btn-delete-quotation', function() {
		var id = $(this).data('id');
		if (!id) return;
		window.ewConfirmDelete({
			id: String(id),
			title: 'Delete quotation',
			message: 'Delete this draft quotation?',
			onConfirm: function(delId) {
				$.post('save_details.php', { form_name: 'delete_rate_quotation', quotation_id: delId }, function(data) {
					if ($.trim(data) === '1') {
						if (typeof ewToast === 'function') ewToast('Deleted.', 'success');
						setTimeout(function() { location.reload(); }, 500);
					} else {
						alert($.trim(data) || 'Delete failed.');
					}
				});
			}
		});
	});
});
</script>
</body>
</html>
