<?php
session_start();

// Clear all session variables
$_SESSION = array();

// Delete the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-3600, '/');
}

// Destroy the session
session_destroy();

// Construct base URL preserving scheme and normalizing Windows path separators
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$baseURL = $scheme . "://" . $_SERVER['HTTP_HOST'];

// Add any subdirectory if your site is in one
$subDir = str_replace('\\', '/', dirname(dirname($_SERVER['PHP_SELF'])));
if ($subDir !== '/' && $subDir !== '.') {
    $baseURL .= rtrim($subDir, '/');
}

// Redirect to the home page
header("Location: $baseURL/index.html");
exit;
?>