<?php
require_once 'db_connect.php';

if ($conn) {
    echo "Database connected successfully!<br>";
    
    // Test table exists
    $result = mysqli_query($conn, "SHOW TABLES LIKE 'predictions'");
    if (mysqli_num_rows($result) > 0) {
        echo "predictions table exists!<br>";
    } else {
        echo "predictions table NOT found!<br>";
    }
    
    mysqli_close($conn);
} else {
    echo "Connection failed!";
}
?>