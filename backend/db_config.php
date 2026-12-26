<?php

date_default_timezone_set('Asia/Kolkata');

define('PRODUCTION_DB_HOST', 'sql312.infinityfree.com');
define('PRODUCTION_DB_NAME', 'if0_40095387_booking_system');
define('PRODUCTION_DB_USER', 'if0_40095387');             
define('PRODUCTION_DB_PASS', 'jHvzIB4FcN7Y');  

// Determine if we are running in local environment (XAMPP / local CLI)
$isLocal = false;
if (isset($_SERVER['HTTP_HOST'])) {
    $hostName = $_SERVER['HTTP_HOST'];
    if (
        strpos($hostName, 'localhost') !== false ||
        strpos($hostName, '127.0.0.1') !== false ||
        strpos($hostName, '[::1]') !== false
    ) {
        $isLocal = true;
    }
} elseif (php_sapi_name() === 'cli') {
    $isLocal = true;
}

if ($isLocal) {
    // Local development credentials (XAMPP)
    $host = 'localhost';
    $dbname = 'booking_system';
    $user = 'root';
    $pass = ''; // Default XAMPP MySQL password is empty
} else {
    // Production database credentials
    $host = PRODUCTION_DB_HOST;
    $dbname = PRODUCTION_DB_NAME;
    $user = PRODUCTION_DB_USER;
    $pass = PRODUCTION_DB_PASS;
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass);
    // Set PDO attributes for error handling
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Set character set to UTF-8
    $pdo->exec("set names utf8");
} catch (PDOException $e) {
    // Graceful error handling for failed connection
    header('Content-Type: application/json');
    die(json_encode([
        'status' => 'error',
        'message' => 'Database connection error. Please try again later.'
    ]));
}
?>