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
            getTeamMember($_GET['id']);
        } else {
            getAllTeamMembers();
        }
        break;
    case 'POST':
        createTeamMember();
        break;
    case 'PUT':
        updateTeamMember();
        break;
    case 'DELETE':
        deleteTeamMember();
        break;
    default:
        echo json_encode(['success' => false, 'error' => 'Método no permitido']);
}

function getAllTeamMembers() {
    global $pdo;
    
    $filters = [];
    $params = [];
    
    if (isset($_GET['departamento'])) {
        $filters[] = "especialidad = ?";
        $params[] = $_GET['departamento'];
    }
    
    if (isset($_GET['estado'])) {
        $filters[] = "estado = ?";
        $params[] = $_GET['estado'];
    }
    
    if (isset($_GET['search'])) {
        $filters[] = "(nombre LIKE ? OR email LIKE ?)";
        $search = '%' . $_GET['search'] . '%';
        $params[] = $search;
        $params[] = $search;
    }
    
    $sql = "SELECT 
                id,
                nombre as nombre_completo,
                email,
                numero_identificacion,
                tipo_identificacion, 
                telefono,
                direccion,
                ciudad,
                cargo as rol,
                especialidad as departamento,
                estado,
                nivel_experiencia,
                tipo_contrato,
                foto_url as avatar_url,
                created_at,
                updated_at
            FROM team_members";
            
    if (!empty($filters)) {
        $sql .= " WHERE " . implode(" AND ", $filters);
    }
    $sql .= " ORDER BY nombre ASC";
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'members' => $members,
            'count' => count($members)
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'error' => 'Error al cargar miembros: ' . $e->getMessage()
        ]);
    }
}

function getTeamMember($id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT 
                id,
                nombre as nombre_completo,
                email,
                numero_identificacion,
                tipo_identificacion, 
                telefono,
                direccion,
                ciudad,
                cargo as rol,
                especialidad as departamento,
                estado,
                nivel_experiencia,
                tipo_contrato,
                foto_url as avatar_url,
                created_at,
                updated_at
            FROM team_members WHERE id = ?");
        $stmt->execute([$id]);
        $member = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($member) {
            echo json_encode([
                'success' => true,
                'member' => $member
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'Miembro no encontrado'
            ]);
        }
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'error' => 'Error al cargar miembro: ' . $e->getMessage()
        ]);
    }
}

function createTeamMember() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Validaciones con campos reales
    if (empty($data['nombre_completo']) || empty($data['email']) || empty($data['rol'])) {
        echo json_encode(['success' => false, 'error' => 'Campos obligatorios faltantes']);
        return;
    }
    
    try {
        // Verificar email único
        $stmt = $pdo->prepare("SELECT id FROM team_members WHERE email = ?");
        $stmt->execute([$data['email']]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'error' => 'Email ya existe']);
            return;
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO team_members (
                nombre, email, numero_identificacion, tipo_identificacion,
                telefono, direccion, ciudad, cargo, especialidad,
                estado, nivel_experiencia, tipo_contrato, foto_url
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $estado = $data['estado'] ?? 'activo';
        
        $stmt->execute([
            $data['nombre_completo'],
            $data['email'],
            $data['numero_identificacion'] ?? '',
            $data['tipo_identificacion'] ?? 'Cédula',
            $data['telefono'] ?? '',
            $data['direccion'] ?? '',
            $data['ciudad'] ?? '',
            $data['rol'],
            $data['departamento'] ?? '',
            $estado,
            $data['nivel_experiencia'] ?? '',
            $data['tipo_contrato'] ?? 'Término Indefinido',
            $data['avatar_url'] ?? ''
        ]);
        
        $new_id = $pdo->lastInsertId();
        
        echo json_encode([
            'success' => true,
            'member_id' => $new_id,
            'message' => 'Miembro creado exitosamente'
        ]);
        
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'error' => 'Error al crear miembro: ' . $e->getMessage()
        ]);
    }
}

function updateTeamMember() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['id'])) {
        echo json_encode(['success' => false, 'error' => 'ID requerido']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("
            UPDATE team_members SET
                nombre = ?,
                email = ?,
                numero_identificacion = ?,
                tipo_identificacion = ?,
                telefono = ?,
                direccion = ?,
                ciudad = ?,
                cargo = ?,
                especialidad = ?,
                estado = ?,
                nivel_experiencia = ?,
                tipo_contrato = ?,
                foto_url = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $data['nombre_completo'],
            $data['email'],
            $data['numero_identificacion'] ?? '',
            $data['tipo_identificacion'] ?? 'Cédula',
            $data['telefono'] ?? '',
            $data['direccion'] ?? '',
            $data['ciudad'] ?? '',
            $data['rol'],
            $data['departamento'] ?? '',
            $data['estado'],
            $data['nivel_experiencia'] ?? '',
            $data['tipo_contrato'] ?? 'Término Indefinido',
            $data['avatar_url'] ?? '',
            $data['id']
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Miembro actualizado exitosamente'
        ]);
        
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'error' => 'Error al actualizar: ' . $e->getMessage()
        ]);
    }
}

function deleteTeamMember() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    try {
        // Soft delete: cambiar estado a inactivo
        $stmt = $pdo->prepare("UPDATE team_members SET estado = 'inactivo' WHERE id = ?");
        $stmt->execute([$data['id']]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Miembro desactivado'
        ]);
        
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'error' => 'Error al eliminar: ' . $e->getMessage()
        ]);
    }
}
?>