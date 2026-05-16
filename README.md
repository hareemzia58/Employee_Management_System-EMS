# Employee Management System - EMS

[![PHP Version](https://img.shields.io/badge/PHP-7.4%2B-blue.svg)](https://php.net)
[![SQL Server](https://img.shields.io/badge/SQL%20Server-2012%2B-red.svg)](https://www.microsoft.com/sql-server)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.1-purple.svg)](https://getbootstrap.com)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

A comprehensive **database-driven employee and department management system** built with PHP, SQL Server, and modern web technologies. This system manages employees, departments, projects, salary grades, and complete CRUD operations through an intuitive tab-based interface.

---

## 📋 Overview

The **Employee Department Management System** is a full-featured web application designed for Lab 10 of the PHP Training course. It demonstrates Object-Oriented Programming principles and provides complete CRUD (Create, Read, Update, Delete) functionality for managing organizational data.

### Key Capabilities

| Feature | Description |
|---------|-------------|
| **Employees** | View, add, edit, and delete employee records |
| **Departments** | Manage department information with location tracking |
| **Projects** | Track project assignments and manager information |
| **Salary Grades** | View salary band structures |
| **Table Viewer** | Browse any database table dynamically |
| **Full Database View** | Joined view of employees with department information |

---

## Features

### 1. Table Viewer
- Dropdown menu listing all database tables
- Select any table to view its complete records
- Structured, formatted table display with NULL handling
- Automatic column detection and responsive layout

### 2. Full Database View with Joins
- One-click button to display entire database
- LEFT JOIN between EMP and DEPT tables
- Graceful handling of NULL values (displays "NULL" text)
- Shows employee details with department names and locations

### 3. Employee Search by ID
- Search employees using their Employee ID
- Displays complete employee information including:
  - Personal details (name, job, salary, commission)
  - Department name and location
  - Manager name (resolves manager ID to name)

### 4. Complete CRUD Operations

| Operation | Employees | Departments |
|-----------|-----------|-------------|
| **Create** | Add new employee with all fields | Add new department with location |
| **Read** | View all employees in formatted table | View all departments |
| **Update** | Edit existing employee information | Modify department details |
| **Delete** | Remove employees with confirmation | Delete departments (checks for existing employees first) |

### 5. Salary Grades Viewer
- Display salary grade information from SALGRADE table
- Visual progress bars for salary ranges
- Shows grade level with minimum and maximum salary bands

### 6. Tab Persistence
- Active tab preserved across all operations
- URL parameter `?tab=` keeps your place
- Returns to the same tab after:
  - Adding/editing/deleting records
  - Searching for employees
  - Viewing tables
  - Any form submission

---

## 🛠️ Technology Stack

| Component | Technology |
|-----------|------------|
| **Backend** | PHP 7.4+ |
| **Database** | Microsoft SQL Server 2012+ |
| **Frontend** | HTML5, CSS3, JavaScript |
| **UI Framework** | Bootstrap 5 |
| **Server** | Apache / XAMPP |
| **Authentication** | PHP Sessions |

---

## Installation Guide

### Prerequisites

| Requirement | Version |
|-------------|---------|
| Web Server | Apache / XAMPP |
| PHP | 7.4 or higher |
| SQL Server | 2012 or higher (including Express) |
| SQLSRV PHP Extension | Enabled |
| Browser | Chrome, Firefox, Edge, or Safari |

### Step-by-Step Installation

### Step-by-Step Installation

#### 1. Clone the Repository
```bash
git clone https://github.com/hareemzia58/Employee_management_system-EMS.git
cd Employee_management_system-EMS
```
#### 2. Configure Database Connection
Edit `php/db_connect.php`:

```php
<?php
$serverName = "YOUR_SERVER_NAME\SQLEXPRESS";  // Your SQL Server instance (server name)
$options = [
    "Database" => "IvorPaineHospital",
    "Uid"      => "your_username",     // Leave empty for Windows Auth
    "PWD"      => "your_password",     // Leave empty for Windows Auth
    "TrustServerCertificate" => true
];
?>
```
#### 3. Create and Populate Database
Run the SQL scripts in order using SQL Server Management Studio (SSMS):

```sql
-- To create tables and insert sample data, run:
EmpDeptDB.sql
```
#### 4. Configure Web Server using XAMPP

Place project folder in C:\xampp\htdocs\

Access via: http://localhost/Employee_management_system-EMS/php/index.php

#### 5. Enable PHP SQLSRV Extension
In your php.ini file, uncomment or add:

```ini
extension=php_sqlsrv_74_ts_x64.dll
extension=php_pdo_sqlsrv_74_ts_x64.dll
```
Note: The exact filename depends on your PHP version. Restart your web server after changes.
