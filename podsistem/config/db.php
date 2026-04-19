<?php
class Database {
    
    private $host = 'localhost';
    private $db_name = 'pod_system';
    private $username = 'root';  
    private $password = '';      
    private $conn;

    // Method untuk koneksi database
    public function connect() {
        $this->conn = null;

        try {
            // Membuat koneksi PDO
            $this->conn = new PDO(
                'mysql:host=' . $this->host . ';dbname=' . $this->db_name . ';charset=utf8mb4',
                $this->username, 
                $this->password
            );
            
            // Set error mode ke exception
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Set default fetch mode ke associative array
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            
            // Set agar prepared statement emulation dimatikan
            $this->conn->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
            
            // Set timezone
            $this->conn->exec("SET time_zone = '+07:00'"); // WIB (Indonesia)

        } catch(PDOException $e) {
            // Tangani error koneksi
            error_log("Database Connection Error: " . $e->getMessage());
            die("Maaf, terjadi kesalahan pada sistem. Silakan coba lagi nanti.");
        }

        return $this->conn;
    }

    // Method untuk menutup koneksi (optional)
    public function close() {
        $this->conn = null;
    }
}

// Contoh penggunaan:
// $database = new Database();
// $db = $database->connect();
?>