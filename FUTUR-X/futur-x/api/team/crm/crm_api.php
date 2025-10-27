<?php
header('Content-Type: application/json');
require_once '../config/database.php';

// VERIFICAR CONEXIÓN PDO
if (!$pdo) {
    echo json_encode(['success' => false, 'error' => 'Error de conexión a BD']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        if (isset($_GET['id'])) {
            getContact($_GET['id']);
        } else {
            getAllContacts();
        }
        break;
    case 'POST':
        createContact();
        break;
    case 'PUT':
        updateContact();
        break;
    case 'DELETE':
        deleteContact();
        break;
    default:
        echo json_encode(['success' => false, 'error' => 'Método no permitido']);
}

function getAllContacts() {
    global $pdo;
    
    $filters = [];
    $params = [];
    
    if (isset($_GET['status_lead'])) {
        $filters[] = "estado = ?";
        $params[] = $_GET['status_lead'];
    }
    
    if (isset($_GET['tipo_proyecto'])) {
        $filters[] = "proyecto_interesado_id = ?";
        $params[] = $_GET['tipo_proyecto'];
    }
    
    if (isset($_GET['search'])) {
        $filters[] = "(nombre LIKE ? OR email LIKE ? OR telefono LIKE ?)";
        $search = '%' . $_GET['search'] . '%';
        $params[] = $search;
        $params[] = $search;
        $params[] = $search;
    }
    
    $sql = "SELECT 
                id,
                nombre as nombre_contacto,
                email,
                telefono,
                direccion,
                ciudad,
                proyecto_interesado_id as tipo_proyecto_interes,
                estado as status_lead,
                presupuesto_min as presupuesto_estimado,
                fuente as origen_lead,
                notas,
                created_at,
                updated_at
            FROM contacts";
            
    if (!empty($filters)) {
        $sql .= " WHERE " . implode(" AND ", $filters);
    }
    $sql .= " ORDER BY created_at DESC";
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Estadísticas adaptadas
        $stats = [
            'total' => count($contacts),
            'nuevo' => count(array_filter($contacts, fn($c) => $c['status_lead'] == 'nuevo')),
            'contactado' => count(array_filter($contacts, fn($c) => $c['status_lead'] == 'contactado')),
            'seguimiento' => count(array_filter($contacts, fn($c) => $c['status_lead'] == 'seguimiento')),
            'reservado' => count(array_filter($contacts, fn($c) => $c['status_lead'] == 'reservado')),
            'cerrado-ganado' => count(array_filter($contacts, fn($c) => $c['status_lead'] == 'cerrado-ganado')),
            'cerrado-perdido' => count(array_filter($contacts, fn($c) => $c['status_lead'] == 'cerrado-perdido'))
        ];
        
        echo json_encode([
            'success' => true,
            'contacts' => $contacts,
            'stats' => $stats
        ]);
        
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'error' => 'Error al cargar contactos: ' . $e->getMessage()
        ]);
    }
}

function getContact($id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT 
                id,
                nombre as nombre_contacto,
                email,
                telefono,
                direccion,
                ciudad,
                proyecto_interesado_id as tipo_proyecto_interes,
                estado as status_lead,
                presupuesto_min as presupuesto_estimado,
                fuente as origen_lead,
                notas,
                created_at,
                updated_at
            FROM contacts WHERE id = ?");
        $stmt->execute([$id]);
        $contact = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($contact) {
            echo json_encode([
                'success' => true,
                'contact' => $contact
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'Contacto no encontrado'
            ]);
        }
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'error' => 'Error al cargar contacto: ' . $e->getMessage()
        ]);
    }
}

function createContact() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['nombre_contacto']) || empty($data['telefono'])) {
        echo json_encode(['success' => false, 'error' => 'Nombre y teléfono son obligatorios']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO contacts (
                nombre, email, telefono, direccion, ciudad,
                proyecto_interesado_id, estado, fuente, presupuesto_min, notas
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $estado = $data['status_lead'] ?? 'nuevo';
        $fuente = $data['origen_lead'] ?? 'web';
        
        $stmt->execute([
            $data['nombre_contacto'],
            $data['email'] ?? '',
            $data['telefono'],
            $data['direccion'] ?? '',
            $data['ciudad'] ?? '',
            $data['tipo_proyecto_interes'] ?? null,
            $estado,
            $fuente,
            $data['presupuesto_estimado'] ?? null,
            $data['notas'] ?? ''
        ]);
        
        echo json_encode([
            'success' => true,
            'contact_id' => $pdo->lastInsertId(),
            'message' => 'Contacto creado exitosamente'
        ]);
        
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'error' => 'Error al crear contacto: ' . $e->getMessage()
        ]);
    }
}

function updateContact() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['id'])) {
        echo json_encode(['success' => false, 'error' => 'ID requerido']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("
            UPDATE contacts SET
                nombre = ?,
                email = ?,
                telefono = ?,
                direccion = ?,
                ciudad = ?,
                proyecto_interesado_id = ?,
                estado = ?,
                fuente = ?,
                presupuesto_min = ?,
                notas = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $data['nombre_contacto'],
            $data['email'] ?? '',
            $data['telefono'],
            $data['direccion'] ?? '',
            $data['ciudad'] ?? '',
            $data['tipo_proyecto_interes'] ?? null,
            $data['status_lead'],
            $data['origen_lead'] ?? 'web',
            $data['presupuesto_estimado'] ?? null,
            $data['notas'] ?? '',
            $data['id']
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Contacto actualizado'
        ]);
        
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'error' => 'Error al actualizar: ' . $e->getMessage()
        ]);
    }
}

function deleteContact() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    try {
        $stmt = $pdo->prepare("DELETE FROM contacts WHERE id = ?");
        $stmt->execute([$data['id']]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Contacto eliminado'
        ]);
        
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'error' => 'Error al eliminar: ' . $e->getMessage()
        ]);
    }
}
?>