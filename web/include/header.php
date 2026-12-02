<?php
if (empty($_SESSION['user_id']) || empty($_SESSION['LAST_ACTIVITY']) || (time() - $_SESSION['LAST_ACTIVITY'] > 103600)) {
  echo '<script> location.href="index.php"; </script>';
  exit;
}
require_once ('include/function.php');
require_once ('include/ew_skeleton.php');
require_once ('include/user_profile_helpers.php');
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
<noscript><link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"></noscript>

<style>
:root {
  --rail-w:            88px;
  --panel-w:           248px;
  --sidebar-width:     calc(var(--rail-w) + var(--panel-w));
  --sidebar-collapsed: var(--rail-w);
  --top-bar-h:         72px;
  --ew-navy:           #06416F;
  --ew-navy-deep:      #042C4A;
  --ew-navy-light:     #0A5688;
  --ew-primary:        #06416F;
  --ew-accent:         #DD111E;
  --ew-accent-deep:    #A50D17;
  --ew-border:         var(--ewd-border, #D8DDE5);
  --ew-text:           var(--ewd-text, #1A2332);
  --ew-text-muted:     var(--ewd-muted, #6B7A8D);
  --font-display:      'Space Grotesk', sans-serif;
}

/* ========== TOP BAR ========== */
.top-bar {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  height: var(--top-bar-h);
  background: var(--ewd-surface, rgba(221, 231, 240, 0.62));
  border-bottom: 1px solid rgba(184, 201, 218, 0.9);
  display: flex;
  align-items: center;
  padding: 0 20px 0 16px;
  z-index: 1100;
  gap: 0;
  backdrop-filter: blur(16px) saturate(1.35);
  -webkit-backdrop-filter: blur(16px) saturate(1.35);
  box-shadow: 0 10px 28px rgba(6, 65, 111, 0.08);
}
.top-bar::after {
  content: '';
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  height: 2px;
  background: linear-gradient(90deg, #DD111E 0 25%, #06416F 25% 100%);
  pointer-events: none;
}

body.page-header-fixed {
  padding-top: var(--top-bar-h) !important;
}

.navbar.navbar-fixed-top.scroll-hide {
  min-height: 0 !important;
  height: 0 !important;
  margin: 0 !important;
  padding: 0 !important;
  border: 0 !important;
  background: transparent !important;
  box-shadow: none !important;
}

.main-content {
  margin-left: var(--sidebar-width) !important;
}

.main-content.collapsed {
  margin-left: var(--sidebar-collapsed) !important;
}

/* Menu toggle — immediately after logo */
.top-bar .hamburger-btn {
  width: 36px;
  height: 36px;
  border-radius: 8px;
  border: 1px solid rgba(6, 65, 111, 0.18);
  background: var(--ewd-card, #fff);
  cursor: pointer;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 4px;
  flex-shrink: 0;
  margin-left: 70px;
  transition: background 0.2s ease, border-color 0.2s ease;
}
.top-bar .hamburger-btn:hover {
  background: #06416F;
  border-color: #06416F;
}
.top-bar .hamburger-btn .hb-line {
  display: block;
  width: 16px;
  height: 2px;
  border-radius: 1px;
  background: var(--ew-navy);
  transition: background 0.2s ease;
}
.top-bar .hamburger-btn:hover .hb-line { background: var(--ewd-card, #fff); }

/* ---- Logo ---- */
.top-bar .app-logo {
  height: 58px;
  width: auto;
  max-width: 280px;
  display: block;
  object-fit: contain;
  flex-shrink: 0;
}
.tb-brand .ew-header-logo--dark {
  display: none;
}
html.dark-theme .tb-brand .ew-header-logo--light {
  display: none !important;
}
html.dark-theme .tb-brand .ew-header-logo--dark {
  display: block !important;
}

/* ---- Spacer ---- */
.top-bar .tb-spacer { flex: 1; }

/* ---- Right cluster ---- */
.top-bar .top-right {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-shrink: 0;
}

/* notification bell */
.top-bar .notif-bell {
  position: relative;
  display: flex !important;
  align-items: center;
  justify-content: center;
  width: 38px;
  height: 38px;
  border-radius: 10px;
  cursor: pointer;
  transition: background 0.2s ease, transform 0.15s ease;
}
.top-bar .notif-bell:hover { background: #06416F; }
.top-bar .notif-bell > i { font-size: 17px; color: var(--ew-navy); opacity: .85; transition: color 0.2s ease; }
.top-bar .notif-bell:hover > i { color: #fff; opacity: 1; }
.top-bar .notif-bell .notif-count {
  position: absolute;
  top: -4px; right: -4px;
  background: var(--ew-accent);
  color: #fff;
  font-size: 10px;
  font-weight: 700;
  line-height: 1;
  min-width: 18px;
  height: 18px;
  border-radius: 9px;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0 5px;
  font-family: 'Inter', sans-serif;
  box-shadow: 0 0 0 2px #fff;
}

/* notification drawer (right slide-in panel, moved to <body> by JS) */
.ew-notif-scrim {
  position: fixed; inset: 0;
  background: rgba(11, 27, 54, .25);
  opacity: 0; pointer-events: none;
  transition: opacity .2s;
  z-index: 1290;
}
.ew-notif-scrim.on { opacity: 1; pointer-events: auto; }
.ew-notif-drawer {
  position: fixed; top: 0; right: 0; bottom: 0;
  width: min(440px, 100%);
  display: flex; flex-direction: column;
  background: var(--ewd-card, #fff);
  border-left: 1px solid var(--ew-border);
  box-shadow: -24px 0 50px -30px rgba(11, 27, 54, .5);
  transform: translateX(105%);
  visibility: hidden;
  transition: transform .25s, visibility 0s linear .25s;
  z-index: 1300;
  text-align: left;
  font-family: 'Inter', sans-serif;
}
.ew-notif-drawer.on { transform: none; visibility: visible; transition: transform .25s; }
.ew-notif-drawer .ew-notif-head {
  display: flex; align-items: center; justify-content: space-between; gap: 12px;
  padding: 20px 20px 14px;
  border-bottom: 1px solid var(--ew-border);
}
.ew-notif-drawer .ew-notif-head-l { display: flex; align-items: center; gap: 10px; min-width: 0; }
.ew-notif-drawer .ew-notif-head-title { font-size: 18px; font-weight: 700; color: var(--ew-text); }
.ew-notif-drawer .ew-notif-head-badge {
  font-size: 11px; font-weight: 600;
  color: var(--ew-accent);
  background: rgba(221,17,30,.08);
  padding: 3px 9px; border-radius: 999px;
}
.ew-notif-drawer .ew-notif-x {
  flex: 0 0 34px; width: 34px; height: 34px;
  display: inline-flex; align-items: center; justify-content: center;
  border: 1px solid var(--ew-border); border-radius: 9px;
  background: var(--ewd-card, #fff); color: var(--ew-text);
  font-size: 20px; line-height: 1; cursor: pointer; padding: 0;
}
.ew-notif-drawer .ew-notif-x:hover { border-color: var(--ew-navy); color: var(--ew-navy); }
.ew-notif-drawer .ew-notif-list {
  flex: 1 1 auto; overflow-y: auto;
  list-style: none; margin: 0; padding: 8px 10px;
}
.ew-notif-drawer .ew-notif-item + .ew-notif-item { margin-top: 2px; }
.ew-notif-drawer .ew-notif-item a {
  display: flex; align-items: flex-start; gap: 12px;
  padding: 11px 10px;
  border-radius: 10px;
  color: var(--ew-text);
  text-decoration: none;
  white-space: normal;
  transition: background 0.15s;
}
.ew-notif-drawer .ew-notif-item a:hover { background: var(--ewd-surface, #EEF4FA); }
.ew-notif-drawer .ew-notif-icon {
  flex: 0 0 36px; width: 36px; height: 36px;
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  background: var(--ewd-surface, #E3EDF7); color: var(--ew-navy);
}
.ew-notif-drawer .ew-notif-pickup .ew-notif-icon { background: var(--ewd-surface, #FDECEC); color: var(--ew-accent); }
.ew-notif-drawer .ew-notif-inquiry .ew-notif-icon { background: var(--ewd-surface, #E6F6EC); color: var(--ewd-success, #16A34A); }
.ew-notif-drawer .ew-notif-icon i { font-size: 15px; color: inherit; }
.ew-notif-drawer .ew-notif-body {
  flex: 1 1 auto; min-width: 0;
  display: flex; flex-direction: column; gap: 2px;
}
.ew-notif-drawer .ew-notif-top {
  display: flex; align-items: center; justify-content: space-between; gap: 8px;
}
.ew-notif-drawer .ew-notif-type {
  font-size: 10.5px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase;
  color: var(--ew-text-muted);
}
.ew-notif-drawer .ew-notif-time { font-size: 11px; color: var(--ew-text-muted); white-space: nowrap; }
.ew-notif-drawer .ew-notif-title {
  font-size: 0.88rem; font-weight: 600; color: var(--ew-text);
  overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
}
.ew-notif-drawer .ew-notif-ref {
  align-self: flex-start;
  font-size: 11px; font-weight: 600;
  color: var(--ew-navy);
  background: var(--ewd-surface, #E3EDF7);
  padding: 1px 7px; border-radius: 5px;
  font-variant-numeric: tabular-nums;
}
.ew-notif-drawer .ew-notif-meta {
  font-size: 12px; color: var(--ew-text-muted);
  overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
}
.ew-notif-drawer .ew-notif-empty {
  display: flex; flex-direction: column; align-items: center; gap: 4px;
  padding: 48px 16px; text-align: center; color: var(--ew-text-muted);
}
.ew-notif-drawer .ew-notif-empty i { font-size: 28px; color: var(--ewd-info, #B7C3D1); margin-bottom: 6px; }
.ew-notif-drawer .ew-notif-empty span { font-size: 0.9rem; font-weight: 600; color: var(--ew-text); }
.ew-notif-drawer .ew-notif-empty small { font-size: 12px; }
.ew-notif-drawer .ew-notif-foot {
  display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px;
  padding: 12px 14px;
  border-top: 1px solid var(--ew-border);
  background: var(--ewd-surface, #F7F9FC);
}
.ew-notif-drawer .ew-notif-foot a {
  display: flex; align-items: center; justify-content: center; gap: 5px;
  padding: 8px 6px;
  border: 1px solid var(--ew-border); border-radius: 9px;
  background: var(--ewd-card, #fff);
  font-size: 12px; font-weight: 600;
  color: var(--ew-navy); text-decoration: none; white-space: nowrap;
}
.ew-notif-drawer .ew-notif-foot a:hover { border-color: var(--ew-navy); background: var(--ewd-surface, #EEF4FA); }
@media (prefers-reduced-motion: reduce) {
  .ew-notif-drawer, .ew-notif-scrim { transition: none; }
}
body.ew-notif-open { overflow: hidden; }

/* divider */
.top-bar .header-divider {
  width: 1px;
  height: 28px;
  background: var(--ew-border);
  flex-shrink: 0;
}

.top-bar .applicatoin-name {
  font-family: var(--font-display);
  font-size: 0.85rem;
  font-weight: 700;
  color: var(--ew-navy);
  white-space: nowrap;
}

/* ---- User block ---- */
.top-bar .top-left {
  display: flex;
  align-items: center;
  gap: 10px;
  cursor: pointer;
  padding: 6px 12px 6px 6px;
  border-radius: 10px;
  transition: background 0.2s ease, border-color 0.2s ease;
  position: relative;
  border: 1px solid transparent;
}
.top-bar .top-left:hover { background: #06416F; border-color: #06416F; }
.top-bar .top-left:hover .user-name,
.top-bar .top-left:hover .user-role,
.top-bar .top-left:hover .user-caret { color: #fff; }
.top-bar .top-left:hover .user-avatar { background: var(--ewd-card, #fff); color: var(--ewd-link, #06416F); }

.top-bar .user-avatar {
  width: 36px; height: 36px;
  border-radius: 50%;
  background: #06416F;
  color: #fff;
  display: flex; align-items: center; justify-content: center;
  font-weight: 700;
  font-family: Inter, "Segoe UI", sans-serif;
  font-size: 12px;
  letter-spacing: .04em;
  flex-shrink: 0;
  box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.85);
}

.top-bar .user-meta {
  display: flex;
  flex-direction: column;
  line-height: 1.25;
  min-width: 0;
}
.top-bar .user-meta .user-name {
  font-size: 15px;
  font-weight: 600;
  color: var(--ew-text);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.top-bar .user-meta .user-role {
  font-size: 0.72rem;
  color: var(--ew-text-muted);
  font-weight: 500;
}
.top-bar .top-left .user-caret {
  font-size: 11px;
  color: var(--ew-text-muted);
  margin-left: 2px;
  flex-shrink: 0;
  transition: transform 0.2s ease;
}
.top-bar .top-left.menu-open .user-caret { transform: rotate(180deg); }

/* User dropdown */
.top-bar .top-left .user-dropdown-menu {
  display: none;
  position: absolute;
  top: 54px; right: 0;
  padding: 6px;
  left: auto;
  background: var(--ewd-card, #fff);
  border: 1px solid var(--ew-border);
  border-radius: 14px;
  box-shadow: 0 14px 40px rgba(6,65,111,.16);
  min-width: 200px;
  z-index: 999;
  overflow: hidden;
  list-style: none;
}
.top-bar .top-left.menu-open .user-dropdown-menu { display: block; }

.top-bar .top-left .user-dropdown-menu li a {
  display: flex; align-items: center; gap: 10px;
  padding: 10px 14px;
  font-size: 0.85rem;
  font-weight: 500;
  color: var(--ew-text);
  text-decoration: none;
  border-radius: 8px;
  transition: background 0.15s;
}
.top-bar .top-left .user-dropdown-menu li a:hover { background: var(--ewd-info-soft, #D6E4F2); color: var(--ew-navy); }
.top-bar .top-left .user-dropdown-menu li a i { color: var(--ew-text-muted); width: 16px; text-align: center; }

.top-bar .top-left .user-dropdown-menu li:last-child a { color: var(--ew-accent); }
.top-bar .top-left .user-dropdown-menu li:last-child a i { color: var(--ew-accent); }

@media (max-width: 767px) {
  .top-bar { padding: 0 10px 0 12px; }
  .top-bar .app-logo { height: 48px; max-width: 220px; }
  .top-bar .applicatoin-name { display: none !important; }
  .top-bar .header-divider { display: none; }
  .top-bar .user-meta { display: none; }
  body.page-header-fixed {
    padding-top: var(--top-bar-h) !important;
  }
  .main-content,
  .main-content.collapsed {
    margin-left: 0 !important;
    padding-top: 12px;
  }
  .new_dpt_bottom {
    margin-bottom: 16px !important;
  }
}
</style>

<div class="top-bar" id="topBar">

  <a href="dashboard.php" class="tb-brand" style="display:flex;align-items:center;text-decoration:none;height:58px;">
    <img src="./images/elitewave-light.png" class="app-logo ew-header-logo ew-header-logo--light" alt="Elite Wave 360" style="height: 85px;">
    <img src="./images/elw-dark-logo.webp" class="app-logo ew-header-logo ew-header-logo--dark" alt="Elite Wave 360" style="height: 85px;">
  </a>

  <button type="button" class="hamburger-btn" id="hamburgerBtn" onclick="toggleSidebar()" title="Toggle menu" aria-label="Toggle menu" aria-expanded="true">
    <span class="hb-line"></span>
    <span class="hb-line"></span>
    <span class="hb-line"></span>
  </button>

  <div class="tb-spacer"></div>

  <div class="top-right">

    <?php
    $user_inq = 'SELECT COUNT(*) AS c FROM user_inquiry_list WHERE status=0';
    $res_inq = mysqli_query($conn, $user_inq);
    $inq_row = $res_inq ? mysqli_fetch_assoc($res_inq) : null;
    $inq_count = (int) ($inq_row['c'] ?? 0);
    ?>
      <div class="dropdowns notifications hidden-xs notif-bell" id="ewNotifBell" role="button" tabindex="0" aria-label="Notifications" aria-controls="ewNotifDrawer" aria-expanded="false">
        <i class="fa fa-bell" aria-hidden="true"></i>
        <span class="notif-count counter" style="display:none"></span>
      </div>
      <div class="ew-notif-scrim" id="ewNotifScrim" hidden></div>
      <aside class="ew-notif-drawer" id="ewNotifDrawer" role="dialog" aria-modal="true" aria-labelledby="ewNotifTitle" aria-hidden="true">
        <div class="ew-notif-head">
          <div class="ew-notif-head-l">
            <span class="ew-notif-head-title" id="ewNotifTitle">Notifications</span>
            <span class="ew-notif-head-badge" style="display:none"></span>
          </div>
          <button type="button" class="ew-notif-x" data-notif-close="1" aria-label="Close notifications">&times;</button>
        </div>
        <ul class="ew-notif-list"></ul>
        <div class="ew-notif-foot">
          <a href="chatbot_quote_request_list.php">Quotes <i class="fa fa-angle-right" aria-hidden="true"></i></a>
          <a href="user-requestpickup-list.php">Pickups <i class="fa fa-angle-right" aria-hidden="true"></i></a>
          <a href="user-inquiry.php">Inquiries <i class="fa fa-angle-right" aria-hidden="true"></i></a>
        </div>
      </aside>


    <div class="header-divider"></div>

    <div class="top-left" id="userMenuToggle">
      <?php
      $username = get_user($conn, $_SESSION['user_id']);
      $ew_header_profile = ew_user_profile_get($conn, (int) $_SESSION['user_id']);
      echo ew_user_avatar_html($ew_header_profile, 'user-avatar');
      ?>
      <div class="user-meta">
        <span class="user-name"><?php echo $username; ?></span>
        <span class="user-role">
          <?php
          if ($_SESSION['role'] == 'AD')
            echo 'Administrator';
          elseif ($_SESSION['role'] == 'DR')
            echo 'Driver';
          elseif ($_SESSION['role'] == 'CL')
            echo 'Client';
          else
            echo 'User';
          ?>
        </span>
      </div>
      <i class="fa fa-caret-down user-caret"></i>

      <?php
      $ew_acct_mail = '';
      $ew_acct_q = mysqli_query($conn, "SELECT email FROM users WHERE user_id = " . (int) $_SESSION['user_id'] . " LIMIT 1");
      if ($ew_acct_q && ($ew_acct_r = mysqli_fetch_assoc($ew_acct_q))) {
        $ew_acct_mail = trim((string) $ew_acct_r['email']);
      }
      $ew_acct_roles = array('AD' => 'Administrator', 'DR' => 'Driver', 'CL' => 'Client');
      $ew_acct_role = isset($ew_acct_roles[$_SESSION['role']]) ? $ew_acct_roles[$_SESSION['role']] : 'User';
      $ew_acct_chev = '<svg class="ew-acct-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>';
      ?>
      <!-- Account menu: look in stylesheets/ew-account.css -->
      <div class="user-dropdown-menu ew-acct-menu" role="menu" aria-label="Account">
        <div class="ew-acct-head">
          <?php echo ew_user_avatar_html($ew_header_profile); ?>
          <span class="ew-acct-who">
            <span class="ew-acct-name"><?php echo htmlspecialchars((string) $username); ?></span>
            <span class="ew-acct-role"><?php echo $ew_acct_role; ?></span>
            <?php if ($ew_acct_mail !== ''): ?><span class="ew-acct-mail"><?php echo htmlspecialchars($ew_acct_mail); ?></span><?php endif; ?>
          </span>
        </div>
        <div class="ew-acct-list">
          <a class="ew-acct-item" role="menuitem" href="profile_settings.php">
            <span class="ew-acct-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span>
            <span class="ew-acct-txt"><b>Profile Settings</b><small>Profile, password and appearance</small></span>
            <?php echo $ew_acct_chev; ?>
          </a>
          <?php if (!empty($ew_theme_ready)): ?>
          <a class="ew-acct-item" role="menuitem" href="profile_settings.php#appearance">
            <span class="ew-acct-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="13.5" cy="6.5" r="1.2"/><circle cx="17.5" cy="10.5" r="1.2"/><circle cx="8.5" cy="7.5" r="1.2"/><circle cx="6.5" cy="12.5" r="1.2"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.93 0 1.65-.75 1.65-1.69 0-.44-.18-.84-.44-1.13-.29-.29-.44-.65-.44-1.13a1.64 1.64 0 0 1 1.67-1.67h2c3.05 0 5.56-2.5 5.56-5.55C21.97 6.01 17.46 2 12 2z"/></svg></span>
            <span class="ew-acct-txt"><b>Appearance</b><small>Colour mode: <span data-ew-theme-current>Elite Light</span></small></span>
            <?php echo $ew_acct_chev; ?>
          </a>
          <?php endif; ?>
          <a class="ew-acct-item" role="menuitem" href="change_password.php">
            <span class="ew-acct-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></span>
            <span class="ew-acct-txt"><b>Change Password</b><small>Keep your login secure</small></span>
            <?php echo $ew_acct_chev; ?>
          </a>
        </div>
        <div class="ew-acct-sep" role="separator"></div>
        <a class="ew-acct-item ew-acct-signout" role="menuitem" href="logout.php">
          <span class="ew-acct-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg></span>
          <span class="ew-acct-txt"><b>Sign Out</b></span>
        </a>
      </div>
    </div>

  </div>
</div>

<div class="loading-page" style="display:none;"><?php echo ew_skeleton_card_inner(); ?></div>
<div class="form-data-saving" style="display:none;"><?php echo ew_skeleton_card_inner(); ?></div>

<script>
$(document).ready(function(){

  var lastSessionCheck = 0;
  function checkSession() {
    var now = Date.now();
    if (now - lastSessionCheck < 60000) {
      return;
    }
    lastSessionCheck = now;
    $.ajax({ url:"include/sessions_check.php", type:"POST",
      success:function(login){ if(login==0) window.location.href='logout.php'; }
    });
  }

  $(document).on('click', function() {
    checkSession();
  });

  let idleTime = 0;
  let idleTimeout = 15 * 60 * 1000;
  $(document).on('mouseover', function(){ idleTime = 0; });

  setInterval(function(){
    idleTime += 5000;
    if(idleTime >= idleTimeout){
      if(typeof ewToast==='function') ewToast('Session expired. Please login again.','error');
      else alert('Session expired please login again');
      window.location.href = 'logout.php';
    } else {
      $.ajax({ url:"include/sessions_check.php", type:"POST",
        success:function(login){
          if(login==0){
            if(typeof ewToast==='function') ewToast('Session expired. Please login again.','error');
            else alert('Session expired please login again');
            window.location.href='logout.php';
          }
        }
      });
    }
  }, 5000);

  function load_unseen_notification(view=''){
    $.ajax({ url:"./fetch_details.php", type:"post",
      data:{ view:view, cmd:"get_notification_rfp" }, dataType:"json",
      success:function(data){
        $('.ew-notif-list').html(data.notification);
        var n = parseInt(data.unseen_notification, 10) || 0;
        if(n > 0){
          $('.counter').text(n > 99 ? '99+' : n).show();
          $('.ew-notif-head-badge').text(n + ' new').show();
        } else {
          $('.counter').text('').hide();
          $('.ew-notif-head-badge').text('').hide();
        }
      }
    });
  }
  load_unseen_notification();

  // Notification drawer: lives on <body> so the top bar's backdrop-filter
  // doesn't trap its position:fixed inside the header.
  var $notifDrawer = $('#ewNotifDrawer'), $notifScrim = $('#ewNotifScrim');
  $notifScrim.appendTo('body');
  $notifDrawer.appendTo('body');
  function openNotifDrawer(){
    $('.counter').text('').hide();
    load_unseen_notification('yes');
    $notifScrim.prop('hidden', false);
    requestAnimationFrame(function(){
      $notifScrim.addClass('on');
      $notifDrawer.addClass('on').attr('aria-hidden', 'false');
      $('body').addClass('ew-notif-open');
      $('#ewNotifBell').attr('aria-expanded', 'true');
      $notifDrawer.find('.ew-notif-x').trigger('focus');
    });
  }
  function closeNotifDrawer(){
    if(!$notifDrawer.hasClass('on')) return;
    $notifDrawer.removeClass('on').attr('aria-hidden', 'true');
    $notifScrim.removeClass('on');
    $('body').removeClass('ew-notif-open');
    $('#ewNotifBell').attr('aria-expanded', 'false').trigger('focus');
    setTimeout(function(){ if(!$notifScrim.hasClass('on')) $notifScrim.prop('hidden', true); }, 220);
  }
  $(document).on('click', '#ewNotifBell', function(e){
    e.stopPropagation();
    $notifDrawer.hasClass('on') ? closeNotifDrawer() : openNotifDrawer();
  });
  $(document).on('keydown', '#ewNotifBell', function(e){
    if(e.key === 'Enter' || e.key === ' '){ e.preventDefault(); openNotifDrawer(); }
  });
  $(document).on('click', '[data-notif-close], #ewNotifScrim', function(e){
    e.preventDefault();
    closeNotifDrawer();
  });
  $(document).on('keydown', function(e){
    if(e.key === 'Escape') closeNotifDrawer();
  });
  $(document).on('click', '#ewNotifDrawer', function(e){ e.stopPropagation(); });

  setInterval(function(){ load_unseen_notification(); }, 5000);

  $(document).on('click', '#userMenuToggle', function(e){
    if ($(e.target).closest('.ew-acct-menu').length && !$(e.target).closest('a').length) {
      e.stopPropagation();
      return;
    }
    $(this).toggleClass('menu-open');
    e.stopPropagation();
  });
  $(document).on('click', function(e){
    $('#userMenuToggle').removeClass('menu-open');
    $('.dropdown-menu1').hide();
  });

  function keepSkelFlex() {
    $('.loading-page, .form-data-saving').each(function () {
      if (this.style.display === 'block') {
        this.style.display = 'flex';
      }
    });
  }
  if (window.MutationObserver) {
    $('.loading-page, .form-data-saving').each(function () {
      new MutationObserver(keepSkelFlex).observe(this, { attributes: true, attributeFilter: ['style'] });
    });
  }

  var ewSlowAjax = 0;
  var ewSlowTimer = null;
  function ewLoaderSkip(settings) {
    var url = String((settings && settings.url) || '');
    var data = settings && settings.data;
    var blob = url;
    if (typeof data === 'string') {
      blob += '&' + data;
    } else if (data && typeof data === 'object') {
      try { blob += '&' + $.param(data); } catch (e) {}
    }
    return blob.indexOf('sessions_check.php') !== -1
      || blob.indexOf('get_notification') !== -1
      || blob.indexOf('petty_cash_data.php') !== -1
      || blob.indexOf('gstr1_data.php') !== -1;
  }
  $(document).ajaxSend(function (event, xhr, settings) {
    if (ewLoaderSkip(settings)) {
      return;
    }
    ewSlowAjax += 1;
    xhr._ewLoader = true;
    if (!ewSlowTimer) {
      ewSlowTimer = setTimeout(function () {
        if (ewSlowAjax > 0) {
          $('.loading-page').show();
        }
      }, 450);
    }
  });
  $(document).ajaxComplete(function (event, xhr) {
    if (!xhr._ewLoader) {
      return;
    }
    ewSlowAjax = Math.max(0, ewSlowAjax - 1);
    if (ewSlowAjax === 0) {
      clearTimeout(ewSlowTimer);
      ewSlowTimer = null;
      $('.loading-page').hide();
    }
  });

  /* Fallback: hide a stuck overlay once no slow request is still running */
  function ewHideIdleLoader() {
    if (ewSlowAjax === 0) {
      $('.loading-page').hide();
    }
  }
  ewHideIdleLoader();
  setTimeout(ewHideIdleLoader, 1500);
  setTimeout(ewHideIdleLoader, 4000);

  $(document).on('click', 'a.panel-link[href], a.ew-btn-v2[href]', function (e) {
    if (e.which === 2 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
      return;
    }
    var href = $(this).attr('href') || '';
    if (!href || href.charAt(0) === '#' || href.indexOf('javascript:') === 0) {
      return;
    }
    if ($(this).attr('target') === '_blank') {
      return;
    }
    $('.loading-page').show();
  });

});
$(window).on('load', function(){ $('.loading-page').hide(); });
</script>