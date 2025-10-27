<?php
require 'config.php';
$data = json_decode(file_get_contents('php://input'), true);
foreach ($data['mentions'] as $user) {
  // lookup phone/email in team directory (team.json)
  // send email via PHPMailer
  // send SMS/WhatsApp via Twilio API
}
echo json_encode(["success"=>true]);
?>
