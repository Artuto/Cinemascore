<?php

// Datos de la conexion
$host       = 'localhost';
$puerto     = '3306';
$dbname     = 'CinemaScore';
$user       = 'root';
$password   = '';

try {
    $dsn = "mysql:host=$host;port=$puerto;dbname=$dbname;charset=utf8";

    $pdo = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE               => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE    => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES      => false,
    ]);
} catch (PDOException $e) {
    die('Error de conexión: ' . $e->getMessage());
}
