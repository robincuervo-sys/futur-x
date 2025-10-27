<?php
class Database {
    private $host = 'localhost';
    private $db_name = 'u472299872_futuristica_db';
    private $username = 'u472299872_futuristica_us';  // ← CAMBIAR ESTO
    private $password = 'Futuristica2024!';
    private $conn;

    public function connect() {
        $this->conn = null;
        
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password,
                array(PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4")
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error de conexión DB']);
            exit();
        }
        
        return $this->conn;
    }
}
?>