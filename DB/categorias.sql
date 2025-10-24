USE SistemaVentas;
GO

CREATE TABLE Categorias (
    idCategoria INT PRIMARY KEY IDENTITY,
    Nombre VARCHAR(100) NOT NULL UNIQUE,
);
GO

CREATE OR ALTER PROCEDURE sp_insertarCategoria
    @Nombre VARCHAR(100)
AS
BEGIN
    INSERT INTO Categorias (Nombre)
    VALUES (@Nombre);
END;
GO

CREATE OR ALTER PROCEDURE sp_actualizarCategoria
    @idCategoria INT,
    @Nombre VARCHAR(100)
AS
BEGIN 
    UPDATE Categorias
    SET Nombre = @Nombre
    WHERE idCategoria = @idCategoria;
END;

GO
CREATE OR ALTER PROCEDURE sp_eliminarCategoria
    @idCategoria INT
AS
BEGIN
    DELETE FROM Categorias
    WHERE idCategoria = @idCategoria;
END;
GO

CREATE VIEW vw_categorias AS
SELECT idCategoria, Nombre
FROM Categorias;
GO

