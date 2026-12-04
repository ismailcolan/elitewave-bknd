(function($) {
	'use strict';

	function num(v) {
		v = parseFloat(String(v || '').replace(/,/g, ''));
		return isNaN(v) ? 0 : v;
	}

	function fmt(n) {
		if (Math.abs(n - Math.round(n)) < 0.001) {
			return Math.round(n).toLocaleString('en-IN');
		}
		return n.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
	}

	function escHtml(s) {
		return $('<div>').text(s || '').html();
	}

	function isExistingCustomerMode() {
		return $('input[name=customer_mode]:checked').val() === 'existing';
	}

	function sourceKind(group) {
		var g = String(group || '').toLowerCase();
		if (g === 'road cargo') {
			return 'road';
		}
		if (g.indexOf('train') !== -1) {
			return 'train';
		}
		if (g.indexOf('air') !== -1 || g.indexOf('flight') !== -1) {
			return 'flight';
		}
		return '';
	}

	function sourceLabel($tr) {
		var kind = sourceKind($tr.attr('data-mode-group'));
		if (!kind) {
			return '—';
		}
		var $sel = $tr.find('.md-source-' + kind);
		if (!$sel.length || !$sel.val()) {
			return '—';
		}
		var txt = $.trim($sel.find('option:selected').text());
		if (txt === '' || txt.indexOf('Select ') === 0) {
			return '—';
		}
		if (kind === 'road') {
			var map = window.QUOTATION_VEHICLE_MAP || {};
			var vid = $sel.val();
			if (vid && map[vid] && map[vid].label) {
				return map[vid].label;
			}
		}
		return txt;
	}

	function selectPreviewLabel(id) {
		var $sel = $('#' + id);
		if (!$sel.length || !$sel.val()) {
			return '';
		}
		return $.trim($sel.find('option:selected').text());
	}

	function paymentTermsPreviewLabel() {
		var code = $('#payment_terms').val() || '';
		var map = window.QUOTATION_PAYMENT_LABELS || {};
		return map[code] || code || '—';
	}

	function syncMdRowVehicle($tr, clearHidden) {
		var group = $tr.find('.md-mode option:selected').attr('data-mode-group') || $tr.attr('data-mode-group') || '';
		$tr.attr('data-mode-group', group);
		var kind = sourceKind(group);
		$tr.find('.md-source').each(function() {
			var show = kind !== '' && $(this).hasClass('md-source-' + kind);
			$(this).toggle(show);
			// Only clear when the user changes mode — never wipe saved source on page load / re-sync.
			if (!show && clearHidden) {
				$(this).val('');
			}
		});
		$tr.find('.md-source-empty').toggle(kind === '');
	}

	function syncMdVehicleFields() {
		$('#md_dest_tbody tr.md-row').each(function() {
			syncMdRowVehicle($(this));
		});
	}

	function partyLabel() {
		if (isExistingCustomerMode()) {
			var $o = $('#party_id option:selected');
			return $o.val() ? $.trim($o.text()) : '—';
		}
		return $.trim($('#party_name').val()) || '—';
	}

	var mdOriginFilterActive = false;
	var mdOriginCatalog = [];
	var mdSelectedOrigins = {};
	var mdModeCatalog = [];
	var mdSelectedModes = {};

	function mdIncludedRows() {
		return $('#md_dest_tbody tr.md-row').not('.ew-md-origin-excluded');
	}

	function mdRowOriginMeta($tr) {
		var val = mdRowFieldVal($tr, '.md-origin-city');
		var lbl = mdSelectLabel($tr.find('.md-origin-city'), '');
		if (lbl === '—') {
			lbl = '';
		}
		var key = val !== '' ? String(val) : (lbl !== '' ? '__lbl__' + lbl : '');
		return { key: key, label: lbl || String(val || '') };
	}

	function mdRowModeMeta($tr) {
		var val = mdRowFieldVal($tr, '.md-mode');
		var lbl = mdSelectLabel($tr.find('.md-mode'), '');
		if (lbl === '—') {
			lbl = '';
		}
		var key = val !== '' ? String(val) : (lbl !== '' ? '__lbl__' + lbl : '');
		return { key: key, label: lbl || String(val || '') };
	}

	function syncMdOriginEmptyState(isEmpty, msg) {
		var blocked = mdOriginFilterActive && isEmpty;
		if (msg) {
			$('#md_origin_empty_warn_text').text(msg);
		}
		$('#md_origin_empty_warn').toggle(blocked);
		$('#md_origin_count_badge').toggleClass('is-empty', blocked);
		$('.btn-quotation-action, #btn_quotation_preview, .btn-quotation-workflow[data-action="approve"], .btn-quotation-workflow[data-action="resend_email"], .btn-quotation-workflow[data-action="mark_sent"]').prop('disabled', blocked);
	}

	function renderMdOriginFilterList() {
		var $list = $('#md_origin_dd_list');
		if (!$list.length) {
			return;
		}
		var q = $.trim($('#md_origin_dd_search').val() || '').toLowerCase();
		var html = '';
		var shown = 0;
		for (var i = 0; i < mdOriginCatalog.length; i++) {
			var item = mdOriginCatalog[i];
			if (q !== '' && item.label.toLowerCase().indexOf(q) === -1) {
				continue;
			}
			shown++;
			var checked = mdSelectedOrigins[item.key] ? ' checked' : '';
			html += '<label class="md-origin-dd-item">'
				+ '<input type="checkbox" class="md-origin-cb" value="' + escHtml(item.key) + '"' + checked + ' />'
				+ '<span class="md-origin-dd-item-name" title="' + escHtml(item.label) + '">' + escHtml(item.label) + '</span>'
				+ '<span class="md-origin-dd-item-count">(' + item.count + ')</span>'
				+ '</label>';
		}
		$list.html(html);
		$('#md_origin_dd_empty').toggle(shown === 0);
	}

	function renderMdModeFilterList() {
		var $list = $('#md_mode_dd_list');
		if (!$list.length) {
			return;
		}
		var q = $.trim($('#md_mode_dd_search').val() || '').toLowerCase();
		var html = '';
		var shown = 0;
		for (var i = 0; i < mdModeCatalog.length; i++) {
			var item = mdModeCatalog[i];
			if (q !== '' && item.label.toLowerCase().indexOf(q) === -1) {
				continue;
			}
			shown++;
			var checked = mdSelectedModes[item.key] ? ' checked' : '';
			html += '<label class="md-origin-dd-item">'
				+ '<input type="checkbox" class="md-mode-cb" value="' + escHtml(item.key) + '"' + checked + ' />'
				+ '<span class="md-origin-dd-item-name" title="' + escHtml(item.label) + '">' + escHtml(item.label) + '</span>'
				+ '<span class="md-origin-dd-item-count">(' + item.count + ')</span>'
				+ '</label>';
		}
		$list.html(html);
		$('#md_mode_dd_empty').toggle(shown === 0);
	}

	function applyMdDestinationOverride() {
		var destId = $.trim($('#md_dest_filter_select').val() || '');
		var destLabel = destId !== '' ? $.trim($('#md_dest_filter_select option:selected').text() || '') : '';
		$('#md_dest_tbody tr.md-row').each(function() {
			var $tr = $(this);
			var $sel = $tr.find('select.md-dest-city').first();
			if (!$sel.length) {
				return;
			}
			var targetId = destId !== '' ? destId : String($tr.attr('data-orig-dest-id') || '');
			var targetLabel = destId !== '' ? destLabel : String($tr.attr('data-orig-dest-label') || '');
			if (targetId !== '' && $sel.find('option[value="' + targetId + '"]').length === 0) {
				$sel.append($('<option></option>').val(targetId).text(targetLabel));
			}
			$sel.val(targetId);
			if ($sel.data('select2')) {
				$sel.trigger('change.select2');
			}
		});
		renderPreview();
	}

	function applyMdOriginFilter() {
		if (!mdOriginFilterActive) {
			$('#md_dest_tbody tr.md-row').removeClass('ew-md-origin-excluded');
			syncMdOriginEmptyState(false);
			return;
		}
		var hasModes = mdModeCatalog.length > 0;
		var includedCount = 0;
		$('#md_dest_tbody tr.md-row').each(function() {
			var $tr = $(this);
			var oMeta = mdRowOriginMeta($tr);
			var mMeta = mdRowModeMeta($tr);
			var originOk = oMeta.key !== '' && !!mdSelectedOrigins[oMeta.key];
			var modeOk = !hasModes || (mMeta.key !== '' && !!mdSelectedModes[mMeta.key]);
			var include = originOk && modeOk;
			$tr.toggleClass('ew-md-origin-excluded', !include);
			if (include) {
				includedCount++;
			}
		});
		var selectedOrigins = 0;
		var singleOriginLabel = '';
		for (var i = 0; i < mdOriginCatalog.length; i++) {
			if (mdSelectedOrigins[mdOriginCatalog[i].key]) {
				selectedOrigins++;
				singleOriginLabel = mdOriginCatalog[i].label;
			}
		}
		var selectedModes = 0;
		var singleModeLabel = '';
		for (var j = 0; j < mdModeCatalog.length; j++) {
			if (mdSelectedModes[mdModeCatalog[j].key]) {
				selectedModes++;
				singleModeLabel = mdModeCatalog[j].label;
			}
		}
		var originWord = selectedOrigins === 1 ? 'origin' : 'origins';
		var modeWord = selectedModes === 1 ? 'mode' : 'modes';
		var rowWord = includedCount === 1 ? 'row' : 'rows';
		$('#md_origin_count_badge').text(
			selectedOrigins + ' ' + originWord + ' · ' + selectedModes + ' ' + modeWord + ' · ' + includedCount + ' ' + rowWord + ' included'
		);
		if (selectedOrigins === 0) {
			$('#md_origin_dd_label').text('No origins selected');
		} else if (selectedOrigins === mdOriginCatalog.length) {
			$('#md_origin_dd_label').text('All origins (' + selectedOrigins + ')');
		} else if (selectedOrigins === 1) {
			$('#md_origin_dd_label').text(singleOriginLabel);
		} else {
			$('#md_origin_dd_label').text(selectedOrigins + ' origins selected');
		}
		if (selectedModes === 0) {
			$('#md_mode_dd_label').text('No modes selected');
		} else if (selectedModes === mdModeCatalog.length) {
			$('#md_mode_dd_label').text('All modes (' + selectedModes + ')');
		} else if (selectedModes === 1) {
			$('#md_mode_dd_label').text(singleModeLabel);
		} else {
			$('#md_mode_dd_label').text(selectedModes + ' modes selected');
		}
		var emptyMsg = '';
		if (selectedOrigins === 0 && hasModes && selectedModes === 0) {
			emptyMsg = 'Select at least one origin and one mode';
		} else if (selectedOrigins === 0) {
			emptyMsg = 'Select at least one origin';
		} else if (hasModes && selectedModes === 0) {
			emptyMsg = 'Select at least one mode';
		} else if (includedCount === 0) {
			emptyMsg = 'No rows match the selected origins and modes';
		}
		mdDestPage = 1;
		syncMdOriginEmptyState(includedCount === 0, emptyMsg);
		refreshMdDestTablePagination();
		initMdSelect2VisibleRows();
		renderPreview();
	}

	function initMdOriginFilterFromDom() {
		if (!$('#md_origin_filter_wrap').length) {
			return;
		}
		var originMap = {};
		var modeMap = {};
		mdOriginCatalog = [];
		mdSelectedOrigins = {};
		mdModeCatalog = [];
		mdSelectedModes = {};
		$('#md_dest_tbody tr.md-row').each(function() {
			var $tr = $(this);
			$tr.attr('data-orig-dest-id', String(mdRowFieldVal($tr, '.md-dest-city') || ''));
			$tr.attr('data-orig-dest-label', mdSelectLabel($tr.find('.md-dest-city'), ''));
			var oMeta = mdRowOriginMeta($tr);
			if (oMeta.key) {
				if (!originMap[oMeta.key]) {
					originMap[oMeta.key] = { key: oMeta.key, label: oMeta.label, count: 0 };
					mdOriginCatalog.push(originMap[oMeta.key]);
				}
				originMap[oMeta.key].count++;
			}
			var mMeta = mdRowModeMeta($tr);
			if (mMeta.key) {
				if (!modeMap[mMeta.key]) {
					modeMap[mMeta.key] = { key: mMeta.key, label: mMeta.label, count: 0 };
					mdModeCatalog.push(modeMap[mMeta.key]);
				}
				modeMap[mMeta.key].count++;
			}
		});
		mdOriginCatalog.sort(function(a, b) {
			return a.label.localeCompare(b.label);
		});
		mdModeCatalog.sort(function(a, b) {
			return a.label.localeCompare(b.label);
		});
		for (var i = 0; i < mdOriginCatalog.length; i++) {
			mdSelectedOrigins[mdOriginCatalog[i].key] = true;
		}
		for (var j = 0; j < mdModeCatalog.length; j++) {
			mdSelectedModes[mdModeCatalog[j].key] = true;
		}
		mdOriginFilterActive = mdOriginCatalog.length > 0;
		$('#md_origin_dd_search, #md_mode_dd_search').val('');
		var $destSel = $('#md_dest_filter_select');
		if ($destSel.length) {
			$destSel.val('');
			if ($.fn.select2) {
				if (!$destSel.data('select2')) {
					$destSel.select2({ placeholder: 'Default Destination (Master)', allowClear: true, width: '100%' });
				} else {
					$destSel.trigger('change.select2');
				}
			}
		}
		var $copySel = $('#md_copy_prev_quote_select');
		if ($copySel.length && $.fn.select2 && !$copySel.data('select2')) {
			$copySel.select2({ placeholder: 'Copy from previous quotation...', allowClear: true, width: '100%' });
		}
		$('#md_origin_dd, #md_mode_dd').removeClass('is-open');
		$('#md_origin_dd_toggle, #md_mode_dd_toggle').attr('aria-expanded', 'false');
		$('#md_origin_filter_wrap .md-filter-only-item').toggle(mdOriginFilterActive);
		$('#md_mode_dd').toggle(mdOriginFilterActive && mdModeCatalog.length > 0);
		$('#md_filter_bar_label').text(mdOriginFilterActive ? 'Filter by Origin, Destination & Mode / Copy Previous' : 'Copy from previous quotation');
		renderMdOriginFilterList();
		renderMdModeFilterList();
		applyMdOriginFilter();
	}

	function resetMdOriginFilter() {
		mdOriginFilterActive = false;
		mdOriginCatalog = [];
		mdSelectedOrigins = {};
		mdModeCatalog = [];
		mdSelectedModes = {};
		$('#md_origin_dd_search, #md_mode_dd_search').val('');
		var $destSel = $('#md_dest_filter_select');
		if ($destSel.length) {
			$destSel.val('');
			if ($.fn.select2) {
				if (!$destSel.data('select2')) {
					$destSel.select2({ placeholder: 'Default Destination (Master)', allowClear: true, width: '100%' });
				} else {
					$destSel.trigger('change.select2');
				}
			}
		}
		var $copySel = $('#md_copy_prev_quote_select');
		if ($copySel.length) {
			$copySel.val('');
			if ($.fn.select2) {
				if (!$copySel.data('select2')) {
					$copySel.select2({ placeholder: 'Copy from previous quotation...', allowClear: true, width: '100%' });
				} else {
					$copySel.trigger('change.select2');
				}
			}
		}
		$('#md_origin_dd, #md_mode_dd').removeClass('is-open');
		$('#md_origin_dd_toggle, #md_mode_dd_toggle').attr('aria-expanded', 'false');
		$('#md_origin_filter_wrap .md-filter-only-item').hide();
		$('#md_filter_bar_label').text('Copy from previous quotation');
		$('#md_dest_tbody tr.md-row').removeClass('ew-md-origin-excluded');
		syncMdOriginEmptyState(false);
	}

	function recalcDestRowTotals() {
		var sum = 0;
		mdIncludedRows().each(function() {
			var $tr = $(this);
			var rowSum = num($tr.find('.md-amt[name="md_freight[]"]').val()) + num($tr.find('.md-amt[name="md_tempo[]"]').val());
			rowSum = Math.round(rowSum * 100) / 100;
			sum += rowSum;
		});
		return sum;
	}

	function recalcTotals() {
		var taxable = recalcDestRowTotals();
		var gstPct = num($('#gst_rate').val());
		var gst = Math.round(taxable * gstPct / 100 * 100) / 100;
		var total = Math.round((taxable + gst) * 100) / 100;
		$('#taxable_value').val(fmt(taxable));
		$('#gst_amount').val(fmt(gst));
		$('#total_amount').val(fmt(total));
		return { taxable: taxable, gst: gst, total: total, gstPct: gstPct };
	}

	var MD_DEST_PAGE_SIZE = 25;
	var mdDestPage = 1;
	var MD_BULK_SELECT2_MAX = 40;

	function mdDestPaginationActive() {
		return mdDestRowCount() > 25 && $('#md_dest_pagination').length;
	}

	function mdDestPaginateHtml(totalPages) {
		if (totalPages <= 1) {
			return '';
		}
		var html = '';
		html += '<button type="button" class="paginate_button md-dest-pager-btn" data-page="prev"' + (mdDestPage <= 1 ? ' disabled' : '') + '>Previous</button>';
		var leftGap = false;
		var rightGap = false;
		var p;
		for (p = 1; p <= totalPages; p++) {
			var near = Math.abs(p - mdDestPage) <= 1;
			var edge = p === 1 || p === totalPages;
			if (totalPages <= 7 || edge || near) {
				var cls = 'paginate_button md-dest-pager-btn' + (p === mdDestPage ? ' paginate_active' : '');
				html += '<button type="button" class="' + cls + '" data-page="' + p + '">' + p + '</button>';
				continue;
			}
			if (p < mdDestPage && !leftGap) {
				html += '<span class="paginate_button paginate_ellipsis">…</span>';
				leftGap = true;
			} else if (p > mdDestPage && !rightGap) {
				html += '<span class="paginate_button paginate_ellipsis">…</span>';
				rightGap = true;
			}
		}
		html += '<button type="button" class="paginate_button md-dest-pager-btn" data-page="next"' + (mdDestPage >= totalPages ? ' disabled' : '') + '>Next</button>';
		return html;
	}

	function refreshMdDestTablePagination() {
		var $rows = mdIncludedRows();
		var total = $rows.length;
		var $footer = $('#md_dest_table_footer');
		if (!$footer.length) {
			return;
		}
		if (total <= 25) {
			$footer.addClass('md-dest-bulk-hidden');
			$rows.removeClass('ew-dest-master-page-hidden');
			return;
		}
		$footer.removeClass('md-dest-bulk-hidden');
		var $size = $('#md_dest_page_size');
		if ($size.length) {
			MD_DEST_PAGE_SIZE = parseInt($size.val(), 10) || 25;
		}
		var totalPages = Math.max(1, Math.ceil(total / MD_DEST_PAGE_SIZE));
		if (mdDestPage > totalPages) {
			mdDestPage = totalPages;
		}
		if (mdDestPage < 1) {
			mdDestPage = 1;
		}
		var start = (mdDestPage - 1) * MD_DEST_PAGE_SIZE;
		var end = start + MD_DEST_PAGE_SIZE;
		$rows.each(function(i) {
			$(this).toggleClass('ew-dest-master-page-hidden', !(i >= start && i < end));
		});
		var from = total === 0 ? 0 : start + 1;
		var to = Math.min(end, total);
		$('#md_dest_pager_info').text('Showing ' + from + ' to ' + to + ' of ' + total + ' entries');
		$('#md_dest_pagination').html(mdDestPaginateHtml(totalPages));
	}

	window.refreshMdDestTablePagination = refreshMdDestTablePagination;
	window.refreshDestMasterPagination = refreshMdDestTablePagination;

	window.ewMdDestGoToRowIndex = function(zeroBasedIndex) {
		var pageSize = parseInt($('#md_dest_page_size').val(), 10) || MD_DEST_PAGE_SIZE;
		mdDestPage = Math.floor(zeroBasedIndex / pageSize) + 1;
		refreshMdDestTablePagination();
		initMdSelect2VisibleRows();
	};

	function initMdSelect2VisibleRows() {
		if (!$.fn.select2 || mdDestRowCount() > MD_BULK_SELECT2_MAX) {
			return;
		}
		var $scope = mdIncludedRows().not('.ew-dest-master-page-hidden');
		if (!$scope.length) {
			$scope = mdIncludedRows();
		}
		initMdSelect2($scope);
	}

	function initMdSelect2($scope) {
		if (!$.fn.select2 || mdDestRowCount() > MD_BULK_SELECT2_MAX) {
			return;
		}
		$scope.find('select.md-city').each(function() {
			var $el = $(this);
			if ($el.data('select2')) {
				return;
			}
			var ph = $el.hasClass('md-origin-city') ? 'Origin — State' : 'Destination — State';
			$el.select2({ width: '100%', placeholder: ph, allowClear: true });
			$el.on('change', renderPreview);
		});
	}

	function mdSelectLabel($sel, placeholder) {
		if (!$sel.length) {
			return '—';
		}
		var v = $sel.val();
		if ($sel.data('select2')) {
			var s2v = $sel.select2('val');
			if (s2v !== null && s2v !== undefined && String(s2v) !== '') {
				v = s2v;
				var data = $sel.select2('data');
				if (data && data.text) {
					var dt = $.trim(data.text);
					if (dt !== '' && dt !== placeholder) {
						return dt;
					}
				}
			}
		}
		if (v === null || v === undefined || String(v) === '') {
			return '—';
		}
		var txt = $.trim($sel.find('option').filter(function() {
			return String($(this).val()) === String(v);
		}).first().text());
		if (txt === '' || txt === placeholder) {
			return '—';
		}
		return txt;
	}

	function destPreviewTable() {
		var html = '<table class="charges" style="font-size:11px;"><tr><th align="left">Origin</th><th align="left">Destination</th><th>Mode</th><th>Source of transport</th><th>Days</th><th align="right">Freight</th><th align="right">Pickup &amp; Delivery</th></tr>';
		mdIncludedRows().each(function() {
			var $tr = $(this);
			var origin = mdSelectLabel($tr.find('.md-origin-city'), 'Origin — State');
			var dest = mdSelectLabel($tr.find('.md-dest-city'), 'Destination — State');
			var mode = mdSelectLabel($tr.find('.md-mode'), 'Mode');
			var src = sourceLabel($tr);
			var days = mdSelectLabel($tr.find('.md-days'), 'Days');
			var freightRaw = $.trim($tr.find('.md-amt[name="md_freight[]"]').val());
			var tempoRaw = $.trim($tr.find('.md-amt[name="md_tempo[]"]').val());
			var rt = freightRaw === '' ? '—' : ('₹ ' + fmt(num(freightRaw)) + ' /-');
			var tempoDisp = tempoRaw === '' ? '—' : ('₹ ' + fmt(num(tempoRaw)) + ' /-');
			html += '<tr><td>' + escHtml(origin) + '</td><td>' + escHtml(dest) + '</td><td>' + escHtml(mode) + '</td><td>' + escHtml(src) + '</td><td>' + escHtml(days) + '</td><td align="right">' + escHtml(rt) + '</td><td align="right">' + escHtml(tempoDisp) + '</td></tr>';
		});
		html += '</table>';
		return html;
	}

	function buildPreviewHtml() {
		var totals = recalcTotals();
		var subject = $.trim($('#subject').val());
		var html = '<h4>CONSIGNOR — MULTIPLE DESTINATIONS</h4>'
			+ '<div class="meta"><b>Consignor:</b> ' + escHtml(partyLabel()) + '<br><b>Kind Attn.:</b> ' + escHtml($('#attn_name').val() || '—') + '</div>';
		if (subject !== '') {
			html += '<div class="meta" style="margin-top:8px;"><b>Subject:</b> ' + escHtml(subject) + '</div>';
		}
		var intro = $.trim($('#letter_body').val() || '') || (window.QUOTATION_LETTER_INTRO || '');
		html += '<p style="margin:10px 0 6px;">Dear Sir / Madam,<br><span style="font-weight:normal;">' + escHtml(intro).replace(/\n/g, '<br>') + '</span></p>';
		var logistics = '';
		var qaLbl = selectPreviewLabel('quotation_approval');
		if (qaLbl !== '') {
			logistics += '<div class="pv-kv"><b>Quotation approval:</b> ' + escHtml(qaLbl) + '</div>';
		}
		logistics += '<div class="pv-kv"><b>Payment terms:</b> ' + escHtml(paymentTermsPreviewLabel()) + '</div>';
		var fpLbl = selectPreviewLabel('freight_paid_by');
		if (fpLbl !== '') {
			logistics += '<div class="pv-kv"><b>Freight paid by:</b> ' + escHtml(fpLbl) + '</div>';
		}
		var cfsVal = $.trim($('#cfs_port_factory').val() || '');
		var partVal = $.trim($('#part_number').val() || '');
		logistics += '<div class="pv-kv"><b>CFS / Port / Factory / Warehouse:</b> ' + escHtml(cfsVal !== '' ? cfsVal : '—') + '</div>';
		logistics += '<div class="pv-kv"><b>Article No.:</b> ' + escHtml(partVal !== '' ? partVal : '—') + '</div>';
		if (logistics !== '') {
			html += '<div class="pv-section">Logistics reference</div>' + logistics;
		}
		html += '<div class="pv-section">Destination-wise charges</div>' + destPreviewTable();
		html += '<div class="pv-section" style="margin-top:14px;">Terms &amp; conditions (PDF page 2)</div>'
			+ '<p class="pv-kv" style="font-size:12px;color:#444;">Full terms on page 2 — followed by Thanks &amp; Regards.</p>';
		return html;
	}

	function renderPreview() {
		if (window.QUOTATION_PREVIEW_IN_MODAL) {
			recalcTotals();
			return;
		}
		$('#letter_preview').html(buildPreviewHtml());
	}

	function openQuotationPreviewModal() {
		$('#quotationPreviewModalBody').html(buildPreviewHtml());
		if (typeof ewV2OpenModal === 'function') {
			ewV2OpenModal('quotationPreviewModal');
		}
	}

	function mdRowFieldVal($tr, selector) {
		var $el = $tr.find(selector).first();
		if (!$el.length) {
			return '';
		}
		var v = $el.val();
		if ($el.data('select2')) {
			try {
				var s2 = $el.select2('val');
				if (s2 !== null && s2 !== undefined && String(s2) !== '') {
					v = s2;
				}
				var data = $el.select2('data');
				if (data) {
					if ($.isArray(data) && data.length && data[0].id != null && data[0].id !== '') {
						v = data[0].id;
					} else if (!$.isArray(data) && data.id != null && data.id !== '') {
						v = data.id;
					}
				}
			} catch (e) { /* ignore */ }
		}
		if ($.isArray(v)) {
			v = v.length ? v[0] : '';
		}
		return $.trim(v == null ? '' : String(v));
	}

	function clearMdFieldErrors() {
		$('#md_dest_tbody .md-field-error').removeClass('md-field-error');
	}

	function mdRowIsActive($tr) {
		if (mdRowFieldVal($tr, '.md-origin-city') || mdRowFieldVal($tr, '.md-dest-city') || mdRowFieldVal($tr, '.md-mode')) {
			return true;
		}
		if (mdRowFieldVal($tr, '.md-days')) {
			return true;
		}
		if ($.trim($tr.find('.md-amt[name="md_freight[]"]').val() || '') !== '') {
			return true;
		}
		if ($.trim($tr.find('.md-amt[name="md_tempo[]"]').val() || '') !== '') {
			return true;
		}
		return false;
	}

	function mdFlagInvalid($el) {
		if (!$el || !$el.length) {
			return;
		}
		$el.addClass('md-field-error');
	}

	function validateMdDestinationRows() {
		clearMdFieldErrors();
		if (mdOriginFilterActive && mdIncludedRows().length === 0) {
			$('#md_origin_empty_warn').show();
			return { ok: false, message: 'Select at least one origin' };
		}
		var seen = 0;
		var $firstBad = null;
		mdIncludedRows().each(function() {
			var $tr = $(this);
			if (!mdRowIsActive($tr)) {
				return;
			}
			seen++;
			var origin = mdRowFieldVal($tr, '.md-origin-city');
			var city = mdRowFieldVal($tr, '.md-dest-city');
			var mode = mdRowFieldVal($tr, '.md-mode');
			var days = mdRowFieldVal($tr, '.md-days');
			var $freight = $tr.find('.md-amt[name="md_freight[]"]');
			var $tempo = $tr.find('.md-amt[name="md_tempo[]"]');
			var freight = $.trim($freight.val() || '');
			var tempo = $.trim($tempo.val() || '');

			if (!origin) {
				mdFlagInvalid($tr.find('.md-origin-city'));
				if (!$firstBad) {
					$firstBad = $tr.find('.md-origin-city');
				}
			}
			if (!city) {
				mdFlagInvalid($tr.find('.md-dest-city'));
				if (!$firstBad) {
					$firstBad = $tr.find('.md-dest-city');
				}
			}
			if (!mode) {
				mdFlagInvalid($tr.find('.md-mode'));
				if (!$firstBad) {
					$firstBad = $tr.find('.md-mode');
				}
			}
			if (!days) {
				mdFlagInvalid($tr.find('.md-days'));
				if (!$firstBad) {
					$firstBad = $tr.find('.md-days');
				}
			}
			if (freight === '') {
				mdFlagInvalid($freight);
				if (!$firstBad) {
					$firstBad = $freight;
				}
			}
			if (tempo === '') {
				mdFlagInvalid($tempo);
				if (!$firstBad) {
					$firstBad = $tempo;
				}
			}
		});
		if (seen === 0) {
			var $firstRow = $('#md_dest_tbody tr.md-row').first();
			mdFlagInvalid($firstRow.find('.md-origin-city'));
			mdFlagInvalid($firstRow.find('.md-dest-city'));
			mdFlagInvalid($firstRow.find('.md-mode'));
			mdFlagInvalid($firstRow.find('.md-days'));
			mdFlagInvalid($firstRow.find('.md-amt[name="md_freight[]"]'));
			mdFlagInvalid($firstRow.find('.md-amt[name="md_tempo[]"]'));
			$firstBad = $firstRow.find('.md-origin-city');
		}
		if ($firstBad && $firstBad.length) {
			var top = $firstBad.offset().top - 140;
			$('html, body').animate({ scrollTop: top > 0 ? top : 0 }, 220);
			setTimeout(function() {
				try {
					$firstBad.trigger('focus');
				} catch (e) { /* ignore */ }
			}, 240);
		}
		return { ok: $('#md_dest_tbody .md-field-error').length === 0, message: '' };
	}
	window.validateMdDestinationRows = validateMdDestinationRows;

	function collectMdRowsFromDom() {
		var rows = [];
		mdIncludedRows().each(function() {
			var $tr = $(this);
			if (!mdRowIsActive($tr)) {
				return;
			}
			rows.push({
				origin_city_id: mdRowFieldVal($tr, '.md-origin-city'),
				city_id: mdRowFieldVal($tr, '.md-dest-city'),
				mode_id: mdRowFieldVal($tr, '.md-mode'),
				vehicle_type_id: mdRowFieldVal($tr, 'select.md-source-road'),
				train_id: mdRowFieldVal($tr, 'select.md-source-train'),
				flight_id: mdRowFieldVal($tr, 'select.md-source-flight'),
				delivery_days: mdRowFieldVal($tr, '.md-days'),
				weight: $.trim($tr.find('.md-weight').val() || ''),
				freight: $.trim($tr.find('.md-amt[name="md_freight[]"]').val() || ''),
				tempo: $.trim($tr.find('.md-amt[name="md_tempo[]"]').val() || '')
			});
		});
		return rows;
	}

	function mdMaxDestinationRows() {
		return parseInt(window.QUOTATION_DEST_MASTER_MAX_ROWS, 10) || 2000;
	}

	function mdDestRowCount() {
		return mdIncludedRows().length;
	}

	function mdBlockIfOverRowLimit() {
		var maxRows = mdMaxDestinationRows();
		if (mdDestRowCount() > maxRows) {
			if (typeof ewToast === 'function') {
				ewToast('Maximum ' + maxRows + ' destination rows allowed.', 'error');
			} else {
				alert('Maximum ' + maxRows + ' destination rows allowed.');
			}
			return true;
		}
		return false;
	}

	function scrollMdRowFromServerMessage(msg) {
		var m = String(msg || '').match(/\brow\s+(\d+)\b/i);
		if (!m) {
			return;
		}
		var idx = parseInt(m[1], 10) - 1;
		if (idx < 0) {
			return;
		}
		if (typeof window.ewMdDestGoToRowIndex === 'function') {
			window.ewMdDestGoToRowIndex(idx);
		}
		var $row = $('#md_dest_tbody tr.md-row').eq(idx);
		if (!$row.length) {
			return;
		}
		clearMdFieldErrors();
		$row.find('input, select').addClass('md-field-error');
		var top = $row.offset().top - 140;
		$('html, body').animate({ scrollTop: top > 0 ? top : 0 }, 220);
	}

	function quotationFormPostData(action, extra) {
		var $form = $('#quotation_form');
		var data = {};
		if (!$form.length) {
			return $.extend(data, extra || {});
		}
		var skipMdArray = /^md_(origin_city_id|city_id|mode_id|vehicle_type_id|train_id|flight_id|delivery_days|weight|freight|tempo)\[\]$/;
		$.each($form.serializeArray(), function(_, item) {
			if (skipMdArray.test(item.name)) {
				return;
			}
			data[item.name] = item.value;
		});
		data.quotation_action = action || data.quotation_action || 'save_draft';
		data.md_rows_json = JSON.stringify(collectMdRowsFromDom());
		if (extra) {
			$.extend(data, extra);
		}
		if ($('#party_id').prop('disabled')) {
			data.party_id = $('#party_id').val() || '';
		}
		if (!isExistingCustomerMode()) {
			data.party_id = '0';
		}
		return data;
	}

	function postQuotation(action, extra, cb) {
		$('#quotation_action').val(action);
		var data = quotationFormPostData(action, extra);
		$.post('save_details.php', data, function(result) {
			if (typeof cb === 'function') {
				cb(result);
			}
		}).fail(function(xhr) {
			if (typeof cb === 'function') {
				cb(xhr.responseText || 'Network error');
			}
		});
	}

	$(function() {
		var masterOnly = !!window.QUOTATION_DEST_MASTER_ONLY;

		function syncCustomerModeUi(clearOpposite) {
			var existing = isExistingCustomerMode();
			$('.ew-customer-new').toggle(!existing);
			$('.ew-customer-existing').toggle(existing);
			$('#party_name').prop('disabled', existing);
			$('#party_id').prop('disabled', !existing);
			if (clearOpposite) {
				if (existing) {
					$('#party_name').val('');
				} else if ($('#party_id').data('select2')) {
					$('#party_id').select2('val', '');
				} else {
					$('#party_id').val('');
				}
			}
			renderPreview();
		}

		$('input[name=customer_mode]').on('change', function() {
			syncCustomerModeUi(true);
		});

		$(document).on('input change', '.pv-bind, #gst_rate, #party_id, #party_name, .md-amt, .md-origin-city, .md-dest-city, .md-mode, .md-source, .md-days, #subject, #quotation_approval, #freight_paid_by, #payment_terms, #cfs_port_factory, #part_number', function() {
			renderPreview();
		});

		$(document).on('change', '.md-mode', function() {
			syncMdRowVehicle($(this).closest('tr.md-row'), true);
			renderPreview();
		});

		function cloneEmptyDestRow() {
			var $tpl = $('#md_row_template tr.md-row').first();
			if (!$tpl.length) {
				return null;
			}
			var $clone = $tpl.clone();
			$clone.find('select').val('');
			$clone.find('input').val('');
			$clone.find('.select2-container').remove();
			$clone.find('select').removeClass('select2-hidden-accessible').removeAttr('data-select2-id').removeAttr('aria-hidden').removeAttr('tabindex');
			return $clone;
		}

		$(document).on('click', '.btn-md-add-row', function(e) {
			e.preventDefault();
			var maxRows = mdMaxDestinationRows();
			if (mdDestRowCount() >= maxRows) {
				if (typeof ewToast === 'function') {
					ewToast('Maximum ' + maxRows + ' destination rows allowed.', 'warning');
				} else {
					alert('Maximum ' + maxRows + ' destination rows allowed.');
				}
				return;
			}
			var $clone = cloneEmptyDestRow();
			if (!$clone) {
				return;
			}
			var $after = $(this).closest('tr.md-row');
			$after.after($clone);
			initMdSelect2($clone);
			syncMdRowVehicle($clone);
			renderPreview();
			window.setTimeout(refreshMdDestTablePagination, 0);
		});

		$(document).on('change input', '#md_dest_tbody .md-origin-city, #md_dest_tbody .md-dest-city, #md_dest_tbody .md-mode, #md_dest_tbody .md-days, #md_dest_tbody .md-amt', function() {
			$(this).removeClass('md-field-error');
		});

		$(document).on('click', '.btn-md-remove-row', function() {
			var $tbody = $('#md_dest_tbody');
			if ($tbody.find('tr.md-row').length <= 1) {
				if (typeof ewToast === 'function') {
					ewToast('At least one destination row is required.', 'warning');
				}
				return;
			}
			$(this).closest('tr.md-row').remove();
			renderPreview();
			window.setTimeout(refreshMdDestTablePagination, 0);
		});

		function resolveDestMasterId() {
			var id = $.trim($('#md_dest_master_id').val() || '');
			if (id) {
				return id;
			}
			var fromWin = window.QUOTATION_DEST_MASTER_SINGLETON_ID;
			if (fromWin) {
				id = String(fromWin);
				$('#md_dest_master_id').val(id);
				return id;
			}
			return '';
		}

		function destroyMdCitySelect2($scope) {
			$scope.find('select.md-origin-city, select.md-dest-city').each(function() {
				var $el = $(this);
				if ($el.hasClass('select2-hidden-accessible') || $el.data('select2')) {
					try {
						$el.select2('destroy');
					} catch (e) { /* ignore */ }
				}
			});
		}

		function applyDestMasterHtml(html) {
			if ($('input[name=md_dest_entry_mode]:checked').val() !== 'master') {
				return;
			}
			var $tbody = $('#md_dest_tbody');
			destroyMdCitySelect2($tbody);
			$tbody.html(html || '');
			mdDestPage = 1;
			window.setTimeout(function() {
				initMdOriginFilterFromDom();
				syncMdVehicleFields();
				$('.loading-page, .form-data-saving').hide();
			}, 0);
		}

		function resetManualDestRows() {
			resetMdOriginFilter();
			var $tbody = $('#md_dest_tbody');
			destroyMdCitySelect2($tbody);
			var $clone = cloneEmptyDestRow();
			if (!$clone) {
				return;
			}
			$tbody.empty().append($clone);
			if ($.fn.select2) {
				initMdSelect2($clone);
			}
			syncMdRowVehicle($clone);
			refreshMdDestTablePagination();
			renderPreview();
		}

		var destMasterLoadXhr = null;
		function loadDestMasterRows(showToast) {
			var masterId = resolveDestMasterId();
			if (!masterId) {
				if (typeof ewToast === 'function') {
					ewToast('Save rows in Quotation Master first.', 'warning');
				}
				return;
			}
			if (destMasterLoadXhr && destMasterLoadXhr.readyState !== 4) {
				destMasterLoadXhr.abort();
			}
			$('.loading-page').show();
			destMasterLoadXhr = $.ajax({
				url: 'fetch_details.php',
				type: 'POST',
				dataType: 'json',
				data: { cmd: 'get_quotation_dest_master_rows', master_id: masterId },
				success: function(data) {
					destMasterLoadXhr = null;
					if ($('input[name=md_dest_entry_mode]:checked').val() !== 'master') {
						return;
					}
					if (!data || !data.ok) {
						alert((data && data.message) || 'Could not load Quotation Master.');
						return;
					}
					if (!data.html || String(data.html).indexOf('md-row') === -1) {
						alert('Quotation Master has no saved rows yet.');
						return;
					}
					applyDestMasterHtml(data.html);
					if (showToast !== false && typeof ewToast === 'function') {
						ewToast('Destination rows loaded.', 'success');
					}
				},
				error: function(xhr, status) {
					destMasterLoadXhr = null;
					if (status === 'abort') {
						return;
					}
					var msg = xhr.responseText || 'Could not load Quotation Master.';
					try {
						var parsed = JSON.parse(xhr.responseText);
						if (parsed && parsed.message) {
							msg = parsed.message;
						}
					} catch (e) { /* use raw */ }
					alert(msg);
				},
				complete: function() {
					$('.loading-page, .form-data-saving').hide();
				}
			});
		}

		$(document).on('click', '#md_dest_pagination .paginate_button[data-page]', function() {
			if (!mdDestPaginationActive()) {
				return;
			}
			var page = $(this).data('page');
			var total = mdDestRowCount();
			var totalPages = Math.max(1, Math.ceil(total / MD_DEST_PAGE_SIZE));
			if (page === 'prev') {
				mdDestPage = Math.max(1, mdDestPage - 1);
			} else if (page === 'next') {
				mdDestPage = Math.min(totalPages, mdDestPage + 1);
			} else {
				mdDestPage = parseInt(page, 10) || 1;
			}
			refreshMdDestTablePagination();
			initMdSelect2VisibleRows();
		});
		$(document).on('change', '#md_dest_page_size', function() {
			MD_DEST_PAGE_SIZE = parseInt($(this).val(), 10) || 25;
			mdDestPage = 1;
			refreshMdDestTablePagination();
			initMdSelect2VisibleRows();
		});

		$('input[name=md_dest_entry_mode]').on('change', function() {
			if ($('input[name=md_dest_entry_mode]:checked').val() === 'master') {
				loadDestMasterRows(false);
				return;
			}
			if (destMasterLoadXhr && destMasterLoadXhr.readyState !== 4) {
				destMasterLoadXhr.abort();
			}
			resetManualDestRows();
		});

		$(document).on('click', '#md_origin_dd_toggle', function(e) {
			e.stopPropagation();
			$('#md_mode_dd').removeClass('is-open');
			$('#md_mode_dd_toggle').attr('aria-expanded', 'false');
			var $dd = $('#md_origin_dd');
			var open = !$dd.hasClass('is-open');
			$dd.toggleClass('is-open', open);
			$(this).attr('aria-expanded', open ? 'true' : 'false');
			if (open) {
				setTimeout(function() {
					$('#md_origin_dd_search').trigger('focus');
				}, 0);
			}
		});

		$(document).on('click', '#md_mode_dd_toggle', function(e) {
			e.stopPropagation();
			$('#md_origin_dd').removeClass('is-open');
			$('#md_origin_dd_toggle').attr('aria-expanded', 'false');
			var $dd = $('#md_mode_dd');
			var open = !$dd.hasClass('is-open');
			$dd.toggleClass('is-open', open);
			$(this).attr('aria-expanded', open ? 'true' : 'false');
			if (open) {
				setTimeout(function() {
					$('#md_mode_dd_search').trigger('focus');
				}, 0);
			}
		});

		$(document).on('click', '#md_origin_dd_panel, #md_mode_dd_panel', function(e) {
			e.stopPropagation();
		});

		$(document).on('click', function() {
			if ($('#md_origin_dd').hasClass('is-open')) {
				$('#md_origin_dd').removeClass('is-open');
				$('#md_origin_dd_toggle').attr('aria-expanded', 'false');
			}
			if ($('#md_mode_dd').hasClass('is-open')) {
				$('#md_mode_dd').removeClass('is-open');
				$('#md_mode_dd_toggle').attr('aria-expanded', 'false');
			}
		});

		$(document).on('keydown', function(e) {
			if (e.key === 'Escape') {
				if ($('#md_origin_dd').hasClass('is-open')) {
					$('#md_origin_dd').removeClass('is-open');
					$('#md_origin_dd_toggle').attr('aria-expanded', 'false').trigger('focus');
				}
				if ($('#md_mode_dd').hasClass('is-open')) {
					$('#md_mode_dd').removeClass('is-open');
					$('#md_mode_dd_toggle').attr('aria-expanded', 'false').trigger('focus');
				}
			}
		});

		$(document).on('input', '#md_origin_dd_search', function() {
			renderMdOriginFilterList();
		});

		$(document).on('input', '#md_mode_dd_search', function() {
			renderMdModeFilterList();
		});

		$(document).on('change', '.md-origin-cb', function() {
			var key = $(this).val();
			if (this.checked) {
				mdSelectedOrigins[key] = true;
			} else {
				delete mdSelectedOrigins[key];
			}
			applyMdOriginFilter();
		});

		$(document).on('change', '.md-mode-cb', function() {
			var key = $(this).val();
			if (this.checked) {
				mdSelectedModes[key] = true;
			} else {
				delete mdSelectedModes[key];
			}
			applyMdOriginFilter();
		});

		$(document).on('click', '#md_origin_select_all', function() {
			for (var i = 0; i < mdOriginCatalog.length; i++) {
				mdSelectedOrigins[mdOriginCatalog[i].key] = true;
			}
			renderMdOriginFilterList();
			applyMdOriginFilter();
		});

		$(document).on('click', '#md_origin_clear_all', function() {
			mdSelectedOrigins = {};
			renderMdOriginFilterList();
			applyMdOriginFilter();
		});

		$(document).on('click', '#md_mode_select_all', function() {
			for (var i = 0; i < mdModeCatalog.length; i++) {
				mdSelectedModes[mdModeCatalog[i].key] = true;
			}
			renderMdModeFilterList();
			applyMdOriginFilter();
		});

		$(document).on('click', '#md_mode_clear_all', function() {
			mdSelectedModes = {};
			renderMdModeFilterList();
			applyMdOriginFilter();
		});

		$(document).on('change', '#md_dest_filter_select', function() {
			applyMdDestinationOverride();
		});

		$(document).on('change', '#md_copy_prev_quote_select', function() {
			var srcQid = $.trim($(this).val() || '');
			if (!srcQid) {
				return;
			}
			$('.loading-page').show();
			$.ajax({
				url: 'fetch_details.php',
				type: 'POST',
				dataType: 'json',
				data: { cmd: 'get_quotation_dest_rows_by_id', quotation_id: srcQid },
				success: function(data) {
					if (!data || !data.ok || !data.html || String(data.html).indexOf('md-row') === -1) {
						alert((data && data.message) || 'Selected quotation has no destination rows.');
						return;
					}
					var $tbody = $('#md_dest_tbody');
					destroyMdCitySelect2($tbody);
					$tbody.html(data.html);
					mdDestPage = 1;
					window.setTimeout(function() {
						initMdOriginFilterFromDom();
						mergeMasterOriginsForEdit();
						syncMdVehicleFields();
						$('.loading-page, .form-data-saving').hide();
						if (typeof ewToast === 'function') {
							ewToast('Copied destination rows from ' + (data.quote_no || 'previous quotation') + '.', 'success');
						}
					}, 0);
				},
				error: function() {
					alert('Could not load rows from selected quotation.');
				},
				complete: function() {
					$('.loading-page, .form-data-saving').hide();
				}
			});
		});

		if (masterOnly) {
			refreshMdDestTablePagination();
			initMdSelect2VisibleRows();
			syncMdVehicleFields();
			$('.loading-page, .form-data-saving').hide();
			return;
		}

		refreshMdDestTablePagination();

		function mergeMasterOriginsForEdit() {
			var masterId = resolveDestMasterId();
			if (!masterId) {
				return;
			}
			$.ajax({
				url: 'fetch_details.php',
				type: 'POST',
				dataType: 'json',
				data: { cmd: 'get_quotation_dest_master_rows', master_id: masterId },
				success: function(data) {
					if (!data || !data.ok || !data.html || String(data.html).indexOf('md-row') === -1) {
						return;
					}
					var savedOriginKeys = {};
					var originMap = {};
					var modeMap = {};
					for (var i = 0; i < mdOriginCatalog.length; i++) {
						savedOriginKeys[mdOriginCatalog[i].key] = true;
						originMap[mdOriginCatalog[i].key] = mdOriginCatalog[i];
					}
					for (var j = 0; j < mdModeCatalog.length; j++) {
						modeMap[mdModeCatalog[j].key] = mdModeCatalog[j];
					}
					var $tmp = $('<table><tbody></tbody></table>').find('tbody').html(data.html);
					var $tbody = $('#md_dest_tbody');
					var destOverrideId = $.trim($('#md_dest_filter_select').val() || '');
					var destOverrideLabel = destOverrideId !== '' ? $.trim($('#md_dest_filter_select option:selected').text() || '') : '';
					var addedAny = false;
					$tmp.find('tr.md-row').each(function() {
						var $tr = $(this);
						var oMeta = mdRowOriginMeta($tr);
						if (!oMeta.key || savedOriginKeys[oMeta.key]) {
							return;
						}
						$tr.attr('data-orig-dest-id', String(mdRowFieldVal($tr, '.md-dest-city') || ''));
						$tr.attr('data-orig-dest-label', mdSelectLabel($tr.find('.md-dest-city'), ''));
						if (destOverrideId !== '') {
							var $sel = $tr.find('select.md-dest-city').first();
							if ($sel.length) {
								if ($sel.find('option[value="' + destOverrideId + '"]').length === 0) {
									$sel.append($('<option></option>').val(destOverrideId).text(destOverrideLabel));
								}
								$sel.val(destOverrideId);
							}
						}
						$tr.addClass('ew-md-origin-excluded');
						$tbody.append($tr);
						addedAny = true;
						if (!originMap[oMeta.key]) {
							originMap[oMeta.key] = { key: oMeta.key, label: oMeta.label, count: 0 };
							mdOriginCatalog.push(originMap[oMeta.key]);
						}
						originMap[oMeta.key].count++;
						var mMeta = mdRowModeMeta($tr);
						if (mMeta.key) {
							if (!modeMap[mMeta.key]) {
								modeMap[mMeta.key] = { key: mMeta.key, label: mMeta.label, count: 0 };
								mdModeCatalog.push(modeMap[mMeta.key]);
								mdSelectedModes[mMeta.key] = true;
							}
							modeMap[mMeta.key].count++;
						}
					});
					if (!addedAny) {
						return;
					}
					mdOriginCatalog.sort(function(a, b) {
						return a.label.localeCompare(b.label);
					});
					mdModeCatalog.sort(function(a, b) {
						return a.label.localeCompare(b.label);
					});
					mdOriginFilterActive = mdOriginCatalog.length > 0;
					$('#md_origin_filter_wrap .md-filter-only-item').toggle(mdOriginFilterActive);
					$('#md_mode_dd').toggle(mdOriginFilterActive && mdModeCatalog.length > 0);
					$('#md_filter_bar_label').text(mdOriginFilterActive ? 'Filter by Origin, Destination & Mode / Copy Previous' : 'Copy from previous quotation');
					renderMdOriginFilterList();
					renderMdModeFilterList();
					applyMdOriginFilter();
					syncMdVehicleFields();
				}
			});
		}

		// Always initialize the "Copy from previous quotation" dropdown (works in Manual, Master, and Edit modes).
		if ($('#md_copy_prev_quote_select').length && $.fn.select2 && !$('#md_copy_prev_quote_select').data('select2')) {
			$('#md_copy_prev_quote_select').select2({ placeholder: 'Copy from previous quotation...', allowClear: true, width: '100%' });
		}

		// New quotation: if "Pre-filled from Quotation Master" is selected, load a copy (never mutates master).
		if ($('input[name=md_dest_entry_mode]:checked').val() === 'master' && resolveDestMasterId()) {
			loadDestMasterRows(false);
		} else if ($('input[name=md_dest_entry_mode]').length === 0 && $('#md_origin_filter_wrap').length) {
			// Editing an existing quotation: initialize Origin, Destination & Mode dropdowns from saved rows,
			// then merge remaining Quotation Master origins as unchecked so they can be added on demand.
			initMdOriginFilterFromDom();
			mergeMasterOriginsForEdit();
		}

		$('#btn_quotation_preview').on('click', function() {
			openQuotationPreviewModal();
		});

		$('.btn-quotation-action').on('click', function() {
			var action = $(this).data('action');
			var $btn = $(this);
			if (!validateMdDestinationRows().ok) {
				$('#response').hide();
				return;
			}
			if (mdBlockIfOverRowLimit()) {
				$('#response').hide();
				return;
			}
			$btn.prop('disabled', true);
			postQuotation(action, {}, function(result) {
				$btn.prop('disabled', false);
				var data;
				try {
					data = typeof result === 'string' ? JSON.parse(result) : result;
				} catch (e) {
					$('#response .message').text(result || 'Save failed.');
					$('#response').show();
					return;
				}
				if (data.ok && data.quotation_id) {
					if (typeof ewToast === 'function') {
						ewToast(data.message || 'Saved.', 'success');
					}
					window.location.href = (window.QUOTATION_RETURN_PAGE || 'quotation_consignor_multi_dest.php') + '?id=' + data.quotation_id;
					return;
				}
				var errMsg = data.message || 'Save failed.';
				$('#response .message').text(errMsg);
				$('#response').show();
				scrollMdRowFromServerMessage(errMsg);
			});
		});

		var pendingWorkflow = '';
		$('.btn-quotation-workflow').on('click', function() {
			pendingWorkflow = $(this).data('action');
			if (pendingWorkflow === 'reject') {
				$('#reject_remarks').val('');
				ewV2OpenModal('rejectQuotationModal');
				return;
			}
			runWorkflow(pendingWorkflow, '');
		});

		$('#confirm_reject').on('click', function() {
			var rem = $.trim($('#reject_remarks').val());
			if (!rem) {
				alert('Enter rejection remarks.');
				return;
			}
			ewV2CloseModal('rejectQuotationModal');
			runWorkflow('reject', rem);
		});

		function runWorkflow(action, remarks) {
			$('.form-data-saving').show();
			$('.btn-quotation-workflow, .btn-quotation-action').prop('disabled', true);
			$.ajax({
				url: 'save_details.php',
				type: 'POST',
				dataType: 'json',
				timeout: 120000,
				data: {
					form_name: 'rate_quotation_workflow',
					quotation_id: $('#quotation_id').val(),
					workflow_action: action,
					workflow_remarks: remarks
				},
				success: function(data) {
					if (data && data.ok) {
						if (typeof ewToast === 'function') {
							ewToast(data.message || 'Updated.', 'success');
						}
						setTimeout(function() { location.reload(); }, 900);
						return;
					}
					$('.form-data-saving').hide();
					$('.btn-quotation-workflow, .btn-quotation-action').prop('disabled', false);
					alert((data && data.message) || 'Action failed.');
				},
				error: function(xhr) {
					$('.form-data-saving').hide();
					$('.btn-quotation-workflow, .btn-quotation-action').prop('disabled', false);
					alert(xhr.responseText || 'Action failed.');
				}
			});
		}

		if ($.fn.select2) {
			if ($('#party_id').length) {
				$('#party_id').select2({ width: '100%', allowClear: true, placeholder: 'Select consignor' });
				$('#party_id').on('change', function() {
					var id = $(this).val();
					if (!id) {
						return;
					}
					$.getJSON('fetch_details.php', { cmd: 'get_client_details', tbl_id: id }, function(row) {
						if (!row) {
							return;
						}
						$('#attn_name').val(row.contact_person || '');
						$('#party_email').val(row.email || row.email1 || '');
						$('#party_mobile').val(row.contact_no || row.contact_no1 || '');
						renderPreview();
					});
				});
			}
			initMdSelect2($('#md_dest_tbody'));
		}

		syncMdVehicleFields();
		syncCustomerModeUi(false);
		recalcTotals();
		renderPreview();
	});
})(jQuery);
