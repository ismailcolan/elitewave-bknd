<?php
require_once dirname(__DIR__, 3) . '/include/connect.php';
require_once EW_WEB_ROOT . '/include/function.php';
require_once EW_WEB_ROOT . '/include/public_website_helpers.php';

$rows = public_website_faq_list($conn, false);
?>
<!DOCTYPE html>
<html>
<head>
    <?php include EW_WEB_ROOT . '/include/title.php'; ?>
    <?php include EW_WEB_ROOT . '/include/css_js.php'; ?>
    <meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" name="viewport">
</head>
<body class="page-header-fixed bg-1">
<div class="modal-shiftfix">
    <div class="navbar navbar-fixed-top scroll-hide">
        <?php require_once EW_WEB_ROOT . '/include/header.php'; require_once EW_WEB_ROOT . '/include/menu.php'; ?>
    </div>
    <div class="container-fluid main-content new_dpt_bottom">
        <div class="row">
            <div class="col-md-12">
                <div class="ew-page-v2">
                    <div class="ew-page-head">
                        <div class="ew-page-head-left">
                            <h1 class="ew-page-title">Website — FAQs</h1>
                            <p class="ew-page-subtitle">Questions shown on the public FAQ page (elitewave360.in/faq).</p>
                        </div>
                        <div class="ew-page-head-right">
                            <a href="website_settings.php" class="ew-btn-v2">Company story &amp; content</a>
                            <button type="button" class="ew-btn-v2 ew-btn-v2-primary" id="btnAddFaq">Add FAQ</button>
                        </div>
                    </div>
                    <div class="ew-card ew-erp-list">
                        <div class="ew-table-wrap widget-content padded clearfix">
                            <table class="table table-bordered table-striped" id="websiteFaqTable">
                                <thead>
                                    <tr>
                                        <th style="width:5%">#</th>
                                        <th style="width:12%">Category</th>
                                        <th style="width:32%">Question</th>
                                        <th style="width:8%">Order</th>
                                        <th style="width:8%">Status</th>
                                        <th style="width:12%">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($rows as $i => $row) { ?>
                                    <tr data-faq-id="<?php echo (int) $row['id']; ?>">
                                        <td class="text-center"><?php echo $i + 1; ?></td>
                                        <td><?php echo htmlspecialchars($row['category']); ?></td>
                                        <td><?php echo htmlspecialchars($row['question']); ?></td>
                                        <td class="text-center"><?php echo (int) $row['sort_order']; ?></td>
                                        <td class="text-center"><?php echo (int) $row['status'] === 0 ? 'Live' : 'Hidden'; ?></td>
                                        <td class="actions center-content">
                                            <a href="#" class="table-actions btn-edit-faq" data-id="<?php echo (int) $row['id']; ?>" title="Edit"><i class="fa fa-pencil"></i></a>
                                            <a href="#" class="table-actions btn-toggle-faq" data-id="<?php echo (int) $row['id']; ?>" data-status="<?php echo (int) $row['status']; ?>" title="Toggle"><i class="fa fa-power-off"></i></a>
                                            <a href="#" class="table-actions btn-del-faq" data-id="<?php echo (int) $row['id']; ?>" title="Delete"><i class="fa fa-trash-o"></i></a>
                                        </td>
                                    </tr>
                                <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php require_once EW_WEB_ROOT . '/include/footer.php'; ?>
    </div>
</div>

<div class="modal fade" id="faqModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title" id="faqModalTitle">FAQ</h4>
            </motiondiv>
            <div class="modal-body">
                <form id="faqForm">
                    <input type="hidden" name="form_name" id="faq_form_name" value="add_website_faq">
                    <input type="hidden" name="faq_id" id="faq_id" value="">
                    <div class="form-group">
                        <label>Category</label>
                        <input type="text" class="form-control" name="category" id="faq_category" value="general">
                    </div>
                    <div class="form-group">
                        <label>Question</label>
                        <input type="text" class="form-control" name="question" id="faq_question" required>
                    </div>
                    <div class="form-group">
                        <label>Answer</label>
                        <textarea class="form-control" name="answer" id="faq_answer" rows="6" required></textarea>
                    </div>
                    <div class="form-group">
                        <label>Sort order</label>
                        <input type="number" class="form-control" name="sort_order" id="faq_sort_order" value="0">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="btnSaveFaq">Save</button>
            </div>
        </div>
    </div>
</div>

<script>
$(function () {
    $('#btnAddFaq').on('click', function () {
        $('#faqModalTitle').text('Add FAQ');
        $('#faq_form_name').val('add_website_faq');
        $('#faq_id').val('');
        $('#faqForm')[0].reset();
        $('#faq_category').val('general');
        $('#faqModal').modal('show');
    });

    $('.btn-edit-faq').on('click', function (e) {
        e.preventDefault();
        var id = $(this).data('id');
        $.get('fetch_details.php', { cmd: 'get_website_faq', faq_id: id }, function (row) {
            if (!row || !row.faq_id) return;
            $('#faqModalTitle').text('Edit FAQ');
            $('#faq_form_name').val('edit_website_faq');
            $('#faq_id').val(row.faq_id);
            $('#faq_category').val(row.category || 'general');
            $('#faq_question').val(row.question || '');
            $('#faq_answer').val(row.answer || '');
            $('#faq_sort_order').val(row.sort_order || 0);
            $('#faqModal').modal('show');
        }, 'json');
    });

    $('#btnSaveFaq').on('click', function () {
        $.post('save_details.php', $('#faqForm').serialize(), function (res) {
            if (res && res.status) {
                location.reload();
            } else {
                alert((res && res.message) ? res.message : 'Save failed');
            }
        }, 'json');
    });

    $('.btn-toggle-faq').on('click', function (e) {
        e.preventDefault();
        var $a = $(this);
        $.post('save_details.php', {
            form_name: 'toggle_website_faq',
            faq_id: $a.data('id'),
            status: $a.data('status')
        }, function (res) {
            if (res && res.status) location.reload();
        }, 'json');
    });

    $('.btn-del-faq').on('click', function (e) {
        e.preventDefault();
        if (!confirm('Delete this FAQ?')) return;
        var id = $(this).data('id');
        $.post('save_details.php', { form_name: 'del_website_faq', faq_id: id }, function (res) {
            if (res && res.status) location.reload();
        }, 'json');
    });
});
</script>
</body>
</html>