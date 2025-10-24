<?php
include_once '../config.php'; 
$usuario = trim($_POST['username'] ?? '');
$clave = trim($_POST['password'] ?? '');

header('Content-Type: application/json');

if (empty($usuario) || empty($clave)) {
    echo json_encode(['success' => false, 'message' => 'Usuario y contraseña son obligatorios.']);
    exit;
}

try {
    if (!isset($conn) || !$conn) {
        throw new PDOException("No hay conexión a la base de datos");
    }

    $sql = "SELECT idUsuario, idEmpleado, Usuario, Rol, ImagenPerfil FROM usuarios WHERE Usuario = ? AND CAST(Password AS VARCHAR(MAX)) = ?";
    $query = $conn->prepare($sql);

    $query->bindParam(1, $usuario, PDO::PARAM_STR);
    $query->bindParam(2, $clave, PDO::PARAM_STR); 

    $query->execute();
    $result = $query->fetch(PDO::FETCH_ASSOC);

    if ($result) {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['usuario'] = $result['Usuario']; 
        $_SESSION['rol'] = $result['Rol'];       
        $_SESSION['id_Empleado'] = $result['idEmpleado']; 
        $_SESSION['id_Usuario'] = $result['idUsuario'];
        $_SESSION['ruta_imagen_usuario'] = $result['ImagenPerfil'];

        
        header('Location: ../public/index.php'); 
    } else {
                session_start();
        $_SESSION['mensaje'] = "Error de autenticación. Usuario o contraseña incorrectos.";
        header('Location: ../public/pagina_login.php');
        }
} catch (PDOException $e) {
    error_log("Error de base de datos: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al procesar la solicitud. Por favor, intente más tarde.']);
} catch (Exception $e) {
    error_log("Error general: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error en el sistema. Contacte al administrador.']);
}