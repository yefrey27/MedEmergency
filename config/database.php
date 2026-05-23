<?php
class Database {
    private $host = "localhost";
    private $db_name = "medemergency_db";
    private $username = "root";
    private $password = "";
    private $conn = null;

    public function getConnection() {
        if ($this->conn !== null) {
            return $this->conn;
        }

        try {
            // Crear nueva conexión PDO
            $this->conn = new PDO(
                "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            $this->logError($e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Error de conexión con la base de datos']);
            $this->conn = null;
        }

        return $this->conn;
    }

    public function closeConnection() {
        $this->conn = null;
    }

    private function logError($message) {
        $logFile = __DIR__ . '/../logs/error.log';
        $date = date('Y-m-d H:i:s');
        $logMessage = "[{$date}] Error de conexión: {$message}\n";
        file_put_contents($logFile, $logMessage, FILE_APPEND);
    }
}
?>