(function($) {
	'use strict';

	var DEST_PAGE_SIZE = 25;
	var destMasterPage = 1;

	function mdFieldVal($tr, selector) {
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

	function collectDestMasterRows() {
		var rows = [];
		$('#md_dest_tbody tr.md-row').each(function() {
			var $tr = $(this);
			rows.push({
				origin_city_id: mdFieldVal($tr, '.md-origin-city'),
				city_id: mdFieldVal($tr, '.md-dest-city'),
				mode_id: mdFieldVal($tr, '.md-mode'),
				vehicle_type_id: mdFieldVal($tr, 'select.md-source-road'),
				train_id: mdFieldVal($tr, 'select.md-source-train'),
				flight_id: mdFieldVal($tr, 'select.md-source-flight'),
				delivery_days: mdFieldVal($tr, '.md-days'),
				weight: $.trim($tr.find('.md-weight').val() || ''),
				freight: $.trim($tr.find('.md-amt[name="md_freight[]"]').val() || ''),
				tempo: $.trim($tr.find('.md-amt[name="md_tempo[]"]').val() || '')
			});
		});
		return rows;
	}

	function initDestMasterStickyActions() {
		var $table = $('#md_dest_table');
		if (!$table.length) {
			return;
		}
		$table.addClass('ew-form-drag-table');
		$table.find('thead th.md-row-actions, tbody td.md-row-actions').addClass('col-actions');
		if (typeof window.ewInitTableScroll === 'function') {
			window.ewInitTableScroll();
		}
	}

	function destMasterPaginateHtml(totalPages) {
		if (totalPages <= 1) {
			return '';
		}
		var html = '';
		html += '<button type="button" class="paginate_button md-dest-pager-btn" data-page="prev"' + (destMasterPage <= 1 ? ' disabled' : '') + '>Previous</button>';

		var leftGap = false;
		var rightGap = false;
		var p;
		for (p = 1; p <= totalPages; p++) {
			var near = Math.abs(p - destMasterPage) <= 1;
			var edge = p === 1 || p === totalPages;
			if (totalPages <= 7 || edge || near) {
				var cls = 'paginate_button md-dest-pager-btn' + (p === destMasterPage ? ' paginate_active' : '');
				html += '<button type="button" class="' + cls + '" data-page="' + p + '">' + p + '</button>';
				continue;
			}
			if (p < destMasterPage && !leftGap) {
				html += '<span class="paginate_button paginate_ellipsis">…</span>';
				leftGap = true;
			} else if (p > destMasterPage && !rightGap) {
				html += '<span class="paginate_button paginate_ellipsis">…</span>';
				rightGap = true;
			}
		}

		html += '<button type="button" class="paginate_button md-dest-pager-btn" data-page="next"' + (destMasterPage >= totalPages ? ' disabled' : '') + '>Next</button>';
		return html;
	}

	function refreshDestMasterPagination() {
		if (!window.QUOTATION_DEST_MASTER_ONLY) {
			return;
		}
		var $rows = $('#md_dest_tbody tr.md-row');
		var total = $rows.length;
		var pageSize = DEST_PAGE_SIZE;
		var totalPages = Math.max(1, Math.ceil(total / pageSize));
		if (destMasterPage > totalPages) {
			destMasterPage = totalPages;
		}
		if (destMasterPage < 1) {
			destMasterPage = 1;
		}
		var start = (destMasterPage - 1) * pageSize;
		var end = start + pageSize;
		$rows.each(function(i) {
			$(this).toggleClass('ew-dest-master-page-hidden', !(i >= start && i < end));
		});
		var from = total === 0 ? 0 : start + 1;
		var to = Math.min(end, total);
		$('#md_dest_pager_info').text('Showing ' + from + ' to ' + to + ' of ' + total + ' entries');
		$('#md_dest_pagination').html(destMasterPaginateHtml(totalPages));
	}

	window.refreshDestMasterPagination = refreshDestMasterPagination;

	$(function() {
		if (!window.QUOTATION_DEST_MASTER_ONLY) {
			return;
		}

		var $size = $('#md_dest_page_size');
		if ($size.length) {
			DEST_PAGE_SIZE = parseInt($size.val(), 10) || 25;
		}

		initDestMasterStickyActions();
		refreshDestMasterPagination();

		$(document).on('click', '.btn-md-add-row, .btn-md-remove-row', function() {
			window.setTimeout(refreshDestMasterPagination, 0);
			window.setTimeout(initDestMasterStickyActions, 50);
		});

		$(document).on('click', '#md_dest_pagination .paginate_button[data-page]', function() {
			var page = $(this).data('page');
			var total = $('#md_dest_tbody tr.md-row').length;
			var totalPages = Math.max(1, Math.ceil(total / DEST_PAGE_SIZE));
			if (page === 'prev') {
				destMasterPage = Math.max(1, destMasterPage - 1);
			} else if (page === 'next') {
				destMasterPage = Math.min(totalPages, destMasterPage + 1);
			} else {
				destMasterPage = parseInt(page, 10) || 1;
			}
			refreshDestMasterPagination();
		});
		$(document).on('change', '#md_dest_page_size', function() {
			DEST_PAGE_SIZE = parseInt($(this).val(), 10) || 25;
			destMasterPage = 1;
			refreshDestMasterPagination();
		});

		function saveDestMaster($btn, forceReplace) {
			var maxRows = parseInt(window.QUOTATION_DEST_MASTER_MAX_ROWS, 10) || 2000;
			var rowCount = $('#md_dest_tbody tr.md-row').length;
			if (rowCount > maxRows) {
				alert('Maximum ' + maxRows + ' destination rows allowed.');
				return;
			}
			if (typeof window.validateMdDestinationRows === 'function') {
				var destCheck = window.validateMdDestinationRows();
				if (!destCheck.ok) {
					var $badRow = $('#md_dest_tbody tr.md-row').has('.md-field-error').first();
					if ($badRow.length) {
						var badIdx = $('#md_dest_tbody tr.md-row').index($badRow);
						destMasterPage = Math.floor(badIdx / DEST_PAGE_SIZE) + 1;
						refreshDestMasterPagination();
					}
					$('#response').hide();
					return;
				}
			}
			$btn.prop('disabled', true);
			$('#response').hide();
			var postData = {
				form_name: 'save_quotation_dest_master',
				master_id: $('#master_id').val() || '',
				md_rows_json: JSON.stringify(collectDestMasterRows())
			};
			if (forceReplace) {
				postData.force_replace_master = 1;
			}
			$.ajax({
				url: 'save_details.php',
				type: 'POST',
				dataType: 'json',
				data: postData,
				success: function(data) {
					$btn.prop('disabled', false);
					if (data && data.ok) {
						if (data.master_id) {
							$('#master_id').val(data.master_id);
						}
						if (typeof ewToast === 'function') {
							ewToast('Saved. Master rows stay when you use other quotations.', 'success');
						}
						return;
					}
					if (data && data.needs_confirm) {
						var msg = (data.message || 'This will remove some saved destination rows.')
							+ '\n\nClick OK only if you intentionally removed those rows.';
						if (window.confirm(msg)) {
							saveDestMaster($btn, true);
						}
						return;
					}
					$('#response .message').text((data && data.message) || 'Save failed.');
					$('#response').show();
				},
				error: function(xhr) {
					$btn.prop('disabled', false);
					var msg = 'Save failed.';
					try {
						var parsed = JSON.parse(xhr.responseText || '');
						if (parsed && parsed.message) {
							msg = parsed.message;
						}
					} catch (e) {
						var raw = $.trim(xhr.responseText || '');
						if (raw !== '' && raw.length < 400) {
							msg = raw;
						}
					}
					$('#response .message').text(msg);
					$('#response').show();
				}
			});
		}

		$(document).on('click', '.btn-save-dest-master', function() {
			saveDestMaster($(this));
		});
	});
})(jQuery);