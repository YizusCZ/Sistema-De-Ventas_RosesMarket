<?php
session_start();
include_once '../config.php'; 

$usuarioEnSesion = $_SESSION['usuario'] ?? null;
$idEmpleadoEnSesion = $_SESSION['id_Empleado'] ?? null; 
$idUsuarioSistemaEnSesion = $_SESSION['id_Usuario'] ?? null; 
$redirectToLogin = false;


if ($usuarioEnSesion === null || $idEmpleadoEnSesion === null || $idUsuarioSistemaEnSesion === null) {
    error_log("PHP_AUTH_FAIL (categorias.php): Variables de sesión incompletas. Usuario: " . ($usuarioEnSesion ?? 'N/A') . ", id_Empleado: " . ($idEmpleadoEnSesion ?? 'N/A') . ", id_Usuario_en_sesion: " . ($idUsuarioSistemaEnSesion ?? 'N/A'));
    $redirectToLogin = true;
} elseif (isset($idEmpleadoEnSesion) && (!is_numeric($idEmpleadoEnSesion) || (int)$idEmpleadoEnSesion <= 0)) { // Validar solo si se espera que siempre exista
    error_log("PHP_AUTH_FAIL (categorias.php): ID Empleado de sesión no válido: " . var_export($idEmpleadoEnSesion, true));
    $redirectToLogin = true;
} elseif (isset($idUsuarioSistemaEnSesion) && (!is_numeric($idUsuarioSistemaEnSesion) || (int)$idUsuarioSistemaEnSesion <= 0)) {
    error_log("PHP_AUTH_FAIL (categorias.php): ID Usuario de sesión no válido: " . var_export($idUsuarioSistemaEnSesion, true));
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

$paginaTitulo = "Gestión de Categorías";
$breadcrumbActual = "Categorías";
$currentPage = basename($_SERVER['PHP_SELF']); 

$categorias = [];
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($conn) && $conn && empty($mensaje_error_db)) {
    $accion = $_POST['accion'] ?? '';
    $nombreSPParaLog = 'No determinado'; 
    $terminoBusquedaActualAlPost = $terminoBusqueda;


    try {

        if ($accion === 'guardar_categoria') {
            $idCategoria = $_POST['idCategoriaModal'] ?? null; 
            $nombreCategoria = isset($_POST['nombreCategoria']) ? trim($_POST['nombreCategoria']) : '';

            if (empty($nombreCategoria)) {
                $_SESSION['mensaje_error'] = "El nombre de la categoría es obligatorio.";
                $_SESSION['form_data_error'] = $_POST;
                header('Location: categorias.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
                exit();
            }

            $sqlCheck = "SELECT idCategoria FROM Categorias WHERE Nombre = :nombre";
            $checkParams = [':nombre' => $nombreCategoria];
            if (!empty($idCategoria)) {
                $sqlCheck .= " AND idCategoria != :idCategoria_check";
                $checkParams[':idCategoria_check'] = $idCategoria;
            }
            $stmtCheck = $conn->prepare($sqlCheck);
            $stmtCheck->execute($checkParams);

            if ($stmtCheck->fetchColumn()) {
                $_SESSION['mensaje_error'] = "El nombre de categoría '" . htmlspecialchars($nombreCategoria) . "' ya existe.";
                $_SESSION['form_data_error'] = $_POST;
                header('Location: categorias.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
                exit();
            }

            if (!empty($idCategoria)) {
                $nombreSPParaLog = "sp_actualizarCategoria";
                $stmt = $conn->prepare("EXEC sp_actualizarCategoria @idCategoria = :idCategoria, @Nombre = :nombre");
                $stmt->bindParam(':idCategoria', $idCategoria, PDO::PARAM_INT);
                $stmt->bindParam(':nombre', $nombreCategoria, PDO::PARAM_STR);
                $_SESSION['mensaje_exito'] = "Categoría actualizada correctamente.";
            } else {
                $nombreSPParaLog = "sp_insertarCategoria";
                $stmt = $conn->prepare("EXEC sp_insertarCategoria @Nombre = :nombre");
                $stmt->bindParam(':nombre', $nombreCategoria, PDO::PARAM_STR);
                $_SESSION['mensaje_exito'] = "Categoría agregada correctamente.";
            }
            $stmt->execute();
            header('Location: categorias.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
            exit();

        } elseif ($accion === 'eliminar_categoria') {
            $idCategoriaEliminar = $_POST['idCategoriaEliminar'] ?? null;
            if (!empty($idCategoriaEliminar) && is_numeric($idCategoriaEliminar)) {
                $nombreSPParaLog = "sp_eliminarCategoria";
                $stmt = $conn->prepare("EXEC sp_eliminarCategoria @idCategoria = :idCategoria");
                $stmt->bindParam(':idCategoria', $idCategoriaEliminar, PDO::PARAM_INT);
                $stmt->execute();

                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Categoría eliminada correctamente.']);
                exit();
            } else {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'ID de categoría no válido o no proporcionado.']);
                exit();
            }
        }

    } catch (PDOException $e) {

        $sqlErrorCode = $e->errorInfo[1] ?? null;
        $driverMessage = $e->errorInfo[2] ?? $e->getMessage();
        $userMessage = "Error al procesar la solicitud de categoría. ";

        error_log("PHP_FATAL (categorias.php): PDOException en acción '$accion'. SP: '$nombreSPParaLog'. Mensaje: " . $e->getMessage() . " | SQLSTATE: " . $e->getCode() . " | Driver Code: " . $sqlErrorCode . " | Driver Message: " . $driverMessage);

        if ($sqlErrorCode == 2627 || $sqlErrorCode == 2601) { 
            $userMessage = "Error: El nombre de categoría '" . htmlspecialchars($nombreCategoria ?? '') . "' ya existe.";
        } elseif ($sqlErrorCode == 547) { // Foreign key constraint violation
             $userMessage = "Error: No se puede eliminar la categoría porque tiene productos asociados.";
        } elseif ($sqlErrorCode == 50000 && strpos($driverMessage, "no puede estar vacío") !== false) { // RAISERROR desde SP
            $userMessage = "Error de validación: El nombre de la categoría no puede estar vacío.";
        } elseif ($sqlErrorCode == 50000) { // Otro RAISERROR
            $userMessage = "Error de validación: " . htmlspecialchars($driverMessage);
        } else {
            $userMessage .= "Consulte al administrador (Cod: DB-" . ($sqlErrorCode ?: 'desconocido') . ").";
        }

        if ($accion === 'eliminar_categoria' && !headers_sent()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $userMessage]);
            exit();
        } else {
            $_SESSION['mensaje_error'] = $userMessage;
            $_SESSION['form_data_error'] = $_POST; 
            if (!headers_sent()) {
                header('Location: categorias.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
                exit();
            }
        }
    }
}

if (isset($conn) && $conn && empty($mensaje_error_db)) {
    try {
        $sql = "SELECT idCategoria, Nombre FROM Categorias";
        $params = [];
        if (!empty($terminoBusqueda)) {
            $sql .= " WHERE Nombre LIKE :nombre_busqueda";
            $params[':nombre_busqueda'] = '%' . $terminoBusqueda . '%';
        }
        $sql .= " ORDER BY Nombre ASC";

        $stmtCategorias = $conn->prepare($sql);
        $stmtCategorias->execute($params);
        $categorias = $stmtCategorias->fetchAll(PDO::FETCH_ASSOC);
        if ($categorias === false) $categorias = [];

    } catch (PDOException $e) {
        $mensaje_error_db = "Error al cargar la lista de categorías: " . $e->getMessage();
        error_log("DB_FETCH_ERROR (categorias.php): " . $e->getMessage());
        $categorias = [];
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
    <div class="alert alert-danger alert-dismissible fade show" role="alert"> <?php echo htmlspecialchars($mensaje_error_db); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Listado de Categorías</h3>
        <div class="card-tools d-flex align-items-center">
            <form method="GET" action="categorias.php" class="input-group input-group-sm me-3" style="width: 250px;">
                <input type="text" name="buscar" class="form-control float-right" placeholder="Buscar categoría..." value="<?php echo htmlspecialchars($terminoBusqueda); ?>">
                <div class="input-group-append">
                    <button type="submit" class="btn btn-default"><i class="bi bi-search"></i></button>
                </div>
            </form>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalCategoria" id="btnAbrirModalAgregarCategoria">
                <i class="bi bi-plus-lg"></i> Agregar Categoría
            </button>
        </div>
    </div>
    <div class="card-body table-responsive p-0" style="max-height: 70vh;">
        <table id="tablaCategorias" class="table table-hover table-striped table-head-fixed text-nowrap">
            <thead>
                <tr>
                    <th class="text-center" style="width: 10%;">ID</th>
                    <th>Nombre</th>
                    <th class="text-center" style="width: 20%;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($categorias) > 0): ?>
                    <?php foreach ($categorias as $categoria): ?>
                        <tr>
                            <td class="text-center"><?php echo htmlspecialchars($categoria['idCategoria']); ?></td>
                            <td><?php echo htmlspecialchars($categoria['Nombre']); ?></td>
                            <td class="text-center">
                                <button class="btn btn-info btn-sm btnEditarCategoria"
                                        title="Editar Categoría"
                                        data-id="<?php echo htmlspecialchars($categoria['idCategoria']); ?>"
                                        data-nombre="<?php echo htmlspecialchars($categoria['Nombre']); ?>"
                                        data-bs-toggle="modal" data-bs-target="#modalCategoria">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-danger btn-sm btnEliminarCategoria"
                                        title="Eliminar Categoría"
                                        data-id="<?php echo htmlspecialchars($categoria['idCategoria']); ?>"
                                        data-nombre="<?php echo htmlspecialchars($categoria['Nombre']); ?>">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3" class="text-center">
                            <?php if (!empty($terminoBusqueda)): ?>
                                No hay categorías que coincidan con su búsqueda ('<?php echo htmlspecialchars($terminoBusqueda); ?>').
                            <?php else: ?>
                                No hay categorías registradas.
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalCategoria" tabindex="-1" aria-labelledby="modalCategoriaLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalCategoriaLabel">Agregar Categoría</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="formCategoria" method="POST" action="categorias.php">
                    <input type="hidden" name="idCategoriaModal" id="idCategoriaModal" value="<?php echo htmlspecialchars($form_data_error['idCategoriaModal'] ?? ''); ?>">
                    <input type="hidden" name="accion" value="guardar_categoria">

                    <div class="mb-3">
                        <label for="nombreCategoriaModal" class="form-label">Nombre de la Categoría*</label>
                        <input type="text" class="form-control" id="nombreCategoriaModal" name="nombreCategoria"
                               value="<?php echo htmlspecialchars($form_data_error['nombreCategoria'] ?? ''); ?>" required>
                    </div>
                    <div id="errorValidacionCategoriaModal" class="text-danger mt-2 mb-3" style="min-height: 1.2em; font-weight: bold;"></div>


                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar Categoría</button>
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


    const modalCategoriaEl = document.getElementById('modalCategoria');
    const modalCategoria = modalCategoriaEl ? new bootstrap.Modal(modalCategoriaEl) : null;
    const formCategoria = document.getElementById('formCategoria');
    const modalCategoriaLabel = document.getElementById('modalCategoriaLabel');
    const idCategoriaModalInput = document.getElementById('idCategoriaModal');
    const nombreCategoriaModalInput = document.getElementById('nombreCategoriaModal');
    const errorValidacionDivModal = document.getElementById('errorValidacionCategoriaModal');
    
    const currentSearchTerm = <?php echo json_encode($terminoBusqueda); ?>;

    function actualizarAccionFormularioModal() {
        if (formCategoria) {
            let formAction = 'categorias.php';
            if (currentSearchTerm) {
                formAction += '?buscar=' + encodeURIComponent(currentSearchTerm);
            }
            formCategoria.setAttribute('action', formAction);
        }
    }

    const btnAbrirModalAgregar = document.getElementById('btnAbrirModalAgregarCategoria');
    if(btnAbrirModalAgregar) {
        btnAbrirModalAgregar.addEventListener('click', function() {
            if(modalCategoriaLabel) modalCategoriaLabel.textContent = 'Agregar Categoría';
            if(formCategoria) formCategoria.reset(); 
            if(idCategoriaModalInput) idCategoriaModalInput.value = ''; 
            if(nombreCategoriaModalInput) nombreCategoriaModalInput.classList.remove('is-invalid');
            if(errorValidacionDivModal) errorValidacionDivModal.innerHTML = '';
            actualizarAccionFormularioModal();
        });
    }

    document.querySelectorAll('.btnEditarCategoria').forEach(button => {
        button.addEventListener('click', function() {
            if(modalCategoriaLabel) modalCategoriaLabel.textContent = 'Editar Categoría';
            if(formCategoria) formCategoria.reset();
            
            const idCategoria = this.dataset.id;
            const nombreCategoria = this.dataset.nombre;

            if(idCategoriaModalInput) idCategoriaModalInput.value = idCategoria;
            if(nombreCategoriaModalInput) nombreCategoriaModalInput.value = nombreCategoria;
            if(nombreCategoriaModalInput) nombreCategoriaModalInput.classList.remove('is-invalid');
            if(errorValidacionDivModal) errorValidacionDivModal.innerHTML = '';
            actualizarAccionFormularioModal();
        });
    });
    
    <?php if (!empty($form_data_error['nombreCategoria']) && !empty($mensaje_error)): ?>
    if (modalCategoria && nombreCategoriaModalInput) {
        if (<?php echo json_encode(isset($form_data_error['idCategoriaModal']) && !empty($form_data_error['idCategoriaModal'])); ?>) {
            if(modalCategoriaLabel) modalCategoriaLabel.textContent = 'Editar Categoría (Corregir Errores)';
        } else {
            if(modalCategoriaLabel) modalCategoriaLabel.textContent = 'Agregar Categoría (Corregir Errores)';
        }
        nombreCategoriaModalInput.classList.add('is-invalid');
        if(errorValidacionDivModal) errorValidacionDivModal.innerHTML = <?php echo json_encode($mensaje_error); ?>; // El mensaje ya debería estar sanitizado
        actualizarAccionFormularioModal();
        modalCategoria.show();
    }
    <?php endif; ?>

    if(formCategoria) {
        formCategoria.addEventListener('submit', function(event) {
            let isValid = true;
            let errorMessages = [];
            if(errorValidacionDivModal) errorValidacionDivModal.innerHTML = '';
            if(nombreCategoriaModalInput) nombreCategoriaModalInput.classList.remove('is-invalid');

            if (!nombreCategoriaModalInput || nombreCategoriaModalInput.value.trim() === '') {
                isValid = false;
                errorMessages.push('El nombre de la categoría es obligatorio.');
                if(nombreCategoriaModalInput) nombreCategoriaModalInput.classList.add('is-invalid');
            }
            
            if (!isValid) {
                event.preventDefault();
                if(errorValidacionDivModal) errorValidacionDivModal.innerHTML = errorMessages.join('<br>');
            }
        });
    }


    document.querySelectorAll('.btnEliminarCategoria').forEach(button => {
        button.addEventListener('click', function() {
            const idCategoria = this.dataset.id;
            const nombreCategoria = this.dataset.nombre;
            let fetchActionUrl = 'categorias.php';
            if (currentSearchTerm) {
                fetchActionUrl += '?buscar=' + encodeURIComponent(currentSearchTerm);
            }

            Swal.fire({
                title: '¿Estás seguro?',
                html: `Se eliminará la categoría "<strong>${nombreCategoria}</strong>".<br>¡Esta acción no se puede revertir! Asegúrate que no tenga productos asociados.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sí, ¡eliminar!',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('accion', 'eliminar_categoria');
                    formData.append('idCategoriaEliminar', idCategoria);

                    fetch(fetchActionUrl, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('¡Eliminada!', data.message, 'success').then(() => {
                                window.location.href = 'categorias.php' + (currentSearchTerm ? '?buscar=' + encodeURIComponent(currentSearchTerm) : '');
                            });
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error al eliminar categoría:', error);
                        Swal.fire('Error de Red', 'Ocurrió un problema con la solicitud.', 'error');
                    });
                }
            });
        });
    });

    const autoDismissAlerts = document.querySelectorAll('.alert-fixed.alert-dismissible');
    autoDismissAlerts.forEach(alert => {
        setTimeout(() => {
            const alertInstance = bootstrap.Alert.getInstance(alert);
            if (alertInstance) {
                alertInstance.close();
            }
        }, 7000); // 7 segundos
    });
    const dbErrorAlert = document.querySelector('.alert-danger:not(.alert-fixed)');
    if (dbErrorAlert && dbErrorAlert.classList.contains('alert-dismissible')) {
        setTimeout(() => {
            const alertInstance = bootstrap.Alert.getInstance(dbErrorAlert);
            if (alertInstance) {
                alertInstance.close();
            }
        }, 10000); 
    }
});
</script>