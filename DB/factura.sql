USE SistemaVentas;
GO

CREATE OR ALTER PROCEDURE sp_obtenerDatosFactura
    @idVenta INT
AS
BEGIN
    SET NOCOUNT ON;

    -- Datos de la Empresa (Ejemplo - Deberías tener una tabla para esto o configurarlos en PHP)
    SELECT * FROM vw_datosMarket;
    -- Datos de la Venta Principal
    SELECT
        V.idVenta,
        V.Fecha AS FechaVenta,
        V.TipoPago,
        V.Subtotal AS SubtotalVenta,
        V.IVA AS IVAVenta,
        V.IEPS AS IEPSVenta,
        V.Total AS TotalVenta,
        V.CantidadProductos AS CantidadTotalProductos,
        C.idCliente,
        PC.Nombres AS NombreCliente,
        PC.Paterno AS PaternoCliente,
        PC.Materno AS MaternoCliente,
        ISNULL(PC.RFC, 'XAXX010101000') AS RFCCliente, -- RFC Genérico si es nulo
        ISNULL(D.Calle, '') + 
            CASE WHEN D.NumeroExterior IS NOT NULL THEN ' #' + D.NumeroExterior ELSE '' END +
            CASE WHEN D.NumeroInterior IS NOT NULL THEN ' Int. ' + D.NumeroInterior ELSE '' END +
            CASE WHEN D.Colonia IS NOT NULL THEN ', Col. ' + D.Colonia ELSE '' END +
            CASE WHEN D.Ciudad IS NOT NULL THEN ', ' + D.Ciudad ELSE '' END +
            CASE WHEN D.Estado IS NOT NULL THEN ', ' + D.Estado ELSE '' END +
            CASE WHEN D.CodigoPostal IS NOT NULL THEN ', C.P. ' + D.CodigoPostal ELSE '' END
        AS DireccionCompletaCliente,
        ISNULL(PC.Email, '') AS EmailCliente,
        ISNULL(PC.Telefono, '') AS TelefonoCliente,
        E.idEmpleado,
        PE.Nombres + ' ' + PE.Paterno + ISNULL(' ' + PE.Materno, '') AS NombreEmpleado
    FROM Ventas V
    JOIN Clientes C ON V.idCliente = C.idCliente
    JOIN Personas PC ON C.idPersona = PC.idPersona
    LEFT JOIN Direcciones D ON PC.idPersona = D.idPersona AND D.TipoDireccion = 'Fiscal' -- O el tipo principal
    JOIN Empleados E ON V.idEmpleado = E.idEmpleado
    JOIN Personas PE ON E.idPersona = PE.idPersona
    WHERE V.idVenta = @idVenta;

    -- Detalles de la Venta
    SELECT
        DV.idProducto,
        P.Nombre AS NombreProducto,
        ISNULL(P.CodigoBarras, 'N/A') AS CodigoBarras,
        P.Descripcion AS DescripcionProducto,
        DV.Cantidad,
        DV.PrecioUnitario,
        DV.Descuento,
        DV.Subtotal AS SubtotalProducto,
        DV.IVA AS IVAProducto,
        DV.IEPS AS IEPSProducto,
        DV.Total AS TotalProducto,
        DV.TipoPrecio
        -- ,ISNULL(UM.Nombre, 'PZA') AS UnidadMedida -- Descomentar si tienes tabla UnidadesMedida
    FROM DetalleVenta DV
    JOIN Productos P ON DV.idProducto = P.idProducto
    -- LEFT JOIN UnidadesMedida UM ON P.idUnidadMedida = UM.idUnidadMedida -- Descomentar si tienes tabla UnidadesMedida
    WHERE DV.idVenta = @idVenta;
END;
GO