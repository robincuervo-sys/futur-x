<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);

$id_tarea = intval($data['id_tarea']);
$id_perfil = intval($data['id_perfil']);
$horas = floatval($data['horas']);

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Error de conexión']);
    exit;
}

// Inserta la asignación
$stmt = $conn->prepare("INSERT INTO resource_assignments (id_tarea, id_perfil, horas_presupuestadas) VALUES (?, ?, ?)");
$stmt->bind_param("iid", $id_tarea, $id_perfil, $horas);
$stmt->execute();

// Ejecuta el motor Python 5D
$python = "/opt/alt/python38/bin/python3.8";
$script = "/home/u472299872/domains/futuristica.llc/public_html/futuristica-saas/FUTUR-X/api/resource_cost_service.py";
$command = escapeshellcmd("$python $script $id_tarea");
exec($command, $output, $return_var);

echo json_encode([
    'success' => $return_var === 0,
    'message' => $return_var === 0 ? "✅ Recurso asignado y costo actualizado" : "⚠️ Asignado, pero error al recalcular costo",
    'log' => $output
]);
