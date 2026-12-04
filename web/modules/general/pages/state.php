<?php
require_once dirname(__DIR__, 3) . '/include/connect.php';
require_once EW_WEB_ROOT . '/include/function.php';
require_once EW_WEB_ROOT . '/include/ew_master_usage_helpers.php';
ew_geo_scope_ensure_column($conn, 'state');
ew_area_ensure_country_name($conn, 'state');
$geo_scope = ew_geo_scope_from_request();
$state_page_title = 'State Master'; 
?>
<!DOCTYPE html>
<html>
  <head>
  <?php include EW_WEB_ROOT . '/include/title.php'; ?>
  <?php include EW_WEB_ROOT . '/include/css_js.php'; ?>
    <meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" name="viewport">
    <style>
	.dataTable th.sorting:after, .dataTable th.sorting_desc:after {
    top: 10px;
    right: 2px;
}
.dataTable th.sorting:before, .dataTable th.sorting_asc:after {
    top: 4px;
    right: 2px;
}
</style>
  </head>
  <body class="page-header-fixed bg-1">
    <div class="modal-shiftfix">
      <!-- Navigation -->
      <div class="navbar navbar-fixed-top scroll-hide">
        <?php 
			require_once EW_WEB_ROOT . '/include/header.php';
			require_once EW_WEB_ROOT . '/include/menu.php'; 
			
		 ?>
      
	</div>
<div class="container-fluid main-content new_dpt_bottom">
  
		<div class="row">
		  <div class="col-md-12">
			<div class="ew-page-v2">
			  <div class="ew-page-head">
				<div class="ew-page-head-left">
				  <h1 class="ew-page-title"><?php echo htmlspecialchars($state_page_title); ?></h1>
				</div>
			  </div>
			  <div class="ew-card ew-erp-list">
				<div class="ew-card-toolbar">
				  <h2>State List</h2>
				  <div class="ew-toolbar-right">
					<div class="ew-list-toolbar__tools"></div>
					<button type="button" class="ew-btn-v2 ew-btn-v2-primary" id="openCreateState">
					  Create <i class="fa fa-plus"></i>
					</button>
				  </div>
				</div>
				<div class="ew-table-wrap widget-content padded clearfix new_dept">
						<table class="table table-bordered table-striped" id="dataTable1">
							<thead>
								<th class="table-title" style="width:8%">S.No</th>
								<th class="table-title" style="width:16%">Code</th>
								<th class="table-title" style="width:28%">State</th>
								<th class="table-title" style="width:24%">Country</th>
								<th class="table-title" style="width:12%">Action</th>              
							</thead>
							<tbody>
							<?php
								$query = "select * from state where " . ew_geo_scope_where($conn);
								$result = mysqli_query($conn, $query);
								$state_rows = array();
								if ($result) {
									while ($row = mysqli_fetch_array($result)) {
										$state_rows[] = $row;
									}
								}
								$state_usage = ew_master_usage_map($conn, 'state', array_column($state_rows, 'state_id'));
								$i = 1;
								foreach ($state_rows as $row) {
							?>
								<tr>
									<td class="text-center"><?php echo $i; ?></td>
									<td><?php echo htmlspecialchars($row['state_code'] ?? ''); ?></td>
									<td><?php echo $row['state_name']; ?></td>
									<td><?php echo htmlspecialchars($row['country_name'] ?? ''); ?></td>
									
									<td class="actions center-content ">
										<div class="action-buttons">
											<?php echo ew_master_edit_action_html(array(
												'in_use' => !empty($state_usage[(int) $row['state_id']]),
												'button_id' => (int) $row['state_id'],
												'button_class' => 'table-actions btn-edit',
											)); ?>
											<?php 
											if($row['status'] == 0)
											{
											?>
											<a class="table-actions btn-active" data-status="<?php echo $row['status']  ?>" title="InActive" id="<?php echo $row['state_id'] ?>"><i class="fa fa-check"></i></a>
											<?php 
											}
											else
											{
											?>
											<a class="table-actions btn-active" style="color:red;" data-status="<?php echo $row['status']  ?>" title="Active" id="<?php echo $row['state_id'] ?>"><i class="fa fa-times"></i></a>
											<?php 
											}
											?>
											<a title="Delete" href="#myModal" class="table-actions btn-trash" data-toggle="modal" id="<?php echo $row['state_id'] ?>"><i class="fa fa-trash-o"></i></a>
											
										</div>
									</td>
								</tr>
							<?php 
									$i++;
								}	
							?>
	
							</tbody>
						</table>
				</div>
			  </div>
			</div>
		  </div>
		</div>
	<?php require_once EW_WEB_ROOT . '/include/footer.php'; ?>
	</div>	

		
		<script type="text/javascript">
		$(document).ready(function(){

		//Duplication
		var dup_chk = true;
		function duplicate_check(){
			var department_name = $("#department_name").val();
			var edit_id = $("#edit_id").val();
			$.ajax({
				cache: false,
				url: 'check_existing.php', // url where to submit the request
				type : "GET", //type of action POST || GET
				dataType : 'json',// data type
				async: false,
				data : {cmd: "chk_department",department_name:department_name, edit_id: edit_id}, // post data || get data
				success : function(result) {
				      $(".form-data-saving").hide();
					dup_chk = true;
					console.log(result);
					if(result[0] == 1){
						$(".dup-check").html(result[1]).css("color","#f00");
						dup_chk = false;
					}
					else{
						$(".dup-check").html(result[1]).css("color","green");
					}
				},
				error: function(jqxhr) {
					console.log(jqxhr.responseText);
				}
			});
		}
		
	
		//button Save
			$(document).on('click','#save',function(){
				var data = $('#state_form').serialize();
				
				if($('#state_form').valid() == true)
				{
					//$(this).attr("disabled",true);
					$.ajax({
						url:"save_details.php",
						type:"post",
						dataType:"json",
						data:data,
						success:function(result){
							console.log(result);
							if(result == 1){
								$(".form-data-saving").hide();
								$("#alert-status").text("");
								$("#alert-message").text("Saved Successfully please wait until page refresh");
								$("#alert-container").addClass("alert-success").slideDown(800).fadeTo(1000, 500).slideUp(800, function(){
								$("#alert-container").hide();
								$("#alert-container").removeClass("alert-success");
								location.reload();
								});
							}
							else
							{
								$(".form-data-saving").hide();
								$("#alert-status").text("Alert !!! ");
								$("#alert-message").text("Data Saving Failed");
								$("#alert-container").addClass("alert-danger").slideDown(800).fadeTo(1000, 500).slideUp(800, function(){
								$("#alert-container").hide();
								$("#alert-container").removeClass("alert-danger");
								});
							}
						},
						error:function(jqxhr)
						{
							ewToast(jqxhr.responseText, 'error');
						}
					});
				}
			});
		$(document).on('click','.close-popup',function(){
				$(".form-data-saving").hide();
				$("#alert-status").text("");
				$("#alert-message").text("Saved Successfully please wait until page refresh");
				$("#alert-container").addClass("alert-success").slideDown(800).fadeTo(1000, 500).slideUp(800, function(){
				$("#alert-container").hide();
				$("#alert-container").removeClass("alert-success");
				location.reload();
				});
			});
		//Button Delete
			$(document).on('click', '.btn-trash', function(ev){
				var del_id = $(this).attr("id");
				$(".btn-confirm-delete").attr("id",del_id);
			});
			$(document).on('click', '.delete-error-popup-close', function(ev){
				$(".delete-error-popup").hide();
			});
			$(document).on('click', '.btn-confirm-delete', function(ev){
				$(".form-data-saving").show();
				$.post('save_details.php', { form_name: "del_state", tbl_id: $(this).attr("id") }, function(data,status){	
				console.log(data);
					if(data == 1){
						$(".form-data-saving").hide();
						$("#alert-status").text("");
						$("#alert-message").text("State Deleted successfully...");
						$("#alert-container").addClass("alert-success").slideDown(800).fadeTo(1000, 500).slideUp(800, function(){
							$("#alert-container").hide();
							$("#alert-container").removeClass("alert-success");
							location.reload();
						});
					}
					else if(data == "404-del"){
						$(".delete-error-popup").show();
						$(".form-data-saving").hide();
					}
					else{
						$(".form-data-saving").hide();
						$("#alert-status").text("Alert !!! ");
						$("#alert-message").text("State deletion failed");
						$("#alert-container").addClass("alert-danger").slideDown(800).fadeTo(1000, 500).slideUp(800, function(){
							$("#alert-container").hide();
							$("#alert-container").removeClass("alert-danger");
						});
					}
				});
			});
		//Active Inactive
			$(document).on('click', '.btn-active', function(ev){
				$(".form-data-saving").show();
				var status1='';
				var msg='';
				var status = $(this).attr('data-status');
				if(status == '1'){
					status1='0';
					msg = "Activated";
				}
				else{
					status1='1';
					msg = "In-Activated";
				}
				$.post('save_details.php', { form_name: "inacv_state", tbl_id: $(this).attr("id"),status:status1}, function(data,status){
					console.log(data);
					if(data == 1){
						$(".form-data-saving").hide();
						$("#alert-status").text("");
						$("#alert-message").text("State Is "+msg+"...");
						$("#alert-container").addClass("alert-success").slideDown(800).fadeTo(1000, 500).slideUp(800, function(){
						$("#alert-container").hide();
						$("#alert-container").removeClass("alert-success");
							location.reload();
						});
					}
					
					else if(data == 2){
						$(".form-data-saving").hide();
						$("#alert-status").text("");
						$("#alert-message").text("State Is "+msg+"...");
						$("#alert-container").addClass("alert-danger").slideDown(800).fadeTo(1000, 500).slideUp(800, function(){
						$("#alert-container").hide();
						$("#alert-container").removeClass("alert-danger");
							location.reload();
						});
					}
					else if(data == "404-del"){
						$(".delete-error-popup").show();
						$(".form-data-saving").hide();
					}
					
				});
			});
			
			
			$('#openCreateState').on('click', function(){
				$('#form_name').val('add_state');
				$('#edit_id').val('');
				$('#state_name').val('');
				$('#state_code').val('');
				$('#country_name').val('');
				$.getJSON('fetch_details.php', { cmd: 'get_state_next_code', scope: $('#geo_scope').val() }, function(data) {
					$('#state_code').val(data && data.state_code ? data.state_code : '');
				});
				$('#stateModalTitle').text('Create State');
				ewV2OpenModal('stateModal');
			});

			//	Button Edit
			$(document).on('click', '.btn-edit', function(ev){
				$(".form-data-saving").show();
				var tbl_id = $(this).attr("id");
				$.ajax({
					cache: false,
					url: 'fetch_details.php', // url where to submit the request
					type : "GET", // type of action POST || GET
					dataType : 'json', // data type
					data : { cmd: "get_state_details", tbl_id: tbl_id }, // post data || get data
					success : function(result) {
					console.log(result);
						$(".form-data-saving").hide();
						$("#form_name").val("edit_state");
						$("#edit_id").val(result['state_id']);
						$("#state_code").val(result['state_code'] || '');
						$("#state_name").val(result['state_name']);
						$("#country_name").val(result['country_name'] || '');
						$('#stateModalTitle').text('Edit State');
						ewV2OpenModal('stateModal');
					},
					error: function(jqxhr) {
						ewToast(jqxhr.responseText, 'error');
					}
				});
			});

			
			//Button Reset
			$(document).on('click', '.btn-reset', function(ev){
				$('#form_name').val('add_state');
				$('#edit_id').val('');
				$('#state_name').val('');
				$('#state_code').val('');
				$('#country_name').val('');
				ewV2CloseModal('stateModal');
			});

				
		});
		$(window).load(function() {
			$(".loading-page").hide();
		});
		</script>
		<div class="alert" id="alert-container" style="display:none;">
		<button type="button" class="close" data-dismiss="alert">x</button>
		<strong id="alert-status"></strong>
		<span id="alert-message"></span>
		</div>
        
     
	    <div class="modal fade popup_close" id="myModal">
		    <div class="modal-dialog">
			<div class="modal-content">
			  <div class="modal-header">
			    <button aria-hidden="true" class="close" data-dismiss="modal" type="button">&times;</button>
			    <h4 class="modal-title" style="color:#fff">
			      Alert!
			    </h4>
			  </div>
			    
				<div class="modal-body">
				    <h5 text-align="center">
				     Do you want to Delete This Record ?
				    </h5>
					<div class="modal-footer">
					    <button class="btn btn-primary btn-confirm-delete" data-dismiss="modal" type="button" id="">Yes</button>
					    <button class="btn btn-default-outline" data-dismiss="modal" type="button" id="">No</button>
					</div>
				</div>
			</div>
		    </div>
                </div>
				
		<div class="delete-error-popup" >
		    <div class="popup_overlay" id="popup_overlay"></div>
			<div class="popup" id="popup">
			    <div class="popup_message">
			    <h5 class="popup-title">Alert ! </h5>
				    This Data Cannot Delete.Used by another record. so you can't Delete !!! <br/> &nbsp; <br/>
			    <button class="btn btn-sm btn-danger delete-error-popup-close" id="">Close</button> <br/> &nbsp; <br/>
			    </div>
			    <!--<span class="popup_close" id="popup_close">X</span>-->
			</div>
		</div>

		<div class="ew-v2-modal-backdrop" id="stateModal">
		  <div class="ew-v2-modal">
			<div class="ew-v2-modal-head">
			  <h3 id="stateModalTitle">Create State</h3>
			  <button type="button" class="ew-v2-modal-close" data-ew-v2-close aria-label="Close">&times;</button>
			</div>
			<div class="ew-v2-modal-body">
			  <form class="form-horizontal" id="state_form">
				<input type="hidden" id="form_name" name="form_name" value="add_state">
				<input type="hidden" id="edit_id" name="edit_id" value="">
				<input type="hidden" id="geo_scope" name="geo_scope" value="<?php echo htmlspecialchars($geo_scope, ENT_QUOTES, 'UTF-8'); ?>">
				<div id="response" class="alert alert-danger" style="display:none;">
				  <div class="message" style="text-align:center"></div>
				</div>
				<div class="form-group">
				  <label class="control-label">State Code :</label>
				  <input type="text" id="state_code" name="state_code" class="form-control" readonly placeholder="<?php echo htmlspecialchars(ew_master_format_code(ew_master_code_prefix('State Master'), 1)); ?>" />
				</div>
				<div class="form-group">
				  <label class="control-label">State Name <span style="color:red;">*</span> :</label>
				  <input type="text" id="state_name" name="state_name" class="form-control" required/>
				</div>
				<div class="form-group">
				  <label class="control-label">Country <span style="color:red;">*</span> :</label>
				  <input type="text" id="country_name" name="country_name" class="form-control" required autocomplete="off"/>
				</div>
			  </form>
			</div>
			<div class="ew-v2-modal-foot">
			  <button type="button" class="btn btn-default-outline btn-reset" data-ew-v2-close>Cancel</button>
			  <button class="btn btn-primary" type="button" id="save">Submit</button>
			</div>
		  </div>
		</div>
		
  </body>
</html>