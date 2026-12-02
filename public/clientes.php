<?php
session_start();
include_once '../config.php'; 

$usuarioEnSesion = $_SESSION['usuario'] ?? null;
$idEmpleadoEnSesion = $_SESSION['id_Empleado'] ?? null;
$idUsuarioSistemaEnSesion = $_SESSION['id_Usuario'] ?? null;
$redirectToLogin = false;
$rolUsuario = isset($_SESSION['rol']) ? htmlspecialchars($_SESSION['rol']) : 'Rol no definido';

$idEmpleadoLogueadoParaAuditoria = $idEmpleadoEnSesion;


if ($usuarioEnSesion === null || $idEmpleadoEnSesion === null || $idUsuarioSistemaEnSesion === null) {
    error_log("PHP_AUTH_FAIL (clientes.php): Variables de sesión incompletas. Usuario: " . ($usuarioEnSesion ?? 'N/A') . ", id_Empleado: " . ($idEmpleadoEnSesion ?? 'N/A') . ", id_Usuario_en_sesion: " . ($idUsuarioSistemaEnSesion ?? 'N/A'));
    $redirectToLogin = true;
} elseif (!is_numeric($idEmpleadoEnSesion) || (int)$idEmpleadoEnSesion <= 0 || !is_numeric($idUsuarioSistemaEnSesion) || (int)$idUsuarioSistemaEnSesion <= 0) {
    error_log("PHP_AUTH_FAIL (clientes.php): IDs de sesión no válidos. id_Empleado: " . var_export($idEmpleadoEnSesion, true) . ", id_Usuario_en_sesion: " . var_export($idUsuarioSistemaEnSesion, true));
    $redirectToLogin = true;
}


if ($redirectToLogin) {
    $_SESSION['mensaje_login_error'] = "Acceso denegado. Su sesión es inválida o ha expirado. Por favor, inicie sesión.";
    header('Location: pagina_login.php'); 
    exit();
}

$nombreUsuario = htmlspecialchars($usuarioEnSesion);
$rolUsuarioActual = htmlspecialchars($_SESSION['rol'] ?? 'Rol no definido');
$imagenUsuario = $_SESSION['ruta_imagen_usuario'] ?? '../public/images/default-avatar.png';
if (!file_exists($imagenUsuario) || empty($_SESSION['ruta_imagen_usuario'])) {
    $imagenUsuario = '../public/images/default-avatar.png';
}
$logoEmpresaSmall = $_SESSION['ruta_logo_small'] ?? '../public/images/logo.png';
$logoEmpresaText = "Roses Market";

$paginaTitulo = "Gestión de Clientes";
$breadcrumbActual = "Clientes";
$currentPage = basename($_SERVER['PHP_SELF']);

$clientes = [];
$listaPersonasNoClientes = [];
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

if (isset($conn) && $conn && isset($_GET['export']) && empty($mensaje_error_db)) {
    $export_type = $_GET['export'];
    $export_search = $_GET['current_search'] ?? '';

    $sqlExport = "SELECT c.idCliente, p.idPersona, CONCAT(p.Nombres, ' ', p.Paterno, ' ', ISNULL(p.Materno, '')) AS NombreCompletoPersona, 
                        c.FechaRegistro, c.TipoCliente, c.LimiteCredito, c.CreditoDisponible
                  FROM Clientes c
                  JOIN Personas p ON c.idPersona = p.idPersona";
    $paramsExport = [];
    if (!empty($export_search)) {
        $likeExportSearch = '%' . $export_search . '%';
        $sqlExport .= " WHERE (CONCAT(p.Nombres, ' ', p.Paterno, ' ', ISNULL(p.Materno, '')) LIKE :search_term 
                                OR p.Nombres LIKE :search_term 
                                OR p.Paterno LIKE :search_term 
                                OR p.Materno LIKE :search_term 
                                OR c.TipoCliente LIKE :search_term)";
        $paramsExport[':search_term'] = $likeExportSearch;
    }
    $sqlExport .= " ORDER BY NombreCompletoPersona ASC";

    try {
        $stmtExport = $conn->prepare($sqlExport);
        $stmtExport->execute($paramsExport);
        $clientes_export = $stmtExport->fetchAll(PDO::FETCH_ASSOC);

        if ($export_type === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=clientes_' . date('Y-m-d_His') . '.csv');
            $output = fopen('php://output', 'w');
            fputs($output, "\xEF\xBB\xBF"); 
            fputcsv($output, ['ID Cliente', 'Nombre Completo', 'Tipo Cliente', 'Límite Crédito', 'Crédito Disponible', 'Fecha Registro']);
            foreach ($clientes_export as $cli) {
                fputcsv($output, [
                    $cli['idCliente'],
                    $cli['NombreCompletoPersona'],
                    $cli['TipoCliente'],
                    number_format((float)$cli['LimiteCredito'], 2),
                    number_format((float)$cli['CreditoDisponible'], 2),
                    date('d/m/Y', strtotime($cli['FechaRegistro']))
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
                $pdf->SetTitle('Reporte de Clientes - ' . htmlspecialchars($logoEmpresaText));
                $pdf->SetSubject('Reporte de Clientes');
                $logoPathForPdf = realpath($logoEmpresaSmall);
                if (!$logoPathForPdf || !file_exists($logoPathForPdf)) $logoPathForPdf = '';

                $pdf->SetHeaderData(
                    $logoPathForPdf ? basename($logoPathForPdf) : '', 10,
                    'Reporte de Clientes - ' . htmlspecialchars($logoEmpresaText),
                    "Generado por: " . htmlspecialchars($nombreUsuario) . " (Usuario ID: " . htmlspecialchars($idUsuarioSistemaEnSesion) . ")\nFecha: " . date('d/m/Y H:i:s'),
                    array(0,64,255), array(0,64,128)
                );
                $pdf->setFooterData(array(0,64,0), array(0,64,128));
                $pdf->SetMargins(10, PDF_MARGIN_TOP, 10);
                $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
                $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
                $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);
                $pdf->SetFont('helvetica', '', 8);
                $pdf->AddPage();
                $pdf->SetFont('helvetica', 'B', 14);
                $pdf->Cell(0, 10, 'Listado de Clientes', 0, 1, 'C');
                $pdf->Ln(5);
                $pdf->SetFont('helvetica', '', 7);

                $html = '<table border="1" cellpadding="3" cellspacing="0" nobr="true">';
                $html .= '<tr style="background-color:#E0E0E0; font-weight:bold;">
                            <th width="8%" align="center">ID Cliente</th><th width="30%">Nombre Completo</th>
                            <th width="15%">Tipo Cliente</th><th width="15%" align="right">Límite Crédito</th>
                            <th width="15%" align="right">Crédito Disp.</th><th width="17%" align="center">Fecha Registro</th>
                          </tr>';
                if (count($clientes_export) > 0) {
                    foreach ($clientes_export as $cli) {
                        $html .= '<tr>';
                        $html .= '<td align="center">' . $cli['idCliente'] . '</td>';
                        $html .= '<td>' . htmlspecialchars($cli['NombreCompletoPersona']) . '</td>';
                        $html .= '<td>' . htmlspecialchars($cli['TipoCliente']) . '</td>';
                        $html .= '<td align="right">' . htmlspecialchars(number_format((float)$cli['LimiteCredito'], 2)) . '</td>';
                        $html .= '<td align="right">' . htmlspecialchars(number_format((float)$cli['CreditoDisponible'], 2)) . '</td>';
                        $html .= '<td align="center">' . htmlspecialchars(date('d/m/Y', strtotime($cli['FechaRegistro']))) . '</td>';
                        $html .= '</tr>';
                    }
                } else { $html .= '<tr><td colspan="6" align="center">No hay clientes para mostrar.</td></tr>'; }
                $html .= '</table>';
                $pdf->writeHTML($html, true, false, true, false, '');
                if (ob_get_length()) ob_end_clean();
                $pdf->Output('clientes_'.date('Y-m-d_His').'.pdf', 'D');
                exit;
            } else { $mensaje_error = "Error: TCPDF no encontrado. No se pudo generar el PDF."; }
        }
    } catch (PDOException $e) { $mensaje_error = "Error al generar exportación: " . $e->getMessage(); }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($conn) && $conn && empty($mensaje_error_db)) {
    $accion = $_POST['accion'] ?? '';
    $terminoBusquedaActualAlPost = $terminoBusqueda;
    $nombreSPParaLog = 'No determinado';

    try {
        $conn->beginTransaction();
        error_log("PHP_DEBUG (clientes.php): Transacción iniciada para acción: " . $accion . " por Empleado ID: " . $idEmpleadoLogueadoParaAuditoria);

        if ($accion === 'guardar_cliente') {
            $idCliente = !empty($_POST['idClienteModal']) ? (int)$_POST['idClienteModal'] : null;
            $idPersonaForm = $_POST['idPersona'] ?? null;
            $tipoCliente = $_POST['tipoCliente'] ?? null;
            $limiteCreditoInput = $_POST['limiteCredito'] ?? '0';
            $creditoDisponibleInput = $_POST['creditoDisponible'] ?? '0';

            $limiteCredito = filter_var($limiteCreditoInput, FILTER_VALIDATE_FLOAT);
            $creditoDisponible = filter_var($creditoDisponibleInput, FILTER_VALIDATE_FLOAT);

            $errores_validacion = [];

            if (!$idCliente) { 
                if (empty($idPersonaForm) || !is_numeric($idPersonaForm) || (int)$idPersonaForm <= 0) {
                    $errores_validacion[] = "Debe seleccionar una persona válida.";
                } else {
                    $stmtCheckExist = $conn->prepare("SELECT idCliente FROM Clientes WHERE idPersona = :idPersona");
                    $stmtCheckExist->bindParam(':idPersona', $idPersonaForm, PDO::PARAM_INT);
                    $stmtCheckExist->execute();
                    if ($stmtCheckExist->fetchColumn()) {
                        $errores_validacion[] = "La persona seleccionada ya está registrada como cliente.";
                    }
                }
            }
            if (empty($tipoCliente) || !in_array($tipoCliente, ['Ordinario', 'Empleado'])) {
                $errores_validacion[] = "Debe seleccionar un tipo de cliente válido.";
            }
            if ($limiteCredito === false || $limiteCredito === null || $limiteCredito < 0) {
                $errores_validacion[] = "El límite de crédito debe ser un número igual o mayor a cero.";
            }
            if ($creditoDisponible === false || $creditoDisponible === null || $creditoDisponible < 0) {
                $errores_validacion[] = "El crédito disponible debe ser un número igual o mayor a cero.";
            }
            if ($limiteCredito !== false && $creditoDisponible !== false && $limiteCredito < $creditoDisponible) {
                 $errores_validacion[] = "El límite de crédito no puede ser menor que el crédito disponible.";
            }


            if (!empty($errores_validacion)) {
                $_SESSION['mensaje_error'] = implode("<br>", $errores_validacion);
                $_SESSION['form_data_error'] = $_POST;
                if ($conn->inTransaction()) $conn->rollBack();
                header('Location: clientes.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
                exit();
            }
            
            if (!empty($idEmpleadoLogueadoParaAuditoria) && is_numeric($idEmpleadoLogueadoParaAuditoria) && (int)$idEmpleadoLogueadoParaAuditoria > 0) {
                try {
                    $conn->exec("DELETE FROM InfoAuditoriaResponsable"); // Limpia por si acaso, antes de insertar la nueva.
                    $sqlSetupAudit = "INSERT INTO InfoAuditoriaResponsable (IdResponsable) VALUES (:id_responsable);";
                    $stmtAudit = $conn->prepare($sqlSetupAudit);
                    $stmtAudit->bindParam(':id_responsable', $idEmpleadoLogueadoParaAuditoria, PDO::PARAM_INT);
                    $stmtAudit->execute();
                    error_log("PHP_DEBUG (clientes.php): InfoAuditoriaResponsable configurada para IdResponsable: " . $idEmpleadoLogueadoParaAuditoria);
                } catch (PDOException $eAudit) {
                    error_log("PHP_WARNING (clientes.php): No se pudo configurar InfoAuditoriaResponsable. Empleado ID: {$idEmpleadoLogueadoParaAuditoria}. Error: " . $eAudit->getMessage());
                }
            } else {
                error_log("PHP_WARNING (clientes.php): ID de empleado para auditoría ('$idEmpleadoLogueadoParaAuditoria') es inválido. Auditoría NO configurada explícitamente, el trigger usará el default.");
            }


            if ($idCliente) { // Actualizando
                $nombreSPParaLog = "ActualizarCliente";
                $stmt = $conn->prepare("EXEC ActualizarCliente @idCliente = :idCliente, @TipoCliente = :tipoCliente, @LimiteCredito = :limiteCredito, @CreditoDisponible = :creditoDisponible");
                $stmt->bindParam(':idCliente', $idCliente, PDO::PARAM_INT);
            } else { // Insertando
                $nombreSPParaLog = "InsertarCliente";
                $stmt = $conn->prepare("EXEC InsertarCliente @idPersona = :idPersona, @TipoCliente = :tipoCliente, @LimiteCredito = :limiteCredito, @CreditoDisponible = :creditoDisponible");
                $stmt->bindParam(':idPersona', $idPersonaForm, PDO::PARAM_INT);
            }
            
            // Convertir a string para bindParam para decimales
            $limiteCredito_str = number_format((float)$limiteCredito, 2, '.', '');
            $creditoDisponible_str = number_format((float)$creditoDisponible, 2, '.', '');

            $stmt->bindParam(':tipoCliente', $tipoCliente, PDO::PARAM_STR);
            $stmt->bindParam(':limiteCredito', $limiteCredito_str, PDO::PARAM_STR);
            $stmt->bindParam(':creditoDisponible', $creditoDisponible_str, PDO::PARAM_STR);
            
            error_log("PHP_DEBUG (clientes.php): Ejecutando SP: {$nombreSPParaLog} con idCliente: {$idCliente}, idPersonaForm: {$idPersonaForm}, tipoCliente: {$tipoCliente}, limiteCredito: {$limiteCredito_str}, creditoDisponible: {$creditoDisponible_str}");
            $stmt->execute();
            $_SESSION['mensaje_exito'] = $idCliente ? "Cliente actualizado correctamente." : "Cliente agregado correctamente.";

        } elseif ($accion === 'eliminar_cliente') {
            $idClienteEliminar = $_POST['idClienteEliminar'] ?? null;
            if (!empty($idClienteEliminar) && is_numeric($idClienteEliminar)) {
                $idClienteEliminar = (int)$idClienteEliminar;
                $nombreSPParaLog = "EliminarCliente";

                $stmt = $conn->prepare("EXEC EliminarCliente @idCliente = :idCliente");
                $stmt->bindParam(':idCliente', $idClienteEliminar, PDO::PARAM_INT);
                $stmt->execute();
                
                $conn->commit();
                error_log("PHP_DEBUG (clientes.php): Transacción commitada para " . $nombreSPParaLog . " idCliente: " . $idClienteEliminar);
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Cliente eliminado correctamente.']);
                exit();
            } else {
                if ($conn->inTransaction()) $conn->rollBack();
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'ID de cliente no válido o no proporcionado.']);
                exit();
            }
        }

        if ($accion !== 'eliminar_cliente') {
            $conn->commit();
            error_log("PHP_DEBUG (clientes.php): Transacción commitada para acción: " . $accion);
        }
        if ($accion !== 'eliminar_cliente' && !headers_sent()) {
             header('Location: clientes.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
             exit();
        }

    } catch (PDOException $e) {
        if ($conn->inTransaction()) $conn->rollBack();
        
        $sqlErrorCode = $e->errorInfo[1] ?? null;
        $driverMessage = $e->errorInfo[2] ?? $e->getMessage();
        
        error_log("PHP_FATAL (clientes.php): PDOException en acción '$accion'. SP: '$nombreSPParaLog'. Empleado Auditoría: {$idEmpleadoLogueadoParaAuditoria}. Mensaje: " . $e->getMessage() . " | SQLSTATE: " . $e->getCode() . " | Driver Code: " . $sqlErrorCode . " | Driver Message: " . $driverMessage);
        
        $userMessage = "Error al procesar la solicitud del cliente. ";

        if (preg_match('/\[Microsoft\]\[ODBC Driver \d+ for SQL Server\]\[SQL Server\](.*?)(?:$| \[)/', $e->getMessage(), $matches)) {
            $cleanSqlMessage = trim($matches[1]);
            if (strpos($driverMessage, $cleanSqlMessage) === false) {
                 $userMessage = "Error de base de datos: " . htmlspecialchars($cleanSqlMessage);
            } else {
                 $userMessage = "Error de base de datos: " . htmlspecialchars($driverMessage);
            }
        } elseif ($sqlErrorCode == 2627 || $sqlErrorCode == 2601) { 
            $userMessage = "Error: La persona seleccionada ya es un cliente o hay un conflicto de datos únicos (ej. RFC duplicado si hubiera una restricción).";
        } elseif ($sqlErrorCode == 50000) { 
             $userMessage = "Error de validación: " . htmlspecialchars($driverMessage);
        } elseif ($sqlErrorCode == 547) { 
            $userMessage = "Error de referencia de datos (Cod: DB-547). Verifique los datos ingresados o la configuración de auditoría.";
        } elseif ($sqlErrorCode == 515) { 
             $userMessage = "Error: Un campo obligatorio está vacío o tiene un formato incorrecto (Cod: DB-515).";
        } elseif ($sqlErrorCode == 2812) { $userMessage = "Error: El procedimiento almacenado '$nombreSPParaLog' no fue encontrado (Cod: DB-2812).";}
        else { $userMessage .= "Consulte al administrador (Cod: DB-" . ($sqlErrorCode ?: 'desconocido') . "). Detalle: " . htmlspecialchars($driverMessage); }


        if ($accion === 'eliminar_cliente' && !headers_sent()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $userMessage]);
            exit();
        } else {
            $_SESSION['mensaje_error'] = $userMessage;
            $_SESSION['form_data_error'] = $_POST;
            if (!headers_sent()) {
                header('Location: clientes.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
                exit();
            }
        }
    } catch (Exception $e) { 
        if ($conn->inTransaction()) $conn->rollBack();
        error_log("PHP_FATAL (clientes.php): Exception general en acción '$accion'. Mensaje: " . $e->getMessage());
        $_SESSION['mensaje_error'] = "Error general inesperado: " . htmlspecialchars($e->getMessage());
        $_SESSION['form_data_error'] = $_POST;
        if (!headers_sent()) {
            header('Location: clientes.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
            exit();
        }
    }
}

// --- OBTENER DATOS PARA LA PÁGINA ---
if (isset($conn) && $conn && empty($mensaje_error_db)) {
    try {
        $sqlPersonasNoClientes = "SELECT p.idPersona, CONCAT(p.Nombres, ' ', p.Paterno, ' ', ISNULL(p.Materno, '')) AS NombreCompletoPersona
                                  FROM Personas p
                                  WHERE p.idPersona NOT IN (SELECT DISTINCT c.idPersona FROM Clientes c) 
                                  ORDER BY NombreCompletoPersona ASC";
        $stmtPersonas = $conn->query($sqlPersonasNoClientes);
        $listaPersonasNoClientes = $stmtPersonas->fetchAll(PDO::FETCH_ASSOC);
        if ($listaPersonasNoClientes === false) $listaPersonasNoClientes = [];


        $sqlClientes = "SELECT c.idCliente, c.idPersona,
                               CONCAT(p.Nombres, ' ', p.Paterno, ' ', ISNULL(p.Materno, '')) AS NombreCompletoPersona,
                               c.TipoCliente, c.LimiteCredito, c.CreditoDisponible, c.FechaRegistro,
                               p.RFC, p.Email, p.Telefono, p.Direccion, dbo.f_detalleCP(p.idCP) AS DetalleCP
                        FROM Clientes c
                        INNER JOIN Personas p ON c.idPersona = p.idPersona";
        $paramsClientes = [];
        if (!empty($terminoBusqueda)) {
            $likeTerminoBusqueda = '%' . $terminoBusqueda . '%';
            $sqlClientes .= " WHERE (p.Nombres LIKE :search_term OR p.Paterno LIKE :search_paterno OR p.RFC LIKE :search_rfc";
            if (is_numeric($terminoBusqueda)) {
                 $sqlClientes .= " OR c.idCliente = :id_cliente_search";
                 $paramsClientes[':id_cliente_search'] = (int)$terminoBusqueda;
            }
            $sqlClientes .= ")";
            $paramsClientes[':search_term'] = $likeTerminoBusqueda;
            $paramsClientes[':search_paterno'] = $likeTerminoBusqueda;
            $paramsClientes[':search_rfc'] = $likeTerminoBusqueda;
        }
        $sqlClientes .= " ORDER BY NombreCompletoPersona ASC";

        $stmtClientes = $conn->prepare($sqlClientes);
        $stmtClientes->execute($paramsClientes);
        $clientes = $stmtClientes->fetchAll(PDO::FETCH_ASSOC);
        if ($clientes === false) $clientes = [];

    } catch (PDOException $e) {
        $mensaje_error_db = "Error al obtener datos de clientes: " . $e->getMessage();
        error_log("DB_FETCH_ERROR (clientes.php): " . $e->getMessage());
        $clientes = []; 
        $listaPersonasNoClientes = [];
    }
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
        <?php echo $mensaje_error; // Los mensajes de error de BD ya vienen con htmlspecialchars si es necesario ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
 <?php if (!empty($mensaje_error_db)): ?>
    <div class="alert alert-danger" role="alert">
        <?php echo htmlspecialchars($mensaje_error_db); ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Listado de Clientes</h3>
        <div class="card-tools d-flex flex-wrap align-items-center gap-2">
             <form method="GET" action="clientes.php" class="input-group input-group-sm" style="max-width: 260px; flex: 1 1 200px;">
                <input type="text" name="buscar" class="form-control" placeholder="Buscar cliente..." value="<?php echo htmlspecialchars($terminoBusqueda); ?>">
                <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
            </form>
            <div class="btn-group">
                <button type="button" class="btn btn-sm btn-outline-success dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-file-earmark-arrow-down"></i> Exportar
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="clientes.php?export=csv&current_search=<?php echo urlencode($terminoBusqueda); ?>"><i class="bi bi-filetype-csv"></i> CSV</a></li>
                    <li><a class="dropdown-item" href="clientes.php?export=pdf&current_search=<?php echo urlencode($terminoBusqueda); ?>"><i class="bi bi-filetype-pdf"></i> PDF</a></li>
                </ul>
            </div>
            <button type="button" class="btn btn-primary btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#modalCliente" id="btnAbrirModalAgregarCliente">
                <i class="bi bi-person-plus-fill"></i> Agregar Cliente
            </button>
        </div>
    </div>
    <div class="card-body table-responsive p-0" style="max-height: 70vh;">
        <table id="tablaClientes" class="table table-hover table-striped table-head-fixed">
            <thead>
                <tr>
                    <th class="text-center" style="width: 5%;">ID Cliente</th>
                    <th style="width: 30%;">Nombre Completo</th>
                    <th style="width: 15%;">Tipo Cliente</th>
                    <th style="width: 12%;" class="text-end">Límite Crédito</th>
                    <th style="width: 12%;" class="text-end">Crédito Disp.</th>
                    <th style="width: 16%;" class="text-center">Fecha Registro</th>
                    <th class="text-center" style="width: 14%; white-space: nowrap;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (isset($clientes) && count($clientes) > 0): ?>
                    <?php foreach ($clientes as $cli): ?>
                        <tr>
                            <td class="text-center"><?php echo htmlspecialchars($cli['idCliente']); ?></td>
                            <td><?php echo htmlspecialchars($cli['NombreCompletoPersona']); ?></td>
                            <td><?php echo htmlspecialchars($cli['TipoCliente']); ?></td>
                            <td class="text-end">$<?php echo htmlspecialchars(number_format((float)$cli['LimiteCredito'], 2)); ?></td>
                            <td class="text-end">$<?php echo htmlspecialchars(number_format((float)$cli['CreditoDisponible'], 2)); ?></td>
                            <td class="text-center"><?php echo htmlspecialchars(date("d/m/Y", strtotime($cli['FechaRegistro']))); ?></td>
                            <td class="text-center">
                                <button class="btn btn-outline-secondary btn-sm btnVerCliente"
                                        title="Ver Detalles"
                                        data-idcliente="<?php echo htmlspecialchars($cli['idCliente']); ?>"
                                        data-nombre="<?php echo htmlspecialchars($cli['NombreCompletoPersona']); ?>"
                                        data-tipo="<?php echo htmlspecialchars($cli['TipoCliente']); ?>"
                                        data-limite="$<?php echo htmlspecialchars(number_format((float)$cli['LimiteCredito'], 2)); ?>"
                                        data-disponible="$<?php echo htmlspecialchars(number_format((float)$cli['CreditoDisponible'], 2)); ?>"
                                        data-registro="<?php echo htmlspecialchars(date('d/m/Y', strtotime($cli['FechaRegistro']))); ?>"
                                        data-rfc="<?php echo htmlspecialchars($cli['RFC'] ?? 'N/D'); ?>"
                                        data-email="<?php echo htmlspecialchars($cli['Email'] ?? 'N/D'); ?>"
                                        data-telefono="<?php echo htmlspecialchars($cli['Telefono'] ?? 'N/D'); ?>"
                                        data-direccion="<?php echo htmlspecialchars($cli['Direccion'] ?? 'N/D'); ?>"
                                        data-detallecp="<?php echo htmlspecialchars($cli['DetalleCP'] ?? 'N/D'); ?>"
                                        data-bs-toggle="modal" data-bs-target="#modalDetalleCliente">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <button class="btn btn-info btn-sm btnEditarCliente"
                                        title="Editar Cliente"
                                        data-idcliente="<?php echo htmlspecialchars($cli['idCliente']); ?>"
                                        data-idpersona="<?php echo htmlspecialchars($cli['idPersona']); ?>"
                                        data-nombrecompletopersona="<?php echo htmlspecialchars($cli['NombreCompletoPersona']); ?>"
                                        data-tipocliente="<?php echo htmlspecialchars($cli['TipoCliente']); ?>"
                                        data-limitecredito="<?php echo htmlspecialchars($cli['LimiteCredito']); ?>"
                                        data-creditodisponible="<?php echo htmlspecialchars($cli['CreditoDisponible']); ?>"
                                        data-bs-toggle="modal" data-bs-target="#modalCliente">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-danger btn-sm btnEliminarCliente"
                                        title="Eliminar Cliente"
                                        data-idcliente="<?php echo htmlspecialchars($cli['idCliente']); ?>"
                                        data-nombre="<?php echo htmlspecialchars($cli['NombreCompletoPersona']); ?>">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="text-center">No hay clientes registrados<?php echo !empty($terminoBusqueda) ? " que coincidan con su búsqueda ('".htmlspecialchars($terminoBusqueda)."')" : ""; ?>.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalCliente" tabindex="-1" aria-labelledby="modalClienteLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalClienteLabel">Agregar Cliente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="formCliente" method="POST" action="clientes.php<?php echo !empty($terminoBusqueda) ? '?buscar='.urlencode($terminoBusqueda) : ''; ?>">
                    <input type="hidden" name="idClienteModal" id="idClienteModal">
                    <input type="hidden" name="accion" value="guardar_cliente">

                    <div class="mb-3" id="campoPersonaSeleccionContainer">
                        <div id="campoPersonaSeleccionVisible">
                            <label for="idPersonaModal" class="form-label">Persona*</label>
                            <select class="form-select" id="idPersonaModal" name="idPersona">
                                <option value="">Seleccionar persona...</option>
                                <?php if (isset($listaPersonasNoClientes)): ?>
                                    <?php foreach ($listaPersonasNoClientes as $persona): ?>
                                        <option value="<?php echo htmlspecialchars($persona['idPersona']); ?>"
                                            <?php echo (isset($form_data_error['idPersona']) && $form_data_error['idPersona'] == $persona['idPersona']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($persona['NombreCompletoPersona']); ?> (ID: <?php echo htmlspecialchars($persona['idPersona']); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div id="personaAsociadaInfoContainer" style="display:none;">
                             <label class="form-label">Persona Asociada</label>
                             <p id="personaAsociadaInfo" class="form-control-plaintext"></p>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="tipoClienteModal" class="form-label">Tipo de Cliente*</label>
                            <select class="form-select" id="tipoClienteModal" name="tipoCliente" required>
                                <option value="">Seleccionar tipo...</option>
                                <option value="Ordinario" <?php echo ((isset($form_data_error['tipoCliente']) && $form_data_error['tipoCliente'] == 'Ordinario') || !isset($form_data_error['tipoCliente'])) ? 'selected' : ''; ?>>Ordinario</option>
                                <option value="Empleado" <?php echo (isset($form_data_error['tipoCliente']) && $form_data_error['tipoCliente'] == 'Empleado') ? 'selected' : ''; ?>>Empleado</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="limiteCreditoModal" class="form-label">Límite de Crédito*</label>
                            <input type="number" class="form-control" id="limiteCreditoModal" name="limiteCredito" 
                                   value="<?php echo htmlspecialchars($form_data_error['limiteCredito'] ?? '0.00'); ?>" required step="0.01" min="0">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="creditoDisponibleModal" class="form-label">Crédito Disponible*</label>
                            <input type="number" class="form-control" id="creditoDisponibleModal" name="creditoDisponible" 
                                   value="<?php echo htmlspecialchars($form_data_error['creditoDisponible'] ?? '0.00'); ?>" required step="0.01" min="0">
                        </div>
                    </div>
                    
                    <div id="errorValidacionClienteModal" class="text-danger mt-2 mb-3" style="min-height: 1.2em; font-weight: bold;"></div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar Cliente</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detalle Cliente -->
<div class="modal fade" id="modalDetalleCliente" tabindex="-1" aria-labelledby="modalDetalleClienteLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalDetalleClienteLabel"><i class="bi bi-person-lines-fill me-2"></i>Detalles del Cliente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center pb-3 mb-3 border-bottom gap-2">
                    <div>
                        <h5 class="mb-1 fw-bold" id="detCliNombre">—</h5>
                        <small class="text-muted">ID Cliente: <span id="detCliId">—</span></small>
                    </div>
                    <span class="badge bg-primary" id="detCliTipo">—</span>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <h6 class="text-uppercase text-muted small fw-bold mb-2">Crédito y Registro</h6>
                        <dl class="row mb-0 small">
                            <dt class="col-6 text-muted">Límite de Crédito</dt><dd class="col-6 fw-semibold" id="detCliLimite">—</dd>
                            <dt class="col-6 text-muted">Crédito Disponible</dt><dd class="col-6 fw-semibold text-success" id="detCliDisponible">—</dd>
                            <dt class="col-6 text-muted">Fecha de Registro</dt><dd class="col-6" id="detCliRegistro">—</dd>
                            <dt class="col-6 text-muted">RFC</dt><dd class="col-6" id="detCliRfc">—</dd>
                        </dl>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-uppercase text-muted small fw-bold mb-2">Contacto y Domicilio</h6>
                        <dl class="row mb-0 small">
                            <dt class="col-4 text-muted">Teléfono</dt><dd class="col-8" id="detCliTelefono">—</dd>
                            <dt class="col-4 text-muted">Email</dt><dd class="col-8" id="detCliEmail">—</dd>
                            <dt class="col-4 text-muted">Dirección</dt><dd class="col-8" id="detCliDireccion">—</dd>
                            <dt class="col-4 text-muted">Ubicación</dt><dd class="col-8" id="detCliCP">—</dd>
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
    document.querySelectorAll('.btnVerCliente').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('detCliNombre').textContent = this.dataset.nombre;
            document.getElementById('detCliId').textContent = this.dataset.idcliente;
            document.getElementById('detCliTipo').textContent = this.dataset.tipo;
            document.getElementById('detCliLimite').textContent = this.dataset.limite;
            document.getElementById('detCliDisponible').textContent = this.dataset.disponible;
            document.getElementById('detCliRegistro').textContent = this.dataset.registro;
            document.getElementById('detCliRfc').textContent = this.dataset.rfc;
            document.getElementById('detCliTelefono').textContent = this.dataset.telefono;
            document.getElementById('detCliEmail').textContent = this.dataset.email;
            document.getElementById('detCliDireccion').textContent = this.dataset.direccion;
            document.getElementById('detCliCP').textContent = this.dataset.detallecp;
        });
    });

    const modalClienteEl = document.getElementById('modalCliente');
    const modalCliente = modalClienteEl ? new bootstrap.Modal(modalClienteEl) : null;
    const formCliente = document.getElementById('formCliente');
    const modalClienteLabel = document.getElementById('modalClienteLabel');
    const idClienteModalInput = document.getElementById('idClienteModal');
    const errorValidacionDiv = document.getElementById('errorValidacionClienteModal');

    const idPersonaModalSelect = document.getElementById('idPersonaModal');
    const campoPersonaSeleccionVisibleDiv = document.getElementById('campoPersonaSeleccionVisible');
    const personaAsociadaInfoContainerDiv = document.getElementById('personaAsociadaInfoContainer');
    const personaAsociadaInfoP = document.getElementById('personaAsociadaInfo');
    
    const tipoClienteModalSelect = document.getElementById('tipoClienteModal');
    const limiteCreditoModalInput = document.getElementById('limiteCreditoModal');
    const creditoDisponibleModalInput = document.getElementById('creditoDisponibleModal');
    const listaPersonasNoClientesJS = <?php echo json_encode($listaPersonasNoClientes ?? []); ?>;


    function repopulatePersonasSelect(selectElement, personasList, selectedValue = null) {
        if (!selectElement) return;
        selectElement.innerHTML = '<option value="">Seleccionar persona...</option>';
        personasList.forEach(persona => {
            const option = document.createElement('option');
            option.value = persona.idPersona;
            option.textContent = `${persona.NombreCompletoPersona} (ID: ${persona.idPersona})`;
            if (selectedValue && persona.idPersona == selectedValue) {
                option.selected = true;
            }
            selectElement.appendChild(option);
        });
    }

    function resetModalFormCliente() {
        if(formCliente) formCliente.reset();
        if(idClienteModalInput) idClienteModalInput.value = '';
        if(errorValidacionDiv) errorValidacionDiv.innerHTML = '';
        document.querySelectorAll('#formCliente .is-invalid').forEach(el => el.classList.remove('is-invalid'));
        
        if(campoPersonaSeleccionVisibleDiv) campoPersonaSeleccionVisibleDiv.style.display = 'block';
        if(personaAsociadaInfoContainerDiv) personaAsociadaInfoContainerDiv.style.display = 'none';
        if(personaAsociadaInfoP) personaAsociadaInfoP.textContent = '';
        if(idPersonaModalSelect) {
            repopulatePersonasSelect(idPersonaModalSelect, listaPersonasNoClientesJS);
            idPersonaModalSelect.disabled = false;
        }
        
        if(limiteCreditoModalInput) limiteCreditoModalInput.value = '0.00';
        if(creditoDisponibleModalInput) creditoDisponibleModalInput.value = '0.00';
        if(tipoClienteModalSelect) tipoClienteModalSelect.value = 'Ordinario'; // Default

        const actionBase = 'clientes.php';
        const currentSearch = new URLSearchParams(window.location.search).get('buscar');
        if(formCliente) formCliente.action = currentSearch ? `${actionBase}?buscar=${encodeURIComponent(currentSearch)}` : actionBase;
    }

    const btnAbrirModalAgregar = document.getElementById('btnAbrirModalAgregarCliente');
    if(btnAbrirModalAgregar) {
        btnAbrirModalAgregar.addEventListener('click', function() {
            if(modalClienteLabel) modalClienteLabel.textContent = 'Agregar Cliente';
            resetModalFormCliente();
        });
    }

    document.querySelectorAll('.btnEditarCliente').forEach(button => {
        button.addEventListener('click', function() {
            resetModalFormCliente(); 
            if(modalClienteLabel) modalClienteLabel.textContent = 'Editar Cliente';

            idClienteModalInput.value = this.dataset.idcliente;
            
            // Ocultar select de persona y mostrar la información de la persona fija.
            if(campoPersonaSeleccionVisibleDiv) campoPersonaSeleccionVisibleDiv.style.display = 'none';
            if(idPersonaModalSelect) idPersonaModalSelect.disabled = true; // Deshabilitar por si acaso
            if(personaAsociadaInfoContainerDiv) personaAsociadaInfoContainerDiv.style.display = 'block';
            if(personaAsociadaInfoP) {
                 personaAsociadaInfoP.textContent = `${this.dataset.nombrecompletopersona} (ID Persona: ${this.dataset.idpersona})`;
            }
            
            tipoClienteModalSelect.value = this.dataset.tipocliente;
            limiteCreditoModalInput.value = parseFloat(this.dataset.limitecredito || 0).toFixed(2);
            creditoDisponibleModalInput.value = parseFloat(this.dataset.creditodisponible || 0).toFixed(2);
        });
    });
    
    <?php if (!empty($form_data_error) && !empty($mensaje_error)): ?>
    if(modalCliente) {
        const idClienteError = <?php echo json_encode($form_data_error['idClienteModal'] ?? ''); ?>;
        
        if(idClienteError) { 
            if(modalClienteLabel) modalClienteLabel.textContent = 'Editar Cliente (Corregir Errores)';
            if(idClienteModalInput) idClienteModalInput.value = idClienteError;

            if(campoPersonaSeleccionVisibleDiv) campoPersonaSeleccionVisibleDiv.style.display = 'none';
            if(idPersonaModalSelect) idPersonaModalSelect.disabled = true;
            if(personaAsociadaInfoContainerDiv) personaAsociadaInfoContainerDiv.style.display = 'block';
            if(personaAsociadaInfoP) {
               
                 const nombrePersonaOriginal = document.querySelector(`.btnEditarCliente[data-idcliente="${idClienteError}"]`)?.dataset.nombrecompletopersona || 'Información no disponible';
                 const idPersonaOriginal = <?php echo json_encode($form_data_error['idPersonaOriginalParaEdicion'] ?? 'ID no disponible'); ?>; // Necesitarías pasar esto desde PHP si idPersona no está en el form de edición
                 personaAsociadaInfoP.textContent = `${nombrePersonaOriginal} (ID Persona: ${idPersonaOriginal})`;
            }

        } else { 
             if(modalClienteLabel) modalClienteLabel.textContent = 'Agregar Cliente (Corregir Errores)';
             resetModalFormCliente(); // Resetea a estado de agregar
             if(idPersonaModalSelect && <?php echo json_encode(isset($form_data_error['idPersona'])); ?>) {
                 idPersonaModalSelect.value = <?php echo json_encode($form_data_error['idPersona'] ?? ''); ?>;
             }
        }
        
        if (tipoClienteModalSelect && <?php echo json_encode(isset($form_data_error['tipoCliente'])); ?>) {
            tipoClienteModalSelect.value = <?php echo json_encode($form_data_error['tipoCliente'] ?? ''); ?>;
        }
        if (limiteCreditoModalInput && <?php echo json_encode(isset($form_data_error['limiteCredito'])); ?>) {
            limiteCreditoModalInput.value = <?php echo json_encode($form_data_error['limiteCredito'] ?? '0.00'); ?>;
        }
        if (creditoDisponibleModalInput && <?php echo json_encode(isset($form_data_error['creditoDisponible'])); ?>) {
            creditoDisponibleModalInput.value = <?php echo json_encode($form_data_error['creditoDisponible'] ?? '0.00'); ?>;
        }

        if (errorValidacionDiv) errorValidacionDiv.innerHTML = <?php echo json_encode($mensaje_error); // El mensaje de error ya está sanitizado si es necesario ?>;
        modalCliente.show();
    }
    <?php endif; ?>

    if (formCliente) {
        formCliente.addEventListener('submit', function(event) {
            let isValid = true;
            let errorMessages = [];
            if(errorValidacionDiv) errorValidacionDiv.innerHTML = '';
            document.querySelectorAll('#formCliente .is-invalid').forEach(el => el.classList.remove('is-invalid'));

            const isEditing = !!(idClienteModalInput && idClienteModalInput.value);

            if (!isEditing && idPersonaModalSelect && !idPersonaModalSelect.value) {
                isValid = false; errorMessages.push('Debe seleccionar una persona.');
                idPersonaModalSelect.classList.add('is-invalid');
            }
            if (!tipoClienteModalSelect.value) {
                isValid = false; errorMessages.push('Seleccione un tipo de cliente.');
                tipoClienteModalSelect.classList.add('is-invalid');
            }
            const limiteCredito = parseFloat(limiteCreditoModalInput.value);
            if (isNaN(limiteCredito) || limiteCredito < 0) {
                isValid = false; errorMessages.push('El límite de crédito debe ser un número igual o mayor a cero.');
                limiteCreditoModalInput.classList.add('is-invalid');
            }
            const creditoDisp = parseFloat(creditoDisponibleModalInput.value);
            if (isNaN(creditoDisp) || creditoDisp < 0) {
                isValid = false; errorMessages.push('El crédito disponible debe ser un número igual o mayor a cero.');
                creditoDisponibleModalInput.classList.add('is-invalid');
            }
            if (!isNaN(limiteCredito) && !isNaN(creditoDisp) && limiteCredito < creditoDisp) {
                isValid = false; errorMessages.push('El límite de crédito no puede ser menor al crédito disponible.');
                limiteCreditoModalInput.classList.add('is-invalid');
                creditoDisponibleModalInput.classList.add('is-invalid');
            }
            
            if (!isValid) {
                event.preventDefault();
                if(errorValidacionDiv) errorValidacionDiv.innerHTML = errorMessages.join('<br>');
            }
        });
    }

    document.querySelectorAll('.btnEliminarCliente').forEach(button => {
        button.addEventListener('click', function() {
            const idCliente = this.dataset.idcliente;
            const nombreCliente = this.dataset.nombre;

            Swal.fire({
                title: '¿Estás seguro?',
                html: `Se eliminará el cliente "<strong>${htmlspecialchars(nombreCliente)}</strong>".<br>¡Esta acción no se puede revertir!`,
                icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6', confirmButtonText: 'Sí, ¡eliminar!', cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('accion', 'eliminar_cliente');
                    formData.append('idClienteEliminar', idCliente);
                    const currentSearch = new URLSearchParams(window.location.search).get('buscar');
                    const fetchUrl = 'clientes.php' + (currentSearch ? '?buscar=' + encodeURIComponent(currentSearch) : '');

                    fetch(fetchUrl, { method: 'POST', body: formData })
                    .then(response => {
                        if (!response.ok) { 
                             return response.json().then(errData => {
                                throw new Error(errData.message || `Error del servidor: ${response.status}`);
                             });
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            Swal.fire('¡Eliminado!', data.message, 'success').then(() => { window.location.reload(); });
                        } else {
                            Swal.fire('Error', data.message || 'No se pudo eliminar el cliente.', 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error en fetch al eliminar:', error);
                        Swal.fire('Error de Red', error.message || 'Hubo un problema con la solicitud.', 'error');
                    });
                }
            });
        });
    });

    function htmlspecialchars(str) { 
        if (typeof str !== 'string') return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return str.replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    const autoDismissAlerts = document.querySelectorAll('.alert-fixed.alert-dismissible');
    autoDismissAlerts.forEach(alert => {
        setTimeout(() => {
            const alertInstance = bootstrap.Alert.getInstance(alert);
            if (alertInstance) {
                alertInstance.close();
            }
        }, alert.classList.contains('alert-danger') ? 10000 : 7000); 
    });
});
</script>
<style>
.img-circle.img-sm { width: 2.5rem; height: 2.5rem; object-fit: cover; }
.alert-fixed {
    position: fixed;
    top: 1rem; 
    right: 1rem;
    z-index: 1055; 
    min-width: 300px;
    box-shadow: 0 0.5rem 1rem rgba(0,0,0,.15);
}
.table th.text-end, .table td.text-end { text-align: right !important; }
.form-control-plaintext { padding-top: 0.375rem; padding-bottom: 0.375rem; }
</style>