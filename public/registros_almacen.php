<?php
session_start();
include_once '../config.php'; 

if (!isset($_SESSION['usuario'])) {
    header('Location: pagina_login.php');
    exit();
}

$nombreUsuario = htmlspecialchars($_SESSION['usuario'] ?? 'Usuario');
$rolUsuario = htmlspecialchars($_SESSION['rol'] ?? 'Rol no definido');
$imagenUsuario = htmlspecialchars($_SESSION['ruta_imagen_usuario'] ?? '../public/images/default-avatar.png');
$logoEmpresaSmall = htmlspecialchars($_SESSION['ruta_logo_small'] ?? '../public/images/logo.png');
$logoEmpresaText = "Roses Market";

if ($rolUsuario === 'Cajero') {
    $_SESSION['mensaje'] = "Acceso denegado. No tiene permiso para acceder a esta sección.";
    header('Location: acces-denied.html'); 
    exit();
}

$currentPage = basename($_SERVER['PHP_SELF']); 
$paginaTitulo = "Registros de Almacén";
$breadcrumbActual = "Registros de Almacén";

$mensaje_error_db_page = '';
$logs = [];

$fechaBusqueda = isset($_GET['fecha_busqueda']) ? trim($_GET['fecha_busqueda']) : '';

if (!isset($conn) || !$conn) {
    $mensaje_error_db_page = "No se pudo establecer la conexión con la base de datos. Por favor, revise la configuración.";
    error_log("Error: La conexión a la base de datos (\$conn) no está disponible en registros_almacen.php.");
} else {
    try {

        $sql = "SELECT
                    lp.idLog,
                    p.Nombre AS NombreProducto,
                    lp.idEmpleado,
                    ISNULL(
                        (SELECT TOP 1
                                ISNULL(PR.Nombres, '') +
                                CASE WHEN PR.Nombres IS NOT NULL AND PR.Paterno IS NOT NULL THEN ' ' ELSE '' END +
                                ISNULL(PR.Paterno, '')
                           FROM Personas PR
                           JOIN Empleados E ON PR.idPersona = E.idPersona
                          WHERE E.idEmpleado = lp.idEmpleado),
                        'Empleado no especificado'
                    ) + ' (ID: ' + CAST(ISNULL(lp.idEmpleado, 0) AS VARCHAR) + ')' AS NombreEmpleado, -- Asegurar que idEmpleado no sea NULL para CAST
                    lp.Fecha,
                    lp.Accion,
                    lp.Detalle,
                    lp.Anterior,
                    lp.Nuevo
                FROM LOG_PRODUCTOS lp
                JOIN Productos p ON lp.idProducto = p.idProducto";
        $params = [];

        if (!empty($fechaBusqueda)) {
            $sql .= " WHERE CONVERT(date, lp.Fecha) = :fecha_busqueda";
            $params[':fecha_busqueda'] = $fechaBusqueda;
        }

        $sql .= " ORDER BY lp.idLog DESC";

        $stmtLogs = $conn->prepare($sql);
        $stmtLogs->execute($params);
        $fetched_logs = $stmtLogs->fetchAll(PDO::FETCH_ASSOC);

        if ($fetched_logs !== false) {
            $logs = $fetched_logs;
        } else {
            $logs = [];
            $mensaje_error_db_page = "Error al recuperar los registros (fetchAll devolvió false).";
            error_log("Error en registros_almacen.php: fetchAll() para logs devolvió false. SQL: " . $sql . " Params: " . print_r($params, true));
        }

    } catch (PDOException $e) {
        $logs = [];
        error_log("PDOException en registros_almacen.php: " . $e->getMessage() .
                  " | SQLSTATE: " . ($e->getCode() ?? 'N/A') .
                  " | Driver Code: " . ($e->errorInfo[1] ?? 'N/A') .
                  " | Driver Message: " . ($e->errorInfo[2] ?? 'N/A') .
                  " | Trace: " . $e->getTraceAsString());
        $mensaje_error_db_page = "Error crítico al cargar la lista de registros (Cod: DB-" . ($e->errorInfo[1] ?? 'N/A') . "). Consulte al administrador.";
    }
}


include_once 'layout_header.php';
?>

<div class="app-content">
    <div class="container-fluid">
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
        ?>

        <?php
        if (!empty($mensaje_error_db_page)):
        ?>
            <div class="alert alert-warning" role="alert">
                <?php echo htmlspecialchars($mensaje_error_db_page); ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Filtro de Registros</h3>
                <div class="card-tools">
                    <form method="GET" action="registros_almacen.php" class="form-inline">
                        <div class="input-group">
                            <input type="date" name="fecha_busqueda" class="form-control" value="<?php echo htmlspecialchars($fechaBusqueda); ?>" title="Buscar por fecha">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Buscar</button>
                            <?php if (!empty($fechaBusqueda)): ?>
                                <a href="registros_almacen.php" class="btn btn-secondary ms-2" title="Limpiar búsqueda"><i class="bi bi-x-lg"></i> Limpiar</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th style="width: 5%;" class="text-center">ID Log</th>
                                <th>Producto</th>
                                <th>Empleado</th>
                                <th style="width: 10%;" class="text-center">Fecha</th>
                                <th style="width: 10%;">Acción</th>
                                <th class="details-column">Detalle</th>
                                <th class="details-column">Anterior</th>
                                <th class="details-column">Nuevo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($logs) > 0): ?>
                                <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td class="text-center"><?php echo htmlspecialchars($log['idLog']); ?></td>
                                        <td><?php echo htmlspecialchars($log['NombreProducto']); ?></td>
                                        <td><?php echo htmlspecialchars($log['NombreEmpleado'] ?? 'No disponible'); ?></td>
                                        <td class="text-center">
                                            <?php
                                            // Formatear fecha solo si es válida
                                            try {
                                                $fechaObj = new DateTime($log['Fecha']);
                                                echo htmlspecialchars($fechaObj->format("d/m/Y H:i:s"));
                                            } catch (Exception $e) {
                                                echo htmlspecialchars($log['Fecha']) . " (fecha inválida)";
                                            }
                                            ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($log['Accion']); ?></td>
                                        <td class="details-column" title="<?php echo htmlspecialchars($log['Detalle'] ?? ''); ?>"><?php echo nl2br(htmlspecialchars(substr($log['Detalle'] ?? '', 0, 100) . (strlen($log['Detalle'] ?? '') > 100 ? '...' : ''))); ?></td>
                                        <td class="details-column" title="<?php echo htmlspecialchars($log['Anterior'] ?? 'N/A'); ?>"><?php echo nl2br(htmlspecialchars(substr($log['Anterior'] ?? 'N/A', 0, 100) . (strlen($log['Anterior'] ?? '') > 100 ? '...' : ''))); ?></td>
                                        <td class="details-column" title="<?php echo htmlspecialchars($log['Nuevo'] ?? 'N/A'); ?>"><?php echo nl2br(htmlspecialchars(substr($log['Nuevo'] ?? 'N/A', 0, 100) . (strlen($log['Nuevo'] ?? '') > 100 ? '...' : ''))); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center">
                                        No hay registros para mostrar
                                        <?php if(!empty($fechaBusqueda)) {
                                            try {
                                                $fechaBusquedaObj = new DateTime($fechaBusqueda);
                                                echo " para la fecha " . htmlspecialchars($fechaBusquedaObj->format("d/m/Y"));
                                            } catch (Exception $e) {
                                                echo " para la fecha " . htmlspecialchars($fechaBusqueda) . " (formato inválido)";
                                            }
                                        }?>.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.10.1/browser/overlayscrollbars.browser.es6.min.js"></script>
<script src="../public/templates/AdminLTE-4.0.0-beta3/dist/js/adminlte.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const currentPathPHP = <?php echo json_encode($currentPage); ?>; 
    console.log('Página actual (PHP):', currentPathPHP);


    const sidebarWrapper = document.querySelector('aside.main-sidebar .sidebar-wrapper');
    if (sidebarWrapper && typeof OverlayScrollbarsGlobal?.OverlayScrollbars !== 'undefined') {
        OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
            scrollbars: {
                theme: 'os-theme-light', 
                autoHide: 'leave',
                clickScroll: true
            },
            paddingAbsolute: true, 
            overflow: {
                x: 'hidden' 
            }
        });
        console.log('OverlayScrollbars inicializado en:', sidebarWrapper);
    } else {
        if (!sidebarWrapper) console.warn('Elemento .sidebar-wrapper no encontrado para OverlayScrollbars.');
        if (typeof OverlayScrollbarsGlobal?.OverlayScrollbars === 'undefined') console.warn('OverlayScrollbarsGlobal.OverlayScrollbars no está definido.');
    }

   
    const navLinks = document.querySelectorAll('.nav-sidebar .nav-link');
    console.log('Enlaces de navegación encontrados:', navLinks.length);

    if (navLinks.length === 0) {
        console.warn("No se encontraron enlaces con '.nav-sidebar .nav-link'. Verifica la estructura HTML del menú y el selector.");
    }


    navLinks.forEach(link => {
        link.classList.remove('active');
        const navItem = link.closest('.nav-item');
        if (navItem && navItem.classList.contains('has-treeview')) { 

        }
    });

    let activeLinkFound = false;
    navLinks.forEach(link => {
        const linkHref = link.getAttribute('href');
        if (!linkHref || linkHref === '#') { 
            return;
        }

        let linkPageName = linkHref.substring(linkHref.lastIndexOf('/') + 1).split('?')[0];


        if (linkPageName === currentPathPHP) {
            console.log('¡Coincidencia! Activando enlace:', link);
            link.classList.add('active');
            activeLinkFound = true;

            let parent = link.closest('.nav-item');
            while (parent) {
                const treeviewParent = parent.closest('.nav-treeview');
                if (treeviewParent) {
                    const treeviewNavItem = treeviewParent.closest('.nav-item.has-treeview');
                    if (treeviewNavItem) {
                        treeviewNavItem.classList.add('menu-open', 'menu-is-opening'); // Clases de AdminLTE 4 para abrir
                        const parentNavLink = treeviewNavItem.querySelector(':scope > .nav-link');
                        if (parentNavLink) {
                            parentNavLink.classList.add('active');
                        }
                        parent = treeviewNavItem.parentElement.closest('.nav-item.has-treeview'); // Seguir subiendo
                    } else {
                        break;
                    }
                } else {
                    if (parent.classList.contains('has-treeview')) {

                    }
                    break;
                }
            }
        }
    });

    if (!activeLinkFound) {
        console.warn(`Advertencia: No se encontró un enlace de navegación activo para la página: ${currentPathPHP}. Revisa los href de tu menú.`);
    }

    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert.alert-dismissible.show.alert-fixed');
        alerts.forEach(alertNode => {
            const alertInstance = bootstrap.Alert.getInstance(alertNode);
            if (alertInstance) {
                alertInstance.close();
            } else if (typeof bootstrap !== 'undefined' && bootstrap.Alert) {
                new bootstrap.Alert(alertNode).close();
            }
        });
    }, 7000); 
});
</script>

<?php
include_once 'layout_footer.php';
?>