<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');
require_once '../config.php';

$response_data = [];
$cp_recibido_get = $_GET['cp'] ?? null; 

$cp_usado_en_script = isset($_GET['cp']) ? (int)$_GET['cp'] : null;


$response_data['debug_cp_recibido_get'] = $cp_recibido_get;
$response_data['debug_cp_usado_en_script'] = $cp_usado_en_script;

if (!$conn instanceof PDO) {
    http_response_code(500);
    $response_data['error'] = 'Error crítico: No se pudo establecer la conexión a la base de datos desde config.php.';
    echo json_encode($response_data);
    exit;
}

if ($cp_usado_en_script === null || !is_int($cp_usado_en_script) || $cp_usado_en_script <= 0) {
    $error_message = 'Código Postal no proporcionado o inválido (verificado en API).';
    if ($cp_usado_en_script === null && !isset($_GET['cp'])) {
        $error_message = 'Código Postal no proporcionado (verificado en API).';
    } else if (isset($_GET['cp']) && !ctype_digit(trim($_GET['cp']))) {
        $error_message = 'Código Postal contiene caracteres no numéricos (verificado en API).';
    } else if (isset($_GET['cp']) && strlen(trim($_GET['cp'])) !== 5) { 
        $error_message = 'Código Postal debe tener 5 dígitos (verificado en API).';
    }
    $response_data['error'] = $error_message;
    echo json_encode($response_data);
    exit;
}

try {
    $stmt = $conn->prepare("SELECT * FROM buscarCP(:cp_param)");
    $stmt->bindParam(':cp_param', $cp_usado_en_script, PDO::PARAM_INT);
    $stmt->execute();
    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $response_data['debug_sql_ejecutado_con_cp'] = $cp_usado_en_script;

    if (empty($resultados)) {
        $response_data['info'] = 'No se encontraron resultados para el CP proporcionado.';
        $response_data['data'] = [];
    } else {
        $response_data['data'] = $resultados;
    }

} catch (PDOException $e) {
    http_response_code(500);
    $response_data['error'] = 'Error al consultar la base de datos.';
    $response_data['details'] = $e->getMessage();
} catch (Exception $e) {
    http_response_code(500);
    $response_data['error'] = 'Ocurrió un error general en la API.';
    $response_data['details'] = $e->getMessage();
}

echo json_encode($response_data);
exit;
?>