<?php
session_start();
include_once '../config.php'; 

$usuarioEnSesion = $_SESSION['usuario'] ?? null;
$idEmpleadoSesion = $_SESSION['id_Empleado'] ?? null; 
$idUsuarioParaAuditoria = $_SESSION['id_Usuario'] ?? null;

$redirectToLogin = false;

if ($usuarioEnSesion === null) {
    error_log("PHP_AUTH_FAIL (empleados.php): \$_SESSION['usuario'] no está establecido.");
    $redirectToLogin = true;
} elseif ($idEmpleadoSesion === null) {
    error_log("PHP_AUTH_FAIL (empleados.php): \$_SESSION['id_Empleado'] (para contexto) no está establecido. Usuario en sesión: " . ($usuarioEnSesion ?? 'N/A'));
    $redirectToLogin = true;
} elseif (!is_numeric($idEmpleadoSesion) || (int)$idEmpleadoSesion <= 0) {
    error_log("PHP_AUTH_FAIL (empleados.php): \$_SESSION['id_Empleado'] no es un entero positivo válido. Usuario: " . ($usuarioEnSesion ?? 'N/A') . ", id_empleado_valor: " . var_export($idEmpleadoSesion, true));
    $redirectToLogin = true;
} elseif ($idUsuarioParaAuditoria === null) {
    error_log("PHP_AUTH_FAIL (empleados.php): \$_SESSION['id_Usuario'] (para auditoría) no está establecido. Usuario en sesión: " . ($usuarioEnSesion ?? 'N/A'));
    $redirectToLogin = true;
} elseif (!is_numeric($idUsuarioParaAuditoria) || (int)$idUsuarioParaAuditoria <= 0) {
    error_log("PHP_AUTH_FAIL (empleados.php): \$_SESSION['id_Usuario'] (para auditoría) no es un entero positivo válido. Usuario: " . ($usuarioEnSesion ?? 'N/A') . ", id_usuario_valor: " . var_export($idUsuarioParaAuditoria, true));
    $redirectToLogin = true;
}


if ($redirectToLogin) {
    $_SESSION['mensaje_login_error'] = "Acceso denegado. Su sesión es inválida o ha expirado. Por favor, inicie sesión.";
    header('Location: pagina_login.php'); 
    exit();
}

$nombreUsuario = htmlspecialchars($usuarioEnSesion);
$rolUsuario = htmlspecialchars($_SESSION['rol'] ?? 'Rol no definido');
$idEmpleadoLogueadoParaAuditoria = (int)$idUsuarioParaAuditoria; 
$imagenUsuario = $_SESSION['ruta_imagen_usuario'] ?? '../public/images/default-avatar.png';
$logoEmpresaSmall = $_SESSION['ruta_logo_small'] ?? '../public/images/logo.png';
$logoEmpresaText = "Roses Market";

if ($rolUsuario === 'Cajero') {
    $_SESSION['mensaje'] = "Acceso denegado. No tiene permiso para acceder a esta sección.";
    
    header('Location: acces-denied.html'); 
    exit();
}

$empleados = [];
$listaPersonas = [];
$paginaTitulo = "Gestión de Empleados";
$breadcrumbActual = "Empleados";
$currentPage = basename($_SERVER['PHP_SELF']);
$mensaje_exito = $_SESSION['mensaje_exito'] ?? '';
$mensaje_error = $_SESSION['mensaje_error'] ?? '';
$mensaje_error_db = '';
$form_data_error = $_SESSION['form_data_error'] ?? [];

unset($_SESSION['mensaje_exito'], $_SESSION['mensaje_error'], $_SESSION['form_data_error']);

if (!isset($conn) || !$conn) {
    if (empty($mensaje_error_db) && empty($mensaje_error)) {
        $mensaje_error_db = "Error crítico: No se pudo establecer la conexión con la base de datos. Contacte al administrador.";
    }
}

$terminoBusqueda = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';
$e_catch_export = null;
$e_catch_main = null;

if (isset($conn) && $conn && isset($_GET['export'])) {
    $export_type = $_GET['export'];
    $export_search = $_GET['current_search'] ?? '';

    $sqlExport = "SELECT e.idEmpleado, p.Nombres, p.Paterno, p.Materno, p.RFC, p.Telefono, p.Email,
                         e.FechaContratacion, e.Sueldo, e.Estado AS EstadoEmpleado, e.PorcentajeDescuento
                  FROM Empleados e
                  JOIN Personas p ON e.idPersona = p.idPersona";
    $paramsExport = [];
    if (!empty($export_search)) {
        $likeExportSearch = '%' . $export_search . '%';
        $sqlExport .= " WHERE (p.Nombres LIKE :search_nombres OR 
                               p.Paterno LIKE :search_paterno OR 
                               p.Materno LIKE :search_materno OR
                               p.RFC LIKE :search_rfc OR
                               e.Estado LIKE :search_estado)";
        $paramsExport[':search_nombres'] = $likeExportSearch;
        $paramsExport[':search_paterno'] = $likeExportSearch;
        $paramsExport[':search_materno'] = $likeExportSearch;
        $paramsExport[':search_rfc'] = $likeExportSearch;
        $paramsExport[':search_estado'] = $likeExportSearch;
    }
    $sqlExport .= " ORDER BY p.Paterno ASC, p.Materno ASC, p.Nombres ASC";
    
    try {
        $stmtExport = $conn->prepare($sqlExport);
        $stmtExport->execute($paramsExport);
        $empleados_export = $stmtExport->fetchAll(PDO::FETCH_ASSOC);

        if ($export_type === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=empleados_' . date('Y-m-d_His') . '.csv');
            $output = fopen('php://output', 'w');
            fputs($output, "\xEF\xBB\xBF"); 
            fputcsv($output, ['ID Empleado', 'Nombre Completo', 'RFC', 'Teléfono', 'Email', 'Fecha Contratación', 'Sueldo', 'Estado', '% Descuento']);
            foreach ($empleados_export as $emp) {
                $nombreCompleto = trim($emp['Nombres'] . ' ' . $emp['Paterno'] . ' ' . $emp['Materno']);
                fputcsv($output, [
                    $emp['idEmpleado'], $nombreCompleto, $emp['RFC'], $emp['Telefono'], $emp['Email'],
                    $emp['FechaContratacion'], $emp['Sueldo'], $emp['EstadoEmpleado'], $emp['PorcentajeDescuento']
                ]);
            }
            fclose($output);
            exit;
        } elseif ($export_type === 'pdf') {
            $tcpdfPath = __DIR__ . '/../vendor/tecnickcom/tcpdf/tcpdf.php';
            if (file_exists($tcpdfPath)) {
                require_once($tcpdfPath);
                $pdf = new TCPDF('L', PDF_UNIT, 'LETTER', true, 'UTF-8', false);
                $pdf->SetCreator(PDF_CREATOR);
                $pdf->SetAuthor(htmlspecialchars($nombreUsuario));
                $pdf->SetTitle('Reporte de Empleados - ' . htmlspecialchars($logoEmpresaText));
                $pdf->SetSubject('Reporte de Empleados');
                $logoPathForPdf = realpath($logoEmpresaSmall);
                if (!$logoPathForPdf || !file_exists($logoPathForPdf)) $logoPathForPdf = '';
                
                $pdf->SetHeaderData(
                    $logoPathForPdf ? basename($logoPathForPdf) : '', 10,
                    'Reporte de Empleados - ' . htmlspecialchars($logoEmpresaText),
                    "Generado por: " . htmlspecialchars($nombreUsuario) . " (ID Usuario Sistema: " . htmlspecialchars($idEmpleadoLogueadoParaAuditoria) . ")\nFecha: " . date('d/m/Y H:i:s'),
                    array(0,64,255), array(0,64,128)
                );
                $pdf->setFooterData(array(0,64,0), array(0,64,128));
                $pdf->SetMargins(10, PDF_MARGIN_TOP, 10);
                $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
                $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
                $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);
                $pdf->AddPage();
                $pdf->SetFont('helvetica', 'B', 12);
                $pdf->Cell(0, 10, 'Listado General de Empleados', 0, 1, 'C');
                $pdf->Ln(4);
                $pdf->SetFont('helvetica', '', 7); 
                $html = '<table border="1" cellpadding="3" cellspacing="0" nobr="true">';
                $html .= '<tr style="background-color:#E0E0E0; font-weight:bold;">
                            <th width="5%" align="center">ID</th><th width="18%">Nombre Completo</th><th width="11%">RFC</th>
                            <th width="9%">Teléfono</th><th width="15%">Email</th><th width="9%" align="center">Contratación</th>
                            <th width="8%" align="right">Sueldo</th><th width="8%" align="center">Estado</th><th width="8%" align="center">% Desc.</th>
                          </tr>'; 
                if (count($empleados_export) > 0) {
                    foreach ($empleados_export as $emp) {
                        $nombreCompleto = htmlspecialchars(trim($emp['Nombres'] . ' ' . $emp['Paterno'] . ' ' . $emp['Materno']));
                        $fechaContratacion = $emp['FechaContratacion'] ? date('d/m/y', strtotime($emp['FechaContratacion'])) : 'N/A';
                        $html .= '<tr><td align="center">' . $emp['idEmpleado'] . '</td><td>' . $nombreCompleto . '</td><td>' . htmlspecialchars($emp['RFC']) . '</td><td>' . htmlspecialchars($emp['Telefono']) . '</td><td>' . htmlspecialchars($emp['Email']) . '</td><td align="center">' . $fechaContratacion . '</td><td align="right">' . number_format((float)$emp['Sueldo'], 2) . '</td><td align="center">' . htmlspecialchars($emp['EstadoEmpleado']) . '</td><td align="center">' . htmlspecialchars(number_format((float)$emp['PorcentajeDescuento'], 2)) . '%</td></tr>';
                    }
                } else {
                    $html .= '<tr><td colspan="9" align="center">No hay empleados para mostrar.</td></tr>';
                }
                $html .= '</table>';
                $pdf->writeHTML($html, true, false, true, false, '');
                if (ob_get_length()) ob_end_clean();
                $pdf->Output('empleados_'.date('Y-m-d_His').'.pdf', 'D');
                exit;
            } else {
                $_SESSION['mensaje_error'] = "Error: No se encontró la biblioteca TCPDF. Verifique la ruta: " . htmlspecialchars($tcpdfPath);
                header('Location: empleados.php' . (!empty($export_search) ? '?buscar='.urlencode($export_search) : ''));
                exit;
            }
        }
    } catch (PDOException $e) {
        $e_catch_export = $e;
        error_log("Error durante la exportación de empleados: " . $e->getMessage() . " TRACE: " . $e->getTraceAsString());
        $_SESSION['mensaje_error'] = "Error al generar el archivo de exportación. Consulte el log del servidor.";
        header('Location: empleados.php' . (!empty($export_search) ? '?buscar='.urlencode($export_search) : ''));
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($conn) && $conn) {
    $accion = $_POST['accion'] ?? '';
    $terminoBusquedaActualAlPost = isset($_GET['buscar']) ? trim($_GET['buscar']) : $terminoBusqueda;
    
    $nombreSPParaLog = 'No determinado';
    $auditoriaConfigurada = false;

    try {
        $conn->beginTransaction();
        error_log("PHP_DEBUG (empleados.php): Transacción iniciada para acción: '$accion', Empleado que realiza acción ID: '$idEmpleadoLogueadoParaAuditoria'.");

        if (!empty($idEmpleadoLogueadoParaAuditoria) && is_numeric($idEmpleadoLogueadoParaAuditoria) && (int)$idEmpleadoLogueadoParaAuditoria > 0) {

            $sqlSetupAudit = "INSERT INTO InfoAuditoriaResponsable (IdResponsable) VALUES (:id_responsable);";
            $stmtAudit = $conn->prepare($sqlSetupAudit);
            $stmtAudit->bindParam(':id_responsable', $idEmpleadoLogueadoParaAuditoria, PDO::PARAM_INT);
            $stmtAudit->execute();
            $auditoriaConfigurada = true;
            error_log("PHP_DEBUG (empleados.php): #InfoAuditoriaResponsable configurada para IdResponsable: " . $idEmpleadoLogueadoParaAuditoria);
        } else {
            error_log("PHP_WARNING (empleados.php): ID de empleado para auditoría ('$idEmpleadoLogueadoParaAuditoria') es inválido. Auditoría NO configurada vía tabla temporal.");
        }
            
        if ($accion === 'guardar_empleado') {
            $idEmpleado = $_POST['idEmpleadoModal'] ?? null;
            $idPersona = !empty($idEmpleado) ? ($_POST['idPersonaHiddenModal'] ?? null) : ($_POST['idPersona'] ?? null);
            
            $fechaContratacionPOST = $_POST['fechaContratacion'] ?? '';
            $sueldo = filter_var($_POST['sueldo'], FILTER_VALIDATE_FLOAT, FILTER_NULL_ON_FAILURE);
            $estadoEmpleado = $_POST['estadoEmpleado'] ?? null;

            $errores_validacion = [];

            if (empty($idPersona) || !is_numeric($idPersona) || (int)$idPersona <= 0) {
                $errores_validacion[] = "Debe seleccionar o tener asignada una persona válida.";
            }
            
            if (empty($fechaContratacionPOST)) {
                $errores_validacion[] = "La fecha de contratación es obligatoria.";
                $fechaContratacion = null;
            } else {
                $d = DateTime::createFromFormat('Y-m-d', $fechaContratacionPOST);
                if ($d && $d->format('Y-m-d') === $fechaContratacionPOST) {
                    $fechaContratacion = $fechaContratacionPOST;
                } else {
                    $errores_validacion[] = "El formato de la fecha de contratación no es válido (YYYY-MM-DD).";
                    $fechaContratacion = null;
                }
            }

            if ($sueldo === null || $sueldo < 0) {
                $errores_validacion[] = "El sueldo debe ser un número válido y no negativo.";
            }
            $estadosValidos = ['Activo', 'Inactivo']; 
            if (empty($idEmpleado)) { 
            } else { 
                if (empty($estadoEmpleado) || !in_array($estadoEmpleado, $estadosValidos)) {
                    $errores_validacion[] = "El estado del empleado seleccionado no es válido.";
                }
            }


            if (!empty($errores_validacion)) {
                $_SESSION['mensaje_error'] = implode("<br>", $errores_validacion);
                $_SESSION['form_data_error'] = $_POST;
                if ($conn->inTransaction()) $conn->rollBack();
                error_log("PHP_DEBUG (empleados.php): Errores de validación al guardar empleado. Errores: " . implode(", ", $errores_validacion));
                header('Location: empleados.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
                exit();
            }

            if (!empty($idEmpleado)) { // Actualizar Empleado
                $nombreSPParaLog = "sp_actualizarEmpleado"; 
                $stmt = $conn->prepare("EXEC sp_actualizarEmpleado @idEmpleado = :idEmpleado, @idPersona = :idPersona, @FechaContratacion = :fechaContratacion, @Sueldo = :sueldo, @Estado = :estado");
                $stmt->bindParam(':idEmpleado', $idEmpleado, PDO::PARAM_INT);
                $stmt->bindParam(':idPersona', $idPersona, PDO::PARAM_INT);
                $stmt->bindParam(':fechaContratacion', $fechaContratacion, PDO::PARAM_STR);
                $stmt->bindParam(':sueldo', $sueldo);
                $stmt->bindParam(':estado', $estadoEmpleado, PDO::PARAM_STR);
            } else { // Insertar Nuevo Empleado
                $nombreSPParaLog = "InsertarEmpleado";
                // Verificación previa si la persona ya es empleada
                $stmtCheck = $conn->prepare("SELECT idEmpleado FROM Empleados WHERE idPersona = :idPersona");
                $stmtCheck->bindParam(':idPersona', $idPersona, PDO::PARAM_INT);
                $stmtCheck->execute();
                if ($stmtCheck->fetchColumn()) {
                    $_SESSION['mensaje_error'] = "La persona seleccionada ya está registrada como empleado.";
                    $_SESSION['form_data_error'] = $_POST;
                    if ($conn->inTransaction()) $conn->rollBack();
                    header('Location: empleados.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
                    exit();
                }
                $stmt = $conn->prepare("EXEC InsertarEmpleado @idPersona = :idPersona, @FechaContratacion = :fechaContratacion, @Sueldo = :sueldo");
                $stmt->bindParam(':idPersona', $idPersona, PDO::PARAM_INT);
                $stmt->bindParam(':fechaContratacion', $fechaContratacion, PDO::PARAM_STR); // El SP maneja NULL
                $stmt->bindParam(':sueldo', $sueldo);
            }
            
            error_log("PHP_DEBUG (empleados.php): Intentando ejecutar SP: " . $nombreSPParaLog . " para idPersona: " . $idPersona . ", idEmpleado: " . ($idEmpleado ?? 'NUEVO'));
            $stmt->execute();
            error_log("PHP_DEBUG (empleados.php): SP " . $nombreSPParaLog . " ejecutado exitosamente.");
            $_SESSION['mensaje_exito'] = !empty($idEmpleado) ? "Empleado actualizado correctamente." : "Empleado agregado correctamente.";
        
        } elseif ($accion === 'eliminar_empleado') {
            $idEmpleadoEliminar = $_POST['idEmpleadoEliminar'] ?? null;
            if (!empty($idEmpleadoEliminar)) {
                $nombreSPParaLog = "sp_borrarEmpleado"; 
                $stmt = $conn->prepare("EXEC sp_borrarEmpleado @idEmpleado = :idEmpleado");
                $stmt->bindParam(':idEmpleado', $idEmpleadoEliminar, PDO::PARAM_INT);
                error_log("PHP_DEBUG (empleados.php): Intentando ejecutar " . $nombreSPParaLog . " para id: " . $idEmpleadoEliminar);
                $stmt->execute();
                error_log("PHP_DEBUG (empleados.php): " . $nombreSPParaLog . " ejecutado.");
                
                $conn->commit();
                error_log("PHP_DEBUG (empleados.php): Transacción commitada para " . $nombreSPParaLog);
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Empleado eliminado correctamente.']);
                exit();
            } else {
                if ($conn->inTransaction()) $conn->rollBack();
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'ID de empleado no proporcionado para eliminar.']);
                exit();
            }
        }
        
        if ($accion !== 'eliminar_empleado') {
            $conn->commit();
            error_log("PHP_DEBUG (empleados.php): Transacción commitada para acción: " . $accion);
        }
        
        if ($accion !== 'eliminar_empleado' && !headers_sent()) {
             header('Location: empleados.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
             exit();
        }

    } catch (PDOException $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
            error_log("PHP_DEBUG (empleados.php): Transacción rollbackeada debido a PDOException.");
        }
        
        $sqlErrorCode = $e->errorInfo[1] ?? 'N/A';
        $sqlErrorMessage = $e->errorInfo[2] ?? $e->getMessage();

        error_log("PHP_FATAL (empleados.php): PDOException en acción: $accion. SP Intentado: $nombreSPParaLog. Auditoría configurada: " . ($auditoriaConfigurada ? 'Sí (idUsuario: '.$idEmpleadoLogueadoParaAuditoria.')' : 'No (idUsuarioLogueado: ' . var_export($idEmpleadoLogueadoParaAuditoria, true) . ')') . ". Mensaje: " . $e->getMessage() .
                    " | SQLSTATE: " . $e->getCode() .
                    " | Driver Code: " . $sqlErrorCode .
                    " | Driver Message: " . $sqlErrorMessage .
                    " | Trace: " . $e->getTraceAsString());
        
        $userMessage = "Error al procesar la solicitud. ";

        if ($accion === 'eliminar_empleado') {
            if ($sqlErrorCode == 547) { // Conflicto de FK
                $userMessage = "Error: No se puede eliminar el empleado porque está referenciado en otras tablas (ej. ventas, usuarios).";
            } else {
                $userMessage .= "Consulte al administrador (Cod: E-" . ($sqlErrorCode ?: 'desconocido') . ").";
            }
            if (!headers_sent()) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $userMessage]);
                exit();
            } else {
                $_SESSION['mensaje_error'] = $userMessage;
            }
        } else { // Errores para guardar_empleado (insertar o actualizar)
            if ($sqlErrorCode == 50000) { // RAISERROR en SQL Server
                $userMessage = htmlspecialchars($sqlErrorMessage);
            } elseif ($sqlErrorCode == 2627 || $sqlErrorCode == 2601) { // Violación de UNIQUE constraint o PRIMARY KEY
                $userMessage = "Error: Ya existe un empleado asociado a esa persona o con datos que deben ser únicos (ej. RFC, email si son únicos en Empleados, o un problema con la tabla Clientes si la persona ya existe como cliente).";
            } elseif ($sqlErrorCode == 547) { // Conflicto de FK
                $userMessage = "Error de referencia: Verifique los datos. Podría haber un problema con una persona no válida o un ID incorrecto. (Cod: DB-547)";
            } elseif ($sqlErrorCode == 207) {  // Nombre de columna inválido
                $userMessage = "Error de base de datos: Nombre de columna no válido. Revise la consulta (Cod: DB-207). Detalle: " . htmlspecialchars($sqlErrorMessage);
            } elseif ($sqlErrorCode == 515) { // No se puede insertar NULL en columna que no lo permite
                $userMessage = "Error: Hay campos obligatorios que no fueron proporcionados o tienen un formato incorrecto (ej. Fecha de Contratación es obligatoria). (Cod: DB-515)";
            } else {
                $userMessage .= "Consulte al administrador (Cod: DB-" . ($sqlErrorCode ?: 'desconocido') . ").";
            }
            $_SESSION['mensaje_error'] = $userMessage;
            $_SESSION['form_data_error'] = $_POST;
            if (!headers_sent()) {
                header('Location: empleados.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
                exit();
            }
        }
    }
}

// --- OBTENER DATOS PARA LA PÁGINA ---
if (isset($conn) && $conn) {
    try {
        $stmtListaPersonas = $conn->query(
            "SELECT idPersona, CONCAT(Nombres, ' ', Paterno, ' ', ISNULL(Materno, '')) AS NombreCompleto 
             FROM Personas 
             ORDER BY NombreCompleto ASC"
        );
        $listaPersonas = $stmtListaPersonas->fetchAll(PDO::FETCH_ASSOC);
        if ($listaPersonas === false) $listaPersonas = [];

        $sqlEmpleados = "SELECT e.idEmpleado, e.idPersona, p.Nombres, p.Paterno, p.Materno, p.RFC,
                                p.CURP, p.Email, p.Telefono, p.Direccion, p.FechaNacimiento, p.Genero,
                                dbo.f_detalleCP(p.idCP) AS DetalleCP,
                                e.FechaContratacion, e.Sueldo, e.Estado AS EstadoEmpleado, e.PorcentajeDescuento
                         FROM Empleados e
                         JOIN Personas p ON e.idPersona = p.idPersona";
        $paramsEmpleados = [];
        if (!empty($terminoBusqueda)) {
            $likeTerminoBusqueda = '%' . $terminoBusqueda . '%';
            $sqlEmpleados .= " WHERE (p.Nombres LIKE :search_nombres OR 
                                      p.Paterno LIKE :search_paterno OR 
                                      p.Materno LIKE :search_materno OR
                                      p.RFC LIKE :search_rfc OR
                                      e.Estado LIKE :search_estado)";
            $paramsEmpleados[':search_nombres'] = $likeTerminoBusqueda;
            $paramsEmpleados[':search_paterno'] = $likeTerminoBusqueda;
            $paramsEmpleados[':search_materno'] = $likeTerminoBusqueda;
            $paramsEmpleados[':search_rfc'] = $likeTerminoBusqueda;
            $paramsEmpleados[':search_estado'] = $likeTerminoBusqueda;
        }
        $sqlEmpleados .= " ORDER BY p.Paterno ASC, p.Materno ASC, p.Nombres ASC";
        
        $stmtEmpleados = $conn->prepare($sqlEmpleados);
        $stmtEmpleados->execute($paramsEmpleados);
        $empleados = $stmtEmpleados->fetchAll(PDO::FETCH_ASSOC);
        
        if ($empleados === false) {
             $empleados = [];
            error_log("fetchAll() devolvió false al cargar empleados en empleados.php");
            if(empty($mensaje_error_db)) $mensaje_error_db = "Error al recuperar la lista de empleados.";
        }
    } catch (PDOException $e) {
        $e_catch_main = $e;
        error_log("Error al cargar datos para empleados.php: " . $e->getMessage() . " TRACE: " . $e->getTraceAsString());
        if(empty($mensaje_error_db)) $mensaje_error_db = "Error crítico al cargar datos de la página. Consulte al administrador.";
        $empleados = [];
        $listaPersonas = [];
    }
} else {
    if(empty($mensaje_error_db)) $mensaje_error_db = "No hay conexión a la base de datos para cargar la página.";
    $empleados = [];
    $listaPersonas = [];
}

include_once 'layout_header.php'; 
?>

<?php if (!empty($mensaje_exito)): ?>
    <div class="alert alert-success alert-dismissible fade show alert-fixed" role="alert">
        <?php echo htmlspecialchars($mensaje_exito); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
<?php if (!empty($mensaje_error)): ?>
     <div class="alert alert-danger alert-dismissible fade show alert-fixed" role="alert">
        <?php echo $mensaje_error;  ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
 <?php if (!empty($mensaje_error_db)): ?>
    <div class="alert alert-danger" role="alert">
        <?php echo htmlspecialchars($mensaje_error_db); ?>
        <?php if (isset($e_catch_main) && $e_catch_main instanceof PDOException) echo "<br><small>Detalle BD (carga página): " . htmlspecialchars($e_catch_main->getMessage()) . "</small>"; ?>
        <?php if (isset($e_catch_export) && $e_catch_export instanceof PDOException) echo "<br><small>Detalle BD (exportación): " . htmlspecialchars($e_catch_export->getMessage()) . "</small>"; ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Listado de Empleados</h3>
        <div class="card-tools d-flex flex-wrap align-items-center gap-2">
            <form method="GET" action="empleados.php" class="input-group input-group-sm" style="max-width: 260px; flex: 1 1 200px;">
                <input type="text" name="buscar" class="form-control" placeholder="Buscar empleado..." value="<?php echo htmlspecialchars($terminoBusqueda); ?>">
                <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
            </form>
            <div class="btn-group">
                <button type="button" class="btn btn-sm btn-outline-success dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-file-earmark-arrow-down"></i> Exportar
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="empleados.php?export=csv&current_search=<?php echo urlencode($terminoBusqueda); ?>"><i class="bi bi-filetype-csv"></i> CSV</a></li>
                    <li><a class="dropdown-item" href="empleados.php?export=pdf&current_search=<?php echo urlencode($terminoBusqueda); ?>"><i class="bi bi-filetype-pdf"></i> PDF</a></li>
                </ul>
            </div>
            <button type="button" class="btn btn-primary btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#modalEmpleado" id="btnAbrirModalAgregarEmpleado">
                <i class="bi bi-plus-lg"></i> Agregar Empleado
            </button>
        </div>
    </div>
    <div class="card-body table-responsive p-0" style="max-height: 600px;">
        <table id="tablaEmpleados" class="table table-hover table-striped table-head-fixed">
            <thead>
                <tr>
                    <th class="text-center" style="width: 5%;">ID</th>
                    <th style="width: 20%;">Nombre Completo</th>
                    <th style="width: 12%;">RFC</th>
                    <th style="width: 13%;">Fecha Contratación</th>
                    <th class="text-end" style="width: 10%;">Sueldo</th>
                    <th class="text-center" style="width: 10%;">% Desc.</th>
                    <th class="text-center" style="width: 10%;">Estado</th>
                    <th class="text-center" style="width: 20%;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (isset($empleados) && is_array($empleados) && count($empleados) > 0): ?>
                    <?php foreach ($empleados as $emp): ?>
                        <tr>
                            <td class="text-center"><?php echo htmlspecialchars($emp['idEmpleado']); ?></td>
                            <td><?php echo htmlspecialchars(trim($emp['Nombres'] . ' ' . $emp['Paterno'] . ' ' . $emp['Materno'])); ?></td>
                            <td><?php echo htmlspecialchars($emp['RFC']); ?></td>
                            <td><?php echo htmlspecialchars(date("d/m/Y", strtotime($emp['FechaContratacion']))); ?></td>
                            <td class="text-end">$<?php echo htmlspecialchars(number_format((float)$emp['Sueldo'], 2)); ?></td>
                            <td class="text-center"><?php echo htmlspecialchars(number_format((float)($emp['PorcentajeDescuento'] ?? 0), 2)); ?>%</td>
                            <td class="text-center">
                                <?php 
                                $estadoClass = ($emp['EstadoEmpleado'] === 'Activo') ? 'bg-success' : 'bg-danger';
                                echo '<span class="badge ' . $estadoClass . '">' . htmlspecialchars($emp['EstadoEmpleado']) . '</span>';
                                ?>
                            </td>
                            <td class="text-center">
                                <button class="btn btn-outline-secondary btn-sm btnVerEmpleado"
                                        title="Ver Detalles"
                                        data-id="<?php echo htmlspecialchars($emp['idEmpleado']); ?>"
                                        data-nombre="<?php echo htmlspecialchars(trim($emp['Nombres'] . ' ' . $emp['Paterno'] . ' ' . $emp['Materno'])); ?>"
                                        data-curp="<?php echo htmlspecialchars($emp['CURP'] ?? 'N/D'); ?>"
                                        data-rfc="<?php echo htmlspecialchars($emp['RFC'] ?? 'N/D'); ?>"
                                        data-email="<?php echo htmlspecialchars($emp['Email'] ?? 'N/D'); ?>"
                                        data-telefono="<?php echo htmlspecialchars($emp['Telefono'] ?? 'N/D'); ?>"
                                        data-direccion="<?php echo htmlspecialchars($emp['Direccion'] ?? 'N/D'); ?>"
                                        data-detallecp="<?php echo htmlspecialchars($emp['DetalleCP'] ?? 'N/D'); ?>"
                                        data-nacimiento="<?php echo !empty($emp['FechaNacimiento']) ? htmlspecialchars(date('d/m/Y', strtotime($emp['FechaNacimiento']))) : 'N/D'; ?>"
                                        data-genero="<?php echo ($emp['Genero'] === 'M') ? 'Masculino' : (($emp['Genero'] === 'F') ? 'Femenino' : 'N/D'); ?>"
                                        data-contratacion="<?php echo htmlspecialchars(date('d/m/Y', strtotime($emp['FechaContratacion']))); ?>"
                                        data-sueldo="$<?php echo htmlspecialchars(number_format((float)$emp['Sueldo'], 2)); ?>"
                                        data-descuento="<?php echo htmlspecialchars(number_format((float)($emp['PorcentajeDescuento'] ?? 0), 2)); ?>%"
                                        data-estado="<?php echo htmlspecialchars($emp['EstadoEmpleado']); ?>"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalDetalleEmpleado">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <button class="btn btn-info btn-sm btnEditarEmpleado"
                                        title="Editar Empleado"
                                        data-id="<?php echo htmlspecialchars($emp['idEmpleado']); ?>"
                                        data-idpersona="<?php echo htmlspecialchars($emp['idPersona']); ?>"
                                        data-fechacontratacion="<?php echo htmlspecialchars($emp['FechaContratacion']); ?>"
                                        data-sueldo="<?php echo htmlspecialchars($emp['Sueldo']); ?>"
                                        data-estado="<?php echo htmlspecialchars($emp['EstadoEmpleado']); ?>"
                                        data-bs-toggle="modal" 
                                        data-bs-target="#modalEmpleado">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-danger btn-sm btnEliminarEmpleado" 
                                        title="Eliminar Empleado"
                                        data-id="<?php echo htmlspecialchars($emp['idEmpleado']); ?>"
                                        data-nombre="<?php echo htmlspecialchars(trim($emp['Nombres'] . ' ' . $emp['Paterno'])); ?>">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php elseif (isset($conn) && $conn): ?>
                    <tr><td colspan="8" class="text-center">No hay empleados registrados<?php echo !empty($terminoBusqueda) ? " que coincidan con su búsqueda ('".htmlspecialchars($terminoBusqueda)."')" : ""; ?>.</td></tr>
                <?php else: ?>
                    <tr><td colspan="8" class="text-center text-danger"><?php echo htmlspecialchars($mensaje_error_db ?: "No se pudo conectar a la base de datos para mostrar empleados."); ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalEmpleado" tabindex="-1" aria-labelledby="modalEmpleadoLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg"> 
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalEmpleadoLabel">Agregar Empleado</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="formEmpleado" method="POST" action="empleados.php<?php echo !empty($terminoBusqueda) ? '?buscar='.urlencode($terminoBusqueda) : ''; ?>">
                    <input type="hidden" name="idEmpleadoModal" id="idEmpleadoModal">
                    <input type="hidden" name="accion" value="guardar_empleado">
                    <input type="hidden" name="idPersonaHiddenModal" id="idPersonaHiddenModal"> 
                    
                    <div class="mb-3">
                        <label for="idPersonaModal" class="form-label">Persona*</label>
                        <select class="form-select" id="idPersonaModal" name="idPersona" required>
                            <option value="">Seleccionar persona...</option>
                            <?php foreach ($listaPersonas as $persona): ?>
                                <option value="<?php echo htmlspecialchars($persona['idPersona']); ?>" <?php echo (isset($form_data_error['idPersona']) && $form_data_error['idPersona'] == $persona['idPersona']) ? 'selected' : ((isset($form_data_error['idPersonaHiddenModal']) && $form_data_error['idPersonaHiddenModal'] == $persona['idPersona']) ? 'selected' : ''); ?>>
                                    <?php echo htmlspecialchars($persona['NombreCompleto']); ?> (ID: <?php echo htmlspecialchars($persona['idPersona']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Si la persona no aparece, primero debe registrarla en la sección de Personas. Al editar, este campo se bloquea.</small>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="fechaContratacionModal" class="form-label">Fecha Contratación*</label>
                            <input type="date" class="form-control" id="fechaContratacionModal" name="fechaContratacion" value="<?php echo htmlspecialchars($form_data_error['fechaContratacion'] ?? date('Y-m-d')); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="sueldoModal" class="form-label">Sueldo*</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="sueldoModal" name="sueldo" value="<?php echo htmlspecialchars($form_data_error['sueldo'] ?? '0.00'); ?>" required>
                        </div>
                    </div>
                    
                    <div class="mb-3" id="contenedorEstadoEmpleadoModal" style="display: none;"> 
                        <label for="estadoEmpleadoModal" class="form-label">Estado*</label>
                        <select class="form-select" id="estadoEmpleadoModal" name="estadoEmpleado" required>
                            <option value="Activo" <?php echo ((isset($form_data_error['estadoEmpleado']) && $form_data_error['estadoEmpleado'] == 'Activo') || !isset($form_data_error['estadoEmpleado'])) ? 'selected' : ''; ?>>Activo</option>
                            <option value="Inactivo" <?php echo (isset($form_data_error['estadoEmpleado']) && $form_data_error['estadoEmpleado'] == 'Inactivo') ? 'selected' : ''; ?>>Inactivo</option>
                        </select>
                    </div>
                    
                    <div id="errorValidacionEmpleadoModal" class="text-danger mt-2 mb-3" style="min-height: 1.2em; font-weight: bold;"></div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar Empleado</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detalle Empleado -->
<div class="modal fade" id="modalDetalleEmpleado" tabindex="-1" aria-labelledby="modalDetalleEmpleadoLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalDetalleEmpleadoLabel"><i class="bi bi-person-badge me-2"></i>Detalles del Empleado</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center pb-3 mb-3 border-bottom gap-2">
                    <div>
                        <h5 class="mb-1 fw-bold" id="detEmpNombre">—</h5>
                        <small class="text-muted">ID Empleado: <span id="detEmpId">—</span></small>
                    </div>
                    <span class="badge" id="detEmpEstadoBadge">—</span>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <h6 class="text-uppercase text-muted small fw-bold mb-2">Información Personal y Contacto</h6>
                        <dl class="row mb-0 small">
                            <dt class="col-5 text-muted">CURP</dt><dd class="col-7" id="detEmpCurp">—</dd>
                            <dt class="col-5 text-muted">RFC</dt><dd class="col-7" id="detEmpRfc">—</dd>
                            <dt class="col-5 text-muted">Nacimiento</dt><dd class="col-7" id="detEmpNacimiento">—</dd>
                            <dt class="col-5 text-muted">Género</dt><dd class="col-7" id="detEmpGenero">—</dd>
                            <dt class="col-5 text-muted">Teléfono</dt><dd class="col-7" id="detEmpTelefono">—</dd>
                            <dt class="col-5 text-muted">Email</dt><dd class="col-7" id="detEmpEmail">—</dd>
                        </dl>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-uppercase text-muted small fw-bold mb-2">Información Laboral y Domicilio</h6>
                        <dl class="row mb-0 small">
                            <dt class="col-5 text-muted">Contratación</dt><dd class="col-7" id="detEmpContratacion">—</dd>
                            <dt class="col-5 text-muted">Sueldo</dt><dd class="col-7 fw-semibold" id="detEmpSueldo">—</dd>
                            <dt class="col-5 text-muted">Desc. Empleado</dt><dd class="col-7" id="detEmpDescuento">—</dd>
                            <dt class="col-5 text-muted">Dirección</dt><dd class="col-7" id="detEmpDireccion">—</dd>
                            <dt class="col-5 text-muted">Ubicación (CP)</dt><dd class="col-7" id="detEmpCP">—</dd>
                        </dl>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<?php
include_once 'layout_footer.php'; 
?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const currentPathSidebar = <?php echo json_encode($currentPage); ?>;
    const navLinksSidebar = document.querySelectorAll('.sidebar-menu .nav-link'); 

    navLinksSidebar.forEach(link => {
        link.classList.remove('active');
        const parentNavItem = link.closest('.nav-item');
        if (parentNavItem) parentNavItem.classList.remove('menu-open');
    });

    navLinksSidebar.forEach(link => {
        const linkHref = link.getAttribute('href');
        if (!linkHref) return;
        const linkPath = linkHref.split("/").pop().split("?")[0];

        if (linkPath === currentPathSidebar) {
            link.classList.add('active');
            let el = link;
            while (el) {
                const parentTreeviewUL = el.closest('.nav-treeview');
                if (!parentTreeviewUL) break;
                const parentNavItemLI = parentTreeviewUL.closest('.nav-item');
                if (!parentNavItemLI) break;
                parentNavItemLI.classList.add('menu-open');
                const parentNavLink = parentNavItemLI.querySelector(':scope > .nav-link');
                if(parentNavLink && parentNavLink !== link) {
                    parentNavLink.classList.add('active');
                }
                el = parentNavItemLI;
            }
        }
    });

    const modalEmpleadoEl = document.getElementById('modalEmpleado');
    const modalEmpleado = modalEmpleadoEl ? new bootstrap.Modal(modalEmpleadoEl) : null;
    const formEmpleado = document.getElementById('formEmpleado');
    const modalEmpleadoLabel = document.getElementById('modalEmpleadoLabel');
    const idEmpleadoModalInput = document.getElementById('idEmpleadoModal');
    const idPersonaModalSelect = document.getElementById('idPersonaModal');
    const idPersonaHiddenModalInput = document.getElementById('idPersonaHiddenModal');
    const fechaContratacionModalInput = document.getElementById('fechaContratacionModal');
    const sueldoModalInput = document.getElementById('sueldoModal');
    const estadoEmpleadoModalSelect = document.getElementById('estadoEmpleadoModal');
    const contenedorEstadoEmpleadoModal = document.getElementById('contenedorEstadoEmpleadoModal');
    const errorValidacionEmpleadoModalDiv = document.getElementById('errorValidacionEmpleadoModal');
    const currentSearchTermGlobal = new URLSearchParams(window.location.search).get('buscar') || '';

    const btnAbrirModalAgregar = document.getElementById('btnAbrirModalAgregarEmpleado');

    document.querySelectorAll('.btnVerEmpleado').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('detEmpNombre').textContent = this.dataset.nombre;
            document.getElementById('detEmpId').textContent = this.dataset.id;
            document.getElementById('detEmpCurp').textContent = this.dataset.curp;
            document.getElementById('detEmpRfc').textContent = this.dataset.rfc;
            document.getElementById('detEmpNacimiento').textContent = this.dataset.nacimiento;
            document.getElementById('detEmpGenero').textContent = this.dataset.genero;
            document.getElementById('detEmpTelefono').textContent = this.dataset.telefono;
            document.getElementById('detEmpEmail').textContent = this.dataset.email;
            document.getElementById('detEmpContratacion').textContent = this.dataset.contratacion;
            document.getElementById('detEmpSueldo').textContent = this.dataset.sueldo;
            document.getElementById('detEmpDescuento').textContent = this.dataset.descuento;
            document.getElementById('detEmpDireccion').textContent = this.dataset.direccion;
            document.getElementById('detEmpCP').textContent = this.dataset.detallecp;
            const badge = document.getElementById('detEmpEstadoBadge');
            badge.textContent = this.dataset.estado;
            badge.className = 'badge ' + (this.dataset.estado === 'Activo' ? 'bg-success' : 'bg-danger');
        });
    });
    if(btnAbrirModalAgregar) {
        btnAbrirModalAgregar.addEventListener('click', function() {
            if(modalEmpleadoLabel) modalEmpleadoLabel.textContent = 'Agregar Empleado';
            if(formEmpleado) formEmpleado.reset();
            if(idEmpleadoModalInput) idEmpleadoModalInput.value = '';
            if(idPersonaModalSelect) {
                idPersonaModalSelect.value = "";
                idPersonaModalSelect.disabled = false;
            }
            if(idPersonaHiddenModalInput) idPersonaHiddenModalInput.value = '';
            if(fechaContratacionModalInput) fechaContratacionModalInput.value = new Date().toISOString().slice(0,10);
            if(sueldoModalInput) sueldoModalInput.value = '0.00';
            
            if(contenedorEstadoEmpleadoModal) contenedorEstadoEmpleadoModal.style.display = 'none'; // Ocultar estado para agregar
            if(estadoEmpleadoModalSelect) estadoEmpleadoModalSelect.value = "Activo"; // Default, aunque no se envíe para nuevo

            if(errorValidacionEmpleadoModalDiv) errorValidacionEmpleadoModalDiv.innerHTML = '';
            document.querySelectorAll('#formEmpleado .is-invalid').forEach(el => el.classList.remove('is-invalid'));
            
            if(formEmpleado){
                let actionUrl = 'empleados.php';
                if (currentSearchTermGlobal) {
                    actionUrl += '?buscar=' + encodeURIComponent(currentSearchTermGlobal);
                }
                formEmpleado.setAttribute('action', actionUrl);
            }
        });
    }

    document.querySelectorAll('.btnEditarEmpleado').forEach(button => {
        button.addEventListener('click', function() {
            if(modalEmpleadoLabel) modalEmpleadoLabel.textContent = 'Editar Empleado';
            if(formEmpleado) formEmpleado.reset();
            document.querySelectorAll('#formEmpleado .is-invalid').forEach(el => el.classList.remove('is-invalid'));
            
            const idPersona = this.dataset.idpersona;
            if(idEmpleadoModalInput) idEmpleadoModalInput.value = this.dataset.id;
            if(idPersonaModalSelect) {
                idPersonaModalSelect.value = idPersona;
                idPersonaModalSelect.disabled = true;
            }
            if(idPersonaHiddenModalInput) idPersonaHiddenModalInput.value = idPersona;

            if(fechaContratacionModalInput) fechaContratacionModalInput.value = this.dataset.fechacontratacion;
            if(sueldoModalInput) sueldoModalInput.value = parseFloat(this.dataset.sueldo || 0).toFixed(2);
            
            if(contenedorEstadoEmpleadoModal) contenedorEstadoEmpleadoModal.style.display = 'block'; // Mostrar estado para editar
            if(estadoEmpleadoModalSelect) estadoEmpleadoModalSelect.value = this.dataset.estado;
            
            if(errorValidacionEmpleadoModalDiv) errorValidacionEmpleadoModalDiv.innerHTML = '';
            if(formEmpleado){
                let actionUrl = 'empleados.php';
                if (currentSearchTermGlobal) {
                    actionUrl += '?buscar=' + encodeURIComponent(currentSearchTermGlobal);
                }
                formEmpleado.setAttribute('action', actionUrl);
            }
        });
    });
    
    <?php if ((isset($form_data_error) && !empty($form_data_error)) && !empty($mensaje_error)): ?>
    if(modalEmpleado) {
        const idEmpModalValOnError = "<?php echo isset($form_data_error['idEmpleadoModal']) ? $form_data_error['idEmpleadoModal'] : ''; ?>";
        
        if(idEmpModalValOnError) { 
            if(modalEmpleadoLabel) modalEmpleadoLabel.textContent = 'Editar Empleado';
            if(idPersonaModalSelect) {
                idPersonaModalSelect.value = "<?php echo $form_data_error['idPersonaHiddenModal'] ?? ($form_data_error['idPersona'] ?? ''); ?>";
                idPersonaModalSelect.disabled = true;
            }
             if(idPersonaHiddenModalInput) {
                 idPersonaHiddenModalInput.value = "<?php echo $form_data_error['idPersonaHiddenModal'] ?? ($form_data_error['idPersona'] ?? ''); ?>";
             }
            if(contenedorEstadoEmpleadoModal) contenedorEstadoEmpleadoModal.style.display = 'block';
        } else { 
             if(modalEmpleadoLabel) modalEmpleadoLabel.textContent = 'Agregar Empleado';
             if(idPersonaModalSelect) idPersonaModalSelect.disabled = false;
             if(contenedorEstadoEmpleadoModal) contenedorEstadoEmpleadoModal.style.display = 'none';
        }

    }
    <?php endif; ?>

    <?php if (!empty($mensaje_error) && !empty($form_data_error) && isset($form_data_error['accion']) && $form_data_error['accion'] === 'guardar_empleado'): ?>
        if (modalEmpleado && !modalEmpleadoEl.classList.contains('show')) {
            modalEmpleado.show();
        }
    <?php endif; ?>


    document.querySelectorAll('.btnEliminarEmpleado').forEach(button => {
        button.addEventListener('click', function() {
            const idEmpleado = this.dataset.id;
            const nombreEmpleado = this.dataset.nombre;
            const redirectUrl = 'empleados.php' + (currentSearchTermGlobal ? '?buscar=' + encodeURIComponent(currentSearchTermGlobal) : '');
            let fetchActionUrl = 'empleados.php'; 
           
            Swal.fire({
                title: '¿Estás seguro?',
                text: `¡No podrás revertir la eliminación del empleado "${htmlspecialchars(nombreEmpleado)}"! Esto podría afectar registros asociados.`,
                icon: 'warning',showCancelButton: true,confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',confirmButtonText: 'Sí, ¡eliminar!',cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('accion', 'eliminar_empleado');
                    formData.append('idEmpleadoEliminar', idEmpleado);
                    fetch(fetchActionUrl, { method: 'POST', body: formData })
                    .then(response => { 
                        if (!response.ok) {
                            return response.json().catch(() => response.text()).then(errorData => {
                                let errorMessage = "Error del servidor: " + response.status + " " + response.statusText;
                                if (typeof errorData === 'object' && errorData !== null && errorData.message) {
                                    errorMessage = errorData.message;
                                } else if (typeof errorData === 'string') {
                                    const match = errorData.match(/<body[^>]*>([\s\S]*?)<\/body>/i);
                                    errorMessage = match && match[1] ? match[1].trim() : errorData;
                                }
                                throw new Error(errorMessage);
                            });
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            Swal.fire('¡Eliminado!', data.message, 'success').then(() => { window.location.href = redirectUrl; });
                        } else { 
                            Swal.fire('Error', data.message || 'Ocurrió un error desconocido al eliminar.', 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error al eliminar empleado:', error);
                        Swal.fire('Error', error.message || 'Ocurrió un error al intentar eliminar el empleado.', 'error');
                    });
                }
            });
        });
    });
    
    function htmlspecialchars(str) {
        if (typeof str !== 'string') return '';
        const map = {'&': '&amp;','<': '&lt;','>': '&gt;','"': '&quot;',"'": '&#39;'};
        return str.replace(/[&<>"']/g, function (m) { return map[m]; });
    }

    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert.alert-dismissible.show.alert-fixed');
        alerts.forEach(alert => {
            const alertInstance = bootstrap.Alert.getInstance(alert);
            if (alertInstance) {
                alertInstance.close();
            } else if (typeof bootstrap !== 'undefined' && bootstrap.Alert){
                new bootstrap.Alert(alert).close();
            }
        });
    }, 7000); // 7 segundos
});
</script>
<style>
/* Estilo para alertas flotantes */
.alert-fixed {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 1050; 
    min-width: 300px;
    box-shadow: 0 0.5rem 1rem rgba(0,0,0,.15);
}
</style>