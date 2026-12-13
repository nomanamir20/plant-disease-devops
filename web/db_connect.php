<?php
$host     = getenv('DB_HOST') ?: 'db';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASSWORD') ?: '';
$database = getenv('DB_NAME') ?: 'plant_db';
$port     = (int)(getenv('DB_PORT') ?: 3306);

$conn = mysqli_connect($host, $username, $password, $database, $port);
if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}
mysqli_set_charset($conn, 'utf8');
?>