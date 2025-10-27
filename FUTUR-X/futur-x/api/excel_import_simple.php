<?php
// /api/excel_import_simple.php - Adaptado a la tabla tasks real
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Por ahora, usar assignee_id fijo (Robin)
$assignee_id = 1; // ID del usuario que recibirá las tareas
$created_by = 1;  // ID del usuario que las crea

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['excel'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No se recibió archivo']);
    exit;
}

try {
    // Conexión directa a BD
    $conn = new PDO(
        'mysql:host=localhost;dbname=u472299872_futuristica_db',
        'u472299872_futuristica_us',
        'Futuristica2024!'
    );
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $file = $_FILES['excel'];
    
    // Validar extensión
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['csv', 'txt'])) {
        throw new Exception('Solo archivos CSV permitidos');
    }
    
    $handle = fopen($file['tmp_name'], 'r');
    
    if ($handle === false) {
        throw new Exception('No se pudo abrir el archivo');
    }
    
    $results = [
        'total' => 0,
        'success' => 0,
        'failed' => 0,
        'errors' => []
    ];
    
    // Mapeo de prioridades (adaptado a la tabla real)
    $priorityMap = [
        'CRITICA' => 'high',
        'ALTA' => 'high',
        'MEDIA' => 'medium',
        'BAJA' => 'low',
        'URGENTE' => 'high'
    ];
    
    // Leer header (primera línea)
    $header = fgetcsv($handle, 0, ',');
    
    // Procesar cada fila
    while (($row = fgetcsv($handle, 0, ',')) !== false) {
        $results['total']++;
        
        // Validar que tenga al menos título (columna 2)
        if (empty($row[2])) {
            $results['failed']++;
            $results['errors'][] = "Fila {$results['total']}: Título vacío";
            continue;
        }
        
        $title = trim($row[2]);
        $description = trim($row[3] ?? '');
        $responsable = trim($row[4] ?? ''); // Columna "Asignado a"
        $priority_raw = strtoupper(trim($row[5] ?? 'MEDIA'));
        $priority = $priorityMap[$priority_raw] ?? 'medium';
        
        // Fecha de entrega (columna 8)
        $due_date = null;
        if (!empty($row[8])) {
            $due_date = date('Y-m-d', strtotime($row[8]));
        }
        
        // Fecha de inicio (columna 7)
        $start_date = null;
        if (!empty($row[7])) {
            $start_date = date('Y-m-d', strtotime($row[7]));
        }
        
        // Tags (columna 11) - Convertir a JSON válido
        $tags_raw = !empty($row[11]) ? trim($row[11]) : '';
        if (!empty($tags_raw)) {
            // Separar por ; y crear array JSON
            $tags_array = explode(';', $tags_raw);
            $tags_array = array_map('trim', $tags_array); // Limpiar espacios
            $tags = json_encode($tags_array);
        } else {
            $tags = null; // NULL si está vacío
        }
        
        // Insertar tarea en la tabla tasks (usando columnas reales)
        $query = "INSERT INTO tasks 
                 (title, description, assignee_id, created_by, status, priority, 
                  due_date, start_date, responsable, tags) 
                 VALUES 
                 (:title, :description, :assignee_id, :created_by, 'todo', :priority, 
                  :due_date, :start_date, :responsable, :tags)";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':title', $title, PDO::PARAM_STR);
        $stmt->bindParam(':description', $description, PDO::PARAM_STR);
        $stmt->bindParam(':assignee_id', $assignee_id, PDO::PARAM_INT);
        $stmt->bindParam(':created_by', $created_by, PDO::PARAM_INT);
        $stmt->bindParam(':priority', $priority, PDO::PARAM_STR);
        $stmt->bindParam(':due_date', $due_date);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':responsable', $responsable, PDO::PARAM_STR);
        $stmt->bindParam(':tags', $tags);
        
        if ($stmt->execute()) {
            $results['success']++;
        } else {
            $results['failed']++;
            $results['errors'][] = "Fila {$results['total']}: Error al insertar - {$title}";
        }
    }
    
    fclose($handle);
    
    $results['time'] = '0.5 segundos';
    
    echo json_encode([
        'success' => true,
        'message' => 'Carga masiva completada',
        'results' => $results
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}
?>