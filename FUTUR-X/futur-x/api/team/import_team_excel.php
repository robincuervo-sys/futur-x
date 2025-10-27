<?php
header('Content-Type: application/json');
require_once '../config/database.php';

// VERIFICAR CONEXIÓN PDO
if (!$pdo) {
    echo json_encode(['success' => false, 'error' => 'Error de conexión a BD']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

if (!isset($_FILES['file'])) {
    echo json_encode(['success' => false, 'error' => 'No se recibió archivo']);
    exit;
}

$file = $_FILES['file']['tmp_name'];

// Verificar si es CSV (más simple que Excel)
$fileType = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));

if ($fileType === 'csv') {
    processCSVFile($file);
} else {
    // Para Excel necesitaríamos PHPSpreadsheet
    echo json_encode([
        'success' => false, 
        'error' => 'Formato no soportado. Use archivos CSV.',
        'suggestion' => 'Exporte su Excel como CSV y vuelva a intentar'
    ]);
}

function processCSVFile($file) {
    global $pdo;
    
    $results = [
        'success' => [],
        'errors' => [],
        'warnings' => []
    ];

    if (($handle = fopen($file, "r")) !== FALSE) {
        // Leer primera fila (headers)
        $headers = fgetcsv($handle, 1000, ",");
        $headers = array_map('strtolower', array_map('trim', $headers));
        
        // Validar headers
        $expected_headers = [
            'nombre_completo', 'email', 'telefono', 'rol', 'departamento',
            'fecha_nacimiento', 'fecha_ingreso', 'estado', 'nivel_experiencia',
            'skills', 'avatar_url', 'linkedin_url', 'bio', 'notas'
        ];

        if ($headers !== $expected_headers) {
            fclose($handle);
            echo json_encode([
                'success' => false,
                'error' => 'Cabeceras del CSV no coinciden con el template esperado',
                'expected' => $expected_headers,
                'received' => $headers
            ]);
            return;
        }

        $rowNumber = 1;
        
        // Procesar filas
        while (($row = fgetcsv($handle, 1000, ",")) !== FALSE) {
            $rowNumber++;
            
            // Validaciones básicas
            $errors = [];
            if (empty($row[0])) $errors[] = "Nombre vacío";
            if (empty($row[1]) || !filter_var($row[1], FILTER_VALIDATE_EMAIL)) $errors[] = "Email inválido";
            if (empty($row[3])) $errors[] = "Rol vacío";
            if (empty($row[4])) $errors[] = "Departamento vacío";
            if (empty($row[5])) $errors[] = "Fecha nacimiento vacía";

            if (!empty($errors)) {
                $results['errors'][] = [
                    'row' => $rowNumber,
                    'data' => $row[0] . ' (' . $row[1] . ')',
                    'errors' => $errors
                ];
                continue;
            }

            // Insertar en BD
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO team_members (
                        nombre_completo, email, telefono, rol, departamento,
                        fecha_nacimiento, fecha_ingreso, estado, nivel_experiencia,
                        skills, avatar_url, linkedin_url, bio, notas
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $estado = !empty($row[7]) ? $row[7] : 'Activo';
                $fecha_ingreso = !empty($row[6]) ? $row[6] : date('Y-m-d');

                $stmt->execute([
                    $row[0], $row[1], $row[2], $row[3], $row[4],
                    $row[5], $fecha_ingreso, $estado, $row[8],
                    $row[9], $row[10], $row[11], $row[12], $row[13]
                ]);

                $results['success'][] = [
                    'row' => $rowNumber,
                    'name' => $row[0],
                    'id' => $pdo->lastInsertId()
                ];

            } catch (PDOException $e) {
                $results['errors'][] = [
                    'row' => $rowNumber,
                    'data' => $row[0],
                    'errors' => [$e->getMessage()]
                ];
            }
        }
        fclose($handle);
    }

    echo json_encode([
        'success' => true,
        'results' => $results,
        'summary' => [
            'total' => $rowNumber - 1,
            'imported' => count($results['success']),
            'errors' => count($results['errors'])
        ]
    ]);
}
?>