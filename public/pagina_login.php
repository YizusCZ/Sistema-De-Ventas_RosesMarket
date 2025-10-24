<?php
session_start(); 

if (isset($_SESSION["usuario"]) && $_SESSION["rol"] === true) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <title>INICIAR SESIÓN - Roses Market</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #f8d7da, #f5c2c7, #fce4ec, #e8f5e8);
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
            overflow: hidden;
            position: relative;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .login-particles {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 1;
        }

        .login-particle {
            position: absolute;
            width: 4px;
            height: 4px;
            background: rgba(232, 62, 140, 0.6);
            border-radius: 50%;
            animation: particleFloat 8s linear infinite;
        }

        @keyframes particleFloat {
            0% {
                transform: translateY(100vh) translateX(0) rotate(0deg) scale(0);
                opacity: 0;
            }
            10% {
                opacity: 1;
                transform: scale(1);
            }
            90% {
                opacity: 1;
            }
            100% {
                transform: translateY(-10px) translateX(100px) rotate(360deg) scale(0);
                opacity: 0;
            }
        }

        /* Contenedor principal mejorado */
        .login-container {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.25), 
                rgba(255, 255, 255, 0.1));
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 25px;
            box-shadow: 
                0 25px 50px rgba(232, 62, 140, 0.15),
                0 0 0 1px rgba(255, 255, 255, 0.1),
                inset 0 1px 0 rgba(255, 255, 255, 0.2);
            padding: 50px 40px;
            width: 450px;
            max-width: 90%;
            opacity: 0;
            transform: translateY(30px) scale(0.9);
            animation: containerAppear 1s cubic-bezier(0.4, 0, 0.2, 1) forwards;
            position: relative;
            z-index: 10;
            overflow: hidden;
        }

        .login-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, 
                transparent 30%, 
                rgba(232, 62, 140, 0.05) 50%, 
                transparent 70%);
            animation: shimmer 3s ease-in-out infinite;
            pointer-events: none;
        }

        @keyframes shimmer {
            0%, 100% { transform: translateX(-100%); }
            50% { transform: translateX(100%); }
        }

        @keyframes containerAppear {
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* Header mejorado */
        .login-header {
            text-align: center;
            margin-bottom: 40px;
            position: relative;
            z-index: 2;
        }

        .logo-container {
            position: relative;
            display: inline-block;
            margin-bottom: 20px;
        }

        .logo {
            width: 140px;
            height: auto;
            border-radius: 50%;
            box-shadow: 
                0 10px 30px rgba(232, 62, 140, 0.3),
                0 0 0 4px rgba(255, 255, 255, 0.2);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            animation: logoFloat 6s ease-in-out infinite;
        }

        @keyframes logoFloat {
            0%, 100% { 
                transform: translateY(0) rotate(0deg) scale(1); 
                box-shadow: 0 10px 30px rgba(232, 62, 140, 0.3);
            }
            50% { 
                transform: translateY(-10px) rotate(2deg) scale(1.05); 
                box-shadow: 0 20px 40px rgba(232, 62, 140, 0.4);
            }
        }

        .logo:hover {
            transform: scale(1.1) rotate(5deg);
            box-shadow: 
                0 15px 40px rgba(232, 62, 140, 0.4),
                0 0 0 6px rgba(255, 255, 255, 0.3);
        }

        .login-header h1 {
            color: #e83e8c;
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 10px;
            text-shadow: 0 2px 10px rgba(232, 62, 140, 0.3);
            animation: titleGlow 4s ease-in-out infinite;
        }

        @keyframes titleGlow {
            0%, 100% { text-shadow: 0 2px 10px rgba(232, 62, 140, 0.3); }
            50% { text-shadow: 0 2px 20px rgba(232, 62, 140, 0.6); }
        }

        .login-header p {
            color: #6c757d;
            font-size: 16px;
            font-weight: 500;
            opacity: 0.8;
        }

        /* Grupos de input mejorados */
        .input-group {
            position: relative;
            margin-bottom: 30px;
        }

        .input-group input {
            width: 100%;
            padding: 18px 20px;
            border: 2px solid rgba(232, 62, 140, 0.2);
            border-radius: 15px;
            font-size: 16px;
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(10px);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            color: #333;
        }

        .input-group input:focus {
            border-color: #e83e8c;
            box-shadow: 
                0 0 0 4px rgba(232, 62, 140, 0.1),
                0 10px 25px rgba(232, 62, 140, 0.15);
            background: rgba(255, 255, 255, 0.95);
            transform: translateY(-2px);
        }

        .input-group label {
            position: absolute;
            top: 18px;
            left: 20px;
            color: #999;
            pointer-events: none;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: transparent;
            padding: 0 8px;
            font-weight: 500;
        }

        .input-group input:focus + label,
        .input-group input:valid + label {
            top: -12px;
            left: 16px;
            font-size: 14px;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.9), rgba(252, 228, 236, 0.9));
            color: #e83e8c;
            font-weight: 600;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(232, 62, 140, 0.2);
        }

        .input-group.focused {
            transform: scale(1.02);
        }

        /* Botón de login mejorado */
        .btn-login {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, #e83e8c, #f8bbd9, #e83e8c);
            background-size: 200% 200%;
            border: none;
            border-radius: 15px;
            color: white;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            text-transform: uppercase;
            letter-spacing: 1px;
            box-shadow: 
                0 10px 25px rgba(232, 62, 140, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.2);
            animation: buttonPulse 3s ease-in-out infinite;
        }

        @keyframes buttonPulse {
            0%, 100% { 
                background-position: 0% 50%;
                box-shadow: 0 10px 25px rgba(232, 62, 140, 0.3);
            }
            50% { 
                background-position: 100% 50%;
                box-shadow: 0 15px 35px rgba(232, 62, 140, 0.4);
            }
        }

        .btn-login::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, 
                transparent, 
                rgba(255, 255, 255, 0.3), 
                transparent);
            transition: left 0.6s;
        }

        .btn-login:hover::before {
            left: 100%;
        }

        .btn-login:hover {
            transform: translateY(-3px) scale(1.02);
            box-shadow: 
                0 15px 35px rgba(232, 62, 140, 0.4),
                inset 0 1px 0 rgba(255, 255, 255, 0.3);
            background: linear-gradient(135deg, #c71585, #e83e8c, #c71585);
        }

        .btn-login:active {
            transform: translateY(-1px) scale(1);
            box-shadow: 0 8px 20px rgba(232, 62, 140, 0.3);
        }

        .btn-login .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.6);
            transform: scale(0);
            animation: ripple 0.8s cubic-bezier(0.4, 0, 0.2, 1);
            pointer-events: none;
        }

        @keyframes ripple {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }

        .error {
            animation: errorShake 0.6s cubic-bezier(0.4, 0, 0.2, 1);
            border-color: #dc3545 !important;
            box-shadow: 0 0 0 4px rgba(220, 53, 69, 0.2) !important;
        }

        @keyframes errorShake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-8px); }
            20%, 40%, 60%, 80% { transform: translateX(8px); }
        }

        /* Bolas de colores flotantes */
        .floating-shapes {
            position: fixed;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            z-index: 2;
            overflow: hidden;
            pointer-events: none;
        }

        .floating-shapes div {
            position: absolute;
            border-radius: 50%;
            opacity: 0.6;
            filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.1));
        }

        /* Bolas de diferentes colores y tamaños */
        .floating-shapes .ball-pink {
            background: radial-gradient(circle at 30% 30%, #ff69b4, #e83e8c);
            width: 40px;
            height: 40px;
        }

        .floating-shapes .ball-rose {
            background: radial-gradient(circle at 30% 30%, #f8bbd9, #e91e63);
            width: 35px;
            height: 35px;
        }

        .floating-shapes .ball-coral {
            background: radial-gradient(circle at 30% 30%, #ff7f7f, #ff6b6b);
            width: 45px;
            height: 45px;
        }

        .floating-shapes .ball-lavender {
            background: radial-gradient(circle at 30% 30%, #dda0dd, #ba55d3);
            width: 38px;
            height: 38px;
        }

        .floating-shapes .ball-peach {
            background: radial-gradient(circle at 30% 30%, #ffb3ba, #ff9999);
            width: 42px;
            height: 42px;
        }

        .floating-shapes .ball-mint {
            background: radial-gradient(circle at 30% 30%, #98fb98, #90ee90);
            width: 36px;
            height: 36px;
        }

        .floating-shapes .ball-sky {
            background: radial-gradient(circle at 30% 30%, #87ceeb, #87cefa);
            width: 44px;
            height: 44px;
        }

        .floating-shapes .ball-gold {
            background: radial-gradient(circle at 30% 30%, #ffd700, #ffb347);
            width: 39px;
            height: 39px;
        }

        /* Animaciones de bolas flotantes mejoradas */
        .floating-shapes div:nth-child(1) {
            top: 10%;
            left: 10%;
            animation: enhancedFloat1 20s linear infinite;
        }

        .floating-shapes div:nth-child(2) {
            top: 70%;
            left: 20%;
            animation: enhancedFloat2 25s linear infinite;
        }

        .floating-shapes div:nth-child(3) {
            top: 30%;
            left: 80%;
            animation: enhancedFloat3 18s linear infinite;
        }

        .floating-shapes div:nth-child(4) {
            top: 80%;
            left: 70%;
            animation: enhancedFloat4 22s linear infinite;
        }

        .floating-shapes div:nth-child(5) {
            top: 50%;
            left: 50%;
            animation: enhancedFloat5 24s linear infinite;
        }

        .floating-shapes div:nth-child(6) {
            top: 15%;
            left: 60%;
            animation: enhancedFloat6 19s linear infinite;
        }

        .floating-shapes div:nth-child(7) {
            top: 90%;
            left: 30%;
            animation: enhancedFloat7 21s linear infinite;
        }

        .floating-shapes div:nth-child(8) {
            top: 40%;
            left: 15%;
            animation: enhancedFloat8 17s linear infinite;
        }

        @keyframes enhancedFloat1 {
            0% {
                transform: translate(0, 0) rotate(0deg) scale(0.8);
                opacity: 0.3;
            }
            25% {
                transform: translate(120px, 60px) rotate(90deg) scale(1.2);
                opacity: 0.7;
            }
            50% {
                transform: translate(240px, 0) rotate(180deg) scale(1.4);
                opacity: 0.4;
            }
            75% {
                transform: translate(120px, -60px) rotate(270deg) scale(1.1);
                opacity: 0.8;
            }
            100% {
                transform: translate(0, 0) rotate(360deg) scale(0.8);
                opacity: 0.3;
            }
        }

        @keyframes enhancedFloat2 {
            0% {
                transform: translate(0, 0) rotate(0deg) scale(1);
                opacity: 0.5;
            }
            33% {
                transform: translate(-100px, 100px) rotate(120deg) scale(0.7);
                opacity: 0.3;
            }
            66% {
                transform: translate(100px, 100px) rotate(240deg) scale(1.3);
                opacity: 0.7;
            }
            100% {
                transform: translate(0, 0) rotate(360deg) scale(1);
                opacity: 0.5;
            }
        }

        @keyframes enhancedFloat3 {
            0% {
                transform: translate(0, 0) rotate(0deg) scale(1.2);
                opacity: 0.4;
            }
            25% {
                transform: translate(-90px, -50px) rotate(90deg) scale(0.9);
                opacity: 0.8;
            }
            50% {
                transform: translate(-180px, 0) rotate(180deg) scale(0.6);
                opacity: 0.4;
            }
            75% {
                transform: translate(-90px, 50px) rotate(270deg) scale(1);
                opacity: 0.9;
            }
            100% {
                transform: translate(0, 0) rotate(360deg) scale(1.2);
                opacity: 0.4;
            }
        }

        @keyframes enhancedFloat4 {
            0% {
                transform: translate(0, 0) rotate(0deg) scale(0.7);
                opacity: 0.6;
            }
            33% {
                transform: translate(80px, -80px) rotate(120deg) scale(1.1);
                opacity: 0.4;
            }
            66% {
                transform: translate(-80px, -80px) rotate(240deg) scale(1.4);
                opacity: 0.7;
            }
            100% {
                transform: translate(0, 0) rotate(360deg) scale(0.7);
                opacity: 0.6;
            }
        }

        @keyframes enhancedFloat5 {
            0% {
                transform: translate(0, 0) rotate(0deg) scale(1);
                opacity: 0.5;
            }
            20% {
                transform: translate(50px, 80px) rotate(72deg) scale(0.8);
                opacity: 0.3;
            }
            40% {
                transform: translate(100px, 0) rotate(144deg) scale(1.2);
                opacity: 0.7;
            }
            60% {
                transform: translate(50px, -80px) rotate(216deg) scale(0.9);
                opacity: 0.9;
            }
            80% {
                transform: translate(-50px, -80px) rotate(288deg) scale(0.7);
                opacity: 0.5;
            }
            100% {
                transform: translate(0, 0) rotate(360deg) scale(1);
                opacity: 0.5;
            }
        }

        @keyframes enhancedFloat6 {
            0% {
                transform: translate(0, 0) rotate(0deg) scale(0.9);
                opacity: 0.4;
            }
            25% {
                transform: translate(-70px, 90px) rotate(90deg) scale(1.2);
                opacity: 0.8;
            }
            50% {
                transform: translate(-140px, 0) rotate(180deg) scale(0.8);
                opacity: 0.4;
            }
            75% {
                transform: translate(-70px, -90px) rotate(270deg) scale(1.3);
                opacity: 0.7;
            }
            100% {
                transform: translate(0, 0) rotate(360deg) scale(0.9);
                opacity: 0.4;
            }
        }

        @keyframes enhancedFloat7 {
            0% {
                transform: translate(0, 0) rotate(0deg) scale(1.1);
                opacity: 0.3;
            }
            33% {
                transform: translate(90px, -70px) rotate(120deg) scale(0.9);
                opacity: 0.7;
            }
            66% {
                transform: translate(-90px, -70px) rotate(240deg) scale(0.7);
                opacity: 0.3;
            }
            100% {
                transform: translate(0, 0) rotate(360deg) scale(1.1);
                opacity: 0.3;
            }
        }

        @keyframes enhancedFloat8 {
            0% {
                transform: translate(0, 0) rotate(0deg) scale(0.8);
                opacity: 0.7;
            }
            20% {
                transform: translate(-40px, -70px) rotate(72deg) scale(1.1);
                opacity: 0.4;
            }
            40% {
                transform: translate(-80px, 0) rotate(144deg) scale(1.3);
                opacity: 0.8;
            }
            60% {
                transform: translate(-40px, 70px) rotate(216deg) scale(1);
                opacity: 0.9;
            }
            80% {
                transform: translate(40px, 70px) rotate(288deg) scale(0.8);
                opacity: 0.5;
            }
            100% {
                transform: translate(0, 0) rotate(360deg) scale(0.8);
                opacity: 0.7;
            }
        }

        @media (max-width: 768px) {
            .login-container {
                padding: 40px 30px;
                width: 95%;
                margin: 20px;
            }

            .login-header h1 {
                font-size: 28px;
            }

            .logo {
                width: 120px;
            }

            .input-group input {
                padding: 16px 18px;
                font-size: 16px;
            }

            .btn-login {
                padding: 16px;
                font-size: 16px;
            }

            .floating-shapes div {
                width: 30px !important;
                height: 30px !important;
            }
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 30px 20px;
            }

            .login-header h1 {
                font-size: 24px;
            }

            .logo {
                width: 100px;
            }

            .floating-shapes div {
                width: 25px !important;
                height: 25px !important;
            }
        }

        /* Efectos adicionales */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(232, 62, 140, 0.1);
            backdrop-filter: blur(5px);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 4px solid rgba(232, 62, 140, 0.3);
            border-top: 4px solid #e83e8c;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Partículas de login -->
    <div class="login-particles" id="loginParticles"></div>

    <!-- Overlay de carga -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-spinner"></div>
    </div>

    <!-- Bolas de colores flotantes -->
    <div class="floating-shapes">
        <div class="ball-pink"></div>
        <div class="ball-coral"></div>
        <div class="ball-rose"></div>
        <div class="ball-lavender"></div>
        <div class="ball-peach"></div>
        <div class="ball-mint"></div>
        <div class="ball-sky"></div>
        <div class="ball-gold"></div>
    </div>

    <div class="login-container">
        <?php
        if (isset($_SESSION['mensaje'])) {
            echo '<script>
                Swal.fire({
                    icon: "error",
                    title: "Error de Acceso",
                    text: "' . addslashes($_SESSION['mensaje']) . '",
                    confirmButtonText: "Intentar de nuevo",
                    confirmButtonColor: "#e83e8c",
                    background: "linear-gradient(135deg, rgba(255, 255, 255, 0.95), rgba(252, 228, 236, 0.95))",
                    backdrop: "rgba(232, 62, 140, 0.1)",
                    customClass: {
                        popup: "swal-popup-enhanced"
                    }
                });
            </script>';
            unset($_SESSION['mensaje']); 
        }
        ?>
        <div class="login-header">
            <div class="logo-container">
                <img src="../public/images/logo.png" alt="Roses Market Logo" class="logo">
            </div>
            <h1>Bienvenido a Roses Market</h1>
            <p>Ingresa tus credenciales para acceder al sistema</p>
        </div>
        <form id="loginForm" action="../controllers/login.php" method="post">
            <div class="input-group">
                <input type="text" id="username" name="username" required autocomplete="username">
                <label for="username">Usuario</label>
            </div>
            <div class="input-group">
                <input type="password" id="password" name="password" required autocomplete="current-password">
                <label for="password">Contraseña</label>
            </div>
            <button type="submit" class="btn-login">
                <span>Iniciar Sesión</span>
            </button>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Crear partículas de login
            function createLoginParticle() {
                const particle = document.createElement('div');
                particle.className = 'login-particle';
                particle.style.left = Math.random() * 100 + '%';
                particle.style.animationDuration = (Math.random() * 4 + 6) + 's';
                particle.style.animationDelay = Math.random() * 2 + 's';
                
                document.getElementById('loginParticles').appendChild(particle);
                
                setTimeout(() => {
                    if (particle.parentNode) {
                        particle.parentNode.removeChild(particle);
                    }
                }, 8000);
            }
            

            setInterval(createLoginParticle, 2000);
            
            for (let i = 0; i < 5; i++) {
                setTimeout(createLoginParticle, i * 400);
            }

            const loginButton = document.querySelector('.btn-login');
            const loadingOverlay = document.getElementById('loadingOverlay');
            
            loginButton.addEventListener('click', function(e) {
                const rect = e.target.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                
                const ripple = document.createElement('span');
                ripple.classList.add('ripple');
                ripple.style.left = `${x}px`;
                ripple.style.top = `${y}px`;
                ripple.style.width = ripple.style.height = '0px';
                
                this.appendChild(ripple);
                
                setTimeout(() => {
                    ripple.style.width = ripple.style.height = '300px';
                }, 10);
                
                setTimeout(() => {
                    ripple.remove();
                }, 800);
            });
            
            const loginForm = document.getElementById('loginForm');
            const usernameInput = document.getElementById('username');
            const passwordInput = document.getElementById('password');
            
            loginForm.addEventListener('submit', function(e) {
                let isValid = true;
                
                usernameInput.classList.remove('error');
                passwordInput.classList.remove('error');
                
                if (usernameInput.value.trim() === '') {
                    e.preventDefault();
                    showError(usernameInput, 'El campo usuario es requerido');
                    isValid = false;
                }
                
                if (passwordInput.value.trim() === '') {
                    e.preventDefault();
                    showError(passwordInput, 'El campo contraseña es requerido');
                    isValid = false;
                }
                
                if (isValid) {
                    loadingOverlay.style.display = 'flex';
                    loginButton.disabled = true;
                    loginButton.innerHTML = '<span>Iniciando sesión...</span>';
                }
            });
            
            function showError(input, message) {
                input.classList.add('error');
                
                Swal.fire({
                    icon: 'warning',
                    title: 'Campo requerido',
                    text: message,
                    confirmButtonText: 'Entendido',
                    confirmButtonColor: '#e83e8c',
                    timer: 3000,
                    timerProgressBar: true,
                    background: 'linear-gradient(135deg, rgba(255, 255, 255, 0.95), rgba(252, 228, 236, 0.95))',
                    backdrop: 'rgba(232, 62, 140, 0.1)',
                    customClass: {
                        popup: 'swal-popup-enhanced'
                    }
                });
                
                setTimeout(() => {
                    input.classList.remove('error');
                }, 600);
                
                input.focus();
            }
            
            const inputs = document.querySelectorAll('.input-group input');
            
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.classList.add('focused');
                    this.parentElement.style.transform = 'scale(1.02)';
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.classList.remove('focused');
                    this.parentElement.style.transform = 'scale(1)';
                });

                input.addEventListener('input', function() {
                    if (this.value.length > 0) {
                        this.style.background = 'rgba(232, 62, 140, 0.05)';
                    } else {
                        this.style.background = 'rgba(255, 255, 255, 0.8)';
                    }
                });
            });

            const loginContainer = document.querySelector('.login-container');
            
            loginContainer.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px) scale(1.01)';
                this.style.boxShadow = `
                    0 30px 60px rgba(232, 62, 140, 0.2),
                    0 0 0 1px rgba(255, 255, 255, 0.2),
                    inset 0 1px 0 rgba(255, 255, 255, 0.3)
                `;
            });
            
            loginContainer.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
                this.style.boxShadow = `
                    0 25px 50px rgba(232, 62, 140, 0.15),
                    0 0 0 1px rgba(255, 255, 255, 0.1),
                    inset 0 1px 0 rgba(255, 255, 255, 0.2)
                `;
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' && document.activeElement.tagName !== 'BUTTON') {
                    const currentInput = document.activeElement;
                    if (currentInput === usernameInput) {
                        passwordInput.focus();
                    } else if (currentInput === passwordInput) {
                        loginButton.click();
                    }
                }
            });

            let isSubmitting = false;
            loginForm.addEventListener('submit', function(e) {
                if (isSubmitting) {
                    e.preventDefault();
                    return false;
                }
                isSubmitting = true;
            });

            setTimeout(() => {
                document.querySelector('.login-header').style.animation = 'fadeInUp 0.8s ease-out';
                document.querySelector('form').style.animation = 'fadeInUp 0.8s ease-out 0.2s both';
            }, 500);
        });

        const style = document.createElement('style');
        style.textContent = `
            .swal-popup-enhanced {
                border-radius: 20px !important;
                border: 2px solid rgba(232, 62, 140, 0.3) !important;
                box-shadow: 0 20px 40px rgba(232, 62, 140, 0.2) !important;
            }

            @keyframes fadeInUp {
                from {
                    opacity: 0;
                    transform: translateY(30px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
        `;
        document.head.appendChild(style);
    </script>

<?php
    if (isset($_SESSION['form_username'])) {
        unset($_SESSION['form_username']);
    }
?>
</body>
</html>