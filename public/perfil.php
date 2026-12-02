<?php
session_start();
include_once '../config.php';

if (!isset($_SESSION['usuario'])) {
    header('Location: pagina_login.php');
    exit();
}

$nombreUsuario = isset($_SESSION['usuario']) ? htmlspecialchars($_SESSION['usuario']) : 'Usuario';
$rolUsuario = isset($_SESSION['rol']) ? htmlspecialchars($_SESSION['rol']) : 'Rol no definido';
$idUsuarioLogueado = $_SESSION['id_Usuario'] ?? $_SESSION['id_usuario'] ?? null;

$rutaImagenSession = $_SESSION['ruta_imagen_usuario'] ?? null;
$imagenValida = false;
$urlImagenUsuario = '../public/images/default-avatar.png';

if ($rutaImagenSession && !empty(trim($rutaImagenSession))) {
    $rutaLimpia = trim($rutaImagenSession);
    if (file_exists($rutaLimpia) || file_exists('../' . ltrim($rutaLimpia, './'))) {
        $imagenValida = true;
        $urlImagenUsuario = htmlspecialchars($rutaLimpia);
    }
}

$nombreCompleto = 'No disponible';
$emailUsuario = 'No disponible';
$fechaRegistro = 'No disponible';
$estadoUsuario = 'Activo';

if ($idUsuarioLogueado && isset($conn) && $conn) {
    try {
        $stmtUserDetails = $conn->prepare("
            SELECT 
                u.Usuario,
                u.Rol,
                e.FechaContratacion,
                e.Estado AS EstadoEmpleado,
                p.Nombres AS NombrePersona,
                p.Paterno AS ApellidoPaterno,
                p.Materno AS ApellidoMaterno,
                p.Email,
                p.Telefono,
                p.CURP,
                p.RFC
            FROM Usuarios u
            LEFT JOIN Empleados e ON u.idEmpleado = e.idEmpleado
            LEFT JOIN Personas p ON e.idPersona = p.idPersona
            WHERE u.idUsuario = :idUsuario
        ");
        $stmtUserDetails->bindParam(':idUsuario', $idUsuarioLogueado, PDO::PARAM_INT);
        $stmtUserDetails->execute();
        $userDetails = $stmtUserDetails->fetch(PDO::FETCH_ASSOC);

        if ($userDetails) {
            $nombreCompleto = htmlspecialchars(trim(($userDetails['NombrePersona'] ?? '') . ' ' . ($userDetails['ApellidoPaterno'] ?? '') . ' ' . ($userDetails['ApellidoMaterno'] ?? '')));
            if (empty(trim($nombreCompleto))) $nombreCompleto = $nombreUsuario;

            $emailUsuario = !empty($userDetails['Email']) ? htmlspecialchars($userDetails['Email']) : 'No proporcionado';
            $estadoUsuario = $userDetails['EstadoEmpleado'] ?? 'Activo';

            if (!empty($userDetails['FechaContratacion'])) {
                $dateObj = date_create($userDetails['FechaContratacion']);
                if ($dateObj) {
                    if (class_exists('IntlDateFormatter')) {
                        $formatter = new IntlDateFormatter('es_ES', IntlDateFormatter::LONG, IntlDateFormatter::NONE);
                        $fechaRegistro = htmlspecialchars($formatter->format($dateObj));
                    } else {
                        $meses = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
                        $fechaRegistro = htmlspecialchars($dateObj->format('d') . ' de ' . $meses[(int)$dateObj->format('n')] . ', ' . $dateObj->format('Y'));
                    }
                } else {
                    $fechaRegistro = htmlspecialchars($userDetails['FechaContratacion']);
                }
            }
        }
    } catch (PDOException $e) {
        error_log("Error al obtener detalles del perfil: " . $e->getMessage());
    }
}

$logoEmpresaText = "Roses Market";
$logoEmpresaSmall = $_SESSION['ruta_logo_small'] ?? '../public/images/logo.png';
$imagenUsuario = $urlImagenUsuario;
$paginaTitulo = "Mi Perfil";
$breadcrumbActual = "Perfil";
include_once 'layout_header.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="bi bi-person-circle me-2"></i>Perfil de <?php echo $nombreUsuario; ?></h3>
                <div class="card-tools">
                    <a href="index.php" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left"></i> Regresar
                    </a>
                </div>
            </div>
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-sm-row align-items-center gap-4 pb-4 mb-4 border-bottom">
                    <img src="<?php echo $urlImagenUsuario; ?>"
                         alt="Foto de <?php echo $nombreUsuario; ?>"
                         style="width: 96px; height: 96px; border-radius: 50%; object-fit: cover; border: 2px solid #e2e8f0; flex-shrink: 0;">
                    <div class="text-center text-sm-start">
                        <h4 class="mb-1 fw-bold"><?php echo $nombreCompleto; ?></h4>
                        <div class="text-muted mb-2">@<?php echo $nombreUsuario; ?></div>
                        <span class="badge bg-primary me-1"><?php echo $rolUsuario; ?></span>
                        <span class="badge <?php echo ($estadoUsuario === 'Activo') ? 'bg-success' : 'bg-secondary'; ?>">
                            <?php echo htmlspecialchars($estadoUsuario); ?>
                        </span>
                    </div>
                </div>

                <dl class="row mb-0">
                    <dt class="col-sm-4 text-muted">Nombre Completo</dt>
                    <dd class="col-sm-8"><?php echo $nombreCompleto; ?></dd>

                    <dt class="col-sm-4 text-muted">Correo Electrónico</dt>
                    <dd class="col-sm-8"><?php echo $emailUsuario; ?></dd>

                    <dt class="col-sm-4 text-muted">Rol en Sistema</dt>
                    <dd class="col-sm-8"><?php echo $rolUsuario; ?></dd>

                    <dt class="col-sm-4 text-muted">Miembro Desde</dt>
                    <dd class="col-sm-8"><?php echo $fechaRegistro; ?></dd>

                    <dt class="col-sm-4 text-muted">Estado</dt>
                    <dd class="col-sm-8 mb-0"><?php echo htmlspecialchars($estadoUsuario); ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<?php
include_once 'layout_footer.php';
?>
