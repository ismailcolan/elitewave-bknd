<?php
require_once dirname(__DIR__, 3) . '/include/connect.php';
require_once EW_WEB_ROOT . '/include/function.php';
require_once EW_WEB_ROOT . '/include/expense_general_helpers.php';

expense_general_ensure_schema($conn);
expense_require_admin();

$list_tab = isset($_GET['tab']) ? strtolower(trim((string) $_GET['tab'])) : 'purchase_bill';
if (!in_array($list_tab, array('purchase_bill', 'general_expense'), true)) {
	$list_tab = 'purchase_bill';
}
$list_filter = ($list_tab === 'general_expense') ? 'general_expense_tab' : 'purchase_bill';
$list_rows = expense_general_fetch_list($conn, $list_filter);
$create_url = 'expense_general.php?create=1' . ($list_tab === 'general_expense' ? '&voucher_type=general_expense' : '&voucher_type=purchase_bill');
?>
<!DOCTYPE html>
<html>

<head>
	<?php include EW_WEB_ROOT . '/include/title.php'; ?>
	<?php include EW_WEB_ROOT . '/include/css_js.php'; ?>
	<style>
		#dataTable1 th.col-actions,
		#dataTable1 td.col-actions {
			text-align: center;
			width: 132px;
			min-width: 132px;
			max-width: 132px;
		}

		#dataTable1 .col-actions .act-link {
			margin: 0 2px;
		}

		#dataTable1 .col-actions .act-view {
			background: var(--ewd-surface, #e8edf3);
			color: var(--ewd-text, #0A1E3D);
		}

		#dataTable1 .col-actions .act-view:hover {
			background: var(--ewd-surface3, #d5dde8);
		}

		.egen-view-meta {
			display: grid;
			grid-template-columns: repeat(2, minmax(0, 1fr));
			gap: 12px 20px;
			margin-bottom: 18px;
		}

		.egen-view-meta dt {
			font-size: 11px;
			font-weight: 700;
			text-transform: uppercase;
			letter-spacing: .04em;
			color: var(--ewd-muted, #64748b);
			margin: 0 0 4px;
		}

		.egen-view-meta dd {
			margin: 0;
			font-size: 14px;
			font-weight: 600;
			color: var(--ewd-text, #0f172a);
		}

		.egen-view-amounts {
			width: 100%;
			border-collapse: collapse;
			margin: 0 0 16px;
		}

		.egen-view-amounts th,
		.egen-view-amounts td {
			padding: 10px 12px;
			border: 1px solid var(--ewd-border, #e2e8f0);
			font-size: 13px;
		}

		.egen-view-amounts th {
			background: var(--ewd-surface, #f1f5f9);
			font-weight: 700;
			text-align: left;
		}

		.egen-view-amounts td.num {
			text-align: right;
			white-space: nowrap;
		}

		.egen-view-amounts tr.total td {
			font-weight: 800;
			background: var(--ewd-surface, #f8fafc);
		}

		.egen-view-desc {
			margin: 0 0 16px;
			padding: 12px 14px;
			background: var(--ewd-surface, #f8fafc);
			border: 1px solid var(--ewd-border, #e2e8f0);
			border-radius: 8px;
			font-size: 13px;
			line-height: 1.5;
			color: var(--ewd-link, #334155);
		}

		@media (max-width: 640px) {
			.egen-view-meta {
				grid-template-columns: 1fr;
			}
		}

		.egen-list-remark {
			display: inline-block;
			max-width: 220px;
			overflow: hidden;
			text-overflow: ellipsis;
			white-space: nowrap;
			vertical-align: bottom;
		}

		<?php echo expense_general_list_tab_css(); ?>
	</style>
</head>

<body class="page-header-fixed bg-1">
	<div class="modal-shiftfix">
		<div class="navbar navbar-fixed-top scroll-hide">
			<?php require_once EW_WEB_ROOT . '/include/header.php';
			require_once EW_WEB_ROOT . '/include/menu.php'; ?>
		</div>
		<div class="container-fluid main-content new_dpt_bottom">
			<div class="row">
				<div class="col-md-12">
					<div class="ew-page-v2 ew-page-v2--wide-table">
						<div class="ew-page-head">
							<div class="ew-page-head-left">
								<h1 class="ew-page-title">Payment Voucher</h1>
							</div>
						</div>
						<div class="ew-card ew-erp-list">
							<?php echo expense_general_list_tabs_html('expense_general_list.php', $list_tab); ?>
							<div class="ew-card-toolbar">
								<h2>Payment Voucher List</h2>
								<div class="ew-toolbar-right">
									<div class="ew-list-toolbar__tools"></div>
									<a href="<?php echo htmlspecialchars($create_url, ENT_QUOTES, 'UTF-8'); ?>" class="ew-btn-v2 ew-btn-v2-primary">Create <i class="fa fa-plus"></i></a>
								</div>
							</div>
							<div class="ew-table-wrap widget-content padded clearfix new_dept">
							<?php if (empty($list_rows)) { ?>
								<div class="egen-empty" style="padding:24px;text-align:center;color:#64748b;">
									No <?php echo $list_tab === 'general_expense' ? 'general expense' : 'purchase bill'; ?> payment vouchers yet.
									<br><br>
									<a href="<?php echo htmlspecialchars($create_url, ENT_QUOTES, 'UTF-8'); ?>" class="ew-btn-v2 ew-btn-v2-primary"><i class="fa fa-plus"></i> Add Payment Voucher</a>
								</div>
							<?php } else { ?>
									<table class="table table-bordered table-striped egen_list_tab" id="dataTable1">
										<thead>
											<tr>
												<th>S.No</th>
												<th>Voucher</th>
												<th>Voucher Date</th>
												<?php if ($list_tab === 'purchase_bill') { ?>
												<th>GCN No.</th>
												<th>Purchase Bill No.</th>
												<th>Vendor</th>
												<th class="num">Total Freight</th>
												<th class="num">Payment Amount</th>
												<th class="num">Bill Paid (till date)</th>
												<th class="num" title="Remaining on purchase bill after this voucher">Balance After</th>
												<th>Status</th>
												<th>Remarks</th>
												<?php } else { ?>
												<th>Paid to</th>
												<th>Particulars</th>
												<th>Remarks</th>
												<th class="num">Amount paid</th>
												<?php } ?>
												<th>Payment</th>
												<th class="table-title sorting_disabled col-actions">Action</th>
											</tr>
										</thead>
										<tbody>
											<?php
											$i = 1;
											foreach ($list_rows as $row) {
												$expense_id = (int) $row['general_expense_id'];
												$edit_url = 'expense_general.php?id=' . $expense_id . '&list_tab=' . urlencode($list_tab);
												?>
												<tr>
													<td><?php echo $i++; ?></td>
													<td><strong><?php echo htmlspecialchars($row['expense_no']); ?></strong></td>
													<td><?php echo htmlspecialchars($row['expense_date'] ?: '—'); ?></td>
													<?php if ($list_tab === 'purchase_bill') { ?>
													<td><span title="<?php echo htmlspecialchars($row['gcn_label'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($row['gcn_label'] ?? '—'); ?></span></td>
													<td><?php echo htmlspecialchars($row['vendor_bill_label'] ?? '—'); ?></td>
													<td><?php echo htmlspecialchars(expense_general_list_vendor_name($row)); ?></td>
													<td class="num"><?php echo htmlspecialchars($row['total_freight'] ?? '—'); ?></td>
													<td class="num"><strong><?php echo htmlspecialchars($row['voucher_payment_fmt'] ?? ($row['expense_amount'] ?? '—')); ?></strong></td>
													<td class="num"><?php echo htmlspecialchars($row['bill_total_paid'] ?? '—'); ?></td>
													<td class="num"><strong><?php echo htmlspecialchars($row['bill_balance'] ?? '—'); ?></strong></td>
													<td><?php echo htmlspecialchars($row['bill_status'] ?? '—'); ?></td>
													<td>
														<?php
														$desc_pb = trim((string) ($row['description'] ?? ''));
														if ($desc_pb !== '') {
															echo '<span class="egen-list-remark" title="' . htmlspecialchars($desc_pb, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($desc_pb) . '</span>';
														} else {
															echo '—';
														}
														?>
													</td>
													<?php } else {
														$desc_ge = trim((string) ($row['description'] ?? ''));
														$particulars = expense_general_list_particulars_label($row);
														?>
													<td><?php echo htmlspecialchars(expense_general_list_vendor_name($row)); ?></td>
													<td><?php echo htmlspecialchars($particulars); ?></td>
													<td>
														<?php if ($desc_ge !== '') { ?>
															<span class="egen-list-remark" title="<?php echo htmlspecialchars($desc_ge, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($desc_ge); ?></span>
														<?php } else {
															echo '—';
														} ?>
													</td>
													<td class="num"><strong><?php echo htmlspecialchars($row['net_payable'] ?? ($row['voucher_payment_fmt'] ?? '—')); ?></strong></td>
													<?php } ?>
													<td><?php echo htmlspecialchars($row['payment_mode_label'] ?? ($row['payment_mode'] ?: '—')); ?></td>
													<td class="col-actions">
														<span class="act-wrap">
															<button type="button" class="act-link act-view btn-view-general-expense" title="View"
																data-id="<?php echo $expense_id; ?>"
																data-no="<?php echo htmlspecialchars($row['expense_no'], ENT_QUOTES, 'UTF-8'); ?>">
																<i class="fa fa-eye"></i>
															</button>
															<a class="act-link act-edit" href="<?php echo htmlspecialchars($edit_url, ENT_QUOTES, 'UTF-8'); ?>" title="Edit"><i class="fa fa-pencil"></i></a>
															<button type="button" class="act-link act-delete btn-delete-general-expense" title="Delete"
																data-id="<?php echo $expense_id; ?>"
																data-no="<?php echo htmlspecialchars($row['expense_no'], ENT_QUOTES, 'UTF-8'); ?>">
																<i class="fa fa-trash-o"></i>
															</button>
														</span>
													</td>
												</tr>
											<?php } ?>
										</tbody>
									</table>
							<?php } ?>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php require_once EW_WEB_ROOT . '/include/footer.php'; ?>
	</div>

	<div class="ew-v2-modal-backdrop" id="egenViewModal">
		<div class="ew-v2-modal ew-v2-modal--lg">
			<div class="ew-v2-modal-head">
				<h3 id="egenViewModalTitle">Payment voucher details</h3>
				<button type="button" class="ew-v2-modal-close" data-ew-v2-close aria-label="Close">&times;</button>
			</div>
			<div class="ew-v2-modal-body" id="egenViewModalBody">
				<p class="text-muted" style="margin:0;">Loading…</p>
			</div>
			<div class="ew-v2-modal-foot">
				<button type="button" class="btn btn-default-outline" data-ew-v2-close>Close</button>
				<a href="#" class="btn btn-primary" id="btn_egen_download_pdf" style="display:none;" target="_blank" rel="noopener"><i class="fa fa-download"></i> Download PDF</a>
			</div>
		</div>
	</div>

	<?php if (!empty($list_rows)) { ?>
	<script>
		$(function() {
			if (window.applyEwListLayout) {
				window.applyEwListLayout();
			}

			function egenEscHtml(str) {
				return String(str == null ? '' : str)
					.replace(/&/g, '&amp;')
					.replace(/</g, '&lt;')
					.replace(/>/g, '&gt;')
					.replace(/"/g, '&quot;');
			}

			function egenRenderView(data) {
				if (!data) {
					return '<p class="text-danger">No data.</p>';
				}
				var html = '';
				html += '<div class="egen-view-meta">';
				html += '<div><dt>Voucher Code</dt><dd>' + egenEscHtml(data.expense_no || '—') + '</dd></div>';
				html += '<div><dt>Voucher date</dt><dd>' + egenEscHtml(data.expense_date || '—') + '</dd></div>';
				html += '<div><dt>Vendor</dt><dd>' + egenEscHtml(data.vendor_label || '—') + '</dd></div>';
				html += '<div><dt>Voucher type</dt><dd>' + egenEscHtml(data.voucher_type_label || data.voucher_type || '—') + '</dd></div>';
				html += '<div><dt>Vendor</dt><dd>' + egenEscHtml(data.vendor_label || '—') + '</dd></div>';
				html += '<div><dt>Purchase bill</dt><dd>' + egenEscHtml(data.vendor_bill_label || '—') + '</dd></div>';
				html += '<div><dt>Last updated</dt><dd>' + egenEscHtml(data.updated_at || '—') + '</dd></div>';
				if ((data.voucher_type || '') === 'purchase_bill') {
					html += '<div><dt>This payment</dt><dd>' + egenEscHtml(data.voucher_payment_fmt || data.expense_amount || '—') + '</dd></div>';
					html += '<div><dt>Bill paid (through this voucher)</dt><dd>' + egenEscHtml(data.bill_total_paid || '—') + '</dd></div>';
					html += '<div><dt>Balance after this payment</dt><dd>' + egenEscHtml(data.bill_balance || '—') + ' · ' + egenEscHtml(data.bill_status || '—') + '</dd></div>';
				}
				html += '</div>';

				var payHist = data.payment_history || [];
				if (payHist.length && (data.voucher_type || '') === 'purchase_bill') {
					html += '<table class="egen-view-amounts"><thead><tr><th>Earlier / other payments on this bill</th><th>Date</th><th class="num">Amount (₹)</th></tr></thead><tbody>';
					$.each(payHist, function(i, row) {
						var rowClass = row.is_current ? ' style="font-weight:700;background:#f0f9ff;"' : '';
						html += '<tr' + rowClass + '><td>' + egenEscHtml(row.expense_no || '—') + (row.is_current ? ' (this voucher)' : '') + '</td>';
						html += '<td>' + egenEscHtml(row.expense_date || '—') + '</td>';
						html += '<td class="num">' + egenEscHtml(row.payment_amount_fmt || '—') + '</td></tr>';
					});
					html += '</tbody></table>';
				}

				if (data.description) {
					html += '<div class="egen-view-desc"><strong>Description</strong><br>' + egenEscHtml(data.description) + '</div>';
				}

				html += '<table class="egen-view-amounts"><thead><tr><th>Particular</th><th class="num">Amount (₹)</th></tr></thead><tbody>';
				html += '<tr><td>Expense amount</td><td class="num">' + egenEscHtml(data.expense_amount) + '</td></tr>';
				html += '<tr><td>GST (' + egenEscHtml(data.gst_percent_display || '0%') + ')</td><td class="num">' + egenEscHtml(data.gst_amount) + '</td></tr>';
				html += '<tr><td>TDS</td><td class="num">' + egenEscHtml(data.tds_amount) + '</td></tr>';
				html += '<tr><td>Other deduction</td><td class="num">' + egenEscHtml(data.other_deduction) + '</td></tr>';
				html += '<tr class="total"><td>Net payable</td><td class="num">' + egenEscHtml(data.net_payable) + '</td></tr>';
				html += '</tbody></table>';

				var bank = data.payment_bank_name || '';
				var ifsc = data.payment_ifsc || '';
				var branch = data.payment_bank_branch || '';
				if (bank || ifsc || branch) {
					html += '<div class="egen-view-meta">';
					html += '<div><dt>Bank name</dt><dd>' + egenEscHtml(bank || '—') + '</dd></div>';
					html += '<div><dt>IFSC</dt><dd>' + egenEscHtml(ifsc || '—') + '</dd></div>';
					html += '<div><dt>Branch</dt><dd>' + egenEscHtml(branch || '—') + '</dd></div>';
					html += '</div>';
				}
				return html;
			}

			$(document).on('click', '.btn-view-general-expense', function() {
				var id = $(this).data('id');
				var no = $(this).data('no') || '';
				if (!id) {
					return;
				}
				$('#egenViewModalTitle').text('Payment voucher' + (no ? ' — ' + no : ''));
				$('#egenViewModalBody').html('<p class="text-muted" style="margin:0;">Loading…</p>');
				$('#btn_egen_download_pdf').hide().attr('href', '#');
				if (typeof ewV2OpenModal === 'function') {
					ewV2OpenModal('egenViewModal');
				} else {
					$('#egenViewModal').addClass('open');
				}
				$.getJSON('expense_general_data.php', { cmd: 'view', general_expense_id: id }, function(r) {
					if (!r || r.status !== 0 || !r.data) {
						$('#egenViewModalBody').html('<p class="text-danger">' + egenEscHtml(r && r.message ? r.message : 'Could not load details.') + '</p>');
						return;
					}
					var titleNo = r.data.expense_no || no || ('#' + id);
					$('#egenViewModalTitle').text('Payment voucher — ' + titleNo);
					$('#egenViewModalBody').html(egenRenderView(r.data));
					$('#btn_egen_download_pdf').attr('href', 'expense_general_pdf.php?general_expense_id=' + encodeURIComponent(id) + '&download=1').show();
				}).fail(function() {
					$('#egenViewModalBody').html('<p class="text-danger">Request failed.</p>');
				});
			});

			$(document).on('click', '.btn-delete-general-expense', function() {
				var id = $(this).data('id');
				var no = $(this).data('no') || '';
				if (!id || !confirm('Delete payment voucher ' + no + '?')) return;
				var $btn = $(this);
				$btn.prop('disabled', true);
				$.post('expense_general_data.php', { cmd: 'delete', general_expense_id: id }, function(r) {
					if (!r || r.status !== 0) {
						alert(r && r.message ? r.message : 'Delete failed.');
						$btn.prop('disabled', false);
						return;
					}
					location.reload();
				}, 'json').fail(function() {
					alert('Delete request failed.');
					$btn.prop('disabled', false);
				});
			});
		});
	</script>
	<?php } ?>
</body>

</html>
