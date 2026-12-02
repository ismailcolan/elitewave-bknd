<?php
require 'SMPT/PHPMailerAutoload.php';
require_once __DIR__ . '/include/ew_mail_config.php';

function sendAppMail($to_name, $to_mail, $subject, $msg)
{

	if ($to_mail == "") {
		$to_name = 'Elite Wave 360';
		// $to_mail='admin@graciousexpress.com';
		// $to_mail='colanpbt@colanapps.in';
		$to_mail = 'muzaffarahmed.g@colanonline.com';
	}
	// $mail_array = array('mailmeroselin3012@gmail.com','si.aadil@gmail.com');
	// array_push($mail_array,$to_email);

	$mail = new PHPMailer;
	ew_mail_configure_phpmailer($mail);
	// $mail = new PHPMailer;
	// $mail->isSMTP();     // Set mailer to use SMTP
	// $mail->Host = 'sg2plcpnl0032.prod.sin2.secureserver.net';  // Specify main and backup SMTP servers
	// $mail->SMTPAuth = true;    
	// $mail->SMTPSecure = true;                           // Enable SMTP authentication
	// $mail->Username = 'no-reply@graciousexpress.com';                 // SMTP username
	// $mail->Password = 'Admin@123';                           // SMTP password
	// $mail->SMTPSecure = 'TLS';   // Enable TLS encryption, `ssl` also accepted
	// $mail->Port = 587;                                          // TCP port to connect to
	// $mail->From = 'no-reply@graciousexpress.com';
	// $mail->FromName = 'Elite Wave 360';
	//$mail->addAddress('si.aadil@gmail.com', 'Aadil');
	//$mail->addAddress('mailmeroselin3012@gmail.com', 'Roselin');
	$added_to = ew_mail_add_to_recipients($mail, $to_name, $to_mail);
	if ($added_to === 0) {
		return 0;
	}
	ew_mail_add_default_cc($mail);

	// Dear '.$to_name.',
	$mail->isHTML(true);
	$mail->Subject = $subject;
	$mail->Body    = '<body class="respond" leftmargin="0" topmargin="0" marginwidth="0" marginheight="0">    
    <table border="0" width="100%" cellpadding="0" cellspacing="0" bgcolor="ffffff">
    <tr>
    <td align="center">
    	<table border="0" align="center" width="590" cellpadding="0" cellspacing="0" class="container590">
    		<tr>
    			<td height="25" style="font-size: 25px; line-height: 25px;">&nbsp;</td> </tr>
    		<tr>
    			<td align="center">
    
    				<table border="0" align="center" width="590" cellpadding="6" cellspacing="6" style="background-color: #fff;border: 10px solid #20409a;" class="container590">
    
    					<tr>
    						<td align="center" height="70" style="height:70px;background-color: #fff;">
    							<a href="" style="display: block; border-style: none !important; border: 0 !important;"><img width="100" border="0" style="display: block; width: 75%;" src="https://elitewave360.in/web/images/elite-nav.png" alt="" /></a>
    						</td>
    					</tr>

    		<tr>
    			<td align="left">
    				<table border="0" width="590" align="center" cellpadding="0" cellspacing="0" class="container590">
    					<tr>
    						<td align="left" style="color: #888888; font-size: 16px; font-family: Work Sans, Calibri, sans-serif; line-height: 24px;">
    							<p style="line-height: 24px; margin-bottom:15px;"><b>
    
    								Dear Sir / Madam,
    
    							</b></p>' . $msg . '
    							Thanks & Regards,
    						</td>
    						
    					</tr>
    					<tr>
    					<td>
    							<table border="0" width="300" align="left" cellpadding="0" cellspacing="0" style="border-collapse:collapse; mso-table-lspace:0pt; mso-table-rspace:0pt;"
    								class="container590">
    
    								<tr>
    									<td align="left" style="color: #888888; font-size: 14px; font-family: Work Sans, Calibri, sans-serif; line-height: 22px;"
    										class="text_color">
    										<div style="color: #333333; font-size: 14px; font-family: Work Sans, Calibri, sans-serif; mso-line-height-rule: exactly;">
												<p><b>Mohammed Athar<br>
												Director - Domestic & International  Marketing</b></p>
												<p>Phone: +91-9840859711 | +91 9382307611<br> E-mail : athar@elitewave360.in | info@elitewave360.in <br>Website: https://www.elitewave360.in </p>
											</div>
    									</td>
    								</tr>
    
    							</table>
    
    
    							
    						</td>
    					</tr>
    				</table>
    			</td>
    		</tr>      
    		
    				</table>
    			</td>
    		</tr>
    
    		<tr>
    			<td height="25" style="font-size: 25px; line-height: 45px;">&nbsp;</td>
    		</tr>
    	</table>
    </td>
    </tr>
    </table>
    </body>';
	// if(!$mail->send()) {
	// echo 'Mailer Error: ' . $mail->ErrorInfo;
	// return 0;
	// } else {
	// return 1;


	// }
	

	if (!$mail->send()) {
		echo "<pre>";
		echo "Mailer Error: " . $mail->ErrorInfo;
		echo "</pre>";
		return 0;
	}

	return 1;
}

//echo $mail = sendAppMail('Loganathan','tecnovatersloga@gmail.com', 'test mail', 'Hi <B>User</B>! <br/> This is test mail.');


function sendAttachments($to_name, $to_mail, $subject, $file, $image, $msg, $name)
{
	//function sendAttachments($to_name, $to_mail, $subject,$file,$image,$mail_content,$name){


	/*if(count($to_mail)=="")
    	{
    		$to_name='Elite Wave 360';
    		$to_mail='admin@graciousexpress.com';
    	}*/
	//$mail_array = array('mailmeroselin3012@gmail.com','si.aadil@gmail.com');
	//array_push($mail_array,$to_email);

	// $mail = new PHPMailer;
	// $mail->isSMTP();     // Set mailer to use SMTP
	// $mail->Host = 'sg2plcpnl0032.prod.sin2.secureserver.net';  // Specify main and backup SMTP servers
	// $mail->SMTPAuth = true;    
	// $mail->SMTPSecure = true;                           // Enable SMTP authentication
	// $mail->Username = 'no-reply@graciousexpress.com';                 // SMTP username
	// $mail->Password = 'Admin@123';                           // SMTP password
	// $mail->SMTPSecure = 'TLS';   // Enable TLS encryption, `ssl` also accepted
	// $mail->Port = 587;                                          // TCP port to connect to
	// $mail->From = 'no-reply@graciousexpress.com';
	// $mail->FromName = 'Elite Wave 360';
	// $mail->addAddress('si.aadil@gmail.com', 'Aadil');
	// $mail->addAddress('mailmeroselin3012@gmail.com', 'Roselin');

	$mail = new PHPMailer;

	// $mail->SMTPDebug = 1;
$mail->Debugoutput = 'html';

	ew_mail_configure_phpmailer($mail);
	$added_to = ew_mail_add_to_recipients($mail, $to_name, $to_mail);
	if ($added_to === 0) {
		return 0;
	}
	ew_mail_add_default_cc($mail);

	$mail->isHTML(true);


	if (is_array($file)) {
		foreach ($file as $fil) {
			if (file_exists($fil)) {
				$mail->addAttachment($fil);
			}
		}
	} else {
		if (!empty($file) && file_exists($file)) {
			$mail->addAttachment($file);
		}
	}
	if (count($image) > 0) {
		foreach ($image as $val) {
			$mail->addAttachment(trim($val));
		}
	}
	$mail->Subject = $subject;
	$mail->Body    = '<body class="respond" leftmargin="0" topmargin="0" marginwidth="0" marginheight="0">    
    <table border="0" width="100%" cellpadding="0" cellspacing="0" bgcolor="ffffff">
    <tr>
    <td align="center">
    	<table border="0" align="center" width="590" cellpadding="0" cellspacing="0" class="container590">
    		<tr>
    			<td height="25" style="font-size: 25px; line-height: 25px;">&nbsp;</td> </tr>
    		<tr>
    			<td align="center">
    
    				<table border="0" align="center" width="590" cellpadding="6" cellspacing="6" style="background-color: #fff;border: 10px solid #021659;" class="container590">
    
    					<tr>
    						<td align="center" height="70" style="height:70px;background-color: #fff;">
    							<a href="" style="display: block; border-style: none !important; border: 0 !important;"><img width="100" border="0" style="display: block; width: 75%;" src="https://elitewave360.in/web/images/elite-nav.png" alt="" /></a>
    						</td>
    					</tr>

    		<tr>
    			<td align="left">
    				<table border="0" width="590" align="center" cellpadding="0" cellspacing="0" class="container590">
    					<tr>
    						<td align="left" style="color: #888888; font-size: 16px; font-family: Work Sans, Calibri, sans-serif; line-height: 24px;">
    							<p style="line-height: 24px; margin-bottom:15px;"><b>
    
    								Dear Sir/Madam,
    
    							</b></p>' . $msg . '
	
    
    						</td>
    						
    					</tr>
    					<tr>
    					<td>
    							<table border="0" width="300" align="left" cellpadding="0" cellspacing="0" style="border-collapse:collapse; mso-table-lspace:0pt; mso-table-rspace:0pt;"
    								class="container590">
    
    								<tr>
    									<td align="left" style="color: #888888; font-size: 14px; font-family: Work Sans, Calibri, sans-serif; line-height: 22px;"
    										class="text_color">
    										<div style="color: #333333; font-size: 14px; font-family: Work Sans, Calibri, sans-serif; mso-line-height-rule: exactly;">
												<p>Thanks & Regards,<br>
												<b>Mohammed Athar<br>
												Director - Domestic & International  Marketing</b><br>
												Phone: +91-9840859711 | +91 9382307611<br> 
												E-mail : athar@elitewave360.in | info@elitewave360.in <br>
												Website: https://www.elitewave360.in </p>
												<img style="width: 75%;" src="https://elitewave360.in/web/images/Mail_Signature.png" alt="" />
												<p><b>Corporate Office :</b> EliteWave360 Logistics, II Floor, #10/35, M.V.Badran Street, Periamet, Chennai - 600 003., Tamil Nadu, India.</p>
											</div>
    									</td>
    								</tr>
    
    							</table>
    
    
    							
    						</td>
    					</tr>
    				</table>
    			</td>
    		</tr>      
    		
    				</table>
    			</td>
    		</tr>
    
    		<tr>
    			<td height="25" style="font-size: 25px; line-height: 45px;">&nbsp;</td>
    		</tr>
    	</table>
    </td>
    </tr>
    </table>
    </body>';
	// if(!$mail->send()) {
	// echo 'Mailer Error: ' . $mail->ErrorInfo;
	// return 0;
	// } else {
	// return 1;


	// }
// 	echo "<pre>";
// echo "Recipients:\n";
// print_r($to_mail);

// echo "\nAttachment:\n";
// print_r($file);

// echo "\nImages:\n";
// print_r($image);

// echo "</pre>";
	if (!$mail->send()) {
		echo "<pre>";
		echo "Mailer Error: " . $mail->ErrorInfo;
		echo "</pre>";
		return 0;
	}

	return 1;
}

//echo sendAttachments("Roselin","mailmeroselin3012@gmail.com",'test','transaction_pdf/4_2020_37transaction.pdf',array('images/5b6caecab1374lol.png'),'test','tst');

/**
 * Elite Wave branded HTML mail to customer with optional PDF attachment (quotations, etc.).
 */
function sendAppMailWithAttachment($to_name, $to_mail, $subject, $msg, $attachment_path = '', $attachment_name = '', $smtp_opts = null)
{
	$to_mail = trim((string) $to_mail);
	if ($to_mail === '' || !filter_var($to_mail, FILTER_VALIDATE_EMAIL)) {
		return array('ok' => false, 'error' => 'Invalid or missing recipient email.');
	}

	$mail_defaults = ew_mail_smtp_options();
	$mail_cfg = is_array($smtp_opts) ? array_merge($mail_defaults, $smtp_opts) : $mail_defaults;

	$mail = new PHPMailer;
	$mail->isSMTP();
	$mail->Host = $mail_cfg['host'];
	$mail->SMTPAuth = true;
	$mail->Username = $mail_cfg['username'];
	$mail->Password = $mail_cfg['password'];
	$mail->SMTPSecure = $mail_cfg['secure'];
	$mail->Port = (int) $mail_cfg['port'];
	$mail->From = $mail_cfg['from'];
	$mail->FromName = $mail_cfg['from_name'];
	$mail->addAddress($to_mail, $to_name);
	foreach ($mail_cfg['cc'] as $cc_row) {
		if (!is_array($cc_row) || empty($cc_row[0])) {
			continue;
		}
		$cc_name = isset($cc_row[1]) ? $cc_row[1] : '';
		$mail->addCC($cc_row[0], $cc_name);
	}

	$mail->CharSet = 'UTF-8';
	$mail->isHTML(true);
	$mail->Subject = $subject;

	$pdf_attach = null;
	if ($attachment_path !== '') {
		$disp = $attachment_name !== '' ? $attachment_name : basename($attachment_path);
		if (preg_match('/\.pdf$/i', $attachment_path) || preg_match('/\.pdf$/i', $disp)) {
			$pdf_attach = ew_mail_read_valid_pdf_attachment($attachment_path, $disp);
			if (empty($pdf_attach['ok'])) {
				return array('ok' => false, 'error' => $pdf_attach['error'] ?? 'Invalid PDF attachment.');
			}
		} else {
			if (!is_file($attachment_path) || filesize($attachment_path) < 64) {
				return array('ok' => false, 'error' => 'Attachment file is missing or empty.');
			}
			$name = ew_mail_sanitize_attachment_filename($disp, '');
			$mime = 'application/octet-stream';
			$mail->addAttachment($attachment_path, $name, 'base64', $mime);
		}
	}

	if ($pdf_attach !== null) {
		// Base64 for the whole message avoids quoted-printable line quirks on Apple Mail with large HTML + PDF.
		$mail->Encoding = 'base64';
	}

	$full_width = !empty($mail_cfg['full_width']);
	if ($full_width) {
		// Full-bleed layout for marketing campaigns (no fixed 590px center column).
		$mail->Body = '<body class="respond" leftmargin="0" topmargin="0" marginwidth="0" marginheight="0" style="margin:0;padding:0;width:100% !important;-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%;">'
			. '<table border="0" width="100%" cellpadding="0" cellspacing="0" bgcolor="ffffff" style="width:100%;border-collapse:collapse;mso-table-lspace:0pt;mso-table-rspace:0pt;">'
			. '<tr><td align="left" style="padding:0;">'
			. '<table border="0" width="100%" cellpadding="0" cellspacing="0" style="width:100%;background-color:#fff;border:8px solid #20409a;border-collapse:collapse;">'
			. '<tr><td align="center" style="padding:16px 12px 8px;background-color:#fff;">'
			. '<a href="https://www.elitewave360.in" style="display:inline-block;border:0;"><img border="0" style="display:block;max-width:280px;width:auto;height:auto;" src="https://elitewave360.in/web/images/elite-nav.png" alt="EliteWave360" /></a>'
			. '</td></tr>'
			. '<tr><td align="left" style="padding:0;color:#1a1a1a;font-size:16px;font-family:Work Sans, Calibri, sans-serif;line-height:24px;">'
			. '<div style="line-height:24px;color:#1a1a1a;width:100%;">' . $msg . '</div>'
			. '</td></tr>'
			. '<tr><td style="padding:0 16px 18px;">'
			. '<table border="0" width="100%" cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse;border-top:1px solid #e5e7eb;">'
			. '<tr><td align="left" style="padding-top:14px;color:#1a1a1a;font-size:14px;font-family:Work Sans, Calibri, sans-serif;line-height:22px;">'
			. '<p style="margin:0 0 10px;color:#1a1a1a;">Thanks &amp; Regards,</p>'
			. '<p style="margin:0 0 8px;color:#1a1a1a;"><b>Mohammed Athar</b><br>Director - Domestic &amp; International Marketing</p>'
			. '<p style="margin:0;color:#1a1a1a;line-height:22px;">Phone: +91-9840859711 | +91 9382307611<br>'
			. 'E-mail: athar@elitewave360.in | info@elitewave360.in<br>'
			. 'Website: https://www.elitewave360.in</p>'
			. '</td></tr></table>'
			. '</td></tr>'
			. '</table>'
			. '</td></tr></table></body>';
	} else {
		$mail->Body = '<body class="respond" leftmargin="0" topmargin="0" marginwidth="0" marginheight="0">    
    <table border="0" width="100%" cellpadding="0" cellspacing="0" bgcolor="ffffff">
    <tr>
    <td align="center">
    	<table border="0" align="center" width="590" cellpadding="0" cellspacing="0" class="container590">
    		<tr>
    			<td height="25" style="font-size: 25px; line-height: 25px;">&nbsp;</td> </tr>
    		<tr>
    			<td align="center">
    				<table border="0" align="center" width="590" cellpadding="6" cellspacing="6" style="background-color: #fff;border: 10px solid #20409a;" class="container590">
    					<tr>
    						<td align="center" height="70" style="height:70px;background-color: #fff;">
    							<a href="" style="display: block; border-style: none !important; border: 0 !important;"><img width="100" border="0" style="display: block; width: 75%;" src="https://elitewave360.in/web/images/elite-nav.png" alt="" /></a>
    						</td>
    					</tr>
    		<tr>
    			<td align="left">
    				<table border="0" width="590" align="center" cellpadding="0" cellspacing="0" class="container590">
    					<tr>
    						<td align="left" style="color: #1a1a1a; font-size: 16px; font-family: Work Sans, Calibri, sans-serif; line-height: 24px;">
    							<div style="line-height: 24px; color:#1a1a1a;">' . $msg . '</div>
    						</td>
    					</tr>
    					<tr>
    					<td style="padding-top:18px;">
    							<table border="0" width="100%" align="left" cellpadding="0" cellspacing="0" style="border-collapse:collapse; mso-table-lspace:0pt; mso-table-rspace:0pt; border-top:1px solid #e5e7eb;"
    								class="container590">
    								<tr>
    									<td align="left" style="padding-top:14px; color: #1a1a1a; font-size: 14px; font-family: Work Sans, Calibri, sans-serif; line-height: 22px;"
    										class="text_color">
    										<div style="color: #1a1a1a; font-size: 14px; font-family: Work Sans, Calibri, sans-serif; mso-line-height-rule: exactly;">
												<p style="margin:0 0 10px;color:#1a1a1a;">Thanks &amp; Regards,</p>
												<p style="margin:0 0 8px;color:#1a1a1a;"><b>Mohammed Athar</b><br>
												Director - Domestic &amp; International Marketing</p>
												<p style="margin:0;color:#1a1a1a;line-height:22px;">Phone: +91-9840859711 | +91 9382307611<br>
												E-mail: athar@elitewave360.in | info@elitewave360.in<br>
												Website: https://www.elitewave360.in</p>
											</div>
    									</td>
    								</tr>
    							</table>
    						</td>
    					</tr>
    				</table>
    			</td>
    		</tr>      
    				</table>
    			</td>
    		</tr>
    		<tr>
    			<td height="25" style="font-size: 25px; line-height: 45px;">&nbsp;</td>
    		</tr>
    	</table>
    </td>
    </tr>
    </table>
    </body>';
	}

	$mail->AltBody = ew_mail_plain_from_html($msg !== '' ? $msg : 'Please see the attached document.');
	if (!empty($msg)) {
		$mail->AltBody .= "\n\n-- EliteWave360 Logistics --";
	}

	if ($pdf_attach !== null) {
		$mail->addStringAttachment($pdf_attach['bytes'], $pdf_attach['name'], 'base64', 'application/pdf');
	}

	if (!$mail->send()) {
		return array('ok' => false, 'error' => $mail->ErrorInfo);
	}
	return array('ok' => true);
}
