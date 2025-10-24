<?php
session_start();
include_once '../config.php'; 

$usuarioEnSesion = $_SESSION['usuario'] ?? null;
$idEmpleadoEnSesion = $_SESSION['id_Empleado'] ?? null;

$redirectToLogin = false;
if ($usuarioEnSesion === null) {
    error_log("PHP_AUTH_FAIL (ventas_nueva.php): \$_SESSION['usuario'] no está establecido.");
    $redirectToLogin = true;
} elseif ($idEmpleadoEnSesion === null) {
    error_log("PHP_AUTH_FAIL (ventas_nueva.php): \$_SESSION['id_Empleado'] no está establecido. Usuario en sesión: " . ($usuarioEnSesion ?? 'N/A'));
    $redirectToLogin = true;
} elseif (!is_numeric($idEmpleadoEnSesion) || (int)$idEmpleadoEnSesion <= 0) {
    error_log("PHP_AUTH_FAIL (ventas_nueva.php): \$_SESSION['id_Empleado'] no es un entero positivo válido. Usuario: " . ($usuarioEnSesion ?? 'N/A') . ", id_empleado_valor: " . var_export($idEmpleadoEnSesion, true));
    $redirectToLogin = true;
}

if ($redirectToLogin) {
    $_SESSION['mensaje_login_error'] = "Acceso denegado. Su sesión es inválida o ha expirado. Por favor, inicie sesión.";
    header('Location: pagina_login.php');
    exit();
}

$nombreUsuario = htmlspecialchars($usuarioEnSesion);
$rolUsuario = htmlspecialchars($_SESSION['rol'] ?? 'Rol no definido');
$imagenUsuario = $_SESSION['ruta_imagen_usuario'] ?? '../public/images/default-avatar.png';
if (!file_exists($imagenUsuario) || empty($_SESSION['ruta_imagen_usuario'])) {
    $imagenUsuario = '../public/images/default-avatar.png';
}
$logoEmpresaSmall = $_SESSION['ruta_logo_small'] ?? '../public/images/logo.png';
$logoEmpresaText = "Roses Market";

$paginaTitulo = "Nueva Venta";
$breadcrumbActual = "Nueva Venta";
$currentPage = basename($_SERVER['PHP_SELF']);

$mensaje_exito_bootstrap = $_SESSION['mensaje_exito_bootstrap'] ?? '';
$sweet_alert_config = $_SESSION['sweet_alert_config'] ?? null; 
unset($_SESSION['mensaje_exito_bootstrap'], $_SESSION['sweet_alert_config']); 

$listaClientes = [];
$listaProductos = [];
$tempVentaItems = [];
$totalesTempVenta = ['Subtotal' => 0.00, 'IVA' => 0.00, 'IEPS' => 0.00, 'Total' => 0.00, 'CantidadProductos' => 0];
$idClienteSeleccionado = $_SESSION['venta_idCliente'] ?? null;
$tipoPagoSeleccionado = $_SESSION['venta_tipoPago'] ?? 'Contado';
$idVentaGeneradaParaFactura = null;

$mensaje_error_general_php = '';

if (!isset($conn) || !$conn) {
    $mensaje_error_general_php = 'Error crítico: No se pudo establecer la conexión con la base de datos. Verifique config.php y asegúrese de que PDO::ATTR_ERRMODE se establece en PDO::ERRMODE_EXCEPTION.';
    error_log("VENTAS_NUEVA - Error de conexión: \$conn no está disponible o es nulo.");
} else {
    if ($conn->getAttribute(PDO::ATTR_ERRMODE) !== PDO::ERRMODE_EXCEPTION) {
        error_log("ADVERTENCIA (ventas_nueva.php): PDO no está configurado para lanzar PDO::ERRMODE_EXCEPTION. La captura de errores de BD puede ser incompleta.");
    }

    try {
        $stmtClientes = $conn->query("SELECT c.idCliente, CONCAT(p.Nombres, ' ', p.Paterno, ISNULL(' ' + p.Materno, '')) AS NombreCompleto, p.RFC, c.CreditoDisponible 
                                        FROM Clientes c JOIN Personas p ON c.idPersona = p.idPersona ORDER BY NombreCompleto");
        $listaClientes = $stmtClientes->fetchAll(PDO::FETCH_ASSOC);

        $stmtProductos = $conn->query("SELECT idProducto, Nombre, Stock, PrecioMenudeo, Estado FROM Productos WHERE Estado = 'Disponible' ORDER BY Nombre");
        $listaProductos = $stmtProductos->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $mensaje_error_general_php = "Error al cargar datos iniciales: " . htmlspecialchars($e->getMessage());
        error_log("Error PDO al cargar datos iniciales (ventas_nueva.php): " . $e->getMessage());
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $accion = $_POST['accion'] ?? '';

        if (isset($_POST['idCliente'])) { $_SESSION['venta_idCliente'] = $_POST['idCliente']; $idClienteSeleccionado = $_POST['idCliente']; }
        if (isset($_POST['tipoPago'])) { $_SESSION['venta_tipoPago'] = $_POST['tipoPago']; $tipoPagoSeleccionado = $_POST['tipoPago']; }

        if ($accion === 'agregar_producto_temp') {
            $idProducto = filter_input(INPUT_POST, 'idProducto', FILTER_VALIDATE_INT);
            $cantidad = filter_input(INPUT_POST, 'cantidad', FILTER_VALIDATE_INT);

            if (!$idClienteSeleccionado) {
                $_SESSION['sweet_alert_config'] = ['icon' => 'warning', 'title' => 'Cliente no seleccionado', 'text' => 'Por favor, seleccione un cliente primero.'];
            } elseif ($idProducto && $cantidad > 0) {
                try {
                    $stmt = $conn->prepare("EXEC sp_insertarTempVenta @idProducto = :idProducto, @Cantidad = :cantidad, @idCliente = :idCliente");
                    $stmt->bindParam(':idProducto', $idProducto, PDO::PARAM_INT);
                    $stmt->bindParam(':cantidad', $cantidad, PDO::PARAM_INT);
                    $stmt->bindParam(':idCliente', $idClienteSeleccionado, PDO::PARAM_INT);
                    $stmt->execute();
                    $_SESSION['mensaje_exito_bootstrap'] = "Producto agregado correctamente.";
                } catch (PDOException $e) {
                    $driverError = $e->errorInfo[2] ?? $e->getMessage();
                    error_log("Error al agregar producto a Temp_Ventas (ventas_nueva.php): " . $driverError);
                    if (strpos($driverError, 'No hay suficiente stock') !== false) {
                        $_SESSION['sweet_alert_config'] = ['icon' => 'error', 'title' => 'Stock Insuficiente', 'text' => htmlspecialchars($driverError)];
                    } elseif (strpos($driverError, 'caducado o descontinuado') !== false || strpos($driverError, 'no está disponible para la venta') !== false) {
                        $_SESSION['sweet_alert_config'] = ['icon' => 'error', 'title' => 'Producto No Disponible', 'text' => htmlspecialchars($driverError)];
                    } else {
                        $_SESSION['sweet_alert_config'] = ['icon' => 'error', 'title' => 'Error al agregar', 'text' => "No se pudo agregar el producto: " . htmlspecialchars($driverError)];
                    }
                }
            } else { $_SESSION['sweet_alert_config'] = ['icon' => 'warning', 'title' => 'Datos Inválidos', 'text' => 'La información del producto o la cantidad no son válidos.']; }
            header("Location: ventas_nueva.php"); exit();

        } elseif ($accion === 'eliminar_producto_temp') {
             $idProductoEliminar = filter_input(INPUT_POST, 'idProductoEliminar', FILTER_VALIDATE_INT);
            if ($idProductoEliminar) {
                try {
                    $conn->beginTransaction();
                    $stmtGetCant = $conn->prepare("SELECT Cantidad FROM Temp_Ventas WHERE idProducto = :idProducto");
                    $stmtGetCant->bindParam(':idProducto', $idProductoEliminar, PDO::PARAM_INT);
                    $stmtGetCant->execute();
                    $cantidadDevolver = $stmtGetCant->fetchColumn();

                    if ($cantidadDevolver) {
                        $stmtDevStock = $conn->prepare("UPDATE Productos SET Stock = Stock + :cantidad WHERE idProducto = :idProducto");
                        $stmtDevStock->bindParam(':cantidad', $cantidadDevolver, PDO::PARAM_INT);
                        $stmtDevStock->bindParam(':idProducto', $idProductoEliminar, PDO::PARAM_INT);
                        $stmtDevStock->execute();
                    }
                    $stmtDel = $conn->prepare("DELETE FROM Temp_Ventas WHERE idProducto = :idProducto");
                    $stmtDel->bindParam(':idProducto', $idProductoEliminar, PDO::PARAM_INT);
                    $stmtDel->execute();
                    $conn->commit();
                    $_SESSION['mensaje_exito_bootstrap'] = "Producto eliminado y stock devuelto.";
                } catch (PDOException $e) {
                    if ($conn->inTransaction()) $conn->rollBack();
                    error_log("Error al eliminar producto de Temp_Ventas (ventas_nueva.php): " . ($e->errorInfo[2] ?? $e->getMessage()));
                    $_SESSION['sweet_alert_config'] = ['icon' => 'error', 'title' => 'Error al eliminar', 'text' => "No se pudo eliminar el producto: " . htmlspecialchars($e->errorInfo[2] ?? $e->getMessage())];
                }
            }
            header("Location: ventas_nueva.php"); exit();

        } elseif ($accion === 'cancelar_venta') {
            try {
                $conn->beginTransaction();
                $stmtTempAll = $conn->query("SELECT idProducto, Cantidad FROM Temp_Ventas");
                $productosEnTemp = $stmtTempAll->fetchAll(PDO::FETCH_ASSOC);

                foreach ($productosEnTemp as $prod) {
                    $stmtUpdateStock = $conn->prepare("UPDATE Productos SET Stock = Stock + :cantidad WHERE idProducto = :idProducto");
                    $stmtUpdateStock->bindParam(':cantidad', $prod['Cantidad'], PDO::PARAM_INT);
                    $stmtUpdateStock->bindParam(':idProducto', $prod['idProducto'], PDO::PARAM_INT);
                    $stmtUpdateStock->execute();
                }
                $conn->exec("DELETE FROM Temp_Ventas"); 
                
                $conn->commit();
                unset($_SESSION['venta_idCliente'], $_SESSION['venta_tipoPago']);
                $_SESSION['sweet_alert_config'] = ['icon' => 'info', 'title' => 'Venta Cancelada', 'text' => 'La venta ha sido cancelada y el stock devuelto.'];
            } catch (PDOException $e) {
                if ($conn->inTransaction()) $conn->rollBack();
                error_log("Error al cancelar venta (ventas_nueva.php): " . ($e->errorInfo[2] ?? $e->getMessage()));
                $_SESSION['sweet_alert_config'] = ['icon' => 'error', 'title' => 'Error al cancelar', 'text' => "No se pudo cancelar la venta: " . htmlspecialchars($e->errorInfo[2] ?? $e->getMessage())];
            }
            header("Location: ventas_nueva.php"); exit();

        } elseif ($accion === 'generar_venta') {
            $stmtCheckTempVacia = $conn->query("SELECT COUNT(*) FROM Temp_Ventas"); 

            if (!$idClienteSeleccionado) {
                $_SESSION['sweet_alert_config'] = ['icon' => 'warning', 'title' => 'Cliente Requerido', 'text' => 'Debe seleccionar un cliente para generar la venta.'];
            } elseif ($stmtCheckTempVacia->fetchColumn() == 0) {
                $_SESSION['sweet_alert_config'] = ['icon' => 'info', 'title' => 'Venta Vacía', 'text' => 'No hay productos en la venta actual. Agregue productos para continuar.'];
            }

            if (!isset($_SESSION['sweet_alert_config'])) { 
                try {
                    if (!empty($idEmpleadoEnSesion) && is_numeric($idEmpleadoEnSesion) && (int)$idEmpleadoEnSesion > 0) {
                        $conn->exec("DELETE FROM InfoAuditoriaResponsable"); 
                        $stmtAudit = $conn->prepare("INSERT INTO InfoAuditoriaResponsable (IdResponsable) VALUES (:id_responsable)");
                        $stmtAudit->bindParam(':id_responsable', $idEmpleadoEnSesion, PDO::PARAM_INT);
                        $stmtAudit->execute();
                    }

                    $stmtGenVenta = $conn->prepare("EXEC sp_generarVenta @idCliente = :idCliente, @idEmpleado = :idEmpleado, @TipoPago = :tipoPago");
                    $stmtGenVenta->bindParam(':idCliente', $idClienteSeleccionado, PDO::PARAM_INT);
                    $stmtGenVenta->bindParam(':idEmpleado', $idEmpleadoEnSesion, PDO::PARAM_INT);
                    $stmtGenVenta->bindParam(':tipoPago', $tipoPagoSeleccionado, PDO::PARAM_STR);
                    $stmtGenVenta->execute();
                    
                    try {
                        while ($stmtGenVenta->nextRowset()) { }
                    } catch (PDOException $eNext) {
                        if ($eNext->getCode() !== 'HY000') { 
                            error_log("VENTAS_NUEVA - Advertencia durante nextRowset() en generar_venta: " . $eNext->getMessage());
                        }
                    }
                    $resultVenta = $stmtGenVenta->fetch(PDO::FETCH_ASSOC); 

                    if ($resultVenta && isset($resultVenta['idVentaGenerada']) && $resultVenta['idVentaGenerada'] !== null) {
                        $idVentaGeneradaParaFactura = $resultVenta['idVentaGenerada'];
                        $_SESSION['sweet_alert_config'] = [
                            'icon' => 'success',
                            'title' => '¡Venta Generada!',
                            'text' => "Venta ID {$idVentaGeneradaParaFactura} creada exitosamente.",
                            'idVenta' => $idVentaGeneradaParaFactura
                        ];
                    } else {
                        $fetchOutcome = $resultVenta === false ? "fetch() devolvió false" : "fetch() devolvió un array pero idVentaGenerada no está presente o es null";
                        $columnCount = $stmtGenVenta->columnCount();
                        error_log("VENTAS_NUEVA - Generar Venta - Ref: NF-LOGGED. Resultado de fetch: {$fetchOutcome}. Conteo de columnas: {$columnCount}. Dump de resultVenta: " . var_export($resultVenta, true));
                        $_SESSION['sweet_alert_config'] = ['icon' => 'warning', 
                                                            'title' => 'Venta Guardada (Aviso)', 
                                                            'text' => 'La venta se guardó correctamente en el historial. Puede imprimirla desde el historial de ventas.'];
                    }
                    unset($_SESSION['venta_idCliente'], $_SESSION['venta_tipoPago']);

                } catch (PDOException $e) {
                    error_log("VENTAS_NUEVA - ERROR PDO al generar venta: Code[{$e->getCode()}] Message[{$e->getMessage()}]");
                    $mensajeErrorDriver = "Error desconocido al procesar la venta."; 

                    if (isset($e->errorInfo) && is_array($e->errorInfo) && !empty($e->errorInfo[2])) {
                        $mensajeErrorDriver = $e->errorInfo[2];
                        error_log("VENTAS_NUEVA - PDO errorInfo: SQLSTATE[{$e->errorInfo[0]}] DriverCode[{$e->errorInfo[1]}] DriverMessage['{$mensajeErrorDriver}']");
                    } elseif(!empty($e->getMessage())) {
                        $mensajeErrorDriver = $e->getMessage();
                    }
                    
                    $mensajeErrorDriverLower = mb_strtolower($mensajeErrorDriver, 'UTF-8');
                    $terminoCreditoInsuficiente = mb_strtolower('CRÉDITO INSUFICIENTE', 'UTF-8');
                    $terminoCreditoDisponible = mb_strtolower('suficiente crédito disponible', 'UTF-8');

                    if (strpos($mensajeErrorDriverLower, $terminoCreditoInsuficiente) !== false || strpos($mensajeErrorDriverLower, $terminoCreditoDisponible) !== false) {
                        error_log("VENTAS_NUEVA - Detectado error de crédito insuficiente. Configurando SweetAlert.");
                        $_SESSION['sweet_alert_config'] = [
                            'icon' => 'error', 
                            'title' => 'Crédito Insuficiente', 
                            'text' => 'El cliente no cuenta con suficiente crédito disponible. La venta no ha sido concretada y los productos han sido devueltos al stock.'
                        ];
                    } elseif (strpos($mensajeErrorDriver, 'The active result for the query contains no fields') !== false) {
                        error_log("VENTAS_NUEVA - Detectado error 'The active result for the query contains no fields'.");
                        $_SESSION['sweet_alert_config'] = ['icon' => 'error', 'title' => 'Error de Procesamiento', 
                                                            'text' => 'Ocurrió un problema al finalizar la venta. El servidor no devolvió la información esperada. Por favor, revise el historial de ventas o contacte a soporte. (Ref: NF)'];
                    } else {
                        error_log("VENTAS_NUEVA - Error genérico al generar venta. Mensaje: '" . $mensajeErrorDriver . "'.");
                        $_SESSION['sweet_alert_config'] = ['icon' => 'error', 'title' => 'Error al Generar Venta', 'text' => "No se pudo generar la venta: " . htmlspecialchars($mensajeErrorDriver)];
                    }
                }
            }
            header("Location: ventas_nueva.php"); exit();
        }
    } 

    if (empty($mensaje_error_general_php) && isset($conn) && $conn) { 
        try {

            $stmtTemp = $conn->query("SELECT tv.*, p.Nombre AS NombreProducto 
                                        FROM Temp_Ventas tv 
                                        JOIN Productos p ON tv.idProducto = p.idProducto");
            $tempVentaItems = $stmtTemp->fetchAll(PDO::FETCH_ASSOC);

            $totalesTempVenta = ['Subtotal' => 0.00, 'IVA' => 0.00, 'IEPS' => 0.00, 'Total' => 0.00, 'CantidadProductos' => 0];
            foreach ($tempVentaItems as $item) {
                $totalesTempVenta['Subtotal'] += (float)$item['Subtotal'];
                $totalesTempVenta['IVA'] += (float)$item['IVA'];
                $totalesTempVenta['IEPS'] += (float)$item['IEPS'];
                $totalesTempVenta['Total'] += (float)$item['Total'];
                $totalesTempVenta['CantidadProductos'] += (int)$item['Cantidad'];
            }
        } catch (PDOException $e) {
            $mensaje_error_general_php .= " Error al cargar productos temporales: " . htmlspecialchars($e->getMessage());
            error_log("Error PDO al cargar Temp_Ventas (ventas_nueva.php): " . $e->getMessage());
        }
    }
}

include_once 'layout_header.php';
?>

<div class="container-fluid py-3">

    <?php if (!empty($mensaje_exito_bootstrap)): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?php echo $mensaje_exito_bootstrap; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if (!empty($mensaje_error_general_php) && empty($sweet_alert_config)): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $mensaje_error_general_php; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow-lg mb-4 border-start border-primary border-4">
        <div class="card-header bg-primary bg-gradient text-white py-3">
            <h5 class="mb-0 fw-bold"><i class="bi bi-person-check-fill me-2"></i>Datos de la Venta</h5>
        </div>
        <div class="card-body p-4">
            <form method="POST" action="ventas_nueva.php" id="formDatosVenta" class="row g-3 align-items-center">
                <div class="col-md-6">
                    <label for="idCliente" class="form-label fs-5">Cliente:</label>
                    <select class="form-select form-select-lg" id="idCliente" name="idCliente" required onchange="this.form.submit();">
                        <option value="">Seleccione un cliente...</option>
                        <?php foreach ($listaClientes as $cliente): ?>
                            <option value="<?php echo $cliente['idCliente']; ?>" 
                                    <?php echo ($cliente['idCliente'] == $idClienteSeleccionado) ? 'selected' : ''; ?>
                                    data-credito="<?php echo htmlspecialchars($cliente['CreditoDisponible'] ?? '0.00'); ?>">
                                <?php echo htmlspecialchars($cliente['NombreCompleto'] . ($cliente['RFC'] ? ' (RFC: '.$cliente['RFC'].')' : '')); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="tipoPago" class="form-label fs-5">Tipo de Pago:</label>
                    <select class="form-select form-select-lg" id="tipoPago" name="tipoPago" required onchange="this.form.submit();">
                        <option value="Contado" <?php echo ($tipoPagoSeleccionado === 'Contado') ? 'selected' : ''; ?>>Contado</option>
                        <option value="Credito" <?php echo ($tipoPagoSeleccionado === 'Credito') ? 'selected' : ''; ?>>Crédito</option>
                    </select>
                </div>
                <input type="hidden" name="accion" value="actualizar_datos_venta_header">
            </form>
        </div>
    </div>

    <?php if ($idClienteSeleccionado): ?>
    <div class="card shadow-lg mb-4 border-start border-success border-4">
        <div class="card-header bg-success bg-gradient text-white py-3">
            <h5 class="mb-0 fw-bold"><i class="bi bi-box-seam-fill me-2"></i>Agregar Productos</h5>
        </div>
        <div class="card-body p-4">
            <form method="POST" action="ventas_nueva.php">
                <input type="hidden" name="accion" value="agregar_producto_temp">
                <div class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label for="idProductoNombre" class="form-label fs-5">Producto:</label>
                        <input list="listaProductosDatalist" class="form-control form-control-lg" id="idProductoNombre" placeholder="Buscar por nombre o ID...">
                        <datalist id="listaProductosDatalist">
                            <?php foreach ($listaProductos as $producto): ?>
                                <option value="<?php echo htmlspecialchars($producto['Nombre'] . ' (ID: ' . $producto['idProducto'] . ')'); ?>" 
                                        data-idproducto="<?php echo $producto['idProducto']; ?>"
                                        data-stock="<?php echo $producto['Stock']; ?>"
                                        data-estado="<?php echo $producto['Estado']; ?>">
                            <?php endforeach; ?>
                        </datalist>
                        <input type="hidden" name="idProducto" id="idProductoHidden">
                    </div>
                    <div class="col-md-2">
                        <label for="cantidad" class="form-label fs-5">Cantidad:</label>
                        <input type="number" class="form-control form-control-lg" id="cantidad" name="cantidad" min="1" value="1" required>
                    </div>
                    <div class="col-md-2">
                        <label for="stockDisponible" class="form-label fs-5">Stock:</label>
                        <input type="text" class="form-control-plaintext form-control-lg ps-2 fw-bold" id="stockDisponible" readonly>
                        <small id="stockEstadoInfo" class="form-text"></small>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-success btn-lg w-100 py-3"><i class="bi bi-cart-plus-fill me-2"></i>Agregar</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div class="card shadow-lg mb-4 border-start border-info border-4">
        <div class="card-header bg-info bg-gradient text-white py-3">
            <h5 class="mb-0 fw-bold"><i class="bi bi-cart3 me-2"></i>Productos en Venta Actual</h5>
        </div>
        <div class="card-body p-0">
            <?php if (empty($tempVentaItems)): ?>
                <div class="text-center p-5">
                    <i class="bi bi-emoji-frown display-1 text-muted"></i>
                    <p class="lead mt-3 fs-4">No hay productos agregados a la venta.</p>
                    <?php if (!$idClienteSeleccionado): ?> <p class="text-muted fs-5">Por favor, seleccione un cliente para comenzar.</p> <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0 fs-6">
                        <thead class="table-light">
                            <tr class="text-uppercase">
                                <th class="ps-3">ID Prod.</th><th>Producto</th><th class="text-center">Cantidad</th>
                                <th class="text-end">Subtotal</th><th class="text-end">IVA</th><th class="text-end">IEPS</th>
                                <th class="text-end">Total Prod.</th><th class="text-center">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tempVentaItems as $item): ?>
                                <tr>
                                    <td class="ps-3"><?php echo htmlspecialchars($item['idProducto']); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($item['NombreProducto']); ?>
                                        <small class="text-muted d-block fst-italic">(<?php echo htmlspecialchars($item['TipoPrecio'] ?? 'N/A'); ?>)</small>
                                    </td>
                                    <td class="text-center"><?php echo htmlspecialchars($item['Cantidad']); ?></td>
                                    <td class="text-end">$<?php echo htmlspecialchars(number_format((float)$item['Subtotal'], 2, '.', ',')); ?></td>
                                    <td class="text-end">$<?php echo htmlspecialchars(number_format((float)$item['IVA'], 2, '.', ',')); ?></td>
                                    <td class="text-end">$<?php echo htmlspecialchars(number_format((float)$item['IEPS'], 2, '.', ',')); ?></td>
                                    <td class="text-end fw-bold">$<?php echo htmlspecialchars(number_format((float)$item['Total'], 2, '.', ',')); ?></td>
                                    <td class="text-center">
                                        <form method="POST" action="ventas_nueva.php" style="display:inline;">
                                            <input type="hidden" name="accion" value="eliminar_producto_temp">
                                            <input type="hidden" name="idProductoEliminar" value="<?php echo $item['idProducto']; ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm border-2" title="Eliminar producto"><i class="bi bi-trash3-fill"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="border-top border-2 border-dark">
                            <tr class="table-active">
                                <td colspan="3" class="text-end fw-bold ps-3 fs-5">TOTALES PARCIALES:</td>
                                <td class="text-end fw-bold fs-5">$<?php echo htmlspecialchars(number_format($totalesTempVenta['Subtotal'], 2, '.', ',')); ?></td>
                                <td class="text-end fw-bold fs-5">$<?php echo htmlspecialchars(number_format($totalesTempVenta['IVA'], 2, '.', ',')); ?></td>
                                <td class="text-end fw-bold fs-5">$<?php echo htmlspecialchars(number_format($totalesTempVenta['IEPS'], 2, '.', ',')); ?></td>
                                <td class="text-end fw-bolder fs-4 table-primary" colspan="2" id="totalVentaActualDisplay">$<?php echo htmlspecialchars(number_format($totalesTempVenta['Total'], 2, '.', ',')); ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        <?php if (!empty($tempVentaItems)): ?>
        <div class="card-footer bg-light text-end border-top-0 pt-3 pb-3">
            <form method="POST" action="ventas_nueva.php" style="display: inline-block;" class="me-2" id="formCancelarVenta">
                <input type="hidden" name="accion" value="cancelar_venta">
                <button type="submit" class="btn btn-lg btn-warning px-4 py-2 fw-bold"><i class="bi bi-x-circle-fill me-2"></i>Cancelar Venta</button>
            </form>
            <form method="POST" action="ventas_nueva.php" style="display: inline-block;" id="formGenerarVenta">
                <input type="hidden" name="accion" value="generar_venta">
                <button type="submit" class="btn btn-lg btn-success px-4 py-2 fw-bold"><i class="bi bi-check-circle-fill me-2"></i>Generar Venta</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const inputProductoNombre = document.getElementById('idProductoNombre');
    const hiddenProductoId = document.getElementById('idProductoHidden');
    const stockDisponibleInput = document.getElementById('stockDisponible');
    const stockEstadoInfo = document.getElementById('stockEstadoInfo');
    const cantidadInput = document.getElementById('cantidad');

    if (inputProductoNombre) {
        inputProductoNombre.addEventListener('input', function() {
            const inputValue = this.value;
            const options = document.querySelectorAll('#listaProductosDatalist option');
            let found = false;
            for (let i = 0; i < options.length; i++) {
                if (options[i].value === inputValue) {
                    hiddenProductoId.value = options[i].dataset.idproducto;
                    let stock = parseInt(options[i].dataset.stock);
                    let estado = options[i].dataset.estado;
                    stockDisponibleInput.value = stock;
                    if (cantidadInput) cantidadInput.max = stock;
                    
                    stockEstadoInfo.textContent = `Estado: ${estado}`;
                    if (stock <= 0 || estado !== 'Disponible') {
                        stockEstadoInfo.className = 'form-text text-danger fw-bold';
                        if (cantidadInput) cantidadInput.value = 0; 
                    } else if (stock < 10) { 
                        stockEstadoInfo.className = 'form-text text-warning fw-bold';
                    } else {
                        stockEstadoInfo.className = 'form-text text-success fw-bold';
                    }
                    found = true;
                    break;
                }
            }
            if (!found) {
                hiddenProductoId.value = '';
                stockDisponibleInput.value = '';
                stockEstadoInfo.textContent = '';
                if (cantidadInput) cantidadInput.max = '';
            }
        });
        if(inputProductoNombre.value){
             const event = new Event('input', { bubbles: true, cancelable: true, });
             inputProductoNombre.dispatchEvent(event);
        }
    }
    
    <?php if ($idClienteSeleccionado): ?>
        const clienteSelectJS = document.getElementById('idCliente');
        if (clienteSelectJS) clienteSelectJS.value = '<?php echo $idClienteSeleccionado; ?>';
    <?php endif; ?>
    <?php if ($tipoPagoSeleccionado): ?>
        const tipoPagoSelectJS = document.getElementById('tipoPago');
        if (tipoPagoSelectJS) tipoPagoSelectJS.value = '<?php echo $tipoPagoSeleccionado; ?>';
    <?php endif; ?>

    const formGenerarVenta = document.getElementById('formGenerarVenta');
    const clienteSelectForCredit = document.getElementById('idCliente'); 
    const tipoPagoSelectForCredit = document.getElementById('tipoPago'); 

    if (formGenerarVenta && clienteSelectForCredit && tipoPagoSelectForCredit) {
        formGenerarVenta.addEventListener('submit', function(event) {
            event.preventDefault(); 

            const tipoPagoActual = tipoPagoSelectForCredit.value;
            let creditoDisponibleCliente = 0;
            let clienteSeleccionadoParaCredito = false;
            
            if (clienteSelectForCredit.value && clienteSelectForCredit.selectedIndex >= 0) { // Permitir index 0 si es una opción válida (aunque usualmente es "Seleccione...")
                const selectedClienteOption = clienteSelectForCredit.options[clienteSelectForCredit.selectedIndex];
                if (selectedClienteOption && selectedClienteOption.value !== "") { // Asegurarse que no es la opción "Seleccione..."
                     creditoDisponibleCliente = parseFloat(selectedClienteOption.dataset.credito);
                     clienteSeleccionadoParaCredito = true;
                }
            }

            const totalVentaActual = parseFloat(<?php echo json_encode($totalesTempVenta['Total'] ?? 0.00); ?>);

            if (!clienteSeleccionadoParaCredito && clienteSelectForCredit.value === "") { // Si no hay cliente y la opción es "Seleccione..."
                 Swal.fire({
                    icon: 'warning',
                    title: 'Cliente No Seleccionado',
                    text: 'Por favor, seleccione un cliente antes de generar la venta.',
                    confirmButtonColor: '#0d6efd',
                     customClass: { popup: 'swal-popup-pink' }
                });
                return;
            }
            
            if (totalVentaActual <= 0) {
                 Swal.fire({
                    icon: 'warning',
                    title: 'Venta Vacía',
                    text: 'No hay productos en la venta o el total es cero. Agregue productos para continuar.',
                    confirmButtonColor: '#0d6efd',
                    customClass: { popup: 'swal-popup-pink' }
                });
                return;
            }

            if (tipoPagoActual === 'Credito' && totalVentaActual > creditoDisponibleCliente) {
                Swal.fire({
                    icon: 'error',
                    title: 'Crédito Insuficiente',
                    html: `El cliente no tiene suficiente crédito disponible para esta compra.<br><br>
                           Crédito Actual: <strong>$${creditoDisponibleCliente.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</strong><br>
                           Total de la Venta: <strong>$${totalVentaActual.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</strong><br><br>
                           La venta no puede ser concretada a crédito.`,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Entendido',
                    customClass: { 
                        popup: 'swal-popup-pink'
                    }
                });
                return; 
            }

            Swal.fire({
                title: '¿Confirmar Venta?',
                text: "¿Está seguro de que desea generar esta venta? Esta acción no se puede deshacer.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#dc3545',
                confirmButtonText: 'Sí, generar venta',
                cancelButtonText: 'No, cancelar',
                customClass: {
                    popup: 'swal-popup-pink'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    formGenerarVenta.submit(); 
                }
            });
        });
    }

    const formCancelarVenta = document.getElementById('formCancelarVenta');
    if(formCancelarVenta){
        formCancelarVenta.addEventListener('submit', function(event){
             event.preventDefault(); 
            Swal.fire({
                title: '¿Cancelar Venta?',
                text: "¿Está seguro de que desea cancelar esta venta? Se devolverá el stock de los productos.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ffc107',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, cancelar venta',
                cancelButtonText: 'No, continuar con la venta',
                 customClass: { 
                    popup: 'swal-popup-pink'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    formCancelarVenta.submit(); 
                }
            });
        });
    }

    <?php 
    if ($sweet_alert_config): 
    ?>
    Swal.fire({
        icon: '<?php echo addslashes($sweet_alert_config['icon']); ?>',
        title: '<?php echo addslashes($sweet_alert_config['title']); ?>',
        text: '<?php echo addslashes($sweet_alert_config['text']); ?>',
        confirmButtonColor: '#0d6efd',
        customClass: { 
            popup: 'swal-popup-pink'
        },
        <?php if (isset($sweet_alert_config['idVenta'])): ?>
        showCancelButton: true,
        confirmButtonText: '<i class="bi bi-printer-fill me-2"></i>Imprimir Ticket #<?php echo $sweet_alert_config['idVenta']; ?>',
        cancelButtonText: 'Cerrar',
        confirmButtonColor: '#198754',
        cancelButtonColor: '#6c757d'  
        <?php endif; ?>
    }).then((result) => {
        <?php if (isset($sweet_alert_config['idVenta'])): ?>
        if (result.isConfirmed) {
            window.open('generar_ticket.php?idVenta=<?php echo $sweet_alert_config['idVenta']; ?>', '_blank');
        }
        <?php endif; ?>
    });
    <?php endif; ?>
});
</script>
<?php
include_once 'layout_footer.php';
?>