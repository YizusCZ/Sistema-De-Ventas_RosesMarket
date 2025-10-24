USE SistemaVentas;
GO

CREATE TABLE LOG_CREDITO (
    idLogCredito INT PRIMARY KEY IDENTITY,
    idCliente INT NOT NULL FOREIGN KEY REFERENCES Clientes(idCliente),
    idEmpleado INT NOT NULL FOREIGN KEY REFERENCES Empleados(idEmpleado),
    Fecha DATE NOT NULL DEFAULT GETDATE(),
    Accion VARCHAR(50) NOT NULL,
    Detalle NVARCHAR(MAX) NOT NULL,
    Anterior NVARCHAR(MAX) NULL,
    Nuevo NVARCHAR(MAX) NULL
);
GO

CREATE OR ALTER TRIGGER ActualizarCredito
ON Clientes
AFTER UPDATE
AS
BEGIN
    SET NOCOUNT ON;

    DECLARE @Responsable INT;
    DECLARE @IdEmpleadoDesdeTablaTemp INT;

    -- Obtener el ID del responsable desde la tabla temporal
    IF EXISTS (SELECT 1 FROM InfoAuditoriaResponsable)
    BEGIN
        SELECT TOP 1 @IdEmpleadoDesdeTablaTemp = IdResponsable FROM InfoAuditoriaResponsable;
    END

    -- Usar un ID por defecto si no se encuentra uno válido
    IF @IdEmpleadoDesdeTablaTemp IS NULL OR @IdEmpleadoDesdeTablaTemp <= 0
    BEGIN
        SET @Responsable = 1; -- ID por defecto (administrador o sistema)
    END
    ELSE
    BEGIN
        SET @Responsable = @IdEmpleadoDesdeTablaTemp;
    END

    INSERT INTO LOG_CREDITO (idCliente, Fecha, Accion, Detalle, Anterior, Nuevo, idEmpleado)
    SELECT
        i.idCliente,
        GETDATE(),
        'Actualización de Crédito',
        'Se actualizó el crédito del cliente con ID ' + CAST(i.idCliente AS NVARCHAR),
        'LimiteCredito: ' + CAST(d.LimiteCredito AS NVARCHAR) + 
            ', CreditoDisponible: ' + CAST(d.CreditoDisponible AS NVARCHAR),
        'LimiteCredito: ' + CAST(i.LimiteCredito AS NVARCHAR) + 
            ', CreditoDisponible: ' + CAST(i.CreditoDisponible AS NVARCHAR),
        @Responsable
    FROM
        INSERTED i
    JOIN
        DELETED d ON i.idCliente = d.idCliente
    WHERE
        ISNULL(i.LimiteCredito, -1) <> ISNULL(d.LimiteCredito, -1)
        OR ISNULL(i.CreditoDisponible, -1) <> ISNULL(d.CreditoDisponible, -1);

    TRUNCATE TABLE InfoAuditoriaResponsable;
END;
GO

CREATE TRIGGER TR_LogCredito_ValidateClienteEmpleado
ON LOG_CREDITO
INSTEAD OF INSERT
AS
BEGIN
    SET NOCOUNT ON;

    -- Variables para almacenar los IDs que se están intentando insertar
    DECLARE @idClienteAttempted INT;
    DECLARE @idEmpleadoAttempted INT;

    -- Variables para verificar la existencia
    DECLARE @ClienteExists INT;
    DECLARE @EmpleadoExists INT;
    DECLARE @ErrorMessage NVARCHAR(255);

    -- Asumimos que las inserciones son una fila a la vez para este tipo de log.
    -- Si se necesitaran inserciones multi-fila con validación individual,
    -- se requeriría un enfoque más complejo (ej. cursor o procesamiento basado en conjuntos).
    SELECT 
        @idClienteAttempted = idCliente, 
        @idEmpleadoAttempted = idEmpleado 
    FROM inserted;

    -- Verificar si el idCliente existe en la tabla Clientes
    SELECT @ClienteExists = COUNT(*)
    FROM Clientes
    WHERE idCliente = @idClienteAttempted;

    IF @ClienteExists = 0
    BEGIN
        SET @ErrorMessage = 'Error: El idCliente especificado (' + CAST(@idClienteAttempted AS VARCHAR(10)) + ') no existe en la tabla Clientes. No se puede registrar el log de crédito.';
        RAISERROR (@ErrorMessage, 16, 1);
        RETURN; -- Detiene la ejecución y no inserta
    END

    -- Verificar si el idEmpleado existe en la tabla Empleados
    SELECT @EmpleadoExists = COUNT(*)
    FROM Empleados
    WHERE idEmpleado = @idEmpleadoAttempted;

    IF @EmpleadoExists = 0
    BEGIN
        SET @ErrorMessage = 'Error: El idEmpleado especificado (' + CAST(@idEmpleadoAttempted AS VARCHAR(10)) + ') no existe en la tabla Empleados. No se puede registrar el log de crédito.';
        RAISERROR (@ErrorMessage, 16, 1);
        RETURN; -- Detiene la ejecución y no inserta
    END

    -- Si ambas validaciones son exitosas, proceder con la inserción original
    INSERT INTO LOG_CREDITO (
        idCliente,
        idEmpleado,
        Fecha,
        Accion,
        Detalle,
        Anterior,
        Nuevo
    )
    SELECT
        i.idCliente,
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
