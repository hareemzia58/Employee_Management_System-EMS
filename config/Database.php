<?php
/**
 * Database Connection Class
 * Handles all database connections using Singleton pattern
 * 
 * @author BITS IT Team
 * @version 1.0
 */

class Database {
    // Private static variable to hold the single instance
    private static $instance = null;
    private $conn = null;
    
    // Database connection parameters
    private $serverName = "LAPTOP-OGK91IGE\\SQLEXPRESS";
    private $connectionOptions = array(
        "Database" => "EmpDeptDB",
        "Uid" => "",
        "PWD" => "",
        "TrustServerCertificate" => true
    );
    
    /**
     * Private constructor to prevent direct instantiation
     * Sets up the database connection
     */
    private function __construct() {
        $this->connect();
    }
    
    /**
     * Get the single instance of Database class (Singleton pattern)
     * 
     * @return Database The database instance
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }
    
    /**
     * Establish connection to SQL Server database
     * 
     * @return bool True if connection successful
     * @throws Exception if connection fails
     */
    private function connect() {
        $this->conn = sqlsrv_connect($this->serverName, $this->connectionOptions);
        
        if ($this->conn === false) {
            throw new Exception("Database connection failed: " . 
                               print_r(sqlsrv_errors(), true));
        }
        return true;
    }
    
    /**
     * Get the database connection resource
     * 
     * @return resource SQL Server connection resource
     */
    public function getConnection() {
        return $this->conn;
    }
    
    /**
     * Execute a SQL query
     * 
     * @param string $sql SQL query to execute
     * @param array $params Parameters for prepared statement
     * @return resource|false Statement resource on success, false on failure
     */
    public function executeQuery($sql, $params = array()) {
        $stmt = sqlsrv_query($this->conn, $sql, $params);
        
        if ($stmt === false) {
            error_log("Query failed: " . print_r(sqlsrv_errors(), true));
            return false;
        }
        return $stmt;
    }
    
    /**
     * Fetch all rows from a query result
     * 
     * @param resource $stmt Statement resource
     * @return array Array of associative arrays
     */
    public function fetchAll($stmt) {
        $results = array();
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $results[] = $row;
        }
        return $results;
    }
    
    /**
     * Get all table names from the database
     * 
     * @return array List of table names
     */
    public function getTableNames() {
        $sql = "SELECT TABLE_NAME 
                FROM INFORMATION_SCHEMA.TABLES 
                WHERE TABLE_TYPE = 'BASE TABLE' 
                ORDER BY TABLE_NAME";
        
        $stmt = $this->executeQuery($sql);
        if (!$stmt) {
            return array();
        }
        
        $tables = array();
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $tables[] = $row['TABLE_NAME'];
        }
        return $tables;
    }
    
    /**
     * Close the database connection
     */
    public function closeConnection() {
        if ($this->conn) {
            sqlsrv_close($this->conn);
        }
    }
    
    /**
     * Prevent cloning of the instance
     */
    private function __clone() {}
    
    /**
     * Prevent unserialization of the instance
     */
    public function __wakeup() {}
}
?>