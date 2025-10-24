<?php
$paginaTitulo = $paginaTitulo ?? "Dashboard";
$breadcrumbActual = $breadcrumbActual ?? "Dashboard";
$logoEmpresaText = $logoEmpresaText ?? "Mi Empresa";
$imagenUsuario = $imagenUsuario ?? "../public/images/default-avatar.png";
$nombreUsuario = $nombreUsuario ?? "Usuario Ejemplo";
$rolUsuario = $rolUsuario ?? "Rol Ejemplo";
$logoEmpresaSmall = $logoEmpresaSmall ?? "../public/images/logo.png";
$currentPage = $currentPage ?? basename($_SERVER['PHP_SELF']);

$adminPersonasSubPages = ['personas.php', 'empleados.php', 'usuarios.php', 'registros_personas.php'];
$cajaSubPages = ['ventas_nueva.php', 'ventas_historial.php', 'clientes.php', 'promociones.php', 'devoluciones.php', 'registros_caja.php'];
$comprasSubPages = ['compras_nueva.php', 'proveedores.php', 'registros_compras.php'];
$almacenSubPages = ['categorias.php', 'productos.php', 'registros_almacen.php'];
?>
<!doctype html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title><?php echo htmlspecialchars($logoEmpresaText) . ' | ' . htmlspecialchars($paginaTitulo); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="title" content="<?php echo htmlspecialchars($logoEmpresaText) . ' | ' . htmlspecialchars($paginaTitulo); ?>" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.0.12/index.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.10.1/styles/overlayscrollbars.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
    <link rel="stylesheet" href="../public/templates/AdminLTE-4.0.0-beta3/dist/css/adminlte.css" />
    <style>
        #cp_results_container.disabled { pointer-events: none; opacity: 0.5; }
        .alert-fixed { position: fixed; top: 70px; right: 20px; z-index: 1050; min-width: 300px; }
        .user-image { width: 32px; height: 32px; object-fit: cover; }
        .user-header img { width: 90px; height: 90px; object-fit: cover; }
        .brand-image { max-height: 33px; width: auto; }

        /* Estilos rosa y sparkles para el header */
        .app-header {
            background: linear-gradient(135deg, #f8d7da, #f5c2c7, #fce4ec) !important;
            border-bottom: 2px solid rgba(232, 62, 140, 0.3) !important;
            position: relative;
            overflow: hidden;
            z-index: 1030; /* Z-index base del header */
        }

        /* Efectos de sparkles en el header - Z-INDEX CORREGIDO */
        .app-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image:
                radial-gradient(2px 2px at 20px 30px, rgba(255, 255, 255, 0.8), transparent),
                radial-gradient(2px 2px at 40px 70px, rgba(232, 62, 140, 0.6), transparent),
                radial-gradient(1px 1px at 90px 40px, rgba(255, 255, 255, 0.9), transparent),
                radial-gradient(1px 1px at 130px 80px, rgba(248, 187, 217, 0.7), transparent),
                radial-gradient(2px 2px at 160px 30px, rgba(255, 255, 255, 0.8), transparent);
            background-repeat: repeat;
            background-size: 200px 100px;
            animation: sparkleMove 8s linear infinite;
            pointer-events: none;
            z-index: 1; /* Z-index muy bajo para que esté detrás de todo */
        }

        @keyframes sparkleMove {
            0% { transform: translateX(-200px); }
            100% { transform: translateX(200px); }
        }

        /* Navbar items con efecto rosa - Z-INDEX CORREGIDO */
        .app-header .navbar-nav {
            position: relative;
            z-index: 1040; /* Z-index alto para estar sobre las animaciones */
        }

        .app-header .navbar-nav .nav-link {
            color: #e83e8c !important;
            transition: all 0.3s ease;
            position: relative;
            z-index: 1041; /* Z-index aún más alto */
        }

        .app-header .navbar-nav .nav-link:hover {
            color: #c71585 !important;
            transform: scale(1.1);
            text-shadow: 0 0 10px rgba(232, 62, 140, 0.5);
        }

        /* Dropdown del usuario con estilo rosa - Z-INDEX MÁXIMO */
        .user-menu {
            position: relative;
            z-index: 1050; /* Z-index máximo para el menú de usuario */
        }

        .user-menu .nav-link { /* Estilo aplicado al 'a' sin ser dropdown-toggle */
            background: rgba(255, 255, 255, 0.2) !important;
            border-radius: 25px !important;
            padding: 8px 15px !important;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(232, 62, 140, 0.3) !important;
            transition: all 0.3s ease;
            position: relative;
            z-index: 1051; /* Z-index muy alto */
        }
         .user-menu .nav-link:hover {
            background: rgba(232, 62, 140, 0.2) !important;
            box-shadow: 0 0 15px rgba(232, 62, 140, 0.4);
            transform: translateY(-2px);
        }


        /* Imagen de usuario con efecto brillante */
        .user-image {
            border: 2px solid rgba(232, 62, 140, 0.5) !important;
            box-shadow: 0 0 10px rgba(232, 62, 140, 0.3);
            transition: all 0.3s ease;
            position: relative;
            z-index: 1052;
        }

        .user-image:hover {
            box-shadow: 0 0 20px rgba(232, 62, 140, 0.6);
            transform: scale(1.1);
        }

        /* Dropdown menu con estilo rosa - Z-INDEX CRÍTICO */
        .user-menu .dropdown-menu {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.95), rgba(252, 228, 236, 0.95)) !important;
            border: 1px solid rgba(232, 62, 140, 0.3) !important;
            box-shadow: 0 10px 30px rgba(232, 62, 140, 0.2) !important;
            backdrop-filter: blur(10px);
            border-radius: 15px !important;
            overflow: hidden;
            position: absolute !important;
            z-index: 1055 !important; /* Z-index MÁXIMO para el dropdown */
            top: 100% !important;
            right: 0 !important;
            margin-top: 5px !important;
        }

        /* Asegurar que el dropdown esté siempre visible si se muestra */
        .user-menu .dropdown-menu.show {
            z-index: 1055 !important;
            display: block !important;
            opacity: 1 !important;
            visibility: visible !important;
        }

        /* Header del usuario mejorado */
        .user-header {
            background: linear-gradient(135deg, #e83e8c, #f8bbd9) !important;
            position: relative;
            overflow: hidden;
            padding: 20px !important;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.3) !important;
            z-index: 1056; /* Z-index alto para el contenido del header */
        }

        .user-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image:
                radial-gradient(1px 1px at 10px 10px, rgba(255, 255, 255, 0.8), transparent),
                radial-gradient(1px 1px at 30px 25px, rgba(255, 255, 255, 0.6), transparent),
                radial-gradient(1px 1px at 50px 15px, rgba(255, 255, 255, 0.9), transparent);
            background-repeat: repeat;
            background-size: 60px 40px;
            animation: sparkleGlow 3s ease-in-out infinite;
            pointer-events: none;
            z-index: 1; /* Z-index bajo para las animaciones del header */
        }

        @keyframes sparkleGlow {
            0%, 100% { opacity: 0.7; }
            50% { opacity: 1; }
        }

        .user-header img {
            border: 3px solid rgba(255, 255, 255, 0.8) !important;
            box-shadow: 0 0 20px rgba(255, 255, 255, 0.5);
            margin-bottom: 10px !important;
            position: relative;
            z-index: 2; /* Z-index para estar sobre las animaciones */
        }

        .user-header p {
            color: white !important;
            font-weight: 600 !important;
            margin: 0 !important;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
            position: relative;
            z-index: 2; /* Z-index para estar sobre las animaciones */
        }

        /* Footer del usuario CORREGIDO con Z-INDEX */
        .user-footer {
            padding: 15px 20px !important;
            background: rgba(255, 255, 255, 0.1) !important;
            border-top: 1px solid rgba(232, 62, 140, 0.2) !important;
            display: flex !important;
            justify-content: space-between !important;
            align-items: center !important;
            gap: 10px !important;
            position: relative;
            z-index: 1057; /* Z-index máximo para los botones */
        }

        .user-footer .btn {
            background: linear-gradient(45deg, #e83e8c, #f8bbd9) !important;
            border: none !important;
            color: white !important;
            transition: all 0.3s ease !important;
            position: relative !important;
            overflow: hidden !important;
            padding: 8px 16px !important;
            border-radius: 20px !important;
            font-weight: 500 !important;
            text-decoration: none !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            min-width: 80px !important;
            z-index: 1058 !important; /* Z-index MÁXIMO para los botones */
            cursor: pointer !important;
        }

        .user-footer .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s;
            z-index: -1;
        }

        .user-footer .btn:hover::before {
            left: 100%;
        }

        .user-footer .btn:hover {
            transform: translateY(-2px) !important;
            box-shadow: 0 5px 15px rgba(232, 62, 140, 0.4) !important;
            background: linear-gradient(45deg, #c71585, #e83e8c) !important;
            color: white !important;
            text-decoration: none !important;
        }

        .user-footer .btn:active {
            transform: translateY(0) !important;
            box-shadow: 0 2px 8px rgba(232, 62, 140, 0.3) !important;
        }

        .user-footer .btn:focus {
            outline: none !important;
            box-shadow: 0 0 0 3px rgba(232, 62, 140, 0.3) !important;
        }

        /* Efecto ripple para los botones */
        .user-footer .btn .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.6);
            transform: scale(0);
            animation: ripple 0.6s linear;
            pointer-events: none;
            z-index: 1;
        }

        @keyframes ripple {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }

        /* Sidebar con toques rosa */
        .app-sidebar {
            border-right: 2px solid rgba(232, 62, 140, 0.2) !important;
            z-index: 1020; /* Z-index menor que el header */
        }

        .sidebar-brand .brand-link {
            background: linear-gradient(135deg, rgba(248, 215, 218, 0.1), rgba(245, 194, 199, 0.1)) !important;
            border-bottom: 1px solid rgba(232, 62, 140, 0.2) !important;
        }

        .brand-image {
            filter: drop-shadow(0 0 5px rgba(232, 62, 140, 0.3));
        }

        /* Nav headers con estilo rosa */
        .nav-header {
            color: #e83e8c !important;
            font-weight: bold;
            text-shadow: 0 0 5px rgba(232, 62, 140, 0.3);
        }

        /* Links activos con estilo rosa */
        .nav-link.active {
            background: linear-gradient(45deg, rgba(232, 62, 140, 0.2), rgba(248, 187, 217, 0.2)) !important;
            border-left: 3px solid #e83e8c !important;
            color: #e83e8c !important;
        }

        /* Hover effects para nav links */
        .nav-link:hover:not(.active) { /* Modificado para no afectar al active */
            background: rgba(232, 62, 140, 0.1) !important;
            transform: translateX(5px);
            transition: all 0.3s ease;
        }
         .user-menu .nav-link:hover { /* Asegurar que el hover del user-menu no se afecte por el translateX general */
            transform: translateY(-2px) !important; /* Mantenemos el efecto original del user-menu */
        }


        /* Breadcrumb con estilo rosa */
        .app-content-header {
            background: linear-gradient(135deg, rgba(248, 215, 218, 0.3), rgba(245, 194, 199, 0.3)) !important;
            border-bottom: 1px solid rgba(232, 62, 140, 0.2) !important;
            z-index: 1010; /* Z-index menor que el header */
        }

        .breadcrumb-item a {
            color: #e83e8c !important;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .breadcrumb-item a:hover {
            color: #c71585 !important;
            text-shadow: 0 0 5px rgba(232, 62, 140, 0.5);
        }

        .breadcrumb-item.active {
            color: #e83e8c !important;
            font-weight: 600;
        }

        /* Título de página con efecto */
        .app-content-header h3 {
            color: #e83e8c !important;
            text-shadow: 0 0 10px rgba(232, 62, 140, 0.3);
            font-weight: bold;
        }

        /* Efectos adicionales de partículas flotantes - Z-INDEX BAJO */
        .floating-particles {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 1; /* Z-index muy bajo para las partículas */
        }

        .particle {
            position: absolute;
            width: 3px;
            height: 3px;
            background: #e83e8c;
            border-radius: 50%;
            opacity: 0.7;
            animation: floatUp 6s linear infinite;
            z-index: 1; /* Z-index bajo para las partículas individuales */
        }

        @keyframes floatUp {
            0% {
                transform: translateY(100vh) rotate(0deg);
                opacity: 0;
            }
            10% {
                opacity: 0.7;
            }
            90% {
                opacity: 0.7;
            }
            100% {
                transform: translateY(-10px) rotate(360deg);
                opacity: 0;
            }
        }

        /* CORRECCIÓN CRÍTICA: Asegurar que el dropdown esté siempre visible */
        .dropdown-menu {
            z-index: 1055 !important;
        }

        .dropdown-menu.show {
            z-index: 1055 !important;
            display: block !important;
        }

        /* Overlay para asegurar que el dropdown sea clickeable */
        .user-menu.show::before { /* Esto aplicaría si user-menu tuviera .show, lo cual ya no sucederá fácilmente */
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 1054;
            background: transparent;
            pointer-events: none;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .app-header::before {
                background-size: 100px 50px;
            }
            
            .user-menu .nav-link { /* Ajustado para el 'a' que ya no es dropdown-toggle */
                padding: 5px 10px !important;
            }

            .user-footer {
                flex-direction: column !important;
                gap: 8px !important;
                padding: 12px 15px !important;
            }

            .user-footer .btn {
                width: 100% !important;
                min-width: auto !important;
            }

            /* Asegurar z-index en móviles */
            .user-menu .dropdown-menu {
                z-index: 1060 !important;
            }
        }

        /* Corrección adicional para Bootstrap dropdown */
        .navbar-nav .dropdown-menu {
            z-index: 1055 !important;
            position: absolute !important;
        }

        .navbar-nav .dropdown-menu.show {
            z-index: 1055 !important;
        }
    </style>
    <?php if (isset($estilos_adicionales_pagina) && is_array($estilos_adicionales_pagina)): ?>
        <?php foreach ($estilos_adicionales_pagina as $estilo_url): ?>
            <link rel="stylesheet" href="<?php echo htmlspecialchars($estilo_url); ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
    <div class="floating-particles" id="floatingParticles"></div>

    <div class="app-wrapper">
        <nav class="app-header navbar navbar-expand bg-body">
            <div class="container-fluid">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button"><i class="bi bi-list"></i></a>
                    </li>
                </ul>
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-lte-toggle="fullscreen">
                            <i data-lte-icon="maximize" class="bi bi-arrows-fullscreen"></i>
                            <i data-lte-icon="minimize" class="bi bi-fullscreen-exit" style="display: none;"></i>
                        </a>
                    </li>
                    <li class="nav-item user-menu">
                        <a href="perfil.php" class="nav-link">
                            <img src="<?php echo htmlspecialchars($imagenUsuario); ?>" class="user-image rounded-circle shadow" alt="Imagen de Usuario" />
                            <span class="d-none d-md-inline"><?php echo htmlspecialchars($nombreUsuario); ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end" style="display: none;">
                            <li class="user-header text-bg-primary">
                                <img src="<?php echo htmlspecialchars($imagenUsuario); ?>" class="rounded-circle shadow" alt="Imagen de Usuario" />
                                <p><?php echo htmlspecialchars($nombreUsuario) . ' - ' . htmlspecialchars($rolUsuario); ?></p>
                            </li>
                            <li class="user-footer">
                                <a href="perfil.php" class="btn btn-default btn-flat" onclick="handleButtonClick(event, 'perfil')">
                                    <i class="bi bi-person-circle me-1"></i>Perfil
                                </a>
                                <a href="../controllers/logout.php" class="btn btn-default btn-flat" onclick="handleButtonClick(event, 'logout')">
                                    <i class="bi bi-box-arrow-right me-1"></i>Cerrar Sesión
                                </a>
                            </li>
                        </ul>
                    </li>
                    </ul>
            </div>
        </nav>

        <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
            <div class="sidebar-brand">
                <a href="index.php" class="brand-link">
                    <img src="<?php echo htmlspecialchars($logoEmpresaSmall); ?>" alt="<?php echo htmlspecialchars($logoEmpresaText); ?> Logo" class="brand-image opacity-75 shadow" />
                    <span class="brand-text fw-light"><?php echo htmlspecialchars($logoEmpresaText); ?></span>
                </a>
            </div>
            <div class="sidebar-wrapper">
                <nav class="mt-2">
                    <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu" data-accordion="false">
                        <li class="nav-item">
                            <a href="index.php" class="nav-link <?php echo ($currentPage === 'index.php') ? 'active' : ''; ?>">
                                <i class="nav-icon bi bi-speedometer2"></i><p>Dashboard</p>
                            </a>
                        </li>
                        
                        <li class="nav-header">ADMINISTRACIÓN</li>
                        <?php $isAdminPersonasSectionActive = in_array($currentPage, $adminPersonasSubPages); ?>
                        <li class="nav-item <?php echo $isAdminPersonasSectionActive ? 'menu-open' : ''; ?>">
                            <a href="#" class="nav-link <?php echo $isAdminPersonasSectionActive ? 'active' : ''; ?>">
                                <i class="nav-icon bi bi-people"></i><p>Personas<i class="nav-arrow bi bi-chevron-right"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                <li class="nav-item"><a href="personas.php" class="nav-link <?php echo ($currentPage === 'personas.php') ? 'active' : ''; ?>"> <i class="nav-icon bi bi-person-vcard"></i> <p>Personas</p></a></li>
                                <li class="nav-item"><a href="empleados.php" class="nav-link <?php echo ($currentPage === 'empleados.php') ? 'active' : ''; ?>"><i class="nav-icon bi bi-person-badge"></i> <p>Empleados</p></a></li>
                                <li class="nav-item"><a href="usuarios.php" class="nav-link <?php echo ($currentPage === 'usuarios.php') ? 'active' : ''; ?>"><i class="nav-icon bi bi-person-fill-gear"></i> <p>Usuarios</p></a></li>
                                <li class="nav-item"><a href="registros_empleados.php" class="nav-link <?php echo ($currentPage === 'registros_empleados.php') ? 'active' : ''; ?>"> <i class="nav-icon bi bi-journal-text"></i> <p>Registros</p></a></li>
                            </ul>
                        </li>
                        
                        <li class="nav-header">CAJA</li>
                        <?php $isCajaSectionActive = in_array($currentPage, $cajaSubPages); ?>
                        <li class="nav-item <?php echo $isCajaSectionActive ? 'menu-open' : ''; ?>">
                            <a href="#" class="nav-link <?php echo $isCajaSectionActive ? 'active' : ''; ?>">
                                <i class="nav-icon bi bi-cash-register"></i><p>Gestión de Caja<i class="nav-arrow bi bi-chevron-right"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                <li class="nav-item"><a href="ventas_nueva.php" class="nav-link <?php echo ($currentPage === 'ventas_nueva.php') ? 'active' : ''; ?>"><i class="nav-icon bi bi-cart-plus-fill"></i><p>Nueva Venta</p></a></li>
                                <li class="nav-item"><a href="ventas_historial.php" class="nav-link <?php echo ($currentPage === 'ventas_historial.php') ? 'active' : ''; ?>"><i class="nav-icon bi bi-receipt-cutoff"></i><p>Historial de Ventas</p></a></li>
                                <li class="nav-item"><a href="clientes.php" class="nav-link <?php echo ($currentPage === 'clientes.php') ? 'active' : ''; ?>"><i class="nav-icon bi bi-person-lines-fill"></i><p>Clientes</p></a></li>
                                <li class="nav-item"><a href="promociones.php" class="nav-link <?php echo ($currentPage === 'promociones.php') ? 'active' : ''; ?>"><i class="nav-icon bi bi-tag-fill"></i><p>Promociones</p></a></li>
                                <li class="nav-item"><a href="devoluciones.php" class="nav-link <?php echo ($currentPage === 'devoluciones.php') ? 'active' : ''; ?>"><i class="nav-icon bi bi-arrow-return-left"></i><p>Devoluciones</p></a></li>
                                <li class="nav-item"><a href="registros_caja.php" class="nav-link <?php echo ($currentPage === 'registros_caja.php') ? 'active' : ''; ?>"><i class="nav-icon bi bi-journal-richtext"></i><p>Registros</p></a></li>
                            </ul>
                        </li>
                        
                        <li class="nav-header">COMPRAS</li>
                        <?php $isComprasSectionActive = in_array($currentPage, $comprasSubPages); ?>
                        <li class="nav-item <?php echo $isComprasSectionActive ? 'menu-open' : ''; ?>">
                            <a href="#" class="nav-link <?php echo $isComprasSectionActive ? 'active' : ''; ?>">
                                <i class="nav-icon bi bi-bag-check-fill"></i><p>Gestión de Compras<i class="nav-arrow bi bi-chevron-right"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                <li class="nav-item"><a href="compras_nueva.php" class="nav-link <?php echo ($currentPage === 'compras_nueva.php') ? 'active' : ''; ?>"><i class="nav-icon bi bi-plus-circle-dotted"></i><p>Registrar Compra</p></a></li>
                                <li class="nav-item"><a href="proveedores.php" class="nav-link <?php echo ($currentPage === 'proveedores.php') ? 'active' : ''; ?>"><i class="nav-icon bi bi-truck"></i><p>Proveedores</p></a></li>
                                </ul>
                        </li>
                        
                        <li class="nav-header">ALMACÉN</li>
                        <?php $isAlmacenSectionActive = in_array($currentPage, $almacenSubPages); ?>
                        <li class="nav-item <?php echo $isAlmacenSectionActive ? 'menu-open' : ''; ?>">
                            <a href="#" class="nav-link <?php echo $isAlmacenSectionActive ? 'active' : ''; ?>">
                                <i class="nav-icon bi bi-archive-fill"></i><p>Gestión de Almacén<i class="nav-arrow bi bi-chevron-right"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                <li class="nav-item"><a href="categorias.php" class="nav-link <?php echo ($currentPage === 'categorias.php') ? 'active' : ''; ?>"> <i class="nav-icon bi bi-tags-fill"></i><p>Categorías</p></a></li>
                                <li class="nav-item"><a href="productos.php" class="nav-link <?php echo ($currentPage === 'productos.php') ? 'active' : ''; ?>"> <i class="nav-icon bi bi-box-seam"></i><p>Productos</p></a></li>
                                <li class="nav-item"><a href="registros_almacen.php" class="nav-link <?php echo ($currentPage === 'registros_almacen.php') ? 'active' : ''; ?>"> <i class="nav-icon bi bi-file-earmark-text"></i><p>Registros</p></a></li>
                            </ul>
                        </li>
                        
                        <li class="nav-item" style="margin-top: 20px;">
                            <a href="../controllers/logout.php" class="nav-link text-warning">
                                <i class="nav-icon bi bi-box-arrow-left"></i><p>Cerrar Sesión</p>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        </aside>

        <main class="app-main">
            <div class="app-content-header">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            <h3 class="mb-0"><?php echo htmlspecialchars($paginaTitulo); ?></h3>
                        </div>
                        <div class="col-sm-6">
                            <ol class="breadcrumb float-sm-end">
                                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                                <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($breadcrumbActual); ?></li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
            <div class="app-content">
                <div class="container-fluid">

<script>
// JavaScript para crear partículas flotantes
document.addEventListener('DOMContentLoaded', function() {
    const particlesContainer = document.getElementById('floatingParticles');
    
    function createParticle() {
        const particle = document.createElement('div');
        particle.className = 'particle';
        particle.style.left = Math.random() * 100 + '%';
        particle.style.animationDuration = (Math.random() * 3 + 3) + 's';
        particle.style.animationDelay = Math.random() * 2 + 's';
        
        if (particlesContainer) { // Verificar si el contenedor existe
             particlesContainer.appendChild(particle);
        }
        
        // Remover partícula después de la animación
        setTimeout(() => {
            if (particle.parentNode) {
                particle.parentNode.removeChild(particle);
            }
        }, 6000);
    }
    
    if (particlesContainer) { // Solo ejecutar si el contenedor existe
        // Crear partículas periódicamente
        setInterval(createParticle, 2000);
        
        // Crear algunas partículas iniciales
        for (let i = 0; i < 5; i++) {
            setTimeout(createParticle, i * 400);
        }
    }


    // El siguiente bloque de JS para '.user-menu .dropdown-toggle'
    // YA NO SE APLICARÁ al enlace principal del usuario si se quitaron las clases/atributos del HTML.
    // Se deja aquí por si tienes OTROS dropdowns que usen esta estructura.
    const userDropdown = document.querySelector('.user-menu .dropdown-toggle'); // Intentará encontrar otros toggles
    const userDropdownMenu = document.querySelector('.user-menu .dropdown-menu'); // Aún puede encontrar el ul si es el único
    
    if (userDropdown && userDropdownMenu) {
        userDropdown.addEventListener('click', function(e) {
            // Si este listener se activa para algún OTRO dropdown-toggle:
            e.preventDefault(); // Prevenir acción por defecto (importante para toggles que son '#')
            e.stopPropagation();
            
            const isOpen = userDropdownMenu.classList.contains('show');
            
            if (isOpen) {
                userDropdownMenu.classList.remove('show');
                userDropdownMenu.style.zIndex = '';
            } else {
                document.querySelectorAll('.dropdown-menu.show').forEach(menu => {
                    menu.classList.remove('show');
                });
                
                userDropdownMenu.classList.add('show');
                userDropdownMenu.style.zIndex = '1055';
                userDropdownMenu.style.position = 'absolute';
                userDropdownMenu.style.display = 'block';
            }
        });
    }
});

// Función mejorada para manejar clics en botones del user footer
function handleButtonClick(event, action) {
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
    
    // Solo añadir ripple si el botón es parte del DOM.
    if (button.parentNode) {
      button.appendChild(ripple);
    }
    
    setTimeout(() => {
        if (ripple.parentNode) {
          ripple.remove();
        }
    }, 600);

    // Feedback visual adicional
    button.style.transform = 'scale(0.95)';
    setTimeout(() => {
        button.style.transform = '';
    }, 150);

    // Para el logout, mostrar confirmación
    if (action === 'logout') {
        event.preventDefault(); 
        
        Swal.fire({
            title: '¿Cerrar Sesión?',
            text: '¿Estás seguro de que quieres cerrar tu sesión?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#e83e8c',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Sí, cerrar sesión',
            cancelButtonText: 'Cancelar',
            background: 'linear-gradient(135deg, rgba(255, 255, 255, 0.95), rgba(252, 228, 236, 0.95))',
            customClass: {
                popup: 'swal-popup-pink'
            },
            zIndex: 1060 
        }).then((result) => {
            if (result.isConfirmed) {
                document.body.style.transition = 'opacity 0.5s ease-out';
                document.body.style.opacity = '0';
                
                setTimeout(() => {
                    window.location.href = '../controllers/logout.php';
                }, 500);
            }
        });
    }
    // Para 'perfil', si se clickea el botón DENTRO del dropdown (ahora oculto), no hay event.preventDefault(),
    // por lo que el href del botón funcionaría.
}

// Añadir animaciones CSS para el dropdown
const style = document.createElement('style');
style.textContent = `
    @keyframes fadeInDown {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes fadeOutUp {
        from {
            opacity: 1;
            transform: translateY(0);
        }
        to {
            opacity: 0;
            transform: translateY(-10px);
        }
    }

    .swal-popup-pink {
        border: 2px solid rgba(232, 62, 140, 0.3) !important;
        border-radius: 15px !important;
    }

    .dropdown-menu.show { /* Si algún dropdown se muestra */
        animation: fadeInDown 0.3s ease-out !important;
    }
`;
document.head.appendChild(style);
</script>