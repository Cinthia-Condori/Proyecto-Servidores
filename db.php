<?php
$host = 'localhost';
$port = 3306;
$dbname = 'hotel_db';
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error de conexión a la base de datos: " . $e->getMessage() . "<br>Verifica que MySQL esté corriendo en XAMPP y que la base de datos 'hotel_db' exista.");
}

session_start();
?>
