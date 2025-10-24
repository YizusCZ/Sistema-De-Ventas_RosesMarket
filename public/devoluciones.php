<?php
session_start();
include_once '../config.php'; 

$usuarioEnSesion = $_SESSION['usuario'] ?? null;
$idEmpleadoSesion = $_SESSION['id_Empleado'] ?? null;
$idUsuarioSistema = $_SESSION['id_Usuario'] ?? null; 

$redirectToLogin = false;
if ($usuarioEnSesion === null) {
    error_log("PHP_AUTH_FAIL (devoluciones.php): \$_SESSION['usuario'] no está establecido.");
    $redirectToLogin = true;
} elseif ($idEmpleadoSesion === null || !is_numeric($idEmpleadoSesion) || (int)$idEmpleadoSesion <= 0) {
    error_log("PHP_AUTH_FAIL (devoluciones.php): \$_SESSION['id_Empleado'] es inválido. Usuario: " . ($usuarioEnSesion ?? 'N/A'));
    $redirectToLogin = true;
} elseif ($idUsuarioSistema === null || !is_numeric($idUsuarioSistema) || (int)$idUsuarioSistema <= 0) {
    error_log("PHP_AUTH_FAIL (devoluciones.php): \$_SESSION['id_Usuario'] es inválido. Usuario: " . ($usuarioEnSesion ?? 'N/A'));
    $redirectToLogin = true;
}

if ($redirectToLogin) {
    $_SESSION['mensaje_login_error'] = "Acceso denegado. Su sesión es inválida o ha expirado. Por favor, inicie sesión.";
    header('Location: pagina_login.php'); 
    exit();
}

$rolUsuario = isset($_SESSION['rol']) ? htmlspecialchars($_SESSION['rol']) : 'Rol no definido';

$nombreUsuario = htmlspecialchars($usuarioEnSesion);
$rolUsuarioActual = htmlspecialchars($_SESSION['rol'] ?? 'Rol no definido');
$idEmpleadoOperador = (int)$idEmpleadoSesion; 
$imagenUsuario = $_SESSION['ruta_imagen_usuario'] ?? '../public/images/default-avatar.png';
if (!file_exists($imagenUsuario) || empty($_SESSION['ruta_imagen_usuario'])) {
    $imagenUsuario = '../public/images/default-avatar.png';
}
$logoEmpresaSmall = $_SESSION['ruta_logo_small'] ?? '../public/images/logo.png';
$logoEmpresaText = "Roses Market";

$devoluciones = []; 
$paginaTitulo = "Gestión de Devoluciones";
$breadcrumbActual = "Devoluciones";
$currentPage = basename($_SERVER['PHP_SELF']);
$mensaje_exito = $_SESSION['mensaje_exito'] ?? '';
$mensaje_error = $_SESSION['mensaje_error'] ?? '';
$mensaje_error_db = '';
$form_data_error = $_SESSION['form_data_error'] ?? [];

unset($_SESSION['mensaje_exito'], $_SESSION['mensaje_error'], $_SESSION['form_data_error']);

if (!isset($conn) || !$conn) {
    if (empty($mensaje_error_db)) { 
        $mensaje_error_db = "Error crítico: No se pudo establecer la conexión con la base de datos.";
    }
    error_log("FATAL_ERROR (devoluciones.php): \$conn no está establecido o es inválido.");
}

$terminoBusqueda = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';

if (isset($conn) && $conn && isset($_GET['export']) && empty($mensaje_error_db)) {
    $export_type = $_GET['export'];
    $export_search = $_GET['current_search'] ?? $terminoBusqueda; 

    $sqlExport = "SELECT ld.idLogDevolucion, ld.idVenta, ld.Fecha AS FechaDevolucion, 
                         CONCAT(pers.Nombres, ' ', pers.Paterno, ISNULL(' ' + pers.Materno, '')) AS NombreEmpleado, 
                         prod.Nombre AS NombreProducto, ld.Cantidad AS CantidadDevuelta,
                         ld.TotalDevuelto, ld.Motivo
                  FROM LOG_DEVOLUCIONES ld
                  JOIN Empleados emp ON ld.idEmpleado = emp.idEmpleado
                  JOIN Personas pers ON emp.idPersona = pers.idPersona 
                  LEFT JOIN Productos prod ON ld.idProducto = prod.idProducto";
    $paramsExport = [];
    if (!empty($export_search)) {
        $likeExportSearch = '%' . $export_search . '%';
        $conditionsExport = [];
        $conditionsExport[] = "CAST(ld.idVenta AS VARCHAR(10)) LIKE :search_idventa_exp";
        $paramsExport[':search_idventa_exp'] = $likeExportSearch;
        $conditionsExport[] = "pers.Nombres LIKE :search_emp_nombres_exp";
        $paramsExport[':search_emp_nombres_exp'] = $likeExportSearch;
        $conditionsExport[] = "pers.Paterno LIKE :search_emp_paterno_exp";
        $paramsExport[':search_emp_paterno_exp'] = $likeExportSearch;
        $conditionsExport[] = "ISNULL(prod.Nombre, '') LIKE :search_prod_nombre_exp"; 
        $paramsExport[':search_prod_nombre_exp'] = $likeExportSearch;
        $conditionsExport[] = "ld.Motivo LIKE :search_motivo_exp";
        $paramsExport[':search_motivo_exp'] = $likeExportSearch;
        if (is_numeric($export_search)) {
            $conditionsExport[] = "ld.idLogDevolucion = :search_idlog_exp_exact";
            $paramsExport[':search_idlog_exp_exact'] = (int)$export_search;
        }
        $sqlExport .= " WHERE (" . implode(" OR ", $conditionsExport) . ")";
    }
    $sqlExport .= " ORDER BY ld.Fecha DESC, ld.idLogDevolucion DESC";
    
    try {
        $stmtExport = $conn->prepare($sqlExport);
        $stmtExport->execute($paramsExport);
        $devoluciones_export = $stmtExport->fetchAll(PDO::FETCH_ASSOC);

        if ($export_type === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=historial_devoluciones_' . date('Y-m-d_His') . '.csv');
            $output = fopen('php://output', 'w');
            fputs($output, "\xEF\xBB\xBF"); 
            fputcsv($output, ['ID Log', 'ID Venta', 'Fecha Devolución', 'Empleado', 'Producto', 'Cant. Dev.', 'Total Dev.', 'Motivo']);
            foreach ($devoluciones_export as $dev) {
                fputcsv($output, [
                    $dev['idLogDevolucion'], $dev['idVenta'], date('d/m/Y H:i', strtotime($dev['FechaDevolucion'])), $dev['NombreEmpleado'],
                    $dev['NombreProducto'] ?? 'N/A (Dev. Total)', $dev['CantidadDevuelta'], number_format((float)$dev['TotalDevuelto'], 2), $dev['Motivo']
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
                $pdf->SetTitle('Historial de Devoluciones - ' . htmlspecialchars($logoEmpresaText));
                $logoPathForPdf = realpath($logoEmpresaSmall);
                if (!$logoPathForPdf || !file_exists($logoPathForPdf)) {
                    $logoPathForPdf = '';
                    error_log("PHP_WARNING (devoluciones.php PDF): Logo no encontrado en " . $logoEmpresaSmall);
                }
                $pdf->SetHeaderData(
                    $logoPathForPdf ? basename($logoPathForPdf) : '', 10,
                    'Historial de Devoluciones - ' . htmlspecialchars($logoEmpresaText),
                    "Generado por: " . htmlspecialchars($nombreUsuario) . "\nFecha: " . date('d/m/Y H:i:s'),
                    array(0,64,255), array(0,64,128)
                );
                $pdf->setFooterData(array(0,64,0), array(0,64,128));
                $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
                $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
                $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
                $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);
                $pdf->AddPage();
                $pdf->SetFont('helvetica', 'B', 12);
                $pdf->Cell(0, 10, 'Historial de Devoluciones', 0, 1, 'C');
                $pdf->Ln(4);
                $pdf->SetFont('helvetica', '', 6.5); 
                $html = '<table border="1" cellpadding="2" cellspacing="0" nobr="true">';
                $html .= '<tr style="background-color:#E0E0E0; font-weight:bold;">
                            <th width="5%" align="center">ID Log</th><th width="6%" align="center">ID Venta</th><th width="9%" align="center">Fecha</th>
                            <th width="15%">Empleado</th><th width="20%">Producto</th>
                            <th width="7%" align="center">Cant. Dev.</th><th width="9%" align="right">Total Dev.</th><th width="29%">Motivo</th>
                          </tr>';
                if (count($devoluciones_export) > 0) {
                    foreach ($devoluciones_export as $dev) {
                        $fechaDev = $dev['FechaDevolucion'] ? date('d/m/Y H:i', strtotime($dev['FechaDevolucion'])) : 'N/A';
                        $html .= '<tr>
                                    <td align="center">' . $dev['idLogDevolucion'] . '</td>
                                    <td align="center">' . $dev['idVenta'] . '</td>
                                    <td align="center">' . $fechaDev . '</td>
                                    <td>' . htmlspecialchars($dev['NombreEmpleado']) . '</td>
                                    <td>' . htmlspecialchars($dev['NombreProducto'] ?? 'N/A (Dev. Total)') . '</td>
                                    <td align="center">' . $dev['CantidadDevuelta'] . '</td>
                                    <td align="right">' . number_format((float)$dev['TotalDevuelto'], 2) . '</td>
                                    <td>' . htmlspecialchars($dev['Motivo']) . '</td>
                                  </tr>';
                    }
                } else {
                    $html .= '<tr><td colspan="8" align="center">No hay devoluciones para mostrar.</td></tr>';
                }
                $html .= '</table>';
                $pdf->writeHTML($html, true, false, true, false, '');
                if (ob_get_length()) ob_end_clean();
                $pdf->Output('historial_devoluciones_'.date('Y-m-d_His').'.pdf', 'D');
                exit;
            } else {
                $_SESSION['mensaje_error'] = "Error: No se encontró la biblioteca TCPDF.";
                header('Location: devoluciones.php' . (!empty($export_search) ? '?buscar='.urlencode($export_search) : ''));
                exit;
            }
        }
    } catch (PDOException $e) {
        error_log("Error durante la exportación de devoluciones: " . $e->getMessage() . " SQL: " . $sqlExport . " Params: " . print_r($paramsExport, true));
        $_SESSION['mensaje_error'] = "Error al generar el archivo de exportación. Consulte el log del servidor.";
        header('Location: devoluciones.php' . (!empty($export_search) ? '?buscar='.urlencode($export_search) : ''));
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($conn) && $conn && empty($mensaje_error_db)) {
    $accion = $_POST['accion_devolucion'] ?? '';
    $terminoBusquedaActualAlPost = $terminoBusqueda; 
    $nombreSPParaLog = 'No determinado';

    try {
        $conn->beginTransaction();
        
        if ($accion === 'registrar_devolucion') {
            $tipoDevolucion = $_POST['tipoDevolucionModal'] ?? '';
            $idVenta = filter_var($_POST['idVentaModal'], FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);
            $motivo = trim($_POST['motivoModal'] ?? '');

            $errores_validacion = [];
            if (empty($idVenta)) { $errores_validacion[] = "El ID de la Venta es obligatorio y debe ser un número."; }
            if (empty($motivo)) { $errores_validacion[] = "El Motivo de la devolución es obligatorio."; }
            if (empty($tipoDevolucion) || !in_array($tipoDevolucion, ['total', 'parcial'])) { $errores_validacion[] = "Debe seleccionar un tipo de devolución válido."; }

            $idProducto = null; $cantidadDevolver = null;
            if ($tipoDevolucion === 'parcial') {
                $idProducto = filter_var($_POST['idProductoModal'], FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);
                $cantidadDevolver = filter_var($_POST['cantidadModal'], FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);
                if (empty($idProducto)) { $errores_validacion[] = "El ID del Producto es obligatorio para devoluciones parciales."; }
                if (empty($cantidadDevolver) || $cantidadDevolver <= 0) { $errores_validacion[] = "La Cantidad a devolver debe ser > 0 para devoluciones parciales."; }
            }

            if (!empty($errores_validacion)) {
                $_SESSION['mensaje_error'] = implode("<br>", $errores_validacion);
                $_SESSION['form_data_error'] = $_POST; 
                if ($conn->inTransaction()) $conn->rollBack();
                header('Location: devoluciones.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
                exit();
            }

            if ($tipoDevolucion === 'total') {
                $nombreSPParaLog = "sp_DevolucionTotal"; 
                $stmt = $conn->prepare("EXEC sp_DevolucionTotal @idVenta = :idVenta, @idEmpleado = :idEmpleado, @Motivo = :motivo");
                $stmt->bindParam(':idVenta', $idVenta, PDO::PARAM_INT);
                $stmt->bindParam(':idEmpleado', $idEmpleadoOperador, PDO::PARAM_INT);
                $stmt->bindParam(':motivo', $motivo, PDO::PARAM_STR);
            } elseif ($tipoDevolucion === 'parcial') {
                $nombreSPParaLog = "sp_DevolucionParcial"; 
                $stmt = $conn->prepare("EXEC sp_DevolucionParcial @idVenta = :idVenta, @idProducto = :idProducto, @Cantidad = :cantidad, @idEmpleado = :idEmpleado, @Motivo = :motivo");
                $stmt->bindParam(':idVenta', $idVenta, PDO::PARAM_INT);
                $stmt->bindParam(':idProducto', $idProducto, PDO::PARAM_INT);
                $stmt->bindParam(':cantidad', $cantidadDevolver, PDO::PARAM_INT);
                $stmt->bindParam(':idEmpleado', $idEmpleadoOperador, PDO::PARAM_INT);
                $stmt->bindParam(':motivo', $motivo, PDO::PARAM_STR);
            }
            
            $stmt->execute();
            $_SESSION['mensaje_exito'] = "Devolución registrada correctamente.";
        
        } else {
            if ($conn->inTransaction()) $conn->rollBack();
            $_SESSION['mensaje_error'] = "Acción no válida.";
            header('Location: devoluciones.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
            exit();
        }
        
        $conn->commit();
        
        if (!headers_sent()) {
             header('Location: devoluciones.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
             exit();
        }

    } catch (PDOException $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        
        $sqlErrorCode = $e->errorInfo[1] ?? 'N/A';
        $sqlErrorMessage = $e->errorInfo[2] ?? $e->getMessage();

        error_log("PHP_FATAL (devoluciones.php): PDOException en acción: $accion. SP: $nombreSPParaLog. Msg: " . $e->getMessage() .
                     " | SQLSTATE: " . $e->getCode() . " | Driver Code: " . $sqlErrorCode . " | Driver Msg: " . $sqlErrorMessage);
        
        $userMessage = "Error al procesar la devolución: ";
        if ($sqlErrorCode == 50000) { 
            $userMessage .= htmlspecialchars($sqlErrorMessage); 
        } else {
            $userMessage .= "Ocurrió un problema con la base de datos. Consulte al administrador.";
        }
        
        $_SESSION['mensaje_error'] = $userMessage;
        $_SESSION['form_data_error'] = $_POST; 
        if (!headers_sent()) {
            header('Location: devoluciones.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
            exit();
        }
    }
}

if (isset($conn) && $conn && empty($mensaje_error_db)) { 
    try {
        $sqlDevoluciones = "SELECT ld.idLogDevolucion, ld.idVenta, ld.Fecha AS FechaDevolucion, 
                                   CONCAT(pers.Nombres, ' ', pers.Paterno, ISNULL(' ' + pers.Materno, '')) AS NombreCompletoEmpleado, 
                                   p.Nombre AS NombreProducto, ld.Cantidad AS CantidadDevuelta,
                                   ld.TotalDevuelto, ld.Motivo
                            FROM LOG_DEVOLUCIONES ld
                            JOIN Empleados e ON ld.idEmpleado = e.idEmpleado
                            JOIN Personas pers ON e.idPersona = pers.idPersona 
                            LEFT JOIN Productos p ON ld.idProducto = p.idProducto"; 
        
        $paramsDevoluciones = [];
        if (!empty($terminoBusqueda)) {
            $likeTerminoBusqueda = '%' . $terminoBusqueda . '%';
            $conditions = [];
            $conditions[] = "CAST(ld.idVenta AS VARCHAR(10)) LIKE :search_idventa_main";
            $paramsDevoluciones[':search_idventa_main'] = $likeTerminoBusqueda;
            $conditions[] = "CONCAT(pers.Nombres, ' ', pers.Paterno, ISNULL(' ' + pers.Materno, '')) LIKE :search_emp_nombre_main";
            $paramsDevoluciones[':search_emp_nombre_main'] = $likeTerminoBusqueda;
            $conditions[] = "ISNULL(p.Nombre, '') LIKE :search_prod_nombre_main";
            $paramsDevoluciones[':search_prod_nombre_main'] = $likeTerminoBusqueda;
            $conditions[] = "ld.Motivo LIKE :search_motivo_main";
            $paramsDevoluciones[':search_motivo_main'] = $likeTerminoBusqueda;
            if (is_numeric($terminoBusqueda)) {
                 $conditions[] = "ld.idLogDevolucion = :search_idlog_main_exact";
                 $paramsDevoluciones[':search_idlog_main_exact'] = (int)$terminoBusqueda;
            }
            if (!empty($conditions)) {
                $sqlDevoluciones .= " WHERE (" . implode(" OR ", $conditions) . ")";
            }
        }
        $sqlDevoluciones .= " ORDER BY ld.Fecha DESC, ld.idLogDevolucion DESC";

        $stmtDevoluciones = $conn->prepare($sqlDevoluciones);
        $stmtDevoluciones->execute($paramsDevoluciones);
        $devoluciones = $stmtDevoluciones->fetchAll(PDO::FETCH_ASSOC);
        


    } catch (PDOException $e) {
        $current_error = !empty($mensaje_error_db) ? $mensaje_error_db . " " : '';
        $mensaje_error_db = $current_error . "Error al cargar el historial de devoluciones: " . htmlspecialchars($e->getMessage());
        error_log("DB_FETCH_ERROR (devoluciones.php): " . $e->getMessage() . " SQL: " . $sqlDevoluciones . " Params: " . print_r($paramsDevoluciones, true));
    }
} elseif (empty($mensaje_error_db)) { 
    $mensaje_error_db = "No hay conexión a la base de datos para cargar el historial de devoluciones.";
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
    <div class="alert alert-danger alert-dismissible fade show" role="alert"> <?php echo htmlspecialchars($mensaje_error_db); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Historial de Devoluciones</h3>
        <div class="card-tools d-flex align-items-center">
            <form method="GET" action="devoluciones.php" class="input-group input-group-sm me-3" style="width: 250px;">
                <input type="text" name="buscar" class="form-control float-right" placeholder="Buscar en devoluciones..." value="<?php echo htmlspecialchars($terminoBusqueda); ?>">
                <div class="input-group-append">
                    <button type="submit" class="btn btn-default"><i class="bi bi-search"></i></button>
                </div>
            </form>
            <div class="btn-group me-2">
                <button type="button" class="btn btn-sm btn-outline-info dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-file-earmark-arrow-down"></i> Exportar
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="devoluciones.php?export=csv&current_search=<?php echo urlencode($terminoBusqueda); ?>"><i class="bi bi-filetype-csv"></i> CSV</a></li>
                    <li><a class="dropdown-item" href="devoluciones.php?export=pdf&current_search=<?php echo urlencode($terminoBusqueda); ?>"><i class="bi bi-filetype-pdf"></i> PDF</a></li>
                </ul>
            </div>
            <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#modalRegistrarDevolucion">
                <i class="bi bi-arrow-return-left"></i> Registrar Devolución
            </button>
        </div>
    </div>
    <div class="card-body table-responsive p-0" style="max-height: 600px;">
        <table id="tablaDevoluciones" class="table table-hover table-striped table-head-fixed text-nowrap">
            <thead>
                <tr>
                    <th class="text-center" style="width: 5%;">ID Log</th>
                    <th class="text-center" style="width: 7%;">ID Venta</th>
                    <th style="width: 10%;">Fecha</th>
                    <th style="width: 15%;">Empleado</th>
                    <th style="width: 20%;">Producto Devuelto</th>
                    <th class="text-center" style="width: 8%;">Cant.</th>
                    <th class="text-end" style="width: 10%;">Total Dev.</th>
                    <th style="width: 25%;">Motivo</th>
                </tr>
            </thead>
            <tbody>
                <?php if (isset($devoluciones) && is_array($devoluciones) && count($devoluciones) > 0): ?>
                    <?php foreach ($devoluciones as $dev): ?>
                        <tr>
                            <td class="text-center"><?php echo htmlspecialchars($dev['idLogDevolucion']); ?></td>
                            <td class="text-center"><?php echo htmlspecialchars($dev['idVenta']); ?></td>
                            <td><?php echo htmlspecialchars(date("d/m/Y H:i", strtotime($dev['FechaDevolucion']))); ?></td>
                            <td><?php echo htmlspecialchars($dev['NombreCompletoEmpleado']); ?></td>
                            <td><?php echo htmlspecialchars($dev['NombreProducto'] ?? 'N/A (Devolución Total)'); ?></td>
                            <td class="text-center"><?php echo htmlspecialchars($dev['CantidadDevuelta']); ?></td>
                            <td class="text-end">$<?php echo htmlspecialchars(number_format((float)$dev['TotalDevuelto'], 2)); ?></td>
                            <td><?php echo htmlspecialchars($dev['Motivo']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php elseif (empty($mensaje_error_db)):  ?>
                    <tr><td colspan="8" class="text-center">No hay devoluciones registradas<?php echo !empty($terminoBusqueda) ? " que coincidan con su búsqueda ('".htmlspecialchars($terminoBusqueda)."')" : ""; ?>.</td></tr>
                <?php else:  ?>
                     <tr><td colspan="8" class="text-center">No se pudieron cargar los datos de devoluciones.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalRegistrarDevolucion" tabindex="-1" aria-labelledby="modalRegistrarDevolucionLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg"> 
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalRegistrarDevolucionLabel">Registrar Nueva Devolución</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="formRegistrarDevolucion" method="POST" action="devoluciones.php<?php echo !empty($terminoBusqueda) ? '?buscar='.urlencode($terminoBusqueda) : ''; ?>">
                    <input type="hidden" name="accion_devolucion" value="registrar_devolucion">
                    
                    <div class="mb-3">
                        <label for="tipoDevolucionModal" class="form-label">Tipo de Devolución*</label>
                        <select class="form-select" id="tipoDevolucionModal" name="tipoDevolucionModal" required> <option value="">Seleccionar tipo...</option>
                            <option value="total" <?php echo (isset($form_data_error['tipoDevolucionModal']) && $form_data_error['tipoDevolucionModal'] == 'total') ? 'selected' : ''; ?>>Total (Toda la venta)</option>
                            <option value="parcial" <?php echo (isset($form_data_error['tipoDevolucionModal']) && $form_data_error['tipoDevolucionModal'] == 'parcial') ? 'selected' : ''; ?>>Parcial (Producto específico)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="idVentaModal" class="form-label">ID Venta*</label>
                        <input type="number" class="form-control" id="idVentaModal" name="idVentaModal" value="<?php echo htmlspecialchars($form_data_error['idVentaModal'] ?? ''); ?>" placeholder="Ingrese el ID de la venta" required>
                        <small class="form-text text-muted">Ingrese el número identificador de la venta a la que se aplicará la devolución.</small>
                    </div>
                    
                    <div id="camposDevolucionParcial" style="display: none;">
                        <div class="mb-3">
                            <label for="idProductoModal" class="form-label">ID Producto (para devolución parcial)*</label>
                            <input type="number" class="form-control" id="idProductoModal" name="idProductoModal" value="<?php echo htmlspecialchars($form_data_error['idProductoModal'] ?? ''); ?>" placeholder="ID del producto a devolver">
                        </div>
                        <div class="mb-3">
                            <label for="cantidadModal" class="form-label">Cantidad a Devolver (para devolución parcial)*</label>
                            <input type="number" class="form-control" id="cantidadModal" name="cantidadModal" min="1" value="<?php echo htmlspecialchars($form_data_error['cantidadModal'] ?? ''); ?>" placeholder="Cantidad del producto">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="motivoModal" class="form-label">Motivo de la Devolución*</label>
                        <textarea class="form-control" id="motivoModal" name="motivoModal" rows="3" required placeholder="Ej: Producto defectuoso, Talla incorrecta, etc."><?php echo htmlspecialchars($form_data_error['motivoModal'] ?? ''); ?></textarea>
                    </div>
                    
                    <div id="errorValidacionDevolucionModal" class="text-danger mt-2 mb-3" style="min-height: 1.2em; font-weight: bold;"></div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-warning">Registrar Devolución</button>
                    </div>
                </form>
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
        const parentNavItem = link.closest('.nav-item.menu-open');
        if (parentNavItem) parentNavItem.classList.remove('menu-open');
    });

    navLinksSidebar.forEach(link => {
        const linkHref = link.getAttribute('href');
        if (!linkHref) return;
        const linkPath = linkHref.split("/").pop().split("?")[0]; 

        if (linkPath === currentPathSidebar) {
            link.classList.add('active');
            let el = link.closest('.nav-item.has-treeview'); 
            if(el) {
                el.classList.add('menu-open');
                const parentNavLinkInTree = el.querySelector(':scope > .nav-link');
                if (parentNavLinkInTree) parentNavLinkInTree.classList.add('active');
            }
        }
    });

    // --- Lógica del Modal de Devoluciones ---
    const modalDevolucionEl = document.getElementById('modalRegistrarDevolucion');
    const modalDevolucion = modalDevolucionEl ? new bootstrap.Modal(modalDevolucionEl) : null;
    const formDevolucion = document.getElementById('formRegistrarDevolucion');
    const tipoDevolucionSelect = document.getElementById('tipoDevolucionModal');
    const camposParcialDiv = document.getElementById('camposDevolucionParcial');
    const idProductoModalInput = document.getElementById('idProductoModal');
    const cantidadModalInput = document.getElementById('cantidadModal');
    const errorValidacionModalDiv = document.getElementById('errorValidacionDevolucionModal');


    if (tipoDevolucionSelect && camposParcialDiv) {
        tipoDevolucionSelect.addEventListener('change', function() {
            const esParcial = this.value === 'parcial';
            camposParcialDiv.style.display = esParcial ? 'block' : 'none';
            if(idProductoModalInput) idProductoModalInput.required = esParcial;
            if(cantidadModalInput) cantidadModalInput.required = esParcial;
            if (!esParcial) { // Limpiar campos si no es parcial
                if(idProductoModalInput) idProductoModalInput.value = '';
                if(cantidadModalInput) cantidadModalInput.value = '';
            }
        });
        if (tipoDevolucionSelect.value) {
             tipoDevolucionSelect.dispatchEvent(new Event('change'));
        }
    }
    
    <?php if (!empty($mensaje_error) && !empty($form_data_error) && isset($form_data_error['accion_devolucion'])): ?>
        if (modalDevolucion && modalDevolucionEl && !modalDevolucionEl.classList.contains('show')) {
            const tipoError = <?php echo json_encode($form_data_error['tipoDevolucionModal'] ?? ''); ?>;
            if(tipoDevolucionSelect && tipoError) {
                tipoDevolucionSelect.value = tipoError;
                tipoDevolucionSelect.dispatchEvent(new Event('change')); // Activar JS para mostrar/ocultar
            }
            if(errorValidacionModalDiv) errorValidacionModalDiv.innerHTML = <?php echo json_encode($mensaje_error); ?>;
            modalDevolucion.show();
        }
    <?php endif; ?>

    if (formDevolucion) {
        formDevolucion.addEventListener('submit', function(event) {
            let isValid = true;
            let errorMessages = [];
            if(errorValidacionModalDiv) errorValidacionModalDiv.innerHTML = '';

            const tipoDev = tipoDevolucionSelect ? tipoDevolucionSelect.value : '';
            const idVenta = document.getElementById('idVentaModal').value;
            const motivo = document.getElementById('motivoModal').value;

            if (!tipoDev) { isValid = false; errorMessages.push('Seleccione un tipo de devolución.'); }
            if (!idVenta || isNaN(parseInt(idVenta))) { isValid = false; errorMessages.push('El ID de Venta es obligatorio y numérico.'); }
            if (!motivo.trim()) { isValid = false; errorMessages.push('El motivo es obligatorio.'); }

            if (tipoDev === 'parcial') {
                const idProd = idProductoModalInput ? idProductoModalInput.value : '';
                const cant = cantidadModalInput ? cantidadModalInput.value : '';
                if (!idProd || isNaN(parseInt(idProd))) { isValid = false; errorMessages.push('ID Producto es obligatorio y numérico para devolución parcial.'); }
                if (!cant || isNaN(parseInt(cant)) || parseInt(cant) <= 0) { isValid = false; errorMessages.push('Cantidad debe ser un número mayor a 0 para devolución parcial.'); }
            }
            
            if (!isValid) {
                event.preventDefault();
                if(errorValidacionModalDiv) errorValidacionModalDiv.innerHTML = errorMessages.join('<br>');
            }
        });
    }

    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert.alert-dismissible.show.alert-fixed');
        alerts.forEach(alert => {
            const alertInstance = bootstrap.Alert.getInstance(alert);
            if (alertInstance) {
                alertInstance.close();
            } else if (typeof bootstrap !== 'undefined' && bootstrap.Alert){ // Fallback por si getInstance falla
                new bootstrap.Alert(alert).close();
            }
        });
        // Para el alert de error_db que no es fijo
        const dbErrorAlert = document.querySelector('.alert-danger.alert-dismissible:not(.alert-fixed)');
        if(dbErrorAlert){
            const alertInstance = bootstrap.Alert.getInstance(dbErrorAlert);
            if (alertInstance) {
                alertInstance.close();
            } else if (typeof bootstrap !== 'undefined' && bootstrap.Alert){
                 new bootstrap.Alert(dbErrorAlert).close();
            }
        }
    }, 7000); 
});
</script>
<style>
.alert-fixed {
    position: fixed;
    top: 20px; 
    right: 20px;
    z-index: 1055;
    min-width: 300px;
    box-shadow: 0 0.5rem 1rem rgba(0,0,0,.15);
}
</style>