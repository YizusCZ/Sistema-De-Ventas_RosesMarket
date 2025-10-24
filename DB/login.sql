USE SistemaVentas;
GO

CREATE VIEW vw_NombreUsuario
AS
SELECT CONCAT(P.Nombres, ' ', P.Paterno, ' ', P.Materno) AS NombreCompleto, U.Usuario
FROM Usuarios U
JOIN Empleados E ON U.idEmpleado = E.idEmpleado
JOIN Personas P ON E.idPersona = P.idPersona
WHERE U.Usuario IS NOT NULL;