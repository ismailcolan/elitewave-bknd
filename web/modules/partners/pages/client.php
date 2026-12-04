<?php
require_once dirname(__DIR__, 3) . '/include/connect.php';
require_once EW_WEB_ROOT . '/include/function.php';
require_once EW_WEB_ROOT . '/include/client_tally_helpers.php';

client_tally_ensure_schema($conn);

$key = $_REQUEST['key'] ?? '';
$row = array(
    'client_company_name' => '',
    'contact_person' => '',
    'address1' => '',
    'address2' => '',
    'state' => '',
    'city' => '',
    'billing_code' => '',
    'pincode' => '',
    'email' => '',
    'email1' => '',
    'contact_no' => '',
    'contact_no1' => '',
    'gst_no' => '',
    'pan_no' => '',
    'multiple_branches' => 0,
    'automation' => 0,
);
$row = client_tally_merge_row($row);
$is_edit = ($key != '');
if (!$is_edit && empty($_GET['create'])) {
    header('Location:client_list.php');
    exit;
}
if ($is_edit) {
    $client_query = "select * from client where md5(client_id)='" . mysqli_real_escape_string($conn, $key) . "'";
    $client_result = mysqli_query($conn, $client_query);
    if (!$client_result || mysqli_num_rows($client_result) == 0) {
        header('Location:client_list.php');
        exit;
    }
    $row = mysqli_fetch_array($client_result);
}
?>
<!DOCTYPE html>
<html>

<head>
    <?php include EW_WEB_ROOT . '/include/title.php'; ?>
    <?php include EW_WEB_ROOT . '/include/css_js.php'; ?>
    <meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" name="viewport">
    <style>
        #contact_no:invalid {
            color: red;
        }

        #client_form .client-check-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
            min-height: 38px;
        }

        #client_form .client-check-wrap input[type="checkbox"] {
            margin: 0;
        }

        #client_form .client-check-wrap .client-check-text {
            font-weight: normal;
            margin: 0;
            line-height: 1.4;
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
                                <a href="client_list.php" class="ew-back-btn"><i class="fa fa-arrow-left"></i></a>
                                <h1 class="ew-page-title"><?php echo $is_edit ? 'Edit Client' : 'Add Client'; ?></h1>
                            </div>
                            <div class="ew-toolbar-right">
                                <a href="client_list.php" class="ew-btn-v2 ew-btn-v2-outline">View List</a>
                            </div>
                        </div>
                        <div class="ew-card">
                            <div class="ew-form-body">
                            <form id="client_form">

                                <input type="hidden" id="form_name" name="form_name" value="add_client">
                                <input type="hidden" id="edit_id" name="edit_id" value="<?php echo htmlspecialchars($key); ?>">

                                <div id="response" class="alert alert-danger" style="display:none;">
                                    <div class="message" style="text-align:center"></div>
                                </div>

                                <div class="ew-form-grid">
                                    <div class="ew-section-label">General</div>
                                    <div class="ew-field">
                                        <label class="control-label">Client Company Name <span style="color:red;">*</span> :</label>
                                        <input type="text" id="company_name" name="company_name" value="<?php echo htmlspecialchars($row['client_company_name']); ?>" class="form-control" required autocomplete="off" />
                                    </div>
                                    <div class="ew-field">
                                        <label class="control-label">Contact Person <span style="color:red;">*</span> :</label>
                                        <input type="text" name="contact_person" id="contact_person" value="<?php echo htmlspecialchars($row['contact_person']); ?>" class="form-control" required autocomplete="off" />
                                        <span class="dup-check"></span>
                                    </div>
                                    <div class="ew-field">
                                        <label class="control-label">Client Code <span style="color:red;">*</span> :</label>
                                        <input type="text" style="text-transform:uppercase" maxlength="4" name="billing_code" id="billing_code" value="<?php echo htmlspecialchars($row['billing_code']); ?>" class="form-control" required autocomplete="off" <?php if ($is_edit) echo 'readonly'; ?> />
                                        <span class="bill_dup-check"></span>
                                    </div>
                                    <div class="ew-field">
                                        <label class="control-label">Pincode:</label>
                                        <input type="text" name="pincode" id="pincode" minlength="6" maxlength="6" value="<?php echo htmlspecialchars($row['pincode']); ?>" class="form-control" onkeypress="return (event.charCode == 8 || event.charCode == 0) ? null : event.charCode >= 48 && event.charCode <= 57" onpaste="return ewNumericPaste(event,this);" autocomplete="off" />
                                    </div>
                                    <div class="ew-field span-2">
                                        <label class="control-label">Address1 <span style="color:red;">*</span> :</label>
                                        <input type="text" name="address1" id="address1" class="form-control" value="<?php echo htmlspecialchars($row['address1']); ?>" required autocomplete="off" />
                                        <span class="dup-check"></span>
                                    </div>
                                    <div class="ew-field span-2">
                                        <label class="control-label">Address2:</label>
                                        <input type="text" name="address2" id="address2" value="<?php echo htmlspecialchars($row['address2']); ?>" class="form-control" autocomplete="off" />
                                        <span class="dup-check"></span>
                                    </div>
                                    <div class="ew-field">
                                        <label class="control-label">State <span style="color:red;">*</span> :</label>
                                        <select name="state" id="state" class="form-control" required>
                                            <option value="">Select State</option>
                                            <?php
                                            $state_query = "select * from state where status=0 order by state_name";
                                            $state_result = mysqli_query($conn, $state_query);
                                            while ($state_row = mysqli_fetch_array($state_result)) {
                                            ?>
                                                <option value="<?php echo $state_row['state_id']; ?>" <?php if ($row['state'] == $state_row['state_id']) echo 'selected'; ?>><?php echo $state_row['state_name']; ?></option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                    <div class="ew-field">
                                        <label class="control-label">City <span style="color:red;">*</span> :</label>
                                        <select name="city" id="city" class="form-control" required>
                                            <option value="">Select City</option>
                                            <?php
                                            $city_query = "select * from city where status=0 order by city_name";
                                            $city_result = mysqli_query($conn, $city_query);
                                            while ($city_row = mysqli_fetch_array($city_result)) {
                                            ?>
                                                <option value="<?php echo $city_row['city_id']; ?>" <?php if ($row['city'] == $city_row['city_id']) echo 'selected'; ?>><?php echo $city_row['city_name']; ?></option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                    <div class="ew-field">
                                        <label class="control-label">GST No <span style="color:red;">*</span> :</label>
                                        <input type="text" name="gst_no" id="gst_no" class="form-control" value="<?php echo htmlspecialchars($row['gst_no']); ?>" required autocomplete="off" />
                                        <span class="dup-check"></span>
                                    </div>
                                    <div class="ew-field">
                                        <label class="control-label">PAN No <span style="color:red;">*</span> :</label>
                                        <input type="text" name="pan_no" id="pan_no" class="form-control" value="<?php echo htmlspecialchars($row['pan_no']); ?>" required autocomplete="off" />
                                        <span class="dup-check"></span>
                                    </div>
                                    <div class="ew-field">
                                        <label class="control-label">Email <span style="color:red;">*</span> :</label>
                                        <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($row['email']); ?>" class="form-control email_dup-check" required autocomplete="off" />
                                        <span class="email_dup-check-text-status p_css"></span>
                                        <input type="hidden" class="dup-check-status" id="email_val" value="" />
                                    </div>
                                    <div class="ew-field">
                                        <label class="control-label">Email 2 :</label>
                                        <input type="email" name="email1" id="email1" value="<?php echo htmlspecialchars($row['email1']); ?>" class="form-control" autocomplete="off" />
                                    </div>
                                    <div class="ew-field">
                                        <label class="control-label">Contact No <span style="color:red;">*</span> :</label>
                                        <input type="text" name="contact_no" pattern="\d{10}" minlength="10" maxlength="10" id="contact_no" value="<?php echo htmlspecialchars($row['contact_no']); ?>" class="form-control" required autocomplete="off" onpaste="return ewNumericPaste(event,this);" />
                                        <span class="dup-check"></span>
                                    </div>
                                    <div class="ew-field">
                                        <label class="control-label">Contact No 2 :</label>
                                        <input type="text" name="contact_no1" id="contact_no1" pattern="\d{10}" minlength="10" maxlength="10" value="<?php echo htmlspecialchars($row['contact_no1']); ?>" class="form-control" autocomplete="off" onpaste="return ewNumericPaste(event,this);" />
                                        <span class="dup-check"></span>
                                    </div>
                                    <div class="ew-field span-2">
                                        <div class="client-check-wrap">
                                            <input type="checkbox" name="multiple_branches" <?php if ($row['multiple_branches'] == 1) echo 'checked'; ?> id="multiple_branches" />
                                            <label for="multiple_branches" class="client-check-text control-label">Click, If client have multiple branches:</label>
                                        </div>
                                    </div>
                                    <div class="ew-field span-2">
                                        <div class="client-check-wrap">
                                            <input type="checkbox" name="transit_automation" id="transit_automation" <?php if ($row['automation'] == 1) echo 'checked'; ?> />
                                            <label for="transit_automation" class="client-check-text control-label">In Transit Automation, Not Required.:</label>
                                        </div>
                                    </div>

                                    <div class="ew-section-label">Ledger &amp; credit</div>
                                    <div class="ew-field">
                                        <label class="control-label">Under :</label>
                                        <select name="ledger_under" id="ledger_under" class="form-control">
                                            <?php foreach (client_tally_ledger_under_options() as $opt) { ?>
                                                <option value="<?php echo htmlspecialchars($opt); ?>"<?php echo ($row['ledger_under'] ?? '') === $opt ? ' selected' : ''; ?>><?php echo htmlspecialchars($opt); ?></option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                    <div class="ew-field">
                                        <label class="control-label">Alias :</label>
                                        <input type="text" name="client_alias" id="client_alias" value="<?php echo htmlspecialchars($row['client_alias'] ?? ''); ?>" class="form-control" autocomplete="off" />
                                    </div>
                                    <div class="ew-field">
                                        <label class="control-label">Bill-by-bill :</label>
                                        <select name="bill_by_bill" class="form-control"><?php echo client_tally_yesno_options($row['bill_by_bill'] ?? 1, true); ?></select>
                                    </div>
                                    <div class="ew-field">
                                        <label class="control-label">Credit period (days) :</label>
                                        <input type="number" min="0" name="credit_period_days" value="<?php echo (int) ($row['credit_period_days'] ?? 0); ?>" class="form-control" autocomplete="off" />
                                    </div>
                                    <div class="ew-field">
                                        <label class="control-label">Check credit days on entry :</label>
                                        <select name="check_credit_days" class="form-control"><?php echo client_tally_yesno_options($row['check_credit_days'] ?? 0, false); ?></select>
                                    </div>
                                    <div class="ew-field">
                                        <label class="control-label">Start date :</label>
                                        <?php echo ew_date_input(array('id' => 'ledger_start_date', 'name' => 'ledger_start_date', 'value' => $row['ledger_start_date'] ?? '', 'required' => false)); ?>
                                    </div>
                                    <div class="ew-field">
                                        <label class="control-label">GST registration type :</label>
                                        <select name="gst_registration_type" class="form-control">
                                            <?php foreach (client_tally_gst_registration_options() as $opt) { ?>
                                                <option value="<?php echo htmlspecialchars($opt); ?>"<?php echo ($row['gst_registration_type'] ?? 'Regular') === $opt ? ' selected' : ''; ?>><?php echo htmlspecialchars($opt); ?></option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                    <div class="ew-field">
                                        <label class="control-label">Station :</label>
                                        <input type="text" name="station" value="<?php echo htmlspecialchars($row['station'] ?? ''); ?>" class="form-control" autocomplete="off" placeholder="Booking / delivery station" />
                                    </div>
                                    <div class="ew-field">
                                        <label class="control-label">Follower :</label>
                                        <input type="text" name="follower_name" value="<?php echo htmlspecialchars($row['follower_name'] ?? ''); ?>" class="form-control" autocomplete="off" />
                                    </div>
                                    <div class="ew-field">
                                        <label class="control-label">Opening balance (₹) :</label>
                                        <input type="text" name="opening_balance" value="<?php echo htmlspecialchars($row['opening_balance'] ?? '0.00'); ?>" class="form-control text-right" autocomplete="off" />
                                    </div>
                                    <div class="ew-field">
                                        <label class="control-label">Opening balance as on :</label>
                                        <?php echo ew_date_input(array('id' => 'opening_balance_as_on', 'name' => 'opening_balance_as_on', 'value' => $row['opening_balance_as_on'] ?? '', 'required' => false)); ?>
                                    </div>
                                </div>
                            </form>
                            </div>
                            <div class="ew-form-footer">
                                <a class="ew-btn-v2 ew-btn-v2-outline btn-reset" href="client_list.php">Cancel</a>
                                <?php if (!$is_edit) { ?>
                                    <button class="ew-btn-v2 ew-btn-v2-primary" type="button" id="save">Submit</button>
                                <?php } else { ?>
                                    <button class="ew-btn-v2 ew-btn-v2-primary" type="button" id="update">Update</button>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <?php require_once EW_WEB_ROOT . '/include/footer.php'; ?>
    </div>


    <script type="text/javascript">
        $(document).ready(function() {

            //Duplication
            var dup_chk = true;

            function duplicate_check() {
                /* var key = e.keyCode;
                    if (key >= 48 && key <= 57) {
                        e.preventDefault();
                    } */
                var edit_id = $('#edit_id').val();
                var billing_code = $('#billing_code').val();
                $.ajax({
                    cache: false,
                    url: 'check_existing.php', // url where to submit the request
                    type: "GET", //type of action POST || GET
                    dataType: 'json', // data type
                    async: false,
                    data: {
                        cmd: "chk_billingcode",
                        billing_code: billing_code,
                        edit_id: edit_id
                    }, // post data || get data
                    success: function(result) {
                        $(".form-data-saving").hide();
                        dup_chk = true;
                        console.log(result);

                        if (result[0] == 1) {

                            $(".bill_dup-check").html(result[1]).css("color", "#f00");
                            dup_chk = false;
                        } else {
                            $(".bill_dup-check").html(result[1]).css("color", "green");
                        }
                    },
                    error: function(jqxhr) {
                        console.log(jqxhr.responseText);
                    }
                });
            }

		//Check Client Email Exist
	// 	$(document).on('input', '.email_dup-check', function () {
    //     var email_check = $(this).val();
    //     //alert(chk_key);
    //     if (email_check != '') {
    //         $(".email_dup-check-text-status").html('<p style="color:green;"> Checking...</p>');
    //         $.ajax({
    //             url: "check_existing.php",
    //             type: "post",
	// 			dataType:"JSON",
    //             data: {
    //                 cmd: "chk_email_exist",
    //                 email_check: email_check
    //             },
    //             success: function (data) {
    //                 console.log(data[0]);
    //                 if (data[0] == 1) {
    //                     $(".email_dup-check-text-status").html('<p style="color:red;">'+ data[1] +'</p>');
    //                     $(".dup-check-status").val("0");

    //                 } else {
    //                     $(".email_dup-check-text-status").html('<p style="color:green;">'+data[1]+'</p>');
    //                     $(".dup-check-status").val("1");

    //                 }
    //             },
    //             error: function (jqxhr) {
    //                 console.log(jqxhr.responseText);
    //             }
    //         });
    //     }
    // });

        //Check Client Email Exist
        function check_email_duplicate() {
            var email_check = $("#email").val();
            var edit_id = $('#edit_id').val();
            //alert(chk_key);
            if (email_check != '') {
                $(".email_dup-check-text-status").html('<p style="color:green;"> Checking...</p>');
                $.ajax({
                    url: "check_existing.php",
                    type: "post",
                    dataType:"JSON",
                    data: {
                        cmd: "chk_email_exist",
                        email_check: email_check,
                        edit_id: edit_id
                    },
                    success: function (data) {
                        console.log(data[0]);
                        if (data[0] == 1) {
                            $(".email_dup-check-text-status").html('<p style="color:red;">'+ data[1] +'</p>');
                            $(".dup-check-status").val("0");

                        } else {
                            $(".email_dup-check-text-status").html('<p style="color:green;">'+data[1]+'</p>');
                            $(".dup-check-status").val("1");

                        }
                    },
                    error: function (jqxhr) {
                        console.log(jqxhr.responseText);
                    }
                });
            }
        }

        $(document).on('input', '.email_dup-check', function () {
            check_email_duplicate();
        });

		//End
			$('#pincode,#contact_no,#contact_no1').keypress(function (event) {
                return isNumber(event, this)
            });

            function isNumber(evt, element) {
                var charCode = (evt.which) ? evt.which : event.keyCode

                if ((charCode != 45 || $(element).val().indexOf('-') != -1) && // “-” CHECK MINUS, AND ONLY ONE.
                    (charCode != 46 || $(element).val().indexOf('.') != -1) && // “.” CHECK DOT, AND ONLY ONE.
                    (charCode < 48 || charCode > 57))
                    return false;
                return true;
            }
            $(document).on('change', '#state', function() {
                var state_id = $(this).val();
                //alert(state_id);
                $.ajax({
                    url: 'fetch_details.php',
                    type: "post",
                    data: {
                        cmd: "get_city_name",
                        state_id: state_id
                    },
                    success: function(result) {
                        //console.log(result);
                        $('#city').html(result);
                    }
                });
            });

            $(document).on('change', '#transit_automation', function() {
                if ($(this).is(':checked')) {
                    $(this).val('1');
                } else {
                    $(this).val('0');
                }
            });
            $(document).on('change', '#multiple_branches', function() {
                if ($(this).is(':checked')) {
                    $(this).val('1');
                } else {
                    $(this).val('0');
                }
            });
            //button Save
            $(document).on('click', '#save', function () {

duplicate_check();

var data = $('#client_form').serialize();

// If email validation not triggered, allow save
var get_email_val = $('#email_val').val();

if (get_email_val == '') {
    get_email_val = 1;
}

if ($('#client_form').valid() == true && dup_chk && get_email_val == 1) {

    $(this).attr("disabled", true);

    $.ajax({
    url: "save_details.php",
    type: "post",
    data: data,

    success:function(result){

    console.log(result);

    if ($.trim(result) == "1") {

    $(".form-data-saving").hide();
    $("#alert-status").text("");
    $("#alert-message").text("Saved Successfully");
    $("#alert-container")
        .addClass("alert-success")
        .slideDown();

    setTimeout(function () {
        window.location.href = "client_list.php";
    }, 1000);

} else {

    $(".form-data-saving").hide();
    $("#alert-status").text("Alert !!!");
    $("#alert-message").text(result);
    $("#alert-container")
        .addClass("alert-danger")
        .show();
}
},

    error: function(jqxhr) {

        ewToast(jqxhr.responseText, 'error');

        console.log(jqxhr.responseText);
    }
});

} else {

    ewToast("Please check all required fields.", 'warning');
}
});
            //Update Client

            $(document).on('click', '#update', function() {
                //alert('hi');
                check_email_duplicate();
                var data = $('#client_form').serialize();
                //duplicate_check();
            	var get_email_val = $('#email_val').val(); 
                if ($('#client_form').valid() == true && get_email_val == 1) {
                    $(this).attr("disabled", true);
                    $.ajax({
                        url: "save_details.php",
                        type: "post",
                        data: data,
                       success:function(result){

    console.log(result);

   if ($.trim(result) == "1") {

    $(".form-data-saving").hide();
    $("#alert-status").text("");
    $("#alert-message").text("Saved Successfully");
    $("#alert-container")
        .addClass("alert-success")
        .slideDown();

    setTimeout(function () {
        window.location.href = "client_list.php";
    }, 1000);

} else {

    $(".form-data-saving").hide();
    $("#alert-status").text("Alert !!!");
    $("#alert-message").text(result);
    $("#alert-container")
        .addClass("alert-danger")
        .show();
}
},
                        error: function(jqxhr) {
                            ewToast(jqxhr.responseText, 'error');
                        }
                    });
                }
            });

            //End
            $(document).on('click', '.close-popup', function() {
                $(".form-data-saving").hide();
                $("#alert-status").text("");
                $("#alert-message").text("Saved Successfully please wait until page refresh");
                $("#alert-container").addClass("alert-success").slideDown(800).fadeTo(1000, 500).slideUp(800, function() {
                    $("#alert-container").hide();
                    $("#alert-container").removeClass("alert-success");
                    location.reload();
                });
            });
            //Button Delete
            $(document).on('click', '.btn-trash', function(ev) {
                var del_id = $(this).attr("id");
                $(".btn-confirm-delete").attr("id", del_id);
            });
            $(document).on('click', '.delete-error-popup-close', function(ev) {
                $(".delete-error-popup").hide();
            });
            $(document).on('click', '.btn-confirm-delete', function(ev) {
                $(".form-data-saving").show();
                $.post('save_details.php', {
                    form_name: "del_client",
                    tbl_id: $(this).attr("id")
                }, function(data, status) {
                    console.log(data);
                    if (data == 1) {
                        $(".form-data-saving").hide();
                        $("#alert-status").text("");
                        $("#alert-message").text("Client Deleted successfully...");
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
                        $("#alert-message").text("Client deletion failed");
                        $("#alert-container").addClass("alert-danger").slideDown(800).fadeTo(1000, 500).slideUp(800, function() {
                            $("#alert-container").hide();
                            $("#alert-container").removeClass("alert-danger");
                        });
                    }
                });
            });
            //Active Inactive
            $(document).on('click', '.btn-active', function(ev) {
                $(".form-data-saving").show();
                var status1 = '';
                var msg = '';
                var status = $(this).attr('data-status');
                if (status == '1') {
                    status1 = '0';
                    msg = "Activated";
                } else {
                    status1 = '1';
                    msg = "In-Activated";
                }
                $.post('save_details.php', {
                    form_name: "inacv_client",
                    tbl_id: $(this).attr("id"),
                    status: status1
                }, function(data, status) {
                    console.log(data);
                    if (data == 1) {
                        $(".form-data-saving").hide();
                        $("#alert-status").text("");
                        $("#alert-message").text("Client Is " + msg + "...");
                        $("#alert-container").addClass("alert-success").slideDown(800).fadeTo(1000, 500).slideUp(800, function() {
                            $("#alert-container").hide();
                            $("#alert-container").removeClass("alert-success");
                            location.reload();
                        });
                    } else if (data == 2) {
                        $(".form-data-saving").hide();
                        $("#alert-status").text("");
                        $("#alert-message").text("Client Is " + msg + "...");
                        $("#alert-container").addClass("alert-danger").slideDown(800).fadeTo(1000, 500).slideUp(800, function() {
                            $("#alert-container").hide();
                            $("#alert-container").removeClass("alert-danger");
                            location.reload();
                        });
                    } else if (data == "404-del") {
                        $(".delete-error-popup").show();
                        $(".form-data-saving").hide();
                    }

                });
            });


            //	Button Edit
            $(document).on('click', '.btn-edit', function(ev) {
                $(".form-data-saving").show();
                var tbl_id = $(this).attr("id");
                $.ajax({
                    cache: false,
                    url: 'fetch_details.php', // url where to submit the request
                    type: "GET", // type of action POST || GET
                    dataType: 'json', // data type
                    data: {
                        cmd: "get_client_details",
                        tbl_id: tbl_id
                    }, // post data || get data
                    success: function(result) {
                        console.log(result);
                        $(".form-data-saving").hide();
                        $("#form_name").val("edit_client");
                        $("#edit_id").val(result['client_id']);
                        $("#company_name").val(result['client_company_name']);
                        $('#contact_person').val(result['contact_person']);
                        $("#address1").val(result['address1']);
                        $('#address2').val(result['address2']);
                        $("#state").val(result['state']);
                        $('#city').val(result['city']);
                        $("#pincode").val(result['pincode']);
                        $('#email').val(result['email']);
                    $('#email1').val(result['email1']);
                        $('#contact_no').val(result['contact_no']);
                      $('#contact_no1').val(result['contact_no1']);
                        $('#gst_no').val(result['gst_no']);
                        $('#pan_no').val(result['pan_no']);
                        $('#transit_automation').prop(
    'checked',
    result['automation'] == 1
);

$('#multiple_branches').prop(
    'checked',
    result['multiple_branches'] == 1
);
                    },
                    error: function(jqxhr) {
                        ewToast(jqxhr.responseText, 'error');
                    }
                });
            });


            //Button Reset
            $(document).on('click', '.btn-reset', function(ev) {
                $('#form_name').val('add_branch');
                $('#edit_id').val('');
                $('#department_name').val('');
                $('#department_code').val('');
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