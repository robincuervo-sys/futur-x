<?php
// ======================================================
// FUTUR-X / CONFIG MAIL (v3.2)
// Envío mediante Gmail SMTP (cuenta ccofuturistica@gmail.com)
// ======================================================

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once $_SERVER['DOCUMENT_ROOT'] . '/vendor/autoload.php';

function createMailer(): PHPMailer {
    $mail = new PHPMailer(true);

    try {
        // === CONFIG SMTP ===
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'ccofuturistica@gmail.com';
        $mail->Password   = 'GOLDchair8.O.'; // 👈 reemplaza con la App Password de Gmail
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // === CONFIG ESTÉTICA ===
        $mail->CharSet = 'UTF-8';
        $mail->isHTML(true);
        $mail->setFrom('ccofuturistica@gmail.com', 'FUTUR-X Notifications');
    } catch (Exception $e) {
        error_log("MAILER INIT ERROR: " . $e->getMessage());
    }

    return $mail;
}
?>
