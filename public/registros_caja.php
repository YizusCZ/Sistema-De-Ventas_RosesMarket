<?php
session_start();
include_once '../config.php'; 

$usuarioEnSesion = $_SESSION['usuario'] ?? null;
$idEmpleadoEnSesion = $_SESSION['id_Empleado'] ?? null;
$redirectToLogin = false;

if ($usuarioEnSesion === null) {
    error_log("PHP_AUTH_FAIL (log_credito.php): \$_SESSION['usuario'] no está establecido.");
    $redirectToLogin = true;
} elseif ($idEmpleadoEnSesion === null) {
    error_log("PHP_AUTH_FAIL (log_credito.php): \$_SESSION['id_Empleado'] no está establecido. Usuario en sesión: " . ($usuarioEnSesion ?? 'N/A'));
    $redirectToLogin = true;
} elseif (!is_numeric($idEmpleadoEnSesion) || (int)$idEmpleadoEnSesion <= 0) {
    error_log("PHP_AUTH_FAIL (log_credito.php): \$_SESSION['id_Empleado'] no es un entero positivo válido. Usuario: " . ($usuarioEnSesion ?? 'N/A') . ", id_empleado_valor: " . var_export($idEmpleadoEnSesion, true));
    $redirectToLogin = true;
}

if ($redirectToLogin) {
    $_SESSION['mensaje_login_error'] = "Acceso denegado. Su sesión es inválida o ha expirado. Por favor, inicie sesión.";
    header('Location: pagina_login.php');
    exit();
}


$nombreUsuario = htmlspecialchars($usuarioEnSesion);
$rolUsuario = htmlspecialchars($_SESSION['rol'] ?? 'Rol no definido');
$idUsuarioLogueadoActual = (int)$idEmpleadoEnSesion;
$imagenUsuario = $_SESSION['ruta_imagen_usuario'] ?? '../public/images/default-avatar.png';
$logoEmpresaSmall = $_SESSION['ruta_logo_small'] ?? '../public/images/logo.png';
$logoEmpresaText = "Roses Market"; 

$paginaTitulo = "Registros de Cambios en Créditos de Clientes";
$breadcrumbActual = "Registros Crédito";
$currentPage = basename($_SERVER['PHP_SELF']);


if ($rolUsuario === 'Cajero') {
    $_SESSION['mensaje'] = "Acceso denegado. No tiene permiso para acceder a esta sección.";
    
    header('Location: acces-denied.html'); 
    exit();
}

$mensaje_error_db_page = '';
$logs_credito = [];

$fechaBusqueda = isset($_GET['fecha_busqueda']) ? trim($_GET['fecha_busqueda']) : '';
$idClienteAfectadoBusqueda = isset($_GET['id_cliente_afectado_busqueda']) ? filter_var(trim($_GET['id_cliente_afectado_busqueda']), FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE) : null;
$idEmpleadoModificadorBusqueda = isset($_GET['id_empleado_modificador_busqueda']) ? filter_var(trim($_GET['id_empleado_modificador_busqueda']), FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE) : null;


if (!isset($conn) || !$conn) {
    $mensaje_error_db_page = "No se pudo establecer la conexión con la base de datos.";
} else {
    try {
        $sql = "SELECT 
                    lc.idLogCredito, 
                    lc.idCliente AS idClienteAfectado, 
                    CONCAT(p_cliente.Nombres, ' ', p_cliente.Paterno, ' ', ISNULL(p_cliente.Materno, '')) AS NombreClienteAfectado,
                    lc.idEmpleado AS idEmpleadoModificador,
                    CONCAT(p_empleado.Nombres, ' ', p_empleado.Paterno, ' ', ISNULL(p_empleado.Materno, '')) AS NombreEmpleadoModificador,
                    lc.Fecha, 
                    lc.Accion, 
                    lc.Detalle, 
                    lc.Anterior, 
                    lc.Nuevo 
                FROM LOG_CREDITO lc
                JOIN Clientes c_afectado ON lc.idCliente = c_afectado.idCliente
                JOIN Personas p_cliente ON c_afectado.idPersona = p_cliente.idPersona
                JOIN Empleados e_mod ON lc.idEmpleado = e_mod.idEmpleado 
                JOIN Personas p_empleado ON e_mod.idPersona = p_empleado.idPersona
                WHERE 1=1";
        
        $params = [];

        if (!empty($fechaBusqueda)) {
            $sql .= " AND lc.Fecha = :fecha_busqueda";
            $params[':fecha_busqueda'] = $fechaBusqueda;
        }
        if ($idClienteAfectadoBusqueda !== null && $idClienteAfectadoBusqueda > 0) {
            $sql .= " AND lc.idCliente = :id_cliente_afectado_busqueda";
            $params[':id_cliente_afectado_busqueda'] = $idClienteAfectadoBusqueda;
        }
        if ($idEmpleadoModificadorBusqueda !== null && $idEmpleadoModificadorBusqueda > 0) {
            $sql .= " AND lc.idEmpleado = :id_empleado_modificador_busqueda";
            $params[':id_empleado_modificador_busqueda'] = $idEmpleadoModificadorBusqueda;
        }

        $sql .= " ORDER BY lc.idLogCredito DESC";

        $stmtLogs = $conn->prepare($sql);
        $stmtLogs->execute($params);
        $logs_credito = $stmtLogs->fetchAll(PDO::FETCH_ASSOC);

        if ($logs_credito === false) {
            $logs_credito = [];
            $mensaje_error_db_page = "Error al recuperar los registros de crédito.";
            error_log("Error en log_credito.php: fetchAll() para logs devolvió false. SQL: " . $sql . " Params: " . print_r($params, true));
        }

    } catch (PDOException $e) {
        $logs_credito = [];
        error_log("PDOException en log_credito.php: " . $e->getMessage() .
            " | SQLSTATE: " . $e->getCode() .
            " | Driver Code: " . ($e->errorInfo[1] ?? 'N/A') .
            " | Driver Message: " . ($e->errorInfo[2] ?? 'N/A') .
            " | Trace: " . $e->getTraceAsString());
        $mensaje_error_db_page = "Error crítico al cargar la lista de registros de crédito (Cod: DB-" . ($e->errorInfo[1] ?? 'N/A') . "). Consulte al administrador.";
    }
}


include_once 'layout_header.php';
?>

<?php
if (!empty($_SESSION['mensaje_error_global'])):
?>
    <div class="alert alert-danger alert-dismissible fade show alert-fixed" role="alert">
        <?php echo htmlspecialchars($_SESSION['mensaje_error_global']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php
    unset($_SESSION['mensaje_error_global']); 
endif;

if (!empty($mensaje_error_db_page)):
?>
    <div class="alert alert-warning" role="alert">
        <?php echo htmlspecialchars($mensaje_error_db_page); ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Filtro de Registros de Cambios en Créditos</h3>
        <div class="card-tools">
            <form method="GET" action="log_credito.php" class="form-inline">
                <div class="input-group input-group-sm">
                    <input type="number" name="id_cliente_afectado_busqueda" class="form-control me-1" placeholder="ID Cliente Afectado" value="<?php echo htmlspecialchars((string)($idClienteAfectadoBusqueda ?? '')); ?>" title="Buscar por ID de Cliente Afectado" style="width: 170px;">
                    <input type="number" name="id_empleado_modificador_busqueda" class="form-control me-1" placeholder="ID Empleado Mod." value="<?php echo htmlspecialchars((string)($idEmpleadoModificadorBusqueda ?? '')); ?>" title="Buscar por ID de Empleado Modificador" style="width: 170px;">
                    <input type="date" name="fecha_busqueda" class="form-control me-2" value="<?php echo htmlspecialchars($fechaBusqueda); ?>" title="Buscar por fecha">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search"></i> Buscar</button>
                    <?php if (!empty($fechaBusqueda) || !empty($idClienteAfectadoBusqueda) || !empty($idEmpleadoModificadorBusqueda)): ?>
                        <a href="log_credito.php" class="btn btn-secondary btn-sm ms-2" title="Limpiar búsqueda"><i class="bi bi-x-lg"></i> Limpiar</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-hover table-sm">
                <thead>
                    <tr>
                        <th style="width: 4%;" class="text-center">ID Log</th>
                        <th style="width: 6%;" class="text-center">ID Cliente</th>
                        <th style="width: 14%;">Nombre Cliente</th>
                        <th style="width: 6%;" class="text-center">ID Empleado</th>
                        <th style="width: 14%;">Nombre Empleado</th>
                        <th style="width: 10%;" class="text-center">Fecha</th>
                        <th style="width: 10%;">Acción</th>
                        <th class="details-column" style="width: 12%;">Detalle</th>
                        <th class="details-column" style="width: 12%;">Anterior</th>
                        <th class="details-column" style="width: 12%;">Nuevo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($logs_credito) > 0): ?>
                        <?php foreach ($logs_credito as $log): ?>
                            <?php
                                $fechaLogFormateada = 'N/A';
                                if (!empty($log['Fecha'])) {
                                    $timestamp = strtotime($log['Fecha']);
                                    if ($timestamp !== false) {
                                        $fechaLogFormateada = date("d/m/Y", $timestamp); 
                                    } else {
                                        $fechaLogFormateada = htmlspecialchars($log['Fecha']) . " (Inválida)";
                                    }
                                }
                            ?>
                            <tr>
                                <td class="text-center"><?php echo htmlspecialchars($log['idLogCredito']); ?></td>
                                <td class="text-center"><?php echo htmlspecialchars($log['idClienteAfectado']); ?></td>
                                <td><?php echo htmlspecialchars($log['NombreClienteAfectado'] ?? 'N/D'); ?></td>
                                <td class="text-center"><?php echo htmlspecialchars($log['idEmpleadoModificador'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($log['NombreEmpleadoModificador'] ?? 'N/D'); ?></td>
                                <td class="text-center"><?php echo $fechaLogFormateada; ?></td>
                                <td><?php echo htmlspecialchars($log['Accion']); ?></td>
                                <td class="details-column" title="<?php echo htmlspecialchars($log['Detalle']); ?>"><?php echo nl2br(htmlspecialchars(substr($log['Detalle'], 0, 50) . (strlen($log['Detalle']) > 50 ? '...' : ''))); ?></td>
                                <td class="details-column" title="<?php echo htmlspecialchars($log['Anterior'] ?? 'N/A'); ?>"><?php echo nl2br(htmlspecialchars(substr($log['Anterior'] ?? 'N/A', 0, 50) . (strlen($log['Anterior'] ?? '') > 50 ? '...' : ''))); ?></td>
                                <td class="details-column" title="<?php echo htmlspecialchars($log['Nuevo'] ?? 'N/A'); ?>"><?php echo nl2br(htmlspecialchars(substr($log['Nuevo'] ?? 'N/A', 0, 50) . (strlen($log['Nuevo'] ?? '') > 50 ? '...' : ''))); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="text-center">
                                No hay registros de crédito para mostrar
                                <?php
                                if (!empty($fechaBusqueda) || !empty($idClienteAfectadoBusqueda) || !empty($idEmpleadoModificadorBusqueda)) {
                                    echo " para los filtros aplicados";
                                    if(!empty($fechaBusqueda)) {
                                        $fechaFiltroFormateada = 'N/A';
                                        $tsFiltro = strtotime($fechaBusqueda);
                                        if ($tsFiltro !== false) {
                                            $fechaFiltroFormateada = date("d/m/Y", $tsFiltro);
                                        }
                                        echo " (Fecha: ".htmlspecialchars($fechaFiltroFormateada).")";
                                    }
                                    if(!empty($idClienteAfectadoBusqueda)) echo " (ID Cliente: ".htmlspecialchars($idClienteAfectadoBusqueda).")";
                                    if(!empty($idEmpleadoModificadorBusqueda)) echo " (ID Empleado: ".htmlspecialchars($idEmpleadoModificadorBusqueda).")";
                                    echo ".";
                                }
                                ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php

include_once 'layout_footer.php';
?>

<style>
    .table th, .table td {
        vertical-align: middle;
        font-size: 0.80rem;
        padding: 0.4rem;
    }
    .table td {
        word-break: break-word;
    }
    .details-column {
        max-width: 150px; 
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .details-column:hover {
        overflow: visible;
        white-space: normal;
        background-color: #f8f9fa;
        z-index: 10;
        position: relative;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        min-width: 250px; 
    }
    .form-inline .form-control {
        margin-right: 0.5rem; 
    }
    .alert-fixed { 
        position: fixed;
        top: 70px; 
        left: 50%;
        transform: translateX(-50%);
        z-index: 1050;
        min-width: 300px;
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {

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