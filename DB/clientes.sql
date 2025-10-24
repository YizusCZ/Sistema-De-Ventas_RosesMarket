USE SistemaVentas;
GO


SELECT * FROM LOG_PRODUCTOS

CREATE TABLE Clientes (
    idCliente INT PRIMARY KEY IDENTITY,
    idPersona INT NOT NULL,
    FechaRegistro DATE NOT NULL DEFAULT GETDATE(),
    TipoCliente VARCHAR(20) NOT NULL CHECK (TipoCliente IN ('Ordinario', 'Empleado')),
    LimiteCredito DECIMAL(10,2) DEFAULT 0,
    CreditoDisponible DECIMAL(10,2) DEFAULT 0,
    CONSTRAINT FK_Clientes_Personas FOREIGN KEY (idPersona) REFERENCES Personas(idPersona) ON DELETE CASCADE
);
GO

ALTER TABLE Clientes
ADD CONSTRAINT CHK_LimiteCredito CHECK (LimiteCredito >= CreditoDisponible);
GO



CREATE OR ALTER TRIGGER ValidarCreditoAntesDeInsertar
ON Clientes
INSTEAD OF INSERT
AS
BEGIN
    SET NOCOUNT ON;
    IF EXISTS (
        SELECT 1
        FROM inserted
        WHERE CreditoDisponible > LimiteCredito
    )
    BEGIN
        RAISERROR('Error: El crédito disponible no puede ser mayor al límite de crédito.', 16, 1);
        RETURN;
    END
END;
GO


CREATE OR ALTER PROCEDURE InsertarCliente
    @idPersona INT,
    @TipoCliente VARCHAR(20),
    @LimiteCredito DECIMAL(10,2),
    @CreditoDisponible DECIMAL(10,2)
AS
BEGIN
    -- Validar que el límite de crédito sea mayor o igual al crédito disponible
    IF @LimiteCredito < @CreditoDisponible
    BEGIN
        RAISERROR('El límite de crédito debe ser mayor o igual al crédito disponible.', 16, 1);
        RETURN;
    END

    -- Insertar el cliente
    INSERT INTO Clientes (idPersona, FechaRegistro, TipoCliente, LimiteCredito, CreditoDisponible)
    VALUES (@idPersona, GETDATE(), @TipoCliente, @LimiteCredito, @CreditoDisponible); 
END;
GO

GO
CREATE OR ALTER FUNCTION DetalleCliente (
    @IdCliente INT
)
RETURNS NVARCHAR(MAX)
AS
BEGIN
    DECLARE @Resultado NVARCHAR(MAX)

    IF EXISTS (SELECT 1 FROM Clientes WHERE idCliente = @IdCliente)
    BEGIN
        SELECT @Resultado = 
            'Cliente: ' + CAST(c.idCliente AS VARCHAR) + ', ' +
            dbo.DetallePersona(p.idPersona) +
            ', Fecha de Registro: ' + CONVERT(VARCHAR, c.FechaRegistro, 103) +
            ', Tipo de Cliente: ' + c.TipoCliente +
            ', Límite de Crédito: ' + CONVERT(VARCHAR, c.LimiteCredito, 1) +
            ', Crédito Disponible: ' + CONVERT(VARCHAR, c.CreditoDisponible, 1)
        FROM Clientes c
        INNER JOIN Personas p ON c.idPersona = p.idPersona
        WHERE c.idCliente = @IdCliente
    END
    ELSE
    BEGIN
        SET @Resultado = 'NO EXISTE EL CLIENTE INTRODUCIDO'
    END

    RETURN @Resultado
END;
GO

CREATE OR ALTER PROCEDURE ActualizarCliente
    @idCliente INT,
    @TipoCliente VARCHAR(20),
    @LimiteCredito DECIMAL(10,2),
    @CreditoDisponible DECIMAL(10,2)
AS
BEGIN
    -- Validar que el límite de crédito sea mayor o igual al crédito disponible
    IF @LimiteCredito < @CreditoDisponible
    BEGIN
        RAISERROR('El límite de crédito debe ser mayor o igual al crédito disponible.', 16, 1);
        RETURN;
    END

    -- Actualizar el cliente
    UPDATE Clientes
    SET TipoCliente = @TipoCliente,
        LimiteCredito = @LimiteCredito,
        CreditoDisponible = @CreditoDisponible
    WHERE idCliente = @idCliente;
END;
GO



CREATE OR ALTER PROCEDURE EliminarCliente
    @idCliente INT
AS
BEGIN
    -- Verificar si el cliente existe
    IF NOT EXISTS (SELECT 1 FROM Clientes WHERE idCliente = @idCliente)
    BEGIN
        RAISERROR('El cliente no existe.', 16, 1);
        RETURN;
    END

    -- Eliminar el cliente
    DELETE FROM Clientes WHERE idCliente = @idCliente;
END;
GO

CREATE OR ALTER PROCEDURE ActualizarCliente
    @idCliente INT,
    @TipoCliente VARCHAR(20),
    @LimiteCredito DECIMAL(10,2),
    @CreditoDisponible DECIMAL(10,2)
AS
BEGIN
    -- Validar que el límite de crédito sea mayor o igual al crédito disponible
    IF @LimiteCredito < @CreditoDisponible
    BEGIN
        RAISERROR('El límite de crédito debe ser mayor o igual al crédito disponible.', 16, 1);
        RETURN;
    END

    -- Actualizar el cliente
    UPDATE Clientes
    SET TipoCliente = @TipoCliente,
        LimiteCredito = @LimiteCredito,
        CreditoDisponible = @CreditoDisponible
    WHERE idCliente = @idCliente;
END;

GO
CREATE VIEW vw_Clientes 
AS
SELECT 
    c.idCliente, 
    p.idPersona, 
    CONCAT(p.Nombres, ' ', p.Paterno, ' ', ISNULL(p.Materno, '')) AS NombreCompletoPersona, 
    c.FechaRegistro, 
    c.TipoCliente, 
    c.LimiteCredito, 
    c.CreditoDisponible
FROM Clientes c
INNER JOIN Personas p ON c.idPersona = p.idPersona;

