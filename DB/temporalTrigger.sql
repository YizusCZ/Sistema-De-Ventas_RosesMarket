USE SistemaVentas;
GO

CREATE TABLE InfoAuditoriaResponsable (
    IdResponsable INT PRIMARY KEY
);

TRUNCATE TABLE InfoAuditoriaResponsable;

GO
CREATE VIEW vw_datosMarket 
AS
SELECT
        'ROSES MARKET S.A. DE C.V.' AS NombreEmpresa,
        'XYZ123456ABC' AS RFCEmpresa,
        'Calle Falsa 123, Colonia Centro, Ciudad Yuriria, Estado Guanajuato, C.P. 38940' AS DireccionEmpresa,
        '../public/images/logo_empresa.png' AS RutaLogoEmpresa, 
        'Regimen Fiscal 612' AS RegimenFiscalEmpresa;

GO
CREATE OR ALTER PROCEDURE sp_obtenerDatosFactura
    @idVenta INT
AS
BEGIN
    SET NOCOUNT ON;

    SELECT * FROM vw_datosMarket

    SELECT -- Datos Venta y Cliente
        V.idVenta, V.Fecha AS FechaVenta, V.TipoPago, V.Subtotal AS SubtotalVenta, V.IVA AS IVAVenta,
        V.IEPS AS IEPSVenta, V.Total AS TotalVenta, V.CantidadProductos AS CantidadTotalProductos,
        C.idCliente, PC.Nombres AS NombreCliente, PC.Paterno AS PaternoCliente, PC.Materno AS MaternoCliente,
        ISNULL(PC.RFC, 'XAXX010101000') AS RFCCliente,
        ISNULL(PC.Email, '') AS EmailCliente, ISNULL(PC.Telefono, '') AS TelefonoCliente,
        E.idEmpleado, PE.Nombres + ' ' + PE.Paterno + ISNULL(' ' + PE.Materno, '') AS NombreEmpleado
        -- Añadir dirección de cliente si es necesario y tienes una tabla para ello.
    FROM Ventas V
    JOIN Clientes C ON V.idCliente = C.idCliente JOIN Personas PC ON C.idPersona = PC.idPersona
    JOIN Empleados E ON V.idEmpleado = E.idEmpleado JOIN Personas PE ON E.idPersona = PE.idPersona
    WHERE V.idVenta = @idVenta;

    SELECT -- Detalles Venta
        DV.idProducto, P.Nombre AS NombreProducto, P.idProducto AS CodigoProductoInterno, -- Usando idProducto
        P.Descripcion AS DescripcionProducto, DV.Cantidad, DV.PrecioUnitario, DV.Descuento,
        DV.Subtotal AS SubtotalProducto, DV.IVA AS IVAProducto, DV.IEPS AS IEPSProducto,
        DV.Total AS TotalProducto, DV.TipoPrecio
    FROM DetalleVenta DV
    JOIN Productos P ON DV.idProducto = P.idProducto
    WHERE DV.idVenta = @idVenta;
END;
GO


CREATE VIEW vw_Perfil
AS
    SELECT 
                p.Nombres AS NombrePersona, 
                p.Paterno, 
                p.Materno, 
                p.Email, 
                e.FechaContratacion 
            FROM Empleados e
            JOIN Personas p ON e.idPersona = p.idPersona 
            WHERE e.idEmpleado = idEmpleado
