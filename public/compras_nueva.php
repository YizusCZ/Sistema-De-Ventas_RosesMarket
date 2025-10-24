<?php
session_start();
include_once '../config.php'; 

$tcpdfPath = __DIR__ . '/../vendor/tecnickcom/tcpdf/tcpdf.php';
if (file_exists($tcpdfPath)) {
    include_once $tcpdfPath;
} else {
    error_log("TCPDF library not found at: " . $tcpdfPath);
}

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

$paginaTitulo = "Gestión de Compras";
$breadcrumbActual = "Compras";
$currentPage = basename($_SERVER['PHP_SELF']);

$js_mensaje_exito = $_SESSION['mensaje_exito'] ?? '';
$js_mensaje_error = $_SESSION['mensaje_error'] ?? '';
$js_mensaje_error_db = ''; 

unset($_SESSION['mensaje_exito'], $_SESSION['mensaje_error']);

if (!isset($conn) || !$conn) {
    $js_mensaje_error_db = "Error crítico: No se pudo establecer la conexión con la base de datos. Contacte al administrador.";
}

$proveedores = [];
$productos_dropdown = [];
$compras_temporales = [];
$compras_finalizadas = [];
$total_compra_temporal = 0;

$terminoBusquedaCompras = isset($_GET['buscar_compras']) ? trim($_GET['buscar_compras']) : '';

if (isset($conn) && $conn && class_exists('TCPDF')) {
    if (isset($_GET['export_compras'])) {
        $export_type = $_GET['export_compras'];
        $export_search = $_GET['current_search_compras'] ?? '';

        $sqlExport = "SELECT co.idCompra, pr.RazonSocial AS Proveedor, p.Nombre AS Producto, co.Cantidad, co.Precio, co.Fecha, (co.Cantidad * co.Precio) AS Subtotal
                      FROM Compras co
                      JOIN Productos p ON co.idProducto = p.idProducto
                      LEFT JOIN Proveedores pr ON co.idProveedor = pr.idProveedor";
        $paramsExport = [];
        $whereClausesExport = [];

        if ($export_search) {
            $likeExportSearch = '%' . $export_search . '%';
            $whereClausesExport[] = "(p.Nombre LIKE :search_prod OR pr.RazonSocial LIKE :search_prov OR CAST(co.idCompra AS VARCHAR) LIKE :search_id)";
            $paramsExport[':search_prod'] = $likeExportSearch;
            $paramsExport[':search_prov'] = $likeExportSearch;
            $paramsExport[':search_id'] = $likeExportSearch;
        }

        if (!empty($whereClausesExport)) {
            $sqlExport .= " WHERE " . implode(" AND ", $whereClausesExport);
        }
        $sqlExport .= " ORDER BY co.Fecha DESC, co.idCompra DESC";

        try {
            $stmtExport = $conn->prepare($sqlExport);
            $stmtExport->execute($paramsExport);
            $compras_export = $stmtExport->fetchAll(PDO::FETCH_ASSOC);

            if ($export_type === 'csv') {
                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename=historial_compras_' . date('Y-m-d_His') . '.csv');
                $output = fopen('php://output', 'w');
                fputs($output, "\xEF\xBB\xBF"); 
                fputcsv($output, ['ID Compra', 'Proveedor', 'Producto', 'Cantidad', 'Precio Unitario', 'Fecha', 'Subtotal']);
                foreach ($compras_export as $c) {
                    fputcsv($output, [
                        $c['idCompra'], $c['Proveedor'] ?? 'N/A', $c['Producto'], $c['Cantidad'], $c['Precio'],
                        date('d/m/Y', strtotime($c['Fecha'])), number_format($c['Subtotal'], 2)
                    ]);
                }
                fclose($output);
                exit;
            } elseif ($export_type === 'pdf') {
                $pdf = new TCPDF('P', PDF_UNIT, 'A4', true, 'UTF-8', false);
                $pdf->SetCreator(PDF_CREATOR);
                $pdf->SetAuthor(htmlspecialchars($nombreUsuario));
                $pdf->SetTitle('Historial de Compras - ' . htmlspecialchars($logoEmpresaText));
                $pdf->SetSubject('Historial de Compras');
                $logoPathForPdf = realpath($logoEmpresaSmall);
                $pdf->SetHeaderData($logoPathForPdf ? basename($logoPathForPdf) : '', 10, 'Historial de Compras - ' . htmlspecialchars($logoEmpresaText), "Generado por: " . htmlspecialchars($nombreUsuario) . "\nFecha: " . date('d/m/Y H:i:s'), array(0,64,255), array(0,64,128));
                $pdf->setFooterData(array(0,64,0), array(0,64,128));
                $pdf->SetMargins(10, PDF_MARGIN_TOP, 10);
                $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
                $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
                $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);
                $pdf->AddPage();
                $pdf->SetFont('helvetica', 'B', 12);
                $pdf->Cell(0, 10, 'Historial de Compras Realizadas', 0, 1, 'C');
                $pdf->Ln(4);
                $pdf->SetFont('helvetica', '', 8);
                $html = '<table border="1" cellpadding="3" cellspacing="0" nobr="true">';
                $html .= '<tr style="background-color:#E0E0E0; font-weight:bold;"><th align="center">ID</th><th>Proveedor</th><th>Producto</th><th align="center">Cant.</th><th align="right">Precio U.</th><th align="right">Subtotal</th><th align="center">Fecha</th></tr>';
                if (count($compras_export) > 0) {
                    foreach ($compras_export as $c) {
                        $html .= '<tr><td align="center">' . $c['idCompra'] . '</td><td>' . htmlspecialchars($c['Proveedor'] ?? 'N/A') . '</td><td>' . htmlspecialchars($c['Producto']) . '</td><td align="center">' . $c['Cantidad'] . '</td><td align="right">' . number_format((float)$c['Precio'], 2) . '</td><td align="right">' . number_format((float)$c['Subtotal'], 2) . '</td><td align="center">' . date('d/m/y', strtotime($c['Fecha'])) . '</td></tr>';
                    }
                } else {
                    $html .= '<tr><td colspan="7" align="center">No hay compras para mostrar.</td></tr>';
                }
                $html .= '</table>';
                $pdf->writeHTML($html, true, false, true, false, '');
                if (ob_get_length()) ob_end_clean();
                $pdf->Output('historial_compras_'.date('Y-m-d_His').'.pdf', 'D');
                exit;
            }
        } catch (PDOException $e) {
            error_log("Error durante la exportación de historial de compras: " . $e->getMessage());
            $_SESSION['mensaje_error'] = "Error al generar el archivo de exportación del historial.";
            header('Location: compras_nueva.php' . ($export_search ? '?buscar_compras='.urlencode($export_search) : ''));
            exit;
        }
    } elseif (isset($_GET['export_compras_proveedor_cantidad'])) {
        $export_type_prov = $_GET['export_compras_proveedor_cantidad'];

        $sqlReporteProv = "SELECT
                                pr.RazonSocial AS Proveedor,
                                p.Nombre AS Producto,
                                SUM(co.Cantidad) AS TotalCantidadComprada
                            FROM Compras co
                            JOIN Productos p ON co.idProducto = p.idProducto
                            LEFT JOIN Proveedores pr ON co.idProveedor = pr.idProveedor
                            GROUP BY pr.RazonSocial, p.Nombre
                            ORDER BY Proveedor, Producto";
        try {
            $stmtReporteProv = $conn->prepare($sqlReporteProv);
            $stmtReporteProv->execute();
            $reporte_data = $stmtReporteProv->fetchAll(PDO::FETCH_ASSOC);

            if ($export_type_prov === 'csv') {
                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename=reporte_cantidad_por_proveedor_' . date('Y-m-d_His') . '.csv');
                $output = fopen('php://output', 'w');
                fputs($output, "\xEF\xBB\xBF"); 
                fputcsv($output, ['Proveedor', 'Producto', 'Total Cantidad Comprada']);
                foreach ($reporte_data as $r) {
                    fputcsv($output, [
                        $r['Proveedor'] ?? 'N/A', 
                        $r['Producto'], 
                        $r['TotalCantidadComprada']
                    ]);
                }
                fclose($output);
                exit;
            } elseif ($export_type_prov === 'pdf') {
                $pdf = new TCPDF('P', PDF_UNIT, 'A4', true, 'UTF-8', false);
                $pdf->SetCreator(PDF_CREATOR);
                $pdf->SetAuthor(htmlspecialchars($nombreUsuario));
                $pdf->SetTitle('Reporte Cantidad por Proveedor - ' . htmlspecialchars($logoEmpresaText));
                $pdf->SetSubject('Reporte de Cantidad de Productos Comprados por Proveedor');
                $logoPathForPdf = realpath($logoEmpresaSmall);
                $pdf->SetHeaderData($logoPathForPdf ? basename($logoPathForPdf) : '', 10, 'Reporte Cantidad por Proveedor - ' . htmlspecialchars($logoEmpresaText), "Generado por: " . htmlspecialchars($nombreUsuario) . "\nFecha: " . date('d/m/Y H:i:s'), array(0,64,255), array(0,64,128));
                $pdf->setFooterData(array(0,64,0), array(0,64,128));
                $pdf->SetMargins(10, PDF_MARGIN_TOP, 10);
                $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
                $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
                $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);
                $pdf->AddPage();
                $pdf->SetFont('helvetica', 'B', 12);
                $pdf->Cell(0, 10, 'Reporte de Cantidad de Productos Comprados por Proveedor', 0, 1, 'C');
                $pdf->Ln(4);
                $pdf->SetFont('helvetica', '', 9);
                $html = '<table border="1" cellpadding="3" cellspacing="0" nobr="true">';
                $html .= '<tr style="background-color:#E0E0E0; font-weight:bold;"><th>Proveedor</th><th>Producto</th><th align="center">Total Cantidad Comprada</th></tr>';
                if (count($reporte_data) > 0) {
                    foreach ($reporte_data as $r) {
                        $html .= '<tr><td>' . htmlspecialchars($r['Proveedor'] ?? 'N/A') . '</td><td>' . htmlspecialchars($r['Producto']) . '</td><td align="center">' . $r['TotalCantidadComprada'] . '</td></tr>';
                    }
                } else {
                    $html .= '<tr><td colspan="3" align="center">No hay datos para mostrar en el reporte.</td></tr>';
                }
                $html .= '</table>';
                $pdf->writeHTML($html, true, false, true, false, '');
                if (ob_get_length()) ob_end_clean();
                $pdf->Output('reporte_cantidad_por_proveedor_'.date('Y-m-d_His').'.pdf', 'D');
                exit;
            }
        } catch (PDOException $e) {
            error_log("Error durante la exportación de reporte por proveedor: " . $e->getMessage());
            $_SESSION['mensaje_error'] = "Error al generar el reporte de cantidad por proveedor.";
            header('Location: compras_nueva.php');
            exit;
        }
    }

} elseif ((isset($_GET['export_compras']) || isset($_GET['export_compras_proveedor_cantidad'])) && !class_exists('TCPDF')) {
    $_SESSION['mensaje_error'] = "Error: La biblioteca TCPDF para generar PDF no está disponible. Contacte al administrador.";
    header('Location: compras_nueva.php' . ($terminoBusquedaCompras ? '?buscar_compras='.urlencode($terminoBusquedaCompras) : ''));
    exit;
}


// --- PROCESAMIENTO DE FORMULARIOS (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($conn) && $conn) {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'agregar_temp_compra') {
            $idProveedor = $_POST['idProveedor'] ?? null;
            $idProducto = $_POST['idProducto'] ?? null;
            $cantidad = filter_var($_POST['cantidad'], FILTER_VALIDATE_INT);
            $precio = filter_var($_POST['precio'], FILTER_VALIDATE_FLOAT);

            if (!$idProveedor || !$idProducto || $cantidad === false || $cantidad <= 0 || $precio === false || $precio <= 0) {
                $_SESSION['mensaje_error'] = "Datos inválidos. Verifique proveedor, producto, cantidad y precio.";
            } else {
                $stmt = $conn->prepare("EXEC AgregarTempCompra @idProveedor = :idProveedor, @idProducto = :idProducto, @Cantidad = :cantidad, @Precio = :precio");
                $stmt->bindParam(':idProveedor', $idProveedor, PDO::PARAM_INT);
                $stmt->bindParam(':idProducto', $idProducto, PDO::PARAM_INT);
                $stmt->bindParam(':cantidad', $cantidad, PDO::PARAM_INT);
                $stmt->bindParam(':precio', $precio);
                
                if ($stmt->execute()) {
                    $_SESSION['mensaje_exito'] = "Producto agregado a la compra temporal.";
                } else {
                    $errorInfo = $stmt->errorInfo();
                    $dbErrorMessage = $errorInfo[2] ?? "Error al agregar producto a compra temporal.";
                    if (strpos($dbErrorMessage, "RAISERROR") !== false || preg_match('/\[SQL Server\](.*?)(?:\(Severity|$)/', $dbErrorMessage, $matches)) {
                         $_SESSION['mensaje_error'] = "Error de base de datos: " . htmlspecialchars(trim($matches[1] ?? $dbErrorMessage));
                    } else {
                         $_SESSION['mensaje_error'] = "Error al ejecutar el procedimiento: " . htmlspecialchars($dbErrorMessage);
                    }
                }
            }
            header('Location: compras_nueva.php');
            exit();

        } elseif ($accion === 'eliminar_temp_compra') {
            $idCompraTemporal = $_POST['idCompraTemporal'] ?? null;
            if ($idCompraTemporal) {
                $stmt = $conn->prepare("DELETE FROM ComprasTemporales WHERE idCompraTemporal = :idCompraTemporal");
                $stmt->bindParam(':idCompraTemporal', $idCompraTemporal, PDO::PARAM_INT);
                if ($stmt->execute()) {
                    $_SESSION['mensaje_exito'] = "Producto eliminado de la compra temporal.";
                } else {
                    $_SESSION['mensaje_error'] = "Error al eliminar producto de la compra temporal.";
                }
            } else {
                $_SESSION['mensaje_error'] = "ID de compra temporal no válido.";
            }
            header('Location: compras_nueva.php');
            exit();

        } elseif ($accion === 'finalizar_compra') {
            $nombreSPFinalizar = "sp_finalizarTodasLasComprasTemporales"; 
            
            $conn->beginTransaction();
            if (!empty($idEmpleadoLogueado) && is_numeric($idEmpleadoLogueado) && (int)$idEmpleadoLogueado > 0) {
                $sqlSetupAudit = "INSERT INTO InfoAuditoriaResponsable (IdResponsable) VALUES (:id_responsable);";
                $stmtAudit = $conn->prepare($sqlSetupAudit);
                $stmtAudit->bindParam(':id_responsable', $idEmpleadoLogueado, PDO::PARAM_INT);
                $stmtAudit->execute();
            } else {
                 $_SESSION['mensaje_error'] = "Error de auditoría: ID de empleado no válido. No se puede finalizar la compra.";
                 if ($conn->inTransaction()) $conn->rollBack();
                 header('Location: compras_nueva.php');
                 exit();
            }

            $stmt = $conn->prepare("EXEC $nombreSPFinalizar"); 
            if ($stmt->execute()) {
                if ($conn->inTransaction()) $conn->commit();
                $_SESSION['mensaje_exito'] = "Compra finalizada correctamente.";
            } else {
                if ($conn->inTransaction()) $conn->rollBack();
                $errorInfo = $stmt->errorInfo();
                $dbErrorMessage = $errorInfo[2] ?? "Error al finalizar la compra.";
                 if (strpos($dbErrorMessage, "RAISERROR") !== false || preg_match('/\[SQL Server\](.*?)(?:\(Severity|$)/', $dbErrorMessage, $matches)) {
                      $_SESSION['mensaje_error'] = "Error de base de datos al finalizar: " . htmlspecialchars(trim($matches[1] ?? $dbErrorMessage));
                } else {
                      $_SESSION['mensaje_error'] = "Error al ejecutar SP '$nombreSPFinalizar': " . htmlspecialchars($dbErrorMessage);
                }
            }
            header('Location: compras_nueva.php');
            exit();
        }
    } catch (PDOException $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        $_SESSION['mensaje_error'] = "Error crítico de base de datos: " . htmlspecialchars($e->getMessage());
        header('Location: compras_nueva.php');
        exit();
    }
}

if (empty($js_mensaje_error_db) && isset($conn) && is_object($conn)) {
    try {
        $stmtProveedores = $conn->query("SELECT idProveedor, RazonSocial FROM Proveedores WHERE Estado = 'Activo' ORDER BY RazonSocial ASC");
        $proveedores = $stmtProveedores->fetchAll(PDO::FETCH_ASSOC);

        $stmtProductosDrop = $conn->query("SELECT idProducto, Nombre, PrecioCompra FROM Productos WHERE Estado NOT IN ('Descontinuado', 'Caducado') ORDER BY Nombre ASC");
        $productos_dropdown = $stmtProductosDrop->fetchAll(PDO::FETCH_ASSOC);

        $stmtTemp = $conn->query("SELECT ct.idCompraTemporal, pr.RazonSocial AS Proveedor, p.Nombre AS Producto, ct.Cantidad, ct.Precio, (ct.Cantidad * ct.Precio) AS Subtotal
                                  FROM ComprasTemporales ct
                                  JOIN Productos p ON ct.idProducto = p.idProducto
                                  LEFT JOIN Proveedores pr ON ct.idProveedor = pr.idProveedor
                                  ORDER BY ct.idCompraTemporal ASC");
        $compras_temporales = $stmtTemp->fetchAll(PDO::FETCH_ASSOC);
        foreach($compras_temporales as $item) {
            $total_compra_temporal += (float)$item['Subtotal'];
        }

        $sqlFinalizadas = "SELECT co.idCompra, pr.RazonSocial AS Proveedor, p.Nombre AS Producto, co.Cantidad, co.Precio, co.Fecha, (co.Cantidad * co.Precio) AS Subtotal
                           FROM Compras co
                           JOIN Productos p ON co.idProducto = p.idProducto
                           LEFT JOIN Proveedores pr ON co.idProveedor = pr.idProveedor";
        $paramsFinalizadas = [];
        $whereClauses = [];

        if (!empty($terminoBusquedaCompras)) {
            $likeTermino = '%' . $terminoBusquedaCompras . '%';
            $whereClauses[] = "(p.Nombre LIKE :search_prod OR pr.RazonSocial LIKE :search_prov OR CAST(co.idCompra AS VARCHAR) LIKE :search_id)";
            $paramsFinalizadas[':search_prod'] = $likeTermino;
            $paramsFinalizadas[':search_prov'] = $likeTermino;
            $paramsFinalizadas[':search_id'] = $likeTermino;
        }
        if(!empty($whereClauses)){
            $sqlFinalizadas .= " WHERE " . implode(" AND ", $whereClauses);
        }
        $sqlFinalizadas .= " ORDER BY co.Fecha DESC, co.idCompra DESC";
        
        $stmtFinalizadas = $conn->prepare($sqlFinalizadas);
        $stmtFinalizadas->execute($paramsFinalizadas);
        $compras_finalizadas = $stmtFinalizadas->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        error_log("Error al cargar datos para compras_nueva.php: " . $e->getMessage());
        $js_mensaje_error = "Error crítico al cargar datos de la página de compras. Revise los logs.";
    }
}

include_once 'layout_header.php'; 
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php

?>

<div class="card card-primary">
    <div class="card-header">
        <h3 class="card-title">Registrar Nueva Compra</h3>
    </div>
    <form id="formAgregarTempCompra" method="POST" action="compras_nueva.php">
        <input type="hidden" name="accion" value="agregar_temp_compra">
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 form-group">
                    <label for="idProveedor">Proveedor*</label>
                    <select id="idProveedor" name="idProveedor" class="form-select" required>
                        <option value="">Seleccionar Proveedor...</option>
                        <?php foreach ($proveedores as $prov): ?>
                            <option value="<?php echo htmlspecialchars($prov['idProveedor']); ?>" data-razonsocial="<?php echo htmlspecialchars($prov['RazonSocial']); ?>">
                                <?php echo htmlspecialchars($prov['idProveedor'] . ' - ' . $prov['RazonSocial']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small id="selectedProveedorInfo" class="form-text text-muted mt-1"></small>
                </div>
                <div class="col-md-4 form-group">
                    <label for="idProducto">Producto*</label>
                    <select id="idProducto" name="idProducto" class="form-select" required>
                        <option value="" data-precio-compra="0">Seleccionar Producto...</option>
                        <?php foreach ($productos_dropdown as $prod): ?>
                            <option value="<?php echo htmlspecialchars($prod['idProducto']); ?>" data-precio-compra="<?php echo htmlspecialchars($prod['PrecioCompra'] ?? '0.00'); ?>">
                                <?php echo htmlspecialchars($prod['Nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                 <div class="col-md-2 form-group">
                    <label for="precio">Precio Compra*</label>
                    <input type="number" id="precio" name="precio" class="form-control" step="0.01" min="0.01" required placeholder="0.00" readonly>
                </div>
                <div class="col-md-2 form-group">
                    <label for="cantidad">Cantidad*</label>
                    <input type="number" id="cantidad" name="cantidad" class="form-control" step="1" min="1" required placeholder="0">
                </div>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Agregar a Compra</button>
        </div>
    </form>
</div>

<div class="card mt-4 card-info">
    <div class="card-header">
        <h3 class="card-title">Productos en Compra Actual</h3>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover table-striped">
            <thead>
                <tr>
                    <th>Proveedor</th>
                    <th>Producto</th>
                    <th class="text-center">Cantidad</th>
                    <th class="text-end">Precio Unit.</th>
                    <th class="text-end">Subtotal</th>
                    <th class="text-center">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($compras_temporales) > 0): ?>
                    <?php foreach ($compras_temporales as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['Proveedor'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($item['Producto']); ?></td>
                            <td class="text-center"><?php echo htmlspecialchars($item['Cantidad']); ?></td>
                            <td class="text-end">$<?php echo htmlspecialchars(number_format((float)$item['Precio'], 2)); ?></td>
                            <td class="text-end">$<?php echo htmlspecialchars(number_format((float)$item['Subtotal'], 2)); ?></td>
                            <td class="text-center">
                                <form method="POST" action="compras_nueva.php" style="display:inline;" class="formEliminarItemTemporal">
                                    <input type="hidden" name="accion" value="eliminar_temp_compra">
                                    <input type="hidden" name="idCompraTemporal" value="<?php echo htmlspecialchars($item['idCompraTemporal']); ?>">
                                    <button type="submit" class="btn btn-danger btn-sm" title="Eliminar Item">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center">No hay productos en la compra actual.</td></tr>
                <?php endif; ?>
            </tbody>
            <?php if (count($compras_temporales) > 0): ?>
            <tfoot>
                <tr>
                    <td colspan="4" class="text-end fw-bold">TOTAL DE COMPRA ACTUAL:</td>
                    <td class="text-end fw-bold">$<?php echo htmlspecialchars(number_format($total_compra_temporal, 2)); ?></td>
                    <td></td>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
    </div>
    <?php if (count($compras_temporales) > 0): ?>
    <div class="card-footer text-end">
        <form id="formFinalizarCompra" method="POST" action="compras_nueva.php">
            <input type="hidden" name="accion" value="finalizar_compra">
            <button type="submit" class="btn btn-success btn-lg">
                <i class="bi bi-check-circle"></i> Finalizar Compra
            </button>
        </form>
        <?php /* Mensaje de advertencia eliminado
        <div class="alert alert-warning mt-2">
            <strong>Importante:</strong> Al finalizar la compra, se procesarán todos los artículos de la lista...
        </div>
        */ ?>
    </div>
    <?php endif; ?>
</div>

<div class="card mt-4 card-secondary">
    <div class="card-header">
        <h3 class="card-title">Historial de Compras Realizadas</h3>
        <div class="card-tools d-flex align-items-center">
             <form method="GET" action="compras_nueva.php" class="input-group input-group-sm me-3" style="width: 250px;">
                <input type="text" name="buscar_compras" class="form-control float-right" placeholder="Buscar en compras..." value="<?php echo htmlspecialchars($terminoBusquedaCompras); ?>">
                <div class="input-group-append">
                    <button type="submit" class="btn btn-default"><i class="bi bi-search"></i></button>
                </div>
            </form>
            <div class="btn-group">
                <button type="button" class="btn btn-sm btn-outline-info dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-file-earmark-arrow-down"></i> Exportar / Reportes
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="compras_nueva.php?export_compras=csv&current_search_compras=<?php echo urlencode($terminoBusquedaCompras); ?>"><i class="bi bi-filetype-csv"></i> Historial CSV</a></li>
                    <li><a class="dropdown-item" href="compras_nueva.php?export_compras=pdf&current_search_compras=<?php echo urlencode($terminoBusquedaCompras); ?>"><i class="bi bi-filetype-pdf"></i> Historial PDF</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="compras_nueva.php?export_compras_proveedor_cantidad=csv"><i class="bi bi-filetype-csv"></i> Cantidad por Proveedor CSV</a></li>
                    <li><a class="dropdown-item" href="compras_nueva.php?export_compras_proveedor_cantidad=pdf"><i class="bi bi-filetype-pdf"></i> Cantidad por Proveedor PDF</a></li>
                </ul>
            </div>
        </div>
    </div>
    <div class="card-body table-responsive p-0" style="max-height: 500px;">
        <table class="table table-hover table-striped table-head-fixed text-nowrap">
            <thead>
                <tr>
                    <th class="text-center">ID Compra</th>
                    <th>Proveedor</th>
                    <th>Producto</th>
                    <th class="text-center">Cantidad</th>
                    <th class="text-end">Precio Unit.</th>
                    <th class="text-end">Subtotal</th>
                    <th class="text-center">Fecha</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($compras_finalizadas) > 0): ?>
                    <?php foreach ($compras_finalizadas as $compra): ?>
                        <tr>
                            <td class="text-center"><?php echo htmlspecialchars($compra['idCompra']); ?></td>
                            <td><?php echo htmlspecialchars($compra['Proveedor'] ?? 'N/A (ID: ' . ($compra['idProveedor'] ?? '??') . ')'); ?></td>
                            <td><?php echo htmlspecialchars($compra['Producto']); ?></td>
                            <td class="text-center"><?php echo htmlspecialchars($compra['Cantidad']); ?></td>
                            <td class="text-end">$<?php echo htmlspecialchars(number_format((float)$compra['Precio'], 2)); ?></td>
                            <td class="text-end">$<?php echo htmlspecialchars(number_format((float)$compra['Subtotal'], 2)); ?></td>
                            <td class="text-center"><?php echo htmlspecialchars(date('d/m/Y', strtotime($compra['Fecha']))); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="text-center">No hay compras finalizadas para mostrar <?php echo !empty($terminoBusquedaCompras) ? "que coincidan con su búsqueda ('".htmlspecialchars($terminoBusquedaCompras)."')." : "."; ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>


<?php
include_once 'layout_footer.php'; 
?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const phpExito = '<?php echo addslashes($js_mensaje_exito); ?>';
    const phpError = '<?php echo addslashes($js_mensaje_error); ?>';
    const phpErrorDB = '<?php echo addslashes($js_mensaje_error_db); ?>';

    if (phpExito) {
        Swal.fire({ title: 'Éxito', text: phpExito, icon: 'success', confirmButtonColor: '#3085d6' });
    }
    if (phpError) {
        Swal.fire({ title: 'Error', text: phpError, icon: 'error', confirmButtonColor: '#d33' });
    }
    if (phpErrorDB) {
        Swal.fire({ title: 'Error Crítico', text: phpErrorDB, icon: 'error', confirmButtonColor: '#d33' });
    }

    const productoSelect = document.getElementById('idProducto');
    const precioInput = document.getElementById('precio');
    if (productoSelect && precioInput) {
        productoSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const precioCompraSugerido = selectedOption.dataset.precioCompra;
            if (precioCompraSugerido && parseFloat(precioCompraSugerido) > 0) {
                precioInput.value = parseFloat(precioCompraSugerido).toFixed(2);
            } else {
                precioInput.value = '';
            }
        });
        if (productoSelect.value !== "" && productoSelect.selectedIndex > 0) {
            productoSelect.dispatchEvent(new Event('change'));
        } else if (productoSelect.selectedIndex === 0) {
            precioInput.value = '';
        }
    }

    const proveedorSelect = document.getElementById('idProveedor');
    const selectedProveedorInfoDisplay = document.getElementById('selectedProveedorInfo');
    if (proveedorSelect && selectedProveedorInfoDisplay) {
        proveedorSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption && selectedOption.value !== "") {
                selectedProveedorInfoDisplay.textContent = 'ID: ' + selectedOption.value + ' - Razón Social: ' + selectedOption.dataset.razonsocial;
            } else {
                selectedProveedorInfoDisplay.textContent = '';
            }
        });
        if (proveedorSelect.value !== "" && proveedorSelect.selectedIndex > 0) {
             const initialSelectedOption = proveedorSelect.options[proveedorSelect.selectedIndex];
            if (initialSelectedOption && initialSelectedOption.value !== "" && initialSelectedOption.dataset.razonsocial) {
                 selectedProveedorInfoDisplay.textContent = 'ID: ' + initialSelectedOption.value + ' - Razón Social: ' + initialSelectedOption.dataset.razonsocial;
            }
        }
    }

    document.querySelectorAll('.formEliminarItemTemporal').forEach(form => {
        form.addEventListener('submit', function(event) {
            event.preventDefault();
            Swal.fire({
                title: '¿Está seguro?',
                text: "¿Desea eliminar este item de la compra temporal?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit(); 
                }
            });
        });
    });

    const formFinalizarCompra = document.getElementById('formFinalizarCompra');
    if (formFinalizarCompra) {
        formFinalizarCompra.addEventListener('submit', function(event) {
            event.preventDefault();
            Swal.fire({
                title: '¿Finalizar Compra?',
                text: "Esta acción procesará todos los artículos listados y no se podrá revertir fácilmente.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745', 
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sí, finalizar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    formFinalizarCompra.submit();
                }
            });
        });
    }
});
</script>
