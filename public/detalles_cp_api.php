<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

require_once '../config.php'; 

$response_data = []; 

if (!$conn instanceof PDO) {
    http_response_code(500); 
    $response_data['error'] = 'Error crítico: No se pudo establecer la conexión a la base de datos desde config.php.';
    echo json_encode($response_data);
    exit;
}

$idCP = isset($_GET['idCP']) ? (int)$_GET['idCP'] : null;

if (!$idCP) {
    http_response_code(400); 
    $response_data['error'] = 'El parámetro idCP (ID de Código Postal) no fue proporcionado.';
    echo json_encode($response_data);
    exit;
}

try {
    $stmt = $conn->prepare("SELECT dbo.f_detalleCP(:idCP_param) AS DetalleCPString");
    $stmt->bindParam(':idCP_param', $idCP, PDO::PARAM_INT);
    $stmt->execute();

    $detalleString = $stmt->fetchColumn();

    if ($detalleString === false || $detalleString === null) {
        http_response_code(404); 
        $response_data['error'] = 'No se encontró detalle para el idCP proporcionado, o la función no devolvió un valor.';
        $response_data['idCP_consultado'] = $idCP;
    } else {
        $response_data['detalleCP'] = $detalleString; 
        $response_data['idCP_consultado'] = $idCP;
    }

} catch (PDOException $e) {
    http_response_code(500); 
    $response_data['error'] = 'Error al consultar la base de datos para obtener el detalle del CP.';
    $response_data['details'] = $e->getMessage(); 
} catch (Exception $e) { 
    http_response_code(500);
    $response_data['error'] = 'Ocurrió un error general en la API de detalle de CP.';
    $response_data['details'] = $e->getMessage(); 
}

echo json_encode($response_data);
exit;
?>