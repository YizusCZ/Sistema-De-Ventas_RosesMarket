<?php
session_start();
include_once '../config.php'; 

// --- INICIO DE CONFIGURACIÓN PARA IMAGEN DE PERFIL ---
define('RUTA_BASE_IMAGENES_USUARIO', '../public/images/usuarios/');
define('IMAGEN_PERFIL_DEFAULT', '../public/images/default-avatar.png');

if (!file_exists(RUTA_BASE_IMAGENES_USUARIO)) {
    if (!mkdir(RUTA_BASE_IMAGENES_USUARIO, 0775, true)) {
        error_log("Error Crítico: No se pudo crear el directorio para imágenes de usuario: " . RUTA_BASE_IMAGENES_USUARIO);
    }
}


$usuarioEnSesion = $_SESSION['usuario'] ?? null;
$idEmpleadoEnSesion = $_SESSION['id_Empleado'] ?? null;
$idUsuarioSistemaEnSesion = $_SESSION['id_Usuario'] ?? null;
$redirectToLogin = false;

if ($usuarioEnSesion === null || $idEmpleadoEnSesion === null || $idUsuarioSistemaEnSesion === null) {
    error_log("PHP_AUTH_FAIL (usuarios.php): Variables de sesión incompletas. Usuario: " . ($usuarioEnSesion ?? 'N/A') . ", id_Empleado: " . ($idEmpleadoEnSesion ?? 'N/A') . ", id_Usuario_en_sesion: " . ($idUsuarioSistemaEnSesion ?? 'N/A'));
    $redirectToLogin = true;
} elseif (!is_numeric($idEmpleadoEnSesion) || (int)$idEmpleadoEnSesion <= 0 || !is_numeric($idUsuarioSistemaEnSesion) || (int)$idUsuarioSistemaEnSesion <= 0) {
    error_log("PHP_AUTH_FAIL (usuarios.php): IDs de sesión no válidos. id_Empleado: " . var_export($idEmpleadoEnSesion, true) . ", id_Usuario_en_sesion: " . var_export($idUsuarioSistemaEnSesion, true));
    $redirectToLogin = true;
}

if ($redirectToLogin) {
    $_SESSION['mensaje_login_error'] = "Acceso denegado. Su sesión es inválida o ha expirado. Por favor, inicie sesión.";
    header('Location: pagina_login.php');
    exit();
}

$nombreUsuario = htmlspecialchars($usuarioEnSesion);
$rolUsuarioActual = htmlspecialchars($_SESSION['rol'] ?? 'Rol no definido');
$imagenUsuario = $_SESSION['ruta_imagen_usuario'] ?? IMAGEN_PERFIL_DEFAULT;
if (!file_exists($imagenUsuario) || empty($_SESSION['ruta_imagen_usuario'])) {
    $imagenUsuario = IMAGEN_PERFIL_DEFAULT;
}
$logoEmpresaSmall = $_SESSION['ruta_logo_small'] ?? '../public/images/logo.png';
$logoEmpresaText = "Roses Market";

if ($rolUsuarioActual === 'Cajero') {
    $_SESSION['mensaje'] = "Acceso denegado. No tiene permiso para acceder a esta sección.";
    
    header('Location: acces-denied.html'); 
    exit();
}

$usuarios = [];
$listaEmpleadosNoUsuarios = [];
$paginaTitulo = "Gestión de Usuarios del Sistema";
$breadcrumbActual = "Usuarios";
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

$sqlUsuarios = "SELECT u.idUsuario, u.Usuario AS NombreUsuario, u.Rol, u.FechaCreacion, u.ImagenPerfil,
                        e.idEmpleado, CONCAT(p.Nombres, ' ', p.Paterno, ' ', ISNULL(p.Materno, '')) AS NombreCompletoEmpleado
                 FROM Usuarios u
                 JOIN Empleados e ON u.idEmpleado = e.idEmpleado
                 JOIN Personas p ON e.idPersona = p.idPersona";
$paramsUsuarios = [];
if (!empty($terminoBusqueda)) {
    $likeTerminoBusqueda = '%' . $terminoBusqueda . '%';
    $sqlUsuarios .= " WHERE u.Usuario LIKE :search_term";
    $paramsUsuarios[':search_term'] = $likeTerminoBusqueda;
}
$sqlUsuarios .= " ORDER BY u.Usuario ASC";


if (isset($conn) && $conn && isset($_GET['export']) && empty($mensaje_error_db)) {
    $export_type = $_GET['export'];
    $datos_para_exportar = [];


    if (empty($usuarios) && isset($sqlUsuarios) && isset($paramsUsuarios)) {
        error_log("PHP_DEBUG (usuarios.php EXPORT): La variable \$usuarios estaba vacía o no definida. Re-ejecutando consulta para exportación.");
        try {
            $stmtExport = $conn->prepare($sqlUsuarios);
            $stmtExport->execute($paramsUsuarios);
            $datos_para_exportar = $stmtExport->fetchAll(PDO::FETCH_ASSOC);
            if ($datos_para_exportar === false) $datos_para_exportar = [];
        } catch (PDOException $e) {
            error_log("Error al obtener datos para exportación: " . $e->getMessage());
            $_SESSION['mensaje_error'] = "Error crítico al preparar datos para exportación. " . $e->getMessage();
            header('Location: usuarios.php' . (!empty($terminoBusqueda) ? '?buscar='.urlencode($terminoBusqueda) : ''));
            exit;
        }
    } elseif (!empty($usuarios)) {
        $datos_para_exportar = $usuarios; 
    } else {
        error_log("PHP_CRITICAL (usuarios.php EXPORT): No se pudieron obtener datos para exportar.");
        $_SESSION['mensaje_error'] = "Error: No se pudieron cargar los datos para la exportación.";
        header('Location: usuarios.php' . (!empty($terminoBusqueda) ? '?buscar='.urlencode($terminoBusqueda) : ''));
        exit;
    }


    if ($export_type === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=usuarios_'.date('Y-m-d_His').'.csv');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['ID Usuario', 'Nombre de Usuario', 'Empleado Asociado', 'ID Empleado', 'Rol', 'Fecha Creacion']);

        if (count($datos_para_exportar) > 0) {
            foreach ($datos_para_exportar as $usr_export) {
                fputcsv($output, [
                    $usr_export['idUsuario'],
                    $usr_export['NombreUsuario'],
                    $usr_export['NombreCompletoEmpleado'],
                    $usr_export['idEmpleado'],
                    $usr_export['Rol'],
                    date("d/m/Y H:i", strtotime($usr_export['FechaCreacion']))
                ]);
            }
        }
        fclose($output);
        exit;
    } elseif ($export_type === 'pdf') {
        $tcpdfPath = __DIR__ . '/../vendor/tecnickcom/tcpdf/tcpdf.php'; 
        if (file_exists($tcpdfPath)) {
            require_once($tcpdfPath);

            $pdf = new TCPDF('L', PDF_UNIT, 'A4', true, 'UTF-8', false); // 'L' para Landscape
            $pdf->SetCreator(PDF_CREATOR);
            $pdf->SetAuthor(htmlspecialchars($nombreUsuario)); 
            $pdf->SetTitle('Reporte de Usuarios - ' . htmlspecialchars($logoEmpresaText));
            $pdf->SetSubject('Reporte de Usuarios del Sistema');

            $logoPathForPdf = realpath($logoEmpresaSmall);
            if (!$logoPathForPdf || !file_exists($logoPathForPdf)) {
                $logoPathForPdf = '';
                error_log("PHP_WARNING (usuarios.php PDF): Logo no encontrado en ruta: " . $logoEmpresaSmall);
            }
            
            $headerString = "Generado por: " . htmlspecialchars($nombreUsuario) . " (ID Empleado Sesión: " . htmlspecialchars($idEmpleadoEnSesion) . ")\nFecha: " . date('d/m/Y H:i:s');
            if (!empty($terminoBusqueda)) {
                $headerString .= "\nFiltro de búsqueda: '" . htmlspecialchars($terminoBusqueda) . "'";
            }

            $pdf->SetHeaderData(
                $logoPathForPdf ? basename($logoPathForPdf) : '', 
                10, 
                'Reporte de Usuarios - ' . htmlspecialchars($logoEmpresaText), 
                $headerString, 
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
            $pdf->Cell(0, 10, 'Listado de Usuarios del Sistema', 0, 1, 'C');
            $pdf->Ln(4);
            $pdf->SetFont('helvetica', '', 7); 

            $html = '<table border="1" cellpadding="3" cellspacing="0" nobr="true">';
            $html .= '<tr style="background-color:#E0E0E0; font-weight:bold;">
                        <th width="5%" align="center">ID</th>
                        <th width="20%">Nombre de Usuario</th>
                        <th width="30%">Empleado Asociado</th>
                        <th width="10%" align="center">ID Emp.</th>
                        <th width="15%">Rol</th>
                        <th width="20%" align="center">Fecha Creación</th>
                      </tr>';

            if (count($datos_para_exportar) > 0) {
                foreach ($datos_para_exportar as $usr_export) {
                    $html .= '<tr>';
                    $html .= '<td align="center">' . htmlspecialchars($usr_export['idUsuario']) . '</td>';
                    $html .= '<td>' . htmlspecialchars($usr_export['NombreUsuario']) . '</td>';
                    $html .= '<td>' . htmlspecialchars($usr_export['NombreCompletoEmpleado']) . '</td>';
                    $html .= '<td align="center">' . htmlspecialchars($usr_export['idEmpleado']) . '</td>';
                    $html .= '<td>' . htmlspecialchars($usr_export['Rol']) . '</td>';
                    $html .= '<td align="center">' . htmlspecialchars(date("d/m/Y H:i", strtotime($usr_export['FechaCreacion']))) . '</td>';
                    $html .= '</tr>';
                }
            } else {
                $html .= '<tr><td colspan="6" align="center">No hay usuarios para mostrar' . (!empty($terminoBusqueda) ? " con el filtro '".htmlspecialchars($terminoBusqueda)."'": "") . '.</td></tr>';
            }
            $html .= '</table>';

            $pdf->writeHTML($html, true, false, true, false, '');

            if (ob_get_length()) ob_end_clean(); 
            $pdf->Output('usuarios_'.date('Y-m-d_His').'.pdf', 'D');
            exit;

        } else {
            $_SESSION['mensaje_error'] = "Error: No se encontró la biblioteca TCPDF. Verifique la ruta: " . htmlspecialchars($tcpdfPath);
            error_log("PHP_CRITICAL (usuarios.php PDF): Biblioteca TCPDF no encontrada en " . $tcpdfPath);
            header('Location: usuarios.php' . (!empty($terminoBusqueda) ? '?buscar='.urlencode($terminoBusqueda) : ''));
            exit;
        }
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($conn) && $conn && empty($mensaje_error_db)) {
    $accion = $_POST['accion'] ?? '';
    $terminoBusquedaActualAlPost = $terminoBusqueda; 
    $nombreSPParaLog = 'No determinado'; 
    $fileDestination = null; 

    try {
        $conn->beginTransaction();
        error_log("PHP_DEBUG (usuarios.php): Transacción iniciada para acción: " . $accion);

        if ($accion === 'guardar_usuario') {
            $idUsuario = !empty($_POST['idUsuarioModal']) ? (int)$_POST['idUsuarioModal'] : null;
            $idEmpleadoForm = $_POST['idEmpleado'] ?? null; 
            $nombreDeUsuario = trim($_POST['nombreDeUsuario'] ?? '');
            $password = $_POST['password'] ?? ''; 
            $confirmPassword = $_POST['confirmPassword'] ?? '';
            $rol = $_POST['rol'] ?? null;
            $imagenPerfilActualEnForm = $_POST['imagenPerfilActualHidden'] ?? null; 

            $errores_validacion = [];

            if (!$idUsuario) { 
                if (empty($idEmpleadoForm) || !is_numeric($idEmpleadoForm) || (int)$idEmpleadoForm <= 0) {
                    $errores_validacion[] = "Debe seleccionar un empleado válido para un nuevo usuario.";
                }
            }
            if (empty($nombreDeUsuario)) {
                $errores_validacion[] = "El nombre de usuario es obligatorio.";
            } elseif (strlen($nombreDeUsuario) < 4) {
                $errores_validacion[] = "El nombre de usuario debe tener al menos 4 caracteres.";
            }

            if (!$idUsuario && empty($password)) { 
                $errores_validacion[] = "La contraseña es obligatoria para nuevos usuarios.";
            }
            if (!empty($password)) { 
                if (strlen($password) < 6) {
                    $errores_validacion[] = "La contraseña debe tener al menos 6 caracteres.";
                }
                if ($password !== $confirmPassword) {
                    $errores_validacion[] = "Las contraseñas no coinciden.";
                }
            }
            $rolesValidos = ['Administrador', 'Cajero']; 
            if (empty($rol) || !in_array($rol, $rolesValidos)) {
                $errores_validacion[] = "Debe seleccionar un rol válido.";
            }

            $rutaImagenParaBD = $imagenPerfilActualEnForm; 

            if (isset($_FILES['imagenPerfilModal']) && $_FILES['imagenPerfilModal']['error'] == UPLOAD_ERR_OK) {
                $file = $_FILES['imagenPerfilModal'];
                $fileNameOriginal = $file['name'];
                $fileTmpName = $file['tmp_name'];
                $fileSize = $file['size'];
                
                $fileExt = strtolower(pathinfo($fileNameOriginal, PATHINFO_EXTENSION));
                $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];

                if (in_array($fileExt, $allowedExtensions)) {
                    if ($fileSize < 5 * 1024 * 1024) { 
                        $newFileNameBase = "usuario_" . ($idUsuario ?: ($idEmpleadoForm ?: time())) . "_" . uniqid('', true);
                        $fileDestination = RUTA_BASE_IMAGENES_USUARIO . $newFileNameBase . "." . $fileExt;

                        if (move_uploaded_file($fileTmpName, $fileDestination)) {
                            if ($imagenPerfilActualEnForm && $imagenPerfilActualEnForm !== IMAGEN_PERFIL_DEFAULT && file_exists($imagenPerfilActualEnForm)) {
                                if ($imagenPerfilActualEnForm !== $fileDestination) { 
                                    unlink($imagenPerfilActualEnForm);
                                    error_log("PHP_DEBUG (usuarios.php): Imagen antigua '$imagenPerfilActualEnForm' eliminada al subir nueva '$fileDestination'.");
                                }
                            }
                            $rutaImagenParaBD = $fileDestination; 
                        } else { $errores_validacion[] = "Hubo un error al mover la imagen subida."; }
                    } else { $errores_validacion[] = "La imagen es demasiado grande (máximo 5MB)."; }
                } else { $errores_validacion[] = "Tipo de archivo no permitido (solo JPG, JPEG, PNG, GIF)."; }
            } elseif (isset($_FILES['imagenPerfilModal']) && $_FILES['imagenPerfilModal']['error'] != UPLOAD_ERR_NO_FILE) {
                $errores_validacion[] = "Hubo un error al subir la imagen (Código: " . $_FILES['imagenPerfilModal']['error'] . ").";
            } else { 
                if ($idUsuario && isset($_POST['imagenPerfilActualHidden']) && $_POST['imagenPerfilActualHidden'] === '' && $imagenPerfilActualEnForm !== '') {
                    if ($imagenPerfilActualEnForm && $imagenPerfilActualEnForm !== IMAGEN_PERFIL_DEFAULT && file_exists($imagenPerfilActualEnForm)) {
                        unlink($imagenPerfilActualEnForm);
                        error_log("PHP_DEBUG (usuarios.php): Imagen antigua '$imagenPerfilActualEnForm' eliminada porque el usuario la quitó (sin subir nueva).");
                    }
                    $rutaImagenParaBD = null; 
                }
            }
            
            if (!empty($errores_validacion)) {
                $_SESSION['mensaje_error'] = implode("<br>", $errores_validacion);
                $_SESSION['form_data_error'] = $_POST; 
                if ($fileDestination && file_exists($fileDestination) && $rutaImagenParaBD === $fileDestination) {
                    if ($imagenPerfilActualEnForm !== $fileDestination) { unlink($fileDestination); }
                }
                if ($conn->inTransaction()) $conn->rollBack(); 
                header('Location: usuarios.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
                exit();
            }

            $passwordParaSP = null;
            if (!empty($password)) {
                $passwordParaSP = $password; 
                error_log("PHP_WARNING (usuarios.php): La contraseña se está guardando/pasando sin hashear (o hasheada en SP). Verificar seguridad.");
            }

            $idEmpleadoParaSP = null;

            if ($idUsuario) { 
                $nombreSPParaLog = "sp_actualizarUsuario";
                $stmtEmpActual = $conn->prepare("SELECT idEmpleado FROM Usuarios WHERE idUsuario = :idUsuario");
                $stmtEmpActual->bindParam(':idUsuario', $idUsuario, PDO::PARAM_INT);
                $stmtEmpActual->execute();
                $idEmpleadoObtenido = $stmtEmpActual->fetchColumn();
                if ($idEmpleadoObtenido === false) { 
                    error_log("PHP_CRITICAL (usuarios.php): No se pudo obtener idEmpleado para idUsuario (actualización): " . $idUsuario);
                    throw new Exception("Error crítico: No se pudo encontrar el empleado asociado al usuario que se intenta actualizar.");
                }
                $idEmpleadoParaSP = (int)$idEmpleadoObtenido; 

                $stmt = $conn->prepare("EXEC sp_actualizarUsuario @idUsuario = :idUsuario, @idEmpleado = :idEmpleado, @Usuario = :nombreDeUsuario, @Password = :password, @Rol = :rol, @ImagenPerfil = :imagenPerfil");
                $stmt->bindParam(':idUsuario', $idUsuario, PDO::PARAM_INT);
                $stmt->bindParam(':password', $passwordParaSP, ($passwordParaSP === null) ? PDO::PARAM_NULL : PDO::PARAM_STR); 
            } else { 
                $nombreSPParaLog = "sp_insertarUsuario";
                $idEmpleadoParaSP = (int)$idEmpleadoForm; 

                $stmtCheckUser = $conn->prepare("SELECT idUsuario FROM Usuarios WHERE Usuario = :nombreDeUsuario");
                $stmtCheckUser->bindParam(':nombreDeUsuario', $nombreDeUsuario, PDO::PARAM_STR);
                $stmtCheckUser->execute();

                $stmtCheckEmp = $conn->prepare("SELECT idUsuario FROM Usuarios WHERE idEmpleado = :idEmpleado");
                $stmtCheckEmp->bindParam(':idEmpleado', $idEmpleadoParaSP, PDO::PARAM_INT);
                $stmtCheckEmp->execute();

                
                if ($passwordParaSP === null) { 
                    error_log("PHP_CRITICAL (usuarios.php): passwordParaSP es NULL para una nueva inserción, a pesar de las validaciones.");
                    throw new Exception("La contraseña es obligatoria y no puede ser nula para un nuevo usuario. Error de lógica interna.");
                }
                $stmt = $conn->prepare("EXEC sp_insertarUsuario @idEmpleado = :idEmpleado, @Usuario = :nombreDeUsuario, @Password = :password, @Rol = :rol, @ImagenPerfil = :imagenPerfil");
                $stmt->bindParam(':password', $passwordParaSP, PDO::PARAM_STR); 
            }

            if ($idEmpleadoParaSP === null || $idEmpleadoParaSP <=0) { 
                error_log("PHP_CRITICAL (usuarios.php): idEmpleadoParaSP es inválido antes de llamar a SP. Valor: " . var_export($idEmpleadoParaSP, true));
                throw new Exception("El ID de empleado es inválido o no se pudo determinar.");
            }
            $stmt->bindParam(':idEmpleado', $idEmpleadoParaSP, PDO::PARAM_INT);
            $stmt->bindParam(':nombreDeUsuario', $nombreDeUsuario, PDO::PARAM_STR);
            $stmt->bindParam(':rol', $rol, PDO::PARAM_STR);
            $stmt->bindParam(':imagenPerfil', $rutaImagenParaBD, ($rutaImagenParaBD === null) ? PDO::PARAM_NULL : PDO::PARAM_STR);

            error_log("--- DEBUG SP EXECUTION ---");
            error_log("SP Nombre: " . $nombreSPParaLog);
            if ($idUsuario) error_log("idUsuario (para @idUsuario): " . $idUsuario);
            error_log("idEmpleadoParaSP (para @idEmpleado): " . var_export($idEmpleadoParaSP, true));
            error_log("nombreDeUsuario (para @Usuario): " . var_export($nombreDeUsuario, true));
            error_log("passwordParaSP (para @Password): " . var_export($passwordParaSP, true) . (empty($passwordParaSP) && $idUsuario ? " (No se cambia)" : ""));
            error_log("rol (para @Rol): " . var_export($rol, true));
            error_log("rutaImagenParaBD (para @ImagenPerfil): " . var_export($rutaImagenParaBD, true));
            error_log("--- FIN DEBUG SP EXECUTION ---");
            
            $stmt->execute();

            $usuarioAfectadoId = $idUsuario;
            if (!$idUsuario && $nombreSPParaLog === "sp_insertarUsuario") { 
                $stmtLastId = $conn->prepare("SELECT idUsuario FROM Usuarios WHERE Usuario = :nombreDeUsuario AND idEmpleado = :idEmpleado");
                $stmtLastId->bindParam(':nombreDeUsuario', $nombreDeUsuario, PDO::PARAM_STR);
                $stmtLastId->bindParam(':idEmpleado', $idEmpleadoParaSP, PDO::PARAM_INT);
                $stmtLastId->execute();
                $usuarioAfectadoId = $stmtLastId->fetchColumn();
            }

            if ($usuarioAfectadoId && $usuarioAfectadoId == $idUsuarioSistemaEnSesion) {
                $_SESSION['ruta_imagen_usuario'] = $rutaImagenParaBD ?: IMAGEN_PERFIL_DEFAULT; 
                error_log("PHP_DEBUG (usuarios.php): Imagen de perfil en sesión actualizada para usuario ID: " . $usuarioAfectadoId);
            }
            $_SESSION['mensaje_exito'] = $idUsuario ? "Usuario actualizado correctamente." : "Usuario agregado correctamente.";

        } elseif ($accion === 'eliminar_usuario') {
            $idUsuarioEliminar = $_POST['idUsuarioEliminar'] ?? null;
            if (!empty($idUsuarioEliminar) && is_numeric($idUsuarioEliminar)) {
                $idUsuarioEliminar = (int)$idUsuarioEliminar;
                $nombreSPParaLog = "sp_borrarUsuario";

                $stmtImg = $conn->prepare("SELECT ImagenPerfil FROM Usuarios WHERE idUsuario = :idUsuario");
                $stmtImg->bindParam(':idUsuario', $idUsuarioEliminar, PDO::PARAM_INT);
                $stmtImg->execute();
                $imagenAEliminarServidor = $stmtImg->fetchColumn();

                $stmt = $conn->prepare("EXEC sp_borrarUsuario @idUsuario = :idUsuario");
                $stmt->bindParam(':idUsuario', $idUsuarioEliminar, PDO::PARAM_INT);
                $stmt->execute();

                if ($imagenAEliminarServidor && $imagenAEliminarServidor !== IMAGEN_PERFIL_DEFAULT && file_exists($imagenAEliminarServidor)) {
                    unlink($imagenAEliminarServidor);
                    error_log("PHP_DEBUG (usuarios.php): Imagen '$imagenAEliminarServidor' eliminada del servidor para usuario ID: " . $idUsuarioEliminar);
                }
                $conn->commit(); 
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Usuario eliminado correctamente.']);
                exit();
            } else {
                if ($conn->inTransaction()) $conn->rollBack();
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'ID de usuario no válido o no proporcionado.']);
                exit();
            }
        }

        if ($accion !== 'eliminar_usuario') {
            $conn->commit();
        }
        if ($accion !== 'eliminar_usuario' && !headers_sent()) {
             header('Location: usuarios.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
             exit();
        }

    } catch (PDOException $e) {
        if ($conn->inTransaction()) $conn->rollBack();
        if ($accion === 'guardar_usuario' && $fileDestination && file_exists($fileDestination) && (!isset($imagenPerfilActualEnForm) || $imagenPerfilActualEnForm !== $fileDestination)) {
            unlink($fileDestination);
            error_log("PHP_DEBUG (usuarios.php): Imagen subida '$fileDestination' eliminada debido a error en transacción PDO.");
        }
        $sqlErrorCode = $e->errorInfo[1] ?? null; 
        $sqlErrorMessage = $e->errorInfo[2] ?? $e->getMessage(); 
        error_log("PHP_FATAL (usuarios.php): PDOException en acción '$accion'. SP: '$nombreSPParaLog'. Mensaje: " . $e->getMessage() . " | SQLSTATE: " . $e->getCode() . " | Driver Code: " . $sqlErrorCode . " | Driver Message: " . $sqlErrorMessage);
        
        $userMessage = "Error al procesar la solicitud de usuario. ";
        if ($sqlErrorCode == 2627 || $sqlErrorCode == 2601) { 
            if (stripos($e->getMessage(), 'Usuario') !== false || stripos($sqlErrorMessage, 'UQ_Usuarios_Usuario') !== false ) { $userMessage = "Error: El nombre de usuario '".htmlspecialchars($nombreDeUsuario ?? '')."' ya existe."; }
            elseif (stripos($e->getMessage(), 'Empleado') !== false || stripos($sqlErrorMessage, 'UQ_Usuarios_idEmpleado') !== false) { $userMessage = "Error: El empleado seleccionado ya tiene una cuenta de usuario asignada.";} 
            else { $userMessage = "Error: Conflicto de datos duplicados (Cod: DB-" . $sqlErrorCode . ")."; }
        } elseif ($sqlErrorCode == 547) { 
            $userMessage = "Error de referencia o validación: No se pudo completar la operación (Cod: DB-547).";
        } elseif ($sqlErrorCode == 515) { 
            $userMessage = "Error: Un campo obligatorio está vacío o es nulo (Cod: DB-515). Verifique la contraseña si es un nuevo usuario, o los datos del empleado.";
        } elseif ($sqlErrorCode == 2812) { 
            $userMessage = "Error: El procedimiento almacenado '$nombreSPParaLog' no fue encontrado (Cod: DB-2812). Contacte al administrador.";
        }
        else { 
            $userMessage .= "Consulte al administrador (Cod: DB-" . ($sqlErrorCode ?: 'desconocido') . "). Detalle: " . htmlspecialchars($sqlErrorMessage);
        }

        if ($accion === 'eliminar_usuario' && !headers_sent()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $userMessage]);
            exit();
        } else {
            $_SESSION['mensaje_error'] = $userMessage;
            $_SESSION['form_data_error'] = $_POST;
            if (!headers_sent()) {
                header('Location: usuarios.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
                exit();
            }
        }
    } catch (Exception $e) { 
        if ($conn->inTransaction()) $conn->rollBack();
        error_log("PHP_FATAL (usuarios.php): Exception en acción '$accion'. Mensaje: " . $e->getMessage());
        $_SESSION['mensaje_error'] = "Error general: " . htmlspecialchars($e->getMessage());
        $_SESSION['form_data_error'] = $_POST;
        if ($accion === 'guardar_usuario' && $fileDestination && file_exists($fileDestination) && (!isset($imagenPerfilActualEnForm) || $imagenPerfilActualEnForm !== $fileDestination)) {
            unlink($fileDestination);
        }
        if (!headers_sent()) {
            header('Location: usuarios.php' . (!empty($terminoBusquedaActualAlPost) ? '?buscar='.urlencode($terminoBusquedaActualAlPost) : ''));
            exit();
        }
    }
}


if (isset($conn) && $conn && empty($mensaje_error_db)) {
    try {
        $sqlListaEmpNoUser = "SELECT e.idEmpleado, CONCAT(p.Nombres, ' ', p.Paterno, ' ', ISNULL(p.Materno, '')) AS NombreCompletoEmpleado
                                FROM Empleados e
                                JOIN Personas p ON e.idPersona = p.idPersona
                                WHERE e.Estado = 'Activo' AND e.idEmpleado NOT IN (SELECT DISTINCT idEmpleado FROM Usuarios WHERE idEmpleado IS NOT NULL)
                                ORDER BY NombreCompletoEmpleado ASC";
        $stmtListaEmpNoUser = $conn->query($sqlListaEmpNoUser);
        $listaEmpleadosNoUsuarios = $stmtListaEmpNoUser->fetchAll(PDO::FETCH_ASSOC);
        if ($listaEmpleadosNoUsuarios === false) $listaEmpleadosNoUsuarios = [];


        $stmtUsuarios = $conn->prepare($sqlUsuarios);
        $stmtUsuarios->execute($paramsUsuarios);
        $usuarios = $stmtUsuarios->fetchAll(PDO::FETCH_ASSOC);
        if ($usuarios === false) $usuarios = [];

    } catch (PDOException $e) {
        $mensaje_error_db = "Error al obtener datos para la página de usuarios: " . htmlspecialchars($e->getMessage());
        error_log("DB_FETCH_ERROR (usuarios.php): " . $e->getMessage() . " | SQL: " . ($sqlUsuarios ?? $sqlListaEmpNoUser ?? "No disponible") . " | Params: " . json_encode($paramsUsuarios ?? []));
        $usuarios = []; 
        $listaEmpleadosNoUsuarios = [];
    }
}

include_once 'layout_header.php';
?>


    <div class="content">
        <div class="container-fluid">
            <?php if (!empty($mensaje_exito)): ?>
                <div class="alert alert-success alert-dismissible fade show alert-fixed" role="alert">
                    <?php echo $mensaje_exito; ?>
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
                <div class="alert alert-danger" role="alert">
                    <?php echo htmlspecialchars($mensaje_error_db); ?>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Listado de Usuarios del Sistema</h3>
                    <div class="card-tools d-flex align-items-center">
                        <form method="GET" action="usuarios.php" class="input-group input-group-sm me-3" style="width: 250px;">
                            <input type="text" name="buscar" class="form-control float-right" placeholder="Buscar usuario..." value="<?php echo htmlspecialchars($terminoBusqueda); ?>">
                            <div class="input-group-append">
                                <button type="submit" class="btn btn-default"><i class="bi bi-search"></i></button>
                            </div>
                        </form>
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-success dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-file-earmark-arrow-down"></i> Exportar
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="usuarios.php?export=csv&buscar=<?php echo urlencode($terminoBusqueda); ?>"><i class="bi bi-filetype-csv"></i> CSV</a></li>
                                <li><a class="dropdown-item" href="usuarios.php?export=pdf&buscar=<?php echo urlencode($terminoBusqueda); ?>"><i class="bi bi-filetype-pdf"></i> PDF</a></li>
                            </ul>
                        </div>
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalUsuario" id="btnAbrirModalAgregarUsuario">
                            <i class="bi bi-person-plus-fill"></i> Agregar Usuario
                        </button>
                    </div>
                </div>
                <div class="card-body table-responsive p-0" style="max-height: 600px; overflow-y: auto;">
                    <table id="tablaUsuarios" class="table table-hover table-striped table-head-fixed text-nowrap">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 5%;">ID</th>
                                <th style="width: 5%;">Avatar</th>
                                <th style="width: 18%;">Nombre de Usuario</th>
                                <th style="width: 22%;">Empleado Asociado</th>
                                <th style="width: 10%;" class="text-center">ID Empleado</th>
                                <th style="width: 15%;">Rol</th>
                                <th style="width: 15%;" class="text-center">Fecha Creación</th>
                                <th class="text-center" style="width: 10%;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (isset($usuarios) && count($usuarios) > 0): ?>
                                <?php foreach ($usuarios as $usr): ?>
                                    <?php
                                        $rutaAvatarTabla = (!empty($usr['ImagenPerfil']) && file_exists($usr['ImagenPerfil']))
                                                          ? htmlspecialchars($usr['ImagenPerfil'])
                                                          : IMAGEN_PERFIL_DEFAULT;
                                    ?>
                                    <tr>
                                        <td class="text-center"><?php echo htmlspecialchars($usr['idUsuario']); ?></td>
                                        <td class="text-center">
                                            <img src="<?php echo $rutaAvatarTabla; ?>?t=<?php echo time(); ?>" alt="Avatar de <?php echo htmlspecialchars($usr['NombreUsuario']); ?>" class="img-circle img-sm elevation-2">
                                        </td>
                                        <td><?php echo htmlspecialchars($usr['NombreUsuario']); ?></td>
                                        <td><?php echo htmlspecialchars($usr['NombreCompletoEmpleado']); ?></td>
                                        <td class="text-center"><?php echo htmlspecialchars($usr['idEmpleado']); ?></td>
                                        <td><?php echo htmlspecialchars($usr['Rol']); ?></td>
                                        <td class="text-center"><?php echo htmlspecialchars(date("d/m/Y H:i", strtotime($usr['FechaCreacion']))); ?></td>
                                        <td class="text-center">
                                            <button class="btn btn-info btn-sm btnEditarUsuario"
                                                    title="Editar Usuario"
                                                    data-idusuario="<?php echo htmlspecialchars($usr['idUsuario']); ?>"
                                                    data-idempleado="<?php echo htmlspecialchars($usr['idEmpleado']); ?>"
                                                    data-nombreusuario="<?php echo htmlspecialchars($usr['NombreUsuario']); ?>"
                                                    data-rol="<?php echo htmlspecialchars($usr['Rol']); ?>"
                                                    data-nombrecompletoempleado="<?php echo htmlspecialchars($usr['NombreCompletoEmpleado']); ?>"
                                                    data-imagenperfil-db="<?php echo htmlspecialchars($usr['ImagenPerfil'] ?? ''); ?>"
                                                    data-bs-toggle="modal" data-bs-target="#modalUsuario">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <?php if ($idUsuarioSistemaEnSesion != $usr['idUsuario']): ?>
                                            <button class="btn btn-danger btn-sm btnEliminarUsuario"
                                                    title="Eliminar Usuario"
                                                    data-idusuario="<?php echo htmlspecialchars($usr['idUsuario']); ?>"
                                                    data-nombreusuario="<?php echo htmlspecialchars($usr['NombreUsuario']); ?>">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="8" class="text-center">No hay usuarios registrados<?php echo !empty($terminoBusqueda) ? " que coincidan con su búsqueda ('".htmlspecialchars($terminoBusqueda)."')" : ""; ?>.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalUsuario" tabindex="-1" aria-labelledby="modalUsuarioLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalUsuarioLabel">Agregar Usuario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="formUsuario" method="POST" action="usuarios.php<?php echo !empty($terminoBusqueda) ? '?buscar='.urlencode($terminoBusqueda) : ''; ?>" enctype="multipart/form-data">
                    <input type="hidden" name="idUsuarioModal" id="idUsuarioModal">
                    <input type="hidden" name="accion" value="guardar_usuario">
                    <input type="hidden" name="imagenPerfilActualHidden" id="imagenPerfilActualHidden">

                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="idEmpleadoModal" class="form-label">Empleado Asociado*</label>
                                <select class="form-select" id="idEmpleadoModal" name="idEmpleado" required>
                                    <option value="">Seleccionar empleado...</option>
                                    <?php if (isset($listaEmpleadosNoUsuarios)): ?>
                                        <?php foreach ($listaEmpleadosNoUsuarios as $empNoUser): ?>
                                            <option value="<?php echo htmlspecialchars($empNoUser['idEmpleado']); ?>"
                                                <?php echo (isset($form_data_error['idEmpleado']) && $form_data_error['idEmpleado'] == $empNoUser['idEmpleado']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($empNoUser['NombreCompletoEmpleado']); ?> (ID: <?php echo htmlspecialchars($empNoUser['idEmpleado']); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                                <small id="empleadoAsociadoInfo" class="form-text text-info" style="display:none;"></small>
                            </div>

                            <div class="mb-3">
                                <label for="nombreDeUsuarioModal" class="form-label">Nombre de Usuario*</label>
                                <input type="text" class="form-control" id="nombreDeUsuarioModal" name="nombreDeUsuario"
                                       value="<?php echo htmlspecialchars($form_data_error['nombreDeUsuario'] ?? ''); ?>" required minlength="4">
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="passwordModal" class="form-label">Contraseña <small id="passwordMinCharText">(Mín. 6 caracteres)</small></label>
                                    <input type="password" class="form-control" id="passwordModal" name="password" minlength="6">
                                    <small class="form-text text-muted" id="passwordHelpText">Dejar en blanco si no desea cambiar la contraseña al editar.</small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="confirmPasswordModal" class="form-label">Confirmar Contraseña</label>
                                    <input type="password" class="form-control" id="confirmPasswordModal" name="confirmPassword" minlength="6">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="rolModal" class="form-label">Rol*</label>
                                <select class="form-select" id="rolModal" name="rol" required>
                                    <option value="">Seleccionar rol...</option>
                                    <option value="Administrador" <?php echo (isset($form_data_error['rol']) && $form_data_error['rol'] == 'Administrador') ? 'selected' : ''; ?>>Administrador</option>
                                    <option value="Cajero" <?php echo (isset($form_data_error['rol']) && $form_data_error['rol'] == 'Cajero') ? 'selected' : ''; ?>>Cajero</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4 text-center">
                            <label for="imagenPerfilModal" class="form-label">Imagen de Perfil</label>
                            <img id="imagenPreview" src="<?php echo IMAGEN_PERFIL_DEFAULT; ?>" alt="Vista previa de imagen" class="img-thumbnail mb-2" style="width: 150px; height: 150px; object-fit: cover; cursor: pointer;" title="Clic para cambiar imagen">
                            <input type="file" class="form-control form-control-sm" id="imagenPerfilModal" name="imagenPerfilModal" accept="image/png, image/jpeg, image/gif" style="display:none;">
                            <button type="button" id="btnSeleccionarImagen" class="btn btn-sm btn-outline-secondary mb-1"><i class="bi bi-upload"></i> Seleccionar...</button>
                            <button type="button" id="btnEliminarImagenActual" class="btn btn-sm btn-outline-danger mb-1" style="display:none;"><i class="bi bi-trash"></i> Quitar Imagen</button>
                            <small class="form-text text-muted d-block">Opcional. Máx 5MB.</small>
                        </div>
                    </div>

                    <div id="errorValidacionUsuarioModal" class="text-danger mt-2 mb-3" style="min-height: 1.2em; font-weight: bold;">
                        <?php if (!empty($mensaje_error) && !empty($form_data_error)): ?>
                            <?php echo $mensaje_error; ?>
                        <?php endif; ?>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar Usuario</button>
                    </div>
                </form>
            </div>
        </div>
        <?php
include_once 'layout_footer.php'; 
?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const currentPathSidebar = <?php echo json_encode($currentPage); ?>;
    const navLinksSidebar = document.querySelectorAll('.sidebar-menu .nav-link');
    navLinksSidebar.forEach(link => {
        link.classList.remove('active');
        const parentNavItem = link.closest('.nav-item');
        if (parentNavItem) parentNavItem.classList.remove('menu-open');
        
        const linkHref = link.getAttribute('href');
        if (linkHref) {
            const linkPath = linkHref.split("/").pop().split("?")[0]; 
            if (linkPath === currentPathSidebar) {
                link.classList.add('active');
                let el = link;
                while(el) {
                    const parentTreeview = el.closest('.nav-item.has-treeview');
                    if (parentTreeview) {
                        parentTreeview.classList.add('menu-open');
                        const parentTreeviewLink = parentTreeview.querySelector(':scope > .nav-link');
                        if (parentTreeviewLink) parentTreeviewLink.classList.add('active');
                        el = parentTreeview; 
                    } else {
                        el = null; 
                    }
                }
            }
        }
    });


    const modalUsuarioEl = document.getElementById('modalUsuario');
    const modalUsuario = modalUsuarioEl ? new bootstrap.Modal(modalUsuarioEl) : null;
    const formUsuario = document.getElementById('formUsuario');
    const modalUsuarioLabel = document.getElementById('modalUsuarioLabel');
    const idUsuarioModalInput = document.getElementById('idUsuarioModal');
    const idEmpleadoModalSelect = document.getElementById('idEmpleadoModal');
    const nombreDeUsuarioModalInput = document.getElementById('nombreDeUsuarioModal');
    const passwordModalInput = document.getElementById('passwordModal');
    const confirmPasswordModalInput = document.getElementById('confirmPasswordModal');
    const rolModalSelect = document.getElementById('rolModal');
    const errorValidacionUsuarioModalDiv = document.getElementById('errorValidacionUsuarioModal');
    const empleadoAsociadoInfoSpan = document.getElementById('empleadoAsociadoInfo');
    const passwordHelpText = document.getElementById('passwordHelpText');
    const passwordMinCharText = document.getElementById('passwordMinCharText');

    const imagenPerfilModalInput = document.getElementById('imagenPerfilModal');
    const imagenPreview = document.getElementById('imagenPreview');
    const imagenPerfilActualHiddenInput = document.getElementById('imagenPerfilActualHidden');
    const btnEliminarImagenActual = document.getElementById('btnEliminarImagenActual');
    const btnSeleccionarImagen = document.getElementById('btnSeleccionarImagen');
    const IMAGEN_DEFAULT_PATH_JS = <?php echo json_encode(IMAGEN_PERFIL_DEFAULT); ?>;
    const listaEmpleadosNoUsuariosJS = <?php echo json_encode($listaEmpleadosNoUsuarios); ?>; 


    if (btnSeleccionarImagen && imagenPerfilModalInput) {
        btnSeleccionarImagen.addEventListener('click', () => imagenPerfilModalInput.click());
        if(imagenPreview) imagenPreview.addEventListener('click', () => imagenPerfilModalInput.click()); 
    }

    if (imagenPerfilModalInput && imagenPreview) {
        imagenPerfilModalInput.addEventListener('change', function(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    imagenPreview.src = e.target.result;
                    if (btnEliminarImagenActual) btnEliminarImagenActual.style.display = 'inline-block';
                }
                reader.readAsDataURL(file);
            } else { 
                const currentImageInHidden = imagenPerfilActualHiddenInput.value;
                imagenPreview.src = (currentImageInHidden && currentImageInHidden !== '') ? currentImageInHidden : IMAGEN_DEFAULT_PATH_JS;
                if (btnEliminarImagenActual) {
                    btnEliminarImagenActual.style.display = (currentImageInHidden && currentImageInHidden !== '' && currentImageInHidden !== IMAGEN_DEFAULT_PATH_JS) ? 'inline-block' : 'none';
                }
            }
        });
    }

    if (btnEliminarImagenActual) {
        btnEliminarImagenActual.addEventListener('click', function() {
            imagenPreview.src = IMAGEN_DEFAULT_PATH_JS;
            if(imagenPerfilModalInput) imagenPerfilModalInput.value = ''; 
            if(imagenPerfilActualHiddenInput) imagenPerfilActualHiddenInput.value = ''; 
            this.style.display = 'none';
        });
    }

    function repopulateEmpleadosSelect(selectElement, empleadosList, selectedValue = null) {
        selectElement.innerHTML = '<option value="">Seleccionar empleado...</option>'; 
        empleadosList.forEach(emp => {
            const option = document.createElement('option');
            option.value = emp.idEmpleado;
            option.textContent = `${emp.NombreCompletoEmpleado} (ID: ${emp.idEmpleado})`;
            if (selectedValue && emp.idEmpleado == selectedValue) { 
                option.selected = true;
            }
            selectElement.appendChild(option);
        });
    }


    function resetModalForm() {
        if(formUsuario) formUsuario.reset();
        if(idUsuarioModalInput) idUsuarioModalInput.value = '';
        
        if(idEmpleadoModalSelect) {
            repopulateEmpleadosSelect(idEmpleadoModalSelect, listaEmpleadosNoUsuariosJS);
            idEmpleadoModalSelect.disabled = false;
            idEmpleadoModalSelect.value = ""; 
        }

        if(empleadoAsociadoInfoSpan) empleadoAsociadoInfoSpan.style.display = 'none';
        if(passwordModalInput) passwordModalInput.required = true; 
        if(confirmPasswordModalInput) confirmPasswordModalInput.required = true; 
        if(passwordHelpText) passwordHelpText.textContent = 'Contraseña requerida para nuevos usuarios.';
        if(passwordMinCharText) passwordMinCharText.textContent = '(Mín. 6 caracteres)';
        if(errorValidacionUsuarioModalDiv) errorValidacionUsuarioModalDiv.innerHTML = '';
        document.querySelectorAll('#formUsuario .is-invalid').forEach(el => el.classList.remove('is-invalid'));

        if (imagenPreview) imagenPreview.src = IMAGEN_DEFAULT_PATH_JS;
        if (imagenPerfilModalInput) imagenPerfilModalInput.value = '';
        if (imagenPerfilActualHiddenInput) imagenPerfilActualHiddenInput.value = '';
        if (btnEliminarImagenActual) btnEliminarImagenActual.style.display = 'none';

        const actionBase = 'usuarios.php';
        const currentSearch = new URLSearchParams(window.location.search).get('buscar');
        formUsuario.action = currentSearch ? `${actionBase}?buscar=${encodeURIComponent(currentSearch)}` : actionBase;
    }

    const btnAbrirModalAgregar = document.getElementById('btnAbrirModalAgregarUsuario');
    if(btnAbrirModalAgregar) {
        btnAbrirModalAgregar.addEventListener('click', function() {
            if(modalUsuarioLabel) modalUsuarioLabel.textContent = 'Agregar Usuario';
            resetModalForm();
        });
    }

    document.querySelectorAll('.btnEditarUsuario').forEach(button => {
        button.addEventListener('click', function() {
            resetModalForm(); 
            if(modalUsuarioLabel) modalUsuarioLabel.textContent = 'Editar Usuario';

            const idUsuario = this.dataset.idusuario;
            const nombreUsuario = this.dataset.nombreusuario;
            const rol = this.dataset.rol;
            const idEmpleado = this.dataset.idempleado;
            const nombreCompletoEmpleado = this.dataset.nombrecompletoempleado;
            const imagenPerfilDb = this.dataset.imagenperfilDb;

            if(idUsuarioModalInput) idUsuarioModalInput.value = idUsuario;
            if(nombreDeUsuarioModalInput) nombreDeUsuarioModalInput.value = nombreUsuario;
            if(rolModalSelect) rolModalSelect.value = rol;

            if(idEmpleadoModalSelect) {
                idEmpleadoModalSelect.innerHTML = '';
                const option = document.createElement('option');
                option.value = idEmpleado;
                option.textContent = nombreCompletoEmpleado + " (ID: " + idEmpleado + ")";
                option.selected = true;
                idEmpleadoModalSelect.appendChild(option);
                idEmpleadoModalSelect.disabled = true; 
            }
            if(empleadoAsociadoInfoSpan) {
                empleadoAsociadoInfoSpan.textContent = 'Empleado asociado: ' + nombreCompletoEmpleado + ' (ID: ' + idEmpleado + ') - No se puede cambiar.';
                empleadoAsociadoInfoSpan.style.display = 'block';
            }

            if(passwordModalInput) passwordModalInput.required = false;
            if(confirmPasswordModalInput) confirmPasswordModalInput.required = false; 
            if(passwordHelpText) passwordHelpText.textContent = 'Dejar en blanco si no desea cambiar la contraseña.';
            if(passwordMinCharText) passwordMinCharText.textContent = '';

            const currentImageSrc = (imagenPerfilDb && imagenPerfilDb !== '') ? imagenPerfilDb + '?t=' + new Date().getTime() : IMAGEN_DEFAULT_PATH_JS;
            if (imagenPreview) imagenPreview.src = currentImageSrc;
            if (imagenPerfilActualHiddenInput) imagenPerfilActualHiddenInput.value = imagenPerfilDb || ''; 

            if (btnEliminarImagenActual) { 
                btnEliminarImagenActual.style.display = (imagenPerfilDb && imagenPerfilDb !== '' && imagenPerfilDb !== IMAGEN_DEFAULT_PATH_JS) ? 'inline-block' : 'none';
            }
        });
    });

    <?php if (!empty($form_data_error) && !empty($mensaje_error)): ?>
    if(modalUsuario) { 
        const idUsrModalVal = <?php echo json_encode($form_data_error['idUsuarioModal'] ?? ''); ?>;
        const idEmpleadoError = <?php echo json_encode($form_data_error['idEmpleado'] ?? ''); ?>;
        const imagenActualError = <?php echo json_encode($form_data_error['imagenPerfilActualHidden'] ?? ''); ?>;

        if(idUsrModalVal) { 
            if(modalUsuarioLabel) modalUsuarioLabel.textContent = 'Editar Usuario (Corregir Errores)';
            if(idEmpleadoModalSelect && idEmpleadoError) {
                 if(empleadoAsociadoInfoSpan && idEmpleadoError) {
                    empleadoAsociadoInfoSpan.textContent = 'Empleado asociado (ID: ' + idEmpleadoError + ') - No se puede cambiar.';
                    empleadoAsociadoInfoSpan.style.display = 'block';
                 }
            }

            if(passwordModalInput) passwordModalInput.required = false;
            if(confirmPasswordModalInput) confirmPasswordModalInput.required = false;
            if(passwordHelpText) passwordHelpText.textContent = 'Dejar en blanco si no desea cambiar la contraseña.';
            if(passwordMinCharText) passwordMinCharText.textContent = '';

            if (imagenPreview) imagenPreview.src = (imagenActualError && imagenActualError !== '') ? imagenActualError : IMAGEN_DEFAULT_PATH_JS;
            if (imagenPerfilActualHiddenInput) imagenPerfilActualHiddenInput.value = imagenActualError || '';
            if (btnEliminarImagenActual) {
                btnEliminarImagenActual.style.display = (imagenActualError && imagenActualError !== '' && imagenActualError !== IMAGEN_DEFAULT_PATH_JS) ? 'inline-block' : 'none';
            }

        } else { 
            if(modalUsuarioLabel) modalUsuarioLabel.textContent = 'Agregar Usuario (Corregir Errores)';
            if(idEmpleadoModalSelect && idEmpleadoError) {
                repopulateEmpleadosSelect(idEmpleadoModalSelect, listaEmpleadosNoUsuariosJS, idEmpleadoError);
            }
            if(idEmpleadoModalSelect) idEmpleadoModalSelect.disabled = false;

            if(passwordModalInput) passwordModalInput.required = true;
            if(confirmPasswordModalInput) confirmPasswordModalInput.required = true;
            if(passwordHelpText) passwordHelpText.textContent = 'Contraseña requerida para nuevos usuarios.';
            if(passwordMinCharText) passwordMinCharText.textContent = '(Mín. 6 caracteres)';

            if(imagenPreview) imagenPreview.src = IMAGEN_DEFAULT_PATH_JS;
            if(imagenPerfilActualHiddenInput) imagenPerfilActualHiddenInput.value = '';
            if(btnEliminarImagenActual) btnEliminarImagenActual.style.display = 'none';
        }
        if (errorValidacionUsuarioModalDiv) errorValidacionUsuarioModalDiv.innerHTML = <?php echo json_encode($mensaje_error); ?>;
        modalUsuario.show();
    }
    <?php endif; ?>

    if (formUsuario) {
        formUsuario.addEventListener('submit', function(event) {
            let isValid = true;
            let errorMessages = [];
            if(errorValidacionUsuarioModalDiv) errorValidacionUsuarioModalDiv.innerHTML = ''; 
            document.querySelectorAll('#formUsuario .is-invalid').forEach(el => el.classList.remove('is-invalid'));

            const isEditing = !!(idUsuarioModalInput && idUsuarioModalInput.value);

            if (!isEditing && idEmpleadoModalSelect && !idEmpleadoModalSelect.value) {
                isValid = false; errorMessages.push('Debe seleccionar un empleado.');
                idEmpleadoModalSelect.classList.add('is-invalid');
            }
            if (!nombreDeUsuarioModalInput.value || nombreDeUsuarioModalInput.value.length < 4) {
                isValid = false; errorMessages.push('El nombre de usuario es obligatorio y debe tener al menos 4 caracteres.');
                nombreDeUsuarioModalInput.classList.add('is-invalid');
            }

            const passVal = passwordModalInput.value;
            const confirmPassVal = confirmPasswordModalInput.value;
            if (!isEditing) { 
                if (!passVal) {
                    isValid = false; errorMessages.push('La contraseña es obligatoria para nuevos usuarios.');
                    passwordModalInput.classList.add('is-invalid');
                } else if (passVal.length < 6) {
                    isValid = false; errorMessages.push('La contraseña debe tener al menos 6 caracteres.');
                    passwordModalInput.classList.add('is-invalid');
                }
                if (passVal && passVal !== confirmPassVal) { 
                     isValid = false; errorMessages.push('Las contraseñas no coinciden.');
                     confirmPasswordModalInput.classList.add('is-invalid');
                } else if (passVal && !confirmPassVal) { 
                     isValid = false; errorMessages.push('Debe confirmar la contraseña.');
                     confirmPasswordModalInput.classList.add('is-invalid');
                }
            } else { 
                if (passVal) { 
                    if (passVal.length < 6) {
                        isValid = false; errorMessages.push('La nueva contraseña debe tener al menos 6 caracteres.');
                        passwordModalInput.classList.add('is-invalid');
                    }
                    if (passVal !== confirmPassVal) {
                        isValid = false; errorMessages.push('Las contraseñas no coinciden.');
                        confirmPasswordModalInput.classList.add('is-invalid');
                    } else if (!confirmPassVal) {
                        isValid = false; errorMessages.push('Debe confirmar la nueva contraseña.');
                        confirmPasswordModalInput.classList.add('is-invalid');
                    }
                } else if (confirmPassVal && !passVal) { 
                     isValid = false; errorMessages.push('Ingrese la nueva contraseña en ambos campos o déjelos vacíos.');
                     passwordModalInput.classList.add('is-invalid'); confirmPasswordModalInput.classList.add('is-invalid');
                }
            }
             if (!rolModalSelect.value) {
                isValid = false; errorMessages.push('Debe seleccionar un rol.');
                rolModalSelect.classList.add('is-invalid');
            }

            if (imagenPerfilModalInput.files.length > 0) {
                const file = imagenPerfilModalInput.files[0];
                const allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
                const maxFileSize = 5 * 1024 * 1024; 
                if (!allowedTypes.includes(file.type)) {
                    isValid = false; errorMessages.push('Tipo de imagen no válido (solo JPG, PNG, GIF).');
                    imagenPerfilModalInput.classList.add('is-invalid');
                }
                if (file.size > maxFileSize) {
                    isValid = false; errorMessages.push('La imagen es demasiado grande (máx 5MB).');
                    imagenPerfilModalInput.classList.add('is-invalid');
                }
            }

            if (!isValid) {
                event.preventDefault(); 
                if(errorValidacionUsuarioModalDiv) errorValidacionUsuarioModalDiv.innerHTML = errorMessages.join('<br>');
            }
        });
    }

    document.querySelectorAll('.btnEliminarUsuario').forEach(button => {
        button.addEventListener('click', function() {
            const idUsuario = this.dataset.idusuario;
            const nombreUsuario = this.dataset.nombreusuario;

            Swal.fire({
                title: '¿Estás seguro?',
                html: `Se eliminará el usuario "<strong>${htmlspecialchars_js(nombreUsuario)}</strong>" (ID: ${idUsuario}) y su imagen de perfil asociada.<br>¡Esta acción no se puede revertir!`,
                icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6', confirmButtonText: 'Sí, ¡eliminar!', cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('accion', 'eliminar_usuario');
                    formData.append('idUsuarioEliminar', idUsuario);
                    const currentSearch = new URLSearchParams(window.location.search).get('buscar');
                    const fetchUrl = 'usuarios.php' + (currentSearch ? '?buscar=' + encodeURIComponent(currentSearch) : '');

                    fetch(fetchUrl, { method: 'POST', body: formData })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('¡Eliminado!', data.message, 'success').then(() => { 
                                window.location.href = fetchUrl; 
                            });
                        } else {
                            Swal.fire('Error', data.message || 'No se pudo eliminar el usuario.', 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error en fetch al eliminar:', error);
                        Swal.fire('Error de Red', 'Hubo un problema con la solicitud de eliminación.', 'error');
                    });
                }
            });
        });
    });

    function htmlspecialchars_js(str) {
        if (typeof str !== 'string') return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return str.replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    const autoDismissAlerts = document.querySelectorAll('.alert-fixed.alert-dismissible');
    autoDismissAlerts.forEach(alert => {
        setTimeout(() => { 
            if (document.body.contains(alert)) {
                 bootstrap.Alert.getOrCreateInstance(alert).close();
            }
        }, alert.classList.contains('alert-danger') ? 10000 : 7000); 
    });
});
</script>
<style>
.img-circle.img-sm { width: 2.5rem; height: 2.5rem; object-fit: cover; border-radius: 50%;}
#imagenPreview { border: 1px solid #ddd; padding: 2px; background-color: #f8f9fa; }
#btnSeleccionarImagen, #btnEliminarImagenActual { width: calc(100% - 10px); margin: 5px; }
.alert-fixed {
    position: fixed;
    top: 70px; 
    right: 20px;
    z-index: 1050; 
    min-width: 300px;
    max-width: 90%;
}
</style>

</body>
</html>
