USE SistemaVentas;
GO

-- TABLA DE ALMACENAMIENTO PRINCIPAL
CREATE TABLE codigosPostales(
    id INT IDENTITY PRIMARY KEY,
    cp INT,
    idTipoAsentamiento INT,
    TipoAsentamiento VARCHAR(100),
    Asentamiento VARCHAR(100),
    idCiudad INT,
    Ciudad VARCHAR(100),
    idMunicipio INT,
    Municipio VARCHAR(100),
    idEstado INT,
    Estado VARCHAR(100),
    idAsentamiento INT,
    idPais INT,
);

-- CONTROLADOR DE NULOS (TRIGGER)
GO
CREATE TRIGGER DeleteNullCP
ON codigosPostales
AFTER INSERT, UPDATE
AS
BEGIN
    DELETE FROM codigosPostales WHERE cp IS NULL;
END;


-- INSERTAR CODIGOS POSTALES (STORED PROCEDURE)
GO
CREATE OR ALTER PROCEDURE InsertarCP
    @cp INT,
    @idTipoAsentamiento INT,
    @TipoAsentamiento VARCHAR(100),
    @Asentamiento VARCHAR(100),
    @idCiudad INT,
    @Ciudad VARCHAR(100),
    @idMunicipio INT,
    @Municipio VARCHAR(100),
    @idEstado INT,
    @Estado VARCHAR(100),
    @idAsentamiento INT,
    @idPais INT
AS
BEGIN
    INSERT INTO codigosPostales (
        cp, idTipoAsentamiento, TipoAsentamiento, Asentamiento,
        idCiudad, Ciudad, idMunicipio, Municipio,
        idEstado, Estado, idAsentamiento, idPais
    )
    VALUES (
        @cp, @idTipoAsentamiento, @TipoAsentamiento, @Asentamiento,
        @idCiudad, @Ciudad, @idMunicipio, @Municipio,
        @idEstado, @Estado, @idAsentamiento, @idPais
    );
END;
GO

-- INSERTAR EN LA TABLA DE DEPURACION LOS 32 ESTADOS 
DECLARE @estadoTabla NVARCHAR(255);
DECLARE @sql NVARCHAR(MAX);
DECLARE @cp INT, @idTipoAsentamiento INT, @TipoAsentamiento VARCHAR(100),
    @Asentamiento VARCHAR(100), @idCiudad INT, @Ciudad VARCHAR(100),
    @idMunicipio INT, @Municipio VARCHAR(100), @idEstado INT, @Estado VARCHAR(100);

DECLARE estadosCursor CURSOR FOR
SELECT nombreTabla FROM (
    VALUES 
    ('Aguascalientes'),
    ('Baja_California'),
    ('Baja_California_Sur'),
    ('Campeche'),
    ('Chiapas'),
    ('Chihuahua'),
    ('Ciudad_de_México'),
    ('Coahuila_de_Zaragoza'),
    ('Colima'),
    ('Durango'),
    ('Guanajuato'),
    ('Guerrero'),
    ('Hidalgo'),
    ('Jalisco'),
    ('México'),
    ('Michoacán'),
    ('Morelos'),
    ('Nayarit'),
    ('Nuevo_León'),
    ('Oaxaca'),
    ('Puebla'),
    ('Querétaro'),
    ('Quintana_Roo'),
    ('San_Luis_Potosí'),
    ('Sinaloa'),
    ('Sonora'),
    ('Tabasco'),
    ('Tamaulipas'),
    ('Tlaxcala'),
    ('Veracruz'),
    ('Yucatán'),
    ('Zacatecas')
) AS Estados(nombreTabla);

OPEN estadosCursor;

FETCH NEXT FROM estadosCursor INTO @estadoTabla;

WHILE @@FETCH_STATUS = 0
BEGIN
    SET @sql = N'
        INSERT INTO codigosPostales (cp, idTipoAsentamiento, TipoAsentamiento, Asentamiento, idCiudad, Ciudad, idMunicipio, Municipio, idEstado, Estado, IdAsentamiento, idPais)
        SELECT d_codigo, c_tipo_asenta, d_tipo_asenta, d_asenta, c_cve_ciudad, d_ciudad, c_mnpio, D_mnpio, c_estado, d_estado, NULL, 1
        FROM ' + @estadoTabla;

    EXEC sp_executesql @sql;

    FETCH NEXT FROM estadosCursor INTO @estadoTabla;
END;

CLOSE estadosCursor;
DEALLOCATE estadosCursor;

-- Paises
CREATE TABLE Paises(
    idPais INT NOT NULL PRIMARY KEY IDENTITY,
    Pais VARCHAR(100)
);
GO

-- INSERTAR PAISES (STORED PROCEDURE)
CREATE OR ALTER PROCEDURE sp_insertarPais
    @Nombre VARCHAR(100)
AS
BEGIN
    IF EXISTS (SELECT 1 FROM Paises WHERE Pais = @Nombre)
    BEGIN
        PRINT 'El país ya existe.';
        RETURN;
    END

    INSERT INTO Paises (Pais)
    VALUES (@Nombre);
END;
GO

EXEC SP_insertarPais 'México';
GO

-- Estados
CREATE TABLE Estados(
    idEstado INT PRIMARY KEY,
    idPais INT CONSTRAINT FK_PaisEstado FOREIGN KEY REFERENCES Paises(idPais),
    Estado VARCHAR(80)
);
GO

-- INSERTAR ESTADOS (STORED PROCEDURE)
CREATE OR ALTER PROCEDURE sp_insertarEstado
    @idEstado INT,
    @idPais INT,
    @Nombre VARCHAR(80)
AS
BEGIN
    IF EXISTS (SELECT 1 FROM Estados WHERE idEstado = @idEstado)
    BEGIN
        PRINT 'El estado ya existe.';
        RETURN;
    END


    INSERT INTO Estados (idEstado, idPais, Estado)
    VALUES (@idEstado, @idPais, @Nombre);
END;
GO

--Municipios
CREATE TABLE Municipios(
    idMunicipio INT NOT NULL PRIMARY KEY IDENTITY,
    c_Municipio INT,
    Municipio VARCHAR(100),
    idEstado INT CONSTRAINT FK_EstadoMunicipio FOREIGN KEY REFERENCES Estados(idEstado)
);
GO

CREATE OR ALTER PROCEDURE sp_insertarMunicipio
    @c_Municipio INT,
    @Nombre VARCHAR(100),
    @idEstado INT
AS
BEGIN
    INSERT INTO Municipios (c_Municipio, Municipio, idEstado)
    VALUES (@c_Municipio, @Nombre, @idEstado);
END;
GO

-- Ciudades
CREATE TABLE Ciudades(
    idCiudad INT NOT NULL PRIMARY KEY IDENTITY,
    c_Ciudad INT,
    Ciudad VARCHAR(50),
    idMunicipio INT CONSTRAINT FK_MunicipioCiudad FOREIGN KEY REFERENCES Municipios(idMunicipio)
);


-- INSERTAR CIUDADES (STORED PROCEDURE)
GO
CREATE OR ALTER PROCEDURE sp_insertarCiudad
    @c_Ciudad INT,
    @Nombre VARCHAR(50),
    @idMunicipio INT
AS
BEGIN
    INSERT INTO Ciudades (c_Ciudad, Ciudad, idMunicipio)
    VALUES (@c_Ciudad, @Nombre, @idMunicipio);
END;
GO

-- Asentamientos
CREATE TABLE TipoAsentamiento(
    idTipoAsentamiento int NOT NULL PRIMARY KEY,
    TipoAsentamiento VARCHAR(100)
);
GO

-- INSERTAR TIPO DE ASENTAMIENTO (STORED PROCEDURE)
CREATE PROCEDURE sp_insertarTipoAsentamiento
    @idTipoAsentamiento INT,
    @Nombre VARCHAR(100)
AS
BEGIN
    INSERT INTO TipoAsentamiento (idTipoAsentamiento, TipoAsentamiento)
    VALUES (@idTipoAsentamiento, @Nombre);
END;
GO

-- Asentamientos
CREATE TABLE Asentamientos(
    idAsentamiento INT NOT NULL PRIMARY KEY IDENTITY,
    c_Asentamiento INT,
    Asentamiento VARCHAR(100),
    idTipoAsentamiento INT CONSTRAINT FK_TipoAsentamientoAsentamiento FOREIGN KEY REFERENCES TipoAsentamiento(idTipoAsentamiento),
    idMunicipio int CONSTRAINT FK_MunicipioAsentamiento FOREIGN KEY REFERENCES Municipios(idMunicipio),
);
GO

-- INSERTAR ASENTAMIENTOS (STORED PROCEDURE)
CREATE OR ALTER PROCEDURE sp_insertarAsentamiento
    @c_Asentamiento INT,
    @Nombre VARCHAR(100),
    @idTipoAsentamiento INT,
    @idMunicipio INT
AS
BEGIN
    INSERT INTO Asentamientos (c_Asentamiento, Asentamiento, idTipoAsentamiento, idMunicipio)
    VALUES (@c_Asentamiento, @Nombre, @idTipoAsentamiento, @idMunicipio);
END;
GO

-- LLENADO DE TABLAS (CURSORS)
DECLARE @idEstado INT, @Estado VARCHAR(80);

DECLARE estadosCursor CURSOR FOR
SELECT DISTINCT idEstado, Estado
FROM codigosPostales
ORDER BY idEstado ASC;

OPEN estadosCursor;

FETCH NEXT FROM estadosCursor INTO @idEstado, @Estado;

WHILE @@FETCH_STATUS = 0
BEGIN
    EXEC sp_insertarEstado @idEstado = @idEstado, @idPais = 1, @Nombre = @Estado;
    FETCH NEXT FROM estadosCursor INTO @idEstado, @Estado;
END;

CLOSE estadosCursor;
DEALLOCATE estadosCursor;
GO

DECLARE @idMunicipio INT, @Municipio VARCHAR(100), @idEstado INT;

DECLARE municipiosCursor CURSOR FOR
SELECT DISTINCT idMunicipio, Municipio, idEstado
FROM codigosPostales
ORDER BY idMunicipio ASC;

OPEN municipiosCursor;

FETCH NEXT FROM municipiosCursor INTO @idMunicipio, @Municipio, @idEstado;

WHILE @@FETCH_STATUS = 0
BEGIN
    EXEC sp_insertarMunicipio @c_Municipio = @idMunicipio, @Nombre = @Municipio, @idEstado = @idEstado;
    FETCH NEXT FROM municipiosCursor INTO @idMunicipio, @Municipio, @idEstado;
END;

CLOSE municipiosCursor;
DEALLOCATE municipiosCursor;
GO


DECLARE @idCiudad INT, @Ciudad VARCHAR(50), @idMunicipio INT, @idEstado INT;

DECLARE ciudadesCursor CURSOR FOR
SELECT DISTINCT idCiudad, Ciudad, idMunicipio, idEstado
FROM codigosPostales
ORDER BY idCiudad ASC;

OPEN ciudadesCursor;

FETCH NEXT FROM ciudadesCursor INTO @idCiudad, @Ciudad, @idMunicipio, @idEstado;

WHILE @@FETCH_STATUS = 0
BEGIN
    EXEC sp_insertarCiudad @c_Ciudad = @idCiudad, @Nombre = @Ciudad, @idMunicipio = @idMunicipio;
    FETCH NEXT FROM ciudadesCursor INTO @idCiudad, @Ciudad, @idMunicipio, @idEstado;
END;

CLOSE ciudadesCursor;
DEALLOCATE ciudadesCursor;
GO


DECLARE @idTipoAsentamiento INT, @TipoAsentamiento VARCHAR(100);

DECLARE tipoAsentamientoCursor CURSOR FOR
SELECT DISTINCT idTipoAsentamiento, TipoAsentamiento
FROM codigosPostales
ORDER BY idTipoAsentamiento ASC;

OPEN tipoAsentamientoCursor;

FETCH NEXT FROM tipoAsentamientoCursor INTO @idTipoAsentamiento, @TipoAsentamiento;

WHILE @@FETCH_STATUS = 0
BEGIN
    EXEC sp_insertarTipoAsentamiento @idTipoAsentamiento = @idTipoAsentamiento, @Nombre = @TipoAsentamiento;
    FETCH NEXT FROM tipoAsentamientoCursor INTO @idTipoAsentamiento, @TipoAsentamiento;
END;

CLOSE tipoAsentamientoCursor;
DEALLOCATE tipoAsentamientoCursor;

DECLARE @idAsentamiento INT, @Asentamiento VARCHAR(100), @idTipoAsentamiento INT, @idMunicipio INT;

DECLARE asentamientoCursor CURSOR FOR
SELECT DISTINCT idAsentamiento, Asentamiento, idTipoAsentamiento, idMunicipio
FROM codigosPostales
ORDER BY idAsentamiento ASC;

OPEN asentamientoCursor;

FETCH NEXT FROM asentamientoCursor INTO @idAsentamiento, @Asentamiento, @idTipoAsentamiento, @idMunicipio;

WHILE @@FETCH_STATUS = 0
BEGIN
    EXEC sp_insertarAsentamiento 
        @c_Asentamiento = @idAsentamiento, 
        @Nombre = @Asentamiento, 
        @idTipoAsentamiento = @idTipoAsentamiento, 
        @idMunicipio = @idMunicipio;

    FETCH NEXT FROM asentamientoCursor INTO @idAsentamiento, @Asentamiento, @idTipoAsentamiento, @idMunicipio;
END;

CLOSE asentamientoCursor;
DEALLOCATE asentamientoCursor;

-- ACTUALIZAR TABLA PRINCIPAL Y ESTABLECER RELACIONES
UPDATE codigosPostales
SET idAsentamiento = a.idAsentamiento
FROM codigosPostales d
INNER JOIN Asentamientos a ON d.Asentamiento = a.Asentamiento;

UPDATE codigosPostales
SET idTipoAsentamiento = t.idTipoAsentamiento
FROM codigosPostales d
INNER JOIN TipoAsentamiento t ON d.TipoAsentamiento = t.TipoAsentamiento;

UPDATE codigosPostales
SET idCiudad = c.idCiudad
FROM codigosPostales d
INNER JOIN Ciudades c ON d.Ciudad = c.Ciudad;


UPDATE codigosPostales
SET idMunicipio = m.idMunicipio
FROM codigosPostales d
INNER JOIN Municipios m ON d.Municipio = m.Municipio;


UPDATE codigosPostales
SET idEstado = e.idEstado
FROM codigosPostales d
INNER JOIN Estados e ON d.Estado = e.Estado;

-- ELIMINAR COLUMNAS QUE YA NO SE NECESITAN
ALTER TABLE codigosPostales DROP COLUMN TipoAsentamiento;
ALTER TABLE codigosPostales DROP COLUMN Asentamiento;
ALTER TABLE codigosPostales DROP COLUMN Ciudad;
ALTER TABLE codigosPostales DROP COLUMN Municipio;
ALTER TABLE codigosPostales DROP COLUMN Estado;

SELECT * FROM codigosPostales WHERE cp = 38953;

-- FUNCION DE BUSQUEDA DE CODIGOS POSTALES
GO
CREATE OR ALTER FUNCTION buscarCP(@CP INT) 
RETURNS TABLE
AS
RETURN(
    SELECT cp.id, cp.cp, t.TipoAsentamiento, a.Asentamiento, 
           c.Ciudad AS Ciudad, m.Municipio, e.Estado, p.Pais
    FROM codigosPostales cp
    INNER JOIN TipoAsentamiento t ON cp.idTipoAsentamiento = t.idTipoAsentamiento
    INNER JOIN Asentamientos a ON cp.idAsentamiento = a.idAsentamiento
    LEFT JOIN Ciudades c ON cp.idCiudad = c.idCiudad  
    INNER JOIN Municipios m ON cp.idMunicipio = m.idMunicipio
    INNER JOIN Estados e ON cp.idEstado = e.idEstado
    INNER JOIN Paises p ON e.idPais = p.idPais
    WHERE cp.cp = @CP
);
GO


SELECT * FROM buscarCP(22000);

GO
CREATE OR ALTER FUNCTION f_detalleCP(@idCodigo INT)
RETURNS VARCHAR(1000)
AS
BEGIN
    DECLARE @result VARCHAR(1000);
    DECLARE @codigo INT;
    DECLARE @TipoAsentamiento VARCHAR(100) = 'N/A';
    DECLARE @Asentamiento VARCHAR(100) = 'N/A';
    DECLARE @Ciudad VARCHAR(100) = 'N/A';
    DECLARE @Municipio VARCHAR(100) = 'N/A';
    DECLARE @Estado VARCHAR(100) = 'N/A';
    DECLARE @Pais VARCHAR(100) = 'N/A';

    SELECT 
        @codigo = cp.cp,
        @TipoAsentamiento = ISNULL(t.TipoAsentamiento, 'N/A'),
        @Asentamiento = ISNULL(a.Asentamiento, 'N/A'),
        @Ciudad = ISNULL(c.Ciudad, 'N/A'),
        @Municipio = ISNULL(m.Municipio, 'N/A'),
        @Estado = ISNULL(e.Estado, 'N/A'),
        @Pais = ISNULL(p.Pais, 'N/A')
    FROM codigosPostales cp
    LEFT JOIN TipoAsentamiento t ON cp.idTipoAsentamiento = t.idTipoAsentamiento
    LEFT JOIN Asentamientos a ON cp.idAsentamiento = a.idAsentamiento
    LEFT JOIN Ciudades c ON cp.idCiudad = c.idCiudad
    LEFT JOIN Municipios m ON cp.idMunicipio = m.idMunicipio
    LEFT JOIN Estados e ON cp.idEstado = e.idEstado
    LEFT JOIN Paises p ON cp.idPais = p.idPais
    WHERE cp.id = @idCodigo;

    IF @codigo IS NOT NULL
    BEGIN
        SET @result = 'CP: ' + CAST(@codigo AS VARCHAR(50)) + ', ' +
                      'Asentamiento: ' + @Asentamiento + ', ' +
                      'Tipo de Asentamiento: ' + @TipoAsentamiento + ', ' +
                      'Ciudad: ' + @Ciudad + ', ' +
                      'Municipio: ' + @Municipio + ', ' +
                      'Estado: ' + @Estado + ', ' +
                      'Pais: ' + @Pais + '.';
    END
    ELSE
    BEGIN
        SET @result = 'NO EXISTE EL CODIGO POSTAL INTRODUCIDO';
    END

    RETURN @result;
END;
GO

SELECT dbo.f_detalleCP(3705) AS DetalleCP;

SELECT * FROM codigosPostales;