USE SistemaVentas;
GO


SELECT * FROM Empleados;
CREATE TABLE Promociones (
    idPromocion INT PRIMARY KEY IDENTITY,
    Nombre VARCHAR(100) NOT NULL,
    TipoPromocion VARCHAR(50) NOT NULL CHECK (TipoPromocion IN ('Monto', 'Cantidad')),
    ValorMinimo DECIMAL(10,2) NOT NULL, -- Monto mínimo o cantidad mínima para aplicar la promoción
    DescuentoPorcentaje DECIMAL(5,2) NOT NULL, -- Porcentaje de descuento
    FechaInicio DATE NOT NULL,
    FechaFin DATE NOT NULL,
    Estado VARCHAR(50) NOT NULL CHECK (Estado IN ('Activo', 'Inactivo'))
);
GO

CREATE PROCEDURE InsertarPromocion
    @Nombre VARCHAR(100),
    @TipoPromocion VARCHAR(50),
    @ValorMinimo DECIMAL(10,2),
    @DescuentoPorcentaje DECIMAL(5,2),
    @FechaInicio DATE,
    @FechaFin DATE,
    @Estado VARCHAR(50)
AS
BEGIN
    IF @FechaInicio >= @FechaFin
    BEGIN
        RAISERROR('La fecha de inicio debe ser menor que la fecha de fin.', 16, 1);
        RETURN;
    END

    IF @DescuentoPorcentaje <= 0
    BEGIN
        RAISERROR('El porcentaje de descuento debe ser mayor a 0.', 16, 1);
        RETURN;
    END

    IF @ValorMinimo <= 0
    BEGIN
        RAISERROR('El valor mínimo debe ser mayor a 0.', 16, 1);
        RETURN;
    END

    INSERT INTO Promociones (Nombre, TipoPromocion, ValorMinimo, DescuentoPorcentaje, FechaInicio, FechaFin, Estado)
    VALUES (@Nombre, @TipoPromocion, @ValorMinimo, @DescuentoPorcentaje, @FechaInicio, @FechaFin, @Estado);
END;
GO

CREATE PROCEDURE sp_actualizarPromocion 
    @idPromocion INT,
    @Nombre VARCHAR(100),
    @TipoPromocion VARCHAR(50),
    @ValorMinimo DECIMAL(10,2),
    @DescuentoPorcentaje DECIMAL(5,2),
    @FechaInicio DATE,
    @FechaFin DATE,
    @Estado VARCHAR(50)
AS
BEGIN
    IF @FechaInicio >= @FechaFin
    BEGIN
        RAISERROR('La fecha de inicio debe ser menor que la fecha de fin.', 16, 1);
        RETURN;
    END

    IF @DescuentoPorcentaje <= 0
    BEGIN
        RAISERROR('El porcentaje de descuento debe ser mayor a 0.', 16, 1);
        RETURN;
    END

    IF @ValorMinimo <= 0
    BEGIN
        RAISERROR('El valor mínimo debe ser mayor a 0.', 16, 1);
        RETURN;
    END

    UPDATE Promociones 
    SET Nombre = @Nombre,
        TipoPromocion = @TipoPromocion,
        ValorMinimo = @ValorMinimo,
        DescuentoPorcentaje = @DescuentoPorcentaje,
        FechaInicio = @FechaInicio,
        FechaFin = @FechaFin,
        Estado = @Estado
    WHERE idPromocion = @idPromocion;
END;
GO

CREATE PROCEDURE EliminarPromocion
    @idPromocion INT
AS
BEGIN
    DELETE FROM Promociones WHERE idPromocion = @idPromocion;
END;
GO

INSERT INTO Promociones (Nombre, TipoPromocion, ValorMinimo, DescuentoPorcentaje, FechaInicio, FechaFin, Estado)
VALUES 
('Descuento por compra mayor a $1000', 'Monto', 1000.00, 10.00, '2025-01-01', '2025-12-31', 'Activo'),
('Descuento por 10 o más productos', 'Cantidad', 10, 5.00, '2025-01-01', '2025-12-31', 'Activo');
GO

