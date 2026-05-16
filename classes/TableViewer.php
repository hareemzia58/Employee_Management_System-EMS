<?php
/**
 * Table Viewer Class
 * Handles generic table operations for any database table
 * 
 * @author BITS IT Team
 * @version 1.0
 */

require_once dirname(__DIR__) . '/config/Database.php';

class TableViewer {
    private $conn;
    private $tableName;
    
    /**
     * Constructor
     * 
     * @param string $tableName Name of the table to view
     */
    public function __construct($tableName) {
        $db = Database::getInstance();
        $this->conn = $db->getConnection();
        $this->tableName = $tableName;
    }
    
    /**
     * Get all records from the table
     * 
     * @return array All records from the table
     */
    public function getAllRecords() {
        $sql = "SELECT * FROM " . $this->escapeIdentifier($this->tableName);
        $stmt = sqlsrv_query($this->conn, $sql);
        
        if ($stmt === false) {
            return array();
        }
        
        $records = array();
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $records[] = $row;
        }
        
        return $records;
    }
    
    /**
     * Get table columns information
     * 
     * @return array Column information
     */
    public function getColumns() {
        $sql = "SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE 
                FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE TABLE_NAME = ? 
                ORDER BY ORDINAL_POSITION";
        
        $stmt = sqlsrv_query($this->conn, $sql, array($this->tableName));
        
        if ($stmt === false) {
            return array();
        }
        
        $columns = array();
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $columns[] = $row;
        }
        
        return $columns;
    }
    
    /**
     * Escape identifier to prevent SQL injection
     * 
     * @param string $identifier Table/column name
     * @return string Escaped identifier
     */
    private function escapeIdentifier($identifier) {
        return "[" . str_replace("]", "]]", $identifier) . "]";
    }
    
    /**
     * Get full database view with all joined tables
     * 
     * @return array All data from emp and dept joined
     */
    public static function getFullDatabaseView() {
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        // Join emp and dept tables
        $sql = "SELECT 
                    e.EMPNO,
                    e.ENAME,
                    e.JOB,
                    e.MGR,
                    CONVERT(varchar, e.HIREDATE, 120) as HIREDATE,
                    ISNULL(CAST(e.SAL AS VARCHAR), 'NULL') as SAL,
                    ISNULL(CAST(e.COMM AS VARCHAR), 'NULL') as COMM,
                    ISNULL(d.DNAME, 'No Department') as DNAME,
                    ISNULL(d.LOC, 'No Location') as LOC,
                    ISNULL(CAST(e.DEPTNO AS VARCHAR), 'NULL') as DEPTNO
                FROM emp e 
                LEFT JOIN dept d ON e.DEPTNO = d.DEPTNO 
                ORDER BY e.EMPNO";
        
        $stmt = sqlsrv_query($conn, $sql);
        
        if ($stmt === false) {
            return array();
        }
        
        $results = array();
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            // Handle NULL values gracefully
            foreach ($row as $key => $value) {
                if ($value === null) {
                    $row[$key] = 'NULL';
                }
            }
            $results[] = $row;
        }
        
        return $results;
    }
    
    /**
     * Get employee with all related data
     * 
     * @param int $empno Employee ID
     * @return array|null Employee data with department info
     */
    public static function getEmployeeWithDetails($empno) {
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        $sql = "SELECT 
                    e.EMPNO,
                    e.ENAME,
                    e.JOB,
                    e.MGR,
                    CONVERT(varchar, e.HIREDATE, 120) as HIREDATE,
                    e.SAL,
                    e.COMM,
                    e.DEPTNO,
                    ISNULL(d.DNAME, 'No Department') as DEPARTMENT_NAME,
                    ISNULL(d.LOC, 'No Location') as DEPARTMENT_LOCATION,
                    ISNULL(m.ENAME, 'No Manager') as MANAGER_NAME
                FROM emp e 
                LEFT JOIN dept d ON e.DEPTNO = d.DEPTNO 
                LEFT JOIN emp m ON e.MGR = m.EMPNO
                WHERE e.EMPNO = ?";
        
        $stmt = sqlsrv_query($conn, $sql, array($empno));
        
        if ($stmt === false) {
            return null;
        }
        
        $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        
        // Handle NULL values
        if ($row) {
            foreach ($row as $key => $value) {
                if ($value === null) {
                    $row[$key] = 'NULL';
                }
            }
        }
        
        return $row;
    }
    
    /**
     * Get salary grades from SALGRADE table
     * 
     * @return array Salary grade information
     */
    public static function getSalaryGrades() {
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        $sql = "SELECT GRADE, LOSAL, HISAL FROM SALGRADE ORDER BY GRADE";
        $stmt = sqlsrv_query($conn, $sql);
        
        if ($stmt === false) {
            return array();
        }
        
        $grades = array();
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $grades[] = $row;
        }
        
        return $grades;
    }
    
    /**
     * Get projects with manager information
     * 
     * @return array Project data
     */
    public static function getProjects() {
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        $sql = "SELECT 
                    p.Projno,
                    p.ProjName,
                    p.ProjType,
                    CONVERT(varchar, p.StartDate, 120) as StartDate,
                    CONVERT(varchar, p.EndDate, 120) as EndDate,
                    p.ManagerNo,
                    e.ENAME as ManagerName,
                    p.HrsRate
                FROM Project p 
                LEFT JOIN emp e ON p.ManagerNo = e.EMPNO 
                ORDER BY p.Projno";
        
        $stmt = sqlsrv_query($conn, $sql);
        
        if ($stmt === false) {
            return array();
        }
        
        $projects = array();
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $projects[] = $row;
        }
        
        return $projects;
    }
    
    /**
     * Get project assignments with employee details
     * 
     * @return array Project assignment data
     */
    public static function getProjectAssignments() {
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        $sql = "SELECT 
                    pa.Projno,
                    p.ProjName,
                    pa.Empno,
                    e.ENAME as EmployeeName,
                    pa.ProjPeriod,
                    pa.NoOfHrs
                FROM ProjAssign pa
                LEFT JOIN Project p ON pa.Projno = p.Projno
                LEFT JOIN emp e ON pa.Empno = e.EMPNO
                ORDER BY pa.Projno, pa.Empno";
        
        $stmt = sqlsrv_query($conn, $sql);
        
        if ($stmt === false) {
            return array();
        }
        
        $assignments = array();
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $assignments[] = $row;
        }
        
        return $assignments;
    }
}
?>