<?php
// ======================================================
// FUTUR-X / TASK-X | notify.php v3.2
// Envío combinado de correo + WhatsApp (Twilio Sandbox / Prod)
// ======================================================

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/config_mail.php';
require_once __DIR__ . '/config_twilio.php';

// ======================================================
// Función principal
// ======================================================
function triggerNotify(array $task): array {
    global $TWILIO_FROM;

    $title    = $task['title']        ?? '(sin título)';
    $msg      = $task['description']  ?? '';
    $mentions = $task['mentions']     ?? [];
    $assignee = $task['assignee']     ?? '';
    $by       = $task['by']           ?? 'Sistema';
    $link     = 'https://futuristica.llc/futuristica-saas/FUTUR-X/FUTUR-X/panels/mmtask_office_v3.html';
    $emails   = array_unique(array_filter(array_merge($mentions, [$assignee])));
    $phone    = $task['phone'] ?? null;

    $summary = [
        'success' => true,
        'mail_sent' => false,
        'wa_sent' => false,
        'title' => $title,
        'to' => []
    ];

    // ======================================================
    // Envío por correo
    // ======================================================
    try {
        $mailer = createMailer();
        foreach ($emails as $to) {
            $mailer->addAddress($to);
            $summary['to'][] = $to;
        }
        $mailer->Subject = "🔔 [FUTUR-X] Nueva tarea: {$title}";
        $mailer->Body = "
        <div style='font-family:Inter,Arial,sans-serif;color:#f8f8f8;background:#0b0b0f;padding:20px;border-radius:8px;'>
          <h2 style='color:#00FFA3;'>FUTUR-X / Task-X</h2>
          <p><b>{$by}</b> te ha asignado o mencionado en una tarea.</p>
          <p><b>Tarea:</b> {$title}</p>
          <p><b>Descripción:</b> {$msg}</p>
          <p><a href='{$link}' style='color:#00FFA3;'>Ver tarea completa</a></p>
        </div>";
        $mailer->send();
        $summary['mail_sent'] = true;
    } catch (Throwable $e) {
        error_log("MAIL ERROR: " . $e->getMessage());
    }

    // ======================================================
    // Envío por WhatsApp (Twilio)
    // ======================================================
    try {
    if ($phone) {
        $client = createTwilio();
        $body = "🔔 FUTUR-X / Task-X\n\nTarea: {$title}\n{$msg}\nAsignado por: {$by}\n{$link}";
        $to = "whatsapp:{$phone}";
        $from = $TWILIO_FROM;

        error_log("TWILIO DEBUG: to={$to}, from={$from}");

        $message = $client->messages->create($to, ["from" => $from, "body" => $body]);
        error_log("TWILIO RESPONSE: " . json_encode($message));

        $summary['wa_sent'] = true;
        logTwilioMessage($phone, $body, 'queued');
    }
} catch (Throwable $e) {
    error_log("TWILIO ERROR: " . $e->getMessage());
}

    // ======================================================
    // Guardar registro global
    // ======================================================
    $logFile = __DIR__ . '/logs/notify_sent.log';
    $logEntry = date('Y-m-d H:i:s') . " | " . json_encode($summary, JSON_UNESCAPED_UNICODE) . "\n";
    @file_put_contents($logFile, $logEntry, FILE_APPEND);

    return $summary;
}

// ======================================================
// Ejecución directa (test)
// ======================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payload = json_decode(file_get_contents('php://input'), true);
    if (!is_array($payload)) {
        echo json_encode(['success' => false, 'error' => 'Invalid JSON']);
        exit;
    }
    $res = triggerNotify($payload);
    echo json_encode($res, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT);
} else {
    echo json_encode(['success' => false, 'error' => 'Use POST with JSON payload']);
}
?>
