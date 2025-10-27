<?php
/**
 * Login Endpoint - JWT Authentication
 * Path: /api/auth/login.php
 */

require_once 'JWTHandler.php';
require_once '../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit();
}

$data = json_decode(file_get_contents("php://input"), true);
$email = $data['email'] ?? '';
$password = $data['password'] ?? '';

if (empty($email) || empty($password)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Email y contraseña requeridos']);
    exit();
}

try {
    $db = new Database();
    $conn = $db->connect();
    
    // Buscar usuario
    $query = "SELECT id, nombre, email, cargo, role, password_hash 
              FROM team_members 
              WHERE email = :email AND estado = 'activo' 
              LIMIT 1";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Credenciales inválidas']);
        exit();
    }
    
    // Verificar contraseña
    if (!password_verify($password, $user['password_hash'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Credenciales inválidas']);
        exit();
    }
    
    // Generar token JWT
    $jwt_handler = new JWTHandler();
    $token = $jwt_handler->generateToken([
        'id' => $user['id'],
        'nombre' => $user['nombre'],
        'email' => $user['email'],
        'role' => $user['role'],
        'cargo' => $user['cargo']
    ]);
    
    // Registrar login en logs (opcional, si existe la tabla)
    try {
        $log_query = "INSERT INTO activity_logs (user_id, action, details, created_at) 
                      VALUES (:user_id, 'login', :details, NOW())";
        $log_stmt = $conn->prepare($log_query);
        $log_stmt->execute([
            ':user_id' => $user['id'],
            ':details' => json_encode([
                'ip' => $_SERVER['REMOTE_ADDR'], 
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
                'timestamp' => date('Y-m-d H:i:s')
            ])
        ]);
    } catch (Exception $log_error) {
        // Si no existe la tabla de logs, no hacer nada
    }
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'token' => $token,
        'user' => [
            'id' => $user['id'],
            'nombre' => $user['nombre'],
            'email' => $user['email'],
            'role' => $user['role'],
            'cargo' => $user['cargo']
        ],
        'message' => 'Login exitoso'
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error del servidor: ' . $e->getMessage()]);
}
?>