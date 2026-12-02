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
.stats-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
}
.stats-icon.bg-info { background-color: #0284c7 !important; }
.stats-icon.bg-success { background-color: #059669 !important; }
.stats-icon.bg-warning { background-color: #d97706 !important; }
.stats-icon.bg-danger { background-color: #dc2626 !important; }

.chart-card .card-header { padding: 14px 20px; }
.chart-card .card-title { font-weight: 700; font-size: 1rem; margin: 0; display: flex; align-items: center; gap: 8px; }
.chart-card .card-body { padding: 18px 20px; }

.enhanced-list .list-group-item {
    border: 1px solid #e2e8f0;
    margin-bottom: 6px;
    border-radius: 8px;
}

.quick-access-btn {
    padding: 10px 16px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin: 4px;
}

.enhanced-alert {
    background: #fef2f2;
    border: 1px solid #fecaca;
    border-radius: 8px;
    color: #991b1b;
    padding: 14px 18px;
    margin-bottom: 20px;
}
</style>

<div class="dashboard-container">
    <div class="container-fluid">
        <?php if ($error_dashboard): ?>
            <div class="enhanced-alert fade-in-up">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($error_dashboard); ?>
            </div>
        <?php endif; ?>

        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="stats-card fade-in-up">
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
                <div class="stats-card fade-in-up">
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
                <div class="stats-card fade-in-up">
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
                <div class="stats-card fade-in-up">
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
                <div class="chart-card">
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
                <div class="chart-card">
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
                <div class="chart-card">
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
                
                <div class="chart-card mt-4">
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
                                    if(isset($conn)) {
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
                <div class="chart-card">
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
                                <span class="badge bg-primary">$<?php echo number_format($stats['venta_maxima'], 2, '.', ','); ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Venta Mínima Registrada
                                <span class="badge bg-primary">$<?php echo number_format($stats['venta_minima'], 2, '.', ','); ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Promedio por Venta
                                <span class="badge bg-primary">$<?php echo number_format($stats['venta_promedio'], 2, '.', ','); ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Productos con Bajo Stock (&lt;10)
                                <span class="badge bg-primary"><?php echo number_format($stats['productos_bajo_stock'], 0, '', ','); ?></span>
                            </li>
                        </ul>
                    </div>
                </div>
                
                <div class="chart-card mt-4">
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
                                <span class="badge bg-primary"><?php echo $clienteTop['NumeroCompras']; ?> compras</span>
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
                <div class="quick-access-card">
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
    const ctxSales = document.getElementById('salesChart');
    if (ctxSales) {
        new Chart(ctxSales, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($ventas_ultimos_meses_labels); ?>,
                datasets: [{
                    label: 'Ingresos por Ventas',
                    data: <?php echo json_encode($ventas_ultimos_meses_data); ?>,
                    borderColor: '#4f46e5',
                    backgroundColor: 'rgba(79, 70, 229, 0.1)',
                    fill: true,
                    tension: 0.4,
                    borderWidth: 3,
                    pointBackgroundColor: '#4f46e5',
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
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: 'rgba(79, 70, 229, 0.9)',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: '#4f46e5',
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
                        grid: { color: 'rgba(79, 70, 229, 0.1)' },
                        ticks: {
                            color: '#6c757d',
                            callback: function(value) {
                                return '$' + value.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                            }
                        }
                    },
                    x: {
                        grid: { color: 'rgba(79, 70, 229, 0.1)' },
                        ticks: { color: '#6c757d' }
                    }
                }
            }
        });
    }

    const ctxCategories = document.getElementById('productCategoriesChart');
    if (ctxCategories) {
        new Chart(ctxCategories, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($productos_por_categoria_labels); ?>,
                datasets: [{
                    label: 'Productos por Categoría',
                    data: <?php echo json_encode($productos_por_categoria_data); ?>,
                    backgroundColor: [
                        'rgba(79, 70, 229, 0.85)',
                        'rgba(13, 148, 136, 0.85)',
                        'rgba(2, 132, 199, 0.85)',
                        'rgba(245, 158, 11, 0.85)',
                        'rgba(99, 102, 241, 0.85)',
                        'rgba(16, 185, 129, 0.85)',
                        'rgba(100, 116, 139, 0.85)'
                    ],
                    borderColor: '#fff',
                    borderWidth: 3,
                    hoverOffset: 10
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { padding: 20, usePointStyle: true, color: '#6c757d' }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(79, 70, 229, 0.9)',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: '#4f46e5',
                        borderWidth: 1,
                        cornerRadius: 10
                    }
                }
            }
        });
    }

    const ctxTopProducts = document.getElementById('topProductsChart');
    if (ctxTopProducts && <?php echo json_encode(!empty($top_productos_labels)); ?>) {
        new Chart(ctxTopProducts, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($top_productos_labels); ?>,
                datasets: [{
                    label: 'Cantidad Vendida',
                    data: <?php echo json_encode($top_productos_data); ?>,
                    backgroundColor: [
                        'rgba(79, 70, 229, 0.85)',
                        'rgba(13, 148, 136, 0.85)',
                        'rgba(2, 132, 199, 0.85)',
                        'rgba(245, 158, 11, 0.85)',
                        'rgba(99, 102, 241, 0.85)'
                    ],
                    borderColor: [
                        '#4f46e5',
                        '#0d9488',
                        '#0284c7',
                        '#f59e0b',
                        '#6366f1'
                    ],
                    borderWidth: 2,
                    borderRadius: 8,
                    borderSkipped: false
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: 'rgba(79, 70, 229, 0.9)',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: '#4f46e5',
                        borderWidth: 1,
                        cornerRadius: 10
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        grid: { color: 'rgba(79, 70, 229, 0.1)' },
                        ticks: { color: '#6c757d' }
                    },
                    y: {
                        grid: { display: false },
                        ticks: { color: '#6c757d' }
                    }
                }
            }
        });
    } else if (ctxTopProducts) {
        const canvasContainer = ctxTopProducts.parentElement;
        const noDataMessage = document.createElement('p');
        noDataMessage.textContent = 'No hay suficientes datos de ventas de productos para mostrar el gráfico.';
        noDataMessage.className = 'text-center text-muted p-3';
        canvasContainer.insertBefore(noDataMessage, ctxTopProducts);
        ctxTopProducts.style.display = 'none';
    }

    function animateNumbers() {
        document.querySelectorAll('.stats-number').forEach(element => {
            const rawValueString = element.dataset.value;
            if (typeof rawValueString === 'undefined') return;
            const rawValue = parseFloat(rawValueString);
            if (isNaN(rawValue)) return;

            const isCurrency = element.textContent.trim().startsWith('$');
            const target = rawValue;
            const duration = 1200;
            let startTime = null;

            function animationStep(currentTime) {
                if (startTime === null) startTime = currentTime;
                const elapsedTime = currentTime - startTime;
                const progress = Math.min(elapsedTime / duration, 1);
                const currentValue = progress * target;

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

    setTimeout(animateNumbers, 300);
});
</script>

<?php
include_once 'layout_footer.php';
?>