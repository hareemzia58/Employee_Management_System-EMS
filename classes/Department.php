<?php
/**
 * Department Class
 * Represents a department record in the database
 * 
 * @author BITS IT Team
 * @version 1.0
 */

require_once dirname(__DIR__) . '/config/Database.php';

class Department {
    // Private properties
    private $deptno;     // Department number
    private $dname;      // Department name
    private $loc;        // Location
    private $conn;       // Database connection
    
    /**
     * Constructor
     * 
     * @param int $deptno Department number (optional)
     */
    public function __construct($deptno = null) {
        $db = Database::getInstance();
        $this->conn = $db->getConnection();
        
        if ($deptno !== null) {
            $this->deptno = $deptno;
            $this->loadFromDatabase();
        }
    }
    
    /**
     * Load department data from database
     * 
     * @return bool True if found, false otherwise
     */
    private function loadFromDatabase() {
        $sql = "SELECT * FROM dept WHERE DEPTNO = ?";
        $stmt = sqlsrv_query($this->conn, $sql, array($this->deptno));
        
        if ($stmt === false) {
            return false;
        }
        
        $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        if ($row) {
            $this->dname = $row['DNAME'];
            $this->loc = $row['LOC'];
            return true;
        }
        return false;
    }
    
    /**
     * Get all departments
     * 
     * @return array List of departments
     */
    public static function getAll() {
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        $sql = "SELECT * FROM dept ORDER BY DEPTNO";
        $stmt = sqlsrv_query($conn, $sql);
        
        if ($stmt === false) {
            return array();
        }
        
        $departments = array();
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $departments[] = $row;
        }
        
        return $departments;
    }
    
    /**
     * Insert new department
     * 
     * @param array $data Department data
     * @return bool True on success, false on failure
     */
    public static function insert($data) {
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        $sql = "INSERT INTO dept (DEPTNO, DNAME, LOC) VALUES (?, ?, ?)";
        $params = array($data['DEPTNO'], $data['DNAME'], $data['LOC']);
        
        $stmt = sqlsrv_query($conn, $sql, $params);
        return $stmt !== false;
    }
    
    /**
     * Update department
     * 
     * @param int $deptno Department number
     * @param array $data Updated data
     * @return bool True on success, false on failure
     */
    public static function update($deptno, $data) {
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        $sql = "UPDATE dept SET DNAME = ?, LOC = ? WHERE DEPTNO = ?";
        $params = array($data['DNAME'], $data['LOC'], $deptno);
        
        $stmt = sqlsrv_query($conn, $sql, $params);
        return $stmt !== false;
    }
    
    /**
     * Delete department
     * 
     * @param int $deptno Department number
     * @return bool True on success, false on failure
     */
    public static function delete($deptno) {
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        // Check if department has employees
        $checkSql = "SELECT COUNT(*) as count FROM emp WHERE DEPTNO = ?";
        $checkStmt = sqlsrv_query($conn, $checkSql, array($deptno));
        $row = sqlsrv_fetch_array($checkStmt, SQLSRV_FETCH_ASSOC);
        
        if ($row['count'] > 0) {
            return false; // Cannot delete department with employees
        }
        
        $sql = "DELETE FROM dept WHERE DEPTNO = ?";
        $stmt = sqlsrv_query($conn, $sql, array($deptno));
        
        return $stmt !== false;
    }
    
    // Getters
    public function getDeptno() { return $this->deptno; }
    public function getDname() { return $this->dname; }
    public function getLoc() { return $this->loc; }
}
?>