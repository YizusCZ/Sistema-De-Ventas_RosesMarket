<?php
$paginaTitulo = $paginaTitulo ?? "Dashboard";
$breadcrumbActual = $breadcrumbActual ?? "Dashboard";
$logoEmpresaText = $logoEmpresaText ?? "Mi Empresa";
$imagenUsuario = $imagenUsuario ?? "../public/images/default-avatar.png";
$nombreUsuario = $nombreUsuario ?? "Usuario Ejemplo";
$rolUsuario = $rolUsuario ?? "Rol Ejemplo";
$logoEmpresaSmall = $logoEmpresaSmall ?? "../public/images/logo.png";
$currentPage = $currentPage ?? basename($_SERVER['PHP_SELF']);

$adminPersonasSubPages = ['personas.php', 'empleados.php', 'usuarios.php', 'registros_empleados.php'];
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
        .brand-image { max-height: 32px; width: auto; }
    </style>
    <link rel="stylesheet" href="../public/css/roses-theme.css" />
    <?php if (isset($estilos_adicionales_pagina) && is_array($estilos_adicionales_pagina)): ?>
        <?php foreach ($estilos_adicionales_pagina as $estilo_url): ?>
            <link rel="stylesheet" href="<?php echo htmlspecialchars($estilo_url); ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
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
                                <i class="nav-icon bi bi-cash-coin"></i><p>Gestión de Caja<i class="nav-arrow bi bi-chevron-right"></i></p>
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
document.addEventListener('DOMContentLoaded', function() {
    const userDropdown = document.querySelector('.user-menu .dropdown-toggle');
    const userDropdownMenu = document.querySelector('.user-menu .dropdown-menu');
    if (userDropdown && userDropdownMenu) {
        userDropdown.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            userDropdownMenu.classList.toggle('show');
        });
    }
});

function handleButtonClick(event, action) {
    if (action === 'logout') {
        event.preventDefault();
        Swal.fire({
            title: '¿Cerrar Sesión?',
            text: '¿Estás seguro de que quieres cerrar tu sesión?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#4f46e5',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Sí, cerrar sesión',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = '../controllers/logout.php';
            }
        });
    }
}
</script>