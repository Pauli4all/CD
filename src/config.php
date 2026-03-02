<?php
function getDBConnection() {
    $host = "db";          // 🔥 VERY IMPORTANT
    $user = "root";
    $pass = "root";
    $db   = "projects_work";

    $conn = new mysqli($host, $user, $pass, $db);

    if ($conn->connect_error) {
        die("Database connection failed: " . $conn->connect_error);
    }

    return $conn;
}
