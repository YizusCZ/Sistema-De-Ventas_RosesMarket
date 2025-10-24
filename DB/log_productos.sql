USE SistemaVentas;
GO

-- VALIDACION DE CONTEXTO
ALTER DATABASE SistemaVentas SET RECURSIVE_TRIGGERS OFF;
GO

-- TABLA DE LOG (REGISTROS DE CAMBIOS)
CREATE TABLE LOG_PRODUCTOS (
    idLog INT PRIMARY KEY IDENTITY,
    idProducto INT NOT NULL FOREIGN KEY REFERENCES Productos(idProducto),
    idEmpleado INT NOT NULL FOREIGN KEY REFERENCES Empleados(idEmpleado),
    Fecha DATE NOT NULL DEFAULT GETDATE(),
    Accion VARCHAR(50) NOT NULL,
    Detalle NVARCHAR(MAX) NOT NULL,
    Anterior NVARCHAR(MAX) NULL,
    Nuevo NVARCHAR(MAX) NULL
);
GO

-- TRIGGER PARA REGISTRAR CAMBIOS EN PRODUCTOS (Modificado para usar tabla temporal)
CREATE OR ALTER TRIGGER ActualizarProductos
ON Productos
AFTER UPDATE
AS
BEGIN
    SET NOCOUNT ON;

    DECLARE @idProducto INT, @Responsable INT, @Fecha DATETIME, @Accion VARCHAR(50), @Detalle NVARCHAR(MAX);
    DECLARE @AnteriorGeneral NVARCHAR(MAX), @NuevoGeneral NVARCHAR(MAX);
    DECLARE @IdEmpleadoDesdeTablaTemp INT;


        IF EXISTS (SELECT 1 FROM InfoAuditoriaResponsable)
        BEGIN
            SELECT TOP 1 @IdEmpleadoDesdeTablaTemp = IdResponsable FROM InfoAuditoriaResponsable;
        END

    -- Establecer el responsable. Usar un valor por defecto si no se encontró.
    -- ¡¡IMPORTANTE!! Asegúrate de que el ID de fallback (aquí 1) exista en tu tabla Empleados.
    IF @IdEmpleadoDesdeTablaTemp IS NULL OR @IdEmpleadoDesdeTablaTemp <= 0
    BEGIN
        SET @Responsable = 1; -- FALLBACK: ID de un empleado genérico o administrador por defecto.
                              -- Considera loguear una advertencia si esto sucede.
    END
    ELSE
    BEGIN
        SET @Responsable = @IdEmpleadoDesdeTablaTemp;
    END
    
    DECLARE cur CURSOR LOCAL FAST_FORWARD FOR SELECT i.idProducto FROM inserted i;
    OPEN cur;
    FETCH NEXT FROM cur INTO @idProducto;

    WHILE @@FETCH_STATUS = 0
    BEGIN
        -- Construir cadena con valores anteriores
        SELECT @AnteriorGeneral = 
            'idCategoria: ' + ISNULL(CAST(d.idCategoria AS NVARCHAR(MAX)), 'NULL') +
            ', Nombre: ' + ISNULL(d.Nombre, 'NULL') +
            ', Descripcion: ' + ISNULL(d.Descripcion, 'NULL') +
            ', PrecioMenudeo: ' + ISNULL(CAST(d.PrecioMenudeo AS NVARCHAR(MAX)), 'NULL') + 
            ', PrecioMedioMayoreo: ' + ISNULL(CAST(d.PrecioMedioMayoreo AS NVARCHAR(MAX)), 'NULL') +
            ', PrecioMayoreo: ' + ISNULL(CAST(d.PrecioMayoreo AS NVARCHAR(MAX)), 'NULL') + 
            ', PrecioCompra: ' + ISNULL(CAST(d.PrecioCompra AS NVARCHAR(MAX)), 'NULL') + 
            ', Stock: ' + ISNULL(CAST(d.Stock AS NVARCHAR(MAX)), 'NULL') + 
            ', FechaCaducidad: ' + ISNULL(CONVERT(NVARCHAR(MAX), d.FechaCaducidad, 120), 'NULL') +
            ', Estado: ' + ISNULL(d.Estado, 'NULL') + 
            ', PorcentajeIVA: ' + ISNULL(CAST(d.PorcentajeIVA AS NVARCHAR(MAX)), 'NULL') +
            ', PorcentajeIEPS: ' + ISNULL(CAST(d.PorcentajeIEPS AS NVARCHAR(MAX)), 'NULL')
        FROM deleted d
        WHERE d.idProducto = @idProducto;

        -- Construir cadena con valores nuevos
        SELECT @NuevoGeneral = 
            'idCategoria: ' + ISNULL(CAST(i.idCategoria AS NVARCHAR(MAX)), 'NULL') +
            ', Nombre: ' + ISNULL(i.Nombre, 'NULL') +
            ', Descripcion: ' + ISNULL(i.Descripcion, 'NULL') +
            ', PrecioMenudeo: ' + ISNULL(CAST(i.PrecioMenudeo AS NVARCHAR(MAX)), 'NULL') + 
            ', PrecioMedioMayoreo: ' + ISNULL(CAST(i.PrecioMedioMayoreo AS NVARCHAR(MAX)), 'NULL') +
            ', PrecioMayoreo: ' + ISNULL(CAST(i.PrecioMayoreo AS NVARCHAR(MAX)), 'NULL') + 
            ', PrecioCompra: ' + ISNULL(CAST(i.PrecioCompra AS NVARCHAR(MAX)), 'NULL') + 
            ', Stock: ' + ISNULL(CAST(i.Stock AS NVARCHAR(MAX)), 'NULL') + 
            ', FechaCaducidad: ' + ISNULL(CONVERT(NVARCHAR(MAX), i.FechaCaducidad, 120), 'NULL') +
            ', Estado: ' + ISNULL(i.Estado, 'NULL') + 
            ', PorcentajeIVA: ' + ISNULL(CAST(i.PorcentajeIVA AS NVARCHAR(MAX)), 'NULL') +
            ', PorcentajeIEPS: ' + ISNULL(CAST(i.PorcentajeIEPS AS NVARCHAR(MAX)), 'NULL')
        FROM inserted i
        WHERE i.idProducto = @idProducto;

        -- Comparar si hubo cambios
        IF @AnteriorGeneral <> @NuevoGeneral
        BEGIN
            SET @Fecha = GETDATE(); 
            SET @Accion = 'Actualizacion Producto';
            SET @Detalle = 'Se actualizaron datos del producto ID ' + CAST(@idProducto AS NVARCHAR(MAX));

            INSERT INTO LOG_PRODUCTOS (idProducto, idEmpleado, Fecha, Accion, Detalle, Anterior, Nuevo)
            VALUES (@idProducto, @Responsable, @Fecha, @Accion, @Detalle, @AnteriorGeneral, @NuevoGeneral);
        END
        FETCH NEXT FROM cur INTO @idProducto;
    END
    CLOSE cur;
    DEALLOCATE cur;

    TRUNCATE TABLE InfoAuditoriaResponsable;
END;
GO


CREATE TRIGGER TR_LogProductos_ValidateProductoEmpleado
ON LOG_PRODUCTOS
INSTEAD OF INSERT
AS
BEGIN
    SET NOCOUNT ON;

    -- Variables para almacenar los IDs que se están intentando insertar
    DECLARE @idProductoAttempted INT;
    DECLARE @idEmpleadoAttempted INT;

    -- Variables para verificar la existencia
    DECLARE @ProductoExists INT;
    DECLARE @EmpleadoExists INT;
    DECLARE @ErrorMessage NVARCHAR(255);

    -- Asumimos que las inserciones son una fila a la vez para este tipo de log.
    SELECT 
        @idProductoAttempted = idProducto, 
        @idEmpleadoAttempted = idEmpleado 
    FROM inserted;

    -- Verificar si el idProducto existe en la tabla Productos
    SELECT @ProductoExists = COUNT(*)
    FROM Productos
    WHERE idProducto = @idProductoAttempted;

    IF @ProductoExists = 0
    BEGIN
        SET @ErrorMessage = 'Error: El idProducto especificado (' + CAST(@idProductoAttempted AS VARCHAR(10)) + ') no existe en la tabla Productos. No se puede registrar el log.';
        RAISERROR (@ErrorMessage, 16, 1);
        RETURN; -- Detiene la ejecución y no inserta
    END

    -- Verificar si el idEmpleado existe en la tabla Empleados
    SELECT @EmpleadoExists = COUNT(*)
    FROM Empleados
    WHERE idEmpleado = @idEmpleadoAttempted;

    IF @EmpleadoExists = 0
    BEGIN
        SET @ErrorMessage = 'Error: El idEmpleado especificado (' + CAST(@idEmpleadoAttempted AS VARCHAR(10)) + ') no existe en la tabla Empleados. No se puede registrar el log.';
        RAISERROR (@ErrorMessage, 16, 1);
        RETURN; -- Detiene la ejecución y no inserta
    END

    -- Si ambas validaciones son exitosas, proceder con la inserción original
    INSERT INTO LOG_PRODUCTOS (
        idProducto,
        idEmpleado,
        Fecha,
        Accion,
        Detalle,
        Anterior,
        Nuevo
    )
    SELECT
        i.idProducto,
        i.idEmpleado,
        ISNULL(i.Fecha, GETDATE()), -- Usar la fecha proporcionada o la actual si es NULL
        i.Accion,
        i.Detalle,
        i.Anterior,
        i.Nuevo
    FROM
        inserted i;

END;
GO