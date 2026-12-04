<?php
require_once dirname(__DIR__, 3) . '/include/connect.php';
require_once EW_WEB_ROOT . '/include/function.php';

$Y = date('Y');
$Month = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$dataPoints1 = [];
$dataPoints2 = [];
?>
<!DOCTYPE html>
<html>
<head>
<?php include EW_WEB_ROOT . '/include/title.php'; ?>
<?php include EW_WEB_ROOT . '/include/css_js.php'; ?>
<meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" name="viewport">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
<link rel="stylesheet" type="text/css" href="fonts/font/flaticon.css" />
<link href="stylesheets/cargo-ops-dashboard.css?v=20261201t" rel="stylesheet" type="text/css" />
<style>
:root{
--sidebar-width:260px;
--sidebar-collapsed:64px;
--top-bar-h:64px;
--ew-navy:#0A1E3D;
--ew-navy-light:#132D54;
--ew-primary:#0A1E3D;
--ew-primary-dark:#06122A;
--ew-primary-light:#E8EDF4;
--ew-accent:#DD111E;
--ew-accent-dark:#B80E19;
--ew-teal:#0891B2;
--ew-green:#16A34A;
--ew-orange:#EA580C;
--ew-text:var(--ewd-text, #1A2332);
--ew-text-muted:var(--ewd-muted, #6B7A8D);
--ew-border:var(--ewd-border, #D8DDE5);
--ew-page-bg:var(--ewd-surface, #F1F3F7);
}

body{ background:var(--ew-page-bg); margin:0; font-family:'Inter','Segoe UI',sans-serif !important; }

.main-content{
margin-left: var(--sidebar-width);
padding: 24px 28px 48px;
transition: margin-left .25s ease;
box-sizing: border-box;
}
.main-content.collapsed{ margin-left: var(--sidebar-collapsed); }

.ew-page-v2--dashboard .ew-page-head-left {
  align-items: flex-start;
}
.ew-page-v2--dashboard .ew-page-title {
  margin: 0;
}
.ew-page-v2--dashboard .ew-page-desc {
  margin: 4px 0 0;
  font-size: 13px;
  font-weight: 500;
  color: var(--ew-text-muted, var(--ewd-muted, #6B7A8D));
  line-height: 1.4;
}
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
.ew-page-v2--dashboard .ew-page-head-actions .date-input-inside {
  width: 148px;
}
.ew-page-v2--dashboard .ew-page-head-actions form {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
  margin: 0;
}
.ew-page-v2--dashboard .metric-grid {
  display: grid;
  grid-template-columns: repeat(6, 1fr);
  gap: 0;
  border-top: 1px solid var(--ew-border-light, var(--ewd-border, #E9ECF0));
}
.ew-page-v2--dashboard .metric-cell {
  padding: 16px 18px;
  border-right: 1px solid var(--ew-border-light, var(--ewd-border, #E9ECF0));
}
.ew-page-v2--dashboard .metric-cell:last-child { border-right: none; }
.ew-page-v2--dashboard .metric-cell .lbl {
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: .04em;
  color: var(--ew-text-muted);
  margin-bottom: 6px;
}
.ew-page-v2--dashboard .metric-cell .val {
  font-size: 22px;
  font-weight: 700;
  letter-spacing: -.02em;
  color: var(--ew-text);
}
.ew-page-v2--dashboard .metric-cell .hint {
  font-size: 11px;
  color: var(--ew-text-muted);
  margin-top: 4px;
}
.ew-page-v2--dashboard .metric-cell.warn .val { color: var(--ewd-warning, #B45309); }
.ew-page-v2--dashboard .metric-cell.danger .val { color: var(--ewd-danger, #B91C1C); }
.ew-page-v2--dashboard .metric-cell.ok .val { color: var(--ewd-success, #15803D); }
.ew-page-v2--dashboard .queue-grid {
  display: grid;
  grid-template-columns: 1.4fr .8fr;
  gap: 16px;
}
.ew-page-v2--dashboard .attn-list { list-style: none; margin: 0; padding: 0; }
.ew-page-v2--dashboard .attn-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 12px 20px;
  border-bottom: 1px solid var(--ew-border-light, var(--ewd-border, #E9ECF0));
  font-size: 13px;
}
.ew-page-v2--dashboard .attn-item:last-child { border-bottom: none; }
.ew-page-v2--dashboard .attn-left { display: flex; align-items: center; gap: 10px; }
.ew-page-v2--dashboard .attn-dot {
  width: 8px; height: 8px; border-radius: 50%; background: #DD111E;
}
.ew-page-v2--dashboard .attn-dot.amber { background: #B45309; }
.ew-page-v2--dashboard .attn-dot.navy { background: #0A1E3D; }
.ew-page-v2--dashboard .attn-dot.teal { background: #0891B2; }
.ew-page-v2--dashboard .attn-count { font-weight: 700; color: var(--ew-navy); }
.ew-page-v2--dashboard .ew-table-wrap { max-height: 360px; overflow: auto; }
.ew-page-v2--dashboard .cld-year-head {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 6px;
  margin-left: auto;
}
.ew-page-v2--dashboard .cld-year-head .cld-date {
  font-size: 12px;
  color: var(--ew-text-muted, var(--ewd-muted, #6B7A8D));
}
.ew-page-v2--dashboard .year-toggle {
  display: flex;
  border: 1px solid var(--ew-border, var(--ewd-border, #D8DDE5));
  border-radius: 6px;
  overflow: hidden;
  background: var(--ewd-card, #fff);
}
.ew-page-v2--dashboard .year-btn {
  padding: 6px 13px;
  font-size: 12.5px;
  background: transparent;
  color: var(--ew-text, var(--ewd-text, #1A2332));
  border: none;
  cursor: pointer;
  font-family: inherit;
}
.ew-page-v2--dashboard .year-btn + .year-btn { border-left: 1px solid var(--ew-border, var(--ewd-border, #D8DDE5)); }
.ew-page-v2--dashboard .year-btn:hover {
  background: var(--ew-primary-light, var(--ewd-surface, #E8EDF4));
  color: var(--ew-navy, var(--ewd-text, #0A1E3D));
}
.ew-page-v2--dashboard .year-btn.active {
  background: var(--ew-navy, #0A1E3D);
  color: #fff;
  font-weight: 600;
}
.ew-page-v2--dashboard .year-btn.active:hover {
  background: var(--ew-navy-light, #132D54);
  color: #fff;
}
@media (max-width: 1100px) {
  .ew-page-v2--dashboard .metric-grid { grid-template-columns: repeat(3, 1fr); }
  .ew-page-v2--dashboard .metric-cell { border-bottom: 1px solid var(--ew-border-light, var(--ewd-border, #E9ECF0)); }
  .ew-page-v2--dashboard .queue-grid { grid-template-columns: 1fr; }
}
@media (max-width: 640px) {
  .ew-page-v2--dashboard .metric-grid { grid-template-columns: repeat(2, 1fr); }
}

/* Hero welcome banner (still used by CL / legacy sections) */
.dash-hero{
background:linear-gradient(135deg,var(--ew-navy) 0%,var(--ew-navy-light) 50%,#1B4B7A 100%);
border-radius:20px; padding:28px 32px; margin-bottom:24px;
display:flex; align-items:center; justify-content:space-between;
color:#fff; position:relative; overflow:hidden;
box-shadow:0 8px 32px rgba(10,30,61,.2);
}
.dash-hero::before{
content:''; position:absolute; top:-40%; right:-10%; width:300px; height:300px;
background:radial-gradient(circle,rgba(255,255,255,.06) 0%,transparent 70%);
border-radius:50%;
}
.dash-hero::after{
content:''; position:absolute; bottom:-60%; left:20%; width:400px; height:400px;
background:radial-gradient(circle,rgba(221,17,30,.08) 0%,transparent 70%);
border-radius:50%;
}
.dash-hero h2{ font-size:24px; font-weight:700; margin:0 0 6px; position:relative; z-index:1; color: #fff;}
.dash-hero p{ font-size:14px; opacity:.8; margin:0; position:relative; z-index:1; }

/* KPI cards — still used by CL / DR sections */
.kpi-row{ display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-bottom:24px; }

.kpi-card{
border-radius:16px; padding:22px 20px 18px;
display:flex; flex-direction:column; justify-content:space-between;
position:relative; overflow:hidden;
text-decoration:none; color:inherit;
transition: transform .2s ease, box-shadow .2s ease;
min-height:130px;
background:var(--ewd-card, #fff);
border:1px solid var(--ew-border);
box-shadow:var(--ew-shadow-sm);
}
.kpi-card:hover{ transform:translateY(-4px); box-shadow:var(--ew-shadow-lg); }

.kpi-card .kpi-stripe{ position:absolute; top:0; left:0; right:0; height:4px; }
.kpi-card.brand-navy .kpi-stripe{ background:linear-gradient(90deg,var(--ew-navy),var(--ew-navy-light)); }
.kpi-card.brand-red .kpi-stripe{ background:linear-gradient(90deg,var(--ew-accent),#F87171); }
.kpi-card.brand-teal .kpi-stripe{ background:linear-gradient(90deg,var(--ew-teal),#22D3EE); }
.kpi-card.brand-green .kpi-stripe{ background:linear-gradient(90deg,var(--ew-green),var(--ewd-success-soft, #4ADE80)); }

.kpi-card .kpi-icon{
width:48px; height:48px; border-radius:14px;
display:flex; align-items:center; justify-content:center;
font-size:20px; margin-bottom:14px;
}
.kpi-card.brand-navy .kpi-icon{ background:var(--ew-primary-light); color:var(--ew-navy); }
.kpi-card.brand-red .kpi-icon{ background:var(--ewd-surface, #FEF2F2); color:var(--ew-accent); }
.kpi-card.brand-teal .kpi-icon{ background:var(--ewd-surface, #ECFEFF); color:var(--ew-teal); }
.kpi-card.brand-green .kpi-icon{ background:var(--ewd-surface, #F0FDF4); color:var(--ew-green); }

.kpi-card .kpi-label{
font-size:12px; font-weight:600; color:var(--ew-text-muted);
text-transform:uppercase; letter-spacing:.6px;
margin-bottom:4px;
}
.kpi-card .kpi-value{
font-size:34px; font-weight:800; color:var(--ew-text); line-height:1;
margin:0 0 6px; letter-spacing:-.5px;
}
.kpi-card .kpi-sub{ font-size:12px; color:var(--ew-text-muted); }

/* Quick action strip — still used by CL / legacy sections */
.quick-strip{ display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:24px; }
.qa-btn{
display:flex; align-items:center; gap:14px;
padding:18px 20px; border-radius:14px;
text-decoration:none; color:var(--ew-text);
background:var(--ewd-card, #fff);
border:1px solid var(--ew-border-light);
box-shadow:var(--ew-shadow-xs);
font-size:14px; font-weight:700;
transition: all .2s ease;
}
.qa-btn:hover{
transform:translateY(-3px); box-shadow:var(--ew-shadow-lg);
text-decoration:none; border-color:var(--ew-navy);
}
.qa-btn .qa-icon{
width:44px; height:44px; border-radius:12px;
display:flex; align-items:center; justify-content:center;
color:#fff; font-size:18px; flex-shrink:0;
}
.qa-btn.qa-1 .qa-icon{ background:linear-gradient(135deg,var(--ew-navy),var(--ew-navy-light)); }
.qa-btn.qa-2 .qa-icon{ background:linear-gradient(135deg,var(--ew-accent),#F87171); }
.qa-btn.qa-3 .qa-icon{ background:linear-gradient(135deg,var(--ew-teal),#22D3EE); }
.qa-btn.qa-4 .qa-icon{ background:linear-gradient(135deg,var(--ew-orange),#FB923C); }

/* Section cards */
.section-row{ display:grid; grid-template-columns:1fr 1fr; gap:18px; margin-bottom:18px; }
.section-row-full{ display:grid; grid-template-columns:1fr; gap:18px; margin-bottom:18px; }
.section-card{
background:var(--ewd-card, #fff); border-radius:16px;
border:1px solid var(--ew-border-light);
box-shadow:var(--ew-shadow-sm); overflow:hidden;
}
.section-card .sc-head{
padding:18px 22px; border-bottom:1px solid var(--ew-border-light);
display:flex; align-items:center; justify-content:space-between;
}
.section-card .sc-head h3{
margin:0; font-size:15px; font-weight:700; color:var(--ew-text);
display:flex; align-items:center; gap:10px;
}
.section-card .sc-head h3 i{ color:var(--ew-navy); }
.section-card .sc-body{ padding:0; }

.dash-table{ width:100%; border-collapse:collapse; font-size:13px; }
.dash-table thead th{
background:var(--ew-primary-light); padding:12px 16px;
text-align:left; font-weight:700; color:var(--ew-navy);
border-bottom:2px solid var(--ew-border); font-size:11px;
text-transform:uppercase; letter-spacing:.5px;
}
.dash-table tbody td{ padding:12px 16px; border-bottom:1px solid var(--ew-border-light); color:var(--ew-text); }
.dash-table tbody tr:last-child td{ border-bottom:none; }
.dash-table tbody tr:hover td{ background:var(--ewd-surface, #F7F9FC); }

.badge-transit{
display:inline-block; padding:4px 12px; border-radius:999px;
background:var(--ewd-surface, #EFF6FF); color:var(--ewd-info, #1E5CB3); font-size:11px; font-weight:600;
}
.badge-delivered{
display:inline-block; padding:4px 12px; border-radius:999px;
background:var(--ewd-surface, #ECFDF5); color:var(--ewd-success, #16A34A); font-size:11px; font-weight:600;
}

#chartContainer{ height:100%; width:100%; min-height:300px; }

/* Activity feed */
.activity-item{
display:flex; align-items:flex-start; gap:14px; padding:14px 22px;
border-bottom:1px solid var(--ew-border-light);
}
.activity-item:last-child{ border-bottom:none; }
.activity-dot{
width:10px; height:10px; border-radius:50%; margin-top:6px; flex-shrink:0;
}
.activity-dot.navy{ background:var(--ew-navy); }
.activity-dot.red{ background:var(--ew-accent); }
.activity-dot.teal{ background:var(--ew-teal); }
.activity-dot.green{ background:var(--ew-green); }

/* Stats mini-row */
.mini-row{ display:grid; grid-template-columns:repeat(3,1fr); gap:16px; margin-bottom:24px; }
.mini-card{
background:var(--ewd-card, #fff); border-radius:14px; padding:18px 20px;
display:flex; align-items:center; gap:16px;
box-shadow:var(--ew-shadow-xs);
border:1px solid var(--ew-border-light);
}
.mini-card .mini-icon{
width:48px; height:48px; border-radius:12px;
display:flex; align-items:center; justify-content:center;
font-size:20px; flex-shrink:0;
}
.mini-card .mini-icon.navy{ background:var(--ew-primary-light); color:var(--ew-navy); }
.mini-card .mini-icon.red{ background:var(--ewd-surface, #FEF2F2); color:var(--ew-accent); }
.mini-card .mini-icon.teal{ background:var(--ewd-surface, #ECFEFF); color:var(--ew-teal); }
.mini-card .mini-val{ font-size:22px; font-weight:800; color:var(--ew-text); line-height:1; letter-spacing:-.3px; }
.mini-card .mini-lbl{ font-size:12.5px; color:var(--ew-text-muted); margin-top:3px; }

@media(max-width:1100px){
.kpi-row{ grid-template-columns:repeat(2,1fr); }
.section-row{ grid-template-columns:1fr; }
.quick-strip{ grid-template-columns:repeat(2,1fr); }
.mini-row{ grid-template-columns:1fr; }
}
</style>

</head>

<body class="page-header-fixed">

<!-- Toast container handled globally by css_js.php -->

<div class="modal-shiftfix">
<div class="navbar navbar-fixed-top">
    <?php require_once EW_WEB_ROOT . '/include/header.php'; ?>
    <?php require_once EW_WEB_ROOT . '/include/menu.php'; ?>
</div>

<div class="container-fluid main-content new_dpt_bottom" id="mainContent">
<div class="ew-page-v2 ew-page-v2--dashboard">

<div class="ew-page-head">
	<div class="ew-page-head-left">
		<div>
			<h1 class="ew-page-title">Live tracking</h1>
			<p class="ew-page-desc">Where your latest consignments are right now</p>
		</div>
	</div>
	<div class="ew-page-head-actions cld-year-head">
		<div class="cld-date" id="cldAsOfLegacy"></div>
		<div class="year-toggle" id="cldYearsLegacy"></div>
	</div>
</div>

<?php require_once EW_WEB_ROOT . '/include/cargo_ops_dashboard_app.php'; ?>

</div>
</div><!-- /main-content -->


<?php require_once EW_WEB_ROOT . '/include/footer.php'; ?>
</div><!-- /modal-shiftfix -->

<script src="https://code.highcharts.com/highcharts.js"></script>
<script src="javascripts/cargo-ops-dashboard.js?v=20261106kmleft"></script>
<script>
// ── Sync main-content margin with sidebar ────────────────────────────────────
(function(){
var mc = document.getElementById('mainContent');
if(!mc) return;
// read current state from localStorage (set by sidebar.php)
if(localStorage.getItem('sidebar_collapsed')==='1'){
    mc.classList.add('collapsed');
}
// listen for sidebar toggle
window.addEventListener('sidebarToggled', function(e){
    if(e.detail && e.detail.collapsed) mc.classList.add('collapsed');
    else mc.classList.remove('collapsed');
});
})();

$(document).on('keyup', '#queue_search', function() {
	var q = $.trim($(this).val()).toLowerCase();
	var n = 0;
	$('#queue_table tbody tr').each(function() {
		if ($(this).hasClass('queue-empty')) return;
		var show = !q || $(this).text().toLowerCase().indexOf(q) !== -1;
		$(this).toggle(show);
		if (show) n++;
	});
	$('#queue_count').text('Showing ' + n + ' pending');
});

// ── Chart ─────────────────────────────────────────────────────────────────────
window.onload = function(){
$(".loading-page").hide(); /* fallback hide for all roles */
if (window.CargoOps && document.getElementById('cargoOpsRoot')) {
    CargoOps.init();
}
if(!document.getElementById('chartContainer')) return; /* driver / ops dashboard has no Highcharts volume chart */
var dp1 = <?php echo json_encode($dataPoints1, JSON_NUMERIC_CHECK); ?>;
var dp2 = <?php echo json_encode($dataPoints2, JSON_NUMERIC_CHECK); ?>;
var cats = dp1.map(function(p){ return p.label; });
Highcharts.chart('chartContainer',{
    chart:{ type:'column', backgroundColor:'transparent', style:{ fontFamily:'Inter,sans-serif' } },
    title:{ text:'', margin:0 },
    xAxis:{ categories:cats, labels:{ style:{ fontSize:'11px', color:'#6b7280' } }, lineColor:'#e5e7eb', tickColor:'#e5e7eb' },
    yAxis:{ min:0, title:{ text:'' }, gridLineColor:'#f3f4f6', labels:{ style:{ color:'#6b7280' } } },
    legend:{ align:'center', verticalAlign:'bottom', itemStyle:{ color:'#374151', fontWeight:'600' } },
    tooltip:{ shared:true, backgroundColor:'#fff', borderRadius:10, shadow:true },
    plotOptions:{ column:{ borderRadius:6, pointPadding:.15, groupPadding:.1 } },
    colors:['#0A1E3D','#0891B2'],
    series:[
    { name:'<?php echo $data_name ?? 'Delivered'; ?>', data:dp1.map(function(p){ return p.y; }) },
    { name:'<?php echo $data_name1 ?? 'Pending'; ?>',  data:dp2.map(function(p){ return p.y; }) }
    ],
    credits:{ enabled:false }
});
$(".loading-page").hide();
};
</script>

<script>
// Patch toggleSidebar to fire custom event so dashboard can react
var _origToggle = window.toggleSidebar;
window.toggleSidebar = function(){
if(_origToggle) _origToggle();
var mc = document.getElementById('mainContent');
if(!mc) return;
var collapsed = document.getElementById('sidebar') && document.getElementById('sidebar').classList.contains('collapsed');
if(collapsed) mc.classList.add('collapsed');
else mc.classList.remove('collapsed');
};
</script>
</body>
</html>