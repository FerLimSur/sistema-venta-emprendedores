<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "villa_esperanza_emprende";

// Crear conexión
$conn = new mysqli($servername, $username, $password);

// Verificar conexión
if ($conn->connect_error) {
  die("Conexión fallida: " . $conn->connect_error);
}

// Crear base de datos si no existe
$sql = "CREATE DATABASE IF NOT EXISTS $dbname CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
if ($conn->query($sql) !== TRUE) {
  echo "Error al crear la base de datos: " . $conn->error;
}

// Seleccionar la base de datos
$conn->select_db($dbname);

// Establecer el charset a utf8mb4 para soportar caracteres especiales
$conn->set_charset("utf8mb4");

// Leer y ejecutar el schema.sql para crear tablas y datos de ejemplo
// Se usa una variable de sesión para asegurar que solo se ejecute una vez
session_start();
if (!isset($_SESSION['db_initialized'])) {
    $sql_file = __DIR__ . '/schema.sql';
    if (file_exists($sql_file)) {
        $sql_schema = file_get_contents($sql_file);
        if ($conn->multi_query($sql_schema)) {
            // Vaciar los resultados de multi_query
            while ($conn->next_result()) {
                if ($result = $conn->store_result()) {
                    $result->free();
                }
            }
            $_SESSION['db_initialized'] = true;
        }
    }
}

?>
