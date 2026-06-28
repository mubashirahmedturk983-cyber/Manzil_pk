<?php
// Azure Database Connections
$host     = "sql206.infinityfree.com"; 
$username = "if0_42286199";                     
$password = "Mub123456"; // Change to your actual database password
$database = "manzil_pk";                   
$port     = 3306;

$conn = mysqli_init();
mysqli_ssl_set($conn, NULL, NULL, NULL, NULL, NULL);

$success = mysqli_real_connect(
    $conn, 
    $host, 
    $username, 
    $password, 
    $database, 
    $port, 
    NULL, 
    MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT
);

if (!$success) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Intercepts any file trying to connect manually to localhost and passes the Azure connection instead
if (!function_exists('mysqli_connect')) {
    function mysqli_connect($h=null, $u=null, $p=null, $d=null, $port=null, $sock=null) {
        global $conn;
        return $conn;
    }
}