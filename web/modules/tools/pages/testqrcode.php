<?php
require_once dirname(__DIR__, 3) . '/include/connect.php';
//require_once("save_admin.php");
include EW_WEB_ROOT . '/include/function.php';
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Package Details</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0/css/bootstrap.min.css" integrity="sha384-Gn5384xqQ1aoWXA+058RXPxPg6fy4IWvTNh0E263XmFcJlSAwiGgFAW/dAiS6JXm" crossorigin="anonymous">
    <link href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet" />
   
    <script src="https://code.jquery.com/jquery-3.2.1.slim.min.js" integrity="sha384-KJ3o2DKtIkvYIK3UENzmM7KCkRr/rE9/Qpg6aAZGJwFDMVNA/GpGFF93hXpG5KkN" crossorigin="anonymous"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.12.9/umd/popper.min.js" integrity="sha384-ApNbgh9B+Y1QKtv3Rn7W3mgPxhU9K/ScQsAP7hUibX39j7fakFPskvXusvfa0b4Q" crossorigin="anonymous"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0/js/bootstrap.min.js" integrity="sha384-JZR6Spejh4U02d8jOt6vLEHfe/JQGiRRSQQxSfFWpi1MquVdAyjUar5+76PVCmYl" crossorigin="anonymous"></script>
<style>
    body{
    margin-top:20px;
    color: var(--ewd-text2, #484b51);
}
.text-secondary-d1 {
    color: var(--ewd-muted, #728299)!important;
}
.page-header {
    margin: 0 0 1rem;
    padding-bottom: 1rem;
    padding-top: .5rem;
    border-bottom: 1px dotted var(--ewd-border, #e2e2e2);
    display: -ms-flexbox;
    display: flex;
    -ms-flex-pack: justify;
    justify-content: space-between;
    -ms-flex-align: center;
    align-items: center;
}
.page-title {
    padding: 0;
    margin: 0;
    font-size: 1.75rem;
    font-weight: 300;
}
.brc-default-l1 {
    border-color: var(--ewd-border, #dce9f0)!important;
}

.ml-n1, .mx-n1 {
    margin-left: -.25rem!important;
}
.mr-n1, .mx-n1 {
    margin-right: -.25rem!important;
}
.mb-4, .my-4 {
    margin-bottom: 1.5rem!important;
}

hr {
    margin-top: 1rem;
    margin-bottom: 1rem;
    border: 0;
    border-top: 1px solid rgba(0,0,0,.1);
}

.text-grey-m2 {
    color: var(--ewd-muted, #888a8d)!important;
}

.text-success-m2 {
    color: var(--ewd-success, #86bd68)!important;
}

.font-bolder, .text-600 {
    font-weight: 600!important;
}

.text-110 {
    font-size: 110%!important;
}
.text-blue {
    color: var(--ewd-info, #478fcc)!important;
}
.pb-25, .py-25 {
    padding-bottom: .75rem!important;
}

.pt-25, .py-25 {
    padding-top: .75rem!important;
}
.bgc-default-tp1 {
    background-color: rgba(121,169,197,.92)!important;
}
.bgc-default-l4, .bgc-h-default-l4:hover {
    background-color: var(--ewd-surface, #f3f8fa)!important;
}
.page-header .page-tools {
    -ms-flex-item-align: end;
    align-self: flex-end;
}

.btn-light {
    color: var(--ewd-muted, #757984);
    background-color: var(--ewd-surface, #f5f6f9);
    border-color: var(--ewd-border, #dddfe4);
}
.w-2 {
    width: 1rem;
}

.text-120 {
    font-size: 120%!important;
}
.text-primary-m1 {
    color: var(--ewd-info, #4087d4)!important;
}

.text-danger-m1 {
    color: var(--ewd-danger, #dd4949)!important;
}
.text-blue-m2 {
    color: var(--ewd-info, #68a3d5)!important;
}
.text-150 {
    font-size: 150%!important;
}
.text-60 {
    font-size: 60%!important;
}
.text-grey-m1 {
    color: var(--ewd-muted, #7b7d81)!important;
}
.align-bottom {
    vertical-align: bottom!important;
}




</style>
</head>
<body>
<?php if(isset($_GET['grn_no'])){
    $grn_no = $_GET['grn_no'];
    $grn_date = $_GET['grn_date'];
    // echo $grn_no;
    //exit();

    // $grn = "Moha00083";
    // $grn_no = '07-01-2022';

    $dt = explode('-',$grn_date);

    //print_r($date);

    $month = $dt[1];
    $year = $dt[2];

    // echo "Month:".$month;
    // echo "<br>";
    // echo "Year:".$year;

if($dt[1]<=3){
    $m=4;
    $m1= 1;
    $y=$dt[2];
    $trans_name = "transaction_".$m1."_".$dt[2];
    $trans_image_name = "transaction_images_".$m1."_".$dt[2];
    $trans_invoice_name = "transaction_invoice_".$m1."_".$dt[2];
}
else if(($dt[1]>=4) && ($dt[1]<=6)){
    $m=1;
    $m1= 2;
    $y=$dt[2];
    $trans_name = "transaction_".$m1."_".$dt[2];
    $trans_image_name = "transaction_images_".$m1."_".$dt[2];
    $trans_invoice_name = "transaction_invoice_".$m1."_".$dt[2];
}
else if(($dt[1]>=7) && ($dt[1]<=9)){
    $m=2;
    $m1= 3;
    $y=$dt[2];
    $trans_name = "transaction_".$m1."_".$dt[2];
    $trans_image_name = "transaction_images_".$m1."_".$dt[2];
    $trans_invoice_name = "transaction_invoice_".$m1."_".$dt[2];
}
else{
    $m=3;
    $m1= 4;
    $y=$dt[2];
    $trans_name = "transaction_".$m1."_".$dt[2];
    $trans_image_name = "transaction_images_".$m1."_".$dt[2];
    $trans_invoice_name = "transaction_invoice_".$m1."_".$dt[2];
}
    $safe_grn = mysqli_real_escape_string($conn, $grn_no);
    $query = "select * from transaction_".$m1."_".$dt[2]." where grn_no='$safe_grn' and " . ew_sql_not_cancelled_booking('booking_status') . " order by grn_date desc limit 1";
    $result = mysqli_query($conn,$query);
    
   // $i=1;
    while($row = mysqli_fetch_array($result))
    {
         $consignor = get_client_name($conn,$row['consigner']);
         $consignee = get_client_name($conn,$row['consignee']);
         $status = get_trans_status($row['status']);

        $query2 = "select sum(qty) as pkge from transaction_invoice_".$m1."_".$dt[2]." where transaction_id='".$row['transaction_id']."' ";
         $pkg_q=mysqli_query($conn,$query2);
         $pkg_r=mysqli_fetch_array($pkg_q);
         $qty = $pkg_r['pkge'];
         //$i++;
    }   


    
?>
<div class="page-content container">
    <div class="page-header text-blue-d2">
        <h1 class="page-title text-secondary-d1">
            Pacakge information
            <small class="page-info">
                <i class="fa fa-angle-double-right text-80"></i>
                GRN NO: <?php echo $grn_no; ?>
            </small>
        </h1>

        <!-- <div class="page-tools">
            <div class="action-buttons">
                <a class="btn bg-white btn-light mx-1px text-95" href="#" data-title="Print">
                    <i class="mr-1 fa fa-print text-primary-m1 text-120 w-2"></i>
                    Print
                </a>
                <a class="btn bg-white btn-light mx-1px text-95" href="#" data-title="PDF">
                    <i class="mr-1 fa fa-file-pdf-o text-danger-m1 text-120 w-2"></i>
                    Export
                </a>
            </div>
        </div> -->
    </div>

    <div class="container px-0">
        <div class="row mt-4">
            <div class="col-12 col-lg-10 offset-lg-1">
                <div class="row">
                    <div class="col-12">
                        <div class="text-center text-150">
                            <i class="fa fa-book fa-2x text-success-m2 mr-1"></i>
                            <span class="text-default-d3">Elite Wave 360</span>
                        </div>
                    </div>
                </div>
                <!-- .row -->

                <hr class="row brc-default-l1 mx-n1 mb-4" />

                <div class="row">
                    <div class="col-sm-6">
                        <div>
                            <span class="text-sm text-grey-m2 align-middle">From:</span>
                            <span class="text-600 text-110 text-blue align-middle"><?php echo $consignor;?></span>
                        </div>
                        <div>
                            <span class="text-sm text-grey-m2 align-middle">To:</span>
                            <span class="text-600 text-110 text-blue align-middle"><?php echo $consignee;?></span>
                        </div>
            
                        <div>
                            <span class="text-sm text-grey-m2 align-middle">Qty:</span>
                            <span class="text-600 text-110 text-blue align-middle"><?php echo $qty;?></span>
                        </div>
                        <!-- <div class="text-grey-m2">
                            <div class="my-1">
                                Street, City
                            </div>
                            <div class="my-1">
                                State, Country
                            </div>
                            <div class="my-1"><i class="fa fa-phone fa-flip-horizontal text-secondary"></i> <b class="text-600">111-111-111</b></div>
                        </div> -->
                    </div>
                    <!-- /.col -->

                    <div class="text-95 col-sm-6 align-self-start d-sm-flex justify-content-end">
                        <hr class="d-sm-none" />
                        <div class="text-grey-m2">
                            <div class="mt-1 mb-2 text-secondary-m1 text-600 text-125">
                              
                            </div>

                            <div class="my-2"><i class="fa fa-circle text-blue-m2 text-xs mr-1"></i> <span class="text-600 text-90">GRN No:</span> <?php echo $grn_no; ?></div>

                            <div class="my-2"><i class="fa fa-circle text-blue-m2 text-xs mr-1"></i> <span class="text-600 text-90">Booked Date:</span> <?php echo $grn_date;?></div>

                            <div class="my-2"><i class="fa fa-circle text-blue-m2 text-xs mr-1"></i> <span class="text-600 text-90">Status:</span> <span class="badge badge-warning badge-pill px-25"><?php echo $status;?></span></div>
                        </div>
                    </div>
                    <!-- /.col -->
                </div>

                <!-- <div class="mt-4">
                    <div class="row text-600 text-white bgc-default-tp1 py-25">
                        <div class="d-none d-sm-block col-1">#</div>
                        <div class="col-9 col-sm-5">Description</div>
                        <div class="d-none d-sm-block col-4 col-sm-2">Qty</div>
                        <div class="d-none d-sm-block col-sm-2">Unit Price</div>
                        <div class="col-2">Amount</div>
                    </div>

                    <div class="text-95 text-secondary-d3">
                        <div class="row mb-2 mb-sm-0 py-25">
                            <div class="d-none d-sm-block col-1">1</div>
                            <div class="col-9 col-sm-5">Domain registration</div>
                            <div class="d-none d-sm-block col-2">2</div>
                            <div class="d-none d-sm-block col-2 text-95">$10</div>
                            <div class="col-2 text-secondary-d2">$20</div>
                        </div>

                        <div class="row mb-2 mb-sm-0 py-25 bgc-default-l4">
                            <div class="d-none d-sm-block col-1">2</div>
                            <div class="col-9 col-sm-5">Web hosting</div>
                            <div class="d-none d-sm-block col-2">1</div>
                            <div class="d-none d-sm-block col-2 text-95">$15</div>
                            <div class="col-2 text-secondary-d2">$15</div>
                        </div>

                        <div class="row mb-2 mb-sm-0 py-25">
                            <div class="d-none d-sm-block col-1">3</div>
                            <div class="col-9 col-sm-5">Software development</div>
                            <div class="d-none d-sm-block col-2">--</div>
                            <div class="d-none d-sm-block col-2 text-95">$1,000</div>
                            <div class="col-2 text-secondary-d2">$1,000</div>
                        </div>

                        <div class="row mb-2 mb-sm-0 py-25 bgc-default-l4">
                            <div class="d-none d-sm-block col-1">4</div>
                            <div class="col-9 col-sm-5">Consulting</div>
                            <div class="d-none d-sm-block col-2">1 Year</div>
                            <div class="d-none d-sm-block col-2 text-95">$500</div>
                            <div class="col-2 text-secondary-d2">$500</div>
                        </div>
                    </div> -->

                    <div class="row border-b-2 brc-default-l2"></div>


                    <!-- <div class="row mt-3">
                        <div class="col-12 col-sm-7 text-grey-d2 text-95 mt-2 mt-lg-0">
                            Extra note such as company or payment information...
                        </div>

                        <div class="col-12 col-sm-5 text-grey text-90 order-first order-sm-last">
                            <div class="row my-2">
                                <div class="col-7 text-right">
                                    SubTotal
                                </div>
                                <div class="col-5">
                                    <span class="text-120 text-secondary-d1">$2,250</span>
                                </div>
                            </div>

                            <div class="row my-2">
                                <div class="col-7 text-right">
                                    Tax (10%)
                                </div>
                                <div class="col-5">
                                    <span class="text-110 text-secondary-d1">$225</span>
                                </div>
                            </div>

                            <div class="row my-2 align-items-center bgc-primary-l3 p-2">
                                <div class="col-7 text-right">
                                    Total Amount
                                </div>
                                <div class="col-5">
                                    <span class="text-150 text-success-d3 opacity-2">$2,475</span>
                                </div>
                            </div>
                        </div>
                    </div> -->

                    <hr />

                    <div>
                        <span class="text-secondary-d1 text-105">Thank you for your business</span>
                        <a href="#" class="btn btn-info btn-bold px-4 float-right mt-3 mt-lg-0">@Copyright Elite Wave 360</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
    <?php 
    }
    ?>
</body>
</html>
