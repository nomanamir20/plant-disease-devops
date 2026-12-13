<?php
// Database configuration
$host     = '127.0.0.1';
$username = 'root';
$password = '';
$database = 'plant_db';

// Create connection with port
$conn = mysqli_connect($host, $username, $password, $database, $port =3306);

// Check connection
if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}

// Set charset
mysqli_set_charset($conn, 'utf8');
?>