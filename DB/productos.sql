USE SistemaVentas;
GO



SELECT idProducto, Nombre, PrecioCompra FROM Productos WHERE Estado NOT IN ('Descontinuado', 'Caducado') ORDER BY Nombre ASC;
-- TABLA DE PRODUCTOS
CREATE TABLE Productos (
    idProducto INT PRIMARY KEY IDENTITY,
    idCategoria INT NOT NULL,
    Nombre VARCHAR(100) NOT NULL,
    Descripcion VARCHAR(255) NOT NULL,
    PrecioMenudeo DECIMAL(10,2) NOT NULL,
    PrecioMedioMayoreo DECIMAL(10,2) NOT NULL,  
    PrecioMayoreo DECIMAL(10,2) NOT NULL,
    PrecioCompra DECIMAL(10,2) NOT NULL,
    Stock INT NOT NULL,
    FechaCaducidad DATE NOT NULL,
    Estado VARCHAR(50) NOT NULL CHECK (Estado IN ('Disponible', 'Caducado', 'Agotado', 'Descontinuado')),
    PorcentajeIVA DECIMAL(5,2) DEFAULT 16.00,
    PorcentajeIEPS DECIMAL(5,2) DEFAULT 8.00,
    CONSTRAINT FK_Productos_Categorias
        FOREIGN KEY (idCategoria)
        REFERENCES Categorias(idCategoria)
);
GO

-- INSERTAR PRODUCTO
CREATE OR ALTER PROCEDURE sp_insertarProducto
    @idCategoria INT,
    @Nombre VARCHAR(MAX),
    @Descripcion VARCHAR(MAX),
    @PrecioMenudeo DECIMAL(10,2),
    @PrecioMedioMayoreo DECIMAL(10,2),
    @PrecioMayoreo DECIMAL(10,2),
    @PrecioCompra DECIMAL(10,2),
    @Stock INT,
    @FechaCaducidad DATE,
    @Estado VARCHAR(50), 
    @PorcentajeIVA DECIMAL(5,2),
    @PorcentajeIEPS DECIMAL(5,2)
AS
BEGIN
    SET NOCOUNT ON;

    IF @Estado = 'Disponible' AND @FechaCaducidad < CAST(GETDATE() AS DATE)
    BEGIN
        RAISERROR('Error: No se puede registrar un producto como "Disponible" si su fecha de caducidad ya ha pasado.', 16, 1);
        RETURN; 
    END

    IF @FechaCaducidad < CAST(GETDATE() AS DATE) AND @Estado NOT IN ('Caducado', 'Descontinuado')
    BEGIN
        SET @Estado = 'Caducado';
    END

    INSERT INTO Productos (
        idCategoria, Nombre, Descripcion, PrecioMenudeo, PrecioMedioMayoreo, PrecioMayoreo, PrecioCompra,
        Stock, FechaCaducidad, Estado, PorcentajeIVA, PorcentajeIEPS
    ) VALUES (
        @idCategoria, @Nombre, @Descripcion, @PrecioMenudeo, @PrecioMedioMayoreo, @PrecioMayoreo, @PrecioCompra,
        @Stock, @FechaCaducidad, @Estado, @PorcentajeIVA, @PorcentajeIEPS
    );
END;
GO


-- TRIGGER DE VALIDACIÓN  
CREATE OR ALTER TRIGGER ValidarInsertProducto
ON Productos
AFTER INSERT
AS
BEGIN
    SET NOCOUNT ON;
    -- Validación 1: Stock = 0 no puede tener estado 'Disponible' ni 'Caducado'
    IF EXISTS (
        SELECT 1
        FROM inserted
        WHERE Stock = 0 AND Estado IN ('Disponible', 'Caducado')
    )
    BEGIN
        RAISERROR('Error: Un producto con stock 0 no puede tener estado "Disponible" ni "Caducado".', 16, 1);
        ROLLBACK TRANSACTION;
        RETURN;
    END

    -- Validación 2: FechaCaducidad pasada no puede tener estado 'Disponible' ni 'Agotado'
    IF EXISTS (
        SELECT 1
        FROM inserted
        WHERE FechaCaducidad < CAST(GETDATE() AS DATE) AND Estado IN ('Disponible', 'Agotado')
    )
    BEGIN
        RAISERROR('Error: Un producto con fecha de caducidad vencida no puede tener estado "Disponible" ni "Agotado".', 16, 1);
        ROLLBACK TRANSACTION;
        RETURN;
    END
END;
GO

-- ACTUALIZAR PRODUCTO
CREATE OR ALTER PROCEDURE sp_actualizarProducto
    @idProducto INT,
    @idCategoria INT,
    @Nombre VARCHAR(MAX),
    @Descripcion VARCHAR(MAX),
    @PrecioMenudeo DECIMAL(10,2),
    @PrecioMedioMayoreo DECIMAL(10,2),
    @PrecioMayoreo DECIMAL(10,2),
    @PrecioCompra DECIMAL(10,2),
    @Stock INT,
    @FechaCaducidad DATE,
    @Estado VARCHAR(50),
    @PorcentajeIVA DECIMAL(5,2),
    @PorcentajeIEPS DECIMAL(5,2)
AS
BEGIN
    SET NOCOUNT ON;

    IF @Estado = 'Disponible' AND @FechaCaducidad < CAST(GETDATE() AS DATE)
    BEGIN
        RAISERROR('Error: No se puede actualizar el estado a "Disponible" si la fecha de caducidad del producto ya ha pasado.', 16, 1);
        RETURN; 
    END

    IF @FechaCaducidad < CAST(GETDATE() AS DATE) AND @Estado NOT IN ('Caducado', 'Descontinuado')
    BEGIN
        SET @Estado = 'Caducado';
    END

    UPDATE Productos
    SET idCategoria = @idCategoria,
        Nombre = @Nombre,
        Descripcion = @Descripcion,
        PrecioMenudeo = @PrecioMenudeo,
        PrecioMedioMayoreo = @PrecioMedioMayoreo,
        PrecioMayoreo = @PrecioMayoreo,
        PrecioCompra = @PrecioCompra,
        Stock = @Stock,
        FechaCaducidad = @FechaCaducidad,
        Estado = @Estado,
        PorcentajeIVA = @PorcentajeIVA,
        PorcentajeIEPS = @PorcentajeIEPS
    WHERE idProducto = @idProducto;
END;
GO

-- ELIMINAR PRODUCTO
CREATE OR ALTER PROCEDURE sp_eliminarProducto
    @idProducto INT
AS
BEGIN
    DELETE FROM Productos
    WHERE idProducto = @idProducto;
END;
GO

-- CONSULTA DE PRODUCTOS
CREATE VIEW vw_productos AS
SELECT p.idProducto, 
       c.Nombre AS Categoria, 
       p.Nombre, 
       p.Descripcion, 
       p.PrecioMenudeo, 
       p.PrecioMedioMayoreo,
       p.PrecioMayoreo, 
       p.PrecioCompra, 
       p.Stock, 
       p.FechaCaducidad, 
       p.Estado,
       p.PorcentajeIVA,
       p.PorcentajeIEPS
FROM Productos p
JOIN Categorias c ON p.idCategoria = c.idCategoria;
GO

