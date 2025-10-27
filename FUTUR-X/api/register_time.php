<?php
// =====================================================
// FUTUR-X | Fase 4.3 - Registro de Tiempos (AC Tracking)
// Endpoint: register_time.php
// Autor: Robin Cuervo / Futurística
// =====================================================
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

include_once __DIR__ . '/../../config/db_config.php'; // Ajusta si es necesario

try {
    $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    if ($conn->connect_error) {
        throw new Exception("Error de conexión: " . $conn->connect_error);
    }

    // --- Captura de datos JSON ---
    $data = json_decode(file_get_contents("php://input"), true);
    $id_asignacion = $data['id_asignacion'] ?? null;
    $fecha_registro = $data['fecha_registro'] ?? date('Y-m-d');
    $horas_reportadas = $data['horas_reportadas'] ?? 0;
    $comentarios = $data['comentarios'] ?? '';

    if (!$id_asignacion) {
        throw new Exception("Falta el campo obligatorio: id_asignacion");
    }

    // --- Inserción en time_logs ---
    $sql_insert = "INSERT INTO time_logs (id_asignacion, fecha_registro, horas_reportadas, comentarios)
                   VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql_insert);
    $stmt->bind_param("isds", $id_asignacion, $fecha_registro, $horas_reportadas, $comentarios);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        // --- Ejecutar actualización automática del costo real (AC) ---
        $command = escapeshellcmd("/opt/alt/python38/bin/python3.8 " . __DIR__ . "/actual_cost_service.py " . intval($id_asignacion));
        shell_exec($command);

        echo json_encode(["success" => true, "message" => "Tiempo registrado y AC actualizado"]);
    } else {
        throw new Exception("No se pudo registrar el tiempo.");
    }

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    echo json_encode(["success" => false, "error" => $e->getMessage()]);
}
?>
