<?php
use PHPMailer\PHPMailer\PHPMailer; use PHPMailer\PHPMailer\Exception;
require_once __DIR__ . '/../../../vendor/autoload.php';
$config = require __DIR__ . '/../../../config/app.php';
function send_parent_email($to, $subject, $html){
  global $config;
  $smtp = $config['smtp'];
  $mail = new PHPMailer(true);
  try {
    $mail->isSMTP(); $mail->Host = $smtp['host']; $mail->SMTPAuth = true;
    $mail->Username = $smtp['username']; $mail->Password = $smtp['password'];
    $mail->SMTPSecure = 'tls'; $mail->Port = $smtp['port'];
    $mail->setFrom($smtp['from_email'], $smtp['from_name']); $mail->addAddress($to);
    $mail->isHTML(true); $mail->Subject = $subject; $mail->Body = $html; return $mail->send();
  } catch (Exception $e){ error_log('Mail error: ' . $mail->ErrorInfo); return false; }
}
