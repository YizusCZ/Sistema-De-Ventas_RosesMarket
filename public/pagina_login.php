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
    <title>Iniciar Sesión — Roses Market</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.0.12/index.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background-color: #f8fafc;
            color: #0f172a;
            font-family: 'Source Sans 3', system-ui, -apple-system, sans-serif;
            padding: 24px 16px;
            -webkit-font-smoothing: antialiased;
        }

        .login-wrap {
            width: 100%;
            max-width: 400px;
        }

        .login-brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-bottom: 24px;
        }

        .login-brand img {
            width: 42px;
            height: 42px;
            object-fit: contain;
            border-radius: 8px;
        }

        .login-brand span {
            font-size: 1.35rem;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: -0.02em;
        }

        .login-card {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 32px 28px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        }

        .login-card h1 {
            font-size: 1.35rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 4px;
        }

        .login-subtitle {
            font-size: 0.92rem;
            color: #64748b;
            margin-bottom: 24px;
        }

        .field {
            margin-bottom: 18px;
        }

        .field label {
            display: block;
            font-size: 0.875rem;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }

        .input-box {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-box input {
            width: 100%;
            height: 42px;
            padding: 0 40px 0 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.95rem;
            font-family: inherit;
            color: #0f172a;
            background-color: #ffffff;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .input-box input:focus {
            outline: none;
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.14);
        }

        .input-box input.error {
            border-color: #dc2626;
        }

        .toggle-pass {
            position: absolute;
            right: 8px;
            background: transparent;
            border: none;
            color: #64748b;
            cursor: pointer;
            padding: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
        }

        .toggle-pass:hover {
            color: #0f172a;
            background-color: #f1f5f9;
        }

        .btn-submit {
            width: 100%;
            height: 42px;
            margin-top: 6px;
            border: none;
            border-radius: 8px;
            background-color: #4f46e5;
            color: #ffffff;
            font-size: 0.95rem;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .btn-submit:hover {
            background-color: #4338ca;
        }

        .btn-submit:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        .login-footer {
            text-align: center;
            margin-top: 20px;
            font-size: 0.84rem;
            color: #64748b;
        }

        @media (max-width: 480px) {
            .login-card {
                padding: 24px 20px;
            }
        }
    </style>
</head>
<body>
    <main class="login-wrap">
        <div class="login-brand">
            <img src="../public/images/logo.png" alt="Roses Market">
            <span>Roses Market</span>
        </div>

        <div class="login-card">
            <?php
            if (isset($_SESSION['mensaje'])) {
                echo '<script>
                    document.addEventListener("DOMContentLoaded", function() {
                        Swal.fire({
                            icon: "error",
                            title: "Error de acceso",
                            text: "' . addslashes($_SESSION['mensaje']) . '",
                            confirmButtonText: "Intentar de nuevo",
                            confirmButtonColor: "#4f46e5"
                        });
                    });
                </script>';
                unset($_SESSION['mensaje']);
            }
            ?>
            <h1>Iniciar sesión</h1>
            <p class="login-subtitle">Ingresa tu usuario y contraseña para continuar.</p>

            <form id="loginForm" action="../controllers/login.php" method="post" novalidate>
                <div class="field">
                    <label for="username">Usuario</label>
                    <div class="input-box">
                        <input type="text" id="username" name="username" placeholder="Nombre de usuario" required autocomplete="username" autofocus>
                    </div>
                </div>

                <div class="field">
                    <label for="password">Contraseña</label>
                    <div class="input-box">
                        <input type="password" id="password" name="password" placeholder="Contraseña" required autocomplete="current-password">
                        <button type="button" class="toggle-pass" id="togglePass" aria-label="Mostrar contraseña">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-submit" id="btnLogin">Entrar al sistema</button>
            </form>
        </div>

        <p class="login-footer">&copy; <?php echo date("Y"); ?> Roses Market &middot; Punto de Venta</p>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const loginForm = document.getElementById('loginForm');
            const usernameInput = document.getElementById('username');
            const passwordInput = document.getElementById('password');
            const togglePass = document.getElementById('togglePass');
            const btnLogin = document.getElementById('btnLogin');
            let isSubmitting = false;

            togglePass.addEventListener('click', function() {
                const isPassword = passwordInput.type === 'password';
                passwordInput.type = isPassword ? 'text' : 'password';
                this.querySelector('i').className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
            });

            loginForm.addEventListener('submit', function(e) {
                if (isSubmitting) {
                    e.preventDefault();
                    return false;
                }

                usernameInput.classList.remove('error');
                passwordInput.classList.remove('error');

                if (usernameInput.value.trim() === '') {
                    e.preventDefault();
                    usernameInput.classList.add('error');
                    Swal.fire({ icon: 'warning', title: 'Campo requerido', text: 'Ingresa tu usuario.', confirmButtonColor: '#4f46e5' });
                    usernameInput.focus();
                    return;
                }

                if (passwordInput.value.trim() === '') {
                    e.preventDefault();
                    passwordInput.classList.add('error');
                    Swal.fire({ icon: 'warning', title: 'Campo requerido', text: 'Ingresa tu contraseña.', confirmButtonColor: '#4f46e5' });
                    passwordInput.focus();
                    return;
                }

                isSubmitting = true;
                btnLogin.disabled = true;
                btnLogin.textContent = 'Verificando...';
            });
        });
    </script>
<?php
    if (isset($_SESSION['form_username'])) {
        unset($_SESSION['form_username']);
    }
?>
</body>
</html>
