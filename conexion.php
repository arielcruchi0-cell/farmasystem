<?php
// No mostrar errores en producción — nunca exponer detalles al navegador
error_reporting(0);
ini_set('display_errors', '0');

define('DB_HOST', 'sql210.infinityfree.com');
define('DB_USER', 'if0_42168612');
define('DB_PASS', 'enuK8Q2qUH5Kcin');
define('DB_NAME', 'if0_42168612_farmacia');
define('DB_PORT', 3306);

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

if ($conn->connect_error) {
    // Loguear internamente, nunca mostrar el mensaje real al usuario
    error_log('DB connect error: ' . $conn->connect_error);
    die('No se pudo conectar a la base de datos. Intente más tarde.');
}

$conn->set_charset('utf8mb4');
?>