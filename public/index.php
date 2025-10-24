<?php
session_start();
include_once '../config.php'; 

if (!isset($_SESSION['usuario'])) {
    header('Location: pagina_login.php');
    exit();
}

$nombreUsuario = $_SESSION['usuario'] ?? 'Usuario';
$rolUsuario = $_SESSION['rol'] ?? 'Rol no definido';
$imagenUsuario = $_SESSION['ruta_imagen_usuario'] ?? '../public/images/default-avatar.png';
if (!file_exists($imagenUsuario) || empty($_SESSION['ruta_imagen_usuario'])) {
    $imagenUsuario = '../public/images/default-avatar.png';
}
$logoEmpresaSmall = $_SESSION['ruta_logo_small'] ?? '../public/images/logo.png';
$logoEmpresaText = "Roses Market";

$paginaTitulo = "Dashboard";
$breadcrumbActual = "Dashboard";

// --- OBTENCIÓN DE DATOS PARA EL DASHBOARD ---
$stats = [
    'total_productos' => 0,
    'total_clientes' => 0,
    'total_ventas_mes_actual' => 0,
    'ingresos_mes_actual' => 0.0, // Asegurar que sea float
    'productos_caducados' => 0,
    'productos_bajo_stock' => 0,
    'venta_maxima' => 0.0, // Asegurar que sea float
    'venta_minima' => 0.0, // Asegurar que sea float
    'venta_promedio' => 0.0, // Asegurar que sea float
];

$ventas_ultimos_meses_labels = [];
$ventas_ultimos_meses_data = [];
$productos_por_categoria_labels = [];
$productos_por_categoria_data = [];
$top_productos_labels = [];
$top_productos_data = [];
$clientes_top_compradores = [];

$error_dashboard = null;

if (isset($conn)) {
    try {
        // Tarjetas de resumen
        $stmt = $conn->query("SELECT COUNT(*) FROM Productos");
        $stats['total_productos'] = (int)$stmt->fetchColumn();

        $stmt = $conn->query("SELECT COUNT(*) FROM Clientes");
        $stats['total_clientes'] = (int)$stmt->fetchColumn();

        $stmt = $conn->query("SELECT COUNT(*) FROM Ventas WHERE MONTH(Fecha) = MONTH(GETDATE()) AND YEAR(Fecha) = YEAR(GETDATE())");
        $stats['total_ventas_mes_actual'] = (int)$stmt->fetchColumn();

        $stmt = $conn->query("SELECT ISNULL(SUM(Total), 0) FROM Ventas WHERE MONTH(Fecha) = MONTH(GETDATE()) AND YEAR(Fecha) = YEAR(GETDATE())");
        $stats['ingresos_mes_actual'] = (float)$stmt->fetchColumn(); // Correcto, ya es float
        
        $stmt = $conn->query("SELECT COUNT(*) FROM Productos WHERE Stock < 10");
        $stats['productos_bajo_stock'] = (int)$stmt->fetchColumn();

        $stmt = $conn->query("SELECT MAX(Total) AS VentaMaxima, MIN(Total) AS VentaMinima, AVG(Total) AS VentaPromedio FROM Ventas");
        $venta_stats_row = $stmt->fetch(PDO::FETCH_ASSOC); // Renombrado para evitar confusión
        if ($venta_stats_row) {
            $stats['venta_maxima'] = (float)($venta_stats_row['VentaMaxima'] ?? 0);
            $stats['venta_minima'] = (float)($venta_stats_row['VentaMinima'] ?? 0);
            $stats['venta_promedio'] = (float)($venta_stats_row['VentaPromedio'] ?? 0);
        }

        // Datos para gráfico de ventas últimos 6 meses
        $stmt = $conn->query("
            SELECT FORMAT(Fecha, 'yyyy-MM') AS AnioMes, SUM(Total) AS TotalMes
            FROM Ventas
            WHERE Fecha >= DATEADD(month, -5, DATEFROMPARTS(YEAR(GETDATE()), MONTH(GETDATE()), 1)) 
            AND Fecha < DATEADD(month, 1, DATEFROMPARTS(YEAR(GETDATE()), MONTH(GETDATE()), 1)) 
            GROUP BY FORMAT(Fecha, 'yyyy-MM')
            ORDER BY AnioMes ASC
        ");
        $ventas_data_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Inicializar los últimos 6 meses con 0 ventas
        $meses_completos = [];
        for ($i = 5; $i >= 0; $i--) {
            $mes_iteracion = date('Y-m', strtotime("-$i months", strtotime(date('Y-m-01'))));
            $meses_completos[$mes_iteracion] = 0.0;
        }
        // Llenar con datos reales
        foreach($ventas_data_raw as $row){
            if (isset($meses_completos[$row['AnioMes']])) {
                $meses_completos[$row['AnioMes']] = (float)$row['TotalMes'];
            }
        }
        $ventas_ultimos_meses_labels = array_keys($meses_completos);
        $ventas_ultimos_meses_data = array_values($meses_completos);

        // Datos para gráfico de productos por categoría
        $stmt = $conn->query("
            SELECT C.Nombre AS NombreCategoria, COUNT(P.idProducto) AS CantidadProductos
            FROM Productos P
            INNER JOIN Categorias C ON P.idCategoria = C.idCategoria
            GROUP BY C.idCategoria, C.Nombre
            ORDER BY CantidadProductos DESC
        ");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $productos_por_categoria_labels[] = $row['NombreCategoria'];
            $productos_por_categoria_data[] = (int)$row['CantidadProductos'];
        }

        // Datos para gráfico de Top 5 productos más vendidos
        $stmt = $conn->query("
            SELECT TOP 5 P.Nombre, SUM(DV.Cantidad) AS TotalVendido
            FROM DetalleVenta DV
            INNER JOIN Productos P ON DV.idProducto = P.idProducto
            GROUP BY P.idProducto, P.Nombre 
            ORDER BY TotalVendido DESC
        ");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $top_productos_labels[] = $row['Nombre'];
            $top_productos_data[] = (int)$row['TotalVendido'];
        }
        
        // Clientes con más compras
        $stmt = $conn->query("
            SELECT * FROM clientesMasCompras
        "); // Asumiendo que 'clientesMasCompras' es una VISTA o Tabla que ya calcula esto.
        $clientes_top_compradores = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        $error_dashboard = "Error al obtener datos para el dashboard: " . $e->getMessage();
        error_log("Dashboard PDOException (index.php): " . $e->getMessage());
    }
} else {
    $error_dashboard = "Error de conexión a la base de datos. Verifique la configuración.";
    error_log("Dashboard (index.php): Error de conexión - \$conn no está definido.");
}

include_once 'layout_header.php';
?>

<style>
/* Estilos mejorados para el dashboard */
.dashboard-container {
    background: linear-gradient(135deg, rgba(248, 215, 218, 0.1), rgba(245, 194, 199, 0.1));
    min-height: calc(100vh - 120px); /* Ajustar según altura de header/footer */
    padding: 20px 0;
}

/* Tarjetas de estadísticas mejoradas */
.stats-card {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.95), rgba(252, 228, 236, 0.95));
    border: none;
    border-radius: 20px;
    box-shadow: 0 8px 25px rgba(232, 62, 140, 0.15);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
    backdrop-filter: blur(10px);
}

.stats-card::before {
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
    opacity: 0;
    transition: opacity 0.3s ease;
}

.stats-card:hover::before {
    opacity: 1;
}

.stats-card:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 15px 40px rgba(232, 62, 140, 0.25);
}

.stats-card .card-body {
    padding: 25px;
    position: relative;
    z-index: 2;
}

.stats-icon {
    width: 70px;
    height: 70px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    color: white;
    margin-bottom: 15px;
    position: relative;
    overflow: hidden;
}

.stats-icon::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: radial-gradient(circle at 30% 30%, rgba(255, 255, 255, 0.3), transparent 70%);
    animation: iconShimmer 3s ease-in-out infinite;
}

@keyframes iconShimmer {
    0%, 100% { opacity: 0.3; }
    50% { opacity: 0.8; }
}

.stats-icon.bg-info { background: linear-gradient(135deg, #17a2b8, #138496); }
.stats-icon.bg-success { background: linear-gradient(135deg, #28a745, #1e7e34); }
.stats-icon.bg-warning { background: linear-gradient(135deg, #ffc107, #e0a800); }
.stats-icon.bg-danger { background: linear-gradient(135deg, #dc3545, #c82333); }

.stats-number {
    font-size: 2.5rem;
    font-weight: 700;
    color: #e83e8c;
    margin: 0;
    text-shadow: 0 2px 4px rgba(232, 62, 140, 0.2);
}

.stats-label {
    font-size: 1rem;
    color: #6c757d;
    font-weight: 500;
    margin: 0;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.stats-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #e83e8c;
    text-decoration: none;
    font-weight: 500;
    margin-top: 15px;
    padding: 8px 15px;
    border-radius: 20px;
    background: rgba(232, 62, 140, 0.1);
    transition: all 0.3s ease;
}

.stats-link:hover {
    background: rgba(232, 62, 140, 0.2);
    color: #c71585;
    transform: translateX(5px);
}

/* Tarjetas de gráficos mejoradas */
.chart-card {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.98), rgba(252, 228, 236, 0.98));
    border: none;
    border-radius: 20px;
    box-shadow: 0 10px 30px rgba(232, 62, 140, 0.1);
    backdrop-filter: blur(15px);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.chart-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #e83e8c, #f8bbd9, #e83e8c);
    background-size: 200% 100%;
    animation: gradientShift 3s ease-in-out infinite;
}

@keyframes gradientShift {
    0%, 100% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
}

/* :hover para .chart-card ya está definido en el script, se puede quitar de CSS si se prefiere solo JS */
/* .chart-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 40px rgba(232, 62, 140, 0.2);
} */

.chart-card .card-header {
    background: transparent;
    border-bottom: 1px solid rgba(232, 62, 140, 0.2);
    padding: 20px 25px;
}

.chart-card .card-title {
    color: #e83e8c;
    font-weight: 600;
    font-size: 1.2rem;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.chart-card .card-body {
    padding: 25px;
}

/* Lista mejorada */
.enhanced-list {
    background: transparent;
    border: none;
}

.enhanced-list .list-group-item {
    background: rgba(255, 255, 255, 0.7);
    border: 1px solid rgba(232, 62, 140, 0.1);
    margin-bottom: 8px;
    border-radius: 12px;
    transition: all 0.3s ease;
    backdrop-filter: blur(5px);
}

.enhanced-list .list-group-item:hover {
    background: rgba(232, 62, 140, 0.1);
    transform: translateX(5px);
    box-shadow: 0 5px 15px rgba(232, 62, 140, 0.2);
}

.enhanced-list .badge {
    background: linear-gradient(45deg, #e83e8c, #f8bbd9) !important; /* !important para sobreescribir BS */
    color: white;
    font-weight: 500;
    padding: 8px 12px;
    border-radius: 20px;
    box-shadow: 0 2px 8px rgba(232, 62, 140, 0.3);
}

/* Tabla mejorada */
.enhanced-table {
    background: transparent;
    border-radius: 15px;
    overflow: hidden; /* Para que el border-radius afecte a la tabla interna */
    box-shadow: 0 5px 15px rgba(232, 62, 140, 0.1);
}

.enhanced-table thead th {
    background: linear-gradient(135deg, #e83e8c, #f8bbd9);
    color: white;
    border: none;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: 15px;
}

.enhanced-table tbody tr {
    transition: all 0.3s ease;
    background: rgba(255, 255, 255, 0.8); /* Fondo ligeramente transparente para las filas */
}

.enhanced-table tbody tr:hover {
    background: rgba(232, 62, 140, 0.1); /* Color de hover */
    transform: scale(1.01); /* Ligero zoom al pasar el mouse */
}

.enhanced-table tbody td {
    border: none; /* Quitar bordes de celdas */
    padding: 12px 15px;
    vertical-align: middle;
}

/* Botones de acceso rápido mejorados */
.quick-access-card {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.95), rgba(252, 228, 236, 0.95));
    border: none;
    border-radius: 20px;
    box-shadow: 0 8px 25px rgba(232, 62, 140, 0.15);
    backdrop-filter: blur(10px);
}

.quick-access-btn {
    background: linear-gradient(45deg, #e83e8c, #f8bbd9);
    border: none;
    border-radius: 25px; /* Más redondeado */
    padding: 12px 20px;
    color: white;
    font-weight: 500;
    text-decoration: none;
    display: inline-flex; /* Para alinear ícono y texto */
    align-items: center;
    gap: 8px; /* Espacio entre ícono y texto */
    margin: 5px;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden; /* Para el efecto de brillo */
}

.quick-access-btn::before { /* Efecto de brillo al pasar el mouse */
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
    transition: left 0.5s;
}

.quick-access-btn:hover::before {
    left: 100%;
}

.quick-access-btn:hover {
    transform: translateY(-3px) scale(1.05); /* Efecto de elevación y escala */
    box-shadow: 0 10px 25px rgba(232, 62, 140, 0.4); /* Sombra más pronunciada */
    color: white; /* Asegurar color de texto en hover */
    text-decoration: none; /* Quitar subrayado */
}

.quick-access-btn:active { /* Efecto al hacer clic */
    transform: translateY(-1px) scale(1.02);
}


/* Alertas mejoradas */
.enhanced-alert {
    background: linear-gradient(135deg, rgba(220, 53, 69, 0.1), rgba(248, 215, 218, 0.2));
    border: 1px solid rgba(220, 53, 69, 0.3);
    border-radius: 15px;
    color: #721c24; /* Color de texto oscuro para contraste */
    padding: 20px;
    margin-bottom: 25px;
    backdrop-filter: blur(10px); /* Efecto de vidrio esmerilado */
}

/* Efectos de partículas para el dashboard */
.dashboard-particles {
    position: fixed; /* O absolute si está dentro de un contenedor relativo */
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    pointer-events: none; /* Para que no interfiera con clics */
    z-index: 1; /* Detrás del contenido principal si es necesario, o encima si es un overlay */
}

.dashboard-particle {
    position: absolute;
    width: 2px;
    height: 2px;
    background: #e83e8c; /* Color de las partículas */
    border-radius: 50%;
    opacity: 0.6;
    animation: dashboardFloat 8s linear infinite;
}

@keyframes dashboardFloat {
    0% {
        transform: translateY(100vh) translateX(0) rotate(0deg);
        opacity: 0;
    }
    10% {
        opacity: 0.6;
    }
    90% {
        opacity: 0.6;
    }
    100% {
        transform: translateY(-10px) translateX(50px) rotate(360deg); /* Ajustar para variedad */
        opacity: 0;
    }
}


/* Responsive improvements */
@media (max-width: 768px) {
    .stats-card {
        margin-bottom: 20px;
    }
    
    .stats-number {
        font-size: 2rem;
    }
    
    .chart-card {
        margin-bottom: 20px;
    }
    
    .quick-access-btn {
        width: 100%; /* Botones ocupan todo el ancho en móviles */
        justify-content: center; /* Centrar contenido del botón */
        margin: 5px 0; /* Ajustar margen */
    }
}

/* Animaciones de entrada */
.fade-in-up {
    animation: fadeInUp 0.6s ease-out;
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

.fade-in-left {
    animation: fadeInLeft 0.6s ease-out;
}

@keyframes fadeInLeft {
    from {
        opacity: 0;
        transform: translateX(-30px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.fade-in-right {
    animation: fadeInRight 0.6s ease-out;
}

@keyframes fadeInRight {
    from {
        opacity: 0;
        transform: translateX(30px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}
</style>

<div class="dashboard-container">
    <div class="dashboard-particles" id="dashboardParticlesContainer"></div> <div class="container-fluid">
        <?php if ($error_dashboard): ?>
            <div class="enhanced-alert fade-in-up">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($error_dashboard); ?>
            </div>
        <?php endif; ?>

        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="stats-card fade-in-up" style="animation-delay: 0.1s;">
                    <div class="card-body text-center">
                        <div class="stats-icon bg-info mx-auto">
                            <i class="bi bi-box-seam"></i>
                        </div>
                        <h3 class="stats-number" data-value="<?php echo htmlspecialchars($stats['total_productos']); ?>">
                            <?php echo number_format($stats['total_productos'], 0, '', ','); ?>
                        </h3>
                        <p class="stats-label">Productos Totales</p>
                        <a href="productos.php" class="stats-link">
                            <span>Ver detalles</span>
                            <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="stats-card fade-in-up" style="animation-delay: 0.2s;">
                    <div class="card-body text-center">
                        <div class="stats-icon bg-success mx-auto">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <h3 class="stats-number" data-value="<?php echo htmlspecialchars($stats['total_clientes']); ?>">
                            <?php echo number_format($stats['total_clientes'], 0, '', ','); ?>
                        </h3>
                        <p class="stats-label">Clientes Registrados</p>
                        <a href="clientes.php" class="stats-link">
                            <span>Ver detalles</span>
                            <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="stats-card fade-in-up" style="animation-delay: 0.3s;">
                    <div class="card-body text-center">
                        <div class="stats-icon bg-warning mx-auto">
                            <i class="bi bi-cart-check-fill"></i>
                        </div>
                         <h3 class="stats-number" data-value="<?php echo htmlspecialchars($stats['total_ventas_mes_actual']); ?>">
                            <?php echo number_format($stats['total_ventas_mes_actual'], 0, '', ','); ?>
                        </h3>
                        <p class="stats-label">Ventas (Mes Actual)</p>
                        <a href="ventas_historial.php" class="stats-link">
                            <span>Ver detalles</span>
                            <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="stats-card fade-in-up" style="animation-delay: 0.4s;">
                    <div class="card-body text-center">
                        <div class="stats-icon bg-danger mx-auto">
                            <i class="bi bi-cash-coin"></i>
                        </div>
                        <h3 class="stats-number" data-value="<?php echo htmlspecialchars($stats['ingresos_mes_actual']); ?>">
                            $<?php echo number_format($stats['ingresos_mes_actual'], 2, '.', ','); ?>
                        </h3>
                        <p class="stats-label">Ingresos (Mes Actual)</p>
                        <a href="ventas_historial.php" class="stats-link">
                            <span>Ver detalles</span>
                            <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-lg-7 mb-4">
                <div class="chart-card fade-in-left">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="bi bi-graph-up"></i>
                            Ventas de los Últimos 6 Meses
                        </h3>
                    </div>
                    <div class="card-body">
                        <canvas id="salesChart" style="height: 300px;"></canvas>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-5 mb-4">
                <div class="chart-card fade-in-right">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="bi bi-pie-chart-fill"></i>
                            Productos por Categoría
                        </h3>
                    </div>
                    <div class="card-body">
                        <canvas id="productCategoriesChart" style="height: 300px;"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-lg-7 mb-4">
                <div class="chart-card fade-in-left" style="animation-delay: 0.2s;">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="bi bi-bar-chart-line-fill"></i>
                            Top 5 Productos Más Vendidos
                        </h3>
                    </div>
                    <div class="card-body">
                        <canvas id="topProductsChart" style="height: 280px;"></canvas>
                    </div>
                </div>
                
                <div class="chart-card mt-4 fade-in-left" style="animation-delay: 0.3s;">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="bi bi-lightning-charge-fill"></i>
                            Productos con Bajo Stock (&lt;10 unidades)
                        </h3>
                    </div>
                    <div class="card-body p-0"> <div class="enhanced-table">
                            <table class="table table-sm mb-0"> <thead>
                                    <tr>
                                        <th>Producto</th>
                                        <th class="text-end">Stock Actual</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    if(isset($conn)) { // Re-chequeo por si acaso, aunque ya está arriba
                                        $stmtBajoStock = $conn->query("SELECT Nombre, Stock FROM Productos WHERE Stock < 10 ORDER BY Stock ASC");
                                        $productosBajo = $stmtBajoStock->fetchAll(PDO::FETCH_ASSOC);
                                        if (count($productosBajo) > 0) {
                                            foreach($productosBajo as $pBajo) {
                                                echo "<tr><td>" . htmlspecialchars($pBajo['Nombre']) . "</td><td class='text-end fw-bold text-danger'>" . $pBajo['Stock'] . "</td></tr>";
                                            }
                                        } else {
                                            echo "<tr><td colspan='2' class='text-center text-muted p-3'>No hay productos con bajo stock.</td></tr>";
                                        }
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5 mb-4">
                <div class="chart-card fade-in-right" style="animation-delay: 0.2s;">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="bi bi-calculator-fill"></i>
                            Estadísticas Generales de Ventas
                        </h3>
                    </div>
                    <div class="card-body">
                        <ul class="enhanced-list list-group">
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Venta Máxima Registrada
                                <span class="badge">$<?php echo number_format($stats['venta_maxima'], 2, '.', ','); ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Venta Mínima Registrada
                                <span class="badge">$<?php echo number_format($stats['venta_minima'], 2, '.', ','); ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Promedio por Venta
                                <span class="badge">$<?php echo number_format($stats['venta_promedio'], 2, '.', ','); ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Productos con Bajo Stock (&lt;10)
                                <span class="badge"><?php echo number_format($stats['productos_bajo_stock'], 0, '', ','); ?></span>
                            </li>
                        </ul>
                    </div>
                </div>
                
                <div class="chart-card mt-4 fade-in-right" style="animation-delay: 0.3s;">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="bi bi-person-heart"></i>
                            Top Clientes (Por No. Compras)
                        </h3>
                    </div>
                    <div class="card-body p-0"> <?php if (!empty($clientes_top_compradores)): ?>
                        <ul class="enhanced-list list-group list-group-flush"> <?php foreach($clientes_top_compradores as $clienteTop): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?php echo htmlspecialchars($clienteTop['NombreCompleto']); ?>
                                <span class="badge"><?php echo $clienteTop['NumeroCompras']; ?> compras</span>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php else: ?>
                            <p class="text-center text-muted p-3">No hay suficientes datos de compras de clientes.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="quick-access-card fade-in-up" style="animation-delay: 0.4s;">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="bi bi-lightning-fill"></i>
                            Accesos Rápidos
                        </h3>
                    </div>
                    <div class="card-body text-center">
                        <a href="personas.php" class="quick-access-btn">
                            <i class="bi bi-people"></i>
                            <span>Gestionar Personas</span>
                        </a>
                        <a href="usuarios.php" class="quick-access-btn">
                            <i class="bi bi-person-fill-gear"></i>
                            <span>Gestionar Usuarios</span>
                        </a>
                        <a href="categorias.php" class="quick-access-btn">
                            <i class="bi bi-tags-fill"></i>
                            <span>Gestionar Categorías</span>
                        </a>
                        <a href="productos.php" class="quick-access-btn">
                            <i class="bi bi-box-seam"></i>
                            <span>Gestionar Productos</span>
                        </a>
                        <a href="ventas_nueva.php" class="quick-access-btn">
                            <i class="bi bi-cart-plus-fill"></i>
                            <span>Nueva Venta</span>
                        </a>
                        <a href="ventas_historial.php" class="quick-access-btn">
                            <i class="bi bi-receipt-cutoff"></i>
                            <span>Historial de Ventas</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Crear partículas del dashboard
    const particlesContainer = document.getElementById('dashboardParticlesContainer'); // Usar el ID corregido
    if (particlesContainer) {
        function createDashboardParticle() {
            const particle = document.createElement('div');
            particle.className = 'dashboard-particle';
            particle.style.left = Math.random() * 100 + '%';
            particle.style.animationDuration = (Math.random() * 4 + 6) + 's'; // Duración entre 6s y 10s
            particle.style.animationDelay = Math.random() * 2 + 's'; // Retraso aleatorio
            
            particlesContainer.appendChild(particle); // Añadir al contenedor correcto
            
            // Remover la partícula después de que termine su animación para evitar acumulación
            setTimeout(() => {
                if (particle.parentNode) {
                    particle.parentNode.removeChild(particle);
                }
            }, 10000); // Un poco más que la duración máxima de la animación
        }
        
        // Crear partículas periódicamente
        const particleInterval = setInterval(createDashboardParticle, 3000); // Crear una cada 3 segundos
        
        // Crear algunas partículas iniciales
        for (let i = 0; i < 3; i++) { // Reducido para no sobrecargar al inicio
            setTimeout(createDashboardParticle, i * 1000);
        }
    }


    // Gráfico de ventas
    const ctxSales = document.getElementById('salesChart');
    if (ctxSales) {
        new Chart(ctxSales, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($ventas_ultimos_meses_labels); ?>,
                datasets: [{
                    label: 'Ingresos por Ventas',
                    data: <?php echo json_encode($ventas_ultimos_meses_data); ?>,
                    borderColor: '#e83e8c',
                    backgroundColor: 'rgba(232, 62, 140, 0.1)',
                    fill: true,
                    tension: 0.4,
                    borderWidth: 3,
                    pointBackgroundColor: '#e83e8c',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 6,
                    pointHoverRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false // Leyenda ya está implícita en el título del gráfico
                    },
                    tooltip: {
                        backgroundColor: 'rgba(232, 62, 140, 0.9)',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: '#e83e8c',
                        borderWidth: 1,
                        cornerRadius: 10,
                        callbacks: {
                            label: function(context) {
                                return 'Ingresos: $' + context.parsed.y.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(232, 62, 140, 0.1)'
                        },
                        ticks: {
                            color: '#6c757d',
                            callback: function(value) {
                                return '$' + value.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                            }
                        }
                    },
                    x: {
                        grid: {
                            color: 'rgba(232, 62, 140, 0.1)'
                        },
                        ticks: {
                            color: '#6c757d'
                        }
                    }
                }
            }
        });
    }

    // Gráfico de categorías
    const ctxCategories = document.getElementById('productCategoriesChart');
    if (ctxCategories) {
        new Chart(ctxCategories, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($productos_por_categoria_labels); ?>,
                datasets: [{
                    label: 'Productos por Categoría',
                    data: <?php echo json_encode($productos_por_categoria_data); ?>,
                    backgroundColor: [ // Paleta de colores mejorada
                        'rgba(232, 62, 140, 0.8)',  // Rosa principal
                        'rgba(248, 187, 217, 0.8)', // Rosa claro
                        'rgba(255, 105, 180, 0.8)', // Rosa brillante
                        'rgba(199, 21, 133, 0.8)',  // Magenta
                        'rgba(220, 53, 69, 0.8)',   // Rojo claro (Bootstrap danger)
                        'rgba(255, 193, 7, 0.8)',   // Amarillo (Bootstrap warning)
                        'rgba(23, 162, 184, 0.8)'   // Celeste (Bootstrap info)
                    ],
                    borderColor: '#fff', // Borde blanco para separar segmentos
                    borderWidth: 3,
                    hoverOffset: 10 // Cuánto se expande el segmento al pasar el mouse
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom', // Posición de la leyenda
                        labels: {
                            padding: 20, // Espaciado de la leyenda
                            usePointStyle: true, // Usar puntos en lugar de rectángulos
                            color: '#6c757d'
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(232, 62, 140, 0.9)',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: '#e83e8c',
                        borderWidth: 1,
                        cornerRadius: 10
                    }
                }
            }
        });
    }
    
    // Gráfico de top productos
    const ctxTopProducts = document.getElementById('topProductsChart');
    if (ctxTopProducts && <?php echo json_encode(!empty($top_productos_labels)); ?>) {
        new Chart(ctxTopProducts, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($top_productos_labels); ?>,
                datasets: [{
                    label: 'Cantidad Vendida',
                    data: <?php echo json_encode($top_productos_data); ?>,
                    backgroundColor: [ // Usar la misma paleta que categorías para consistencia
                        'rgba(232, 62, 140, 0.8)', 
                        'rgba(248, 187, 217, 0.8)',
                        'rgba(255, 105, 180, 0.8)',
                        'rgba(199, 21, 133, 0.8)',
                        'rgba(220, 53, 69, 0.8)'  
                    ],
                    borderColor: [ // Colores de borde si se desea
                        '#e83e8c',
                        '#f8bbd9',
                        '#ff69b4',
                        '#c71585',
                        '#dc3545'
                    ],
                    borderWidth: 2,
                    borderRadius: 8, // Bordes redondeados para las barras
                    borderSkipped: false // Para que el borderRadius aplique a todos los lados
                }]
            },
            options: {
                indexAxis: 'y', // Gráfico de barras horizontales
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(232, 62, 140, 0.9)',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: '#e83e8c',
                        borderWidth: 1,
                        cornerRadius: 10
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(232, 62, 140, 0.1)'
                        },
                        ticks: {
                            color: '#6c757d'
                        }
                    },
                    y: {
                        grid: {
                            display: false // Ocultar rejilla vertical para un look más limpio
                        },
                        ticks: {
                            color: '#6c757d'
                        }
                    }
                }
            }
        });
    } else if (ctxTopProducts) { // Si el canvas existe pero no hay datos
        const canvasContainer = ctxTopProducts.parentElement;
        const noDataMessage = document.createElement('p');
        noDataMessage.textContent = 'No hay suficientes datos de ventas de productos para mostrar el gráfico.';
        noDataMessage.className = 'text-center text-muted p-3';
        if(canvasContainer && ctxTopProducts.parentNode === canvasContainer){ // Asegurarse que el canvas está dentro
            canvasContainer.insertBefore(noDataMessage, ctxTopProducts);
        } else { // fallback por si la estructura es inesperada
            ctxTopProducts.insertAdjacentElement('afterend', noDataMessage);
        }
        ctxTopProducts.style.display = 'none'; // Ocultar el canvas vacío
    }

    // Efectos de hover mejorados para las tarjetas (ya controlados por CSS, se puede quitar si se prefiere CSS puro)
    // document.querySelectorAll('.stats-card, .chart-card').forEach(card => {
    //     card.addEventListener('mouseenter', function() {
    //         // this.style.transform = 'translateY(-8px) scale(1.02)'; // Ejemplo de cómo se podría hacer en JS
    //     });
        
    //     card.addEventListener('mouseleave', function() {
    //         // this.style.transform = 'translateY(0) scale(1)';
    //     });
    // });

    // Animación de números contadores (CORREGIDA)
    function animateNumbers() {
        document.querySelectorAll('.stats-number').forEach(element => {
            const rawValueString = element.dataset.value;
            if (typeof rawValueString === 'undefined') {
                console.warn('Elemento .stats-number no tiene data-value, omitiendo animación:', element);
                return;
            }

            const rawValue = parseFloat(rawValueString);

            if (isNaN(rawValue)) {
                console.error("Valor inválido en data-value para animación:", rawValueString, element);
                return;
            }

            const isCurrency = element.textContent.trim().startsWith('$');
            const target = rawValue;
            const duration = 1500; // ms
            let startTime = null;

            function animationStep(currentTime) {
                if (startTime === null) {
                    startTime = currentTime;
                }
                const elapsedTime = currentTime - startTime;
                const progress = Math.min(elapsedTime / duration, 1);
                
                let currentValue = progress * target;

                if (isCurrency) {
                    element.textContent = '$' + currentValue.toLocaleString(undefined, {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                } else {
                    element.textContent = Math.floor(currentValue).toLocaleString(undefined, {
                        minimumFractionDigits: 0,
                        maximumFractionDigits: 0
                    });
                }

                if (progress < 1) {
                    requestAnimationFrame(animationStep);
                } else {
                    // Asegurar valor final exacto
                    if (isCurrency) {
                        element.textContent = '$' + target.toLocaleString(undefined, {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });
                    } else {
                        element.textContent = Math.floor(target).toLocaleString(undefined, {
                            minimumFractionDigits: 0,
                            maximumFractionDigits: 0
                        });
                    }
                }
            }
            requestAnimationFrame(animationStep);
        });
    }
    
    setTimeout(animateNumbers, 500); // Iniciar animación después de un breve retraso
});
</script>

<?php
include_once 'layout_footer.php';
?>