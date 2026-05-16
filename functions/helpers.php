<?php
/**
 * Helper Functions
 * Reusable functions for common operations
 * 
 * @author BITS IT Team
 * @version 1.0
 */

/**
 * Display table data in HTML format
 * 
 * @param array $data Array of data rows
 * @param string $title Table title
 * @return string HTML table
 */
function displayTable($data, $title = "Data") {
    if (empty($data)) {
        return "<div class='alert alert-warning'>No data found.</div>";
    }
    
    $html = "<div class='table-responsive'>";
    $html .= "<h3>" . htmlspecialchars($title) . "</h3>";
    $html .= "<table class='table table-bordered table-striped'>";
    
    // Table header
    $html .= "<thead><tr>";
    $firstRow = $data[0];
    foreach ($firstRow as $column => $value) {
        $html .= "<th>" . htmlspecialchars($column) . "</th>";
    }
    $html .= "</tr></thead>";
    
    // Table body
    $html .= "<tbody>";
    foreach ($data as $row) {
        $html .= "<tr>";
        foreach ($row as $value) {
            $displayValue = ($value === null || $value === '') ? 'NULL' : htmlspecialchars($value);
            $html .= "<td>" . $displayValue . "</td>";
        }
        $html .= "</tr>";
    }
    $html .= "</tbody>";
    
    $html .= "</table>";
    $html .= "<div class='record-count'>Total Records: " . count($data) . "</div>";
    $html .= "</div>";
    
    return $html;
}

/**
 * Display table data with edit/delete actions
 * 
 * @param array $data Array of data rows
 * @param string $tableType Type of table ('emp' or 'dept')
 * @return string HTML table with actions
 */
function displayTableWithActions($data, $tableType) {
    if (empty($data)) {
        return "<div class='alert alert-warning'>No data found.</div>";
    }
    
    $html = "<div class='table-responsive'>";
    $html .= "<table class='table table-bordered table-striped'>";
    
    // Table header
    $html .= "<thead><tr>";
    $firstRow = $data[0];
    foreach ($firstRow as $column => $value) {
        $html .= "<th>" . htmlspecialchars($column) . "</th>";
    }
    $html .= "<th>Actions</th>";
    $html .= "</tr></thead>";
    
    // Table body
    $html .= "<tbody>";
    foreach ($data as $row) {
        $html .= "<tr>";
        $id = null;
        foreach ($row as $column => $value) {
            if ($column === 'EMPNO' || $column === 'DEPTNO') {
                $id = $value;
            }
            $displayValue = ($value === null || $value === '') ? 'NULL' : htmlspecialchars($value);
            $html .= "<td>" . $displayValue . "</td>";
        }
        
        // Action buttons
        $html .= "<td>";
        $html .= "<button class='btn btn-sm btn-warning' onclick='editRecord(\"" . $tableType . "\", \"" . $id . "\")'>Edit</button> ";
        $html .= "<button class='btn btn-sm btn-danger' onclick='deleteRecord(\"" . $tableType . "\", \"" . $id . "\")'>Delete</button>";
        $html .= "</td>";
        
        $html .= "</tr>";
    }
    $html .= "</tbody>";
    
    $html .= "</table>";
    $html .= "</div>";
    
    return $html;
}

/**
 * Generate department dropdown options
 * 
 * @param int $selected Selected department ID
 * @return string HTML options
 */
function getDepartmentOptions($selected = null) {
    $departments = Department::getAll();
    $html = "";
    
    foreach ($departments as $dept) {
        $selectedAttr = ($selected == $dept['DEPTNO']) ? "selected" : "";
        $html .= "<option value='" . $dept['DEPTNO'] . "' $selectedAttr>" 
               . htmlspecialchars($dept['DEPTNO'] . " - " . $dept['DNAME']) 
               . "</option>";
    }
    
    return $html;
}

/**
 * Generate job options dropdown
 * 
 * @param string $selected Selected job
 * @return string HTML options
 */
function getJobOptions($selected = null) {
    $jobs = array('CLERK', 'SALESMAN', 'MANAGER', 'ANALYST', 'PRESIDENT');
    $html = "";
    
    foreach ($jobs as $job) {
        $selectedAttr = ($selected == $job) ? "selected" : "";
        $html .= "<option value='" . $job . "' $selectedAttr>" . $job . "</option>";
    }
    
    return $html;
}

/**
 * Display success message
 * 
 * @param string $message Message to display
 * @return string HTML alert
 */
function showSuccess($message) {
    return "<div class='alert alert-success alert-dismissible fade show' role='alert'>
                " . htmlspecialchars($message) . "
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
            </div>";
}

/**
 * Display error message
 * 
 * @param string $message Message to display
 * @return string HTML alert
 */
function showError($message) {
    return "<div class='alert alert-danger alert-dismissible fade show' role='alert'>
                " . htmlspecialchars($message) . "
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
            </div>";
}

/**
 * Sanitize input data
 * 
 * @param mixed $data Input data
 * @return mixed Sanitized data
 */
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(trim($data));
}

/**
 * Validate employee data before insert/update
 * 
 * @param array $data Employee data
 * @return array Validation errors
 */
function validateEmployeeData($data) {
    $errors = array();
    
    if (empty($data['ENAME'])) {
        $errors[] = "Employee name is required";
    }
    
    if (empty($data['EMPNO'])) {
        $errors[] = "Employee number is required";
    }
    
    if (isset($data['SAL']) && $data['SAL'] < 0) {
        $errors[] = "Salary cannot be negative";
    }
    
    return $errors;
}
?>