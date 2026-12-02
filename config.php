<?php


function loadEnv($path = __DIR__ . '/.env') { 
    if (!file_exists($path)) {
        error_log("Archivo .env no encontrado en: " . $path);
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#') || strpos($line, '=') === false) {
            continue;
        }
        list($key, $value) = explode('=', $line, 2);
        if (!isset($_ENV) || !is_array($_ENV)) { // Asegurar que $_ENV es un array
            $_ENV = [];
        }
        $_ENV[trim($key)] = trim($value);
    }
}


loadEnv(__DIR__ . '/.env');


$conn = null; 

try {
    $db_host = $_ENV['DB_HOST'] ?? null;
    $db_port = $_ENV['DB_PORT'] ?? null;
    $db_name = $_ENV['DB_NAME'] ?? null;
    $db_user = $_ENV['DB_USER'] ?? null;
    $db_pass = $_ENV['DB_PASS'] ?? null;

    if (empty($db_host) || empty($db_name) || empty($db_user) ) {
        throw new Exception("Variables de configuración de base de datos (DB_HOST, DB_NAME, DB_USER) están faltantes o vacías en el archivo .env o no se cargaron correctamente.");
    }

    $dsn = "sqlsrv:Server=" . $db_host;
    if (!empty($db_port)) {
        $dsn .= "," . $db_port;
    }
    $dsn .= ";Database=" . $db_name . ";TrustServerCertificate=yes";

    $conn = new PDO(
        $dsn,
        $db_user,
        $db_pass
    );
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    error_log("PDOException en config.php: " . $e->getMessage()); 
    $conn = null; 
} catch (Exception $e) { 
    error_log("Exception en config.php: " . $e->getMessage()); 
    $conn = null; 
}

?>