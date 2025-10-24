USE SistemaVentas;
GO

CREATE TABLE Proveedores (
    idProveedor INT PRIMARY KEY IDENTITY,
    idPersona INT NOT NULL FOREIGN KEY REFERENCES Personas(idPersona),
    RazonSocial VARCHAR(18) NOT NULL,
    Estado VARCHAR(50) NOT NULL DEFAULT 'Inactivo' CHECK (Estado IN ('Activo', 'Inactivo'))
);
GO

CREATE OR ALTER PROCEDURE InsertarProveedor
    @idPersona INT,
    @RazonSocial VARCHAR(18),
    @Estado VARCHAR(50)
AS
BEGIN
    INSERT INTO Proveedores (idPersona, RazonSocial, Estado)
    VALUES (@idPersona, @RazonSocial, @Estado);
END;
GO


CREATE OR ALTER FUNCTION DetalleProveedor (
    @IdProveedor INT
)
RETURNS NVARCHAR(MAX)
AS
BEGIN
    DECLARE @Resultado NVARCHAR(MAX)

    SELECT @Resultado = 
        'Proveedor: ' + CAST(p.idProveedor AS VARCHAR) +
        ', Razón Social: ' + p.RazonSocial +
        ', Estado: ' + p.Estado +
        ', ' + dbo.DetallePersona(p2.idPersona) 
    FROM Proveedores p
    INNER JOIN Personas p2 ON p.idPersona = p2.idPersona
    WHERE p.idProveedor = @IdProveedor

    RETURN @Resultado
END;
GO



CREATE OR ALTER PROCEDURE ActualizarProveedor
    @idProveedor INT,
    @RazonSocial VARCHAR(18),
    @Estado VARCHAR(50)
AS 
BEGIN
    UPDATE Proveedores
    SET RazonSocial = @RazonSocial,
        Estado = @Estado
    WHERE idProveedor = @idProveedor;
END;
GO

CREATE OR ALTER PROCEDURE EliminarProveedor
    @idProveedor INT
AS
BEGIN
    DELETE FROM Proveedores
    WHERE idProveedor = @idProveedor;
END;

CREATE TABLE Compras (
    idCompra INT PRIMARY KEY IDENTITY,
    idProveedor INT NOT NULL DEFAULT 0 FOREIGN KEY REFERENCES Proveedores(idProveedor) ON DELETE SET DEFAULT,
    idProducto INT NOT NULL FOREIGN KEY REFERENCES Productos(idProducto),
    Cantidad INT NOT NULL,
    Precio DECIMAL(10,2) NOT NULL,
    Fecha DATE NOT NULL DEFAULT GETDATE()
);
GO


CREATE TABLE ComprasTemporales (
    idCompraTemporal INT PRIMARY KEY IDENTITY,
    idProveedor INT NOT NULL DEFAULT 0 FOREIGN KEY REFERENCES Proveedores(idProveedor) ON DELETE SET DEFAULT,
    idProducto INT NOT NULL FOREIGN KEY REFERENCES Productos(idProducto),
    Cantidad INT NOT NULL,
    Precio DECIMAL(10,2) NOT NULL,
    Fecha DATE NOT NULL DEFAULT GETDATE()
);
GO



CREATE PROCEDURE AgregarTempCompra
    @idProveedor INT,
    @idProducto INT,
    @Cantidad INT,
    @Precio DECIMAL(10,2)
AS
BEGIN
    -- Verificar existencia del proveedor y producto
    IF NOT EXISTS (SELECT 1 FROM Proveedores WHERE idProveedor = @idProveedor)
    BEGIN
        RAISERROR('El proveedor no existe.', 16, 1);
        RETURN;
    END

    IF NOT EXISTS (SELECT 1 FROM Productos WHERE idProducto = @idProducto)
    BEGIN
        RAISERROR('El producto no existe.', 16, 1);
        RETURN;
    END

    IF EXISTS (SELECT 1 FROM Productos WHERE idProducto = @idProducto AND Estado = 'Caducado')
    BEGIN
        RAISERROR('Se tiene que eliminar el stock caducado para comprar más o crear otro lote.', 16, 1);
        RETURN;
    END

    -- Insertar en la tabla temporal
    INSERT INTO ComprasTemporales (idProveedor, idProducto, Cantidad, Precio)
    VALUES (@idProveedor, @idProducto, @Cantidad, @Precio);
END;
GO



create or alter PROCEDURE sp_FinalizarCompra
    @idProveedor INT
AS
BEGIN
    SET NOCOUNT ON;
        IF NOT EXISTS (SELECT 1 FROM Proveedores WHERE idProveedor = @idProveedor)
    BEGIN
        RAISERROR('El proveedor no existe.', 16, 1);
        RETURN;
    END

    IF NOT EXISTS (SELECT 1 FROM ComprasTemporales WHERE idCompraTemporal = @idCompraTemporal)
    BEGIN
        RAISERROR('El producto no existe.', 16, 1);
        RETURN;
    END


CREATE OR ALTER PROCEDURE sp_finalizarTodasLasComprasTemporales
AS
BEGIN
    SET NOCOUNT ON;

    -- Iniciar una transacción para asegurar la atomicidad de la operación
    BEGIN TRANSACTION;

    BEGIN TRY
        -- 1. Verificar si hay items en ComprasTemporales
        IF NOT EXISTS (SELECT 1 FROM ComprasTemporales)
        BEGIN
            -- No hay nada que procesar, pero no es necesariamente un error para el SP.
            -- Podrías decidir si lanzar un RAISERROR o simplemente retornar.
            -- Por ahora, simplemente retornamos si no hay nada.
            -- Si se lanza un RAISERROR, el PHP lo capturará como un error.
            -- RAISERROR('No hay compras temporales para finalizar.', 10, 1); -- Severidad 10 es informativo
            COMMIT TRANSACTION; -- Si no hay nada que hacer, la transacción se puede comitear vacía.
            RETURN;
        END

        -- 2. Mover ítems de ComprasTemporales a Compras
        -- Se asume que la tabla Compras tiene las mismas columnas relevantes o compatibles
        -- y que idProveedor, idProducto, Cantidad, Precio, Fecha son los campos a transferir.
        -- La columna Fecha en Compras usa GETDATE() por defecto, pero aquí tomaremos la de ComprasTemporales si existe y es relevante.
        -- Si ComprasTemporales.Fecha es siempre GETDATE(), entonces el default de Compras es suficiente.
        INSERT INTO Compras (idProveedor, idProducto, Cantidad, Precio, Fecha)
        SELECT 
            ct.idProveedor, 
            ct.idProducto, 
            ct.Cantidad, 
            ct.Precio, 
            ct.Fecha -- Usar la fecha de la compra temporal
        FROM ComprasTemporales ct;

        -- 3. Actualizar Productos.Stock y Productos.PrecioCompra
        -- Es más eficiente hacerlo con un UPDATE con JOIN o subconsultas si es posible,
        -- o iterar si la lógica es muy compleja por producto.
        -- Aquí un enfoque usando MERGE o UPDATE FROM para actualizar stock y precio.

        -- Actualizar Stock: Sumar la cantidad comprada al stock existente
        UPDATE p
        SET p.Stock = p.Stock + ct_sum.TotalCantidad,
            p.PrecioCompra = ct_last.UltimoPrecioCompra -- Actualizar al último precio de compra de esta tanda
        FROM Productos p
        INNER JOIN (
            SELECT idProducto, SUM(Cantidad) AS TotalCantidad
            FROM ComprasTemporales
            GROUP BY idProducto
        ) ct_sum ON p.idProducto = ct_sum.idProducto
        INNER JOIN (
            -- Para obtener el último precio de compra de esta tanda para cada producto
            -- Esto asume que quieres el precio de la última entrada en ComprasTemporales para un producto dado
            -- Si hay múltiples entradas para el mismo producto en ComprasTemporales con diferentes precios,
            -- esta subconsulta toma el precio de la entrada con el idCompraTemporal más alto.
            SELECT 
                idProducto, 
                Precio AS UltimoPrecioCompra
            FROM (
                SELECT 
                    idProducto, 
                    Precio,
                    ROW_NUMBER() OVER(PARTITION BY idProducto ORDER BY idCompraTemporal DESC) as rn
                FROM ComprasTemporales
            ) ranked_ct
            WHERE rn = 1
        ) ct_last ON p.idProducto = ct_last.idProducto;


        -- 4. Limpiar ComprasTemporales
        -- Eliminar todos los registros ya que fueron procesados
        DELETE FROM ComprasTemporales;

        -- Si todo fue exitoso, confirmar la transacción
        COMMIT TRANSACTION;

    END TRY
    BEGIN CATCH
        -- Si ocurre algún error, revertir la transacción
        IF @@TRANCOUNT > 0
            ROLLBACK TRANSACTION;

        -- Propagar el error original para que PHP pueda manejarlo
        THROW; -- Esto relanza el error que causó la entrada al CATCH
        RETURN; -- Asegurar que no se ejecute nada más
    END CATCH
END;
GO















-- trigger inutil 
CREATE TRIGGER trg_InsteadOfInsert_Proveedores
ON Proveedores
INSTEAD OF INSERT
AS
BEGIN
    SET NOCOUNT ON;

    INSERT INTO Proveedores (idPersona, RazonSocial, Estado)
    SELECT idPersona, RazonSocial, 'Activo'
    FROM INSERTED;
END;
