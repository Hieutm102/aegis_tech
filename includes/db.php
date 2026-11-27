<?php
$host = "localhost";
$username = "root";
$password = "";
$database = "aegis_tech";

try {
    $conn = new mysqli($host, $username, $password, $database);
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    die("Database connection failed. Please check your database settings.");
}
?>