<?php
/**
 * Logout Endpoint
 * Path: /api/auth/logout.php
 * 
 * Nota: JWT es stateless, el logout es del lado del cliente
 * Este endpoint es para registrar el logout en logs
 */

require_once 'JWTHandler.php';
require_once '../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit();
}

try {
    // Obtener token del header
    $headers = getallheaders();
    $auth_header = $headers['Authorization'] ?? '';
    
    if (empty($auth_header)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Token no proporcionado']);
        exit();
    }
    
    $token = str_replace('Bearer ', '', $auth_header);
    
    // Validar token
    $jwt_handler = new JWTHandler();
    $validation = $jwt_handler->validateToken($token);
    
    if (!$validation['valid']) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Token inválido']);
        exit();
    }
    
    $user_data = $validation['data'];
    
    // Registrar logout en logs
    $db = new Database();
    $conn = $db->connect();
    
    try {
        $log_query = "INSERT INTO activity_logs (user_id, action, details, created_at) 
                      VALUES (:user_id, 'logout', :details, NOW())";
        $log_stmt = $conn->prepare($log_query);
        $log_stmt->execute([
            ':user_id' => $user_data['id'],
            ':details' => json_encode([
                'ip' => $_SERVER['REMOTE_ADDR'],
                'timestamp' => date('Y-m-d H:i:s')
            ])
        ]);
    } catch (Exception $log_error) {
        // Si no existe la tabla de logs, continuar igual
    }
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Logout exitoso'
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error del servidor: ' . $e->getMessage()]);
}
?>