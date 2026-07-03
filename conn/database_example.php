<?php
define('HOST', 'localhost');
define('DATABASE', 'p04_kruiden');
define('USER', 'root');
define('PASSWORD', '');
define('PORT', 3306);

$dbconn = null;

try {
    $dsn = 'mysql:host=' . HOST . ';port=' . PORT . ';dbname=' . DATABASE . ';charset=utf8mb4';
    $dbconn = new PDO($dsn, USER, PASSWORD);
    $dbconn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $dbconn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('DB connection error: ' . $e->getMessage());
    $dbconn = null;
}
