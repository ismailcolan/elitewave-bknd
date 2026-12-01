<?php
require_once('include/connect.php');
require_once('include/function.php');
require_once('include/billing_functions.php');

ensure_billing_tables($conn);

$c_date = date('d-m-Y');
$default_from = date('d-m-Y', strtotime('first day of this month'));

$customers_q = mysqli_query($conn, 'SELECT client_id, client_company_name FROM client WHERE status=0 ORDER BY client_company_name ASC');
$customers = array();
if ($customers_q) {
	while ($cust = mysqli_fetch_assoc($customers_q)) {
		$customers[] = $cust;
	}
}
?>
<!DOCTYPE html>
<html>
<head>
	<?php include('include/title.php'); ?>
	<?php include('include/css_js.php'); ?>
	<meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" name="viewport">
	<style>
		.ew-page-v2--pending-pay .ew-page-desc {
			margin: 4px 0 0;
			font-size: 13px;
			font-weight: 500;
			color: var(--ew-text-muted, #6B7A8D);
			max-width: 720px;
			line-height: 1.45;
		}
		.ew-page-v2--pending-pay .ew-mis-filter-grid {
			grid-template-columns: minmax(140px, 1fr) minmax(140px, 1fr) minmax(200px, 1.4fr) auto;
			align-items: end;
			gap: 14px 16px;
		}
		.ew-page-v2--pending-pay .ew-field--status {
			grid-column: 1 / -1;
		}
		.ew-page-v2--pending-pay .ew-pay-status {
			display: inline-flex;
			flex-wrap: wrap;
			gap: 6px;
			padding: 4px;
			background: #F8FAFC;
			border: 1px solid var(--ew-border, #cbd5e1);
			border-radius: var(--ew-control-radius, 8px);
		}
		.ew-page-v2--pending-pay .ew-pay-status-btn {
			border: none;
			background: transparent;
			color: var(--ew-text-secondary, #475569);
			font-size: 13px;
			font-weight: 600;
			padding: 8px 14px;
			border-radius: 6px;
			cursor: pointer;
			display: inline-flex;
			align-items: center;
			gap: 8px;
			line-height: 1;
		}
		.ew-page-v2--pending-pay .ew-pay-status-btn .ew-pay-count {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			min-width: 22px;
			height: 20px;
			padding: 0 6px;
			border-radius: 999px;
			font-size: 11px;
			font-weight: 700;
			background: #E2E8F0;
			color: #475569;
		}
		.ew-page-v2--pending-pay .ew-pay-status-btn.is-active {
			background: var(--ew-navy, #0a1e3d);
			color: #fff;
		}
		.ew-page-v2--pending-pay .ew-pay-status-btn.is-active .ew-pay-count {
			background: rgba(255,255,255,.2);
			color: #fff;
		}
		.ew-page-v2--pending-pay .ew-filter-actions-row {
			display: flex;
			align-items: center;
			gap: 8px;
			flex-wrap: wrap;
		}
		.ew-page-v2--pending-pay .ew-field--ledger {
			grid-column: 1 / -1;
		}
		.ew-page-v2--pending-pay .report-count {
			font-size: 13px;
			font-weight: 600;
			color: var(--ew-text-muted, #6B7A8D);
		}
		#pending_payments_table {
			min-width: 1100px;
			width: 100%;
		}
		#pending_payments_table th.num,
		#pending_payments_table td.num { text-align: right; }
		#pending_payments_table tfoot tr.pending-totals-row td {
			background: #F1F5F9;
			border-top: 2px solid var(--ew-border, #cbd5e1);
			font-weight: 700;
		}
		#pending_payments_table .aging-high { color: #B91C1C; font-weight: 700; }
		#pending_payments_table .aging-mid { color: #B45309; font-weight: 600; }
		@media (max-width: 991px) {
			.ew-page-v2--pending-pay .ew-mis-filter-grid {
				grid-template-columns: repeat(2, minmax(0, 1fr));
			}
			.ew-page-v2--pending-pay .ew-field--filter-actions {
				grid-column: 1 / -1;
			}
		}
		@media (max-width: 640px) {
			.ew-page-v2--pending-pay .ew-mis-filter-grid {
				grid-template-columns: 1fr;
			}
		}
	</style>
</head>
<body class="page-header-fixed bg-1">
	<div class="modal-shiftfix">
		<div class="navbar navbar-fixed-top scroll-hide">
			<?php
			require_once('include/header.php');
			require_once('include/menu.php');
			?>
		</div>
		<div class="container-fluid main-content new_dpt_bottom">
			<div class="row">
				<div class="col-md-12">
					<div class="ew-page-v2 ew-page-v2--wide-table ew-page-v2--mis-report ew-page-v2--pending-pay">
						<div class="ew-page-head">
							<div class="ew-page-head-left">
								<h1 class="ew-page-title">Bill Wise</h1>
								<p class="ew-page-desc">Party-wise sales and collection. Open a customer to see its invoices, then an invoice to see its GCNs.</p>
							</div>
						</div>

						<div class="ew-card">
							<div class="ew-card-toolbar">
								<h2>Filters</h2>
							</div>
							<div class="ew-form-body">
								<div class="ew-mis-filter-shell">
									<div class="ew-form-grid ew-mis-filter-grid">
										<div class="ew-field">
											<label>From date <span class="req">*</span></label>
											<?php echo ew_date_input(array(
												'id' => 'from_date',
												'value' => $default_from,
												'required' => true,
												'readonly' => true,
											)); ?>
										</div>
										<div class="ew-field">
											<label>To date <span class="req">*</span></label>
											<?php echo ew_date_input(array(
												'id' => 'to_date',
												'value' => $c_date,
												'required' => true,
												'readonly' => true,
											)); ?>
										</div>
										<div class="ew-field ew-field--customer">
											<label>Customer search</label>
											<input type="text" id="customer_filter" class="form-control" placeholder="Filter customers…" autocomplete="off">
										</div>
										<div class="ew-field ew-field--filter-actions">
											<label class="ew-actions-spacer">&nbsp;</label>
											<div class="ew-filter-actions-row">
												<button type="button" class="ew-btn-v2 ew-btn-v2-primary" id="search">
													<i class="fa fa-search"></i> Search
												</button>
												<button type="button" class="ew-btn-v2 ew-btn-v2-outline" id="btn_ledger_pdf" title="Select one customer for ledger">
													<i class="fa fa-file-pdf-o"></i> Ledger PDF
												</button>
											</div>
										</div>
										<div class="ew-field ew-field--status">
											<label>Payment status</label>
											<div class="ew-pay-status" id="payStatus" role="group" aria-label="Payment status">
												<button type="button" class="ew-pay-status-btn is-active" data-status="all">All <span class="ew-pay-count" id="cnt_all">0</span></button>
												<button type="button" class="ew-pay-status-btn" data-status="pending">Pending <span class="ew-pay-count" id="cnt_pending">0</span></button>
												<button type="button" class="ew-pay-status-btn" data-status="completed">Completed <span class="ew-pay-count" id="cnt_completed">0</span></button>
											</div>
										</div>
										<div class="ew-field ew-field--ledger">
											<label>Customer for Ledger PDF</label>
											<select id="ledger_customer" class="form-control">
												<option value="">Select customer (after Search)</option>
												<?php foreach ($customers as $cust) { ?>
													<option value="<?php echo (int) $cust['client_id']; ?>"><?php echo htmlspecialchars($cust['client_company_name']); ?></option>
												<?php } ?>
											</select>
										</div>
									</div>
								</div>
							</div>
						</div>

						<div class="ew-card ew-erp-list" id="table_div" style="display:none;margin-bottom:20px;">
							<div class="ew-card-toolbar">
								<h2>Invoices</h2>
								<div class="ew-toolbar-right">
									<span class="report-count" id="report_count"></span>
								</div>
							</div>
							<div class="ew-table-wrap widget-content padded clearfix">
								<div id="report">
									<p class="ew-mis-empty-hint">Click Search to load invoices.</p>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php require_once('include/footer.php'); ?>
	</div>

	<script type="text/javascript">
	$(function() {
		var payStatus = 'all';
		var lastRows = [];
		var lastSummary = {};

		function agingClass(days) {
			days = parseInt(days, 10) || 0;
			if (days >= 90) return 'aging-high';
			if (days >= 30) return 'aging-mid';
			return '';
		}

		function toastMsg(msg, type) {
			if (typeof ewFormToast === 'function') {
				ewFormToast(msg, type || 'error', 5000);
			} else if (typeof ewToast === 'function') {
				ewToast(msg, type || 'error');
			} else {
				alert(msg);
			}
		}

		function escCell(v) {
			if (v === null || v === undefined) return '';
			return String(v)
				.replace(/&/g, '&amp;')
				.replace(/</g, '&lt;')
				.replace(/>/g, '&gt;')
				.replace(/"/g, '&quot;');
		}

		function isSettled(row) {
			if (String(row.overdue_aging || '') === 'Settled') return true;
			var bal = parseFloat(String(row.balance_amount || '0').replace(/,/g, '')) || 0;
			return bal <= 0.009;
		}

		function filterRows(rows) {
			var q = $.trim($('#customer_filter').val() || '').toLowerCase();
			return $.grep(rows, function(r) {
				if (payStatus === 'pending' && isSettled(r)) return false;
				if (payStatus === 'completed' && !isSettled(r)) return false;
				if (q && String(r.customer || '').toLowerCase().indexOf(q) === -1) return false;
				return true;
			});
		}

		function updateCounts(rows) {
			var all = rows.length, pending = 0, completed = 0;
			$.each(rows, function(_, r) {
				if (isSettled(r)) completed++; else pending++;
			});
			$('#cnt_all').text(all);
			$('#cnt_pending').text(pending);
			$('#cnt_completed').text(completed);
		}

		function fillLedgerCustomers(rows) {
			var map = {};
			$.each(rows, function(_, r) {
				var id = String(r.customer_id || '');
				var name = String(r.customer || '');
				if (id && name && !map[id]) map[id] = name;
			});
			var $sel = $('#ledger_customer');
			var cur = $sel.val();
			$sel.find('option:not(:first)').remove();
			var ids = Object.keys(map).sort(function(a, b) {
				return map[a].localeCompare(map[b]);
			});
			$.each(ids, function(_, id) {
				$sel.append($('<option/>').val(id).text(map[id]));
			});
			if (cur && map[cur]) $sel.val(cur);
		}

		function renderTable(rows) {
			updateCounts(lastRows);
			var data = filterRows(rows);
			$('#table_div').show();

			if (!data.length) {
				$('#report').html('<p class="ew-mis-empty-hint">No invoices found for the selected filters.</p>');
				$('#report_count').text('0 invoices');
				return;
			}

			var cols = [
				{ label: 'Inv. No', key: 'invoice_no', cls: 'col-inv' },
				{ label: 'Inv. Date', key: 'invoice_date', cls: 'col-date' },
				{ label: 'Customer', key: 'customer', cls: 'col-customer' },
				{ label: 'Inv. Value', key: 'invoice_value', cls: 'col-money num', num: 1 },
				{ label: 'Payment Received', key: 'payment_received', cls: 'col-money num', num: 1 },
				{ label: 'Credit Note', key: 'credit_note', cls: 'col-money num', num: 1 },
				{ label: 'TDS', key: 'tds', cls: 'col-money num', num: 1 },
				{ label: 'Balance Amount', key: 'balance_amount', cls: 'col-money num', num: 1 },
				{ label: 'Overdue Aging', key: 'overdue_aging', cls: 'col-aging' }
			];

			var colHead = '<th class="table-title col-sno">S.No</th>';
			$.each(cols, function(i, c) {
				colHead += '<th class="table-title ' + c.cls + '">' + c.label + '</th>';
			});

			var body = '';
			var sumInv = 0, sumPay = 0, sumCn = 0, sumTds = 0, sumBal = 0;
			$.each(data, function(i, r) {
				body += '<tr>';
				body += '<td class="col-sno">' + (i + 1) + '</td>';
				$.each(cols, function(j, c) {
					var cls = c.cls || '';
					if (c.key === 'overdue_aging') {
						cls += (cls ? ' ' : '') + agingClass(r.overdue_aging_days);
					}
					var cell = escCell(r[c.key]);
					if (c.key === 'overdue_aging') {
						var tip = r.booking_date ? ' title="Booking date: ' + escCell(r.booking_date) + '"' : '';
						body += '<td class="' + cls + '" data-order="' + escCell(r.overdue_aging_days || 0) + '"' + tip + '>' + cell + '</td>';
					} else if (c.key === 'customer') {
						body += '<td class="' + cls + '" title="' + cell + '">' + cell + '</td>';
					} else {
						body += '<td class="' + cls + '">' + cell + '</td>';
					}
				});
				body += '</tr>';
				sumInv += parseFloat(String(r.invoice_value || 0).replace(/,/g, '')) || 0;
				sumPay += parseFloat(String(r.payment_received || 0).replace(/,/g, '')) || 0;
				sumCn += parseFloat(String(r.credit_note || 0).replace(/,/g, '')) || 0;
				sumTds += parseFloat(String(r.tds || 0).replace(/,/g, '')) || 0;
				sumBal += parseFloat(String(r.balance_amount || 0).replace(/,/g, '')) || 0;
			});

			function money(n) { return (Math.round(n * 100) / 100).toFixed(2); }

			var foot = '<tr class="pending-totals-row">';
			foot += '<td class="total-label col-sno"><strong>Total (' + data.length + ')</strong></td>';
			foot += '<td></td><td></td><td></td>';
			foot += '<td class="num"><strong>' + money(sumInv) + '</strong></td>';
			foot += '<td class="num"><strong>' + money(sumPay) + '</strong></td>';
			foot += '<td class="num"><strong>' + money(sumCn) + '</strong></td>';
			foot += '<td class="num"><strong>' + money(sumTds) + '</strong></td>';
			foot += '<td class="num"><strong>' + money(sumBal) + '</strong></td>';
			foot += '<td></td></tr>';

			var html = '<div class="table-scroll-wrapper">';
			html += '<table class="table table-bordered table-striped" id="pending_payments_table">';
			html += '<thead><tr>' + colHead + '</tr></thead>';
			html += '<tbody>' + body + '</tbody>';
			html += '<tfoot>' + foot + '</tfoot></table></div>';

			$('#report').html(html);
			$('#report_count').text(data.length + ' invoice' + (data.length === 1 ? '' : 's'));

			if ($.fn.dataTable && $.fn.dataTable.fnIsDataTable && $.fn.dataTable.fnIsDataTable($('#pending_payments_table')[0])) {
				$('#pending_payments_table').dataTable().fnDestroy();
			}
			if ($.fn.dataTable) {
				$('#pending_payments_table').dataTable({
					sPaginationType: 'full_numbers',
					iDisplayLength: 25,
					aaSorting: [[9, 'desc']],
					aoColumnDefs: [
						{ bSortable: false, aTargets: [0] },
						{ sType: 'numeric', aTargets: [9] },
						{ sClass: 'num', aTargets: [4, 5, 6, 7, 8] }
					],
					bFilter: true,
					bInfo: true,
					bAutoWidth: false
				});
			}
			setTimeout(function() {
				if (window.applyEwListLayout) window.applyEwListLayout();
			}, 200);
		}

		$('#payStatus').on('click', '.ew-pay-status-btn', function() {
			$('#payStatus .ew-pay-status-btn').removeClass('is-active');
			$(this).addClass('is-active');
			payStatus = $(this).data('status');
			if (lastRows.length) renderTable(lastRows);
		});

		var filterTimer = null;
		$('#customer_filter').on('input', function() {
			clearTimeout(filterTimer);
			filterTimer = setTimeout(function() {
				if (lastRows.length) renderTable(lastRows);
			}, 200);
		});

		$('#btn_ledger_pdf').on('click', function() {
			var from = $('#from_date').val();
			var to = $('#to_date').val();
			var id = $('#ledger_customer').val();
			if (!from || !to) {
				toastMsg('Please select From Date and To Date.');
				return;
			}
			if (!id) {
				toastMsg('Select a customer for Ledger PDF.');
				return;
			}
			var url = 'pending_payments_ledger_pdf.php'
				+ '?customer_id=' + encodeURIComponent(id)
				+ '&from_date=' + encodeURIComponent(from)
				+ '&to_date=' + encodeURIComponent(to)
				+ '&download=1';
			window.open(url, '_blank');
		});

		$('#search').on('click', function() {
			window.loadPendingPayments();
		});

		window.loadPendingPayments = function() {
			var from = $('#from_date').val();
			var to = $('#to_date').val();
			if (!from || !to) {
				toastMsg('Please select From Date and To Date.');
				return;
			}

			$('#table_div').show();
			$('#report').html('<p class="ew-mis-empty-hint">Loading…</p>');

			$.getJSON('pending_payments_data.php', {
				from_date: from,
				to_date: to,
				customers: ''
			}).done(function(resp) {
				if (!resp || resp.status === 1) {
					$('#report').html('<p class="ew-mis-empty-hint" style="color:#b91c1c;">' + escCell(resp && resp.message ? resp.message : 'Error loading data.') + '</p>');
					$('#report_count').text('');
					return;
				}
				lastRows = resp.data || [];
				lastSummary = resp.summary || {};
				fillLedgerCustomers(lastRows);
				renderTable(lastRows);
			}).fail(function() {
				$('#report').html('<p class="ew-mis-empty-hint" style="color:#b91c1c;">Network error while loading report.</p>');
				$('#report_count').text('');
			});
		};
	});
	</script>
</body>
</html>
