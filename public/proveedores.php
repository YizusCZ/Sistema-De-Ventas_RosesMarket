<?php
session_start();
include_once '../config.php'; 

$usuarioEnSesion = $_SESSION['usuario'] ?? null;
$idEmpleadoEnSesion = $_SESSION['id_Empleado'] ?? null;
$idUsuarioSistemaEnSesion = $_SESSION['id_Usuario'] ?? null;
$redirectToLogin = false;

if ($usuarioEnSesion === null || !isset($idEmpleadoEnSesion) || !isset($idUsuarioSistemaEnSesion)) {
    error_log("PHP_AUTH_FAIL (proveedores.php): Variables de sesión incompletas. Usuario: " . ($usuarioEnSesion ?? 'N/A') . ", id_Empleado: " . ($idEmpleadoEnSesion ?? 'N/A') . ", id_Usuario_en_sesion: " . ($idUsuarioSistemaEnSesion ?? 'N/A'));
    $redirectToLogin = true;
} elseif ((!is_numeric($idEmpleadoEnSesion) || (int)$idEmpleadoEnSesion <= 0) || (!is_numeric($idUsuarioSistemaEnSesion) || (int)$idUsuarioSistemaEnSesion <= 0)) {
    error_log("PHP_AUTH_FAIL (proveedores.php): IDs de sesión no válidos. id_Empleado: " . var_export($idEmpleadoEnSesion, true) . ", id_Usuario_en_sesion: " . var_export($idUsuarioSistemaEnSesion, true));
    $redirectToLogin = true;
}

if ($redirectToLogin) {
    $_SESSION['mensaje_login_error'] = "Acceso denegado. Su sesión es inválida o ha expirado. Por favor, inicie sesión.";
    header('Location: pagina_login.php');
    exit();
}

$nombreUsuario = htmlspecialchars($usuarioEnSesion);
$rolUsuarioActual = htmlspecialchars($_SESSION['rol'] ?? 'Rol no definido');
$rolUsuario = isset($_SESSION['rol']) ? htmlspecialchars($_SESSION['rol']) : 'Rol no definido';
$imagenUsuario = $_SESSION['ruta_imagen_usuario'] ?? '../public/images/default-avatar.png';
if (!file_exists($imagenUsuario) || empty($_SESSION['ruta_imagen_usuario'])) {
    $imagenUsuario = '../public/images/default-avatar.png';
}
$logoEmpresaSmall = $_SESSION['ruta_logo_small'] ?? '../public/images/logo.png';
$logoEmpresaText = "Roses Market";

$paginaTitulo = "Gestión de Proveedores";
$breadcrumbActual = "Proveedores";
$currentPage = basename($_SERVER['PHP_SELF']);

$proveedores = [];
$listaPersonasNoProveedores = []; 
$mensaje_exito = $_SESSION['mensaje_exito'] ?? '';
$mensaje_error = $_SESSION['mensaje_error'] ?? '';
$mensaje_error_db = '';
$form_data_error = $_SESSION['form_data_error'] ?? [];

unset($_SESSION['mensaje_exito'], $_SESSION['mensaje_error'], $_SESSION['form_data_error']);

if (!isset($conn) || !$conn) {
    if (empty($mensaje_error_db) && empty($mensaje_error)) {
        $mensaje_error_db = "Error crítico: No se pudo establecer la conexión con la base de datos.";
    }
}

$terminoBusqueda = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($conn) && $conn && empty($mensaje_error_db)) {
    $accion = $_POST['accion'] ?? '';
    $nombreSPParaLog = 'No determinado';
    $terminoBusquedaActualAlPost = $terminoBusqueda;

    try {
        if ($accion === 'guardar_proveedor') {
            $idProveedor = $_POST['idProveedorModal'] ?? null;
            $idPersonaForm = $_POST['idPersona'] ?? null; 
            $razonSocial = isset($_POST['razonSocial']) ? trim($_POST['razonSocial']) : '';
            $estado = $_POST['estado'] ?? 'Inactivo'; 

            $errores_validacion = [];
            if (empty($razonSocial)) {
                $errores_validacion[] = "La razón social es obligatoria.";
            } elseif (strlen($razonSocial) > 18) {
                $errores_validacion[] = "La razón social no puede exceder los 18 caracteres.";
            }
            if (!in_array($estado, ['Activo', 'Inactivo'])) {
                $errores_validacion[] = "El estado seleccionado no es válido.";
            }

            if (empty($idProveedor)) { 
                if (empty($idPersonaForm) || !is_numeric($idPersonaForm) || (int)$idPersonaForm <= 0) {
                    $errores_validacion[] = "Debe seleccionar una persona válida.";
                } else {
                    $stmtCheckPersona = $conn->prepare("SELECT idProveedor FROM Proveedores WHERE idPersona = :idPersona");
                    $stmtCheckPersona->bindParam(':idPersona', $idPersonaForm, PDO::PARAM_INT);
                    $stmtCheckPersona->execute();
                    if ($stmtCheckPersona->fetchColumn()) {
                        $errores_validacion[] = "La persona seleccionada ya está registrada como proveedor.";
                    }
                }
            }

            if (!empty($errores_validacion)) {
                $_SESSION['mensaje_error'] = implode("<br>", $errores_validacion);
                $_SESSION['form_data_error'] = $_POST;
                header('Location: proveedores.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
                exit();
            }

            if (!empty($idProveedor)) { 
                $nombreSPParaLog = "ActualizarProveedor";
                $stmt = $conn->prepare("EXEC ActualizarProveedor @idProveedor = :idProveedor, @RazonSocial = :razonSocial, @Estado = :estado");
                $stmt->bindParam(':idProveedor', $idProveedor, PDO::PARAM_INT);
                $stmt->bindParam(':razonSocial', $razonSocial, PDO::PARAM_STR);
                $stmt->bindParam(':estado', $estado, PDO::PARAM_STR);
                $_SESSION['mensaje_exito'] = "Proveedor actualizado correctamente.";
            } else { // Insertar
                $nombreSPParaLog = "InsertarProveedor";
                $stmt = $conn->prepare("EXEC InsertarProveedor @idPersona = :idPersona, @RazonSocial = :razonSocial, @Estado = :estado");
                $stmt->bindParam(':idPersona', $idPersonaForm, PDO::PARAM_INT);
                $stmt->bindParam(':razonSocial', $razonSocial, PDO::PARAM_STR);
                $stmt->bindParam(':estado', $estado, PDO::PARAM_STR);
                $_SESSION['mensaje_exito'] = "Proveedor agregado correctamente.";
            }
            $stmt->execute();
            header('Location: proveedores.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
            exit();

        } elseif ($accion === 'eliminar_proveedor') {
            $idProveedorEliminar = $_POST['idProveedorEliminar'] ?? null;
            if (!empty($idProveedorEliminar) && is_numeric($idProveedorEliminar)) {
                $nombreSPParaLog = "EliminarProveedor";
                
                $stmt = $conn->prepare("EXEC EliminarProveedor @idProveedor = :idProveedor");
                $stmt->bindParam(':idProveedor', $idProveedorEliminar, PDO::PARAM_INT);
                $stmt->execute();
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Proveedor eliminado correctamente.']);
                exit();
            } else {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'ID de proveedor no válido.']);
                exit();
            }
        }
    } catch (PDOException $e) {
        $sqlErrorCode = $e->errorInfo[1] ?? null;
        $driverMessage = $e->errorInfo[2] ?? $e->getMessage();
        $userMessage = "Error al procesar la solicitud del proveedor. ";

        error_log("PHP_FATAL (proveedores.php): PDOException en acción '$accion'. SP: '$nombreSPParaLog'. Mensaje: " . $e->getMessage() . " | SQLSTATE: " . $e->getCode() . " | Driver Code: " . $sqlErrorCode . " | Driver Message: " . $driverMessage);

        if ($sqlErrorCode == 547) { // Foreign key constraint (al eliminar, si estuviera ligado a Compras, por ejemplo)
            $userMessage = "Error: No se puede eliminar el proveedor porque tiene registros asociados (ej. compras).";
        } else { // Error genérico del SP o de la BD
            if (preg_match('/\[Microsoft\]\[ODBC Driver \d+ for SQL Server\]\[SQL Server\](.*?)(?:$| \[)/', $e->getMessage(), $matches)) {
                $userMessage = "Error de base de datos: " . htmlspecialchars(trim($matches[1]));
            } else {
                $userMessage .= "Consulte al administrador (Cod: DB-" . ($sqlErrorCode ?: 'desconocido') . ").";
            }
        }

        if ($accion === 'eliminar_proveedor' && !headers_sent()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $userMessage]);
            exit();
        } else {
            $_SESSION['mensaje_error'] = $userMessage;
            $_SESSION['form_data_error'] = $_POST;
            if (!headers_sent()) {
                header('Location: proveedores.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
                exit();
            }
        }
    }
}

if (isset($conn) && $conn && empty($mensaje_error_db)) {
    try {
        $sqlPersonas = "SELECT p.idPersona, CONCAT(p.Nombres, ' ', p.Paterno, ' ', ISNULL(p.Materno, '')) AS NombreCompletoPersona
                        FROM Personas p
                        WHERE p.idPersona NOT IN (SELECT DISTINCT pv.idPersona FROM Proveedores pv)
                        ORDER BY NombreCompletoPersona ASC";
        $stmtPersonas = $conn->query($sqlPersonas);
        $listaPersonasNoProveedores = $stmtPersonas->fetchAll(PDO::FETCH_ASSOC);
        if ($listaPersonasNoProveedores === false) $listaPersonasNoProveedores = [];

        $sqlProveedores = "SELECT pv.idProveedor, pv.idPersona, 
                                  CONCAT(p.Nombres, ' ', p.Paterno, ' ', ISNULL(p.Materno, '')) AS NombreCompletoPersona, 
                                  pv.RazonSocial, pv.Estado
                           FROM Proveedores pv
                           JOIN Personas p ON pv.idPersona = p.idPersona";
        $paramsProveedores = [];
        
        if (!empty($terminoBusqueda)) {
            $likeTerminoBusqueda = '%' . $terminoBusqueda . '%';
            $conditions = [];

            $conditions[] = "CONCAT(p.Nombres, ' ', p.Paterno, ' ', ISNULL(p.Materno, '')) LIKE :search_text";
            $conditions[] = "pv.RazonSocial LIKE :search_text";
            $conditions[] = "pv.Estado LIKE :search_text";
            $paramsProveedores[':search_text'] = $likeTerminoBusqueda;

            if (is_numeric($terminoBusqueda)) {
                $conditions[] = "pv.idProveedor = :id_proveedor_numeric";
                $paramsProveedores[':id_proveedor_numeric'] = (int)$terminoBusqueda;
            }
            if (!empty($conditions)) {
                $sqlProveedores .= " WHERE (" . implode(" OR ", $conditions) . ")";
            }
        }
        $sqlProveedores .= " ORDER BY pv.RazonSocial ASC, NombreCompletoPersona ASC";
        
        $stmtProveedores = $conn->prepare($sqlProveedores);
        $stmtProveedores->execute($paramsProveedores);
        $proveedores = $stmtProveedores->fetchAll(PDO::FETCH_ASSOC);
        if ($proveedores === false) $proveedores = [];

    } catch (PDOException $e) {
        $mensaje_error_db = "Error al obtener datos de proveedores: " . $e->getMessage();
        error_log("DB_FETCH_ERROR (proveedores.php): " . $e->getMessage());
        $proveedores = [];
        $listaPersonasNoProveedores = [];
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

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Listado de Proveedores</h3>
        <div class="card-tools d-flex align-items-center">
            <form method="GET" action="proveedores.php" class="input-group input-group-sm me-3" style="width: 250px;">
                <input type="text" name="buscar" class="form-control float-right" placeholder="Buscar proveedor..." value="<?php echo htmlspecialchars($terminoBusqueda); ?>">
                <div class="input-group-append">
                    <button type="submit" class="btn btn-default"><i class="bi bi-search"></i></button>
                </div>
            </form>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalProveedor" id="btnAbrirModalAgregarProveedor">
                <i class="bi bi-person-plus-fill"></i> Agregar Proveedor
            </button>
        </div>
    </div>
    <div class="card-body table-responsive p-0" style="max-height: 70vh;">
        <table id="tablaProveedores" class="table table-hover table-striped table-head-fixed text-nowrap">
            <thead>
                <tr>
                    <th class="text-center" style="width: 5%;">ID</th>
                    <th style="width: 30%;">Persona Contacto</th>
                    <th style="width: 30%;">Razón Social</th>
                    <th style="width: 15%;">Estado</th>
                    <th class="text-center" style="width: 10%;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($proveedores) > 0): ?>
                    <?php foreach ($proveedores as $prov): ?>
                        <tr>
                            <td class="text-center"><?php echo htmlspecialchars($prov['idProveedor']); ?></td>
                            <td><?php echo htmlspecialchars($prov['NombreCompletoPersona']); ?> (ID Persona: <?php echo htmlspecialchars($prov['idPersona']); ?>)</td>
                            <td><?php echo htmlspecialchars($prov['RazonSocial']); ?></td>
                            <td>
                                <span class="badge <?php echo $prov['Estado'] === 'Activo' ? 'bg-success' : 'bg-danger'; ?>">
                                    <?php echo htmlspecialchars($prov['Estado']); ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <button class="btn btn-info btn-sm btnEditarProveedor"
                                        title="Editar Proveedor"
                                        data-idproveedor="<?php echo htmlspecialchars($prov['idProveedor']); ?>"
                                        data-idpersona="<?php echo htmlspecialchars($prov['idPersona']); ?>"
                                        data-nombrepersona="<?php echo htmlspecialchars($prov['NombreCompletoPersona']); ?>"
                                        data-razonsocial="<?php echo htmlspecialchars($prov['RazonSocial']); ?>"
                                        data-estado="<?php echo htmlspecialchars($prov['Estado']); ?>"
                                        data-bs-toggle="modal" data-bs-target="#modalProveedor">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-danger btn-sm btnEliminarProveedor"
                                        title="Eliminar Proveedor"
                                        data-idproveedor="<?php echo htmlspecialchars($prov['idProveedor']); ?>"
                                        data-razonsocial="<?php echo htmlspecialchars($prov['RazonSocial']); ?>">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center">
                            <?php if (!empty($terminoBusqueda)): ?>
                                No hay proveedores que coincidan con su búsqueda ('<?php echo htmlspecialchars($terminoBusqueda); ?>').
                            <?php else: ?>
                                No hay proveedores registrados.
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalProveedor" tabindex="-1" aria-labelledby="modalProveedorLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalProveedorLabel">Agregar Proveedor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="formProveedor" method="POST" action="proveedores.php">
                    <input type="hidden" name="idProveedorModal" id="idProveedorModal">
                    <input type="hidden" name="accion" value="guardar_proveedor">

                    <div class="mb-3" id="campoPersonaSeleccionContainer">
                        <label for="idPersonaModal" class="form-label">Persona Asociada*</label>
                        <select class="form-select" id="idPersonaModal" name="idPersona">
                            <option value="">Seleccionar persona...</option>
                            <?php foreach ($listaPersonasNoProveedores as $persona): ?>
                                <option value="<?php echo htmlspecialchars($persona['idPersona']); ?>"
                                    <?php echo (isset($form_data_error['idPersona']) && $form_data_error['idPersona'] == $persona['idPersona']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($persona['NombreCompletoPersona']); ?> (ID: <?php echo htmlspecialchars($persona['idPersona']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p id="personaAsociadaInfo" class="form-control-plaintext" style="display:none;"></p>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label for="razonSocialModal" class="form-label">Razón Social*</label>
                            <input type="text" class="form-control" id="razonSocialModal" name="razonSocial" maxlength="18"
                                   value="<?php echo htmlspecialchars($form_data_error['razonSocial'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="estadoModal" class="form-label">Estado*</label>
                            <select class="form-select" id="estadoModal" name="estado" required>
                                <option value="Activo" <?php echo (isset($form_data_error['estado']) && $form_data_error['estado'] == 'Activo') ? 'selected' : ((!isset($form_data_error['estado'])) ? 'selected' : ''); ?>>Activo</option>
                                <option value="Inactivo" <?php echo (isset($form_data_error['estado']) && $form_data_error['estado'] == 'Inactivo') ? 'selected' : ''; ?>>Inactivo</option>
                            </select>
                        </div>
                    </div>
                    <div id="errorValidacionProveedorModal" class="text-danger mt-2 mb-3" style="min-height: 1.2em; font-weight: bold;"></div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar Proveedor</button>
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
    const modalProveedorEl = document.getElementById('modalProveedor');
    const modalProveedor = modalProveedorEl ? new bootstrap.Modal(modalProveedorEl) : null;
    const formProveedor = document.getElementById('formProveedor');
    const modalProveedorLabel = document.getElementById('modalProveedorLabel');
    const idProveedorModalInput = document.getElementById('idProveedorModal');
    const idPersonaModalSelect = document.getElementById('idPersonaModal');
    const personaAsociadaInfoP = document.getElementById('personaAsociadaInfo');
    const razonSocialModalInput = document.getElementById('razonSocialModal');
    const estadoModalSelect = document.getElementById('estadoModal');
    const errorValidacionDivModal = document.getElementById('errorValidacionProveedorModal');
    
    const currentSearchTerm = <?php echo json_encode($terminoBusqueda); ?>;
    const listaPersonasNoProveedoresJS = <?php echo json_encode($listaPersonasNoProveedores); ?>;

    function actualizarAccionFormularioModal() {
        if (formProveedor) {
            let formAction = 'proveedores.php';
            if (currentSearchTerm) {
                formAction += '?buscar=' + encodeURIComponent(currentSearchTerm);
            }
            formProveedor.setAttribute('action', formAction);
        }
    }
    
    function repopulatePersonasSelect(selectElement, personasList, selectedValue = null) {
        if (!selectElement) return;
        selectElement.innerHTML = '<option value="">Seleccionar persona...</option>'; // Opción por defecto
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


    const btnAbrirModalAgregar = document.getElementById('btnAbrirModalAgregarProveedor');
    if(btnAbrirModalAgregar) {
        btnAbrirModalAgregar.addEventListener('click', function() {
            if(modalProveedorLabel) modalProveedorLabel.textContent = 'Agregar Proveedor';
            if(formProveedor) formProveedor.reset();
            if(idProveedorModalInput) idProveedorModalInput.value = '';
            
            if(idPersonaModalSelect) {
                idPersonaModalSelect.style.display = 'block';
                idPersonaModalSelect.disabled = false;
                repopulatePersonasSelect(idPersonaModalSelect, listaPersonasNoProveedoresJS, (<?php echo json_encode($form_data_error['idPersona'] ?? ''); ?> || null) );
            }
            if(personaAsociadaInfoP) personaAsociadaInfoP.style.display = 'none';
            if(estadoModalSelect) estadoModalSelect.value = 'Activo'; // Default para agregar
            
            if(razonSocialModalInput) razonSocialModalInput.classList.remove('is-invalid');
            if(idPersonaModalSelect) idPersonaModalSelect.classList.remove('is-invalid');
            if(errorValidacionDivModal) errorValidacionDivModal.innerHTML = '';
            actualizarAccionFormularioModal();
        });
    }

    document.querySelectorAll('.btnEditarProveedor').forEach(button => {
        button.addEventListener('click', function() {
            if(modalProveedorLabel) modalProveedorLabel.textContent = 'Editar Proveedor';
            if(formProveedor) formProveedor.reset();
            
            const idProveedor = this.dataset.idproveedor;
            const idPersona = this.dataset.idpersona;
            const nombrePersona = this.dataset.nombrepersona;
            const razonSocial = this.dataset.razonsocial;
            const estado = this.dataset.estado;

            if(idProveedorModalInput) idProveedorModalInput.value = idProveedor;
            if(razonSocialModalInput) razonSocialModalInput.value = razonSocial;
            if(estadoModalSelect) estadoModalSelect.value = estado;

            if(idPersonaModalSelect) {
                idPersonaModalSelect.style.display = 'none'; // Ocultar dropdown
                idPersonaModalSelect.disabled = true; // Deshabilitar para que no se envíe su valor
            }
            if(personaAsociadaInfoP) {
                personaAsociadaInfoP.textContent = `${nombrePersona} (ID Persona: ${idPersona})`;
                personaAsociadaInfoP.style.display = 'block'; 
            }
            
            if(razonSocialModalInput) razonSocialModalInput.classList.remove('is-invalid');
            if(idPersonaModalSelect) idPersonaModalSelect.classList.remove('is-invalid');
            if(errorValidacionDivModal) errorValidacionDivModal.innerHTML = '';
            actualizarAccionFormularioModal();
        });
    });
    
    <?php if (!empty($form_data_error) && !empty($mensaje_error)): ?>
    if (modalProveedor) {
        const idProveedorError = <?php echo json_encode($form_data_error['idProveedorModal'] ?? ''); ?>;
        if (idProveedorError) { 
            if(modalProveedorLabel) modalProveedorLabel.textContent = 'Editar Proveedor (Corregir Errores)';
            if(idPersonaModalSelect) idPersonaModalSelect.style.display = 'none';
            if(personaAsociadaInfoP && <?php echo json_encode(isset($form_data_error['nombrePersonaOriginal'])); ?>) { // Necesitarías pasar este dato en form_data_error
                personaAsociadaInfoP.textContent = <?php echo json_encode($form_data_error['nombrePersonaOriginal'] . ' (ID Persona: ' . ($form_data_error['idPersonaOriginal'] ?? '') . ')'); ?>;
                personaAsociadaInfoP.style.display = 'block';
            }
        } else { 
            if(modalProveedorLabel) modalProveedorLabel.textContent = 'Agregar Proveedor (Corregir Errores)';
             if(idPersonaModalSelect) {
                idPersonaModalSelect.style.display = 'block';
                idPersonaModalSelect.disabled = false;
                repopulatePersonasSelect(idPersonaModalSelect, listaPersonasNoProveedoresJS, <?php echo json_encode($form_data_error['idPersona'] ?? ''); ?> );
             }
            if(personaAsociadaInfoP) personaAsociadaInfoP.style.display = 'none';
        }
        
        if (razonSocialModalInput && <?php echo json_encode(isset($form_data_error['razonSocial'])); ?>) {
            razonSocialModalInput.classList.add('is-invalid');
        }
        if (idPersonaModalSelect && <?php echo json_encode(empty($form_data_error['idProveedorModal']) && isset($form_data_error['idPersona']) && empty($form_data_error['idPersona'])); ?> ) {
             idPersonaModalSelect.classList.add('is-invalid');
        }
        if(errorValidacionDivModal) errorValidacionDivModal.innerHTML = <?php echo json_encode($mensaje_error); ?>;
        actualizarAccionFormularioModal();
        modalProveedor.show();
    }
    <?php endif; ?>

    if(formProveedor) {
        formProveedor.addEventListener('submit', function(event) {
            let isValid = true;
            let errorMessages = [];
            if(errorValidacionDivModal) errorValidacionDivModal.innerHTML = '';
            [razonSocialModalInput, idPersonaModalSelect, estadoModalSelect].forEach(el => el?.classList.remove('is-invalid'));

            const isEditing = !!(idProveedorModalInput && idProveedorModalInput.value);

            if (!isEditing && idPersonaModalSelect && !idPersonaModalSelect.value) {
                isValid = false; errorMessages.push('Debe seleccionar una persona.');
                idPersonaModalSelect.classList.add('is-invalid');
            }
            if (!razonSocialModalInput || razonSocialModalInput.value.trim() === '') {
                isValid = false; errorMessages.push('La razón social es obligatoria.');
                razonSocialModalInput.classList.add('is-invalid');
            } else if (razonSocialModalInput.value.length > 18) {
                isValid = false; errorMessages.push('La razón social no puede exceder los 18 caracteres.');
                razonSocialModalInput.classList.add('is-invalid');
            }
            if (!estadoModalSelect || !['Activo', 'Inactivo'].includes(estadoModalSelect.value)) {
                 isValid = false; errorMessages.push('Seleccione un estado válido.');
                 estadoModalSelect.classList.add('is-invalid');
            }
            
            if (!isValid) {
                event.preventDefault();
                if(errorValidacionDivModal) errorValidacionDivModal.innerHTML = errorMessages.join('<br>');
            }
        });
    }

    document.querySelectorAll('.btnEliminarProveedor').forEach(button => {
        button.addEventListener('click', function() {
            const idProveedor = this.dataset.idproveedor;
            const razonSocial = this.dataset.razonsocial;
            let fetchActionUrl = 'proveedores.php';
            if (currentSearchTerm) {
                fetchActionUrl += '?buscar=' + encodeURIComponent(currentSearchTerm);
            }

            Swal.fire({
                title: '¿Estás seguro?',
                html: `Se eliminará el proveedor "<strong>${razonSocial}</strong>".<br>¡Esta acción no se puede revertir!`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sí, ¡eliminar!',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('accion', 'eliminar_proveedor');
                    formData.append('idProveedorEliminar', idProveedor);

                    fetch(fetchActionUrl, { method: 'POST', body: formData })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('¡Eliminado!', data.message, 'success').then(() => {
                                window.location.href = 'proveedores.php' + (currentSearchTerm ? '?buscar=' + encodeURIComponent(currentSearchTerm) : '');
                            });
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error al eliminar proveedor:', error);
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
            if (alertInstance) { alertInstance.close(); }
        }, 7000);
    });
    const dbErrorAlert = document.querySelector('.alert-danger:not(.alert-fixed)');
    if (dbErrorAlert && dbErrorAlert.classList.contains('alert-dismissible')) {
        setTimeout(() => {
            const alertInstance = bootstrap.Alert.getInstance(dbErrorAlert);
            if (alertInstance) { alertInstance.close(); }
        }, 10000);
    }
});
</script>