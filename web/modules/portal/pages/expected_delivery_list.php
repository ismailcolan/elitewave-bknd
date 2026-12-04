<?php
include_once EW_WEB_ROOT . '/include/connect.php';
include_once EW_WEB_ROOT . '/include/function.php';
?>
<!doctype html>
<html lang="en">

<head>
    <?php include EW_WEB_ROOT . '/include/title.php'; ?>
    <?php include EW_WEB_ROOT . '/include/css_js.php'; ?>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <style>
        a.disable {
            pointer-events: none;
            cursor: default;
        }

        .dataTable th.sorting:after,
        .dataTable th.sorting_desc:after {
            top: 17px;
            right: 3px;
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
    width: 53%;
    float: right;
    text-align: right;
    color: var(--ewd-text2, #5f5f5f);
}s
.expected_delivery_tbl{
	margin: 0 auto;
	width: max-content!important;
    max-width: unset!important;

    clear: both;
    border-collapse: collapse;
    table-layout: fixed;
}
th.table-title.sorting_disabled {
    width: 55px!important;
}
th.table-title.sorting {
    width: 111px!important;
}
}
    </style>
</head>

<body class="page-header-fixed bg-1">
    <div class="modal-shiftfix">
        <div class="navbar navbar-fixed-top scroll-hide">
            <?php include_once EW_WEB_ROOT . '/include/header.php'; ?>
            <?php include_once EW_WEB_ROOT . '/include/menu.php'; ?>
        </div>
    <div class="container-fluid main-content new_dpt_bottom">
        <div class="row">
            <div class="col-md-12">
                <div class="ew-page-v2 ew-page-v2--wide-table">
                    <div class="ew-page-head">
                        <div class="ew-page-head-left">
                            <h1 class="ew-page-title">Expected Delivery</h1>
                        </div>
                    </div>
                    <div class="ew-card ew-erp-list">
                        <div class="ew-card-toolbar">
                            <h2>All Expected Deliveries</h2>
                            <div class="ew-toolbar-right">
                                <div class="ew-list-toolbar__tools"></div>
                                <a href="expected_delivery_form.php?create=1" class="ew-btn-v2 ew-btn-v2-primary">Create <i class="fa fa-plus"></i></a>
                            </div>
                        </div>
                        <div class="ew-table-wrap widget-content padded clearfix new_dept">
                        <table class="table table-bordered table-striped expected_delivery_tbl" id="dataTable1">
                            <thead>
                                <th class="table-title" style="width:1%">S.No</th>
                                <th class="table-title" style="width:15%">Origin</th>
								<th class="table-title" style="width:20%">Destination</th>
								<th class="table-title" style="width:10%">Surface</th>
								<th class="table-title" style="width:10%">Express</th>
								<th class="table-title" style="width:7%">Air</th>
								<th class="table-title" style="width:10%">Train</th>
								<th class="table-title" style="width:20%">Notes</th>
								<th class="table-title" style="width:15%">Action</th> 
                            </thead>
                            <tbody>
                                <?php
                                $query = mysqli_query($conn, 'select * from expectded_delivery order by id desc');
                                $i = 1;
                                while ($row = mysqli_fetch_array($query)) {
                                    ?>
                                    <tr>
                                        <td class="text-center"><?php echo $i; ?></td>
                                        <td class="text-center"><?php echo $row['origin']; ?></td>
                                        <td class="text-center"><?php echo $row['destination']; ?></td>
                                        <td class="text-center"><?php echo $row['surface']; ?></td>
                                        <td class="text-center"><?php echo $row['express']; ?></td>
                                        <td class="text-center"><?php echo $row['air'] ?></td>
                                        <td class="text-center"><?php echo $row['train'] ?></td>
                                        <td class="text-center"><?php echo $row['note'] ?></td>
                                        <td>

                                            <!-- <a title="Invoice" href="user_invoice_generate.php?key=<?php  // echo md5($row['user_id']);
                                    ?>" class="table-actions btn-invoice " data-toggle="modal" id="<?php  // echo $row['user_id']
                                    ?>"><i class="fa fa-file"></i></a> -->
                                            <a title="Edit" href="expected_delivery_form.php?key=<?php echo md5($row['id']); ?>" class="table-actions btn-edit" id="<?php echo $row['id'] ?>"><i class="fa fa-pencil"></i></a>

                                            <a title="Delete" href="#myModal" class="table-actions btn-trash" data-toggle="modal" id="<?php echo $row['id'] ?>"><i class="fa fa-trash-o"></i></a>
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
    </div>
    <script type="text/javascript">
        $(document).ready(function() {
            // e.preventDefault();

            $(document).on("click", ".btn-trash", function() {
                var delete_id = $(this).attr('id');
                $(".btn-confirm-delete").attr("id", delete_id);
                //alert(delete_id);
            });

            $(document).on("click", ".btn-confirm-delete", function() {
                $(".form-data-saving").show();

                $.post('https://elitewave360.in/php/save_details.php', {
                    form_name: "delete_expected_delivery",
                    tbl_id: $(this).attr("id")
                }, function(data, status) {
                    console.log(data);
                    if (data != "0") {
                        $(".form-data-saving").hide();
                        $("#alert-status").text("");
                        $("#alert-message").text("Estimated Delivery Deleted successfully...");
                        $("#alert-container").addClass("alert-success").slideDown(800).fadeTo(1000, 500).slideUp(800, function() {
                            $("#alert-container").hide();
                            $("#alert-container").removeClass("alert-success");
                            location.reload();
                        });
                    } else if (data == "404-del") {
                        $(".delete-error-popup").show();
                        $(".form-data-saving").hide();
                    } else {
                        $(".form-data-saving").hide();
                        $("#alert-status").text("Alert !!! ");
                        $("#alert-message").text("Estimated Delivery Deletion Failed");
                        $("#alert-container").addClass("alert-danger").slideDown(800).fadeTo(1000, 500).slideUp(800, function() {
                            $("#alert-container").hide();
                            $("#alert-container").removeClass("alert-danger");
                        });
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

    <div class="delete-error-popup">
        <div class="popup_overlay" id="popup_overlay"></div>
        <div class="popup" id="popup">
            <div class="popup_message">
                <h5 class="popup-title">Alert ! </h5>
                This Data Cannot Delete.Used by another record. so you can't Delete !!! <br /> &nbsp; <br />
                <button class="btn btn-sm btn-danger delete-error-popup-close" id="">Close</button> <br /> &nbsp; <br />
            </div>
            <!--<span class="popup_close" id="popup_close">X</span>-->
        </div>
    </div>
</body>

</html>