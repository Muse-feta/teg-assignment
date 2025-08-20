<?php
class Database {
    private $host = 'localhost';
    private $db_name = 'om';
    private $username = 'root';
    private $password = '';
    public $conn;

    public  function getConnection() { // access modifer
        $this->conn = null;
        try {
            $this->conn = new PDO(
                // php data object
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password,
                array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION)
            );
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }
        return $this->conn;
    }
}
?>