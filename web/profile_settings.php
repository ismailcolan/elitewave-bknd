<?php
require_once('include/connect.php');
require_once('include/function.php');
require_once('include/user_profile_helpers.php');

$ew_ps_profile = ew_user_profile_get($conn, (int) ($_SESSION['user_id'] ?? 0));
$ew_ps_roles = array('AD' => 'Administrator', 'USER' => 'User', 'DR' => 'Driver', 'CL' => 'Client');
$ew_ps_role_key = $ew_ps_profile['role'] ?? ($_SESSION['role'] ?? '');
$ew_ps_role = $ew_ps_roles[$ew_ps_role_key] ?? 'User';
$ew_ps_name = trim((string) ($ew_ps_profile['display_name'] ?? ''));
$ew_ps_initials = ew_user_profile_normalize_initials($ew_ps_profile['avatar_initials'] ?? '', 'U');
$ew_ps_avatar_type = ($ew_ps_profile['avatar_type'] ?? 'initial') === 'image' ? 'image' : 'initial';
$ew_ps_avatar_color = ew_user_profile_normalize_color($ew_ps_profile['avatar_color'] ?? '#06416F');
$ew_ps_avatar_image = trim((string) ($ew_ps_profile['avatar_image'] ?? ''));
$ew_ps_doj = trim((string) ($ew_ps_profile['created_at'] ?? ''));
$ew_ps_random_colors = ew_user_profile_random_colors();
function ew_ps_e($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include('include/title.php'); ?>
    <?php include('include/css_js.php'); ?>
    <meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" name="viewport">
</head>
<body class="page-header-fixed bg-1">
    <div class="modal-shiftfix">
        <div class="navbar navbar-fixed-top scroll-hide">
            <?php
            require_once('include/header.php');
            require_once('include/menu.php');
            ?>
        </div>
        <div class="container-fluid main-content">
            <div class="row">
                <div class="col-md-12">
                    <div class="ew-page-v2">
                        <div class="ew-page-head">
                            <div class="ew-page-head-left">
                                <a href="dashboard.php" class="ew-back-btn" onclick="if (document.referrer && document.referrer.indexOf(location.host) !== -1) { history.back(); return false; }" aria-label="Back"><i class="fa fa-arrow-left"></i></a>
                                <div>
                                    <h1 class="ew-page-title">Profile Settings</h1>
                                    <p class="ew-page-desc">Manage your profile, security and interface preferences.</p>
                                </div>
                            </div>
                        </div>

                        <div class="ew-settings">
                            <!-- Profile -->
                            <section class="ew-settings-card" id="profile" aria-labelledby="ewPsProfile">
                                <h2 class="ew-settings-h" id="ewPsProfile">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                                    Profile
                                </h2>
                                <p class="ew-settings-sub">Your account details as set by your administrator.</p>
                                <div class="ew-settings-box">
                                    <div class="ew-profile-top">
                                        <span id="ewProfileAvatarPreview"><?php echo ew_user_avatar_html($ew_ps_profile); ?></span>
                                        <div class="ew-profile-id">
                                            <span class="ew-profile-name"><?php echo ew_ps_e($ew_ps_name); ?></span>
                                            <?php if (!empty($ew_ps_profile['email'])): ?><span class="ew-profile-line"><?php echo ew_ps_e($ew_ps_profile['email']); ?></span><?php endif; ?>
                                            <?php if ($ew_ps_doj !== ''): ?><span class="ew-profile-line ew-profile-doj">DOJ — <?php echo ew_ps_e($ew_ps_doj); ?></span><?php endif; ?>
                                        </div>
                                        <span class="ew-role-pill"><?php echo ew_ps_e($ew_ps_role); ?></span>
                                    </div>
                                    <dl class="ew-profile-grid">
                                        <div><dt>Name</dt><dd><?php echo ew_ps_e($ew_ps_name); ?></dd></div>
                                        <div><dt>Email</dt><dd><?php echo !empty($ew_ps_profile['email']) ? ew_ps_e($ew_ps_profile['email']) : '—'; ?></dd></div>
                                        <div><dt>Mobile</dt><dd><?php echo trim((string) ($ew_ps_profile['contact_no'] ?? '')) !== '' ? ew_ps_e($ew_ps_profile['contact_no']) : '—'; ?></dd></div>
                                        <div><dt>Role</dt><dd><?php echo ew_ps_e($ew_ps_role); ?></dd></div>
                                    </dl>
                                </div>

                                <form id="ewProfileAvatarForm" class="ew-avatar-editor" enctype="multipart/form-data" autocomplete="off">
                                    <input type="hidden" name="avatar_type" id="ewAvatarType" value="<?php echo ew_ps_e($ew_ps_avatar_type); ?>">
                                    <p class="ew-avatar-editor-label">Avatar Type</p>
                                    <div class="ew-avatar-type-toggle" role="radiogroup" aria-label="Avatar type">
                                        <button type="button" class="ew-avatar-type-btn<?php echo $ew_ps_avatar_type === 'initial' ? ' is-active' : ''; ?>" data-ew-avatar-type="initial" role="radio" aria-checked="<?php echo $ew_ps_avatar_type === 'initial' ? 'true' : 'false'; ?>">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7V4h3M4 17v3h3M17 4h3v3M20 17v3h-3"/><path d="M9 12h6"/></svg>
                                            Initial
                                        </button>
                                        <button type="button" class="ew-avatar-type-btn<?php echo $ew_ps_avatar_type === 'image' ? ' is-active' : ''; ?>" data-ew-avatar-type="image" role="radio" aria-checked="<?php echo $ew_ps_avatar_type === 'image' ? 'true' : 'false'; ?>">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="10" r="1.5"/><path d="m3 16 5-5 4 4 6-7 3 3"/></svg>
                                            Image
                                        </button>
                                    </div>

                                    <div class="ew-avatar-panel ew-avatar-panel--initial" id="ewAvatarPanelInitial"<?php echo $ew_ps_avatar_type === 'image' ? ' hidden' : ''; ?>>
                                        <div class="ew-avatar-field">
                                            <label for="ewAvatarInitials">Initial</label>
                                            <input type="text" class="form-control ew-avatar-input" id="ewAvatarInitials" name="avatar_initials" maxlength="3" value="<?php echo ew_ps_e($ew_ps_initials); ?>">
                                        </div>
                                        <div class="ew-avatar-color-wrap">
                                            <div class="ew-avatar-color-head">
                                                <label for="ewAvatarColor">Color</label>
                                                <button type="button" class="ew-avatar-randomize" id="ewAvatarRandomize">Randomize</button>
                                            </div>
                                            <div class="ew-avatar-color-field">
                                                <input type="text" class="form-control ew-avatar-input ew-avatar-color-text" id="ewAvatarColor" name="avatar_color" value="<?php echo ew_ps_e($ew_ps_avatar_color); ?>" maxlength="7" pattern="#?[0-9A-Fa-f]{6}">
                                                <span class="ew-avatar-color-swatch" id="ewAvatarColorSwatch" style="background:<?php echo ew_ps_e($ew_ps_avatar_color); ?>;"></span>
                                                <input type="color" class="ew-avatar-color-picker" id="ewAvatarColorPicker" value="<?php echo ew_ps_e($ew_ps_avatar_color); ?>" aria-label="Pick color">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="ew-avatar-panel ew-avatar-panel--image" id="ewAvatarPanelImage"<?php echo $ew_ps_avatar_type === 'initial' ? ' hidden' : ''; ?>>
                                        <div class="ew-avatar-upload-row">
                                            <?php if ($ew_ps_avatar_image !== ''): ?>
                                                <img src="<?php echo ew_ps_e($ew_ps_avatar_image); ?>" alt="" class="ew-avatar-upload-preview" id="ewAvatarUploadPreview">
                                            <?php else: ?>
                                                <img src="" alt="" class="ew-avatar-upload-preview" id="ewAvatarUploadPreview" hidden>
                                            <?php endif; ?>
                                            <div class="ew-avatar-file-wrap">
                                                <label class="ew-avatar-file-label ew-btn-v2 ew-btn-v2-outline" for="ewAvatarFile">Choose image</label>
                                                <input type="file" id="ewAvatarFile" name="avatar_image" accept="image/jpeg,image/png,image/webp,image/gif" class="ew-avatar-file-input">
                                                <p class="ew-avatar-file-hint">JPG, PNG, WebP or GIF — max 2 MB.</p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="ew-profile-save-bar">
                                        <button type="button" class="ew-btn-v2 ew-btn-v2-outline" id="ewProfileAvatarCancel">Cancel</button>
                                        <button type="submit" class="ew-btn-v2 ew-btn-v2-primary" id="ewProfileAvatarSave">Save Changes</button>
                                    </div>
                                </form>
                            </section>

                            <!-- Password -->
                            <section class="ew-settings-card" id="password" aria-labelledby="ewPsPassword">
                                <h2 class="ew-settings-h" id="ewPsPassword">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                                    Password
                                </h2>
                                <p class="ew-settings-sub">Manage your account password and keep your login secure.</p>
                                <div class="ew-settings-box ew-pass-row">
                                    <div>
                                        <div class="ew-pass-dots" aria-label="Password hidden">••••••••••••</div>
                                        <div class="ew-pass-note">Use a password you don't use anywhere else.</div>
                                    </div>
                                    <a class="ew-link-btn" href="change_password.php">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="7.5" cy="15.5" r="4.5"/><path d="m10.7 12.3 9.3-9.3M17 6l3 3M14 9l2 2"/></svg>
                                        Change Password
                                    </a>
                                </div>
                            </section>

                            <!-- Appearance -->
                            <section class="ew-settings-card" id="appearance" aria-labelledby="ewPsAppearance">
                                <h2 class="ew-settings-h" id="ewPsAppearance">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="13.5" cy="6.5" r="1.2"/><circle cx="17.5" cy="10.5" r="1.2"/><circle cx="8.5" cy="7.5" r="1.2"/><circle cx="6.5" cy="12.5" r="1.2"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.93 0 1.65-.75 1.65-1.69 0-.44-.18-.84-.44-1.13-.29-.29-.44-.65-.44-1.13a1.64 1.64 0 0 1 1.67-1.67h2c3.05 0 5.56-2.5 5.56-5.55C21.97 6.01 17.46 2 12 2z"/></svg>
                                    Appearance
                                </h2>
                                <p class="ew-settings-sub">Choose the colour mode for the interface. Current: <b data-ew-theme-current>Elite Light</b></p>
                                <div class="ew-settings-box">
                                    <?php include __DIR__ . '/include/ew_theme_mode_cards.php'; ?>
                                </div>
                            </section>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php require_once('include/footer.php'); ?>
    <script>
    (function () {
        var form = document.getElementById('ewProfileAvatarForm');
        if (!form) { return; }
        var palette = <?php echo json_encode($ew_ps_random_colors); ?>;
        var saved = {
            avatar_type: <?php echo json_encode($ew_ps_avatar_type); ?>,
            avatar_initials: <?php echo json_encode($ew_ps_initials); ?>,
            avatar_color: <?php echo json_encode($ew_ps_avatar_color); ?>,
            avatar_image: <?php echo json_encode($ew_ps_avatar_image); ?>
        };

        var typeInput = document.getElementById('ewAvatarType');
        var initialsInput = document.getElementById('ewAvatarInitials');
        var colorInput = document.getElementById('ewAvatarColor');
        var colorPicker = document.getElementById('ewAvatarColorPicker');
        var colorSwatch = document.getElementById('ewAvatarColorSwatch');
        var panelInitial = document.getElementById('ewAvatarPanelInitial');
        var panelImage = document.getElementById('ewAvatarPanelImage');
        var fileInput = document.getElementById('ewAvatarFile');
        var uploadPreview = document.getElementById('ewAvatarUploadPreview');
        var previewHost = document.getElementById('ewProfileAvatarPreview');

        function normalizeHex(v) {
            v = String(v || '').trim();
            if (v.charAt(0) !== '#') { v = '#' + v; }
            if (!/^#[0-9A-Fa-f]{6}$/.test(v)) { return saved.avatar_color; }
            return v.toUpperCase();
        }

        function syncColorUi() {
            var c = normalizeHex(colorInput.value);
            colorInput.value = c;
            colorPicker.value = c;
            colorSwatch.style.background = c;
            refreshMainPreview();
        }

        function setAvatarType(type) {
            type = type === 'image' ? 'image' : 'initial';
            typeInput.value = type;
            document.querySelectorAll('[data-ew-avatar-type]').forEach(function (btn) {
                var on = btn.getAttribute('data-ew-avatar-type') === type;
                btn.classList.toggle('is-active', on);
                btn.setAttribute('aria-checked', on ? 'true' : 'false');
            });
            panelInitial.hidden = type !== 'initial';
            panelImage.hidden = type !== 'image';
            refreshMainPreview();
        }

        function refreshMainPreview() {
            if (typeInput.value === 'image') {
                var src = uploadPreview && uploadPreview.src && !uploadPreview.hidden ? uploadPreview.src : (saved.avatar_image || '');
                if (src) {
                    previewHost.innerHTML = '<span class="ew-acct-avatar ew-acct-avatar--photo"><img src="' + src.replace(/"/g, '&quot;') + '" alt=""></span>';
                    return;
                }
            }
            var init = (initialsInput.value || 'U').toUpperCase().replace(/[^A-Z]/g, '').slice(0, 3) || 'U';
            var col = normalizeHex(colorInput.value);
            previewHost.innerHTML = '<span class="ew-acct-avatar" style="background:' + col + ';" aria-hidden="true">' + init + '</span>';
        }

        document.querySelectorAll('[data-ew-avatar-type]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                setAvatarType(btn.getAttribute('data-ew-avatar-type'));
            });
        });

        initialsInput.addEventListener('input', function () {
            initialsInput.value = initialsInput.value.toUpperCase().replace(/[^A-Z]/g, '').slice(0, 3);
            refreshMainPreview();
        });
        colorInput.addEventListener('input', syncColorUi);
        colorPicker.addEventListener('input', function () {
            colorInput.value = colorPicker.value.toUpperCase();
            syncColorUi();
        });
        document.getElementById('ewAvatarRandomize').addEventListener('click', function () {
            colorInput.value = palette[Math.floor(Math.random() * palette.length)];
            syncColorUi();
        });

        fileInput.addEventListener('change', function () {
            var f = fileInput.files && fileInput.files[0];
            if (!f) { return; }
            var reader = new FileReader();
            reader.onload = function () {
                uploadPreview.src = reader.result;
                uploadPreview.hidden = false;
                refreshMainPreview();
            };
            reader.readAsDataURL(f);
        });

        document.getElementById('ewProfileAvatarCancel').addEventListener('click', function () {
            setAvatarType(saved.avatar_type);
            initialsInput.value = saved.avatar_initials;
            colorInput.value = saved.avatar_color;
            syncColorUi();
            fileInput.value = '';
            if (saved.avatar_image) {
                uploadPreview.src = saved.avatar_image;
                uploadPreview.hidden = false;
            } else {
                uploadPreview.hidden = true;
                uploadPreview.removeAttribute('src');
            }
            refreshMainPreview();
        });

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var btn = document.getElementById('ewProfileAvatarSave');
            btn.disabled = true;
            var fd = new FormData(form);
            fetch('profile_settings_save.php', { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    btn.disabled = false;
                    if (!res.ok) {
                        if (typeof ewToast === 'function') { ewToast(res.message || 'Save failed.', 'error'); }
                        else { window.alert(res.message || 'Save failed.'); }
                        return;
                    }
                    saved.avatar_type = res.profile.avatar_type;
                    saved.avatar_initials = res.profile.avatar_initials;
                    saved.avatar_color = res.profile.avatar_color;
                    saved.avatar_image = res.profile.avatar_image || '';
                    if (res.avatar_html) {
                        previewHost.innerHTML = res.avatar_html;
                    }
                    if (res.avatar_html) {
                        var topAv = document.querySelector('.top-bar .user-avatar');
                        if (topAv) {
                            var wrap = topAv.parentElement;
                            var tmp = document.createElement('div');
                            tmp.innerHTML = res.avatar_html.replace('ew-acct-avatar', 'ew-acct-avatar user-avatar');
                            if (tmp.firstElementChild) {
                                tmp.firstElementChild.classList.add('user-avatar');
                                topAv.replaceWith(tmp.firstElementChild);
                            }
                        }
                        var menuAv = document.querySelector('#userMenuToggle .ew-acct-head .ew-acct-avatar, #userMenuToggle .ew-acct-head .ew-acct-avatar--photo');
                        if (menuAv && res.avatar_html) {
                            var tmp2 = document.createElement('div');
                            tmp2.innerHTML = res.avatar_html;
                            if (tmp2.firstElementChild) { menuAv.replaceWith(tmp2.firstElementChild); }
                        }
                    }
                    if (typeof ewToast === 'function') { ewToast(res.message || 'Saved.', 'success'); }
                })
                .catch(function () {
                    btn.disabled = false;
                    if (typeof ewToast === 'function') { ewToast('Network error.', 'error'); }
                });
        });

        syncColorUi();
    })();
    </script>
</body>
</html>
