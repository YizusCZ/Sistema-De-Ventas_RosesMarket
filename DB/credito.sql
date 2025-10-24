USE SistemaVentas;
GO

CREATE TABLE LOG_CREDITO (
    idLogCredito INT PRIMARY KEY IDENTITY,
    idCliente INT NOT NULL FOREIGN KEY REFERENCES Clientes(idCliente),
    Fecha DATE NOT NULL DEFAULT GETDATE(),
    Accion VARCHAR(50) NOT NULL,
    Detalle NVARCHAR(MAX) NOT NULL,
    Anterior NVARCHAR(MAX) NULL,
    Nuevo NVARCHAR(MAX) NULL
);
GO

CREATE VIEW clientesMasCompras 
AS
            SELECT TOP 5 CONCAT(Pers.Nombres, ' ', Pers.Paterno) AS NombreCompleto, COUNT(V.idVenta) AS NumeroCompras
            FROM Ventas V
            INNER JOIN Clientes Cli ON V.idCliente = Cli.idCliente
            INNER JOIN Personas Pers ON Cli.idPersona = Pers.idPersona
            GROUP BY V.idCliente, CONCAT(Pers.Nombres, ' ', Pers.Paterno)
            HAVING COUNT(V.idVenta) > 0 
            ORDER BY NumeroCompras DESC
GO     

CREATE OR ALTER TRIGGER ActualizarCredito
ON Clientes
AFTER UPDATE
AS
BEGIN
    SET NOCOUNT ON;

    INSERT INTO LOG_CREDITO (idCliente, Fecha, Accion, Detalle, Anterior, Nuevo)
    SELECT
        i.idCliente,
        GETDATE(),
        'Actualización de Crédito',
        'Se actualizó el crédito del cliente con ID ' + CAST(i.idCliente AS NVARCHAR),
        'LimiteCredito: ' + CAST(d.LimiteCredito AS NVARCHAR) + 
            ', CreditoDisponible: ' + CAST(d.CreditoDisponible AS NVARCHAR),
        'LimiteCredito: ' + CAST(i.LimiteCredito AS NVARCHAR) + 
            ', CreditoDisponible: ' + CAST(i.CreditoDisponible AS NVARCHAR)
    FROM
        INSERTED i
    JOIN
        DELETED d ON i.idCliente = d.idCliente
    WHERE
        i.LimiteCredito <> d.LimiteCredito 
        OR i.CreditoDisponible <> d.CreditoDisponible;
END;
GO


