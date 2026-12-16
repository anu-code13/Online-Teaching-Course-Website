<?php
$host = 'localhost';
$dbname = 'learn_it';
$username = 'root'; // Default XAMPP username
$password = ''; // Default XAMPP password is empty

$conn = new mysqli($host, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>