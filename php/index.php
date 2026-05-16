<?php

// Start session for messages
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection
$serverName = "LAPTOP-OGK91IGE\\SQLEXPRESS";
$connectionOptions = array(
    "Database" => "EmpDeptDB",
    "Uid" => "",
    "PWD" => "",
    "TrustServerCertificate" => true
);

// Connect to database
$conn = sqlsrv_connect($serverName, $connectionOptions);

if ($conn === false) {
    die("Connection failed: " . print_r(sqlsrv_errors(), true));
}

// Handle messages
$message = '';
$messageType = '';

if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    $messageType = $_SESSION['message_type'];
    unset($_SESSION['message']);
    unset($_SESSION['message_type']);
}

// Helper function to convert any value to string for display
function convertToString($value) {
    if ($value === null) {
        return 'NULL';
    }
    if ($value instanceof DateTime) {
        return $value->format('Y-m-d H:i:s');
    }
    if (is_object($value)) {
        return (string)$value;
    }
    if (is_array($value)) {
        return implode(', ', $value);
    }
    return $value;
}

// Function to get all tables
function getTables($conn) {
    $sql = "SELECT TABLE_NAME 
            FROM INFORMATION_SCHEMA.TABLES 
            WHERE TABLE_TYPE = 'BASE TABLE' 
            ORDER BY TABLE_NAME";
    $stmt = sqlsrv_query($conn, $sql);
    if ($stmt === false) {
        return array();
    }
    $tables = array();
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $tables[] = $row['TABLE_NAME'];
    }
    return $tables;
}

// Function to get table data with proper conversion
function getTableData($conn, $tableName) {
    $sql = "SELECT * FROM [$tableName]";
    $stmt = sqlsrv_query($conn, $sql);
    if ($stmt === false) {
        return array();
    }
    $data = array();
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $convertedRow = array();
        foreach ($row as $key => $value) {
            if ($value instanceof DateTime) {
                $convertedRow[$key] = $value->format('Y-m-d H:i:s');
            } elseif ($value === null) {
                $convertedRow[$key] = 'NULL';
            } else {
                $convertedRow[$key] = $value;
            }
        }
        $data[] = $convertedRow;
    }
    return $data;
}

// Function to get employees with proper date conversion
function getEmployees($conn) {
    $sql = "SELECT e.*, d.DNAME as DEPT_NAME, d.LOC as DEPT_LOC 
            FROM emp e 
            LEFT JOIN dept d ON e.DEPTNO = d.DEPTNO 
            ORDER BY e.EMPNO";
    $stmt = sqlsrv_query($conn, $sql);
    if ($stmt === false) {
        return array();
    }
    $employees = array();
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $convertedRow = array();
        foreach ($row as $key => $value) {
            if ($value instanceof DateTime) {
                $convertedRow[$key] = $value->format('Y-m-d');
            } elseif ($value === null) {
                $convertedRow[$key] = null;
            } else {
                $convertedRow[$key] = $value;
            }
        }
        $employees[] = $convertedRow;
    }
    return $employees;
}

// Function to get departments
function getDepartments($conn) {
    $sql = "SELECT * FROM dept ORDER BY DEPTNO";
    $stmt = sqlsrv_query($conn, $sql);
    if ($stmt === false) {
        return array();
    }
    $depts = array();
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $depts[] = $row;
    }
    return $depts;
}

// Function to get salary grades
function getSalaryGrades($conn) {
    $sql = "SELECT * FROM SALGRADE ORDER BY GRADE";
    $stmt = sqlsrv_query($conn, $sql);
    if ($stmt === false) {
        // Check if SALGRADE table exists
        $errors = sqlsrv_errors();
        if ($errors && $errors[0]['code'] == 208) { // Invalid object name
            return array(); // Table doesn't exist
        }
        return array();
    }
    $grades = array();
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $grades[] = $row;
    }
    return $grades;
}

// Function to get employee by ID with details
function getEmployeeById($conn, $empno) {
    $sql = "SELECT 
                e.EMPNO,
                e.ENAME,
                e.JOB,
                e.MGR,
                e.HIREDATE,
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
    if ($row) {
        $convertedRow = array();
        foreach ($row as $key => $value) {
            if ($value instanceof DateTime) {
                $convertedRow[$key] = $value->format('Y-m-d');
            } elseif ($value === null) {
                $convertedRow[$key] = 'NULL';
            } else {
                $convertedRow[$key] = $value;
            }
        }
        return $convertedRow;
    }
    return null;
}

// Function to get full database view (all tables joined)
function getFullDatabaseView($conn) {
    $sql = "SELECT 
                e.EMPNO,
                e.ENAME,
                e.JOB,
                ISNULL(CAST(e.MGR AS VARCHAR), 'NULL') as MGR,
                CONVERT(varchar, e.HIREDATE, 23) as HIREDATE,
                '$' + CAST(ISNULL(e.SAL, 0) AS VARCHAR) as SAL,
                CASE 
                    WHEN e.COMM IS NULL THEN 'NULL'
                    WHEN e.COMM = 0 THEN 'NULL'
                    ELSE '$' + CAST(e.COMM AS VARCHAR)
                END as COMM,
                ISNULL(d.DNAME, 'No Department') as DEPARTMENT,
                ISNULL(d.LOC, 'No Location') as LOCATION,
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
        foreach ($row as $key => $value) {
            if ($value === null) {
                $row[$key] = 'NULL';
            }
        }
        $results[] = $row;
    }
    return $results;
}

// Handle CRUD Operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    $redirect_tab = isset($_POST['redirect_tab']) ? $_POST['redirect_tab'] : 'employees';
    
    if ($action == 'add_employee') {
        $empno = $_POST['empno'];
        $ename = strtoupper($_POST['ename']);
        $job = strtoupper($_POST['job']);
        $mgr = !empty($_POST['mgr']) ? $_POST['mgr'] : null;
        $hiredate = $_POST['hiredate'];
        $sal = $_POST['sal'];
        $comm = !empty($_POST['comm']) ? $_POST['comm'] : null;
        $deptno = $_POST['deptno'];
        
        // Validate salary range to prevent overflow error
        if ($sal > 99999.99) {
            $_SESSION['message'] = "Salary cannot exceed $99,999.99!";
            $_SESSION['message_type'] = "danger";
            header("Location: " . $_SERVER['PHP_SELF'] . "?tab=" . $redirect_tab);
            exit();
        }
        
        $sql = "INSERT INTO emp (EMPNO, ENAME, JOB, MGR, HIREDATE, SAL, COMM, DEPTNO) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $params = array($empno, $ename, $job, $mgr, $hiredate, $sal, $comm, $deptno);
        $stmt = sqlsrv_query($conn, $sql, $params);
        
        if ($stmt) {
            $_SESSION['message'] = "Employee added successfully!";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['message'] = "Error adding employee: " . print_r(sqlsrv_errors(), true);
            $_SESSION['message_type'] = "danger";
        }
        header("Location: " . $_SERVER['PHP_SELF'] . "?tab=" . $redirect_tab);
        exit();
    }
    
    elseif ($action == 'update_employee') {
        $empno = $_POST['empno'];
        $ename = strtoupper($_POST['ename']);
        $job = strtoupper($_POST['job']);
        $mgr = !empty($_POST['mgr']) ? $_POST['mgr'] : null;
        $hiredate = $_POST['hiredate'];
        $sal = $_POST['sal'];
        $comm = !empty($_POST['comm']) ? $_POST['comm'] : null;
        $deptno = $_POST['deptno'];
        
        $sql = "UPDATE emp SET 
                ENAME = ?, JOB = ?, MGR = ?, HIREDATE = ?, SAL = ?, COMM = ?, DEPTNO = ? 
                WHERE EMPNO = ?";
        $params = array($ename, $job, $mgr, $hiredate, $sal, $comm, $deptno, $empno);
        $stmt = sqlsrv_query($conn, $sql, $params);
        
        if ($stmt) {
            $_SESSION['message'] = "Employee updated successfully!";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['message'] = "Error updating employee!";
            $_SESSION['message_type'] = "danger";
        }
        header("Location: " . $_SERVER['PHP_SELF'] . "?tab=" . $redirect_tab);
        exit();
    }
    
    elseif ($action == 'add_department') {
        $deptno = $_POST['deptno'];
        $dname = strtoupper($_POST['dname']);
        $loc = strtoupper($_POST['loc']);
        
        $sql = "INSERT INTO dept (DEPTNO, DNAME, LOC) VALUES (?, ?, ?)";
        $stmt = sqlsrv_query($conn, $sql, array($deptno, $dname, $loc));
        
        if ($stmt) {
            $_SESSION['message'] = "Department added successfully!";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['message'] = "Error adding department!";
            $_SESSION['message_type'] = "danger";
        }
        header("Location: " . $_SERVER['PHP_SELF'] . "?tab=departments");
        exit();
    }
    
    elseif ($action == 'update_department') {
        $deptno = $_POST['deptno'];
        $dname = strtoupper($_POST['dname']);
        $loc = strtoupper($_POST['loc']);
        
        $sql = "UPDATE dept SET DNAME = ?, LOC = ? WHERE DEPTNO = ?";
        $stmt = sqlsrv_query($conn, $sql, array($dname, $loc, $deptno));
        
        if ($stmt) {
            $_SESSION['message'] = "Department updated successfully!";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['message'] = "Error updating department!";
            $_SESSION['message_type'] = "danger";
        }
        header("Location: " . $_SERVER['PHP_SELF'] . "?tab=departments");
        exit();
    }
}

// Handle GET operations
if (isset($_GET['delete_employee'])) {
    $empno = $_GET['delete_employee'];
    $sql = "DELETE FROM emp WHERE EMPNO = ?";
    $stmt = sqlsrv_query($conn, $sql, array($empno));
    if ($stmt) {
        $_SESSION['message'] = "Employee deleted successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error deleting employee!";
        $_SESSION['message_type'] = "danger";
    }
    header("Location: " . $_SERVER['PHP_SELF'] . "?tab=employees");
    exit();
}

if (isset($_GET['delete_department'])) {
    $deptno = $_GET['delete_department'];
    $checkSql = "SELECT COUNT(*) as cnt FROM emp WHERE DEPTNO = ?";
    $checkStmt = sqlsrv_query($conn, $checkSql, array($deptno));
    if ($checkStmt) {
        $row = sqlsrv_fetch_array($checkStmt, SQLSRV_FETCH_ASSOC);
        if ($row['cnt'] > 0) {
            $_SESSION['message'] = "Cannot delete department with employees!";
            $_SESSION['message_type'] = "danger";
        } else {
            $sql = "DELETE FROM dept WHERE DEPTNO = ?";
            $stmt = sqlsrv_query($conn, $sql, array($deptno));
            if ($stmt) {
                $_SESSION['message'] = "Department deleted successfully!";
                $_SESSION['message_type'] = "success";
            } else {
                $_SESSION['message'] = "Error deleting department!";
                $_SESSION['message_type'] = "danger";
            }
        }
    } else {
        $_SESSION['message'] = "Error checking department employees!";
        $_SESSION['message_type'] = "danger";
    }
    header("Location: " . $_SERVER['PHP_SELF'] . "?tab=departments");
    exit();
}

// Get data
$tables = getTables($conn);
$employees = getEmployees($conn);
$departments = getDepartments($conn);
$salaryGrades = getSalaryGrades($conn);

// Handle table viewer
$selectedTable = isset($_GET['table']) ? $_GET['table'] : '';
$tableData = array();
if ($selectedTable && in_array($selectedTable, $tables)) {
    $tableData = getTableData($conn, $selectedTable);
}

// Handle full database view
$fullViewData = array();
if (isset($_GET['view_full'])) {
    $fullViewData = getFullDatabaseView($conn);
}

// Handle employee search
$employeeSearchResult = null;
if (isset($_GET['search_employee']) && isset($_GET['empno']) && !empty($_GET['empno'])) {
    $empno = $_GET['empno'];
    $employeeSearchResult = getEmployeeById($conn, $empno);
}

// Get current tab from URL
$currentTab = isset($_GET['tab']) ? $_GET['tab'] : 'dashboard';

// Function to safely display value
function safeDisplay($value) {
    if ($value === null || $value === '') {
        return '<span class="text-muted">NULL</span>';
    }
    if ($value instanceof DateTime) {
        return htmlspecialchars($value->format('Y-m-d H:i:s'));
    }
    return htmlspecialchars((string)$value);
}

// Function to display table
function displayTable($data, $title = "") {
    if (empty($data)) {
        return "<div class='alert alert-warning'><i class='fas fa-exclamation-triangle'></i> No data found in this table.</div>";
    }
    
    $html = "<div class='table-responsive'>";
    if ($title) {
        $html .= "<h3 style='color: #0F4C81; margin: 15px 0;'><i class='fas fa-table'></i> $title</h3>";
    }
    $html .= "<table class='table table-bordered' style='font-size: 13px;'>";
    
    // Header
    $html .= "<thead>";
    $html .= "<tr>";
    foreach (array_keys($data[0]) as $column) {
        $html .= "<th style='background: #0F4C81; color: white; padding: 10px; white-space: nowrap;'>" . htmlspecialchars($column) . "</th>";
    }
    $html .= "</tr>";
    $html .= "</thead>";
    
    // Body
    $html .= "<tbody>";
    foreach ($data as $row) {
        $html .= "<tr>";
        foreach ($row as $value) {
            $displayValue = ($value === null || $value === '') ? '<span style="color: #999; font-style: italic;">NULL</span>' : htmlspecialchars($value);
            $html .= "<td style='padding: 8px; border: 1px solid #ddd;'>" . $displayValue . "</td>";
        }
        $html .= "</tr>";
    }
    $html .= "</tbody>";
    $html .= "</table>";
    $html .= "<div class='record-count' style='margin-top: 10px; color: #666;'>Total Records: " . count($data) . "</div>";
    $html .= "</div>";
    
    return $html;
}

// Function to display employees with actions
function displayEmployeesWithActions($employees) {
    if (empty($employees)) {
        return "<div class='alert alert-warning'><i class='fas fa-exclamation-triangle'></i> No employees found.</div>";
    }
    
    $html = "<div class='table-responsive'>";
    $html .= "<table class='table'>";
    $html .= "<thead>";
    $html .= "<tr>";
    $html .= "<th>EMPNO</th><th>ENAME</th><th>JOB</th><th>MGR</th><th>HIREDATE</th><th>SAL</th><th>COMM</th><th>DEPTNO</th><th>DEPARTMENT</th><th>Actions</th>";
    $html .= "</tr>";
    $html .= "</thead>";
    $html .= "<tbody>";
    
    foreach ($employees as $emp) {
        $html .= "<tr>";
        $html .= "<td>" . safeDisplay($emp['EMPNO']) . "</td>";
        $html .= "<td>" . safeDisplay($emp['ENAME']) . "</td>";
        $html .= "<td>" . safeDisplay($emp['JOB']) . "</td>";
        $html .= "<td>" . safeDisplay($emp['MGR']) . "</td>";
        $html .= "<td>" . safeDisplay($emp['HIREDATE']) . "</td>";
        $html .= "<td>$" . number_format((float)$emp['SAL'], 2) . "</td>";
        $html .= "<td>" . ($emp['COMM'] ? '$' . number_format((float)$emp['COMM'], 2) : 'NULL') . "</td>";
        $html .= "<td>" . safeDisplay($emp['DEPTNO']) . "</td>";
        $html .= "<td>" . safeDisplay($emp['DEPT_NAME']) . "</td>";
        $html .= "<td>
                    <button class='btn-edit' onclick='editEmployee(" . json_encode($emp) . ")'>Edit</button>
                    <a href='?delete_employee=" . $emp['EMPNO'] . "&tab=employees' class='btn-delete' onclick='return confirm(\"Are you sure you want to delete this employee?\")'>Delete</a>
                   ";
        $html .= "</td>";
        $html .= "</tr>";
    }
    
    $html .= "</tbody>";
    $html .= "</table>";
    $html .= "</div>";
    
    return $html;
}

// Function to display departments with actions
function displayDepartmentsWithActions($departments) {
    if (empty($departments)) {
        return "<div class='alert alert-warning'><i class='fas fa-exclamation-triangle'></i> No departments found.</div>";
    }
    
    $html = "<div class='table-responsive'>";
    $html .= "<table class='table'>";
    $html .= "<thead>";
    $html .= "<tr><th>DEPTNO</th><th>DNAME</th><th>LOC</th><th>Actions</th></tr>";
    $html .= "</thead>";
    $html .= "<tbody>";
    
    foreach ($departments as $dept) {
        $html .= "<tr>";
        $html .= "<td>" . safeDisplay($dept['DEPTNO']) . "</td>";
        $html .= "<td>" . safeDisplay($dept['DNAME']) . "</td>";
        $html .= "<td>" . safeDisplay($dept['LOC']) . "</td>";
        $html .= "<td>
                    <button class='btn-edit' onclick='editDepartment(" . json_encode($dept) . ")'>Edit</button>
                    <a href='?delete_department=" . $dept['DEPTNO'] . "&tab=departments' class='btn-delete' onclick='return confirm(\"Are you sure you want to delete this department?\")'>Delete</a>
                   ";
        $html .= "</td>";
        $html .= "</tr>";
    }
    
    $html .= "</tbody>";
    $html .= "</table>";
    $html .= "</div>";
    
    return $html;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EmpDeptDB - Employee Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #f5f7fa 0%, #e9ecef 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .main-container { 
            max-width: 1400px; 
            margin: 0 auto; 
        }
        
        /* Header Styles */
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }
        
        .header h1 {
            color: #0F4C81;
            font-size: 2.2rem;
            margin-bottom: 5px;
        }
        
        .header h1 i {
            margin-right: 12px;
            color: #0F4C81;
        }
        
        .header p {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        /* Statistics Cards - White background */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 15px;
            text-align: center;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            cursor: pointer;
            border: 1px solid #e9ecef;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(15, 76, 129, 0.15);
            border-color: #0F4C81;
        }
        
        .stat-card .stat-icon {
            font-size: 1.8rem;
            margin-bottom: 8px;
        }
        
        .stat-card .stat-icon i {
            color: #0F4C81;
        }
        
        .stat-card .stat-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #6c757d;
            margin-bottom: 5px;
        }
        
        .stat-card .stat-value {
            font-size: 1.8rem;
            font-weight: bold;
            color: #0F4C81;
        }
        
        /* Main Tabs - Rounded tabs always at top */
        .main-tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 25px;
            background: #f0f2f5;
            padding: 6px;
            border-radius: 60px;
            flex-wrap: wrap;
        }
        
        .main-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 24px;
            font-size: 14px;
            font-weight: 500;
            background: transparent;
            border: none;
            cursor: pointer;
            color: #4A5568;
            border-radius: 50px;
            transition: all 0.3s ease;
        }
        
        .main-tab-btn i {
            font-size: 16px;
        }
        
        .main-tab-btn:hover {
            background: rgba(15, 76, 129, 0.1);
            color: #0F4C81;
        }
        
        .main-tab-btn.active {
            background: linear-gradient(135deg, #0F4C81 0%, #0A3D66 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(15, 76, 129, 0.25);
        }
        
        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .dashboard-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            border: 1px solid #e9ecef;
        }
        
        .dashboard-card-header {
            background: #f8f9fa;
            padding: 12px 16px;
            font-weight: 600;
            color: #0F4C81;
            border-bottom: 2px solid #0F4C81;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .dashboard-card-header i {
            margin-right: 8px;
            color: #0F4C81;
        }
        
        .card-badge {
            background: #0F4C81;
            color: white;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: normal;
        }
        
        .dashboard-card-body {
            padding: 15px;
        }
        
        /* Dashboard Table */
        .dashboard-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        
        .dashboard-table thead th {
            text-align: left;
            padding: 8px 6px;
            color: #6c757d;
            font-weight: 500;
            border-bottom: 1px solid #e9ecef;
        }
        
        .dashboard-table tbody td {
            padding: 8px 6px;
            border-bottom: 1px solid #f0f2f5;
        }
        
        .dashboard-table tbody tr:hover {
            background: #f8f9fa;
        }
        
        /* Salary Bar - Navy blue to lighter blue gradient */
        .salary-bar {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }
        
        .salary-bar-label {
            width: 70px;
            font-size: 12px;
            font-weight: 500;
            color: #495057;
        }
        
        .salary-bar-track {
            flex: 1;
            height: 24px;
            background: #e9ecef;
            border-radius: 12px;
            overflow: hidden;
        }
        
        .salary-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, #0F4C81, #4A90C4, #7FB3D5);
            border-radius: 12px;
            transition: width 0.5s ease;
        }
        
        .salary-bar-count {
            width: 90px;
            font-size: 11px;
            color: #6c757d;
        }
        
        /* System Info */
        .system-info {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
            background: white;
            padding: 15px 20px;
            border-radius: 16px;
            border: 1px solid #e9ecef;
        }
        
        .system-info-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .system-info-item i {
            font-size: 1.2rem;
            color: #0F4C81;
        }
        
        .system-info-item div {
            display: flex;
            flex-direction: column;
        }
        
        .system-info-item strong {
            font-size: 12px;
            color: #333;
        }
        
        .system-info-item small {
            font-size: 11px;
            color: #6c757d;
        }
        
        /* Tab Content */
        .tab-content {
            display: none;
            animation: fadeIn 0.3s ease;
        }
        
        .tab-content.active {
            display: block;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Cards */
        .card {
            background: white;
            border-radius: 20px;
            margin-bottom: 20px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .card-header {
            background: white;
            padding: 18px 24px;
            border-bottom: 2px solid #f0f2f5;
            font-weight: 600;
            color: #0F4C81;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-header i {
            margin-right: 8px;
            color: #0F4C81;
        }
        
        .card-body {
            padding: 24px;
        }
        
        /* Search Box */
        .search-box {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 16px;
            margin-bottom: 25px;
        }
        
        .search-options {
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        /* Enhanced Employee Profile Styles */
        .employee-profile {
            background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
            border-radius: 20px;
            overflow: hidden;
            margin-top: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .profile-header {
            background: linear-gradient(135deg, #0F4C81 0%, #1a6da8 100%);
            padding: 30px;
            color: white;
            position: relative;
        }
        
        .profile-header h2 {
            font-size: 28px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .profile-header h2 i {
            font-size: 48px;
            background: rgba(255,255,255,0.2);
            padding: 15px;
            border-radius: 50%;
        }
        
        .employee-badge {
            position: absolute;
            top: 20px;
            right: 30px;
            background: rgba(255,255,255,0.2);
            padding: 8px 20px;
            border-radius: 50px;
            font-size: 14px;
            font-weight: 500;
        }
        
        .profile-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            padding: 25px 30px;
            background: white;
            border-bottom: 1px solid #e9ecef;
        }
        
        .stat-item {
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 12px;
            transition: all 0.3s ease;
        }
        
        .stat-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(15, 76, 129, 0.1);
        }
        
        .stat-item i {
            font-size: 28px;
            color: #0F4C81;
            margin-bottom: 8px;
            display: block;
        }
        
        .stat-label {
            font-size: 12px;
            color: #6c757d;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .stat-value {
            font-size: 20px;
            font-weight: bold;
            color: #0F4C81;
            margin-top: 5px;
        }
        
        .profile-details {
            padding: 30px;
        }
        
        .details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
        }
        
        .detail-card {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            transition: all 0.3s ease;
        }
        
        .detail-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .detail-card h4 {
            color: #0F4C81;
            font-size: 16px;
            margin-bottom: 15px;
            border-bottom: 2px solid #0F4C81;
            padding-bottom: 8px;
            display: inline-block;
        }
        
        .detail-item {
            display: flex;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #e9ecef;
        }
        
        .detail-item:last-child {
            border-bottom: none;
        }
        
        .detail-icon {
            width: 35px;
            color: #0F4C81;
            font-size: 16px;
        }
        
        .detail-label {
            width: 120px;
            font-weight: 500;
            color: #495057;
            font-size: 13px;
        }
        
        .detail-value {
            flex: 1;
            color: #212529;
            font-weight: 500;
        }
        
        .salary-highlight {
            background: linear-gradient(135deg, #0F4C81 0%, #1a6da8 100%);
            color: white;
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 14px;
            display: inline-block;
        }
        
        .action-buttons {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e9ecef;
            display: flex;
            gap: 15px;
            justify-content: flex-end;
        }
        
        /* Form Styles */
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }
        
        .form-group label i {
            margin-right: 8px;
            color: #0F4C81;
            width: 20px;
        }
        
        .form-group input, .form-group select {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #e0e0e0;
            border-radius: 50px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #0F4C81;
            box-shadow: 0 0 0 3px rgba(15, 76, 129, 0.1);
        }
        
        /* Table Styles */
        .table-responsive {
            overflow-x: auto;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        
        .table thead th {
            background: #0F4C81;
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: 500;
        }
        
        .table tbody tr {
            border-bottom: 1px solid #e9ecef;
            transition: background 0.2s;
        }
        
        .table tbody tr:hover {
            background: #f8f9fa;
        }
        
        .table tbody td {
            padding: 12px;
            color: #495057;
        }
        
        /* Button Styles - Blue buttons */
        .btn-primary {
            background: linear-gradient(135deg, #0F4C81 0%, #0A3D66 100%);
            color: white;
            border: none;
            padding: 10px 24px;
            border-radius: 50px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary i {
            color: white;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #0A3D66 0%, #082E4D 100%);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(15, 76, 129, 0.3);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-secondary i {
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        /* Edit button - Blue */
        .btn-edit {
            background: linear-gradient(135deg, #0F4C81 0%, #0A3D66 100%);
            color: white;
            border: none;
            padding: 6px 16px;
            border-radius: 50px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 500;
            margin-right: 8px;
            transition: all 0.2s;
        }
        
        .btn-edit i {
            color: white;
        }
        
        .btn-edit:hover {
            background: linear-gradient(135deg, #0A3D66 0%, #082E4D 100%);
            transform: translateY(-1px);
        }
        
        /* Delete button - Blue but slightly different shade */
        .btn-delete {
            background: linear-gradient(135deg, #0A3D66 0%, #082E4D 100%);
            color: white;
            border: none;
            padding: 6px 16px;
            border-radius: 50px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            transition: all 0.2s;
        }
        
        .btn-delete i {
            color: white;
        }
        
        .btn-delete:hover {
            background: linear-gradient(135deg, #082E4D 0%, #061F33 100%);
            transform: translateY(-1px);
        }
        
        /* Make select dropdowns rounded */
        select.form-control, #tableViewerForm select, .search-options select {
            border-radius: 50px !important;
        }
        
        /* Alert Styles */
        .alert {
            padding: 14px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }
        
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        
        /* Badge Styles */
        .badge {
            display: inline-block;
            padding: 6px 12px;
            background: #f0f2f5;
            color: #4A5568;
            border-radius: 50px;
            font-size: 12px;
            margin: 4px;
        }
        
        .badge i {
            margin-right: 6px;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: white;
            border-radius: 24px;
            max-width: 800px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .modal-header {
            padding: 20px 24px;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h5 {
            color: #0F4C81;
            font-size: 1.2rem;
        }
        
        .modal-body {
            padding: 24px;
        }
        
        .modal-footer {
            padding: 16px 24px;
            border-top: 1px solid #e9ecef;
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }
        
        .btn-close {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #999;
        }
        
        .btn-close:hover {
            color: #333;
        }
        
        /* Info Box */
        .info-box {
            background: #e8f0fe;
            padding: 20px;
            border-radius: 16px;
            margin: 20px 0;
        }
        
        .info-box h3 {
            color: #0F4C81;
            margin-bottom: 15px;
        }
        
        .info-box p {
            margin: 8px 0;
        }
        
        .record-count {
            margin-top: 15px;
            color: #6c757d;
            font-size: 13px;
            font-style: italic;
        }
        
        /* Footer */
        .footer {
            text-align: center;
            margin-top: 30px;
            padding: 20px;
            background: white;
            border-radius: 20px;
            color: #6c757d;
            font-size: 13px;
        }
        
        /* Utility Classes */
        .text-muted { color: #6c757d; }
        .mt-3 { margin-top: 15px; }
        .mb-3 { margin-bottom: 15px; }
        .w-100 { width: 100%; }
        .text-center { text-align: center; }
        
        /* Responsive */
        @media (max-width: 768px) {
            body { padding: 12px; }
            .main-tab-btn { padding: 8px 16px; font-size: 12px; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .stat-card .stat-value { font-size: 1.5rem; }
            .stat-card .stat-icon { font-size: 1.5rem; }
            .dashboard-grid { grid-template-columns: 1fr; }
            .system-info { flex-direction: column; align-items: flex-start; }
            .profile-header h2 { font-size: 20px; }
            .employee-badge { position: static; margin-top: 10px; display: inline-block; }
            .details-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="main-container">
    <!-- Header -->
    <div class="header">
        <h1><i class="fas fa-building"></i> Employee Management System</h1>
    </div>
    
    <!-- Display messages -->
    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?>">
            <i class="fas <?php echo $messageType == 'success' ? 'fa-check-circle' : ($messageType == 'danger' ? 'fa-exclamation-triangle' : 'fa-info-circle'); ?>"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>
    
    <!-- Statistics Cards - White background -->
    <div class="stats-grid">
        <div class="stat-card" onclick="window.location.href='?tab=employees'">
            <div class="stat-icon"><i class="fas fa-users"></i></div>
            <div class="stat-label">Total Employees</div>
            <div class="stat-value"><?php echo count($employees); ?></div>
        </div>
        <div class="stat-card" onclick="window.location.href='?tab=departments'">
            <div class="stat-icon"><i class="fas fa-building"></i></div>
            <div class="stat-label">Departments</div>
            <div class="stat-value"><?php echo count($departments); ?></div>
        </div>
        <div class="stat-card" onclick="window.location.href='?tab=salary'">
            <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
            <div class="stat-label">Salary Grades</div>
            <div class="stat-value"><?php echo count($salaryGrades); ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
            <div class="stat-label">Total Salary Pool</div>
            <div class="stat-value">$<?php 
                $totalSalary = 0;
                foreach ($employees as $emp) {
                    $totalSalary += floatval($emp['SAL']);
                }
                echo number_format($totalSalary / 1000, 1) . 'k';
            ?></div>
        </div>
    </div>
    
    <!-- Main Tabs - Always at top, rounded design -->
    <div class="main-tabs">
        <button class="main-tab-btn <?php echo $currentTab == 'dashboard' ? 'active' : ''; ?>" data-tab="dashboard">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </button>
        <button class="main-tab-btn <?php echo $currentTab == 'employees' ? 'active' : ''; ?>" data-tab="employees">
            <i class="fas fa-users"></i> Employees
        </button>
        <button class="main-tab-btn <?php echo $currentTab == 'departments' ? 'active' : ''; ?>" data-tab="departments">
            <i class="fas fa-building"></i> Departments
        </button>
        <button class="main-tab-btn <?php echo $currentTab == 'table-viewer' ? 'active' : ''; ?>" data-tab="table-viewer">
            <i class="fas fa-database"></i> Table Viewer
        </button>
        <button class="main-tab-btn <?php echo $currentTab == 'full-view' ? 'active' : ''; ?>" data-tab="full-view">
            <i class="fas fa-table"></i> Full Database View
        </button>
        <button class="main-tab-btn <?php echo $currentTab == 'search' ? 'active' : ''; ?>" data-tab="search">
            <i class="fas fa-search"></i> Employee Search
        </button>
        <button class="main-tab-btn <?php echo $currentTab == 'salary' ? 'active' : ''; ?>" data-tab="salary">
            <i class="fas fa-chart-line"></i> Salary Grades
        </button>
    </div>
    
    <!-- Dashboard Tab Content -->
    <div class="tab-content <?php echo $currentTab == 'dashboard' ? 'active' : ''; ?>" id="dashboard">
        <div class="dashboard-grid">
            <!-- Recent Employees -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <i class="fas fa-user-clock"></i> Recent Hires
                    <span class="card-badge">Last 5</span>
                </div>
                <div class="dashboard-card-body">
                    <table class="dashboard-table">
                        <thead>
                            <tr><th>ID</th><th>Name</th><th>Job</th><th>Hire Date</th><th>Salary</th></tr>
                        </thead>
                        <tbody>
                            <?php 
                            $recentEmployees = array_slice($employees, -5, 5, true);
                            foreach (array_reverse($recentEmployees) as $emp): ?>
                            <tr>
                                <td><?php echo $emp['EMPNO']; ?></td>
                                <td><?php echo $emp['ENAME']; ?></td>
                                <td><?php echo $emp['JOB']; ?></td>
                                <td><?php echo $emp['HIREDATE']; ?></td>
                                <td>$<?php echo number_format($emp['SAL'], 0); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Department Summary -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <i class="fas fa-chart-pie"></i> Department Summary
                    <span class="card-badge">Employee Count</span>
                </div>
                <div class="dashboard-card-body">
                    <?php
                    $deptStats = [];
                    foreach ($employees as $emp) {
                        $deptName = isset($emp['DEPT_NAME']) && $emp['DEPT_NAME'] ? $emp['DEPT_NAME'] : 'Unassigned';
                        if (!isset($deptStats[$deptName])) {
                            $deptStats[$deptName] = ['count' => 0, 'total_salary' => 0];
                        }
                        $deptStats[$deptName]['count']++;
                        $deptStats[$deptName]['total_salary'] += floatval($emp['SAL']);
                    }
                    ?>
                    <table class="dashboard-table">
                        <thead>
                            <tr><th>Department</th><th>Employees</th><th>Total Salary</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($deptStats as $dept => $stats): ?>
                            <tr>
                                <td><?php echo $dept; ?></td>
                                <td><?php echo $stats['count']; ?></td>
                                <td>$<?php echo number_format($stats['total_salary'] / 1000, 1); ?>k</span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Salary Distribution -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <i class="fas fa-chart-bar"></i> Salary Distribution
                    <span class="card-badge">By Grade</span>
                </div>
                <div class="dashboard-card-body">
                    <?php
                    $gradeCounts = [1=>0,2=>0,3=>0,4=>0,5=>0];
                    foreach ($employees as $emp) {
                        $sal = floatval($emp['SAL']);
                        if ($sal < 1200) $gradeCounts[1]++;
                        elseif ($sal < 1400) $gradeCounts[2]++;
                        elseif ($sal < 2000) $gradeCounts[3]++;
                        elseif ($sal < 3000) $gradeCounts[4]++;
                        else $gradeCounts[5]++;
                    }
                    $maxCount = max($gradeCounts);
                    ?>
                    <?php for ($g = 1; $g <= 5; $g++): 
                        $percent = $maxCount > 0 ? ($gradeCounts[$g] / $maxCount) * 100 : 0;
                    ?>
                    <div class="salary-bar">
                        <div class="salary-bar-label">Grade <?php echo $g; ?></div>
                        <div class="salary-bar-track">
                            <div class="salary-bar-fill" style="width: <?php echo $percent; ?>%"></div>
                        </div>
                        <div class="salary-bar-count"><?php echo $gradeCounts[$g]; ?> employees</div>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
            
            <!-- Top Earners -->
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <i class="fas fa-trophy"></i> Top Earners
                    <span class="card-badge">Highest Salary</span>
                </div>
                <div class="dashboard-card-body">
                    <table class="dashboard-table">
                        <thead>
                            <tr><th>ID</th><th>Name</th><th>Job</th><th>Salary</th><th>Dept</th></tr>
                        </thead>
                        <tbody>
                            <?php 
                            $topEarners = $employees;
                            usort($topEarners, function($a, $b) {
                                return floatval($b['SAL']) <=> floatval($a['SAL']);
                            });
                            $topEarners = array_slice($topEarners, 0, 5);
                            foreach ($topEarners as $emp): ?>
                            <tr>
                                <td><?php echo $emp['EMPNO']; ?></td>
                                <td><?php echo $emp['ENAME']; ?></td>
                                <td><?php echo $emp['JOB']; ?></td>
                                <td><strong>$<?php echo number_format($emp['SAL'], 0); ?></strong></td>
                                <td><?php echo isset($emp['DEPT_NAME']) && $emp['DEPT_NAME'] ? $emp['DEPT_NAME'] : '-'; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Employees Tab Content -->
    <div class="tab-content <?php echo $currentTab == 'employees' ? 'active' : ''; ?>" id="employees">
        <div class="card">
            <div class="card-header">
                <span><i class="fas fa-users"></i> Employee List</span>
                <button class="btn-primary" style="padding: 8px 20px;" onclick="showAddEmployeeForm()">
                    <i class="fas fa-plus"></i> Add Employee
                </button>
            </div>
            <div class="card-body">
                <?php echo displayEmployeesWithActions($employees); ?>
            </div>
        </div>
    </div>
    
    <!-- Departments Tab Content -->
    <div class="tab-content <?php echo $currentTab == 'departments' ? 'active' : ''; ?>" id="departments">
        <div class="card">
            <div class="card-header">
                <span><i class="fas fa-building"></i> Department List</span>
                <button class="btn-primary" style="padding: 8px 20px;" onclick="showAddDepartmentForm()">
                    <i class="fas fa-plus"></i> Add Department
                </button>
            </div>
            <div class="card-body">
                <?php echo displayDepartmentsWithActions($departments); ?>
            </div>
        </div>
    </div>
    
    <!-- Table Viewer Tab Content -->
    <div class="tab-content <?php echo $currentTab == 'table-viewer' ? 'active' : ''; ?>" id="table-viewer">
        <div class="card">
            <div class="card-header">
                <span><i class="fas fa-database"></i> Table Viewer</span>
            </div>
            <div class="card-body">
                <div class="search-box">
                    <form method="GET" id="tableViewerForm" action="">
                        <input type="hidden" name="tab" value="table-viewer">
                        <div class="search-options">
                            <i class="fas fa-search" style="color: #0F4C81;"></i>
                            <select name="table" style="width: auto; min-width: 200px; border-radius: 50px; padding: 8px 16px;" onchange="this.form.submit()">
                                <option value="">-- Select a Table --</option>
                                <?php foreach ($tables as $table): ?>
                                    <option value="<?php echo htmlspecialchars($table); ?>" <?php echo $selectedTable == $table ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($table); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </form>
                </div>
                <?php if ($selectedTable && !empty($tableData)): ?>
                    <h4 style="color: #0F4C81; margin-bottom: 15px;"><i class="fas fa-table"></i> Table: <?php echo htmlspecialchars($selectedTable); ?></h4>
                    <?php echo displayTable($tableData, ""); ?>
                <?php elseif ($selectedTable && empty($tableData)): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i> Table "<?php echo htmlspecialchars($selectedTable); ?>" exists but contains no data.
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> Please select a table from the dropdown above to view its contents.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Full Database View Tab Content -->
    <div class="tab-content <?php echo $currentTab == 'full-view' ? 'active' : ''; ?>" id="full-view">
        <div class="card">
            <div class="card-header">
                <span><i class="fas fa-table"></i> Full Database View</span>
            </div>
            <div class="card-body">
                <?php if (!isset($_GET['view_full'])): ?>
                    <a href="?view_full=1&tab=full-view" class="btn-primary" style="display: inline-flex; text-decoration: none; margin-bottom: 20px;">
                        <i class="fas fa-eye"></i> Show Full Database View
                    </a>
                <?php endif; ?>
                
                <?php if ($fullViewData && !empty($fullViewData)): ?>
                    <?php echo displayTable($fullViewData, "Complete Employee Details with Department Information"); ?>
                <?php elseif (isset($_GET['view_full'])): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i> No data available in the full database view. Please ensure the emp and dept tables have data.
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> Click the button above to view the complete database with joined tables.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Employee Search Tab Content - Enhanced Profile UI -->
    <div class="tab-content <?php echo $currentTab == 'search' ? 'active' : ''; ?>" id="search">
        <div class="card">
            <div class="card-header">
                <span><i class="fas fa-search"></i> Employee Search by ID</span>
            </div>
            <div class="card-body">
                <div class="search-box">
                    <form method="GET" id="searchForm" action="">
                        <input type="hidden" name="tab" value="search">
                        <input type="hidden" name="search_employee" value="1">
                        <div class="search-options">
                            <i class="fas fa-search" style="color: #0F4C81;"></i>
                            <input type="number" name="empno" placeholder="Enter Employee ID (e.g., 7369, 7499...)" 
                                   value="<?php echo isset($_GET['empno']) ? htmlspecialchars($_GET['empno']) : ''; ?>"
                                   style="width: 250px; border-radius: 50px; padding: 8px 16px;">
                            <button type="submit" class="btn-primary"><i class="fas fa-search"></i> Search</button>
                        </div>
                    </form>
                </div>
                
                <?php if ($employeeSearchResult): ?>
                    <div class="employee-profile">
                        <!-- Profile Header -->
                        <div class="profile-header">
                            <div class="employee-badge">
                                <i class="fas fa-id-card"></i> Employee ID: <?php echo htmlspecialchars($employeeSearchResult['EMPNO']); ?>
                            </div>
                            <h2>
                                <i class="fas fa-user-circle"></i>
                                <?php echo htmlspecialchars($employeeSearchResult['ENAME']); ?>
                            </h2>
                            <p><i class="fas fa-briefcase"></i> <?php echo htmlspecialchars($employeeSearchResult['JOB']); ?></p>
                        </div>
                        
                        <!-- Quick Stats -->
                        <div class="profile-stats">
                            <div class="stat-item">
                                <i class="fas fa-dollar-sign"></i>
                                <div class="stat-label">Monthly Salary</div>
                                <div class="stat-value">$<?php echo number_format(floatval($employeeSearchResult['SAL']), 2); ?></div>
                            </div>
                            <div class="stat-item">
                                <i class="fas fa-percent"></i>
                                <div class="stat-label">Commission</div>
                                <div class="stat-value"><?php echo ($employeeSearchResult['COMM'] && $employeeSearchResult['COMM'] != 'NULL') ? '$' . number_format(floatval($employeeSearchResult['COMM']), 2) : 'N/A'; ?></div>
                            </div>
                            <div class="stat-item">
                                <i class="fas fa-calendar-alt"></i>
                                <div class="stat-label">Hire Date</div>
                                <div class="stat-value"><?php echo htmlspecialchars($employeeSearchResult['HIREDATE']); ?></div>
                            </div>
                            <div class="stat-item">
                                <i class="fas fa-building"></i>
                                <div class="stat-label">Department</div>
                                <div class="stat-value"><?php echo htmlspecialchars($employeeSearchResult['DEPARTMENT_NAME']); ?></div>
                            </div>
                        </div>
                        
                        <!-- Detailed Information -->
                        <div class="profile-details">
                            <div class="details-grid">
                                <!-- Personal & Job Info -->
                                <div class="detail-card">
                                    <h4><i class="fas fa-user-tie"></i> Employment Details</h4>
                                    <div class="detail-item">
                                        <div class="detail-icon"><i class="fas fa-id-card"></i></div>
                                        <div class="detail-label">Employee ID:</div>
                                        <div class="detail-value"><?php echo htmlspecialchars($employeeSearchResult['EMPNO']); ?></div>
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-icon"><i class="fas fa-user"></i></div>
                                        <div class="detail-label">Full Name:</div>
                                        <div class="detail-value"><?php echo htmlspecialchars($employeeSearchResult['ENAME']); ?></div>
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-icon"><i class="fas fa-briefcase"></i></div>
                                        <div class="detail-label">Job Title:</div>
                                        <div class="detail-value"><?php echo htmlspecialchars($employeeSearchResult['JOB']); ?></div>
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-icon"><i class="fas fa-user-tie"></i></div>
                                        <div class="detail-label">Manager:</div>
                                        <div class="detail-value"><?php echo htmlspecialchars($employeeSearchResult['MANAGER_NAME']); ?></div>
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-icon"><i class="fas fa-chart-line"></i></div>
                                        <div class="detail-label">Manager ID:</div>
                                        <div class="detail-value"><?php echo ($employeeSearchResult['MGR'] && $employeeSearchResult['MGR'] != 'NULL') ? htmlspecialchars($employeeSearchResult['MGR']) : 'None'; ?></div>
                                    </div>
                                </div>
                                
                                <!-- Department & Location Info -->
                                <div class="detail-card">
                                    <h4><i class="fas fa-building"></i> Department Information</h4>
                                    <div class="detail-item">
                                        <div class="detail-icon"><i class="fas fa-building"></i></div>
                                        <div class="detail-label">Department:</div>
                                        <div class="detail-value"><?php echo htmlspecialchars($employeeSearchResult['DEPARTMENT_NAME']); ?></div>
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-icon"><i class="fas fa-map-marker-alt"></i></div>
                                        <div class="detail-label">Location:</div>
                                        <div class="detail-value"><?php echo htmlspecialchars($employeeSearchResult['DEPARTMENT_LOCATION']); ?></div>
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-icon"><i class="fas fa-hashtag"></i></div>
                                        <div class="detail-label">Dept Number:</div>
                                        <div class="detail-value"><?php echo htmlspecialchars($employeeSearchResult['DEPTNO']); ?></div>
                                    </div>
                                </div>
                                
                                <!-- Compensation Info -->
                                <div class="detail-card">
                                    <h4><i class="fas fa-money-bill-wave"></i> Compensation</h4>
                                    <div class="detail-item">
                                        <div class="detail-icon"><i class="fas fa-dollar-sign"></i></div>
                                        <div class="detail-label">Base Salary:</div>
                                        <div class="detail-value"><span class="salary-highlight">$<?php echo number_format(floatval($employeeSearchResult['SAL']), 2); ?></span></div>
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-icon"><i class="fas fa-percent"></i></div>
                                        <div class="detail-label">Commission:</div>
                                        <div class="detail-value"><?php echo ($employeeSearchResult['COMM'] && $employeeSearchResult['COMM'] != 'NULL') ? '$' . number_format(floatval($employeeSearchResult['COMM']), 2) : 'No Commission'; ?></div>
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-icon"><i class="fas fa-chart-line"></i></div>
                                        <div class="detail-label">Total Package:</div>
                                        <div class="detail-value"><strong>$<?php 
                                            $total = floatval($employeeSearchResult['SAL']);
                                            if ($employeeSearchResult['COMM'] && $employeeSearchResult['COMM'] != 'NULL') {
                                                $total += floatval($employeeSearchResult['COMM']);
                                            }
                                            echo number_format($total, 2);
                                        ?></strong></div>
                                    </div>
                                </div>
                                
                                <!-- Timeline Info -->
                                <div class="detail-card">
                                    <h4><i class="fas fa-clock"></i> Timeline</h4>
                                    <div class="detail-item">
                                        <div class="detail-icon"><i class="fas fa-calendar-plus"></i></div>
                                        <div class="detail-label">Hire Date:</div>
                                        <div class="detail-value"><?php echo htmlspecialchars($employeeSearchResult['HIREDATE']); ?></div>
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-icon"><i class="fas fa-calendar-check"></i></div>
                                        <div class="detail-label">Years of Service:</div>
                                        <div class="detail-value">
                                            <?php 
                                            if ($employeeSearchResult['HIREDATE'] && $employeeSearchResult['HIREDATE'] != 'NULL') {
                                                $hireDate = new DateTime($employeeSearchResult['HIREDATE']);
                                                $today = new DateTime();
                                                $years = $today->diff($hireDate)->y;
                                                echo $years . ' year' . ($years != 1 ? 's' : '');
                                            } else {
                                                echo 'N/A';
                                            }
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Action Buttons -->
                            <div class="action-buttons">
                                <button class="btn-primary" onclick="editEmployeeFromProfile(<?php echo htmlspecialchars(json_encode($employeeSearchResult)); ?>)">
                                    <i class="fas fa-edit"></i> Edit Employee
                                </button>
                                <a href="?delete_employee=<?php echo $employeeSearchResult['EMPNO']; ?>&tab=search" class="btn-delete" onclick="return confirm('Are you sure you want to delete this employee?')">
                                    <i class="fas fa-trash"></i> Delete Employee
                                </a>
                                <button class="btn-secondary" onclick="clearSearchResults()">
                                    <i class="fas fa-eraser"></i> Clear Results
                                </button>
                            </div>
                        </div>
                    </div>
                <?php elseif (isset($_GET['search_employee']) && isset($_GET['empno']) && !empty($_GET['empno'])): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i> Employee not found! Please check the Employee ID and try again.
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($employees)): ?>
                <div class="alert alert-info" style="margin-top: 20px;">
                    <i class="fas fa-info-circle"></i> <strong>Available Employee IDs:</strong><br>
                    <?php
                    $empIds = array_column($employees, 'EMPNO');
                    echo implode(', ', array_slice($empIds, 0, 15));
                    if (count($empIds) > 15) echo ' ...';
                    ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Salary Grades Tab Content -->
    <div class="tab-content <?php echo $currentTab == 'salary' ? 'active' : ''; ?>" id="salary">
        <div class="card">
            <div class="card-header">
                <span><i class="fas fa-chart-line"></i> Salary Grade Information</span>
            </div>
            <div class="card-body">
                <?php if (!empty($salaryGrades)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> Salary grades define the salary ranges for different employee levels.
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Grade</th>
                                    <th>Lowest Salary</th>
                                    <th>Highest Salary</th>
                                    <th>Salary Range</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($salaryGrades as $grade): ?>
                                <tr>
                                    <td><strong>Grade <?php echo htmlspecialchars($grade['GRADE']); ?></strong></td>
                                    <td>$<?php echo number_format($grade['LOSAL'], 2); ?></td>
                                    <td>$<?php echo number_format($grade['HISAL'], 2); ?></td>
                                    <td>
                                        <div style="background: #e9ecef; border-radius: 10px; overflow: hidden;">
                                            <div style="background: linear-gradient(90deg, #0F4C81, #4A90C4, #7FB3D5); width: <?php echo min(100, ($grade['HISAL'] - $grade['LOSAL']) / 100); ?>%; height: 8px;"></div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i> No salary grade information found. Please ensure the SALGRADE table exists and contains data.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Add Employee Modal -->
<div id="addEmployeeModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h5><i class="fas fa-user-plus"></i> Add New Employee</h5>
            <button class="btn-close" onclick="closeModal('addEmployeeModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add_employee">
            <input type="hidden" name="redirect_tab" id="redirect_tab_employee" value="employees">
            <div class="modal-body">
                <div class="form-group">
                    <label><i class="fas fa-id-card"></i> Employee ID *</label>
                    <input type="number" name="empno" class="form-control" required placeholder="e.g., 9999">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Employee Name *</label>
                    <input type="text" name="ename" class="form-control" required placeholder="Enter full name">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-briefcase"></i> Job Title</label>
                    <select name="job" class="form-control">
                        <option>CLERK</option><option>SALESMAN</option><option>MANAGER</option>
                        <option>ANALYST</option><option>PRESIDENT</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-user-tie"></i> Manager</label>
                    <select name="mgr" class="form-control">
                        <option value="">-- No Manager --</option>
                        <?php
                        $managerSql = "SELECT EMPNO, ENAME FROM emp WHERE JOB IN ('MANAGER', 'PRESIDENT') OR EMPNO IN (SELECT DISTINCT MGR FROM emp WHERE MGR IS NOT NULL) ORDER BY EMPNO";
                        $managerStmt = sqlsrv_query($conn, $managerSql);
                        if ($managerStmt) {
                            while ($manager = sqlsrv_fetch_array($managerStmt, SQLSRV_FETCH_ASSOC)) {
                                echo "<option value='" . $manager['EMPNO'] . "'>" . $manager['EMPNO'] . " - " . $manager['ENAME'] . "</option>";
                            }
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-calendar-alt"></i> Hire Date *</label>
                    <input type="date" name="hiredate" class="form-control" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-dollar-sign"></i> Salary *</label>
                    <input type="number" name="sal" class="form-control" step="0.01" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-percent"></i> Commission</label>
                    <input type="number" name="comm" class="form-control" step="0.01" placeholder="For salespeople only">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-building"></i> Department *</label>
                    <select name="deptno" class="form-control" required>
                        <option value="">Select Department</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['DEPTNO']; ?>"><?php echo $dept['DEPTNO'] . " - " . $dept['DNAME']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('addEmployeeModal')">Cancel</button>
                <button type="submit" class="btn-primary">Add Employee</button>
            </div>
        </form>
    </div>
</div>

<!-- Add Department Modal -->
<div id="addDepartmentModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h5><i class="fas fa-building"></i> Add New Department</h5>
            <button class="btn-close" onclick="closeModal('addDepartmentModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add_department">
            <div class="modal-body">
                <div class="form-group">
                    <label><i class="fas fa-hashtag"></i> Department ID *</label>
                    <input type="number" name="deptno" class="form-control" required placeholder="Unique department number">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-building"></i> Department Name *</label>
                    <input type="text" name="dname" class="form-control" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> Location</label>
                    <input type="text" name="loc" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('addDepartmentModal')">Cancel</button>
                <button type="submit" class="btn-primary">Add Department</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Employee Modal -->
<div id="editEmployeeModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h5><i class="fas fa-user-edit"></i> Edit Employee</h5>
            <button class="btn-close" onclick="closeModal('editEmployeeModal')">&times;</button>
        </div>
        <form method="POST" id="editEmployeeForm">
            <input type="hidden" name="action" value="update_employee">
            <input type="hidden" name="redirect_tab" value="employees">
            <input type="hidden" name="empno" id="edit_empno">
            <div class="modal-body">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Employee Name *</label>
                    <input type="text" name="ename" id="edit_ename" class="form-control" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-briefcase"></i> Job</label>
                    <select name="job" id="edit_job" class="form-control">
                        <option>CLERK</option><option>SALESMAN</option><option>MANAGER</option>
                        <option>ANALYST</option><option>PRESIDENT</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-user-tie"></i> Manager ID</label>
                    <input type="number" name="mgr" id="edit_mgr" class="form-control">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-calendar-alt"></i> Hire Date *</label>
                    <input type="date" name="hiredate" id="edit_hiredate" class="form-control" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-dollar-sign"></i> Salary</label>
                    <input type="number" name="sal" id="edit_sal" class="form-control" step="0.01">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-percent"></i> Commission</label>
                    <input type="number" name="comm" id="edit_comm" class="form-control" step="0.01">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-building"></i> Department *</label>
                    <select name="deptno" id="edit_deptno" class="form-control" required>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['DEPTNO']; ?>"><?php echo $dept['DEPTNO'] . " - " . $dept['DNAME']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('editEmployeeModal')">Cancel</button>
                <button type="submit" class="btn-primary">Update Employee</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Department Modal -->
<div id="editDepartmentModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h5><i class="fas fa-edit"></i> Edit Department</h5>
            <button class="btn-close" onclick="closeModal('editDepartmentModal')">&times;</button>
        </div>
        <form method="POST" id="editDepartmentForm">
            <input type="hidden" name="action" value="update_department">
            <input type="hidden" name="deptno" id="edit_deptno_dept">
            <div class="modal-body">
                <div class="form-group">
                    <label><i class="fas fa-building"></i> Department Name *</label>
                    <input type="text" name="dname" id="edit_dname" class="form-control" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> Location</label>
                    <input type="text" name="loc" id="edit_loc" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('editDepartmentModal')">Cancel</button>
                <button type="submit" class="btn-primary">Update Department</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Tab switching
    document.querySelectorAll('.main-tab-btn').forEach(button => {
        button.addEventListener('click', function() {
            const tabName = this.getAttribute('data-tab');
            window.location.href = '?tab=' + tabName;
        });
    });
    
    // Modal functions
    function showModal(modalId) {
        document.getElementById(modalId).classList.add('active');
    }
    
    function closeModal(modalId) {
        document.getElementById(modalId).classList.remove('active');
    }
    
    function showAddEmployeeForm() {
        document.getElementById('redirect_tab_employee').value = 'employees';
        showModal('addEmployeeModal');
    }
    
    function showAddDepartmentForm() {
        showModal('addDepartmentModal');
    }
    
    function clearSearchResults() {
        // Clear the search input and reload the page without search parameters
        window.location.href = '?tab=search';
    }
    
    function editEmployeeFromProfile(emp) {
        document.getElementById('edit_empno').value = emp.EMPNO;
        document.getElementById('edit_ename').value = emp.ENAME;
        document.getElementById('edit_job').value = emp.JOB || 'CLERK';
        document.getElementById('edit_mgr').value = emp.MGR === 'NULL' ? '' : emp.MGR;
        if (emp.HIREDATE && emp.HIREDATE !== 'NULL') {
            let date = new Date(emp.HIREDATE);
            if (!isNaN(date.getTime())) {
                document.getElementById('edit_hiredate').value = date.toISOString().split('T')[0];
            }
        }
        document.getElementById('edit_sal').value = emp.SAL;
        document.getElementById('edit_comm').value = (emp.COMM === 'NULL' || emp.COMM === null) ? '' : emp.COMM;
        document.getElementById('edit_deptno').value = emp.DEPTNO === 'NULL' ? '' : emp.DEPTNO;
        showModal('editEmployeeModal');
    }
    
    // Employee data for editing
    let employeesData = <?php echo json_encode($employees); ?>;
    let departmentsData = <?php echo json_encode($departments); ?>;
    
    function editEmployee(emp) {
        document.getElementById('edit_empno').value = emp.EMPNO;
        document.getElementById('edit_ename').value = emp.ENAME;
        document.getElementById('edit_job').value = emp.JOB || 'CLERK';
        document.getElementById('edit_mgr').value = emp.MGR || '';
        if (emp.HIREDATE) {
            let date = new Date(emp.HIREDATE);
            if (!isNaN(date.getTime())) {
                document.getElementById('edit_hiredate').value = date.toISOString().split('T')[0];
            }
        }
        document.getElementById('edit_sal').value = emp.SAL;
        document.getElementById('edit_comm').value = emp.COMM === null ? '' : emp.COMM;
        document.getElementById('edit_deptno').value = emp.DEPTNO;
        showModal('editEmployeeModal');
    }
    
    function editDepartment(dept) {
        document.getElementById('edit_deptno_dept').value = dept.DEPTNO;
        document.getElementById('edit_dname').value = dept.DNAME;
        document.getElementById('edit_loc').value = dept.LOC || '';
        showModal('editDepartmentModal');
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.classList.remove('active');
        }
    }
</script>
</body>
</html>