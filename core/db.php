<?php
// Connect to the database
$host   = 'localhost';
$dbname = 'cems_db';
$username = 'root';
$password = '';

// creating a new database connectoin object
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); //if fails throw an exception
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC); //if fails throw an exception
} catch (PDOException $e) { //catch error here is the connection fails
    die("Database Connection Failed: " . $e->getMessage());
}
?>
