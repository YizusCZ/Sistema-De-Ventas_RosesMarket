<?php
session_start();
include_once '../config.php'; 

$usuarioEnSesion = $_SESSION['usuario'] ?? null;
$idEmpleadoEnSesion = $_SESSION['id_Empleado'] ?? null;
$idUsuarioSistemaEnSesion = $_SESSION['id_Usuario'] ?? null; 
$redirectToLogin = false;


if ($usuarioEnSesion === null || $idEmpleadoEnSesion === null || $idUsuarioSistemaEnSesion === null) {
    error_log("PHP_AUTH_FAIL (promociones.php): Variables de sesión incompletas.");
    $redirectToLogin = true;
} elseif (!is_numeric($idEmpleadoEnSesion) || (int)$idEmpleadoEnSesion <= 0 || !is_numeric($idUsuarioSistemaEnSesion) || (int)$idUsuarioSistemaEnSesion <= 0) {
    error_log("PHP_AUTH_FAIL (promociones.php): IDs de sesión no válidos.");
    $redirectToLogin = true;
}
$rolUsuario = isset($_SESSION['rol']) ? htmlspecialchars($_SESSION['rol']) : 'Rol no definido';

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

if ($rolUsuarioActual === 'Cajero') {
    $_SESSION['mensaje'] = "Acceso denegado. No tiene permiso para acceder a esta sección.";
    
    header('Location: acces-denied.html'); 
    exit();
}


$paginaTitulo = "Gestión de Promociones";
$breadcrumbActual = "Promociones";
$currentPage = basename($_SERVER['PHP_SELF']);

$promociones = [];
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

    $sqlExport = "SELECT idPromocion, Nombre, TipoPromocion, ValorMinimo, DescuentoPorcentaje, FechaInicio, FechaFin, Estado FROM Promociones";
    $paramsExport = [];
    if (!empty($export_search)) {
        $likeExportSearch = '%' . $export_search . '%';
        $sqlExport .= " WHERE (Nombre LIKE :search_term)";
        $paramsExport[':search_term'] = $likeExportSearch;
    }
    $sqlExport .= " ORDER BY Nombre ASC";

    try {
        $stmtExport = $conn->prepare($sqlExport);
        $stmtExport->execute($paramsExport);
        $promociones_export = $stmtExport->fetchAll(PDO::FETCH_ASSOC);

        if ($export_type === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=promociones_' . date('Y-m-d_His') . '.csv');
            $output = fopen('php://output', 'w');
            fputs($output, "\xEF\xBB\xBF"); 
            fputcsv($output, ['ID', 'Nombre', 'Tipo', 'Valor Mínimo', 'Descuento (%)', 'Fecha Inicio', 'Fecha Fin', 'Estado']);
            foreach ($promociones_export as $promo) {
                fputcsv($output, [
                    $promo['idPromocion'],
                    $promo['Nombre'],
                    $promo['TipoPromocion'],
                    number_format($promo['ValorMinimo'], 2),
                    number_format($promo['DescuentoPorcentaje'], 2),
                    date('d/m/Y', strtotime($promo['FechaInicio'])),
                    date('d/m/Y', strtotime($promo['FechaFin'])),
                    $promo['Estado']
                ]);
            }
            fclose($output);
            exit;
        } elseif ($export_type === 'pdf') {
            $tcpdfPath = __DIR__ . '/../vendor/tecnickcom/tcpdf/tcpdf.php'; 
            if (file_exists($tcpdfPath)) {
                require_once($tcpdfPath);
                $pdf = new TCPDF('L', PDF_UNIT, 'LETTER', true, 'UTF-8', false); // Landscape
                $pdf->SetCreator(PDF_CREATOR);
                $pdf->SetAuthor(htmlspecialchars($nombreUsuario));
                $pdf->SetTitle('Reporte de Promociones - ' . htmlspecialchars($logoEmpresaText));
                $pdf->SetSubject('Reporte de Promociones');
                $logoPathForPdf = realpath($logoEmpresaSmall);
                if (!$logoPathForPdf || !file_exists($logoPathForPdf)) $logoPathForPdf = '';

                $pdf->SetHeaderData(
                    $logoPathForPdf ? basename($logoPathForPdf) : '', 10,
                    'Reporte de Promociones - ' . htmlspecialchars($logoEmpresaText),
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
                $pdf->Cell(0, 10, 'Listado de Promociones', 0, 1, 'C');
                $pdf->Ln(5);
                $pdf->SetFont('helvetica', '', 7);

                $html = '<table border="1" cellpadding="3" cellspacing="0" nobr="true">';
                $html .= '<tr style="background-color:#E0E0E0; font-weight:bold;">
                            <th width="5%" align="center">ID</th>
                            <th width="20%">Nombre</th>
                            <th width="10%">Tipo</th>
                            <th width="12%" align="right">Valor Mín.</th>
                            <th width="10%" align="right">Desc. %</th>
                            <th width="15%" align="center">Inicio</th>
                            <th width="15%" align="center">Fin</th>
                            <th width="13%">Estado</th>
                          </tr>';
                if (count($promociones_export) > 0) {
                    foreach ($promociones_export as $promo) {
                        $html .= '<tr>';
                        $html .= '<td align="center">' . $promo['idPromocion'] . '</td>';
                        $html .= '<td>' . htmlspecialchars($promo['Nombre']) . '</td>';
                        $html .= '<td>' . htmlspecialchars($promo['TipoPromocion']) . '</td>';
                        $html .= '<td align="right">' . htmlspecialchars(number_format($promo['ValorMinimo'], 2)) . '</td>';
                        $html .= '<td align="right">' . htmlspecialchars(number_format($promo['DescuentoPorcentaje'], 2)) . '</td>';
                        $html .= '<td align="center">' . htmlspecialchars(date('d/m/Y', strtotime($promo['FechaInicio']))) . '</td>';
                        $html .= '<td align="center">' . htmlspecialchars(date('d/m/Y', strtotime($promo['FechaFin']))) . '</td>';
                        $html .= '<td>' . htmlspecialchars($promo['Estado']) . '</td>';
                        $html .= '</tr>';
                    }
                } else {
                    $html .= '<tr><td colspan="8" align="center">No hay promociones para mostrar.</td></tr>';
                }
                $html .= '</table>';
                $pdf->writeHTML($html, true, false, true, false, '');
                if (ob_get_length()) ob_end_clean();
                $pdf->Output('promociones_'.date('Y-m-d_His').'.pdf', 'D');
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
        error_log("PHP_DEBUG (promociones.php): Transacción iniciada para acción: " . $accion);

        if ($accion === 'guardar_promocion') {
            $idPromocion = !empty($_POST['idPromocionModal']) ? (int)$_POST['idPromocionModal'] : null;
            $nombre = trim($_POST['nombre'] ?? '');
            $tipoPromocion = $_POST['tipoPromocion'] ?? null;
            $valorMinimo = isset($_POST['valorMinimo']) ? filter_var($_POST['valorMinimo'], FILTER_VALIDATE_FLOAT) : null;
            $descuentoPorcentaje = isset($_POST['descuentoPorcentaje']) ? filter_var($_POST['descuentoPorcentaje'], FILTER_VALIDATE_FLOAT) : null;
            $fechaInicio = $_POST['fechaInicio'] ?? null;
            $fechaFin = $_POST['fechaFin'] ?? null;
            $estado = $_POST['estado'] ?? null;

            $errores_validacion = [];

            if (empty($nombre)) { $errores_validacion[] = "El nombre de la promoción es obligatorio."; }
            if (strlen($nombre) > 100) { $errores_validacion[] = "El nombre no puede exceder los 100 caracteres."; }
            if (empty($tipoPromocion) || !in_array($tipoPromocion, ['Monto', 'Cantidad'])) { $errores_validacion[] = "Debe seleccionar un tipo de promoción válido."; }
            if ($valorMinimo === null || $valorMinimo === false || $valorMinimo <= 0) { $errores_validacion[] = "El valor mínimo debe ser un número positivo."; }
            if ($descuentoPorcentaje === null || $descuentoPorcentaje === false || $descuentoPorcentaje <= 0 || $descuentoPorcentaje > 100) { $errores_validacion[] = "El porcentaje de descuento debe ser un número entre 0.01 y 100."; }
            
            if (empty($fechaInicio)) { $errores_validacion[] = "La fecha de inicio es obligatoria."; }
            elseif (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $fechaInicio)) { $errores_validacion[] = "Formato de fecha de inicio inválido.";}

            if (empty($fechaFin)) { $errores_validacion[] = "La fecha de fin es obligatoria."; }
            elseif (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $fechaFin)) { $errores_validacion[] = "Formato de fecha de fin inválido.";}

            if (!empty($fechaInicio) && !empty($fechaFin) && $fechaInicio >= $fechaFin) { $errores_validacion[] = "La fecha de inicio debe ser anterior a la fecha de fin."; }
            if (empty($estado) || !in_array($estado, ['Activo', 'Inactivo'])) { $errores_validacion[] = "Debe seleccionar un estado válido."; }


            if (!empty($errores_validacion)) {
                $_SESSION['mensaje_error'] = implode("<br>", $errores_validacion);
                $_SESSION['form_data_error'] = $_POST;
                if ($conn->inTransaction()) $conn->rollBack();
                header('Location: promociones.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
                exit();
            }

            if ($idPromocion) { // Actualizando
                $nombreSPParaLog = "sp_actualizarPromocion";
                $stmt = $conn->prepare("EXEC sp_actualizarPromocion @idPromocion = :idPromocion, @Nombre = :nombre, @TipoPromocion = :tipoPromocion, @ValorMinimo = :valorMinimo, @DescuentoPorcentaje = :descuentoPorcentaje, @FechaInicio = :fechaInicio, @FechaFin = :fechaFin, @Estado = :estado");
                $stmt->bindParam(':idPromocion', $idPromocion, PDO::PARAM_INT);
            } else { // Insertando
                $nombreSPParaLog = "InsertarPromocion";
                 // Validar si ya existe una promoción con el mismo nombre (opcional, pero buena práctica)
                $stmtCheck = $conn->prepare("SELECT idPromocion FROM Promociones WHERE Nombre = :nombre");
                $stmtCheck->bindParam(':nombre', $nombre, PDO::PARAM_STR);
                $stmtCheck->execute();

                $stmt = $conn->prepare("EXEC InsertarPromocion @Nombre = :nombre, @TipoPromocion = :tipoPromocion, @ValorMinimo = :valorMinimo, @DescuentoPorcentaje = :descuentoPorcentaje, @FechaInicio = :fechaInicio, @FechaFin = :fechaFin, @Estado = :estado");
            }

            $stmt->bindParam(':nombre', $nombre, PDO::PARAM_STR);
            $stmt->bindParam(':tipoPromocion', $tipoPromocion, PDO::PARAM_STR);
            $stmt->bindParam(':valorMinimo', $valorMinimo); // PDO puede inferir el tipo para decimal
            $stmt->bindParam(':descuentoPorcentaje', $descuentoPorcentaje);
            $stmt->bindParam(':fechaInicio', $fechaInicio, PDO::PARAM_STR);
            $stmt->bindParam(':fechaFin', $fechaFin, PDO::PARAM_STR);
            $stmt->bindParam(':estado', $estado, PDO::PARAM_STR);

            $stmt->execute();
            $_SESSION['mensaje_exito'] = $idPromocion ? "Promoción actualizada correctamente." : "Promoción agregada correctamente.";

        } elseif ($accion === 'eliminar_promocion') {
            $idPromocionEliminar = $_POST['idPromocionEliminar'] ?? null;
            if (!empty($idPromocionEliminar) && is_numeric($idPromocionEliminar)) {
                $idPromocionEliminar = (int)$idPromocionEliminar;
                $nombreSPParaLog = "EliminarPromocion";

                $stmt = $conn->prepare("EXEC EliminarPromocion @idPromocion = :idPromocion");
                $stmt->bindParam(':idPromocion', $idPromocionEliminar, PDO::PARAM_INT);
                $stmt->execute();
                
                $conn->commit(); 
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Promoción eliminada correctamente.']);
                exit();
            } else {
                if ($conn->inTransaction()) $conn->rollBack();
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'ID de promoción no válido o no proporcionado.']);
                exit();
            }
        }

        if ($accion !== 'eliminar_promocion') {
            $conn->commit();
        }
        if ($accion !== 'eliminar_promocion' && !headers_sent()) {
             header('Location: promociones.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
             exit();
        }

    } catch (PDOException $e) {
        if ($conn->inTransaction()) $conn->rollBack();
        
        $sqlErrorCode = $e->errorInfo[1] ?? null;
        $sqlErrorMessage = $e->errorInfo[2] ?? $e->getMessage(); 
        error_log("PHP_FATAL (promociones.php): PDOException en acción '$accion'. SP: '$nombreSPParaLog'. Mensaje: " . $e->getMessage() . " | SQLSTATE: " . $e->getCode() . " | Driver Code: " . $sqlErrorCode . " | Driver Message: " . $sqlErrorMessage);
        
        $userMessage = "Error al procesar la solicitud de promoción. ";

        if (preg_match('/\[Microsoft\]\[ODBC Driver \d+ for SQL Server\]\[SQL Server\](.*?)(?:$| \[)/', $e->getMessage(), $matches)) {
            $userMessage = "Error de base de datos: " . htmlspecialchars(trim($matches[1]));
        } elseif ($sqlErrorCode == 2627 || $sqlErrorCode == 2601) { // Unique constraint
            $userMessage = "Error: Ya existe una promoción con ese nombre.";
        } elseif ($sqlErrorCode == 547) { // Check constraint o FK
            $userMessage = "Error de validación de datos (Cod: DB-547). Verifique los tipos o estados.";
        } elseif ($sqlErrorCode == 515) { // NULL en columna NOT NULL
             $userMessage = "Error: Un campo obligatorio está vacío (Cod: DB-515).";
        } elseif ($sqlErrorCode == 2812) { $userMessage = "Error: El procedimiento almacenado '$nombreSPParaLog' no fue encontrado (Cod: DB-2812).";}
        else { $userMessage .= "Consulte al administrador (Cod: DB-" . ($sqlErrorCode ?: 'desconocido') . ")."; }

        if ($accion === 'eliminar_promocion' && !headers_sent()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $userMessage]);
            exit();
        } else {
            $_SESSION['mensaje_error'] = $userMessage;
            $_SESSION['form_data_error'] = $_POST;
            if (!headers_sent()) {
                header('Location: promociones.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
                exit();
            }
        }
    } catch (Exception $e) { // Otras excepciones generales
        if ($conn->inTransaction()) $conn->rollBack();
        error_log("PHP_FATAL (promociones.php): Exception en acción '$accion'. Mensaje: " . $e->getMessage());
        $_SESSION['mensaje_error'] = "Error general: " . htmlspecialchars($e->getMessage());
        $_SESSION['form_data_error'] = $_POST;
        if (!headers_sent()) {
            header('Location: promociones.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
            exit();
        }
    }
}

// --- OBTENER DATOS PARA LA PÁGINA ---
if (isset($conn) && $conn && empty($mensaje_error_db)) {
    try {
        $sqlPromociones = "SELECT idPromocion, Nombre, TipoPromocion, ValorMinimo, DescuentoPorcentaje, FechaInicio, FechaFin, Estado 
                           FROM Promociones";
        $paramsPromociones = [];
        if (!empty($terminoBusqueda)) {
            $likeTerminoBusqueda = '%' . $terminoBusqueda . '%';
            $sqlPromociones .= " WHERE (Nombre LIKE :search_term OR TipoPromocion LIKE :search_term OR Estado LIKE :search_term)";
            $paramsPromociones[':search_term'] = $likeTerminoBusqueda;
        }
        $sqlPromociones .= " ORDER BY FechaInicio DESC, Nombre ASC";

        $stmtPromociones = $conn->prepare($sqlPromociones);
        $stmtPromociones->execute($paramsPromociones);
        $promociones = $stmtPromociones->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        $mensaje_error_db = "Error al obtener datos de promociones: " . $e->getMessage();
        error_log("DB_FETCH_ERROR (promociones.php): " . $e->getMessage());
        $promociones = []; 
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
        <?php echo $mensaje_error;  ?>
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
        <h3 class="card-title">Listado de Promociones</h3>
        <div class="card-tools d-flex align-items-center">
             <form method="GET" action="promociones.php" class="input-group input-group-sm me-3" style="width: 250px;">
                <input type="text" name="buscar" class="form-control float-right" placeholder="Buscar promoción..." value="<?php echo htmlspecialchars($terminoBusqueda); ?>">
                <div class="input-group-append">
                    <button type="submit" class="btn btn-default"><i class="bi bi-search"></i></button>
                </div>
            </form>
            <div class="btn-group me-2">
                <button type="button" class="btn btn-sm btn-outline-success dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-file-earmark-arrow-down"></i> Exportar
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="promociones.php?export=csv&current_search=<?php echo urlencode($terminoBusqueda); ?>"><i class="bi bi-filetype-csv"></i> CSV</a></li>
                    <li><a class="dropdown-item" href="promociones.php?export=pdf&current_search=<?php echo urlencode($terminoBusqueda); ?>"><i class="bi bi-filetype-pdf"></i> PDF</a></li>
                </ul>
            </div>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalPromocion" id="btnAbrirModalAgregarPromocion">
                <i class="bi bi-tag-fill"></i> Agregar Promoción
            </button>
        </div>
    </div>
    <div class="card-body table-responsive p-0" style="max-height: 70vh;">
        <table id="tablaPromociones" class="table table-hover table-striped table-head-fixed text-nowrap">
            <thead>
                <tr>
                    <th class="text-center" style="width: 5%;">ID</th>
                    <th style="width: 25%;">Nombre</th>
                    <th style="width: 10%;">Tipo</th>
                    <th style="width: 10%;" class="text-end">Valor Mín.</th>
                    <th style="width: 10%;" class="text-end">Descuento %</th>
                    <th style="width: 10%;" class="text-center">Inicio</th>
                    <th style="width: 10%;" class="text-center">Fin</th>
                    <th style="width: 10%;">Estado</th>
                    <th class="text-center" style="width: 10%;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (isset($promociones) && count($promociones) > 0): ?>
                    <?php foreach ($promociones as $promo): ?>
                        <tr>
                            <td class="text-center"><?php echo htmlspecialchars($promo['idPromocion']); ?></td>
                            <td><?php echo htmlspecialchars($promo['Nombre']); ?></td>
                            <td><?php echo htmlspecialchars($promo['TipoPromocion']); ?></td>
                            <td class="text-end"><?php echo htmlspecialchars(number_format($promo['ValorMinimo'], 2)); ?></td>
                            <td class="text-end"><?php echo htmlspecialchars(number_format($promo['DescuentoPorcentaje'], 2)); ?> %</td>
                            <td class="text-center"><?php echo htmlspecialchars(date("d/m/Y", strtotime($promo['FechaInicio']))); ?></td>
                            <td class="text-center"><?php echo htmlspecialchars(date("d/m/Y", strtotime($promo['FechaFin']))); ?></td>
                            <td>
                                <span class="badge <?php echo $promo['Estado'] === 'Activo' ? 'bg-success' : 'bg-danger'; ?>">
                                    <?php echo htmlspecialchars($promo['Estado']); ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <button class="btn btn-info btn-sm btnEditarPromocion"
                                        title="Editar Promoción"
                                        data-idpromocion="<?php echo htmlspecialchars($promo['idPromocion']); ?>"
                                        data-nombre="<?php echo htmlspecialchars($promo['Nombre']); ?>"
                                        data-tipopromocion="<?php echo htmlspecialchars($promo['TipoPromocion']); ?>"
                                        data-valorminimo="<?php echo htmlspecialchars($promo['ValorMinimo']); ?>"
                                        data-descuentoporcentaje="<?php echo htmlspecialchars($promo['DescuentoPorcentaje']); ?>"
                                        data-fechainicio="<?php echo htmlspecialchars($promo['FechaInicio']); ?>"
                                        data-fechafin="<?php echo htmlspecialchars($promo['FechaFin']); ?>"
                                        data-estado="<?php echo htmlspecialchars($promo['Estado']); ?>"
                                        data-bs-toggle="modal" data-bs-target="#modalPromocion">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-danger btn-sm btnEliminarPromocion"
                                        title="Eliminar Promoción"
                                        data-idpromocion="<?php echo htmlspecialchars($promo['idPromocion']); ?>"
                                        data-nombre="<?php echo htmlspecialchars($promo['Nombre']); ?>">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="9" class="text-center">No hay promociones registradas<?php echo !empty($terminoBusqueda) ? " que coincidan con su búsqueda ('".htmlspecialchars($terminoBusqueda)."')" : ""; ?>.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalPromocion" tabindex="-1" aria-labelledby="modalPromocionLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalPromocionLabel">Agregar Promoción</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="formPromocion" method="POST" action="promociones.php<?php echo !empty($terminoBusqueda) ? '?buscar='.urlencode($terminoBusqueda) : ''; ?>">
                    <input type="hidden" name="idPromocionModal" id="idPromocionModal">
                    <input type="hidden" name="accion" value="guardar_promocion">

                    <div class="mb-3">
                        <label for="nombreModal" class="form-label">Nombre de la Promoción*</label>
                        <input type="text" class="form-control" id="nombreModal" name="nombre" 
                               value="<?php echo htmlspecialchars($form_data_error['nombre'] ?? ''); ?>" required maxlength="100">
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="tipoPromocionModal" class="form-label">Tipo de Promoción*</label>
                            <select class="form-select" id="tipoPromocionModal" name="tipoPromocion" required>
                                <option value="">Seleccionar tipo...</option>
                                <option value="Monto" <?php echo (isset($form_data_error['tipoPromocion']) && $form_data_error['tipoPromocion'] == 'Monto') ? 'selected' : ''; ?>>Por Monto Mínimo de Compra</option>
                                <option value="Cantidad" <?php echo (isset($form_data_error['tipoPromocion']) && $form_data_error['tipoPromocion'] == 'Cantidad') ? 'selected' : ''; ?>>Por Cantidad Mínima de Productos</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="valorMinimoModal" class="form-label">Valor Mínimo Aplicable*</label>
                            <input type="number" class="form-control" id="valorMinimoModal" name="valorMinimo" 
                                   value="<?php echo htmlspecialchars($form_data_error['valorMinimo'] ?? ''); ?>" required step="0.01" min="0.01">
                            <small class="form-text text-muted">Monto (ej: 100.00) o Cantidad (ej: 3)</small>       
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="descuentoPorcentajeModal" class="form-label">Porcentaje de Descuento (%)*</label>
                        <input type="number" class="form-control" id="descuentoPorcentajeModal" name="descuentoPorcentaje" 
                               value="<?php echo htmlspecialchars($form_data_error['descuentoPorcentaje'] ?? ''); ?>" required step="0.01" min="0.01" max="100">
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="fechaInicioModal" class="form-label">Fecha de Inicio*</label>
                            <input type="date" class="form-control" id="fechaInicioModal" name="fechaInicio" 
                                   value="<?php echo htmlspecialchars($form_data_error['fechaInicio'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="fechaFinModal" class="form-label">Fecha de Fin*</label>
                            <input type="date" class="form-control" id="fechaFinModal" name="fechaFin" 
                                   value="<?php echo htmlspecialchars($form_data_error['fechaFin'] ?? ''); ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="estadoModal" class="form-label">Estado*</label>
                        <select class="form-select" id="estadoModal" name="estado" required>
                            <option value="Activo" <?php echo (isset($form_data_error['estado']) && $form_data_error['estado'] == 'Activo') ? 'selected' : ''; ?>>Activo</option>
                            <option value="Inactivo" <?php echo (isset($form_data_error['estado']) && $form_data_error['estado'] == 'Inactivo') ? 'selected' : ''; ?>>Inactivo</option>
                        </select>
                    </div>
                    
                    <div id="errorValidacionPromocionModal" class="text-danger mt-2 mb-3" style="min-height: 1.2em; font-weight: bold;"></div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar Promoción</button>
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
        const parentNavItem = link.closest('.nav-item');
        if (parentNavItem) parentNavItem.classList.remove('menu-open');
        
        const linkHref = link.getAttribute('href');
        if (linkHref) {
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
        }
    });

    const modalPromocionEl = document.getElementById('modalPromocion');
    const modalPromocion = modalPromocionEl ? new bootstrap.Modal(modalPromocionEl) : null;
    const formPromocion = document.getElementById('formPromocion');
    const modalPromocionLabel = document.getElementById('modalPromocionLabel');
    const idPromocionModalInput = document.getElementById('idPromocionModal');
    const errorValidacionDiv = document.getElementById('errorValidacionPromocionModal');

    const nombreModalInput = document.getElementById('nombreModal');
    const tipoPromocionModalSelect = document.getElementById('tipoPromocionModal');
    const valorMinimoModalInput = document.getElementById('valorMinimoModal');
    const descuentoPorcentajeModalInput = document.getElementById('descuentoPorcentajeModal');
    const fechaInicioModalInput = document.getElementById('fechaInicioModal');
    const fechaFinModalInput = document.getElementById('fechaFinModal');
    const estadoModalSelect = document.getElementById('estadoModal');


    function resetModalFormPromocion() {
        if(formPromocion) formPromocion.reset();
        if(idPromocionModalInput) idPromocionModalInput.value = '';
        if(errorValidacionDiv) errorValidacionDiv.innerHTML = '';
        document.querySelectorAll('#formPromocion .is-invalid').forEach(el => el.classList.remove('is-invalid'));
        
        if(estadoModalSelect) estadoModalSelect.value = 'Activo';

        const actionBase = 'promociones.php';
        const currentSearch = new URLSearchParams(window.location.search).get('buscar');
        if(formPromocion) formPromocion.action = currentSearch ? `${actionBase}?buscar=${encodeURIComponent(currentSearch)}` : actionBase;
    }

    const btnAbrirModalAgregar = document.getElementById('btnAbrirModalAgregarPromocion');
    if(btnAbrirModalAgregar) {
        btnAbrirModalAgregar.addEventListener('click', function() {
            if(modalPromocionLabel) modalPromocionLabel.textContent = 'Agregar Promoción';
            resetModalFormPromocion();
        });
    }

    document.querySelectorAll('.btnEditarPromocion').forEach(button => {
        button.addEventListener('click', function() {
            resetModalFormPromocion(); 
            if(modalPromocionLabel) modalPromocionLabel.textContent = 'Editar Promoción';

            idPromocionModalInput.value = this.dataset.idpromocion;
            nombreModalInput.value = this.dataset.nombre;
            tipoPromocionModalSelect.value = this.dataset.tipopromocion;
            valorMinimoModalInput.value = parseFloat(this.dataset.valorminimo).toFixed(2);
            descuentoPorcentajeModalInput.value = parseFloat(this.dataset.descuentoporcentaje).toFixed(2);
            fechaInicioModalInput.value = this.dataset.fechainicio;
            fechaFinModalInput.value = this.dataset.fechafin;
            estadoModalSelect.value = this.dataset.estado;
        });
    });

    <?php if (!empty($form_data_error) && !empty($mensaje_error)): ?>
    if(modalPromocion) {
        const idPromocionError = <?php echo json_encode($form_data_error['idPromocionModal'] ?? ''); ?>;
        if(idPromocionError) { 
            if(modalPromocionLabel) modalPromocionLabel.textContent = 'Editar Promoción (Corregir Errores)';
        } else { 
             if(modalPromocionLabel) modalPromocionLabel.textContent = 'Agregar Promoción (Corregir Errores)';
        }
        if (nombreModalInput && <?php echo json_encode(isset($form_data_error['nombre'])); ?>) {
            nombreModalInput.value = <?php echo json_encode($form_data_error['nombre'] ?? ''); ?>;
        }
        if (tipoPromocionModalSelect && <?php echo json_encode(isset($form_data_error['tipoPromocion'])); ?>) {
            tipoPromocionModalSelect.value = <?php echo json_encode($form_data_error['tipoPromocion'] ?? ''); ?>;
        }
        if (valorMinimoModalInput && <?php echo json_encode(isset($form_data_error['valorMinimo'])); ?>) {
            valorMinimoModalInput.value = <?php echo json_encode($form_data_error['valorMinimo'] ?? ''); ?>;
        }
        if (descuentoPorcentajeModalInput && <?php echo json_encode(isset($form_data_error['descuentoPorcentaje'])); ?>) {
            descuentoPorcentajeModalInput.value = <?php echo json_encode($form_data_error['descuentoPorcentaje'] ?? ''); ?>;
        }
        if (fechaInicioModalInput && <?php echo json_encode(isset($form_data_error['fechaInicio'])); ?>) {
            fechaInicioModalInput.value = <?php echo json_encode($form_data_error['fechaInicio'] ?? ''); ?>;
        }
        if (fechaFinModalInput && <?php echo json_encode(isset($form_data_error['fechaFin'])); ?>) {
            fechaFinModalInput.value = <?php echo json_encode($form_data_error['fechaFin'] ?? ''); ?>;
        }
        if (estadoModalSelect && <?php echo json_encode(isset($form_data_error['estado'])); ?>) {
            estadoModalSelect.value = <?php echo json_encode($form_data_error['estado'] ?? ''); ?>;
        }

        if (errorValidacionDiv) errorValidacionDiv.innerHTML = <?php echo json_encode($mensaje_error); ?>;
        modalPromocion.show();
    }
    <?php endif; ?>

    if (formPromocion) {
        formPromocion.addEventListener('submit', function(event) {
            let isValid = true;
            let errorMessages = [];
            if(errorValidacionDiv) errorValidacionDiv.innerHTML = '';
            document.querySelectorAll('#formPromocion .is-invalid').forEach(el => el.classList.remove('is-invalid'));

            if (!nombreModalInput.value.trim()) {
                isValid = false; errorMessages.push('El nombre es obligatorio.');
                nombreModalInput.classList.add('is-invalid');
            }
            if (!tipoPromocionModalSelect.value) {
                isValid = false; errorMessages.push('Seleccione un tipo de promoción.');
                tipoPromocionModalSelect.classList.add('is-invalid');
            }
            const valorMinimo = parseFloat(valorMinimoModalInput.value);
            if (isNaN(valorMinimo) || valorMinimo <= 0) {
                isValid = false; errorMessages.push('El valor mínimo debe ser un número positivo.');
                valorMinimoModalInput.classList.add('is-invalid');
            }
            const descuento = parseFloat(descuentoPorcentajeModalInput.value);
            if (isNaN(descuento) || descuento <= 0 || descuento > 100) {
                isValid = false; errorMessages.push('El descuento debe ser entre 0.01 y 100.');
                descuentoPorcentajeModalInput.classList.add('is-invalid');
            }
            if (!fechaInicioModalInput.value) {
                isValid = false; errorMessages.push('La fecha de inicio es obligatoria.');
                fechaInicioModalInput.classList.add('is-invalid');
            }
            if (!fechaFinModalInput.value) {
                isValid = false; errorMessages.push('La fecha de fin es obligatoria.');
                fechaFinModalInput.classList.add('is-invalid');
            }
            if (fechaInicioModalInput.value && fechaFinModalInput.value && fechaInicioModalInput.value >= fechaFinModalInput.value) {
                isValid = false; errorMessages.push('La fecha de inicio debe ser anterior a la fecha de fin.');
                fechaInicioModalInput.classList.add('is-invalid');
                fechaFinModalInput.classList.add('is-invalid');
            }
            if (!estadoModalSelect.value) {
                isValid = false; errorMessages.push('Seleccione un estado.');
                estadoModalSelect.classList.add('is-invalid');
            }

            if (!isValid) {
                event.preventDefault();
                if(errorValidacionDiv) errorValidacionDiv.innerHTML = errorMessages.join('<br>');
            }
        });
    }

    document.querySelectorAll('.btnEliminarPromocion').forEach(button => {
        button.addEventListener('click', function() {
            const idPromocion = this.dataset.idpromocion;
            const nombrePromocion = this.dataset.nombre;

            Swal.fire({
                title: '¿Estás seguro?',
                html: `Se eliminará la promoción "<strong>${htmlspecialchars(nombrePromocion)}</strong>".<br>¡Esta acción no se puede revertir!`,
                icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6', confirmButtonText: 'Sí, ¡eliminar!', cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('accion', 'eliminar_promocion');
                    formData.append('idPromocionEliminar', idPromocion);
                    const currentSearch = new URLSearchParams(window.location.search).get('buscar');
                    const fetchUrl = 'promociones.php' + (currentSearch ? '?buscar=' + encodeURIComponent(currentSearch) : '');

                    fetch(fetchUrl, { method: 'POST', body: formData })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('¡Eliminada!', data.message, 'success').then(() => { window.location.reload(); });
                        } else {
                            Swal.fire('Error', data.message || 'No se pudo eliminar la promoción.', 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error en fetch:', error);
                        Swal.fire('Error de Red', 'Hubo un problema con la solicitud.', 'error');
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
        setTimeout(() => { bootstrap.Alert.getOrCreateInstance(alert).close(); }, alert.classList.contains('alert-danger') ? 10000 : 7000);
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
</style>