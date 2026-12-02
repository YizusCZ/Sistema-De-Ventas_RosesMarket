# Roses Market — Sistema de Ventas (POS) e Inventario

Aplicación web empresarial para **Punto de Venta (POS)**, control de inventario, compras a proveedores, facturación PDF y administración de personal y clientes, desarrollada en **PHP** y **Microsoft SQL Server**.

---

## Stack Tecnológico

<p align="left">
  <img src="https://img.shields.io/badge/PHP_8.3-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.3" />
  <img src="https://img.shields.io/badge/Microsoft_SQL_Server-CC2927?style=for-the-badge&logo=microsoftsqlserver&logoColor=white" alt="Microsoft SQL Server" />
  <img src="https://img.shields.io/badge/Docker-2496ED?style=for-the-badge&logo=docker&logoColor=white" alt="Docker" />
  <img src="https://img.shields.io/badge/Apache-D22128?style=for-the-badge&logo=apache&logoColor=white" alt="Apache" />
  <img src="https://img.shields.io/badge/Bootstrap_5-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white" alt="Bootstrap 5" />
  <img src="https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black" alt="JavaScript" />
  <img src="https://img.shields.io/badge/Chart.js-FF6384?style=for-the-badge&logo=chartdotjs&logoColor=white" alt="Chart.js" />
  <img src="https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white" alt="HTML5" />
  <img src="https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css3&logoColor=white" alt="CSS3" />
</p>

- **Backend:** PHP 8.3 (`PDO` + driver `sqlsrv` / `pdo_sqlsrv`), Composer (`tecnickcom/tcpdf`).
- **Base de Datos:** Microsoft SQL Server 2022 (`SistemaVentas` con Procedimientos Almacenados, Vistas, Funciones escalares y Triggers de validación y auditoría).
- **Frontend:** AdminLTE 4, Bootstrap 5, JavaScript (ES6+), Chart.js, SweetAlert2 y sistema de diseño responsivo (`public/css/roses-theme.css`).
- **Infraestructura:** Docker (Apache/PHP + SQL Server).

---

## Funcionalidades Principales

- **Módulo de Caja y Punto de Venta (POS):** ventas de contado y crédito (validando límite y saldo disponible), tabla temporal de carrito (`Temp_Ventas`), cálculo automático de **IVA** e **IEPS**, aplicación de promociones y tarifas por volumen (*Menudeo*, *Medio Mayoreo* y *Mayoreo*).
- **Facturación, Devoluciones y Reportes:** generación de facturas y reportes exportables en **PDF** (`TCPDF`) y **CSV**, historial de ventas y devoluciones totales o parciales con trazabilidad en bitácora.
- **Gestión de Almacén y Compras:** catálogo de productos y categorías, alertas de bajo stock (`< 10`), fechas de caducidad, compras a proveedores con actualización automática de existencias y costos, y bitácoras de auditoría.
- **Administración de Personal y Clientes:** catálogo maestro de personas con búsqueda por código postal (`codigosPostales`), gestión de empleados, usuarios con control de acceso por roles (`Administrador` / `Cajero`), y modales de consulta detallada.
- **Dashboard Ejecutivo:** indicadores clave en tiempo real con contadores animados, tendencia de ingresos de los últimos 6 meses, top productos más vendidos, distribución por categoría y clientes frecuentes.

---

## Capturas de Pantalla

> *Nota: Los datos mostrados en las capturas son completamente ficticios y fueron generados únicamente con fines de demostración.*

### Inicio de Sesión
![Inicio de Sesión](docs/screenshots/login.png)

### Dashboard Ejecutivo y Analítica
![Dashboard Principal](docs/screenshots/dashboard.png)
![Gráficas y Resumen](docs/screenshots/dashboard_graficas.png)

### Punto de Venta (Nueva Venta)
![Nueva Venta POS](docs/screenshots/nueva_venta.png)

### Gestión de Productos, Clientes y Empleados
![Gestión de Productos](docs/screenshots/productos.png)
![Gestión de Clientes](docs/screenshots/clientes.png)
![Gestión de Empleados](docs/screenshots/empleados.png)
![Modal de Detalles de Empleado](docs/screenshots/empleados_modal.png)

---

## Instalación y Puesta en Marcha

### 1. Clonar el repositorio e instalar dependencias PHP
```bash
git clone https://github.com/YizusCZ/Sistema-De-Ventas_RosesMarket.git
cd Sistema-De-Ventas_RosesMarket
composer install
```

### 2. Configurar variables de entorno
Crea tu archivo `.env` a partir de `.env.example` con tus credenciales locales (nunca subas `.env` al repositorio):

```bash
cp .env.example .env
```

Contenido de ejemplo en `.env.example`:
```env
DB_HOST=localhost
DB_PORT=1433
DB_NAME=SistemaVentas
DB_USER=tu_usuario_sql
DB_PASS=TuPasswordSeguro123!
```

### 3. Base de datos (Microsoft SQL Server)
Ejecuta los scripts de la carpeta `DB/` en tu instancia de SQL Server para crear la base de datos `SistemaVentas`, tablas, vistas, funciones, triggers y procedimientos almacenados (iniciando por `DB/main.sql`).

Para pruebas locales puedes insertar un usuario de ejemplo en la tabla `Usuarios` (después de registrar su `Persona` y `Empleado`):
```sql
-- Ejemplo con datos ficticios
INSERT INTO Usuarios (idEmpleado, Usuario, Password, Rol, ImagenPerfil)
VALUES (1, 'usuario_demo', 'CambiarPassword123!', 'Administrador', '../public/images/default-avatar.png');
```

### 4. Ejecutar el servidor web
Asegúrate de tener PHP 8.3+ con las extensiones `sqlsrv` y `pdo_sqlsrv` (o utiliza Docker con Apache/PHP + SQL Server) apuntando a la raíz del proyecto y abre en tu navegador:

```text
http://localhost:8080/public/pagina_login.php
```

---

## Estructura del Proyecto

```text
Sistema-De-Ventas_RosesMarket/
├── config.php                 # Carga de .env y conexión PDO (sqlsrv)
├── composer.json              # Dependencias (tecnickcom/tcpdf)
├── .env.example               # Plantilla segura de variables de entorno
├── DB/                        # Scripts SQL (tablas, SPs, vistas, triggers)
├── controllers/               # Controladores de autenticación (login/logout)
├── docs/screenshots/          # Capturas de pantalla para documentación
├── libs/                      # Librerías auxiliares
└── public/                    # Vistas, APIs internas, assets y tema CSS
    ├── css/roses-theme.css    # Sistema de diseño unificado (Slate & Índigo)
    ├── images/                # Recursos gráficos
    ├── templates/             # Plantilla AdminLTE 4 / Bootstrap 5
    └── *.php                  # Módulos del sistema (POS, almacén, caja, etc.)
```
