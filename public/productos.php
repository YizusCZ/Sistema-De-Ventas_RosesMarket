<?php
session_start();
include_once '../config.php'; 

if (!isset($_SESSION['usuario']) || !isset($_SESSION['id_Empleado']) || empty(trim($_SESSION['id_Empleado']))) {
    $_SESSION['mensaje_login_error'] = "Acceso denegado. Su sesión es inválida o ha expirado. Por favor, inicie sesión.";
    header('Location: pagina_login.php');
    exit();
}

$nombreUsuario = htmlspecialchars($_SESSION['usuario']);
$idEmpleadoLogueado = trim($_SESSION['id_Empleado']); 
$rolUsuario = htmlspecialchars($_SESSION['rol'] ?? 'Rol no definido');
$imagenUsuario = $_SESSION['ruta_imagen_usuario'] ?? '../public/images/default-avatar.png';
$logoEmpresaSmall = $_SESSION['ruta_logo_small'] ?? '../public/images/logo.png';
$logoEmpresaText = "Roses Market";

$productos = [];
$listaCategorias = [];
$paginaTitulo = "Gestión de Productos";
$breadcrumbActual = "Productos";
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

    $sqlExport = "SELECT p.idProducto, c.Nombre AS Categoria, p.Nombre, p.Descripcion, p.PrecioMenudeo, p.PrecioMedioMayoreo, p.PrecioMayoreo, p.PrecioCompra, p.Stock, p.FechaCaducidad, p.Estado, p.PorcentajeIVA, p.PorcentajeIEPS
                    FROM Productos p
                    JOIN Categorias c ON p.idCategoria = c.idCategoria";
    $paramsExport = [];

    if ($export_type === 'csv' || $export_type === 'pdf') {
        if (!empty($export_search)) {
            $likeExportSearch = '%' . $export_search . '%';
            $sqlExport .= " WHERE (p.Nombre LIKE :busqueda_pnombre OR
                                  p.Descripcion LIKE :busqueda_pdesc OR
                                  c.Nombre LIKE :busqueda_cnombre OR
                                  p.Estado LIKE :busqueda_pestado)";
            $paramsExport = [
                ':busqueda_pnombre' => $likeExportSearch,
                ':busqueda_pdesc'  => $likeExportSearch,
                ':busqueda_cnombre' => $likeExportSearch,
                ':busqueda_pestado' => $likeExportSearch
            ];
        }
        $sqlExport .= " ORDER BY p.Nombre ASC";
    } elseif ($export_type === 'pdf_cad_desc') {
        $whereClauses = [];
        $whereClauses[] = "(p.Estado = 'Caducado' OR p.Estado = 'Descontinuado')";

        if (!empty($export_search)) {
            $likeExportSearch = '%' . $export_search . '%';
            $searchCondition = "(p.Nombre LIKE :busqueda_pnombre OR
                                 p.Descripcion LIKE :busqueda_pdesc OR
                                 c.Nombre LIKE :busqueda_cnombre)";
            $whereClauses[] = $searchCondition;
            $paramsExport[':busqueda_pnombre'] = $likeExportSearch;
            $paramsExport[':busqueda_pdesc']  = $likeExportSearch;
            $paramsExport[':busqueda_cnombre'] = $likeExportSearch;
        }
        $sqlExport .= " WHERE " . implode(" AND ", $whereClauses);
        $sqlExport .= " ORDER BY p.Estado ASC, p.FechaCaducidad ASC, p.Nombre ASC";
    }


    try {
        $stmtExport = $conn->prepare($sqlExport);
        $stmtExport->execute($paramsExport);
        $productos_export = $stmtExport->fetchAll(PDO::FETCH_ASSOC);

        if ($export_type === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=productos_' . date('Y-m-d_His') . '.csv');
            $output = fopen('php://output', 'w');
            fputs($output, "\xEF\xBB\xBF"); 
            fputcsv($output, ['ID', 'Categoría', 'Nombre', 'Descripción', 'P.Menudeo', 'P.Med.Mayoreo', 'P.Mayoreo', 'P.Compra', 'Stock', 'Caducidad', 'Estado', 'IVA%', 'IEPS%']);
            foreach ($productos_export as $p) {
                fputcsv($output, [
                    $p['idProducto'], $p['Categoria'], $p['Nombre'], $p['Descripcion'],
                    $p['PrecioMenudeo'], $p['PrecioMedioMayoreo'], $p['PrecioMayoreo'], $p['PrecioCompra'],
                    $p['Stock'], $p['FechaCaducidad'], $p['Estado'],
                    $p['PorcentajeIVA'], $p['PorcentajeIEPS']
                ]);
            }
            fclose($output);
            exit;
        } elseif ($export_type === 'pdf' || $export_type === 'pdf_cad_desc') {
            $tcpdfPath = __DIR__ . '/../vendor/tecnickcom/tcpdf/tcpdf.php';
            if (file_exists($tcpdfPath)) {
                require_once($tcpdfPath);

                $pdf = new TCPDF('L', PDF_UNIT, 'A4', true, 'UTF-8', false);
                $pdf->SetCreator(PDF_CREATOR);
                $pdf->SetAuthor(htmlspecialchars($nombreUsuario));

                $reportTitlePart = ($export_type === 'pdf_cad_desc') ? 'Productos Caducados y Descontinuados' : 'Productos';
                $pdfTitle = 'Reporte de ' . $reportTitlePart . ' - ' . htmlspecialchars($logoEmpresaText);
                $pdfSubject = 'Reporte de ' . $reportTitlePart;
                $pdfCellTitle = ($export_type === 'pdf_cad_desc') ? 'Listado de Productos Caducados y Descontinuados' : 'Listado General de Productos';
                $pdfFilename = ($export_type === 'pdf_cad_desc') ? 'productos_caducados_descontinuados_' : 'productos_';


                $pdf->SetTitle($pdfTitle);
                $pdf->SetSubject($pdfSubject);

                $logoPathForPdf = realpath($logoEmpresaSmall);
                if (!$logoPathForPdf || !file_exists($logoPathForPdf)) {
                    $logoPathForPdf = '';
                    error_log("PHP_WARNING (productos.php PDF): Logo no encontrado en ruta: " . $logoEmpresaSmall);
                }

                $pdf->SetHeaderData(
                    $logoPathForPdf ? basename($logoPathForPdf) : '',
                    10,
                    $pdfTitle, 
                    "Generado por: " . htmlspecialchars($nombreUsuario) . " (ID Empleado: " . htmlspecialchars($idEmpleadoLogueado) . ")\nFecha: " . date('d/m/Y H:i:s'),
                    array(0,64,255),
                    array(0,64,128)
                );
                $pdf->setFooterData(array(0,64,0), array(0,64,128));
                $pdf->SetMargins(10, PDF_MARGIN_TOP, 10);
                $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
                $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
                $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);
                $pdf->SetFont('helvetica', '', 8);
                $pdf->AddPage();
                $pdf->SetFont('helvetica', 'B', 12);
                $pdf->Cell(0, 10, $pdfCellTitle, 0, 1, 'C');
                $pdf->Ln(4);
                $pdf->SetFont('helvetica', '', 7);

                $html = '<table border="1" cellpadding="3" cellspacing="0" nobr="true">';
                $html .= '<tr style="background-color:#E0E0E0; font-weight:bold;">
                            <th width="3%" align="center">ID</th>
                            <th width="12%">Categoría</th>
                            <th width="15%">Nombre</th>
                            <th width="23%">Descripción</th>
                            <th width="7%" align="right">P.Men.</th>
                            <th width="7%" align="right">P.M.May.</th>
                            <th width="7%" align="right">P.May.</th>
                            <th width="7%" align="right">P.Com.</th>
                            <th width="5%" align="center">Stock</th>
                            <th width="7%" align="center">Caduc.</th>
                            <th width="7%" align="center">Estado</th>
                           </tr>';
                if (count($productos_export) > 0) {
                    foreach ($productos_export as $p) {
                        $fechaCad = $p['FechaCaducidad'] ? date('d/m/y', strtotime($p['FechaCaducidad'])) : 'N/A';
                        $descripcionCorta = htmlspecialchars( (strlen($p['Descripcion']) > 70 ? substr($p['Descripcion'], 0, 67) . '...' : $p['Descripcion']) );

                        $html .= '<tr>';
                        $html .= '<td align="center">' . $p['idProducto'] . '</td>';
                        $html .= '<td>' . htmlspecialchars($p['Categoria']) . '</td>';
                        $html .= '<td>' . htmlspecialchars($p['Nombre']) . '</td>';
                        $html .= '<td>' . $descripcionCorta . '</td>';
                        $html .= '<td align="right">' . number_format((float)$p['PrecioMenudeo'], 2) . '</td>';
                        $html .= '<td align="right">' . number_format((float)$p['PrecioMedioMayoreo'], 2) . '</td>';
                        $html .= '<td align="right">' . number_format((float)$p['PrecioMayoreo'], 2) . '</td>';
                        $html .= '<td align="right">' . number_format((float)$p['PrecioCompra'], 2) . '</td>';
                        $html .= '<td align="center">' . $p['Stock'] . '</td>';
                        $html .= '<td align="center">' . $fechaCad . '</td>';
                        $html .= '<td align="center">' . htmlspecialchars($p['Estado']) . '</td>';
                        $html .= '</tr>';
                    }
                } else {
                    $noDataMessage = "No hay productos para mostrar";
                    if ($export_type === 'pdf_cad_desc') {
                        $noDataMessage = "No hay productos caducados o descontinuados";
                         if (!empty($export_search)) {
                            $noDataMessage .= " que coincidan con su búsqueda ('".htmlspecialchars($export_search)."')";
                        }
                    } elseif (!empty($export_search)){
                         $noDataMessage .= " que coincidan con su búsqueda ('".htmlspecialchars($export_search)."')";
                    }
                    $html .= '<tr><td colspan="11" align="center">'.$noDataMessage.'.</td></tr>';
                }
                $html .= '</table>';
                $pdf->writeHTML($html, true, false, true, false, '');
                if (ob_get_length()) ob_end_clean(); 
                $pdf->Output($pdfFilename . date('Y-m-d_His') . '.pdf', 'D'); 
                exit;
            } else {
                $_SESSION['mensaje_error'] = "Error: No se encontró la biblioteca TCPDF. Verifique la ruta: " . htmlspecialchars($tcpdfPath);
                header('Location: productos.php' . (!empty($export_search) ? '?buscar='.urlencode($export_search) : ''));
                exit;
            }
        }
    } catch (PDOException $e) {
        $e_catch_export = $e;
        error_log("Error durante la exportación de productos (" . $export_type . "): " . $e->getMessage() . " TRACE: " . $e->getTraceAsString());
        $_SESSION['mensaje_error'] = "Error al generar el archivo de exportación. Consulte el log del servidor.";
        header('Location: productos.php' . (!empty($export_search) ? '?buscar='.urlencode($export_search) : ''));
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
        error_log("PHP_DEBUG (productos.php): Transacción iniciada para acción: '$accion', Empleado ID: '$idEmpleadoLogueado'.");

        if (!empty($idEmpleadoLogueado) && is_numeric($idEmpleadoLogueado) && (int)$idEmpleadoLogueado > 0) {
            $sqlSetupAudit = "
                INSERT INTO InfoAuditoriaResponsable (IdResponsable) VALUES (:id_responsable);
            ";
            $stmtAudit = $conn->prepare($sqlSetupAudit);
            $stmtAudit->bindParam(':id_responsable', $idEmpleadoLogueado, PDO::PARAM_INT); // Use $idEmpleadoLogueado
            $stmtAudit->execute();
            $auditoriaConfigurada = true;
            error_log("PHP_DEBUG (productos.php): #InfoAuditoriaResponsable configurada para IdResponsable: " . $idEmpleadoLogueado);
        } else {
            error_log("PHP_WARNING (productos.php): ID de empleado ('$idEmpleadoLogueado') es inválido para configurar #InfoAuditoriaResponsable. Auditoría NO configurada.");
        }

        if ($accion === 'guardar_producto') {
            $idProducto = $_POST['idProductoModal'] ?? null;
            $idCategoria = $_POST['idCategoria'] ?? null;
            $nombreProducto = trim($_POST['nombreProducto']);
            $descripcion = trim($_POST['descripcion']);
            $precioMenudeo = filter_var($_POST['precioMenudeo'], FILTER_VALIDATE_FLOAT, FILTER_NULL_ON_FAILURE);
            $precioMedioMayoreo = filter_var($_POST['precioMedioMayoreo'], FILTER_VALIDATE_FLOAT, FILTER_NULL_ON_FAILURE);
            $precioMayoreo = filter_var($_POST['precioMayoreo'], FILTER_VALIDATE_FLOAT, FILTER_NULL_ON_FAILURE);
            $precioCompra = filter_var($_POST['precioCompra'], FILTER_VALIDATE_FLOAT, FILTER_NULL_ON_FAILURE);
            $stock = filter_var($_POST['stock'], FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);
            $fechaCaducidadPOST = $_POST['fechaCaducidad'] ?? '';
            $estado = $_POST['estado'] ?? null;
            $porcentajeIVA = filter_var($_POST['porcentajeIVA'], FILTER_VALIDATE_FLOAT, FILTER_NULL_ON_FAILURE);
            $porcentajeIEPS = filter_var($_POST['porcentajeIEPS'], FILTER_VALIDATE_FLOAT, FILTER_NULL_ON_FAILURE);

            $porcentajeIVA = ($porcentajeIVA === null || $porcentajeIVA < 0) ? 16.00 : $porcentajeIVA;
            $porcentajeIEPS = ($porcentajeIEPS === null || $porcentajeIEPS < 0) ? 0.00 : $porcentajeIEPS;

            $errores_validacion = [];
            $fechaCaducidad = null; 

            if (empty($fechaCaducidadPOST)) {
                $errores_validacion[] = "La fecha de caducidad es obligatoria.";
            } else {
                $d = DateTime::createFromFormat('Y-m-d', $fechaCaducidadPOST);
                if ($d && $d->format('Y-m-d') === $fechaCaducidadPOST) {
                    $fechaCaducidad = $fechaCaducidadPOST;
                } else {
                    $errores_validacion[] = "El formato de la fecha de caducidad no es válido (debe ser YYYY-MM-DD).";
                }
            }

            if (empty($idCategoria)) $errores_validacion[] = "La categoría es obligatoria.";
            if (empty($nombreProducto)) $errores_validacion[] = "El nombre del producto es obligatorio.";
            if ($precioMenudeo === null || $precioMenudeo < 0) $errores_validacion[] = "El precio menudeo debe ser un número válido y no negativo.";
            if ($precioMedioMayoreo === null || $precioMedioMayoreo < 0) $errores_validacion[] = "El precio medio mayoreo debe ser un número válido y no negativo.";
            if ($precioMayoreo === null || $precioMayoreo < 0) $errores_validacion[] = "El precio mayoreo debe ser un número válido y no negativo.";
            if ($precioCompra === null || $precioCompra < 0) $errores_validacion[] = "El precio compra debe ser un número válido y no negativo.";
            if ($stock === null || $stock < 0) $errores_validacion[] = "El stock debe ser un número entero válido y no negativo.";
            $estadosValidos = ['Disponible', 'Caducado', 'Agotado', 'Descontinuado'];
            if (empty($estado) || !in_array($estado, $estadosValidos)) $errores_validacion[] = "El estado seleccionado no es válido.";

            if (!$auditoriaConfigurada && ($accion === 'guardar_producto' || $accion === 'eliminar_producto')) {
                 $errores_validacion[] = "Error crítico: No se pudo registrar la información de auditoría. Operación cancelada.";
                 error_log("PHP_CRITICAL (productos.php): Intento de $accion sin auditoría configurada para Empleado ID: '$idEmpleadoLogueado'.");
            }


            if (!empty($errores_validacion)) {
                $_SESSION['mensaje_error'] = implode("<br>", $errores_validacion);
                $_SESSION['form_data_error'] = $_POST;
                if ($conn->inTransaction()) $conn->rollBack();
                error_log("PHP_DEBUG (productos.php): Errores de validación. Redirigiendo. Errores: " . implode(", ", $errores_validacion));
                header('Location: productos.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
                exit();
            }

            if (!empty($idProducto)) {
                $nombreSPParaLog = "sp_actualizarProducto";
                $stmt = $conn->prepare("EXEC sp_actualizarProducto @idProducto = :idProducto, @idCategoria = :idCategoria, @Nombre = :nombre, @Descripcion = :descripcion, @PrecioMenudeo = :precioMenudeo, @PrecioMedioMayoreo = :precioMedioMayoreo, @PrecioMayoreo = :precioMayoreo, @PrecioCompra = :precioCompra, @Stock = :stock, @FechaCaducidad = :fechaCaducidad, @Estado = :estado, @PorcentajeIVA = :porcentajeIVA, @PorcentajeIEPS = :porcentajeIEPS");
                $stmt->bindParam(':idProducto', $idProducto, PDO::PARAM_INT);
            } else {
                $nombreSPParaLog = "sp_insertarProducto";
                $stmtCheck = $conn->prepare("SELECT idProducto FROM Productos WHERE Nombre = :nombre AND idCategoria = :idCategoria");
                $stmtCheck->execute([':nombre' => $nombreProducto, ':idCategoria' => $idCategoria]);
                if ($stmtCheck->fetchColumn()) {
                    $_SESSION['mensaje_error'] = "Ya existe un producto con el nombre '".htmlspecialchars($nombreProducto)."' en la categoría seleccionada.";
                    $_SESSION['form_data_error'] = $_POST;
                    if ($conn->inTransaction()) $conn->rollBack();
                    header('Location: productos.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
                    exit();
                }
                $stmt = $conn->prepare("EXEC sp_insertarProducto @idCategoria = :idCategoria, @Nombre = :nombre, @Descripcion = :descripcion, @PrecioMenudeo = :precioMenudeo, @PrecioMedioMayoreo = :precioMedioMayoreo, @PrecioMayoreo = :precioMayoreo, @PrecioCompra = :precioCompra, @Stock = :stock, @FechaCaducidad = :fechaCaducidad, @Estado = :estado, @PorcentajeIVA = :porcentajeIVA, @PorcentajeIEPS = :porcentajeIEPS");
            }

            $stmt->bindParam(':idCategoria', $idCategoria, PDO::PARAM_INT);
            $stmt->bindParam(':nombre', $nombreProducto, PDO::PARAM_STR);
            $stmt->bindParam(':descripcion', $descripcion, PDO::PARAM_STR);
            $stmt->bindParam(':precioMenudeo', $precioMenudeo);
            $stmt->bindParam(':precioMedioMayoreo', $precioMedioMayoreo);
            $stmt->bindParam(':precioMayoreo', $precioMayoreo);
            $stmt->bindParam(':precioCompra', $precioCompra);
            $stmt->bindParam(':stock', $stock, PDO::PARAM_INT);
            $stmt->bindParam(':fechaCaducidad', $fechaCaducidad, ($fechaCaducidad === null ? PDO::PARAM_NULL : PDO::PARAM_STR));
            $stmt->bindParam(':estado', $estado, PDO::PARAM_STR);
            $stmt->bindParam(':porcentajeIVA', $porcentajeIVA);
            $stmt->bindParam(':porcentajeIEPS', $porcentajeIEPS);

            error_log("PHP_DEBUG (productos.php): Intentando ejecutar SP: '$nombreSPParaLog' con idProducto: " . ($idProducto ?? 'NUEVO') . ", FechaCad: " . var_export($fechaCaducidad, true) . ", idCategoria: '$idCategoria'. Auditoria Configurada: ".($auditoriaConfigurada ? 'Sí' : 'No'));
            $stmt->execute();
            error_log("PHP_DEBUG (productos.php): SP '$nombreSPParaLog' ejecutado exitosamente.");
            $_SESSION['mensaje_exito'] = !empty($idProducto) ? "Producto actualizado correctamente." : "Producto agregado correctamente.";

        } elseif ($accion === 'eliminar_producto') {
            $idProductoEliminar = $_POST['idProductoEliminar'] ?? null;
             if (!$auditoriaConfigurada) {
                 error_log("PHP_CRITICAL (productos.php): Intento de eliminar_producto sin auditoría configurada para Empleado ID: '$idEmpleadoLogueado'.");
                 if ($conn->inTransaction()) $conn->rollBack();
                 header('Content-Type: application/json');
                 echo json_encode(['success' => false, 'message' => 'Error crítico de auditoría. No se pudo eliminar el producto.']);
                 exit();
            }
            if (!empty($idProductoEliminar)) {
                $nombreSPParaLog = "sp_eliminarProducto";
                $stmt = $conn->prepare("EXEC sp_eliminarProducto @idProducto = :idProducto");
                $stmt->bindParam(':idProducto', $idProductoEliminar, PDO::PARAM_INT);
                error_log("PHP_DEBUG (productos.php): Intentando ejecutar sp_eliminarProducto para id: '$idProductoEliminar'. Auditoria Configurada: ".($auditoriaConfigurada ? 'Sí' : 'No'));
                $stmt->execute();
                error_log("PHP_DEBUG (productos.php): sp_eliminarProducto ejecutado.");

                $conn->commit();
                error_log("PHP_DEBUG (productos.php): Transacción commitada para eliminar_producto.");
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Producto eliminado correctamente.']);
                exit();
            } else {
                if ($conn->inTransaction()) $conn->rollBack();
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'ID de producto no proporcionado para eliminar.']);
                exit();
            }
        }

        if ($accion !== 'eliminar_producto') { 
            $conn->commit();
            error_log("PHP_DEBUG (productos.php): Transacción commitada para acción: '$accion'.");
        }

        if ($accion !== 'eliminar_producto' && !headers_sent()) {
           header('Location: productos.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
           exit();
        }

    } catch (PDOException $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
            error_log("PHP_DEBUG (productos.php): Transacción rollbackeada debido a PDOException.");
        }

        $sqlErrorCode = $e->errorInfo[1] ?? 'N/A';
        $sqlErrorMessage = $e->errorInfo[2] ?? $e->getMessage();

        error_log("PHP_FATAL (productos.php): PDOException en acción: '$accion'. SP Intentado: '$nombreSPParaLog'. Auditoría con #InfoAuditoriaResponsable: " . ($auditoriaConfigurada ? "Sí (Empleado ID: $idEmpleadoLogueado)" : "No (o fallida)") . ". Mensaje: " . $e->getMessage() .
                  " | SQLSTATE: " . $e->getCode() .
                  " | Driver Code: " . $sqlErrorCode .
                  " | Driver Message: " . $sqlErrorMessage .
                  " | Trace: " . $e->getTraceAsString());

        $userMessage = "Error al procesar la solicitud. ";

        if ($accion === 'eliminar_producto') {
            if ($sqlErrorCode == 547) {
                $userMessage = "Error: No se puede eliminar el producto porque está referenciado en otras partes del sistema (ej. en ventas).";
            } else {
                $userMessage .= "Consulte al administrador (Cod: E-" . $sqlErrorCode . ").";
            }
            if (!headers_sent()) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $userMessage]);
                exit();
            } else {
                $_SESSION['mensaje_error'] = $userMessage; 
            }
        } else { 
            if ($sqlErrorCode == 50000) { 
                $userMessage = htmlspecialchars($sqlErrorMessage);
            } elseif ($sqlErrorCode == 547) { 
                $userMessage = "Error de referencia: Verifique los datos. Podría haber un problema con una categoría no válida o un ID de empleado incorrecto para la auditoría. (Cod: DB-547)";
            } elseif ($sqlErrorCode == 207) { 
                $userMessage = "Error de base de datos: Nombre de columna no válido. Revise la consulta (Cod: DB-207). Detalle: " . htmlspecialchars($sqlErrorMessage);
            } elseif ($sqlErrorCode == 515) { 
                $userMessage = "Error: Hay campos obligatorios que no fueron proporcionados o tienen un formato incorrecto (ej. Fecha de Caducidad es obligatoria). (Cod: DB-515)";
            } else {
                $userMessage .= "Consulte al administrador (Cod: DB-" . ($sqlErrorCode ?: 'desconocido') . ").";
            }
            $_SESSION['mensaje_error'] = $userMessage;
            $_SESSION['form_data_error'] = $_POST;
            if (!headers_sent()) {
                header('Location: productos.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
                exit();
            }
        }
    }
}

// --- OBTENER DATOS PARA LA PÁGINA ---
if (isset($conn) && $conn) {
    try {
        $stmtListaCategorias = $conn->query("SELECT idCategoria, Nombre FROM Categorias ORDER BY Nombre ASC");
        $listaCategorias = $stmtListaCategorias->fetchAll(PDO::FETCH_ASSOC);
        if ($listaCategorias === false) {
            $listaCategorias = [];
            error_log("fetchAll() devolvió false al cargar categorías en productos.php");
            if(empty($mensaje_error_db)) $mensaje_error_db = "Error al recuperar la lista de categorías.";
        }

        $sqlProductos = "SELECT p.idProducto, p.idCategoria, c.Nombre AS Categoria, p.Nombre, p.Descripcion,
                                p.PrecioMenudeo, p.PrecioMedioMayoreo, p.PrecioMayoreo, p.PrecioCompra, p.Stock,
                                p.FechaCaducidad, p.Estado, p.PorcentajeIVA, p.PorcentajeIEPS
                           FROM Productos p
                           JOIN Categorias c ON p.idCategoria = c.idCategoria";
        $paramsProductos = [];
        if (!empty($terminoBusqueda)) {
            $likeTerminoBusqueda = '%' . $terminoBusqueda . '%';
            $sqlProductos .= " WHERE (p.Nombre LIKE :busqueda_pnombre OR
                                      p.Descripcion LIKE :busqueda_pdesc OR
                                      c.Nombre LIKE :busqueda_cnombre OR
                                      p.Estado LIKE :busqueda_pestado)";
            $paramsProductos = [
                ':busqueda_pnombre' => $likeTerminoBusqueda,
                ':busqueda_pdesc'  => $likeTerminoBusqueda,
                ':busqueda_cnombre' => $likeTerminoBusqueda,
                ':busqueda_pestado' => $likeTerminoBusqueda
            ];
        }
        $sqlProductos .= " ORDER BY p.Nombre ASC";

        $stmtProductos = $conn->prepare($sqlProductos);
        $stmtProductos->execute($paramsProductos);
        $fetched_productos = $stmtProductos->fetchAll(PDO::FETCH_ASSOC);

        if ($fetched_productos !== false) {
            $productos = $fetched_productos;
        } else {
            error_log("fetchAll() devolvió false al cargar productos en productos.php");
            if(empty($mensaje_error_db)) $mensaje_error_db = "Error al recuperar la lista de productos.";
        }
    } catch (PDOException $e) {
        $e_catch_main = $e;
        error_log("Error al cargar datos para productos.php: " . $e->getMessage() . " | SQL: " . ($sqlProductos ?? "No SQL") . " | Params: " . print_r($paramsProductos, true) . " TRACE: " . $e->getTraceAsString());
        if(empty($mensaje_error_db)) $mensaje_error_db = "Error crítico al cargar datos de la página. Consulte al administrador.";
    }
} else {
    if(empty($mensaje_error_db)) $mensaje_error_db = "No hay conexión a la base de datos para cargar la página.";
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
        <h3 class="card-title">Listado de Productos</h3>
        <div class="card-tools d-flex flex-wrap align-items-center gap-2">
            <form method="GET" action="productos.php" class="input-group input-group-sm" style="max-width: 260px; flex: 1 1 200px;">
                <input type="text" name="buscar" class="form-control" placeholder="Buscar producto..." value="<?php echo htmlspecialchars($terminoBusqueda); ?>">
                <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
            </form>
            <div class="btn-group">
                <button type="button" class="btn btn-sm btn-outline-success dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-file-earmark-arrow-down"></i> Exportar
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="productos.php?export=csv&current_search=<?php echo urlencode($terminoBusqueda); ?>"><i class="bi bi-filetype-csv"></i> CSV</a></li>
                    <li><a class="dropdown-item" href="productos.php?export=pdf&current_search=<?php echo urlencode($terminoBusqueda); ?>"><i class="bi bi-filetype-pdf"></i> PDF (General)</a></li>
                    <li><a class="dropdown-item" href="productos.php?export=pdf_cad_desc&current_search=<?php echo urlencode($terminoBusqueda); ?>"><i class="bi bi-filetype-pdf"></i> PDF (Caducados/Descontinuados)</a></li>
                </ul>
            </div>
            <button type="button" class="btn btn-primary btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#modalProducto" id="btnAbrirModalAgregarProducto">
                <i class="bi bi-plus-lg"></i> Agregar Producto
            </button>
        </div>
    </div>
    <div class="card-body table-responsive p-0" style="max-height: 600px;">
        <table id="tablaProductos" class="table table-hover table-striped table-head-fixed">
            <thead>
                <tr>
                    <th class="text-center">ID</th>
                    <th>Nombre</th>
                    <th>Categoría</th>
                    <th class="text-end">P. Menudeo</th>
                    <th class="text-end">P. Compra</th>
                    <th class="text-center">Stock</th>
                    <th class="text-center">Caducidad</th>
                    <th class="text-center">Estado</th>
                    <th class="text-center">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if (isset($conn) && $conn && isset($productos) && is_array($productos) && count($productos) > 0):
                ?>
                    <?php foreach ($productos as $producto): ?>
                        <tr>
                            <td class="text-center"><?php echo htmlspecialchars($producto['idProducto']); ?></td>
                            <td><?php echo htmlspecialchars($producto['Nombre']); ?></td>
                            <td><?php echo htmlspecialchars($producto['Categoria']); ?></td>
                            <td class="text-end">$<?php echo htmlspecialchars(number_format((float)$producto['PrecioMenudeo'], 2)); ?></td>
                            <td class="text-end">$<?php echo htmlspecialchars(number_format((float)$producto['PrecioCompra'], 2)); ?></td>
                            <td class="text-center"><?php echo htmlspecialchars($producto['Stock']); ?></td>
                            <td class="text-center"><?php echo ($producto['FechaCaducidad'] ? htmlspecialchars(date("d/m/y", strtotime($producto['FechaCaducidad']))) : 'N/A'); ?></td>
                            <td class="text-center">
                                <?php
                                $estadoClass = 'badge ';
                                switch (strtolower($producto['Estado'] ?? '')) {
                                    case 'disponible': $estadoClass .= 'bg-success'; break;
                                    case 'agotado': $estadoClass .= 'bg-warning text-dark'; break;
                                    case 'caducado': $estadoClass .= 'bg-danger'; break;
                                    case 'descontinuado': $estadoClass .= 'bg-secondary'; break;
                                    default: $estadoClass .= 'bg-light text-dark'; break;
                                }
                                echo '<span class="' . $estadoClass . '">' . htmlspecialchars($producto['Estado'] ?? 'N/D') . '</span>';
                                ?>
                            </td>
                            <td class="text-center">
                                <button class="btn btn-outline-secondary btn-sm btnVerProducto"
                                        title="Ver Detalles"
                                        data-id="<?php echo htmlspecialchars($producto['idProducto']); ?>"
                                        data-nombre="<?php echo htmlspecialchars($producto['Nombre']); ?>"
                                        data-categoria="<?php echo htmlspecialchars($producto['Categoria']); ?>"
                                        data-descripcion="<?php echo htmlspecialchars($producto['Descripcion']); ?>"
                                        data-menudeo="$<?php echo htmlspecialchars(number_format((float)$producto['PrecioMenudeo'], 2)); ?>"
                                        data-mediomayoreo="$<?php echo htmlspecialchars(number_format((float)$producto['PrecioMedioMayoreo'], 2)); ?>"
                                        data-mayoreo="$<?php echo htmlspecialchars(number_format((float)$producto['PrecioMayoreo'], 2)); ?>"
                                        data-compra="$<?php echo htmlspecialchars(number_format((float)$producto['PrecioCompra'], 2)); ?>"
                                        data-stock="<?php echo htmlspecialchars($producto['Stock']); ?>"
                                        data-caducidad="<?php echo ($producto['FechaCaducidad'] ? htmlspecialchars(date("d/m/Y", strtotime($producto['FechaCaducidad']))) : 'N/A'); ?>"
                                        data-estado="<?php echo htmlspecialchars($producto['Estado'] ?? 'N/D'); ?>"
                                        data-iva="<?php echo htmlspecialchars(number_format((float)$producto['PorcentajeIVA'], 2)); ?>%"
                                        data-ieps="<?php echo htmlspecialchars(number_format((float)$producto['PorcentajeIEPS'], 2)); ?>%"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalDetalleProducto">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <button class="btn btn-info btn-sm btnEditarProducto"
                                        title="Editar Producto"
                                        data-id="<?php echo htmlspecialchars($producto['idProducto']); ?>"
                                        data-idcategoria="<?php echo htmlspecialchars($producto['idCategoria']); ?>"
                                        data-nombre="<?php echo htmlspecialchars($producto['Nombre']); ?>"
                                        data-descripcion="<?php echo htmlspecialchars($producto['Descripcion']); ?>"
                                        data-preciomenudeo="<?php echo htmlspecialchars($producto['PrecioMenudeo']); ?>"
                                        data-preciomediomayoreo="<?php echo htmlspecialchars($producto['PrecioMedioMayoreo']); ?>"
                                        data-preciomayoreo="<?php echo htmlspecialchars($producto['PrecioMayoreo']); ?>"
                                        data-preciocompra="<?php echo htmlspecialchars($producto['PrecioCompra']); ?>"
                                        data-stock="<?php echo htmlspecialchars($producto['Stock']); ?>"
                                        data-fechacaducidad="<?php echo htmlspecialchars($producto['FechaCaducidad'] ?? ''); ?>"
                                        data-estado="<?php echo htmlspecialchars($producto['Estado']); ?>"
                                        data-porcentajeiva="<?php echo htmlspecialchars($producto['PorcentajeIVA']); ?>"
                                        data-porcentajeieps="<?php echo htmlspecialchars($producto['PorcentajeIEPS']); ?>"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalProducto">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-danger btn-sm btnEliminarProducto"
                                        title="Eliminar Producto"
                                        data-id="<?php echo htmlspecialchars($producto['idProducto']); ?>"
                                        data-nombre="<?php echo htmlspecialchars($producto['Nombre']); ?>">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php elseif (isset($conn) && $conn && isset($productos) && is_array($productos) && count($productos) === 0): ?>
                    <tr><td colspan="12" class="text-center">No hay productos registrados<?php echo !empty($terminoBusqueda) ? " que coincidan con su búsqueda ('".htmlspecialchars($terminoBusqueda)."')" : ""; ?>.</td></tr>
                <?php elseif (!isset($conn) || !$conn): ?>
                    <tr><td colspan="12" class="text-center text-danger"><?php echo htmlspecialchars($mensaje_error_db ?: "No se pudo conectar a la base de datos para mostrar productos."); ?></td></tr>
                <?php else: ?>
                     <tr><td colspan="12" class="text-center text-warning">La variable de productos no es válida o no se pudo cargar.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalProducto" tabindex="-1" aria-labelledby="modalProductoLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalProductoLabel">Agregar Producto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="formProducto" method="POST" action="productos.php<?php echo !empty($terminoBusqueda) ? '?buscar='.urlencode($terminoBusqueda) : ''; ?>">
                    <input type="hidden" name="idProductoModal" id="idProductoModal">
                    <input type="hidden" name="accion" value="guardar_producto">

                    <div class="row">
                        <div class="col-md-7 mb-3">
                            <label for="nombreProductoModal" class="form-label">Nombre del Producto*</label>
                            <input type="text" class="form-control" id="nombreProductoModal" name="nombreProducto" value="<?php echo htmlspecialchars($form_data_error['nombreProducto'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-5 mb-3">
                            <label for="idCategoriaModal" class="form-label">Categoría*</label>
                            <select class="form-select" id="idCategoriaModal" name="idCategoria" required>
                                <option value="">Seleccionar categoría...</option>
                                <?php foreach ($listaCategorias as $categoria): ?>
                                    <option value="<?php echo htmlspecialchars($categoria['idCategoria']); ?>" <?php echo (isset($form_data_error['idCategoria']) && $form_data_error['idCategoria'] == $categoria['idCategoria']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($categoria['Nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="descripcionModal" class="form-label">Descripción</label>
                        <textarea class="form-control" id="descripcionModal" name="descripcion" rows="2"><?php echo htmlspecialchars($form_data_error['descripcion'] ?? ''); ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label for="precioCompraModal" class="form-label">P. Compra*</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="precioCompraModal" name="precioCompra" value="<?php echo htmlspecialchars($form_data_error['precioCompra'] ?? '0.00'); ?>" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="precioMenudeoModal" class="form-label">P. Menudeo*</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="precioMenudeoModal" name="precioMenudeo" value="<?php echo htmlspecialchars($form_data_error['precioMenudeo'] ?? '0.00'); ?>" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="precioMedioMayoreoModal" class="form-label">P. Medio Mayoreo*</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="precioMedioMayoreoModal" name="precioMedioMayoreo" value="<?php echo htmlspecialchars($form_data_error['precioMedioMayoreo'] ?? '0.00'); ?>" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="precioMayoreoModal" class="form-label">P. Mayoreo*</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="precioMayoreoModal" name="precioMayoreo" value="<?php echo htmlspecialchars($form_data_error['precioMayoreo'] ?? '0.00'); ?>" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="stockModal" class="form-label">Stock*</label>
                            <input type="number" step="1" min="0" class="form-control" id="stockModal" name="stock" value="<?php echo htmlspecialchars($form_data_error['stock'] ?? '0'); ?>" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="fechaCaducidadModal" class="form-label">Fecha Caducidad*</label> <input type="date" class="form-control" id="fechaCaducidadModal" name="fechaCaducidad" value="<?php echo htmlspecialchars($form_data_error['fechaCaducidad'] ?? ''); ?>" required >
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="estadoModal" class="form-label">Estado*</label>
                            <select class="form-select" id="estadoModal" name="estado" required>
                                <option value="Disponible" <?php echo ((isset($form_data_error['estado']) && $form_data_error['estado'] == 'Disponible') || !isset($form_data_error['estado'])) ? 'selected' : ''; ?>>Disponible</option>
                                <option value="Agotado" <?php echo (isset($form_data_error['estado']) && $form_data_error['estado'] == 'Agotado') ? 'selected' : ''; ?>>Agotado</option>
                                <option value="Caducado" <?php echo (isset($form_data_error['estado']) && $form_data_error['estado'] == 'Caducado') ? 'selected' : ''; ?>>Caducado</option>
                                <option value="Descontinuado" <?php echo (isset($form_data_error['estado']) && $form_data_error['estado'] == 'Descontinuado') ? 'selected' : ''; ?>>Descontinuado</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="porcentajeIVAModal" class="form-label">IVA (%)</label>
                            <input type="number" step="0.01" min="0" max="100" class="form-control" id="porcentajeIVAModal" name="porcentajeIVA" value="<?php echo htmlspecialchars($form_data_error['porcentajeIVA'] ?? '16.00'); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="porcentajeIEPSModal" class="form-label">IEPS (%)</label>
                            <input type="number" step="0.01" min="0" max="100" class="form-control" id="porcentajeIEPSModal" name="porcentajeIEPS" value="<?php echo htmlspecialchars($form_data_error['porcentajeIEPS'] ?? '0.00'); ?>">
                        </div>
                    </div>

                    <div id="errorValidacionProductoModal" class="text-danger mt-2 mb-3" style="min-height: 1.2em; font-weight: bold;"></div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar Producto</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detalle Producto -->
<div class="modal fade" id="modalDetalleProducto" tabindex="-1" aria-labelledby="modalDetalleProductoLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalDetalleProductoLabel"><i class="bi bi-box-seam me-2"></i>Detalles del Producto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center pb-3 mb-3 border-bottom gap-2">
                    <div>
                        <h5 class="mb-1 fw-bold" id="detProdNombre">—</h5>
                        <small class="text-muted">ID: <span id="detProdId">—</span> &middot; Categoría: <span id="detProdCategoria">—</span></small>
                    </div>
                    <span class="badge" id="detProdEstadoBadge">—</span>
                </div>
                <p class="text-muted small mb-3" id="detProdDescripcion">—</p>
                <div class="row g-3">
                    <div class="col-md-6">
                        <h6 class="text-uppercase text-muted small fw-bold mb-2">Precios</h6>
                        <dl class="row mb-0 small">
                            <dt class="col-6 text-muted">Menudeo</dt><dd class="col-6 fw-semibold" id="detProdMenudeo">—</dd>
                            <dt class="col-6 text-muted">Medio Mayoreo</dt><dd class="col-6" id="detProdMedioMayoreo">—</dd>
                            <dt class="col-6 text-muted">Mayoreo</dt><dd class="col-6" id="detProdMayoreo">—</dd>
                            <dt class="col-6 text-muted">Compra</dt><dd class="col-6" id="detProdCompra">—</dd>
                        </dl>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-uppercase text-muted small fw-bold mb-2">Inventario e Impuestos</h6>
                        <dl class="row mb-0 small">
                            <dt class="col-6 text-muted">Stock Actual</dt><dd class="col-6 fw-semibold" id="detProdStock">—</dd>
                            <dt class="col-6 text-muted">Caducidad</dt><dd class="col-6" id="detProdCaducidad">—</dd>
                            <dt class="col-6 text-muted">IVA</dt><dd class="col-6" id="detProdIva">—</dd>
                            <dt class="col-6 text-muted">IEPS</dt><dd class="col-6" id="detProdIeps">—</dd>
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
    document.querySelectorAll('.btnVerProducto').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('detProdNombre').textContent = this.dataset.nombre;
            document.getElementById('detProdId').textContent = this.dataset.id;
            document.getElementById('detProdCategoria').textContent = this.dataset.categoria;
            document.getElementById('detProdDescripcion').textContent = this.dataset.descripcion;
            document.getElementById('detProdMenudeo').textContent = this.dataset.menudeo;
            document.getElementById('detProdMedioMayoreo').textContent = this.dataset.mediomayoreo;
            document.getElementById('detProdMayoreo').textContent = this.dataset.mayoreo;
            document.getElementById('detProdCompra').textContent = this.dataset.compra;
            document.getElementById('detProdStock').textContent = this.dataset.stock;
            document.getElementById('detProdCaducidad').textContent = this.dataset.caducidad;
            document.getElementById('detProdIva').textContent = this.dataset.iva;
            document.getElementById('detProdIeps').textContent = this.dataset.ieps;
            const badge = document.getElementById('detProdEstadoBadge');
            badge.textContent = this.dataset.estado;
            const st = (this.dataset.estado || '').toLowerCase();
            badge.className = 'badge ' + (st === 'disponible' ? 'bg-success' : st === 'agotado' ? 'bg-warning text-dark' : st === 'caducado' ? 'bg-danger' : 'bg-secondary');
        });
    });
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

    const modalProductoEl = document.getElementById('modalProducto');
    const modalProducto = modalProductoEl ? new bootstrap.Modal(modalProductoEl) : null;
    const formProducto = document.getElementById('formProducto');
    const modalProductoLabel = document.getElementById('modalProductoLabel');
    const idProductoModalInput = document.getElementById('idProductoModal');
    const idCategoriaModalInput = document.getElementById('idCategoriaModal');
    const nombreProductoModalInput = document.getElementById('nombreProductoModal');
    const descripcionModalInput = document.getElementById('descripcionModal');
    const precioMenudeoModalInput = document.getElementById('precioMenudeoModal');
    const precioMedioMayoreoModalInput = document.getElementById('precioMedioMayoreoModal');
    const precioMayoreoModalInput = document.getElementById('precioMayoreoModal');
    const precioCompraModalInput = document.getElementById('precioCompraModal');
    const stockModalInput = document.getElementById('stockModal');
    const fechaCaducidadModalInput = document.getElementById('fechaCaducidadModal');
    const estadoModalInput = document.getElementById('estadoModal');
    const porcentajeIVAModalInput = document.getElementById('porcentajeIVAModal');
    const porcentajeIEPSModalInput = document.getElementById('porcentajeIEPSModal');
    const errorValidacionProductoModalDiv = document.getElementById('errorValidacionProductoModal');
    const currentSearchTermGlobal = new URLSearchParams(window.location.search).get('buscar') || '';

    const btnAbrirModal = document.getElementById('btnAbrirModalAgregarProducto');
    if(btnAbrirModal) {
        btnAbrirModal.addEventListener('click', function() {
            if(modalProductoLabel) modalProductoLabel.textContent = 'Agregar Producto';
            if(formProducto) formProducto.reset();
            if(idProductoModalInput) idProductoModalInput.value = '';
            if(idCategoriaModalInput) idCategoriaModalInput.value = "";
            if(estadoModalInput) estadoModalInput.value = "Disponible";
            if(porcentajeIVAModalInput) porcentajeIVAModalInput.value = '16.00';
            if(porcentajeIEPSModalInput) porcentajeIEPSModalInput.value = '0.00';
            if(precioCompraModalInput) precioCompraModalInput.value = '0.00';
            if(precioMenudeoModalInput) precioMenudeoModalInput.value = '0.00';
            if(precioMedioMayoreoModalInput) precioMedioMayoreoModalInput.value = '0.00';
            if(precioMayoreoModalInput) precioMayoreoModalInput.value = '0.00';
            if(stockModalInput) stockModalInput.value = '0';
            if(fechaCaducidadModalInput) fechaCaducidadModalInput.value = '';

            if(errorValidacionProductoModalDiv) errorValidacionProductoModalDiv.innerHTML = ''; 
            document.querySelectorAll('#formProducto .is-invalid').forEach(el => el.classList.remove('is-invalid'));

            if(formProducto){
                let actionUrl = 'productos.php';
                if (currentSearchTermGlobal) {
                    actionUrl += '?buscar=' + encodeURIComponent(currentSearchTermGlobal);
                }
                formProducto.setAttribute('action', actionUrl);
            }
        });
    }

    document.querySelectorAll('.btnEditarProducto').forEach(button => {
        button.addEventListener('click', function() {
            if(modalProductoLabel) modalProductoLabel.textContent = 'Editar Producto';
            if(formProducto) formProducto.reset();
            document.querySelectorAll('#formProducto .is-invalid').forEach(el => el.classList.remove('is-invalid'));

            if(idProductoModalInput) idProductoModalInput.value = this.dataset.id;
            if(idCategoriaModalInput) idCategoriaModalInput.value = this.dataset.idcategoria;
            if(nombreProductoModalInput) nombreProductoModalInput.value = this.dataset.nombre;
            if(descripcionModalInput) descripcionModalInput.value = this.dataset.descripcion;
            if(precioMenudeoModalInput) precioMenudeoModalInput.value = parseFloat(this.dataset.preciomenudeo || 0).toFixed(2);
            if(precioMedioMayoreoModalInput) precioMedioMayoreoModalInput.value = parseFloat(this.dataset.preciomediomayoreo || 0).toFixed(2);
            if(precioMayoreoModalInput) precioMayoreoModalInput.value = parseFloat(this.dataset.preciomayoreo || 0).toFixed(2);
            if(precioCompraModalInput) precioCompraModalInput.value = parseFloat(this.dataset.preciocompra || 0).toFixed(2);
            if(stockModalInput) stockModalInput.value = this.dataset.stock;
            if(fechaCaducidadModalInput) fechaCaducidadModalInput.value = this.dataset.fechacaducidad;
            if(estadoModalInput) estadoModalInput.value = this.dataset.estado;
            if(porcentajeIVAModalInput) porcentajeIVAModalInput.value = parseFloat(this.dataset.porcentajeiva || 16).toFixed(2);
            if(porcentajeIEPSModalInput) porcentajeIEPSModalInput.value = parseFloat(this.dataset.porcentajeieps || 0).toFixed(2);

            if(errorValidacionProductoModalDiv) errorValidacionProductoModalDiv.innerHTML = '';

            if(formProducto){
                let actionUrl = 'productos.php';
                if (currentSearchTermGlobal) {
                    actionUrl += '?buscar=' + encodeURIComponent(currentSearchTermGlobal);
                }
                formProducto.setAttribute('action', actionUrl);
            }
            setTimeout(validarProductoModal, 50);
        });
    });

    <?php if ((isset($form_data_error) && !empty($form_data_error)) && !empty($mensaje_error)): ?>
    if(modalProducto) {
        if(document.getElementById('idProductoModal').value && "<?php echo isset($form_data_error['idProductoModal']) ? $form_data_error['idProductoModal'] : ''; ?>") {
            if(modalProductoLabel) modalProductoLabel.textContent = 'Editar Producto';
        } else {
            if(modalProductoLabel) modalProductoLabel.textContent = 'Agregar Producto';
        }
        modalProducto.show();
        setTimeout(validarProductoModal, 100);
    }
    <?php endif; ?>

    function validarProductoModal() {
        if (!fechaCaducidadModalInput || !estadoModalInput || !stockModalInput || !errorValidacionProductoModalDiv) {
             console.warn("Elementos del modal para validación no encontrados.");
             return true;
        }
        const fechaCaducidadStr = fechaCaducidadModalInput.value;
        const estadoSeleccionado = estadoModalInput.value;
        const stockValor = parseInt(stockModalInput.value, 10);
        let esValido = true;
        let mensajesValidacion = []; 

        errorValidacionProductoModalDiv.innerHTML = '';
        [fechaCaducidadModalInput, estadoModalInput, stockModalInput].forEach(el => el.classList.remove('is-invalid'));

        if (fechaCaducidadStr && estadoSeleccionado === 'Disponible') {
            const partesFecha = fechaCaducidadStr.split('-');
            const fechaCad = new Date(parseInt(partesFecha[0]), parseInt(partesFecha[1]) - 1, parseInt(partesFecha[2]));
            fechaCad.setHours(0, 0, 0, 0);
            const hoy = new Date();
            hoy.setHours(0, 0, 0, 0);
            if (fechaCad < hoy) {
                esValido = false;
                mensajesValidacion.push('No puede estar "Disponible" si la fecha de caducidad ya pasó.');
                fechaCaducidadModalInput.classList.add('is-invalid');
                estadoModalInput.classList.add('is-invalid');
            }
        }

        if (!isNaN(stockValor)) {
            if (stockValor <= 0 && estadoSeleccionado === 'Disponible') {
                esValido = false;
                mensajesValidacion.push('Con stock 0 o negativo, el estado no puede ser "Disponible". Considere "Agotado".');
                stockModalInput.classList.add('is-invalid');
                estadoModalInput.classList.add('is-invalid');
            } else if (stockValor > 0 && estadoSeleccionado === 'Agotado') {
                let productoNoCaducado = true;
                if (fechaCaducidadStr) {
                    const partesFecha = fechaCaducidadStr.split('-');
                    const fechaCad = new Date(parseInt(partesFecha[0]), parseInt(partesFecha[1]) - 1, parseInt(partesFecha[2]));
                    fechaCad.setHours(0,0,0,0);
                    const hoy = new Date();
                    hoy.setHours(0,0,0,0);
                    if (fechaCad < hoy) productoNoCaducado = false; 
                }
                if (productoNoCaducado) {
                    esValido = false;
                    mensajesValidacion.push('Con stock disponible y no caducado, el estado no debería ser "Agotado". Considere "Disponible".');
                    stockModalInput.classList.add('is-invalid');
                    estadoModalInput.classList.add('is-invalid');
                }
            }
        }

        if (!fechaCaducidadStr && fechaCaducidadModalInput.hasAttribute('required')) {
           esValido = false;
           mensajesValidacion.push('La fecha de caducidad es obligatoria.');
           fechaCaducidadModalInput.classList.add('is-invalid');
        }


        if (!esValido) {
            errorValidacionProductoModalDiv.innerHTML = mensajesValidacion.join('<br>');
        }
        return esValido;
    }

    if (fechaCaducidadModalInput) fechaCaducidadModalInput.addEventListener('change', validarProductoModal);
    if (estadoModalInput) estadoModalInput.addEventListener('change', validarProductoModal);
    if (stockModalInput) stockModalInput.addEventListener('input', validarProductoModal);

    if (formProducto) {
        formProducto.addEventListener('submit', function(event) {
            if (!validarProductoModal()) { 
                event.preventDefault();
                return; 
            }
        });
    }

    document.querySelectorAll('.btnEliminarProducto').forEach(button => {
        button.addEventListener('click', function() {
            const idProducto = this.dataset.id;
            const nombreProducto = this.dataset.nombre;
            const redirectUrl = 'productos.php' + (currentSearchTermGlobal ? '?buscar=' + encodeURIComponent(currentSearchTermGlobal) : '');
            let fetchActionUrl = 'productos.php'; 


            Swal.fire({
                title: '¿Estás seguro?',
                text: `¡No podrás revertir la eliminación del producto "${htmlspecialchars(nombreProducto)}"!`, 
                icon: 'warning',showCancelButton: true,confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',confirmButtonText: 'Sí, ¡eliminar!',cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('accion', 'eliminar_producto');
                    formData.append('idProductoEliminar', idProducto);


                    fetch(fetchActionUrl, { method: 'POST', body: formData })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('¡Eliminado!', data.message, 'success').then(() => { window.location.href = redirectUrl; });
                        } else { Swal.fire('Error', data.message, 'error'); }
                    })
                    .catch(error => {
                        console.error('Error al eliminar producto:', error);
                        Swal.fire('Error', 'Ocurrió un error al intentar eliminar el producto.', 'error');
                    });
                }
            });
        });
    });

    function htmlspecialchars(str) {
        if (typeof str !== 'string') return '';
        return str.replace(/[&<>"']/g, function (match) {
            const chars = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            };
            return chars[match];
        });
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
    }, 7000); 
});
</script>