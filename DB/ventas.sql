USE SistemaVentas;
GO

CREATE TABLE Ventas (
    idVenta INT PRIMARY KEY IDENTITY,
    idCliente INT NOT NULL FOREIGN KEY REFERENCES Clientes(idCliente),
    idEmpleado INT NOT NULL FOREIGN KEY REFERENCES Empleados(idEmpleado),
    Fecha DATE NOT NULL DEFAULT GETDATE(),
    CantidadProductos INT NOT NULL,
    Subtotal DECIMAL(10,2) NOT NULL,
    IVA DECIMAL(10,2) NOT NULL,
    IEPS DECIMAL(10,2) NOT NULL,
    Total DECIMAL(10,2) NOT NULL,
    TipoPago VARCHAR(50) NOT NULL CHECK (TipoPago IN ('Contado', 'Credito')),
);
GO


GO
CREATE TABLE DetalleVenta (
    idDetalleVenta INT PRIMARY KEY IDENTITY,
    idVenta INT,
    idProducto INT,
    Cantidad INT,
    PrecioUnitario DECIMAL(10,2),
    Descuento DECIMAL(10,2),
    IVA DECIMAL(10,2),
    IEPS DECIMAL(10,2),
    Subtotal DECIMAL(10,2),
    Total DECIMAL(10,2),
    TipoPrecio VARCHAR(50),
    idPromocionMonto INT NULL,
    idPromocionCantidad INT NULL,
    FOREIGN KEY (idVenta) REFERENCES Ventas(idVenta),
    FOREIGN KEY (idProducto) REFERENCES Productos(idProducto)
);



CREATE TABLE Temp_Ventas (
    idProducto INT NOT NULL,
    idPromocionMonto INT NULL,
    idPromocionCantidad INT NULL,
    Cantidad SMALLINT NOT NULL,
    TipoPrecio VARCHAR(50) NOT NULL,
    Subtotal DECIMAL(10,2) NOT NULL,
    IVA DECIMAL(10,2) DEFAULT 0 NOT NULL CHECK(IVA >= 0),
    IEPS DECIMAL(10,2) DEFAULT 0 NOT NULL CHECK(IEPS >= 0),
    Total DECIMAL(10,2) NOT NULL
);
GO


CREATE OR ALTER PROCEDURE sp_insertarTempVenta
    @idProducto INT,
    @Cantidad INT,
    @idCliente INT
AS
BEGIN
    SET NOCOUNT ON;

    BEGIN TRANSACTION;

    BEGIN TRY
        DECLARE 
            @Precio DECIMAL(10,2),
            @PorcIVA DECIMAL(5,2),
            @PorcIEPS DECIMAL(5,2),
            @Subtotal DECIMAL(10,2),
            @IVA DECIMAL(10,2),
            @IEPS DECIMAL(10,2),
            @Total DECIMAL(10,2),
            @TipoCliente VARCHAR(20),
            @EstadoProducto VARCHAR(50),
            @StockDisponible INT,
            @TipoPrecio VARCHAR(50),
            @CantidadProductos INT,
            @DescuentoTotal DECIMAL(10,2) = 0,

            -- Promociones
            @PromoMontoPorc DECIMAL(5,2) = 0,
            @PromoCantidadPorc DECIMAL(5,2) = 0,
            @idPromoMonto INT = NULL,
            @idPromoCantidad INT = NULL;

        -- Validar producto
        IF NOT EXISTS (SELECT 1 FROM Productos WHERE idProducto = @idProducto)
        BEGIN
            RAISERROR('El producto no existe.', 16, 1);
            ROLLBACK;
            RETURN;
        END

        SELECT @EstadoProducto = Estado, @StockDisponible = Stock
        FROM Productos
        WHERE idProducto = @idProducto;

        IF @EstadoProducto IN ('Caducado', 'Descontinuado')
        BEGIN
            RAISERROR('El producto no está disponible para la venta, esta caducado o descontinuado.', 16, 1);
            ROLLBACK;
            RETURN;
        END

        IF @StockDisponible < @Cantidad
        BEGIN
            RAISERROR('No hay suficiente stock para el producto.', 16, 1);
            ROLLBACK;
            RETURN;
        END

        -- Restar stock inmediatamente
        UPDATE Productos
        SET Stock = Stock - @Cantidad
        WHERE idProducto = @idProducto;

        -- Tipo de cliente
        SELECT @TipoCliente = TipoCliente 
        FROM Clientes 
        WHERE idCliente = @idCliente;

        -- Impuestos y precio
        SELECT 
            @PorcIVA = PorcentajeIVA,
            @PorcIEPS = PorcentajeIEPS,
            @Precio = 
                CASE 
                    WHEN @Cantidad > 100 THEN PrecioCompra * 1.10
                    WHEN @Cantidad > 50 THEN PrecioMedioMayoreo
                    ELSE PrecioMenudeo
                END,
            @TipoPrecio = 
                CASE 
                    WHEN @Cantidad > 100 THEN 'Mayoreo'
                    WHEN @Cantidad > 50 THEN 'Medio Mayoreo'
                    ELSE 'Menudeo'
                END
        FROM Productos
        WHERE idProducto = @idProducto;

        SET @CantidadProductos = @Cantidad;
        SET @Subtotal = @Precio * @Cantidad;

        -- Promoción por monto
        SELECT TOP 1 
            @PromoMontoPorc = DescuentoPorcentaje,
            @idPromoMonto = idPromocion
        FROM Promociones
        WHERE TipoPromocion = 'Monto'
            AND @Subtotal >= ValorMinimo
            AND Estado = 'Activo'
            AND GETDATE() BETWEEN FechaInicio AND FechaFin
        ORDER BY DescuentoPorcentaje DESC;

        -- Promoción por cantidad
        SELECT TOP 1 
            @PromoCantidadPorc = DescuentoPorcentaje,
            @idPromoCantidad = idPromocion
        FROM Promociones
        WHERE TipoPromocion = 'Cantidad'
            AND @CantidadProductos >= ValorMinimo
            AND Estado = 'Activo'
            AND GETDATE() BETWEEN FechaInicio AND FechaFin
        ORDER BY DescuentoPorcentaje DESC;

        -- Aplicar descuentos acumulativos
        IF @PromoMontoPorc > 0
        BEGIN
            SET @DescuentoTotal += (@Subtotal * @PromoMontoPorc) / 100;
        END

        IF @PromoCantidadPorc > 0
        BEGIN
            SET @DescuentoTotal += ((@Subtotal - @DescuentoTotal) * @PromoCantidadPorc) / 100;
        END

        SET @Subtotal = @Subtotal - @DescuentoTotal;

        -- Descuento por empleado
        IF @TipoCliente = 'Empleado'
        BEGIN
            DECLARE @idPersonaCliente INT, @DescuentoEmpleadoPorc DECIMAL(5,2);

            SELECT @idPersonaCliente = idPersona FROM Clientes WHERE idCliente = @idCliente;
            SELECT @DescuentoEmpleadoPorc = PorcentajeDescuento FROM Empleados WHERE idPersona = @idPersonaCliente;

            IF @DescuentoEmpleadoPorc IS NOT NULL
            BEGIN
                DECLARE @DescuentoEmpleado DECIMAL(10,2) = (@Subtotal * @DescuentoEmpleadoPorc) / 100;
                SET @Subtotal = @Subtotal - @DescuentoEmpleado;
                SET @TipoPrecio = @TipoPrecio + ' + Empleado';
            END
        END

        -- Impuestos y total
        SET @IVA = (@Subtotal * @PorcIVA) / 100;
        SET @IEPS = (@Subtotal * @PorcIEPS) / 100;
        SET @Total = @Subtotal + @IVA + @IEPS;

        -- Insertar en Temp_Ventas
        INSERT INTO Temp_Ventas (
            idProducto, Cantidad, TipoPrecio, Subtotal, IVA, IEPS, Total,
            idPromocionMonto, idPromocionCantidad
        )
        VALUES (
            @idProducto, @Cantidad, @TipoPrecio, @Subtotal, @IVA, @IEPS, @Total,
            @idPromoMonto, @idPromoCantidad
        );

        COMMIT;
    END TRY
    BEGIN CATCH
        ROLLBACK;
        DECLARE @ErrorMessage NVARCHAR(4000), @ErrorSeverity INT, @ErrorState INT;
        SELECT 
            @ErrorMessage = ERROR_MESSAGE(),
            @ErrorSeverity = ERROR_SEVERITY(),
            @ErrorState = ERROR_STATE();
        RAISERROR (@ErrorMessage, @ErrorSeverity, @ErrorState);
    END CATCH
END;


GO
CREATE OR ALTER PROCEDURE sp_generarVenta
    @idCliente INT,
    @idEmpleado INT,
    @TipoPago VARCHAR(50) -- 'Contado' o 'Credito'
AS
BEGIN
    SET NOCOUNT ON;

    BEGIN TRY
        BEGIN TRANSACTION;

        -- Declaración de variables
        DECLARE @Subtotal DECIMAL(10,2) = 0,
                @IVA DECIMAL(10,2) = 0,
                @IEPS DECIMAL(10,2) = 0,
                @Total DECIMAL(10,2) = 0,
                @CantidadProductos INT = 0,
                @TipoCliente VARCHAR(20),
                @CreditoDisponible DECIMAL(10,2),
                @idVenta INT;

        -- Validar que el cliente exista
        IF NOT EXISTS (SELECT 1 FROM Clientes WHERE idCliente = @idCliente)
        BEGIN
            RAISERROR('El cliente no existe.', 16, 1);
            ROLLBACK;
            RETURN;
        END

        -- Validar que el empleado exista
        IF NOT EXISTS (SELECT 1 FROM Empleados WHERE idEmpleado = @idEmpleado)
        BEGIN
            RAISERROR('El empleado no existe.', 16, 1);
            ROLLBACK;
            RETURN;
        END

        -- Obtener tipo de cliente
        SELECT @TipoCliente = TipoCliente FROM Clientes WHERE idCliente = @idCliente;

        -- Sumar totales desde Temp_Ventas (ya con descuentos e impuestos)
        SELECT 
            @Subtotal = SUM(Subtotal),
            @IVA = SUM(IVA),
            @IEPS = SUM(IEPS),
            @CantidadProductos = SUM(Cantidad)
        FROM Temp_Ventas;

        -- Calcular el total final
        SET @Total = @Subtotal + @IVA + @IEPS;

        -- Validación de crédito si aplica
        IF @TipoPago = 'Credito'
        BEGIN
            SELECT @CreditoDisponible = CreditoDisponible FROM Clientes WHERE idCliente = @idCliente;

            IF @CreditoDisponible < @Total
            BEGIN
                -- Devolver el stock consumido en Temp_Ventas
                UPDATE Productos
                SET Stock = Stock + TV.Cantidad
                FROM Productos P
                INNER JOIN Temp_Ventas TV ON P.idProducto = TV.idProducto;

                RAISERROR('El cliente no tiene suficiente crédito disponible. El stock ha sido devuelto.', 16, 1);
                ROLLBACK;
                RETURN;
            END

            -- Reducir el crédito disponible
            UPDATE Clientes
            SET CreditoDisponible = CreditoDisponible - @Total
            WHERE idCliente = @idCliente;
        END
        ELSE IF @TipoPago = 'Contado'
        BEGIN
            IF @Total <= 0
            BEGIN
                -- Devolver el stock consumido en Temp_Ventas
                UPDATE Productos
                SET Stock = Stock + TV.Cantidad
                FROM Productos P
                INNER JOIN Temp_Ventas TV ON P.idProducto = TV.idProducto;

                RAISERROR('El monto total debe ser mayor a 0 para pagos en efectivo. El stock ha sido devuelto.', 16, 1);
                ROLLBACK;
                RETURN;
            END
        END

        -- Insertar venta
        INSERT INTO Ventas (
            idCliente, idEmpleado, Fecha, CantidadProductos,
            Subtotal, IVA, IEPS, Total, TipoPago
        )
        VALUES (
            @idCliente, @idEmpleado, GETDATE(), @CantidadProductos,
            @Subtotal, @IVA, @IEPS, @Total, @TipoPago
        );

        SET @idVenta = SCOPE_IDENTITY();

        -- Insertar detalles de venta (precio unitario y descuento calculado correctamente)
        INSERT INTO DetalleVenta (
            idVenta, idProducto, Cantidad, PrecioUnitario, Descuento,
            IVA, IEPS, Subtotal, Total, TipoPrecio, idPromocionMonto, idPromocionCantidad
        )
        SELECT 
            @idVenta,
            TV.idProducto,
            TV.Cantidad,
            CASE 
                WHEN TV.Cantidad > 100 THEN P.PrecioCompra * 1.10
                WHEN TV.Cantidad > 50 THEN P.PrecioMayoreo
                ELSE P.PrecioMenudeo
            END AS PrecioUnitario,
            CAST((TV.Cantidad * P.PrecioMenudeo - TV.Subtotal) AS DECIMAL(10,2)) AS Descuento,
            TV.IVA,
            TV.IEPS,
            TV.Subtotal,
            TV.Total,
            TV.TipoPrecio,
            TV.idPromocionMonto,
            TV.idPromocionCantidad
        FROM Temp_Ventas TV
        INNER JOIN Productos P ON P.idProducto = TV.idProducto;

        -- Limpiar tabla temporal
        DELETE FROM Temp_Ventas;

        COMMIT;
        PRINT 'Venta generada exitosamente.';
    END TRY
    BEGIN CATCH
        -- En caso de error, devolver el stock consumido
        IF @@TRANCOUNT > 0
        BEGIN
            ROLLBACK;

            -- Devolver el stock consumido en Temp_Ventas
            UPDATE Productos
            SET Stock = Stock + TV.Cantidad
            FROM Productos P
            INNER JOIN Temp_Ventas TV ON P.idProducto = TV.idProducto;
        END
        
        DELETE FROM Temp_Ventas;

        PRINT ERROR_MESSAGE();
    END CATCH
END;
GO


USE SistemaVentas;
Go
SELECT * FROM Temp_Ventas;

TRUNCATE TABLE Temp_Ventas;

select * from Usuarios;