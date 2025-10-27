<?php
/**
 * Authentication Middleware
 * Path: /api/middleware/auth_middleware.php
 * 
 * Uso: Incluir este archivo en cualquier API que requiera autenticación
 */

require_once __DIR__ . '/../auth/JWTHandler.php';

/**
 * Función principal de autenticación
 * Retorna los datos del usuario si el token es válido
 * Termina la ejecución con error 401 si el token es inválido
 */
function requireAuth() {
    $headers = getallheaders();
    $auth_header = $headers['Authorization'] ?? '';
    
    if (empty($auth_header)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Token no proporcionado']);
        exit();
    }
    
    // Extraer token (formato: Bearer TOKEN)
    $token = str_replace('Bearer ', '', $auth_header);
    
    $jwt_handler = new JWTHandler();
    $validation = $jwt_handler->validateToken($token);
    
    if (!$validation['valid']) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => $validation['message']]);
        exit();
    }
    
    return $validation['data']; // Retorna datos del usuario autenticado
}

/**
 * Verificar si el usuario tiene un rol específico
 */
function requireRole($required_role) {
    $user = requireAuth();
    
    if ($user['role'] !== $required_role) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'No tienes permisos para esta acción']);
        exit();
    }
    
    return $user;
}

/**
 * Verificar si el usuario tiene uno de varios roles permitidos
 */
function requireAnyRole($allowed_roles = []) {
    $user = requireAuth();
    
    if (!in_array($user['role'], $allowed_roles)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'No tienes permisos para esta acción']);
        exit();
    }
    
    return $user;
}

/**
 * Verificar autenticación sin terminar ejecución (opcional)
 */
function checkAuth() {
    $headers = getallheaders();
    $auth_header = $headers['Authorization'] ?? '';
    
    if (empty($auth_header)) {
        return null;
    }
    
    $token = str_replace('Bearer ', '', $auth_header);
    $jwt_handler = new JWTHandler();
    $validation = $jwt_handler->validateToken($token);
    
    return $validation['valid'] ? $validation['data'] : null;
}
?>