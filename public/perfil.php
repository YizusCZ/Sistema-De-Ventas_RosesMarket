<?php
session_start();
include_once '../config.php'; // Conexión a la BD ($conn) y otras configuraciones

// Verificar sesión de usuario
if (!isset($_SESSION['usuario']) || !isset($_SESSION['id_Empleado'])) {
    // Guardar un mensaje para mostrar después de la redirección (opcional)
    $_SESSION['mensaje_login_error'] = "Acceso denegado. Por favor, inicie sesión para ver su perfil.";
    header('Location: pagina_login.php'); // Ajusta a tu página de login
    exit();
}

// --- VARIABLES DE SESIÓN Y DATOS DEL USUARIO ---
$nombreUsuario = $_SESSION['usuario'] ? htmlspecialchars($_SESSION['usuario']) : 'N/A';
$idEmpleadoLogueado = $_SESSION['id_Empleado'] ? trim($_SESSION['id_Empleado']) : null;
$rolUsuario = $_SESSION['rol'] ? htmlspecialchars($_SESSION['rol']) : 'Rol no definido';
$ruta_imagen_usuario = $_SESSION['ruta_imagen_usuario'] ?? null;

// Variables para detalles adicionales (pueden venir de la BD)
$nombreCompleto = $nombreUsuario; // Por defecto, el nombre de usuario
$emailUsuario = 'No disponible';
$fechaRegistro = 'No disponible';
$estadoUsuario = 'Activo'; // Asumir activo o obtener de la BD

// Si tienes una tabla de Empleados/Personas para más detalles:
if ($idEmpleadoLogueado && isset($conn) && $conn) {
    try {
        // Ajusta esta consulta según tu esquema de base de datos
        // Esta es una consulta de EJEMPLO. Necesitas tener tablas 'Empleados' y 'Personas'
        // y que 'Empleados' tenga 'idPersona' y 'Personas' tenga 'Email', 'FechaAlta' (o similar).
        $stmt = $conn->prepare("
            SELECT 
            p.Nombres AS NombrePersona, 
            p.Paterno AS ApellidoPaterno, 
            p.Materno AS ApellidoMaterno, 
            p.Email, 
            e.FechaContratacion,
            u.* 
            FROM Personas p
            INNER JOIN Empleados e ON e.idPersona = p.idPersona
            INNER JOIN Usuarios u ON u.idEmpleado = e.idEmpleado
            WHERE e.idEmpleado = :idEmpleado
        ");


        $stmt->bindParam(':idEmpleado', $idEmpleadoLogueado, PDO::PARAM_INT);
        $stmt->execute();
        $userDetails = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($userDetails) {
            $nombreCompleto = htmlspecialchars(trim(($userDetails['NombrePersona'] ?? '') . ' ' . ($userDetails['ApellidoPaterno'] ?? '') . ' ' . ($userDetails['ApellidoMaterno'] ?? '')));
            if (empty(trim($nombreCompleto))) $nombreCompleto = $nombreUsuario; // Fallback si el nombre completo de la BD está vacío

            $emailUsuario = !empty($userDetails['Email']) ? htmlspecialchars($userDetails['Email']) : 'No proporcionado';
            
            if (!empty($userDetails['FechaContratacion'])) {
                $dateObj = date_create($userDetails['FechaContratacion']);
                if ($dateObj) {
                    if (class_exists('IntlDateFormatter')) {
                        $formatter = new IntlDateFormatter('es_ES', IntlDateFormatter::LONG, IntlDateFormatter::NONE);
                        $fechaRegistro = htmlspecialchars($formatter->format($dateObj));
                    } else {
                        setlocale(LC_TIME, 'es_ES.UTF-8', 'Spanish_Spain.1252');
                        $fechaRegistro = htmlspecialchars(strftime('%d de %B, %Y', date_timestamp_get($dateObj)));
                    }
                } else {
                    $fechaRegistro = htmlspecialchars($userDetails['FechaContratacion']); // Mostrar como está si falla el formato
                }
            } else {
                $fechaRegistro = 'No disponible';
            }
        }
    } catch (PDOException $e) {
        error_log("Error al obtener detalles del perfil: " . $e->getMessage());
    }
}

$imagenValida = false;
if (!empty($ruta_imagen_usuario)) {
    $rutaSistemaImagen = __DIR__ . '/../' . ltrim($ruta_imagen_usuario, '/'); // Ajusta según tu estructura
    if (strpos($ruta_imagen_usuario, '../') === 0) { 
         $rutaSistemaImagen = realpath(__DIR__ . '/' . $ruta_imagen_usuario);
    }


    if ($rutaSistemaImagen && file_exists($rutaSistemaImagen)) {
        $imagenValida = true;
        $urlImagenUsuario = htmlspecialchars($ruta_imagen_usuario);
    } else {
        $imagenValida = false;
    }
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil de <?php echo $nombreUsuario; ?> - Roses Market</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #f8d7da, #f5c2c7, #fce4ec, #e8f5e8);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            overflow: hidden; 
            position: relative;
        }

        .floating-bg {
            position: fixed;
            inset: 0;
            overflow: hidden;
            pointer-events: none;
            z-index: 1;
        }

        .floating-element {
            position: absolute;
            border-radius: 50%;
            opacity: 0.3; 
            filter: blur(2px); 
        }

        .floating-element:nth-child(1) { top: 10%; left: 10%; width: 80px; height: 80px; background: radial-gradient(circle, #f8bbd9, #fbb6ce); animation: float1 10s infinite ease-in-out; }
        .floating-element:nth-child(2) { top: 20%; right: 15%; width: 60px; height: 60px; background: radial-gradient(circle, #a7f3d0, #86efac); animation: float2 12s infinite ease-in-out; }
        .floating-element:nth-child(3) { bottom: 15%; left: 25%; width: 100px; height: 100px; background: radial-gradient(circle, #fbb6ce, #f8bbd9); animation: float3 14s infinite ease-in-out; }
        .floating-element:nth-child(4) { bottom: 30%; right: 10%; width: 70px; height: 70px; background: radial-gradient(circle, #f8bbd9, #fda4af); animation: float4 11s infinite ease-in-out; }
        .floating-element:nth-child(5) { top: 50%; left: 5%; width: 40px; height: 40px; background: radial-gradient(circle, #86efac, #a7f3d0); animation: float5 9s infinite ease-in-out; }
        .floating-element:nth-child(6) { top: 35%; right: 30%; width: 50px; height: 50px; background: radial-gradient(circle, #fda4af, #fbb6ce); animation: float6 13s infinite ease-in-out; }
        .floating-element:nth-child(7) { top: 70%; left: 60%; width: 35px; height: 35px; background: radial-gradient(circle, #a7f3d0, #86efac); animation: float7 8s infinite ease-in-out; }
        .floating-element:nth-child(8) { top: 15%; left: 50%; width: 45px; height: 45px; background: radial-gradient(circle, #f8bbd9, #fbb6ce); animation: float8 15s infinite ease-in-out; }


        @keyframes float1 { 0%, 100% { transform: translate(0, 0) rotate(0deg) scale(1); } 25% { transform: translate(80px, 40px) rotate(70deg) scale(1.1); } 50% { transform: translate(160px, 0) rotate(140deg) scale(0.9); } 75% { transform: translate(80px, -40px) rotate(210deg) scale(1.05); } }
        @keyframes float2 { 0%, 100% { transform: translate(0, 0) rotate(0deg) scale(1); } 33% { transform: translate(-70px, 70px) rotate(100deg) scale(0.95); } 66% { transform: translate(70px, 70px) rotate(200deg) scale(1.2); } }
        @keyframes float3 { 0%, 100% { transform: translate(0, 0) rotate(0deg) scale(1); } 25% { transform: translate(-60px, -30px) rotate(80deg) scale(0.75); } 50% { transform: translate(-120px, 0) rotate(160deg) scale(1.3); } 75% { transform: translate(-60px, 30px) rotate(240deg) scale(0.9); } }
        @keyframes float4 { 0%, 100% { transform: translate(0, 0) rotate(0deg) scale(1); } 33% { transform: translate(50px, -50px) rotate(110deg) scale(1.15); } 66% { transform: translate(-50px, -50px) rotate(220deg) scale(0.85); } }
        @keyframes float5 { 0%, 100% { transform: translate(0, 0) rotate(0deg) scale(1); } 20% { transform: translate(30px, 50px) rotate(60deg) scale(1.25); } 40% { transform: translate(60px, 0) rotate(120deg) scale(0.9); } 60% { transform: translate(30px, -50px) rotate(180deg) scale(1.3); } 80% { transform: translate(-30px, -50px) rotate(240deg) scale(0.7); } }
        @keyframes float6 { 0%, 100% { transform: translate(0, 0) rotate(0deg) scale(1); } 25% { transform: translate(-40px, 60px) rotate(90deg) scale(0.8); } 50% { transform: translate(-80px, 0) rotate(180deg) scale(1.2); } 75% { transform: translate(-40px, -60px) rotate(270deg) scale(1); } }
        @keyframes float7 { 0%, 100% { transform: translate(0, 0) rotate(0deg) scale(1); } 33% { transform: translate(60px, -40px) rotate(120deg) scale(1.1); } 66% { transform: translate(-60px, -40px) rotate(240deg) scale(0.9); } }
        @keyframes float8 { 0%, 100% { transform: translate(0, 0) rotate(0deg) scale(1); } 20% { transform: translate(-25px, -40px) rotate(72deg) scale(0.85); } 40% { transform: translate(-50px, 0) rotate(144deg) scale(1.35); } 60% { transform: translate(-25px, 40px) rotate(216deg) scale(1.05); } 80% { transform: translate(25px, 40px) rotate(288deg) scale(0.9); } }

        .back-button {
            position: fixed;
            top: 30px;
            left: 30px;
            z-index: 1001; 
            background: linear-gradient(45deg, #059669, #10b981);
            border: none;
            border-radius: 50px;
            padding: 15px 25px;
            color: white;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 8px 25px rgba(5, 150, 105, 0.3);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            overflow: hidden; 
        }

        .back-button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.6s;
            z-index: 1; 
        }
         .back-button > * { 
            position: relative;
            z-index: 2;
        }


        .back-button:hover::before {
            left: 100%;
        }

        .back-button:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 12px 35px rgba(5, 150, 105, 0.4);
            background: linear-gradient(45deg, #047857, #059669);
        }

        .back-button:active {
            transform: translateY(-1px) scale(1.02);
            box-shadow: 0 6px 20px rgba(5, 150, 105, 0.3);
        }

        .back-button .arrow {
            transition: transform 0.3s ease;
            display: flex;
            align-items: center;
        }

        .back-button:hover .arrow {
            transform: translateX(-5px);
            animation: arrowBounce 0.6s ease-in-out;
        }

        @keyframes arrowBounce {
            0%, 100% { transform: translateX(-5px); }
            50% { transform: translateX(-10px); }
        }

        .back-button .text {
            position: relative;
            overflow: hidden;
        }

        .back-button .text::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: rgba(255, 255, 255, 0.8);
            transition: width 0.3s ease;
        }

        .back-button:hover .text::after {
            width: 100%;
        }

        .back-button .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.6);
            transform: scale(0);
            animation: ripple 0.6s linear;
            pointer-events: none;
            z-index: 0; /* Detrás del texto e ícono */
        }

        @keyframes ripple {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }

        /* Marco neón animado */
        .neon-frame {
            position: relative;
            background: rgba(255, 255, 255, 0.1); /* Fondo semi-transparente para el contenido */
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px;
            max-width: 550px; /* Un poco más ancho para mejor visualización */
            width: 100%;
            z-index: 10; /* Sobre el fondo flotante, debajo del botón de regresar */
            overflow: hidden; /* Para que el ::before no se salga del borde redondeado */
            box-shadow: 0 10px 30px rgba(0,0,0,0.1); /* Sombra suave */
        }

        .neon-frame::before { /* Borde neón */
            content: '';
            position: absolute;
            top: -3px; left: -3px; right: -3px; bottom: -3px; /* Tamaño del borde */
            background: linear-gradient(45deg, 
                #e83e8c, #ff6b9b, #a855f7, #06b6d4, 
                #22c55e, #eab308, #f97316, #e83e8c);
            background-size: 400% 400%;
            border-radius: 22px; /* Un poco más grande que el radio del contenido */
            z-index: -1; /* Detrás del contenido pero visible */
            animation: neonGlow 4s ease-in-out infinite; /* Animación más suave */
        }

        .neon-frame::after { /* Capa interna para el contenido, sobre el borde neón */
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(255, 255, 255, 0.9); /* Fondo del contenido, ligeramente transparente */
            border-radius: 20px;
            z-index: -1; /* Detrás del contenido del perfil, pero sobre el ::before */
        }


        @keyframes neonGlow {
            0%, 100% { background-position: 0% 50%; box-shadow: 0 0 15px rgba(232, 62, 140, 0.4), 0 0 30px rgba(232, 62, 140, 0.2), 0 0 45px rgba(232, 62, 140, 0.1); }
            25% { background-position: 100% 50%; box-shadow: 0 0 15px rgba(168, 85, 247, 0.4), 0 0 30px rgba(168, 85, 247, 0.2), 0 0 45px rgba(168, 85, 247, 0.1); }
            50% { background-position: 100% 100%; box-shadow: 0 0 15px rgba(6, 182, 212, 0.4), 0 0 30px rgba(6, 182, 212, 0.2), 0 0 45px rgba(6, 182, 212, 0.1); }
            75% { background-position: 0% 100%; box-shadow: 0 0 15px rgba(34, 197, 94, 0.4), 0 0 30px rgba(34, 197, 94, 0.2), 0 0 45px rgba(34, 197, 94, 0.1); }
        }


        /* Contenido del perfil */
        .profile-content {
            position: relative;
            z-index: 2; /* Asegura que el contenido esté sobre el ::after del neon-frame */
            text-align: center;
        }

        .user-image-container {
            width: 150px;
            height: 150px;
            margin: 0 auto 30px;
            position: relative;
            border-radius: 50%;
            background: linear-gradient(45deg, #f8bbd9, #e83e8c);
            padding: 5px; /* Aumentar padding para un borde más grueso */
            animation: imageGlow 2.5s ease-in-out infinite alternate; /* Animación más suave */
            box-shadow: 0 0 15px rgba(0,0,0,0.2); /* Sombra para la imagen */
        }

        .user-image {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: #6b7280;
            position: relative;
            overflow: hidden;
            border: 3px solid white; 
        }

        .user-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%; 
        }

        @keyframes imageGlow {
            0% { box-shadow: 0 0 15px rgba(232, 62, 140, 0.4), 0 0 5px rgba(255,255,255,0.5) inset; transform: scale(1); }
            100% { box-shadow: 0 0 25px rgba(232, 62, 140, 0.7), 0 0 10px rgba(255,255,255,0.7) inset; transform: scale(1.03); }
        }


        .info-section {
            background: rgba(255, 255, 255, 0.85); 
            border-radius: 15px;
            padding: 25px;
            margin-top: 20px;
            backdrop-filter: blur(5px);
            border: 1px solid rgba(232, 62, 140, 0.3); 
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        .info-title {
            font-size: 1.6rem;
            font-weight: 700; 
            color: #d63384; 
            margin-bottom: 20px; 
            text-transform: uppercase;
            letter-spacing: 1.5px; 
            border-bottom: 2px solid rgba(214, 51, 132, 0.2);
            padding-bottom: 10px;
        }

        .info-content p { 
            font-size: 1rem;
            color: #4a5568; 
            line-height: 1.7; 
            text-align: left;
            margin-bottom: 10px; 
            padding: 5px 0;
        }
        .info-content p strong {
            color: #c72574; 
            margin-right: 8px;
        }


        .info-placeholder {
            color: #9ca3af;
            font-style: italic;
        }

        .sparkle-container { 
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            pointer-events: none; 
            overflow: hidden; 
            border-radius: 20px; 
        }
        .sparkle {
            position: absolute;
            width: 5px; height: 5px;
            background: #fff;
            border-radius: 50%;
            box-shadow: 0 0 5px #fff, 0 0 10px #fff, 0 0 15px #e83e8c; /* Efecto de brillo */
            animation: sparkleAnim 2s linear infinite;
            opacity: 0;
        }

        .sparkle:nth-child(1) { top: 15%; left: 10%; animation-delay: 0s; }
        .sparkle:nth-child(2) { top: 25%; right: 15%; animation-delay: 0.4s; }
        .sparkle:nth-child(3) { bottom: 20%; left: 20%; animation-delay: 0.8s; }
        .sparkle:nth-child(4) { bottom: 30%; right: 10%; animation-delay: 1.2s; }
        .sparkle:nth-child(5) { top: 50%; left: 50%; animation-delay: 1.6s; }


        @keyframes sparkleAnim {
            0% { opacity: 0; transform: scale(0.5) translateY(0); }
            25% { opacity: 1; transform: scale(1) translateY(-10px); }
            50% { opacity: 0.5; transform: scale(0.8) translateY(-20px); }
            75% { opacity: 1; transform: scale(1.2) translateY(-10px); }
            100% { opacity: 0; transform: scale(0.5) translateY(0); }
        }


        @media (max-width: 640px) {
            .back-button {
                top: 15px; 
                left: 15px;
                padding: 10px 18px;
                font-size: 14px;
            }
            .neon-frame {
                margin: 10px;
                padding: 25px 15px; 
            }
            .user-image-container {
                width: 100px; 
                height: 100px;
                margin-bottom: 20px;
            }
            .user-image {
                font-size: 2rem;
            }
            .info-title {
                font-size: 1.3rem;
            }
            .info-content p {
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <div class="floating-bg">
        <div class="floating-element"></div> <div class="floating-element"></div>
        <div class="floating-element"></div> <div class="floating-element"></div>
        <div class="floating-element"></div> <div class="floating-element"></div>
        <div class="floating-element"></div> <div class="floating-element"></div>
    </div>

    <button class="back-button" onclick="goBack(event)">
        <div class="arrow">
            <svg width="20" height="20" fill="currentColor" viewBox="0 0 24 24">
                <path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/>
            </svg>
        </div>
        <span class="text">Regresar</span>
    </button>

    <div class="neon-frame">
        <div class="sparkle-container"> <div class="sparkle"></div> <div class="sparkle"></div>
            <div class="sparkle"></div> <div class="sparkle"></div>
            <div class="sparkle"></div>
        </div>

        <div class="profile-content">
            <div class="user-image-container">
                <div class="user-image" id="userImage">
                    <?php if ($imagenValida): ?>
                        <img src="<?php echo $urlImagenUsuario; ?>" alt="Foto de <?php echo $nombreUsuario; ?>">
                    <?php else: ?>
                        <svg width="60" height="60" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                        </svg>
                    <?php endif; ?>
                </div>
            </div>

            <div class="info-section">
                <h2 class="info-title">Perfil de <?php echo $nombreUsuario; ?></h2>
                <div class="info-content" id="infoContent">
                    <p><strong>Nombre Completo:</strong> <?php echo $nombreCompleto; ?></p>
                    <p><strong>Email:</strong> <?php echo $emailUsuario; ?></p>
                    <p><strong>Rol:</strong> <?php echo $rolUsuario; ?></p>
                    <p><strong>Miembro desde:</strong> <?php echo $fechaRegistro; ?></p>
                    <p><strong>Estado:</strong> <?php echo htmlspecialchars($estadoUsuario); ?></p>
                    </div>
            </div>
        </div>
    </div>

    <script>
        function goBack(event) { 
            const button = event.currentTarget; 
            
            // Crear efecto ripple
            const ripple = document.createElement('span');
            const rect = button.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = event.clientX - rect.left - size / 2;
            const y = event.clientY - rect.top - size / 2;
            
            ripple.style.width = ripple.style.height = size + 'px';
            ripple.style.left = x + 'px';
            ripple.style.top = y + 'px';
            ripple.classList.add('ripple');
            
            ripple.style.zIndex = '0'; 
            button.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 600);

            // Animación de salida
            document.body.style.transition = 'opacity 0.4s ease-out, transform 0.4s ease-out';
            document.body.style.opacity = '0';
            document.body.style.transform = 'scale(0.95)'; 
            
            setTimeout(() => {
                window.location.href = 'index.php';
            }, 400); 
        }

        function createFloatingParticle() {
            const particle = document.createElement('div');
            particle.style.position = 'absolute';
            particle.style.width = Math.random() * 3 + 1 + 'px'; 
            particle.style.height = particle.style.width;
            particle.style.background = Math.random() > 0.5 ? '#e83e8c' : '#ff8fab'; 
            particle.style.borderRadius = '50%';
            particle.style.pointerEvents = 'none';
            particle.style.left = Math.random() * 100 + '%';
            particle.style.top = '105%'; 
            particle.style.opacity = Math.random() * 0.5 + 0.3; 
            
            document.querySelector('.floating-bg').appendChild(particle);
            
            let position = 105;
            const speed = Math.random() * 0.3 + 0.1; 
            const animation = setInterval(() => {
                position -= speed;
                particle.style.top = position + '%';
                particle.style.transform = `translateX(${Math.sin(position * 0.1) * 10}px)`; 
                
                if (position < -5) {
                    clearInterval(animation);
                    particle.remove();
                }
            }, 20);
        }

        if (document.querySelector('.floating-bg')) { 
            setInterval(createFloatingParticle, 1500); 
        }


        document.addEventListener('DOMContentLoaded', () => {
            document.body.style.opacity = '0';
            document.body.style.transform = 'scale(0.95)';
            document.body.style.transition = 'opacity 0.5s ease-in, transform 0.5s ease-in';
            setTimeout(() => {
                document.body.style.opacity = '1';
                document.body.style.transform = 'scale(1)';
            }, 50); 
        });

        const neonFrame = document.querySelector('.neon-frame');
        if (neonFrame) {
            neonFrame.addEventListener('mouseenter', () => {
                neonFrame.style.transform = 'scale(1.02)';
                neonFrame.style.transition = 'transform 0.3s ease';
            });

            neonFrame.addEventListener('mouseleave', () => {
                neonFrame.style.transform = 'scale(1)';
            });
        }
        
        window.addEventListener('popstate', (event) => {
            event.preventDefault();
            goBack();
        });
    </script>
</body>
</html>