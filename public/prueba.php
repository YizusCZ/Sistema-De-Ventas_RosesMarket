<?php
session_start();
include_once '../config.php'; // Aquí config.php debe crear $conn como instancia PDO

// Verificación de sesión
$usuarioEnSesion = $_SESSION['usuario'] ?? null;
$idEmpleadoEnSesion = $_SESSION['id_Empleado'] ?? null;

$redirectToLogin = false;

if ($usuarioEnSesion === null) {
    error_log("PHP_AUTH_FAIL (empleados.php): \$_SESSION['usuario'] no está establecido.");
    $redirectToLogin = true;
} elseif ($idEmpleadoEnSesion === null) {
    error_log("PHP_AUTH_FAIL (empleados.php): \$_SESSION['id_Empleado'] no está establecido. Usuario en sesión: " . ($usuarioEnSesion ?? 'N/A'));
    $redirectToLogin = true;
} elseif (!is_numeric($idEmpleadoEnSesion) || (int)$idEmpleadoEnSesion <= 0) {
    error_log("PHP_AUTH_FAIL (empleados.php): \$_SESSION['id_Empleado'] no es un entero positivo válido. Usuario: " . ($usuarioEnSesion ?? 'N/A') . ", id_empleado_valor: " . var_export($idEmpleadoEnSesion, true));
    $redirectToLogin = true;
}

if ($redirectToLogin) {
    $_SESSION['mensaje_login_error'] = "Acceso denegado. Su sesión es inválida o ha expirado. Por favor, inicie sesión.";
    header('Location: pagina_login.php');
    exit();
}

// Poner el usuario actual en SESSION_CONTEXT para el trigger
$currentUserId = (int)$idEmpleadoEnSesion;

try {
    // Ejecutar sp_set_session_context con PDO
    $stmtSetContext = $conn->prepare("EXEC sp_set_session_context @key = N'CurrentUserID', @value = :userid");
    $stmtSetContext->bindValue(':userid', $currentUserId, PDO::PARAM_INT);
    $stmtSetContext->execute();
} catch (PDOException $e) {
    die("Error al establecer contexto de sesión: " . $e->getMessage());
}

// Manejo del formulario
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employeeId = intval($_POST['employee_id'] ?? 0);
    $newName = trim($_POST['name'] ?? '');

    if ($employeeId > 0 && $newName !== '') {
        try {
            $sqlUpdate = "UPDATE Employees SET Name = :name WHERE EmployeeID = :id";
            $stmtUpdate = $conn->prepare($sqlUpdate);
            $stmtUpdate->bindValue(':name', $newName, PDO::PARAM_STR);
            $stmtUpdate->bindValue(':id', $employeeId, PDO::PARAM_INT);
            $stmtUpdate->execute();
            $message = "Empleado actualizado correctamente.";
        } catch (PDOException $e) {
            $message = "Error al actualizar: " . $e->getMessage();
        }
    } else {
        $message = "Por favor, ingresa datos válidos.";
    }
}

// Obtener lista de empleados para mostrar en el formulario
try {
    $stmtSelect = $conn->query("SELECT EmployeeID, Name FROM Employees ORDER BY EmployeeID");
    $employees = $stmtSelect->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error al cargar empleados: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>Actualizar Empleado</title>
</head>
<body>
    <h1>Actualizar nombre de empleado</h1>

    <?php if ($message !== ''): ?>
        <p><strong><?= htmlspecialchars($message) ?></strong></p>
    <?php endif; ?>

    <form method="post">
        <label for="employee_id">Empleado:</label>
        <select id="employee_id" name="employee_id" required>
            <option value="">Selecciona un empleado</option>
            <?php foreach ($employees as $emp): ?>
                <option value="<?= $emp['EmployeeID'] ?>"><?= htmlspecialchars($emp['Name']) ?></option>
            <?php endforeach; ?>
        </select><br><br>

        <label for="name">Nuevo nombre:</label>
        <input type="text" id="name" name="name" required /><br><br>

        <button type="submit">Actualizar</button>
    </form>
</body>
</html>
