<?php
header('Content-Type: application/json');
require_once '../config/database.php';

// VERIFICAR CONEXIÓN PDO
if (!$pdo) {
    echo json_encode(['success' => false, 'error' => 'Error de conexión a BD']);
    exit;
}

$days = isset($_GET['days']) ? intval($_GET['days']) : 7;

try {
    $sql = "
        SELECT
            tm.*,
            DATEDIFF(
                DATE_ADD(
                    DATE(CONCAT(YEAR(CURDATE()), '-', MONTH(fecha_nacimiento), '-', DAY(fecha_nacimiento))),
                    INTERVAL IF(
                        DATE(CONCAT(YEAR(CURDATE()), '-', MONTH(fecha_nacimiento), '-', DAY(fecha_nacimiento))) < CURDATE(),
                        1,
                        0
                    ) YEAR
                ),
                CURDATE()
            ) as dias_restantes,
            YEAR(CURDATE()) - YEAR(fecha_nacimiento) as edad_cumple
        FROM team_members tm
        WHERE estado = 'Activo'
        HAVING dias_restantes >= 0 AND dias_restantes <= ?
        ORDER BY dias_restantes ASC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$days]);
    $birthdays = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'upcoming_birthdays' => $birthdays,
        'count' => count($birthdays)
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Error al cargar cumpleaños: ' . $e->getMessage()
    ]);
}
?>