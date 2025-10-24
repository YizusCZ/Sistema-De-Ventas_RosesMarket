<?php
session_start();
include_once '../config.php'; 
$tcpdfPath = __DIR__ . '/../vendor/tecnickcom/tcpdf/tcpdf.php'; 

$usuarioEnSesion = $_SESSION['usuario'] ?? null;
$idEmpleadoEnSesion = $_SESSION['id_Empleado'] ?? null;
$idUsuarioSistemaEnSesion = $_SESSION['id_Usuario'] ?? null;
$redirectToLogin = false;
$rolUsuario = isset($_SESSION['rol']) ? htmlspecialchars($_SESSION['rol']) : 'Rol no definido';


if ($usuarioEnSesion === null || !isset($idEmpleadoEnSesion) || !isset($idUsuarioSistemaEnSesion) ) {
    error_log("PHP_AUTH_FAIL (ventas_historial.php): Variables de sesión incompletas.");
    $redirectToLogin = true;
} elseif ((!is_numeric($idEmpleadoEnSesion) || (int)$idEmpleadoEnSesion <= 0) || (!is_numeric($idUsuarioSistemaEnSesion) || (int)$idUsuarioSistemaEnSesion <= 0) ) {
    error_log("PHP_AUTH_FAIL (ventas_historial.php): IDs de sesión no válidos.");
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

$paginaTitulo = "Historial de Ventas";
$breadcrumbActual = "Historial de Ventas";
$currentPage = basename($_SERVER['PHP_SELF']);

$mensaje_exito = $_SESSION['mensaje_exito'] ?? '';
$mensaje_error = $_SESSION['mensaje_error'] ?? '';
$mensaje_error_db = '';
unset($_SESSION['mensaje_exito'], $_SESSION['mensaje_error']);

$ventas = [];
$filtros = [
    'fecha_inicio' => $_GET['fecha_inicio'] ?? '',
    'fecha_fin' => $_GET['fecha_fin'] ?? '',
    'idCliente' => filter_input(INPUT_GET, 'idCliente', FILTER_VALIDATE_INT) ?: '',
    'idEmpleado' => filter_input(INPUT_GET, 'idEmpleado', FILTER_VALIDATE_INT) ?: ''
];
$listaClientes = [];
$listaEmpleados = [];

if (!isset($conn) || !$conn) {
    $mensaje_error_db = "Error crítico: No se pudo conectar a la base de datos.";
} else {
    try {
        $stmtClientes = $conn->query("SELECT c.idCliente, CONCAT(p.Nombres, ' ', p.Paterno, ISNULL(' ' + p.Materno, '')) AS NombreCompleto FROM Clientes c JOIN Personas p ON c.idPersona = p.idPersona ORDER BY NombreCompleto");
        $listaClientes = $stmtClientes->fetchAll(PDO::FETCH_ASSOC);
        $stmtEmpleados = $conn->query("SELECT e.idEmpleado, CONCAT(p.Nombres, ' ', p.Paterno, ISNULL(' ' + p.Materno, '')) AS NombreCompleto FROM Empleados e JOIN Personas p ON e.idPersona = p.idPersona ORDER BY NombreCompleto");
        $listaEmpleados = $stmtEmpleados->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $mensaje_error_db = (isset($mensaje_error_db) ? $mensaje_error_db . " " : '') . "Error al cargar listas para filtros: " . htmlspecialchars($e->getMessage());
        error_log("Error al cargar filtros (ventas_historial.php): " . $e->getMessage());
    }

    if (isset($_GET['accion']) && $_GET['accion'] === 'imprimir_factura' && isset($_GET['idVenta'])) {
        $idVentaImprimir = filter_var($_GET['idVenta'], FILTER_VALIDATE_INT);
        if (!$idVentaImprimir) {
            $_SESSION['mensaje_error'] = "ID de Venta no válido para imprimir.";
            header('Location: ventas_historial.php?' . http_build_query(array_filter($filtros))); exit;
        }
        if (!file_exists($tcpdfPath)) {
            $_SESSION['mensaje_error'] = "Error: TCPDF no encontrado en la ruta: " . htmlspecialchars($tcpdfPath);
            header('Location: ventas_historial.php?' . http_build_query(array_filter($filtros))); exit;
        }
        require_once($tcpdfPath);

        try {
            $stmtFactura = $conn->prepare("EXEC sp_obtenerDatosFactura @idVenta = :idVenta");
            $stmtFactura->bindParam(':idVenta', $idVentaImprimir, PDO::PARAM_INT);
            $stmtFactura->execute();

            $datosEmpresa = $stmtFactura->fetch(PDO::FETCH_ASSOC); $stmtFactura->nextRowset();
            $datosVenta = $stmtFactura->fetch(PDO::FETCH_ASSOC); $stmtFactura->nextRowset();
            $detallesVenta = $stmtFactura->fetchAll(PDO::FETCH_ASSOC);

            if (!$datosVenta || !$datosEmpresa) {
                $_SESSION['mensaje_error'] = "No se encontraron datos para la venta ID: " . htmlspecialchars($idVentaImprimir);
                header('Location: ventas_historial.php?' . http_build_query(array_filter($filtros))); exit;
            }
            
            $pdf = new TCPDF('P', 'mm', 'LETTER', true, 'UTF-8', false);
            $pdf->SetCreator(PDF_CREATOR);
            $pdf->SetAuthor(htmlspecialchars($datosEmpresa['NombreEmpresa']));
            $pdf->SetTitle('Factura Venta ' . htmlspecialchars($datosVenta['idVenta']));
            $pdf->SetSubject('Factura de Venta');
            $pdf->setPrintHeader(false);
            $pdf->setPrintFooter(true);
            $margins = $pdf->getMargins();
            $pdf->SetMargins($margins['left'], $margins['top'], $margins['right']); // Usar márgenes por defecto o ajustar aquí
            $pdf->SetAutoPageBreak(TRUE, $pdf->getMargins()['bottom']); // Usar margen inferior por defecto para page break
            $pdf->AddPage();

            $logoPathForPdf = realpath($logoEmpresaSmall);
            $logoX = $pdf->GetX(); 
            $logoY = $pdf->GetY(); 
            $logoWidth = 30;
            $logoMaxHeight = 20;
            $logoActualHeight = $logoMaxHeight;

            if ($logoPathForPdf && file_exists($logoPathForPdf) && ($imgSize = @getimagesize($logoPathForPdf))) {
                if ($imgSize[0] > 0 && $imgSize[1] > 0) { 
                    $imgRatio = $imgSize[0] / $imgSize[1];
                    $logoActualHeight = $logoWidth / $imgRatio;
                    if ($logoActualHeight > $logoMaxHeight) {
                        $logoActualHeight = $logoMaxHeight;
                    }
                }
                $pdf->Image($logoPathForPdf, $logoX, $logoY, $logoWidth, $logoActualHeight, '', '', 'T', false, 300, 'L');
            } else {
                error_log("PHP_WARNING (ventas_historial.php PDF): Logo no encontrado/inválido en " . $logoEmpresaSmall);
                $pdf->SetFont('helvetica', 'I', 8);
                $pdf->MultiCell($logoWidth, 15, '[Logo no disponible]', 1, 'C', 0, 0, $logoX, $logoY, true, 0, false, true, 15, 'M');
                $logoActualHeight = 15;
            }
            $yAfterLogo = $logoY + $logoActualHeight;

            $empresaInfoX = $logoX + $logoWidth + 5;
            $empresaMargins = $pdf->getMargins();
            $empresaInfoWidth = $pdf->GetPageWidth() - $empresaInfoX - $empresaMargins['right'];

            $pdf->SetFont('helvetica', 'B', 11);
            $pdf->SetXY($empresaInfoX, $logoY);
            $pdf->MultiCell($empresaInfoWidth, 6, htmlspecialchars($datosEmpresa['NombreEmpresa']), 0, 'L', 0, 1, $empresaInfoX, $logoY);
            
            $pdf->SetFont('helvetica', '', 8);
            $pdf->SetX($empresaInfoX); $pdf->MultiCell($empresaInfoWidth, 4, 'RFC: ' . htmlspecialchars($datosEmpresa['RFCEmpresa']), 0, 'L', 0, 1, $empresaInfoX, $pdf->GetY());
            
            $addressText = htmlspecialchars($datosEmpresa['DireccionEmpresa']);
            $pdf->SetX($empresaInfoX); $pdf->MultiCell($empresaInfoWidth, 4, $addressText, 0, 'L', 0, 1, $empresaInfoX, $pdf->GetY());
            
            $pdf->SetX($empresaInfoX); $pdf->MultiCell($empresaInfoWidth, 4, 'Régimen Fiscal: ' . htmlspecialchars($datosEmpresa['RegimenFiscalEmpresa']), 0, 'L', 0, 1, $empresaInfoX, $pdf->GetY());
            $yAfterEmpresaInfo = $pdf->GetY();

            $pdf->SetY(max($yAfterLogo, $yAfterEmpresaInfo) + 3);

            $margins = $pdf->getMargins();
            $usableWidth = $pdf->GetPageWidth() - $margins['left'] - $margins['right'];
            $colWidth1 = $usableWidth / 2;
            $colWidth2 = $colWidth1;
            $currentY = $pdf->GetY();

            $pdf->SetFont('helvetica', 'B', 9);
            $pdf->Cell($colWidth1, 6, 'DATOS DE LA FACTURA', 'LTR', 0, 'C');
            $pdf->Cell($colWidth2, 6, 'DATOS DEL CLIENTE', 'LTR', 1, 'C');
            
            $lineHeightFacturaCliente = 4.5;
            $pdf->SetFont('helvetica', '', 7.5);

            // Fila 1
            $pdf->Cell($colWidth1, $lineHeightFacturaCliente, ' Folio Venta: ' . htmlspecialchars($datosVenta['idVenta']), 'LR', 0, 'L');
            $pdf->Cell($colWidth2, $lineHeightFacturaCliente, ' Cliente: ' . htmlspecialchars($datosVenta['NombreCliente'].' '.$datosVenta['PaternoCliente'].' '.$datosVenta['MaternoCliente']), 'R', 1, 'L');
            // Fila 2
            $pdf->Cell($colWidth1, $lineHeightFacturaCliente, ' Fecha: ' . htmlspecialchars(date('d/m/Y H:i:s', strtotime($datosVenta['FechaVenta']))), 'LR', 0, 'L');
            $pdf->Cell($colWidth2, $lineHeightFacturaCliente, ' RFC: ' . htmlspecialchars($datosVenta['RFCCliente']), 'R', 1, 'L');
            // Fila 3
            $pdf->Cell($colWidth1, $lineHeightFacturaCliente, ' Tipo de Pago: ' . htmlspecialchars($datosVenta['TipoPago']), 'LR', 0, 'L');
            $pdf->Cell($colWidth2, $lineHeightFacturaCliente, ' Email: ' . htmlspecialchars($datosVenta['EmailCliente']), 'R', 1, 'L');
            // Fila 4 (última)
            $pdf->Cell($colWidth1, $lineHeightFacturaCliente, ' Atendió: ' . htmlspecialchars($datosVenta['NombreEmpleado']), 'LBR', 0, 'L');
            $pdf->Cell($colWidth2, $lineHeightFacturaCliente, ' Teléfono: ' . htmlspecialchars($datosVenta['TelefonoCliente']), 'BR', 1, 'L');
            
            $pdf->Ln(5);

            // --- Tabla de Detalles ---
            $pdf->SetFont('helvetica', 'B', 7.5);
            $pdf->SetFillColor(220, 220, 220);
            // Anchos de columna: ID Prod, Cant, Descripción, P.Unit, Desc, Subtotal, Total
            $w = array(18, 12, 68, 22, 22, 27, 27); 
            $header = array('ID Prod.', 'Cant.', 'Descripción', 'P. Unit.', 'Descuento', 'Subtotal', 'Total');
            for($i = 0; $i < count($header); $i++) $pdf->Cell($w[$i], 6, $header[$i], 1, 0, 'C', 1);
            $pdf->Ln();

            $pdf->SetFont('helvetica', '', 7);
            $pdf->SetFillColor(245, 245, 245); $fill = 0;
            $minRowHeight = 5; 

            foreach ($detallesVenta as $detalle) {
                $cellData = [];
                $cellData[0] = htmlspecialchars($detalle['CodigoProductoInterno']);
                $cellData[1] = $detalle['Cantidad'];
                
                $descripcionText = htmlspecialchars('(ID:' . $detalle['CodigoProductoInterno'] . ') ' . $detalle['NombreProducto']);
                if (!empty($detalle['PromocionAplicada'])) { 
                    $descripcionText .= "\n" . 'Promo: ' . htmlspecialchars($detalle['PromocionAplicada']);
                }
                $cellData[2] = $descripcionText;
                $cellData[3] = '$'.number_format($detalle['PrecioUnitario'], 2);
                $cellData[4] = '$'.number_format($detalle['Descuento'], 2);
                $cellData[5] = '$'.number_format($detalle['SubtotalProducto'], 2);
                $cellData[6] = '$'.number_format($detalle['TotalProducto'], 2);

                $rowMaxHeight = $minRowHeight;
                for ($i = 0; $i < count($w); $i++) {
                    $cellHeight = $pdf->getStringHeight($w[$i], (string)$cellData[$i], false, true, '', 1);
                    if ($cellHeight > $rowMaxHeight) {
                        $rowMaxHeight = $cellHeight;
                    }
                }
                $rowMaxHeight = max($rowMaxHeight, $minRowHeight); // Asegurar altura mínima

                $currentX = $pdf->GetX();
                $currentY = $pdf->GetY();
                $aligns = ['L', 'C', 'L', 'R', 'R', 'R', 'R'];

                for ($i = 0; $i < count($w); $i++) {
                    $isLastCellInRow = ($i == count($w) - 1);
                    $pdf->MultiCell($w[$i], $rowMaxHeight, (string)$cellData[$i], 1, $aligns[$i], $fill, ($isLastCellInRow ? 1 : 0), $currentX, $currentY, true, 0, false, true, $rowMaxHeight, 'M');
                    if (!$isLastCellInRow) {
                        $currentX += $w[$i];
                    }
                }
                $fill = !$fill;
            }
            $pdf->Ln(1);

            // --- Totales ---
            $labelWidth = 35;
            $valueWidth = 30;
            $totalsStartX = $pdf->GetPageWidth() - $pdf->getMargins()['right'] - $labelWidth - $valueWidth;

            $pdf->SetFont('helvetica', '', 8);
            $pdf->SetX($totalsStartX); $pdf->Cell($labelWidth, 5, 'Subtotal:', 0, 0, 'R'); $pdf->Cell($valueWidth, 5, '$' . number_format($datosVenta['SubtotalVenta'], 2), 0, 1, 'R');
            
            $porcentajeIVAText = 'IVA';
            if(isset($datosVenta['PorcentajeIVAAplicado']) && is_numeric($datosVenta['PorcentajeIVAAplicado'])) {
                $porcentajeIVAText .= ' (' . number_format($datosVenta['PorcentajeIVAAplicado'], 0) . '%):';
            } else { $porcentajeIVAText .= ':'; }
            $pdf->SetX($totalsStartX); $pdf->Cell($labelWidth, 5, $porcentajeIVAText, 0, 0, 'R'); $pdf->Cell($valueWidth, 5, '$' . number_format($datosVenta['IVAVenta'], 2), 0, 1, 'R');
            
            if (isset($datosVenta['IEPSVenta']) && $datosVenta['IEPSVenta'] > 0) {
                $pdf->SetX($totalsStartX); $pdf->Cell($labelWidth, 5, 'IEPS:', 0, 0, 'R'); $pdf->Cell($valueWidth, 5, '$' . number_format($datosVenta['IEPSVenta'], 2), 0, 1, 'R');
            }
            $pdf->SetFont('helvetica', 'B', 9);
            $pdf->SetX($totalsStartX); $pdf->Cell($labelWidth, 6, 'TOTAL:', 0, 0, 'R'); $pdf->Cell($valueWidth, 6, '$' . number_format($datosVenta['TotalVenta'], 2), 0, 1, 'R');
            
            ob_end_clean();
            $pdf->Output('Factura_Venta_' . $idVentaImprimir . '.pdf', 'I');
            exit;

        } catch (PDOException $e) {
            $_SESSION['mensaje_error'] = "Error al generar factura PDF: " . htmlspecialchars($e->getMessage());
            error_log("Error al generar factura PDF para venta ID $idVentaImprimir: " . $e->getMessage());
            header('Location: ventas_historial.php?' . http_build_query(array_filter($filtros)));
            exit;
        }
    }

    $sqlVentas = "SELECT V.idVenta, V.Fecha, V.Total, V.TipoPago, 
                         CONCAT(PC.Nombres, ' ', PC.Paterno, ISNULL(' ' + PC.Materno, '')) AS NombreCliente,
                         CONCAT(PE.Nombres, ' ', PE.Paterno, ISNULL(' ' + PE.Materno, '')) AS NombreEmpleado
                  FROM Ventas V
                  JOIN Clientes C ON V.idCliente = C.idCliente JOIN Personas PC ON C.idPersona = PC.idPersona
                  JOIN Empleados E ON V.idEmpleado = E.idEmpleado JOIN Personas PE ON E.idPersona = PE.idPersona
                  WHERE 1=1";
    $params = [];
    if (!empty($filtros['fecha_inicio'])) { $sqlVentas .= " AND V.Fecha >= :fecha_inicio"; $params[':fecha_inicio'] = $filtros['fecha_inicio']; }
    if (!empty($filtros['fecha_fin'])) { $sqlVentas .= " AND V.Fecha <= :fecha_fin"; $params[':fecha_fin'] = $filtros['fecha_fin']; }
    if (!empty($filtros['idCliente'])) { $sqlVentas .= " AND V.idCliente = :idCliente"; $params[':idCliente'] = $filtros['idCliente']; }
    if (!empty($filtros['idEmpleado'])) { $sqlVentas .= " AND V.idEmpleado = :idEmpleado"; $params[':idEmpleado'] = $filtros['idEmpleado']; }
    $sqlVentas .= " ORDER BY V.idVenta DESC";

    try {
        $stmt = $conn->prepare($sqlVentas);
        $stmt->execute($params);
        $ventas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $current_error = !empty($mensaje_error) ? $mensaje_error . " " : '';
        $mensaje_error = $current_error . "Error al cargar historial de ventas: " . htmlspecialchars($e->getMessage());
        error_log("Error al cargar historial (ventas_historial.php): " . $e->getMessage() . " SQL: " . $sqlVentas . " Params: " . print_r($params, true));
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
        <?php echo $mensaje_error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
 <?php if (!empty($mensaje_error_db)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($mensaje_error_db); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

    <div class="card mb-4">
        <div class="card-header"><i class="bi bi-filter me-1"></i>Filtros del Historial</div>
        <div class="card-body">
            <form method="GET" action="ventas_historial.php">
                <div class="row">
                    <div class="col-md-3 mb-3"><label for="fecha_inicio" class="form-label">Fecha Inicio:</label><input type="date" class="form-control form-control-sm" id="fecha_inicio" name="fecha_inicio" value="<?php echo htmlspecialchars($filtros['fecha_inicio']); ?>"></div>
                    <div class="col-md-3 mb-3"><label for="fecha_fin" class="form-label">Fecha Fin:</label><input type="date" class="form-control form-control-sm" id="fecha_fin" name="fecha_fin" value="<?php echo htmlspecialchars($filtros['fecha_fin']); ?>"></div>
                    <div class="col-md-3 mb-3"><label for="filtroIdCliente" class="form-label">Cliente:</label>
                        <select class="form-select form-select-sm" id="filtroIdCliente" name="idCliente">
                            <option value="">Todos los Clientes</option>
                            <?php if (!empty($listaClientes)) : foreach ($listaClientes as $c):?>
                                <option value="<?php echo $c['idCliente'];?>" <?php if($c['idCliente']==$filtros['idCliente']) echo 'selected';?>><?php echo htmlspecialchars($c['NombreCompleto']);?></option>
                            <?php endforeach; endif;?>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3"><label for="filtroIdEmpleado" class="form-label">Empleado:</label>
                        <select class="form-select form-select-sm" id="filtroIdEmpleado" name="idEmpleado">
                            <option value="">Todos los Empleados</option>
                            <?php if (!empty($listaEmpleados)) : foreach ($listaEmpleados as $e):?>
                                <option value="<?php echo $e['idEmpleado'];?>" <?php if($e['idEmpleado']==$filtros['idEmpleado']) echo 'selected';?>><?php echo htmlspecialchars($e['NombreCompleto']);?></option>
                            <?php endforeach; endif;?>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search"></i> Filtrar</button>
                <a href="ventas_historial.php" class="btn btn-secondary btn-sm"><i class="bi bi-eraser"></i> Limpiar Filtros</a>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Ventas Realizadas</h3>
        </div>
        <div class="card-body table-responsive p-0" style="max-height: 70vh;">
            <table class="table table-hover table-striped table-head-fixed text-nowrap">
                <thead>
                    <tr>
                        <th class="text-center">ID Venta</th>
                        <th>Fecha</th>
                        <th>Cliente</th>
                        <th>Empleado</th>
                        <th class="text-end">Total</th>
                        <th class="text-center">Tipo Pago</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($ventas) && empty($mensaje_error_db) && empty($mensaje_error) && empty(array_filter(array_values($filtros)))): ?>
                        <tr><td colspan="7" class="text-center">No hay ventas para mostrar.</td></tr>
                    <?php elseif (empty($ventas) && (!empty(array_filter(array_values($filtros))) || !empty($mensaje_error_db) || !empty($mensaje_error) )): ?>
                        <tr><td colspan="7" class="text-center">No hay ventas que coincidan con los filtros aplicados o se produjo un error.</td></tr>
                    <?php elseif(!empty($ventas)): foreach ($ventas as $venta): ?>
                    <tr>
                        <td class="text-center"><?php echo htmlspecialchars($venta['idVenta']); ?></td>
                        <td><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($venta['Fecha']))); ?></td>
                        <td><?php echo htmlspecialchars($venta['NombreCliente']); ?></td>
                        <td><?php echo htmlspecialchars($venta['NombreEmpleado']); ?></td>
                        <td class="text-end fw-bold">$<?php echo htmlspecialchars(number_format($venta['Total'], 2)); ?></td>
                        <td class="text-center"><?php echo htmlspecialchars($venta['TipoPago']); ?></td>
                        <td class="text-center">
                            <a href="ventas_historial.php?accion=imprimir_factura&idVenta=<?php echo $venta['idVenta']; ?>&<?php echo http_build_query(array_filter($filtros));?>" class="btn btn-sm btn-info" title="Imprimir Factura" target="_blank"><i class="bi bi-printer"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php
include_once 'layout_footer.php';
?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const autoDismissAlerts = document.querySelectorAll('.alert-fixed.alert-dismissible');
    autoDismissAlerts.forEach(alert => {
        setTimeout(() => {
            const alertInstance = bootstrap.Alert.getInstance(alert);
            if (alertInstance) { alertInstance.close(); }
        }, 7000);
    });
    const dbErrorAlert = document.querySelector('.alert-danger.alert-dismissible:not(.alert-fixed)');
    if (dbErrorAlert) {
        setTimeout(() => {
            const alertInstance = bootstrap.Alert.getInstance(dbErrorAlert);
            if (alertInstance) { alertInstance.close(); }
        }, 10000);
    }
});
</script>