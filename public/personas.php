<?php
session_start();
include_once '../config.php'; 

if (!isset($_SESSION['usuario'])) {
    header('Location: pagina_login.php');
    exit();
}

$nombreUsuario = isset($_SESSION['usuario']) ? htmlspecialchars($_SESSION['usuario']) : 'Usuario';
$rolUsuario = isset($_SESSION['rol']) ? htmlspecialchars($_SESSION['rol']) : 'Rol no definido';
$imagenUsuario = isset($_SESSION['ruta_imagen_usuario']) ? htmlspecialchars($_SESSION['ruta_imagen_usuario']) : '../public/images/default-avatar.png';
$logoEmpresaSmall = isset($_SESSION['ruta_logo_small']) ? htmlspecialchars($_SESSION['ruta_logo_small']) : '../public/images/logo.png';
$logoEmpresaText = "Roses Market";
$paginaTitulo = "Gestión de Personas";
$breadcrumbActual = "Personas";

$mensaje_exito = '';
$mensaje_error = '';
$mensaje_error_db = '';
$form_data_error = []; 


$rolUsuarioActual = $_SESSION['rol'] ?? 'Rol no definido';


if (isset($_SESSION['mensaje_exito'])) {
    $mensaje_exito = $_SESSION['mensaje_exito'];
    unset($_SESSION['mensaje_exito']);
}
if (isset($_SESSION['mensaje_error'])) {
    $mensaje_error = $_SESSION['mensaje_error'];
    unset($_SESSION['mensaje_error']);
}
if (isset($_SESSION['form_data_error'])) {
    $form_data_error = $_SESSION['form_data_error'];
    unset($_SESSION['form_data_error']);
}

if (!isset($conn) || !$conn) {
    if (empty($mensaje_error)) {
      $mensaje_error_db = "No se pudo establecer la conexión con la base de datos. Por favor, contacte al administrador.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($conn) && $conn) {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'guardar') {
            $idPersona = $_POST['idPersona'] ?? null;
            $nombres = trim($_POST['Nombres']);
            $paterno = trim($_POST['Paterno']);
            $materno = trim($_POST['Materno']);
            $curp = strtoupper(trim($_POST['CURP']));
            $rfc = strtoupper(trim($_POST['RFC']));
            $fechaNacimiento = $_POST['FechaNacimiento'];
            $genero = $_POST['Genero'];
            $telefono = trim($_POST['Telefono']);
            $email = trim($_POST['Email']);
            $direccion = trim($_POST['Direccion']); // Calle y Número
            $idCP = !empty($_POST['idCP']) ? trim($_POST['idCP']) : null; // id del CP seleccionado

            // Validaciones
            if (empty($nombres) || empty($paterno) || empty($materno) || empty($curp) || empty($rfc) || empty($fechaNacimiento) || empty($genero) || empty($telefono) || empty($email) || empty($direccion) || empty($idCP)) {
                $_SESSION['mensaje_error'] = "Todos los campos marcados con * son obligatorios, incluyendo Calle/Número y la selección de un Asentamiento vía CP.";
                $_SESSION['form_data_error'] = $_POST;
                header('Location: personas.php');
                exit();
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['mensaje_error'] = "El formato del email no es válido.";
                $_SESSION['form_data_error'] = $_POST;
                header('Location: personas.php');
                exit();
            }
            if (strlen($curp) !== 18) {
                $_SESSION['mensaje_error'] = "El CURP debe tener 18 caracteres.";
                $_SESSION['form_data_error'] = $_POST;
                header('Location: personas.php');
                exit();
            }
            if (strlen($rfc) !== 12 && strlen($rfc) !== 13) {
                $_SESSION['mensaje_error'] = "El RFC debe tener 12 o 13 caracteres.";
                $_SESSION['form_data_error'] = $_POST;
                header('Location: personas.php');
                exit();
            }
            if ($genero !== 'M' && $genero !== 'F') {
                $_SESSION['mensaje_error'] = "El género seleccionado no es válido.";
                $_SESSION['form_data_error'] = $_POST;
                header('Location: personas.php');
                exit();
            }

            // Verificación de duplicidad (CURP/RFC)
            $sqlCheck = "SELECT idPersona FROM Personas WHERE (CURP = :curp_check OR RFC = :rfc_check)";
            $checkParams = [':curp_check' => $curp, ':rfc_check' => $rfc];
            if (!empty($idPersona)) {
                $sqlCheck .= " AND idPersona != :idPersona_check";
                $checkParams[':idPersona_check'] = $idPersona;
            }
            $stmtCheck = $conn->prepare($sqlCheck);
            $stmtCheck->execute($checkParams);
            if ($stmtCheck->fetchColumn()) {
                $_SESSION['mensaje_error'] = "Ya existe una persona con el mismo CURP o RFC.";
                $_SESSION['form_data_error'] = $_POST;
                header('Location: personas.php');
                exit();
            }

            if (!empty($idPersona)) { // Actualizar usando Stored Procedure
                $sql = "EXEC sp_actualizarPersona
                        @idPersona = :idPersona,
                        @Nombres = :nombres,
                        @Paterno = :paterno,
                        @Materno = :materno,
                        @CURP = :curp,
                        @RFC = :rfc,
                        @FechaNacimiento = :fechaNacimiento,
                        @Genero = :genero,
                        @Telefono = :telefono,
                        @Email = :email,
                        @Direccion = :direccion, /* Calle y Número */
                        @CP = :idCP"; /* id del CP */
                $stmt = $conn->prepare($sql);
                $stmt->bindParam(':idPersona', $idPersona, PDO::PARAM_INT);
                $stmt->bindParam(':nombres', $nombres);
                $stmt->bindParam(':paterno', $paterno);
                $stmt->bindParam(':materno', $materno);
                $stmt->bindParam(':curp', $curp);
                $stmt->bindParam(':rfc', $rfc);
                $stmt->bindParam(':fechaNacimiento', $fechaNacimiento);
                $stmt->bindParam(':genero', $genero);
                $stmt->bindParam(':telefono', $telefono);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':direccion', $direccion); // Calle y Número
                $stmt->bindParam(':idCP', $idCP, PDO::PARAM_INT); // idCP
                $stmt->execute();
                $_SESSION['mensaje_exito'] = "Persona actualizada correctamente.";

            } else { 
                $sql = "EXEC sp_insertarPersona
                        @Nombres = :nombres,
                        @Paterno = :paterno,
                        @Materno = :materno,
                        @CURP = :curp,
                        @RFC = :rfc,
                        @FechaNacimiento = :fechaNacimiento,
                        @Genero = :genero,
                        @Telefono = :telefono,
                        @Email = :email,
                        @Direccion = :direccion, /* Calle y Número */
                        @CP = :idCP"; /* id del CP */
                $stmt = $conn->prepare($sql);
                $stmt->bindParam(':nombres', $nombres);
                $stmt->bindParam(':paterno', $paterno);
                $stmt->bindParam(':materno', $materno);
                $stmt->bindParam(':curp', $curp);
                $stmt->bindParam(':rfc', $rfc);
                $stmt->bindParam(':fechaNacimiento', $fechaNacimiento);
                $stmt->bindParam(':genero', $genero);
                $stmt->bindParam(':telefono', $telefono);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':direccion', $direccion); // Calle y Número
                $stmt->bindParam(':idCP', $idCP, PDO::PARAM_INT); // idCP
                $stmt->execute();
                $_SESSION['mensaje_exito'] = "Persona agregada correctamente.";
            }

        } elseif ($accion === 'eliminar') {
            $idPersonaEliminar = $_POST['idPersonaEliminar'] ?? null;
            if (!empty($idPersonaEliminar)) {
                $sql = "EXEC sp_borrarPersona @idPersona = :idPersona";
                $stmt = $conn->prepare($sql);
                $stmt->bindParam(':idPersona', $idPersonaEliminar, PDO::PARAM_INT);
                $stmt->execute();
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Persona eliminada correctamente.']);
                exit();
            } else {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'ID de persona no proporcionado para eliminar.']);
                exit();
            }
        }
        if ($accion === 'guardar') { 
             header('Location: personas.php');
             exit();
        }

    } catch (PDOException $e) {
        $errorMessage = "Error al procesar la solicitud. ";
        if (str_contains($e->getMessage(), 'UNIQUE KEY constraint')) {
            if (str_contains($e->getMessage(), 'CURP')) {
                $errorMessage .= "El CURP ingresado ya existe.";
            } elseif (str_contains($e->getMessage(), 'RFC')) {
                $errorMessage .= "El RFC ingresado ya existe.";
            } else {
                $errorMessage .= "Violación de restricción de unicidad.";
            }
        } else {
            
            if (str_contains($e->getMessage(), "Could not find stored procedure") || str_contains($e->getMessage(), "Invalid object name 'dbo.f_detalleCP'")) {
                 $errorMessage .= "Problema con un componente de la base de datos (Stored Procedure o Función no encontrada).";
            } else {
                 $errorMessage .= "Consulte al administrador.";
            }
        }
        
        error_log("PDOException en personas.php (Accion: $accion): " . $e->getMessage() . " | SQL: " . (isset($sql) ? $sql : 'N/A') . " | Input: " . http_build_query($_POST));

        if ($accion === 'eliminar') {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Error tienes una persona asignada a un Empleado o a otro registro, asegurate de eliminarlo antes de borrar a la persona. ' . $errorMessage]);
            exit();
        } else { 
            $_SESSION['mensaje_error'] = $errorMessage;
            $_SESSION['form_data_error'] = $_POST;
            header('Location: personas.php');
            exit();
        }
    }
}

include_once 'layout_header.php'; ?>

                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Listado de Personas</h3>
                            <div class="card-tools d-flex flex-wrap align-items-center gap-2">
                                <div class="input-group input-group-sm" style="max-width: 320px; flex: 1 1 220px;">
                                    <input type="text" id="inputBuscarPersona" class="form-control" placeholder="Buscar persona...">
                                    <button class="btn btn-outline-secondary" type="button" id="btnBuscarPersona"><i class="bi bi-search"></i></button>
                                    <button class="btn btn-outline-secondary" type="button" id="btnLimpiarBusquedaPersona" title="Limpiar búsqueda"><i class="bi bi-x-lg"></i></button>
                                </div>
                                <button type="button" class="btn btn-primary btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#modalAgregarPersona" id="btnAbrirModalAgregar">
                                    <i class="bi bi-plus-lg"></i> Agregar Persona
                                </button>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table id="tablaPersonas" class="table table-hover table-striped table-head-fixed">
                                    <thead>
                                        <tr>
                                            <th class="text-center">ID</th>
                                            <th>Nombre Completo</th>
                                            <th>RFC</th>
                                            <th>Email</th>
                                            <th>Teléfono</th>
                                            <th class="text-center">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        if (isset($conn) && $conn) {
                                            try {
                                                $sql_select_personas = "SELECT 
                                                                p.idPersona, p.Nombres, p.Paterno, p.Materno, 
                                                                p.CURP, p.RFC, p.Email, p.Telefono, 
                                                                p.FechaNacimiento, p.Genero, 
                                                                p.Direccion AS CalleNumero, 
                                                                p.idCP,
                                                                dbo.f_detalleCP(p.idCP) AS DetalleCodigoPostal, 
                                                                cp.cp 
                                                            FROM Personas p
                                                            LEFT JOIN codigosPostales cp ON p.idCP = cp.id 
                                                            ORDER BY p.Nombres, p.Paterno";
                                                $stmt = $conn->query($sql_select_personas);

                                                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                                    $nombreCompletoRow = trim($row['Nombres'] . ' ' . $row['Paterno'] . ' ' . $row['Materno']);
                                                    $searchBlob = strtolower($nombreCompletoRow . ' ' . $row['CURP'] . ' ' . $row['RFC'] . ' ' . $row['Email'] . ' ' . $row['Telefono']);
                                                    echo "<tr data-search='" . htmlspecialchars($searchBlob, ENT_QUOTES) . "'>";
                                                    echo "<td class='text-center'>" . htmlspecialchars($row['idPersona']) . "</td>";
                                                    echo "<td>" . htmlspecialchars($nombreCompletoRow) . "</td>";
                                                    echo "<td>" . htmlspecialchars($row['RFC']) . "</td>";
                                                    echo "<td>" . htmlspecialchars($row['Email']) . "</td>";
                                                    echo "<td>" . htmlspecialchars($row['Telefono']) . "</td>";
                                                    echo "<td class='text-center'>
                                                            <button class='btn btn-outline-secondary btn-sm btnVerPersona'
                                                                    title='Ver Detalles'
                                                                    data-id='" . htmlspecialchars($row['idPersona']) . "'
                                                                    data-nombre='" . htmlspecialchars($nombreCompletoRow) . "'
                                                                    data-curp='" . htmlspecialchars($row['CURP']) . "'
                                                                    data-rfc='" . htmlspecialchars($row['RFC']) . "'
                                                                    data-fechanacimiento='" . (!empty($row['FechaNacimiento']) ? htmlspecialchars(date('d/m/Y', strtotime($row['FechaNacimiento']))) : 'N/D') . "'
                                                                    data-genero='" . ($row['Genero'] === 'M' ? 'Masculino' : ($row['Genero'] === 'F' ? 'Femenino' : 'N/D')) . "'
                                                                    data-telefono='" . htmlspecialchars($row['Telefono']) . "'
                                                                    data-email='" . htmlspecialchars($row['Email']) . "'
                                                                    data-direccion='" . htmlspecialchars($row['CalleNumero']) . "'
                                                                    data-detallecp='" . htmlspecialchars($row['DetalleCodigoPostal'] ?? 'N/D') . "'
                                                                    data-bs-toggle='modal'
                                                                    data-bs-target='#modalDetallePersona'>
                                                                <i class='bi bi-eye'></i>
                                                            </button>
                                                            <button class='btn btn-info btn-sm btnEditar'
                                                                    title='Editar Persona'
                                                                    data-id='" . htmlspecialchars($row['idPersona']) . "'
                                                                    data-nombres='" . htmlspecialchars($row['Nombres']) . "'
                                                                    data-paterno='" . htmlspecialchars($row['Paterno']) . "'
                                                                    data-materno='" . htmlspecialchars($row['Materno']) . "'
                                                                    data-curp='" . htmlspecialchars($row['CURP']) . "'
                                                                    data-rfc='" . htmlspecialchars($row['RFC']) . "'
                                                                    data-fechanacimiento='" . htmlspecialchars($row['FechaNacimiento']) . "'
                                                                    data-genero='" . htmlspecialchars($row['Genero']) . "'
                                                                    data-telefono='" . htmlspecialchars($row['Telefono']) . "'
                                                                    data-email='" . htmlspecialchars($row['Email']) . "'
                                                                    data-direccion='" . htmlspecialchars($row['CalleNumero']) . "'
                                                                    data-idcp='" . htmlspecialchars($row['idCP']) . "'
                                                                    data-cp_text='" . htmlspecialchars(isset($row['cp']) ? $row['cp'] : '') . "'
                                                                    data-cp_asentamiento_full='" . htmlspecialchars(isset($row['DetalleCodigoPostal']) ? $row['DetalleCodigoPostal'] : '') . "'
                                                                    data-bs-toggle='modal'
                                                                    data-bs-target='#modalAgregarPersona'>
                                                                <i class='bi bi-pencil'></i>
                                                            </button>
                                                            <button class='btn btn-danger btn-sm btnEliminar' title='Eliminar Persona' data-id='" . htmlspecialchars($row['idPersona']) . "'><i class='bi bi-trash'></i></button>
                                                          </td>";
                                                    echo "</tr>";
                                                }
                                            } catch (PDOException $e) {
                                                error_log("Error al cargar personas en tabla: " . $e->getMessage() . " | SQL: " . (isset($sql_select_personas) ? $sql_select_personas : "No disponible"));
                                                echo "<tr><td colspan='6' class='text-center text-danger'>Error al cargar personas. Consulte al administrador. (Detalle del error en los logs del servidor: " . htmlspecialchars($e->getCode()) . ")</td></tr>";
                                            }
                                        } else if (empty($mensaje_error_db)) {
                                            echo "<tr><td colspan='6' class='text-center text-danger'>No se pudo conectar a la base de datos para cargar las personas.</td></tr>";
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
        <div class="modal fade" id="modalAgregarPersona" tabindex="-1" aria-labelledby="modalAgregarPersonaLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalAgregarPersonaLabel">Agregar Persona</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="formPersona" method="POST" action="personas.php">
                            <input type="hidden" name="idPersona" id="idPersona" value="<?php echo isset($form_data_error['idPersona']) ? htmlspecialchars($form_data_error['idPersona']) : ''; ?>">
                            <input type="hidden" name="accion" id="formAccion" value="guardar">
                            
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="Nombres" class="form-label">Nombres*</label>
                                    <input type="text" class="form-control" id="Nombres" name="Nombres" value="<?php echo isset($form_data_error['Nombres']) ? htmlspecialchars($form_data_error['Nombres']) : ''; ?>" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="Paterno" class="form-label">Apellido Paterno*</label>
                                    <input type="text" class="form-control" id="Paterno" name="Paterno" value="<?php echo isset($form_data_error['Paterno']) ? htmlspecialchars($form_data_error['Paterno']) : ''; ?>" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="Materno" class="form-label">Apellido Materno*</label>
                                    <input type="text" class="form-control" id="Materno" name="Materno" value="<?php echo isset($form_data_error['Materno']) ? htmlspecialchars($form_data_error['Materno']) : ''; ?>" required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="CURP" class="form-label">CURP*</label>
                                    <input type="text" class="form-control text-uppercase" id="CURP" name="CURP" maxlength="18" value="<?php echo isset($form_data_error['CURP']) ? htmlspecialchars($form_data_error['CURP']) : ''; ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="RFC" class="form-label">RFC*</label>
                                    <input type="text" class="form-control text-uppercase" id="RFC" name="RFC" maxlength="13" value="<?php echo isset($form_data_error['RFC']) ? htmlspecialchars($form_data_error['RFC']) : ''; ?>" required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="FechaNacimiento" class="form-label">Fecha de Nacimiento*</label>
                                    <input type="date" class="form-control" id="FechaNacimiento" name="FechaNacimiento" value="<?php echo isset($form_data_error['FechaNacimiento']) ? htmlspecialchars($form_data_error['FechaNacimiento']) : ''; ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="Genero" class="form-label">Género*</label>
                                    <select class="form-select" id="Genero" name="Genero" required>
                                        <option value="">Seleccionar...</option>
                                        <option value="M" <?php echo (isset($form_data_error['Genero']) && $form_data_error['Genero'] == 'M') ? 'selected' : ''; ?>>Masculino</option>
                                        <option value="F" <?php echo (isset($form_data_error['Genero']) && $form_data_error['Genero'] == 'F') ? 'selected' : ''; ?>>Femenino</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="Telefono" class="form-label">Teléfono*</label>
                                    <input type="tel" class="form-control" id="Telefono" name="Telefono" value="<?php echo isset($form_data_error['Telefono']) ? htmlspecialchars($form_data_error['Telefono']) : ''; ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="Email" class="form-label">Email*</label>
                                    <input type="email" class="form-control" id="Email" name="Email" value="<?php echo isset($form_data_error['Email']) ? htmlspecialchars($form_data_error['Email']) : ''; ?>" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="Direccion" class="form-label">Calle y Número*</label>
                                <textarea class="form-control" id="Direccion" name="Direccion" rows="2" required><?php echo isset($form_data_error['Direccion']) ? htmlspecialchars($form_data_error['Direccion']) : ''; ?></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="cp_input" class="form-label">Código Postal*</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="cp_input" name="cp_text_input" placeholder="Buscar CP" value="<?php echo isset($form_data_error['cp_text_input']) ? htmlspecialchars($form_data_error['cp_text_input']) : ''; ?>" required>
                                        <button class="btn btn-outline-secondary" type="button" id="btnBuscarCP">Buscar</button>
                                        <div class="loading-spinner" id="cp_loading_spinner"></div>
                                    </div>
                                    <input type="hidden" name="idCP" id="idCP" value="<?php echo isset($form_data_error['idCP']) ? htmlspecialchars($form_data_error['idCP']) : ''; ?>">
                                    <input type="hidden" name="idCP_text_selected" id="idCP_text_selected" value="<?php echo isset($form_data_error['idCP_text_selected']) ? htmlspecialchars($form_data_error['idCP_text_selected']) : ''; ?>">
                                </div>
                                <div class="col-md-8 mb-3">
                                    <label for="cp_results" class="form-label">Asentamiento*</label>
                                    <div id="cp_results_container" class="<?php echo (isset($form_data_error['idCP']) && !empty($form_data_error['idCP'])) ? '' : 'disabled'; ?>">
                                        <select class="form-select" id="cp_results" name="cp_results_select" <?php echo (isset($form_data_error['idCP']) && !empty($form_data_error['idCP'])) ? '' : 'disabled'; ?> required>
                                            <option value="">Ingrese un CP y busque...</option>
                                            <?php if (isset($form_data_error['idCP']) && !empty($form_data_error['idCP']) && isset($form_data_error['idCP_text_selected']) && !empty($form_data_error['idCP_text_selected'])): ?>
                                                <option value="<?php echo htmlspecialchars($form_data_error['idCP']); ?>" selected><?php echo htmlspecialchars($form_data_error['idCP_text_selected']); ?></option>
                                            <?php endif; ?>
                                        </select>
                                    </div>
                                    <div id="cp_error_message" class="text-danger mt-1"></div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                <button type="submit" class="btn btn-primary">Guardar Persona</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

<!-- Modal Detalle Persona -->
<div class="modal fade" id="modalDetallePersona" tabindex="-1" aria-labelledby="modalDetallePersonaLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalDetallePersonaLabel"><i class="bi bi-person-vcard me-2"></i>Detalles de Persona</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="pb-3 mb-3 border-bottom">
                    <h5 class="mb-1 fw-bold" id="detPerNombre">—</h5>
                    <small class="text-muted">ID Persona: <span id="detPerId">—</span></small>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <h6 class="text-uppercase text-muted small fw-bold mb-2">Identificación</h6>
                        <dl class="row mb-0 small">
                            <dt class="col-5 text-muted">CURP</dt><dd class="col-7" id="detPerCurp">—</dd>
                            <dt class="col-5 text-muted">RFC</dt><dd class="col-7" id="detPerRfc">—</dd>
                            <dt class="col-5 text-muted">Nacimiento</dt><dd class="col-7" id="detPerNacimiento">—</dd>
                            <dt class="col-5 text-muted">Género</dt><dd class="col-7" id="detPerGenero">—</dd>
                        </dl>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-uppercase text-muted small fw-bold mb-2">Contacto y Domicilio</h6>
                        <dl class="row mb-0 small">
                            <dt class="col-5 text-muted">Teléfono</dt><dd class="col-7" id="detPerTelefono">—</dd>
                            <dt class="col-5 text-muted">Email</dt><dd class="col-7" id="detPerEmail">—</dd>
                            <dt class="col-5 text-muted">Dirección</dt><dd class="col-7" id="detPerDireccion">—</dd>
                            <dt class="col-5 text-muted">Código Postal</dt><dd class="col-7" id="detPerCP">—</dd>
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
        const sidebarWrapper = document.querySelector('.sidebar-wrapper');
        if (sidebarWrapper && typeof OverlayScrollbarsGlobal?.OverlayScrollbars !== 'undefined') {
            OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
                scrollbars: { theme: 'os-theme-light', autoHide: 'leave', clickScroll: true },
            });
        }

        const currentPath = window.location.pathname.split("/").pop() || 'index.php';
        const navLinks = document.querySelectorAll('.sidebar-menu .nav-link');
        navLinks.forEach(link => {
            link.classList.remove('active');
            const parentNavItem = link.closest('.nav-item');
            if (parentNavItem) parentNavItem.classList.remove('menu-open');
        });
        navLinks.forEach(link => {
            const linkHref = link.getAttribute('href');
            if (!linkHref) return;
            const linkPath = linkHref.split("/").pop();
            if (linkPath === currentPath) {
                link.classList.add('active');
                let el = link;
                while (true) {
                    const parentTreeviewUL = el.closest('.nav-treeview');
                    if (!parentTreeviewUL) break;
                    const parentNavItemLI = parentTreeviewUL.closest('.nav-item');
                    if (!parentNavItemLI) break;
                    parentNavItemLI.classList.add('menu-open');
                    el = parentNavItemLI;
                }
            }
        });

        const modalPersonaEl = document.getElementById('modalAgregarPersona');
        const modalPersona = new bootstrap.Modal(modalPersonaEl);
        const formPersona = document.getElementById('formPersona');
        const modalTitle = document.getElementById('modalAgregarPersonaLabel');
        const idPersonaInput = document.getElementById('idPersona');
        const formAccionInput = document.getElementById('formAccion');
        
        const cpInput = document.getElementById('cp_input'); 
        const cpResultsSelect = document.getElementById('cp_results'); 
        const cpResultsContainer = document.getElementById('cp_results_container');
        const idCPHiddenInput = document.getElementById('idCP'); 
        const idCPTextSelectedInput = document.getElementById('idCP_text_selected'); 
        const cpLoadingSpinner = document.getElementById('cp_loading_spinner');
        const cpErrorMessage = document.getElementById('cp_error_message');


        document.getElementById('btnAbrirModalAgregar').addEventListener('click', function() {
            modalTitle.textContent = 'Agregar Persona';
            formPersona.reset(); 
            idPersonaInput.value = ''; 
            formAccionInput.value = 'guardar'; 
            
            cpInput.value = '';
            cpResultsSelect.innerHTML = '<option value="">Ingrese un CP y busque...</option>';
            cpResultsContainer.classList.add('disabled');
            cpResultsSelect.disabled = true;
            cpResultsSelect.required = true; 
            idCPHiddenInput.value = ''; 
            idCPTextSelectedInput.value = '';
            cpErrorMessage.textContent = '';
            
            document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
            document.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');
        });
        
        <?php if (!empty($form_data_error) || (!empty($mensaje_error) && empty($mensaje_exito)) ): ?>
        if ("<?php echo empty($mensaje_error_db) && empty($mensaje_exito); ?>") {
             modalPersona.show();
        }
        <?php endif; ?>

        document.getElementById('btnBuscarCP').addEventListener('click', async function() {
            const cpVal = cpInput.value.trim();
            if (!cpVal || !/^\d{5}$/.test(cpVal)) {
                cpErrorMessage.textContent = 'Por favor, ingrese un Código Postal válido de 5 dígitos.';
                return;
            }
            cpErrorMessage.textContent = '';
            cpLoadingSpinner.style.display = 'inline-block';
            cpResultsSelect.innerHTML = '<option value="">Buscando...</option>';
            cpResultsContainer.classList.add('disabled');
            cpResultsSelect.disabled = true;
            idCPHiddenInput.value = '';
            idCPTextSelectedInput.value = ''; 

            try {
                const response = await fetch(`buscar_cp_api.php?cp=${cpVal}`);
                if (!response.ok) {
                    const errorData = await response.text();
                    throw new Error(`Error en la solicitud: ${response.statusText}. Respuesta: ${errorData}`);
                }
                const data = await response.json();
                cpResultsSelect.innerHTML = ''; 
                cpErrorMessage.textContent = '';

                if (data.error) {
                    cpErrorMessage.textContent = data.error + (data.details ? ` (Detalles: ${data.details})` : '');
                    cpResultsSelect.innerHTML = '<option value="">Error en la búsqueda</option>';
                    cpResultsSelect.required = true; 
                } else if (data.data && data.data.length > 0) {
                    data.data.forEach(item => {
                        const optionText = `${item.Asentamiento}, ${item.TipoAsentamiento} (Mpio: ${item.Municipio}, Edo: ${item.Estado})`;
                        const option = new Option(optionText, item.id); 
                        cpResultsSelect.add(option);
                    });
                    cpResultsContainer.classList.remove('disabled');
                    cpResultsSelect.disabled = false;
                    cpResultsSelect.required = true;
                    if(data.data.length > 0) { 
                        cpResultsSelect.value = data.data[0].id; 
                        idCPHiddenInput.value = data.data[0].id;
                        idCPTextSelectedInput.value = cpResultsSelect.options[cpResultsSelect.selectedIndex].text; 
                    }
                } else if (data.info) {
                    cpErrorMessage.textContent = data.info;
                    cpResultsSelect.innerHTML = `<option value="">${data.info}</option>`;
                    cpResultsSelect.required = true;
                } else {
                    cpErrorMessage.textContent = 'No se encontraron resultados para el CP ingresado.';
                    cpResultsSelect.innerHTML = '<option value="">Sin resultados</option>';
                    cpResultsSelect.required = true;
                }
            } catch (error) {
                console.error('Error al buscar CP:', error);
                cpErrorMessage.textContent = 'Error al conectar con el servicio de búsqueda de CP.';
                cpResultsSelect.innerHTML = '<option value="">Error de conexión</option>';
                cpResultsSelect.required = true;
            } finally {
                cpLoadingSpinner.style.display = 'none';
            }
        });
        
        cpResultsSelect.addEventListener('change', function() {
            idCPHiddenInput.value = this.value; 
            if (this.selectedIndex >= 0 && this.value) {
                 idCPTextSelectedInput.value = this.options[this.selectedIndex].text; 
            } else {
                 idCPTextSelectedInput.value = '';
            }
        });

        document.querySelectorAll('.btnEditar').forEach(button => {
            button.addEventListener('click', function() {
                modalTitle.textContent = 'Editar Persona';
                formAccionInput.value = 'guardar'; 

                const data = this.dataset;
                idPersonaInput.value = data.id;
                formPersona.Nombres.value = data.nombres;
                formPersona.Paterno.value = data.paterno;
                formPersona.Materno.value = data.materno;
                formPersona.CURP.value = data.curp || '';
                formPersona.RFC.value = data.rfc || '';
                formPersona.FechaNacimiento.value = data.fechanacimiento;
                formPersona.Genero.value = data.genero;
                formPersona.Telefono.value = data.telefono;
                formPersona.Email.value = data.email;
                formPersona.Direccion.value = data.direccion; 
                
                cpInput.value = data.cp_text || ''; 
                idCPHiddenInput.value = data.idcp || ''; 
                
                const cpFullTextFromData = data.cp_asentamiento_full || ''; 
                idCPTextSelectedInput.value = cpFullTextFromData;

                cpResultsSelect.innerHTML = ''; 
                if (data.idcp && cpFullTextFromData && cpFullTextFromData !== 'NO EXISTE EL CODIGO POSTAL INTRODUCIDO') {
                    const option = new Option(cpFullTextFromData, data.idcp, true, true);
                    cpResultsSelect.add(option);
                    cpResultsContainer.classList.remove('disabled');
                    cpResultsSelect.disabled = false;
                    cpResultsSelect.required = true;
                } else {
                    cpResultsSelect.innerHTML = '<option value="">Ingrese un CP y busque...</option>';
                    cpResultsContainer.classList.add('disabled');
                    cpResultsSelect.disabled = true;
                    cpResultsSelect.required = true; 
                }
                cpErrorMessage.textContent = '';
            });
        });

        document.querySelectorAll('.btnEliminar').forEach(button => {
            button.addEventListener('click', function() {
                const personaId = this.dataset.id;
                Swal.fire({
                    title: '¿Estás seguro?',
                    text: "¡No podrás revertir esto!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Sí, ¡eliminar!',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        const formData = new FormData();
                        formData.append('accion', 'eliminar');
                        formData.append('idPersonaEliminar', personaId);

                        fetch('personas.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire('¡Eliminado!', data.message, 'success')
                                    .then(() => { window.location.reload(); });
                            } else {
                                Swal.fire('Error', data.message || 'No se pudo eliminar la persona.', 'error');
                            }
                        })
                        .catch(error => {
                            console.error('Error al eliminar:', error);
                            Swal.fire('Error', 'Ocurrió un error al intentar eliminar la persona.', 'error');
                        });
                    }
                });
            });
        });



    document.querySelectorAll('.btnVerPersona').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('detPerNombre').textContent = this.dataset.nombre;
            document.getElementById('detPerId').textContent = this.dataset.id;
            document.getElementById('detPerCurp').textContent = this.dataset.curp;
            document.getElementById('detPerRfc').textContent = this.dataset.rfc;
            document.getElementById('detPerNacimiento').textContent = this.dataset.fechanacimiento;
            document.getElementById('detPerGenero').textContent = this.dataset.genero;
            document.getElementById('detPerTelefono').textContent = this.dataset.telefono;
            document.getElementById('detPerEmail').textContent = this.dataset.email;
            document.getElementById('detPerDireccion').textContent = this.dataset.direccion;
            document.getElementById('detPerCP').textContent = this.dataset.detallecp;
        });
    });

    const inputBuscarPersona = document.getElementById('inputBuscarPersona');
    const btnBuscarPersona = document.getElementById('btnBuscarPersona');
    const btnLimpiarBusquedaPersona = document.getElementById('btnLimpiarBusquedaPersona');
    const tablaPersonasBody = document.getElementById('tablaPersonas').getElementsByTagName('tbody')[0];

    function filtrarTabla() {
        const terminoBusqueda = inputBuscarPersona.value.toLowerCase().trim();
        const filas = tablaPersonasBody.getElementsByTagName('tr');

        for (let i = 0; i < filas.length; i++) {
            const fila = filas[i];
            const blob = (fila.dataset.search || fila.textContent || '').toLowerCase();
            fila.style.display = blob.includes(terminoBusqueda) ? '' : 'none';
        }
    }

    btnBuscarPersona.addEventListener('click', filtrarTabla);
    inputBuscarPersona.addEventListener('keyup', function(event) {
        if (event.key === "Enter") {
            filtrarTabla();
        }
    });


    btnLimpiarBusquedaPersona.addEventListener('click', function() {
        inputBuscarPersona.value = '';
        const filas = tablaPersonasBody.getElementsByTagName('tr');
        for (let i = 0; i < filas.length; i++) {
            filas[i].style.display = '';
        }
    });
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert-dismissible.show.alert-fixed');
            alerts.forEach(alert => {
                new bootstrap.Alert(alert).close();
            });
        }, 7000);
    });
</script>

