<?php
require_once dirname(__DIR__, 3) . '/include/connect.php';
require_once EW_WEB_ROOT . '/include/function.php';
require_once EW_WEB_ROOT . '/include/public_website_helpers.php';

$content = public_website_content_map($conn);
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
                            <h1 class="ew-page-title">Website — Content</h1>
                            <p class="ew-page-subtitle">Company story and about-page text on the public site.</p>
                        </div>
                        <div class="ew-page-head-right">
                            <a href="website_faq_list.php" class="ew-btn-v2">Manage FAQs</a>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="ew-card">
                                <h2 class="ew-card-section-title">About &amp; story</h2>
                                <form id="websiteContentForm">
                                    <input type="hidden" name="form_name" value="save_website_content">
                                    <div class="form-group">
                                        <label>Founded year (display)</label>
                                        <input type="text" class="form-control" name="founded_year" value="<?php echo htmlspecialchars($content['founded_year'] ?? ''); ?>">
                                    </div>
                                    <div class="form-group">
                                        <label>Short line (homepage / cards)</label>
                                        <textarea class="form-control" name="company_story_short" rows="2"><?php echo htmlspecialchars($content['company_story_short'] ?? ''); ?></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label>Company story (About page)</label>
                                        <textarea class="form-control" name="company_story" rows="6"><?php echo htmlspecialchars($content['company_story'] ?? ''); ?></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label>Mission</label>
                                        <textarea class="form-control" name="mission" rows="4"><?php echo htmlspecialchars($content['mission'] ?? ''); ?></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label>Vision</label>
                                        <textarea class="form-control" name="vision" rows="4"><?php echo htmlspecialchars($content['vision'] ?? ''); ?></textarea>
                                    </div>
                                    <button type="button" class="ew-btn-v2 ew-btn-v2-primary" id="btnSaveContent">Save content</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php require_once EW_WEB_ROOT . '/include/footer.php'; ?>
    </div>
</div>
<script>
$('#btnSaveContent').on('click', function () {
    $.post('save_details.php', $('#websiteContentForm').serialize(), function (res) {
        alert((res && res.message) ? res.message : 'Saved');
    }, 'json');
});
</script>
</body>
</html>