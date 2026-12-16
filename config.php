<?php
// Session security settings - MUST be before session_start()
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);

// Enable this only if you’re running HTTPS, otherwise comment it out
// ini_set('session.cookie_secure', 1);

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "learn_it";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
