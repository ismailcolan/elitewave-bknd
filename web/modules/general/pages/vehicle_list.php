<?php
require_once dirname(__DIR__, 3) . '/include/connect.php';
require_once EW_WEB_ROOT . '/include/function.php';
ew_geo_scope_ensure_column($conn, 'vehicle');
?>
<!DOCTYPE html>
<html>
  <head>
  <?php include EW_WEB_ROOT . '/include/title.php'; ?>
  <?php include EW_WEB_ROOT . '/include/css_js.php'; ?>
    <meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" name="viewport">
    <style>
// .dataTable th.sorting:after, .dataTable th.sorting_desc:after {
//     top: 9px;
//     right: 2px;
// }
// .dataTable th.sorting:before, .dataTable th.sorting_asc:after {
//     top: 3px;
//     right: 2px;
// }
 .widget-container .widget-content {
            width: 100%;
            overflow-x: auto;
            overflow-y: hidden;
        }

        .vehicle_tab {
            margin: 0 auto;
            width: max-content !important;
            max-width: unset !important;

            clear: both;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .dataTable th.sorting:after,
        .dataTable th.sorting_desc:after {
           top: 17px;
            right: 3px;;
        }

        .dataTable th.sorting:before,
        .dataTable th.sorting_asc:after {
            top: 10px;
            right: 3px;
        }
@media (min-width: 360px) and (max-width:575.98px) { 
div#dataTable1_filter {
    display: block;
}


div#dataTable1_length {
    display: block;
}
.dataTables_filter input {
    width: 112px;
 
}
.dataTables_length {
    width: 43%;
    float: left;
    margin: 5px 0 10px;
}
.dataTables_filter {
    width: 56%;
    float: right;
    text-align: right;
    color: var(--ewd-text2, #5f5f5f);
}
.vehicle_tab{
	margin: 0 auto;
	width: max-content!important;
    max-width: unset!important;

    clear: both;
    border-collapse: collapse;
    table-layout: fixed;
}
th.table-title.sorting {
    width: 248px!important;
}
th.table-title.sorting_disabled {
    width: 55px!important;
}
.dataTable th.sorting:after, .dataTable th.sorting_desc:before {
    top: 16px!important;
    right: 3px;
}
.dataTable th.sorting:before, .dataTable th.sorting_asc:after {
    top: 22px!important;
    right: 3px;
}

}
/* .vehicle_tab{
	margin: 0 auto;
	width: max-content!important;
    max-width: unset!important;

    clear: both;
    border-collapse: collapse;
    table-layout: fixed;
} */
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
			<div class="ew-page-v2 ew-page-v2--wide-table">
			  <div class="ew-page-head">
				<div class="ew-page-head-left">
				  <h1 class="ew-page-title">Vehicles Lists</h1>
				</div>
			  </div>
			  <div class="ew-card ew-erp-list">
				<div class="ew-card-toolbar">
				  <h2>All Vehicles</h2>
				  <div class="ew-toolbar-right">
					<div class="ew-list-toolbar__tools"></div>
					<a href="vehicle.php?create=1" class="ew-btn-v2 ew-btn-v2-primary">Create <i class="fa fa-plus"></i></a>
				  </div>
				</div>
				<div class="ew-table-wrap widget-content padded clearfix new_dept">
						<table class="table table-bordered table-striped vehicle_tab" id="dataTable1">
							<thead>
							<tr>
								<th class="table-title">S.No</th>
								<th class="table-title">Vehicle Number</th>
								<th class="table-title">Vehicle Type</th>
								<th class="table-title">Registration (RC)</th>
								<th class="table-title">Fitness (FC)<br><span class="ew-th-sub">Upto</span></th>
								<th class="table-title">Insurance<br><span class="ew-th-sub">Upto</span></th>
								<th class="table-title">Road Tax<br><span class="ew-th-sub">Upto</span></th>
								<th class="table-title">Interstate Permit<br><span class="ew-th-sub">Upto</span></th>
								<th class="table-title">Emission<br><span class="ew-th-sub">Upto</span></th>
								<th class="table-title">Finance</th>
								<th class="table-title">Vehicle Status</th>
								<th class="table-title sorting_disabled">Action</th>
							</tr>
							</thead>
							<tbody>
							<?php
							$query = 'select * from vehicle';
							$result = mysqli_query($conn, $query);
							$i = 1;
							while ($row = mysqli_fetch_array($result)) {
								?>
								<tr>
									<td class="text-center"><?php echo $i; ?></td>
									<td><?php echo $row['vehicle_number']; ?></td>
									<td><?php echo $row['vehicle_type']; ?></td>
									<?php
									if ($row['registration'] == 'y')
										$registration = 'Yes';
									else
										$registration = 'No';
									?>
									<td><?php echo $registration; ?></td>
									<td><?php echo $row['fitness']; ?></td>
									<td><?php echo $row['insurance']; ?></td>
									<td><?php echo $row['road_tax']; ?></td>
									<td><?php echo $row['permit']; ?></td>
									<td><?php echo $row['emission']; ?></td>
									<td><?php echo $row['finance']; ?></td>
									<td><?php echo $row['vehicle_status']; ?></td>
									<td class="actions center-content ">
										<div class="action-buttons">
											<a title="Edit" href="vehicle.php?key=<?php echo md5($row['vehicle_id']); ?>" class="table-actions btn-edit" id="<?php echo $row['vehicle_id']; ?>"><i class="fa fa-pencil"></i></a>
											<?php
											if ($row['status'] == 0) {
												?>
											<a class="table-actions btn-active" data-status="<?php echo $row['status'] ?>" title="InActive" id="<?php echo $row['vehicle_id'] ?>"><i class="fa fa-check"></i></a>
											<?php
											} else {
											?>
											<a class="table-actions btn-active is-inactive" data-status="<?php echo $row['status'] ?>" title="Active" id="<?php echo $row['vehicle_id'] ?>"><i class="fa fa-times"></i></a>
											<?php
											}
											?>
											<a title="Delete" href="#myModal" class="table-actions btn-trash" data-toggle="modal" id="<?php echo $row['vehicle_id'] ?>"><i class="fa fa-trash-o"></i></a>
											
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
				$.post('save_details.php', { form_name: "del_vehicle", tbl_id: $(this).attr("id") }, function(data,status){	
				console.log(data);
					if(data == 1){
						$(".form-data-saving").hide();
						$("#alert-status").text("");
						$("#alert-message").text("Vehicle Deleted successfully...");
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
						$("#alert-message").text("Vehicle deletion failed");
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
				$.post('save_details.php', { form_name: "inacv_vehicle", tbl_id: $(this).attr("id"),status:status1}, function(data,status){
					console.log(data);
					if(data == 1){
						$(".form-data-saving").hide();
						$("#alert-status").text("");
						$("#alert-message").text("Vehicle  Is "+msg+"...");
						$("#alert-container").addClass("alert-success").slideDown(800).fadeTo(1000, 500).slideUp(800, function(){
						$("#alert-container").hide();
						$("#alert-container").removeClass("alert-success");
							location.reload();
						});
					}
					
					else if(data == 2){
						$(".form-data-saving").hide();
						$("#alert-status").text("");
						$("#alert-message").text("Vehicle Is "+msg+"...");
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
		
  </body>
</html>