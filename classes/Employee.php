<?php
/**
 * Employee Class
 * Represents an employee record in the database
 * 
 * @author BITS IT Team
 * @version 1.0
 */

require_once dirname(__DIR__) . '/config/Database.php';

class Employee {
    // Private properties (encapsulation)
    private $empno;      // Employee ID
    private $ename;      // Employee Name
    private $job;        // Job title
    private $mgr;        // Manager ID
    private $hiredate;   // Hire date
    private $sal;        // Salary
    private $comm;       // Commission
    private $deptno;     // Department number
    private $conn;       // Database connection
    
    /**
     * Constructor - Initialize employee object
     * 
     * @param int $empno Employee ID (optional)
     */
    public function __construct($empno = null) {
        $db = Database::getInstance();
        $this->conn = $db->getConnection();
        
        if ($empno !== null) {
            $this->empno = $empno;
            $this->loadFromDatabase();
        }
    }
    
    /**
     * Load employee data from database by ID
     * 
     * @return bool True if employee found, false otherwise
     */
    private function loadFromDatabase() {
        $sql = "SELECT * FROM emp WHERE EMPNO = ?";
        $stmt = sqlsrv_query($this->conn, $sql, array($this->empno));
        
        if ($stmt === false) {
            return false;
        }
        
        $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        if ($row) {
            $this->ename = $row['ENAME'];
            $this->job = $row['JOB'];
            $this->mgr = $row['MGR'];
            $this->hiredate = $row['HIREDATE'];
            $this->sal = $row['SAL'];
            $this->comm = $row['COMM'];
            $this->deptno = $row['DEPTNO'];
            return true;
        }
        return false;
    }
    
    /**
     * Get employee by ID
     * 
     * @param int $empno Employee ID
     * @return Employee|false Employee object or false
     */
    public static function findById($empno) {
        $employee = new Employee($empno);
        if ($employee->getEname() !== null) {
            return $employee;
        }
        return false;
    }
    
    /**
     * Search employees by criteria
     * 
     * @param array $criteria Search criteria
     * @return array List of employees matching criteria
     */
    public static function search($criteria = array()) {
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        $sql = "SELECT * FROM emp WHERE 1=1";
        $params = array();
        
        if (!empty($criteria['ename'])) {
            $sql .= " AND ENAME LIKE ?";
            $params[] = '%' . $criteria['ename'] . '%';
        }
        
        if (!empty($criteria['job'])) {
            $sql .= " AND JOB LIKE ?";
            $params[] = '%' . $criteria['job'] . '%';
        }
        
        if (!empty($criteria['deptno'])) {
            $sql .= " AND DEPTNO = ?";
            $params[] = $criteria['deptno'];
        }
        
        if (!empty($criteria['min_sal'])) {
            $sql .= " AND SAL >= ?";
            $params[] = $criteria['min_sal'];
        }
        
        if (!empty($criteria['max_sal'])) {
            $sql .= " AND SAL <= ?";
            $params[] = $criteria['max_sal'];
        }
        
        $sql .= " ORDER BY EMPNO";
        
        $stmt = sqlsrv_query($conn, $sql, $params);
        
        if ($stmt === false) {
            return array();
        }
        
        $employees = array();
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $employees[] = $row;
        }
        
        return $employees;
    }
    
    /**
     * Insert new employee
     * 
     * @param array $data Employee data
     * @return bool True on success, false on failure
     */
    public static function insert($data) {
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        $sql = "INSERT INTO emp (EMPNO, ENAME, JOB, MGR, HIREDATE, SAL, COMM, DEPTNO) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $params = array(
            $data['EMPNO'],
            $data['ENAME'],
            $data['JOB'],
            $data['MGR'] ?? null,
            $data['HIREDATE'],
            $data['SAL'],
            $data['COMM'] ?? null,
            $data['DEPTNO']
        );
        
        $stmt = sqlsrv_query($conn, $sql, $params);
        return $stmt !== false;
    }
    
    /**
     * Update employee information
     * 
     * @param int $empno Employee ID
     * @param array $data Updated data
     * @return bool True on success, false on failure
     */
    public static function update($empno, $data) {
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        $sql = "UPDATE emp SET 
                ENAME = ?, 
                JOB = ?, 
                MGR = ?, 
                HIREDATE = ?, 
                SAL = ?, 
                COMM = ?, 
                DEPTNO = ? 
                WHERE EMPNO = ?";
        
        $params = array(
            $data['ENAME'],
            $data['JOB'],
            $data['MGR'] ?? null,
            $data['HIREDATE'],
            $data['SAL'],
            $data['COMM'] ?? null,
            $data['DEPTNO'],
            $empno
        );
        
        $stmt = sqlsrv_query($conn, $sql, $params);
        return $stmt !== false;
    }
    
    /**
     * Delete employee by ID
     * 
     * @param int $empno Employee ID
     * @return bool True on success, false on failure
     */
    public static function delete($empno) {
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        $sql = "DELETE FROM emp WHERE EMPNO = ?";
        $stmt = sqlsrv_query($conn, $sql, array($empno));
        
        return $stmt !== false;
    }
    
    /**
     * Get all employees
     * 
     * @return array List of all employees
     */
    public static function getAll() {
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        $sql = "SELECT e.*, d.DNAME, d.LOC 
                FROM emp e 
                LEFT JOIN dept d ON e.DEPTNO = d.DEPTNO 
                ORDER BY e.EMPNO";
        
        $stmt = sqlsrv_query($conn, $sql);
        
        if ($stmt === false) {
            return array();
        }
        
        $employees = array();
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $employees[] = $row;
        }
        
        return $employees;
    }
    
    // Getters
    public function getEmpno() { return $this->empno; }
    public function getEname() { return $this->ename; }
    public function getJob() { return $this->job; }
    public function getMgr() { return $this->mgr; }
    public function getHiredate() { return $this->hiredate; }
    public function getSal() { return $this->sal; }
    public function getComm() { return $this->comm; }
    public function getDeptno() { return $this->deptno; }
    
    // Setters
    public function setEname($ename) { $this->ename = $ename; }
    public function setJob($job) { $this->job = $job; }
    public function setMgr($mgr) { $this->mgr = $mgr; }
    public function setHiredate($hiredate) { $this->hiredate = $hiredate; }
    public function setSal($sal) { $this->sal = $sal; }
    public function setComm($comm) { $this->comm = $comm; }
    public function setDeptno($deptno) { $this->deptno = $deptno; }
}
?>