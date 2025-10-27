<?php
/**
 * JWT Authentication Handler for FUTUR-X
 * Path: /api/auth/JWTHandler.php
 */

class JWTHandler {
    private $secret_key = "FuturisticaLLC_FUTURX_2025_SecretKey_JWT";
    private $issuer = "futuristica.llc";
    private $audience = "futurx-taskx";
    private $expiration_time = 86400; // 24 horas

    /**
     * Genera un token JWT
     */
    public function generateToken($user_data) {
        $issued_at = time();
        $expiration = $issued_at + $this->expiration_time;
        
        $header = json_encode([
            'typ' => 'JWT',
            'alg' => 'HS256'
        ]);

        $payload = json_encode([
            'iss' => $this->issuer,
            'aud' => $this->audience,
            'iat' => $issued_at,
            'exp' => $expiration,
            'data' => [
                'id' => $user_data['id'],
                'nombre' => $user_data['nombre'],
                'email' => $user_data['email'],
                'role' => $user_data['role'],
                'cargo' => $user_data['cargo']
            ]
        ]);

        $base64_header = $this->base64url_encode($header);
        $base64_payload = $this->base64url_encode($payload);
        $signature = hash_hmac('sha256', $base64_header . "." . $base64_payload, $this->secret_key, true);
        $base64_signature = $this->base64url_encode($signature);

        return $base64_header . '.' . $base64_payload . '.' . $base64_signature;
    }

    /**
     * Valida un token JWT
     */
    public function validateToken($jwt) {
        if (empty($jwt)) {
            return ['valid' => false, 'message' => 'Token no proporcionado'];
        }

        $token_parts = explode('.', $jwt);
        if (count($token_parts) !== 3) {
            return ['valid' => false, 'message' => 'Token inválido'];
        }

        list($header, $payload, $signature) = $token_parts;

        // Verificar firma
        $valid_signature = $this->base64url_encode(
            hash_hmac('sha256', $header . "." . $payload, $this->secret_key, true)
        );

        if ($signature !== $valid_signature) {
            return ['valid' => false, 'message' => 'Firma inválida'];
        }

        // Decodificar payload
        $payload_data = json_decode($this->base64url_decode($payload), true);

        // Verificar expiración
        if ($payload_data['exp'] < time()) {
            return ['valid' => false, 'message' => 'Token expirado'];
        }

        return [
            'valid' => true,
            'data' => $payload_data['data'],
            'message' => 'Token válido'
        ];
    }

    /**
     * Extrae datos del usuario del token
     */
    public function getUserFromToken($jwt) {
        $validation = $this->validateToken($jwt);
        return $validation['valid'] ? $validation['data'] : null;
    }

    /**
     * Refresca un token próximo a expirar
     */
    public function refreshToken($jwt) {
        $validation = $this->validateToken($jwt);
        
        if (!$validation['valid']) {
            return ['success' => false, 'message' => $validation['message']];
        }

        // Generar nuevo token con los mismos datos
        $new_token = $this->generateToken($validation['data']);
        
        return [
            'success' => true,
            'token' => $new_token,
            'message' => 'Token refrescado'
        ];
    }

    private function base64url_encode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64url_decode($data) {
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
?>