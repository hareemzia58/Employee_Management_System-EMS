<?php

$serverName = "LAPTOP-OGK91IGE\\SQLEXPRESS"; //Change the server name to your server name
$connectionOptions = array(
    "Database" => "EmpDeptDB",
    "Uid" => "",
    "PWD" => "",
    "TrustServerCertificate" => true
);

// Connect
$conn = sqlsrv_connect($serverName, $connectionOptions);

if ($conn === false) {
    die(print_r(sqlsrv_errors(), true));
}

echo "Connected successfully!";

$sql = "SELECT * FROM emp";
$stmt = sqlsrv_query($conn, $sql);
if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
}

sqlsrv_close($conn);

?>
