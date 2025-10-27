<?php
/**
 * Validate Token Endpoint
 * Path: /api/auth/validate.php
 */

require_once 'JWTHandler.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$headers = getallheaders();
$auth_header = $headers['Authorization'] ?? '';
$token = str_replace('Bearer ', '', $auth_header);

$jwt_handler = new JWTHandler();
$validation = $jwt_handler->validateToken($token);

echo json_encode($validation);
?>