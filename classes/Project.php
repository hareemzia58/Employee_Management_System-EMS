<?php
/**
 * Lab 10 - Employee Department Management System
 * Complete CRUD application for EmpDeptDB database
 * 
 * @author BITS IT Team
 * @version 1.0
 */

// Include required files
require_once 'config/Database.php';
require_once 'classes/Employee.php';
require_once 'classes/Department.php';
require_once 'classes/Project.php';
require_once 'classes/TableViewer.php';
require_once 'functions/helpers.php';

// Start session for messages
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Initialize variables
$message = '';
$messageType = '';

// Check for session messages
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    $messageType = $_SESSION['message_type'];
    unset($_SESSION['message']);
    unset($_SESSION['message_type']);
}

// Handle CRUD operations
$action = isset($_POST['action']) ? $_POST['action'] : (isset($_GET['action']) ? $_GET['action'] : '');

try {
    switch ($action) {
        // Employee Operations
        case 'add_employee':
            $data = array(
                'EMPNO' => $_POST['empno'],
                'ENAME' => $_POST['ename'],
                'JOB' => $_POST['job'],
                'MGR' => !empty($_POST['mgr']) ? $_POST['mgr'] : null,
                'HIREDATE' => $_POST['hiredate'],
                'SAL' => $_POST['sal'],
                'COMM' => !empty($_POST['comm']) ? $_POST['comm'] : null,
                'DEPTNO' => $_POST['deptno']
            );
            
            $errors = validateEmployeeData($data);
            if (empty($errors)) {
                if (Employee::insert($data)) {
                    $_SESSION['message'] = "Employee added successfully!";
                    $_SESSION['message_type'] = "success";
                } else {
                    $_SESSION['message'] = "Error adding employee!";
                    $_SESSION['message_type'] = "danger";
                }
            } else {
                $_SESSION['message'] = implode(", ", $errors);
                $_SESSION['message_type'] = "danger";
            }
            header("Location: index.php");
            exit();
            break;
            
        case 'edit_employee':
            if ($_SERVER['REQUEST_METHOD'] == 'POST') {
                $empno = $_POST['empno'];
                $data = array(
                    'ENAME' => $_POST['ename'],
                    'JOB' => $_POST['job'],
                    'MGR' => !empty($_POST['mgr']) ? $_POST['mgr'] : null,
                    'HIREDATE' => $_POST['hiredate'],
                    'SAL' => $_POST['sal'],
                    'COMM' => !empty($_POST['comm']) ? $_POST['comm'] : null,
                    'DEPTNO' => $_POST['deptno']
                );
                
                if (Employee::update($empno, $data)) {
                    $_SESSION['message'] = "Employee updated successfully!";
                    $_SESSION['message_type'] = "success";
                } else {
                    $_SESSION['message'] = "Error updating employee!";
                    $_SESSION['message_type'] = "danger";
                }
                header("Location: index.php");
                exit();
            }
            break;
            
        case 'delete_employee':
            $empno = $_GET['empno'];
            if (Employee::delete($empno)) {
                $_SESSION['message'] = "Employee deleted successfully!";
                $_SESSION['message_type'] = "success";
            } else {
                $_SESSION['message'] = "Error deleting employee!";
                $_SESSION['message_type'] = "danger";
            }
            header("Location: index.php");
            exit();
            break;
            
        // Department Operations
        case 'add_department':
            $data = array(
                'DEPTNO' => $_POST['deptno'],
                'DNAME' => $_POST['dname'],
                'LOC' => $_POST['loc']
            );
            
            if (Department::insert($data)) {
                $_SESSION['message'] = "Department added successfully!";
                $_SESSION['message_type'] = "success";
            } else {
                $_SESSION['message'] = "Error adding department!";
                $_SESSION['message_type'] = "danger";
            }
            header("Location: index.php");
            exit();
            break;
            
        case 'edit_department':
            if ($_SERVER['REQUEST_METHOD'] == 'POST') {
                $deptno = $_POST['deptno'];
                $data = array(
                    'DNAME' => $_POST['dname'],
                    'LOC' => $_POST['loc']
                );
                
                if (Department::update($deptno, $data)) {
                    $_SESSION['message'] = "Department updated successfully!";
                    $_SESSION['message_type'] = "success";
                } else {
                    $_SESSION['message'] = "Error updating department!";
                    $_SESSION['message_type'] = "danger";
                }
                header("Location: index.php");
                exit();
            }
            break;
            
        case 'delete_department':
            $deptno = $_GET['deptno'];
            if (Department::delete($deptno)) {
                $_SESSION['message'] = "Department deleted successfully!";
                $_SESSION['message_type'] = "success";
            } else {
                $_SESSION['message'] = "Cannot delete department with employees!";
                $_SESSION['message_type'] = "danger";
            }
            header("Location: index.php");
            exit();
            break;
            
        // Search Employee
        case 'search_employee':
            $empno = $_GET['empno'];
            $employeeData = TableViewer::getEmployeeWithDetails($empno);
            break;
    }
} catch (Exception $e) {
    $message = "Error: " . $e->getMessage();
    $messageType = "danger";
}

// Get data for display
$employees = Employee::getAll();
$departments = Department::getAll();

// Get salary grades
$salaryGrades = TableViewer::getSalaryGrades();

// Get selected table data if any
$selectedTable = isset($_GET['table']) ? $_GET['table'] : '';
$tableData = array();

if (!empty($selectedTable)) {
    $tableViewer = new TableViewer($selectedTable);
    $tableData = $tableViewer->getAllRecords();
}

// Get full database view if requested
$fullViewData = array();
if (isset($_GET['view']) && $_GET['view'] == 'full') {
    $fullViewData = TableViewer::getFullDatabaseView();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EmpDeptDB Management System - Lab 10</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            padding: 20px;
            background-color: #f5f5f5;
        }
        .main-container {
            max-width: 1400px;
            margin: 0 auto;
        }
        .card {
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .card-header {
            background-color: #007bff;
            color: white;
            font-weight: bold;
        }
        .card-header.bg-success {
            background-color: #28a745 !important;
        }
        .card-header.bg-info {
            background-color: #17a2b8 !important;
        }
        .table-responsive {
            overflow-x: auto;
        }
        .record-count {
            margin-top: 10px;
            font-style: italic;
            color: #666;
        }
        .nav-tabs .nav-link {
            color: #007bff;
        }
        .nav-tabs .nav-link.active {
            font-weight: bold;
        }
        footer {
            text-align: center;
            margin-top: 30px;
            padding: 20px;
            background-color: #fff;
            border-radius: 5px;
            color: #666;
        }
        .stats-card {
            transition: transform 0.2s;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
        .badge-count {
            font-size: 2rem;
        }
    </style>
</head>
<body>
    <div class="main-container">
        <!-- Header -->
        <div class="text-center mb-4">
            <h1 class="display-4">EmpDeptDB Management System</h1>
            <p class="lead">Lab 10 - Complete CRUD Application with OOP | Database: EmpDeptDB</p>
            <hr>
        </div>
        
        <!-- Display messages -->
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card stats-card bg-primary text-white">
                    <div class="card-body text-center">
                        <h5 class="card-title">Total Employees</h5>
                        <h2 class="badge-count"><?php echo count($employees); ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card bg-success text-white">
                    <div class="card-body text-center">
                        <h5 class="card-title">Departments</h5>
                        <h2 class="badge-count"><?php echo count($departments); ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card bg-info text-white">
                    <div class="card-body text-center">
                        <h5 class="card-title">Salary Grades</h5>
                        <h2 class="badge-count"><?php echo count($salaryGrades); ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card bg-warning text-white">
                    <div class="card-body text-center">
                        <h5 class="card-title">Database Tables</h5>
                        <h2 class="badge-count"><?php 
                            $db = Database::getInstance();
                            echo count($db->getTableNames());
                        ?></h2>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Tabs Navigation -->
        <ul class="nav nav-tabs" id="myTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="dashboard-tab" data-bs-toggle="tab" data-bs-target="#dashboard" type="button" role="tab">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="employees-tab" data-bs-toggle="tab" data-bs-target="#employees" type="button" role="tab">
                    <i class="fas fa-users"></i> Employees
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="departments-tab" data-bs-toggle="tab" data-bs-target="#departments" type="button" role="tab">
                    <i class="fas fa-building"></i> Departments
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="table-viewer-tab" data-bs-toggle="tab" data-bs-target="#table-viewer" type="button" role="tab">
                    <i class="fas fa-database"></i> Table Viewer
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="full-view-tab" data-bs-toggle="tab" data-bs-target="#full-view" type="button" role="tab">
                    <i class="fas fa-table"></i> Full Database View
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="search-tab" data-bs-toggle="tab" data-bs-target="#search" type="button" role="tab">
                    <i class="fas fa-search"></i> Employee Search
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="salary-tab" data-bs-toggle="tab" data-bs-target="#salary" type="button" role="tab">
                    <i class="fas fa-chart-line"></i> Salary Grades
                </button>
            </li>
        </ul>
        
        <div class="tab-content mt-3">
            <!-- Dashboard Tab -->
            <div class="tab-pane fade show active" id="dashboard" role="tabpanel">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-chart-line"></i> System Overview
                    </div>
                    <div class="card-body">
                        <h5>Database Tables in EmpDeptDB:</h5>
                        <div class="row">
                            <?php
                            $tables = $db->getTableNames();
                            foreach ($tables as $table) {
                                echo "<div class='col-md-3 mb-2'>";
                                echo "<span class='badge bg-secondary p-2'><i class='fas fa-table'></i> $table</span>";
                                echo "</div>";
                            }
                            ?>
                        </div>
                        <hr>
                        <h5>Features Available:</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <ul>
                                    <li>✅ View all employees with department information</li>
                                    <li>✅ Add, edit, and delete employees</li>
                                    <li>✅ View and manage departments</li>
                                    <li>✅ Browse any table in the database</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <ul>
                                    <li>✅ View full database with joined tables (EMP + DEPT)</li>
                                    <li>✅ Search employees by ID with complete details</li>
                                    <li>✅ View salary grade information</li>
                                    <li>✅ Handle NULL values gracefully</li>
                                </ul>
                            </div>
                        </div>
                        <div class="alert alert-info mt-3">
                            <strong><i class="fas fa-code"></i> PHP Concepts Demonstrated:</strong> 
                            OOP, Classes, Methods, Properties, Inheritance, Encapsulation, 
                            Singleton Pattern, Functions, Arrays, Loops, Conditionals
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Employees Tab -->
            <div class="tab-pane fade" id="employees" role="tabpanel">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-users"></i> Employee List</span>
                        <button class="btn btn-sm btn-light" onclick="showAddEmployeeForm()">
                            <i class="fas fa-plus"></i> Add Employee
                        </button>
                    </div>
                    <div class="card-body">
                        <?php echo displayTableWithActions($employees, 'emp'); ?>
                    </div>
                </div>
            </div>
            
            <!-- Departments Tab -->
            <div class="tab-pane fade" id="departments" role="tabpanel">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-building"></i> Department List</span>
                        <button class="btn btn-sm btn-light" onclick="showAddDepartmentForm()">
                            <i class="fas fa-plus"></i> Add Department
                        </button>
                    </div>
                    <div class="card-body">
                        <?php echo displayTableWithActions($departments, 'dept'); ?>
                    </div>
                </div>
            </div>
            
            <!-- Table Viewer Tab -->
            <div class="tab-pane fade" id="table-viewer" role="tabpanel">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-database"></i> Table Viewer - Browse Any Table
                    </div>
                    <div class="card-body">
                        <form method="GET" action="index.php" class="mb-3">
                            <div class="row">
                                <div class="col-md-8">
                                    <select name="table" class="form-select" onchange="this.form.submit()">
                                        <option value="">-- Select a Table to View --</option>
                                        <?php
                                        $db = Database::getInstance();
                                        $tables = $db->getTableNames();
                                        foreach ($tables as $table) {
                                            $selected = ($selectedTable == $table) ? 'selected' : '';
                                            echo "<option value='" . htmlspecialchars($table) . "' $selected>" 
                                               . htmlspecialchars($table) . "</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-eye"></i> View Table
                                    </button>
                                </div>
                            </div>
                        </form>
                        
                        <?php if (!empty($selectedTable)): ?>
                            <hr>
                            <h4><i class="fas fa-table"></i> Table: <?php echo htmlspecialchars($selectedTable); ?></h4>
                            <p class="text-muted">Total Records: <?php echo count($tableData); ?></p>
                            <?php echo displayTable($tableData, "Records from " . $selectedTable); ?>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> Please select a table from the dropdown above to view its contents.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Full Database View Tab -->
            <div class="tab-pane fade" id="full-view" role="tabpanel">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-table"></i> Full Database View (EMP LEFT JOIN DEPT)
                    </div>
                    <div class="card-body">
                        <form method="GET" action="index.php" class="mb-3">
                            <input type="hidden" name="view" value="full">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-eye"></i> Show Full Database View
                            </button>
                        </form>
                        
                        <?php if (!empty($fullViewData)): ?>
                            <hr>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> Showing all employees with their department information.
                                NULL values are handled gracefully.
                            </div>
                            <?php echo displayTable($fullViewData, "Complete Employee Details with Department Information"); ?>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> Click the button above to view the complete database with joined tables.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Search Tab -->
            <div class="tab-pane fade" id="search" role="tabpanel">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-search"></i> Employee Search by ID
                    </div>
                    <div class="card-body">
                        <form method="GET" action="index.php" class="mb-3">
                            <input type="hidden" name="action" value="search_employee">
                            <div class="row">
                                <div class="col-md-8">
                                    <input type="number" name="empno" class="form-control form-control-lg" 
                                           placeholder="Enter Employee ID (e.g., 7369, 7499, 7521...)" required>
                                </div>
                                <div class="col-md-4">
                                    <button type="submit" class="btn btn-primary btn-lg w-100">
                                        <i class="fas fa-search"></i> Search Employee
                                    </button>
                                </div>
                            </div>
                        </form>
                        
                        <?php if (isset($employeeData) && $employeeData): ?>
                            <hr>
                            <h4><i class="fas fa-user-circle"></i> Employee Details</h4>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <?php foreach ($employeeData as $key => $value): ?>
                                     <tr>
                                        <th style="width: 200px; background-color: #f8f9fa;">
                                            <?php echo htmlspecialchars($key); ?>
                                        </th>
                                        <td>
                                            <?php 
                                            if ($value === 'NULL') {
                                                echo '<span class="text-muted"><i>NULL</i></span>';
                                            } else {
                                                echo htmlspecialchars($value);
                                            }
                                            ?>
                                        </td>
                                     </tr>
                                    <?php endforeach; ?>
                                </table>
                            </div>
                        <?php elseif (isset($_GET['action']) && $_GET['action'] == 'search_employee'): ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle"></i> Employee not found! Please check the Employee ID and try again.
                            </div>
                        <?php endif; ?>
                        
                        <div class="alert alert-secondary mt-3">
                            <strong><i class="fas fa-info-circle"></i> Available Employee IDs:</strong><br>
                            <?php
                            $empIds = array_column($employees, 'EMPNO');
                            echo implode(', ', array_slice($empIds, 0, 10));
                            if (count($empIds) > 10) echo ' ...';
                            ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Salary Grades Tab -->
            <div class="tab-pane fade" id="salary" role="tabpanel">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-chart-line"></i> Salary Grade Information
                    </div>
                    <div class="card-body">
                        <?php if (!empty($salaryGrades)): ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> Salary grades define the salary ranges for different levels.
                            </div>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead class="table-dark">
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
                                            <td><strong>Grade <?php echo $grade['GRADE']; ?></strong></td>
                                            <td>$<?php echo number_format($grade['LOSAL'], 2); ?></td>
                                            <td>$<?php echo number_format($grade['HISAL'], 2); ?></td>
                                            <td>
                                                <div class="progress">
                                                    <div class="progress-bar bg-success" 
                                                         style="width: <?php echo (($grade['HISAL'] - $grade['LOSAL']) / 100); ?>%">
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning">No salary grade information found.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <footer>
            <p><i class="fas fa-database"></i> EmpDeptDB Management System | Lab 10 - PHP Training | Developed by BITS IT Team</p>
            <p class="text-muted small">Database contains: EMP, DEPT, PROJECT, PROJASSIGN, SALGRADE, BONUS tables</p>
        </footer>
    </div>
    
    <!-- Add Employee Modal -->
    <div class="modal fade" id="addEmployeeModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-user-plus"></i> Add New Employee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="index.php">
                    <input type="hidden" name="action" value="add_employee">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Employee ID *</label>
                                <input type="number" name="empno" class="form-control" required 
                                       placeholder="e.g., 9999">
                                <small class="text-muted">Unique employee number</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Employee Name *</label>
                                <input type="text" name="ename" class="form-control" required 
                                       placeholder="e.g., JOHN DOE">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Job Title</label>
                                <select name="job" class="form-select">
                                    <?php echo getJobOptions(); ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Manager ID</label>
                                <input type="number" name="mgr" class="form-control" 
                                       placeholder="Enter existing employee ID">
                                <small class="text-muted">Manager's employee number</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Hire Date *</label>
                                <input type="date" name="hiredate" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Salary *</label>
                                <input type="number" name="sal" class="form-control" step="0.01" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Commission</label>
                                <input type="number" name="comm" class="form-control" step="0.01">
                                <small class="text-muted">For salespeople only</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Department *</label>
                                <select name="deptno" class="form-select" required>
                                    <option value="">Select Department</option>
                                    <?php echo getDepartmentOptions(); ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Employee</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Add Department Modal -->
    <div class="modal fade" id="addDepartmentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="fas fa-building"></i> Add New Department</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="index.php">
                    <input type="hidden" name="action" value="add_department">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Department ID *</label>
                            <input type="number" name="deptno" class="form-control" required>
                            <small class="text-muted">Unique department number</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Department Name *</label>
                            <input type="text" name="dname" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Location</label>
                            <input type="text" name="loc" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Add Department</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Employee Modal -->
    <div class="modal fade" id="editEmployeeModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title"><i class="fas fa-user-edit"></i> Edit Employee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="index.php" id="editEmployeeForm">
                    <input type="hidden" name="action" value="edit_employee">
                    <input type="hidden" name="empno" id="edit_empno">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Employee Name *</label>
                                <input type="text" name="ename" id="edit_ename" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Job</label>
                                <select name="job" id="edit_job" class="form-select">
                                    <?php echo getJobOptions(); ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Manager ID</label>
                                <input type="number" name="mgr" id="edit_mgr" class="form-control">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Hire Date *</label>
                                <input type="date" name="hiredate" id="edit_hiredate" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Salary</label>
                                <input type="number" name="sal" id="edit_sal" class="form-control" step="0.01">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Commission</label>
                                <input type="number" name="comm" id="edit_comm" class="form-control" step="0.01">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Department *</label>
                                <select name="deptno" id="edit_deptno" class="form-select" required>
                                    <?php echo getDepartmentOptions(); ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">Update Employee</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Department Modal -->
    <div class="modal fade" id="editDepartmentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-edit"></i> Edit Department</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="index.php" id="editDepartmentForm">
                    <input type="hidden" name="action" value="edit_department">
                    <input type="hidden" name="deptno" id="edit_deptno_dept">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Department Name *</label>
                            <input type="text" name="dname" id="edit_dname" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Location</label>
                            <input type="text" name="loc" id="edit_loc" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-info">Update Department</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Employee data for editing
        let employeesData = <?php echo json_encode($employees); ?>;
        let departmentsData = <?php echo json_encode($departments); ?>;
        
        // Show Add Employee Form
        function showAddEmployeeForm() {
            new bootstrap.Modal(document.getElementById('addEmployeeModal')).show();
        }
        
        // Show Add Department Form
        function showAddDepartmentForm() {
            new bootstrap.Modal(document.getElementById('addDepartmentModal')).show();
        }
        
        // Edit Employee
        function editRecord(type, id) {
            if (type === 'emp') {
                // Find employee by ID
                let employee = employeesData.find(e => e.EMPNO == id);
                if (employee) {
                    document.getElementById('edit_empno').value = employee.EMPNO;
                    document.getElementById('edit_ename').value = employee.ENAME;
                    document.getElementById('edit_job').value = employee.JOB || '';
                    document.getElementById('edit_mgr').value = employee.MGR || '';
                    
                    // Format date for input
                    if (employee.HIREDATE) {
                        let date = new Date(employee.HIREDATE);
                        if (!isNaN(date.getTime())) {
                            let formattedDate = date.toISOString().split('T')[0];
                            document.getElementById('edit_hiredate').value = formattedDate;
                        }
                    }
                    
                    document.getElementById('edit_sal').value = employee.SAL || '';
                    document.getElementById('edit_comm').value = employee.COMM === null ? '' : employee.COMM;
                    document.getElementById('edit_deptno').value = employee.DEPTNO || '';
                    
                    new bootstrap.Modal(document.getElementById('editEmployeeModal')).show();
                }
            } else if (type === 'dept') {
                // Find department by ID
                let department = departmentsData.find(d => d.DEPTNO == id);
                if (department) {
                    document.getElementById('edit_deptno_dept').value = department.DEPTNO;
                    document.getElementById('edit_dname').value = department.DNAME;
                    document.getElementById('edit_loc').value = department.LOC || '';
                    
                    new bootstrap.Modal(document.getElementById('editDepartmentModal')).show();
                }
            }
        }
        
        // Delete Record
        function deleteRecord(type, id) {
            if (confirm('Are you sure you want to delete this record? This action cannot be undone.')) {
                if (type === 'emp') {
                    window.location.href = 'index.php?action=delete_employee&empno=' + id;
                } else if (type === 'dept') {
                    window.location.href = 'index.php?action=delete_department&deptno=' + id;
                }
            }
        }
    </script>
</body>
</html>