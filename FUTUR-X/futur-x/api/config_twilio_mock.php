<?php
function createTwilio() {
    return new class {
        public function messages() { return $this; }
        public function create($to, $data) {
            $logFile = __DIR__ . '/logs/notify_sent.log';
            $entry = date('Y-m-d H:i:s') . " | MOCK TO: {$to} | BODY: " . substr($data['body'], 0, 120) . "\n";
            @file_put_contents($logFile, $entry, FILE_APPEND);
        }
    };
}
$TWILIO_FROM = 'whatsapp:+14155238886';
