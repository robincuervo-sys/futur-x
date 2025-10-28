<?php
/**
 * FUTUR-X · Secure Twilio Configuration
 * --------------------------------------
 * This file handles Twilio client initialization securely
 * using environment variables instead of hardcoded secrets.
 */

require_once '/home/u472299872/domains/futuristica.llc/public_html/vendor/autoload.php';
use Twilio\Rest\Client;

$TWILIO_SID   = getenv('TWILIO_SID')   ?: 'TWILIO_ACCOUNT_SID';
$TWILIO_TOKEN = getenv('TWILIO_TOKEN') ?: 'TWILIO_AUTH_TOKEN';
$TWILIO_FROM  = getenv('TWILIO_FROM')  ?: 'whatsapp:+14155238886';

function createTwilio(): Client {
    global $TWILIO_SID, $TWILIO_TOKEN;
    return new Client($TWILIO_SID, $TWILIO_TOKEN);
}

function logTwilioMessage(string $to, string $body, string $status): void {
    $logDir = __DIR__ . '/logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0775, true);
    }
    $logFile = $logDir . '/notify_sent.log';
    $entry = sprintf("[%s] TO: %s | STATUS: %s | MESSAGE: %s\n", date('Y-m-d H:i:s'), $to, $status, str_replace("\n", ' ', $body));
    @file_put_contents($logFile, $entry, FILE_APPEND);
}
