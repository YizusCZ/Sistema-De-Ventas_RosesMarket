USE SistemaVentas;
GO

CREATE TABLE LOG_DEVOLUCIONES (
    idLogDevolucion INT PRIMARY KEY IDENTITY,
    idVenta INT NOT NULL,
    idProducto INT NULL FOREIGN KEY REFERENCES Productos(idProducto) ON DELETE SET NULL, 
    idEmpleado INT NOT NULL FOREIGN KEY REFERENCES Empleados(idEmpleado),
    Cantidad INT NOT NULL,
    TotalDevuelto DECIMAL(10,2) NOT NULL,
    Fecha DATE NOT NULL DEFAULT GETDATE(),
    Motivo NVARCHAR(255) NOT NULL
);
GO

CREATE OR ALTER PROCEDURE sp_DevolucionTotal
    @idVenta INT,
    @idEmpleado INT,
    @Motivo NVARCHAR(255)
AS
BEGIN
    SET NOCOUNT ON;

    BEGIN TRY
        BEGIN TRANSACTION;

        PRINT 'Iniciando procedimiento de devolución total...';

        -- Validar que la venta exista
        IF NOT EXISTS (SELECT 1 FROM Ventas WHERE idVenta = @idVenta)
        BEGIN
            RAISERROR('La venta no existe.', 16, 1);
            ROLLBACK;
            RETURN;
        END

        PRINT 'Venta encontrada. Obteniendo información...';

        -- Declarar variables
        DECLARE @TotalDevuelto DECIMAL(10,2) = 0;
        DECLARE @TipoPago VARCHAR(50), @idCliente INT, @CantidadTotal INT = 0;

        -- Obtener información de la venta
        SELECT @TipoPago = TipoPago, @idCliente = idCliente 
        FROM Ventas 
        WHERE idVenta = @idVenta;

        PRINT 'Devolviendo stock de los productos...';

        -- Devolver el stock de todos los productos de la venta
        UPDATE Productos
        SET Stock = Stock + DV.Cantidad
        FROM Productos P
        INNER JOIN DetalleVenta DV ON P.idProducto = DV.idProducto
        WHERE DV.idVenta = @idVenta;

        PRINT 'Calculando el total devuelto...';

        -- Calcular el total devuelto y cantidad total
        SELECT 
            @TotalDevuelto = SUM(DV.Total),
            @CantidadTotal = SUM(DV.Cantidad)
        FROM DetalleVenta DV
        WHERE DV.idVenta = @idVenta;

        PRINT 'Registrando devolución total en LOG_DEVOLUCIONES...';

        -- Registrar una sola entrada en LOG_DEVOLUCIONES (devolución total)
        INSERT INTO LOG_DEVOLUCIONES (idVenta, idProducto, idEmpleado, Cantidad, TotalDevuelto, Motivo, Fecha)
        VALUES (@idVenta, NULL, @idEmpleado, @CantidadTotal, @TotalDevuelto, @Motivo, GETDATE());

        PRINT 'Actualizando la tabla Ventas...';

        -- Reiniciar los totales de la venta
        UPDATE Ventas
        SET Subtotal = 0, IVA = 0, IEPS = 0, Total = 0
        WHERE idVenta = @idVenta;

        PRINT 'Eliminando detalles de la venta...';

        -- Eliminar los detalles de la venta
        DELETE FROM DetalleVenta WHERE idVenta = @idVenta;

        -- Devolver crédito si aplica
        IF @TipoPago = 'Credito'
        BEGIN
            PRINT 'Devolviendo crédito al cliente...';
            UPDATE Clientes
            SET CreditoDisponible = CreditoDisponible + @TotalDevuelto
            WHERE idCliente = @idCliente;
        END

        PRINT 'Eliminando la venta...';

        -- Eliminar la venta
        DELETE FROM Ventas WHERE idVenta = @idVenta;

        COMMIT;
        PRINT 'Devolución total registrada exitosamente.';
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


GO
CREATE OR ALTER PROCEDURE sp_DevolucionParcial
    @idVenta INT,
    @idProducto INT,
    @Cantidad INT,
    @idEmpleado INT,
    @Motivo NVARCHAR(255)
AS
BEGIN
    SET NOCOUNT ON;

    BEGIN TRY
        BEGIN TRANSACTION;

        PRINT 'Validando existencia del producto en la venta...';

        -- Validar que la venta y el producto existan en DetalleVenta
        IF NOT EXISTS (
            SELECT 1 FROM DetalleVenta 
            WHERE idVenta = @idVenta AND idProducto = @idProducto
        )
        BEGIN
            RAISERROR('El producto no está asociado a la venta.', 16, 1);
            ROLLBACK;
            RETURN;
        END

        PRINT 'Obteniendo información del producto en la venta...';

        DECLARE 
            @CantidadVendida INT, 
            @PrecioUnitario DECIMAL(10,2), 
            @TotalDevuelto DECIMAL(10,2),
            @SubtotalUnitario DECIMAL(10,2);

        SELECT 
            @CantidadVendida = Cantidad, 
            @PrecioUnitario = PrecioUnitario,
            @SubtotalUnitario = Subtotal / Cantidad
        FROM DetalleVenta
        WHERE idVenta = @idVenta AND idProducto = @idProducto;

        IF @Cantidad > @CantidadVendida
        BEGIN
            RAISERROR('La cantidad a devolver excede la cantidad vendida.', 16, 1);
            ROLLBACK;
            RETURN;
        END

        SET @TotalDevuelto = @Cantidad * @PrecioUnitario;

        PRINT 'Actualizando stock del producto...';

        -- Actualizar stock
        UPDATE Productos
        SET Stock = Stock + @Cantidad
        WHERE idProducto = @idProducto;

        PRINT 'Actualizando detalle de la venta...';

        -- Actualizar DetalleVenta
        UPDATE DetalleVenta
        SET 
            Cantidad = Cantidad - @Cantidad,
            Subtotal = Subtotal - (@SubtotalUnitario * @Cantidad),
            Total = Total - @TotalDevuelto
        WHERE idVenta = @idVenta AND idProducto = @idProducto;

        -- Eliminar el detalle si ya no queda nada
        DELETE FROM DetalleVenta
        WHERE idVenta = @idVenta AND idProducto = @idProducto AND Cantidad = 0;

        PRINT 'Actualizando totales en la tabla Ventas...';

        -- Actualizar la tabla Ventas
        UPDATE Ventas
        SET 
            Subtotal = Subtotal - (@SubtotalUnitario * @Cantidad),
            Total = Total - @TotalDevuelto
        WHERE idVenta = @idVenta;

        PRINT 'Registrando en LOG_DEVOLUCIONES...';

        -- Registrar la devolución en el log
        INSERT INTO LOG_DEVOLUCIONES 
        (idVenta, idProducto, idEmpleado, Cantidad, TotalDevuelto, Motivo, Fecha)
        VALUES 
        (@idVenta, @idProducto, @idEmpleado, @Cantidad, @TotalDevuelto, @Motivo, GETDATE());

        PRINT 'Verificando si la venta debe eliminarse...';

        -- Verificar tipo de pago
        DECLARE @TipoPago VARCHAR(50), @idCliente INT;
        SELECT @TipoPago = TipoPago, @idCliente = idCliente 
        FROM Ventas WHERE idVenta = @idVenta;

        -- Devolver crédito si aplica
        IF @TipoPago = 'Credito'
        BEGIN
            UPDATE Clientes
            SET CreditoDisponible = CreditoDisponible + @TotalDevuelto
            WHERE idCliente = @idCliente;
        END

        -- Eliminar la venta si ya no tiene productos
        IF NOT EXISTS (
            SELECT 1 FROM DetalleVenta WHERE idVenta = @idVenta
        )
        BEGIN
            PRINT 'Eliminando la venta porque ya no tiene productos...';

            -- Registrar el crédito total devuelto si aplica
            IF @TipoPago = 'Credito'
            BEGIN
                DECLARE @CreditoTotalDevuelto DECIMAL(10,2);
                SELECT @CreditoTotalDevuelto = Total FROM Ventas WHERE idVenta = @idVenta;

                UPDATE Clientes
                SET CreditoDisponible = CreditoDisponible + @CreditoTotalDevuelto
                WHERE idCliente = @idCliente;
            END

            DELETE FROM Ventas WHERE idVenta = @idVenta;
        END

        COMMIT;
        PRINT 'Devolución parcial registrada exitosamente.';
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


CREATE TRIGGER TR_LogDevoluciones_ValidateVentaExists
ON LOG_DEVOLUCIONES
INSTEAD OF INSERT
AS
BEGIN
    SET NOCOUNT ON;

    DECLARE @idVentaAttempted INT;
    DECLARE @VentaExists INT;

    
    SELECT @idVentaAttempted = idVenta FROM inserted;

    SELECT @VentaExists = COUNT(*)
    FROM Ventas
    WHERE idVenta = @idVentaAttempted;

    IF @VentaExists = 0
    BEGIN
        RAISERROR ('Error: El idVenta especificado (%d) no existe en la tabla Ventas. No se puede registrar la devolución.', 16, 1, @idVentaAttempted);
        RETURN;
    END
    ELSE
    BEGIN
        INSERT INTO LOG_DEVOLUCIONES (
            idVenta,
            idProducto,
            idEmpleado,
            Cantidad,
            TotalDevuelto,
            Fecha,
            Motivo
        )
        SELECT
            i.idVenta,
            i.idProducto,
            i.idEmpleado,
            i.Cantidad,
            i.TotalDevuelto,
            ISNULL(i.Fecha, GETDATE()), 
            i.Motivo
        FROM
            inserted i;
    END
END;
GO