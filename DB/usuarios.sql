USE SistemaVentas;
GO

SELECT * FROM Usuarios;

-- TABLA DE PERSONAS (INFORMACION PERSONAL A HEREDAR)
CREATE TABLE Personas (
    idPersona INT PRIMARY KEY IDENTITY,
    Nombres VARCHAR(100) NOT NULL,
    Paterno VARCHAR(100) NOT NULL,
    Materno VARCHAR(100) NOT NULL,
    CURP VARCHAR(18) NOT NULL UNIQUE,
    RFC VARCHAR(13) NOT NULL UNIQUE,
    FechaNacimiento DATE NOT NULL,
    Genero VARCHAR(1) NOT NULL CHECK (Genero IN ('M', 'F')),
    Telefono VARCHAR(15) NOT NULL,
    Email VARCHAR(100) NOT NULL,
    Direccion VARCHAR(255) NOT NULL,
    idCP INT NOT NULL FOREIGN KEY REFERENCES codigosPostales(id), 
);
GO

-- INSERTAR PERSONA 
CREATE OR ALTER PROCEDURE sp_insertarPersona
    @Nombres VARCHAR(100),
    @Paterno VARCHAR(100),
    @Materno VARCHAR(100),
    @CURP VARCHAR(18),
    @RFC VARCHAR(13),
    @FechaNacimiento DATE,
    @Genero VARCHAR(1),
    @Telefono VARCHAR(15),
    @Email VARCHAR(100),
    @Direccion VARCHAR(255),
    @CP INT
AS
BEGIN
    INSERT INTO Personas (Nombres, Paterno, Materno, CURP, RFC, FechaNacimiento, Genero, Telefono, Email, Direccion, idCP)
    VALUES (@Nombres, @Paterno, @Materno, @CURP, @RFC, @FechaNacimiento, @Genero, @Telefono, @Email, @Direccion, @CP);
END;
GO

-- FUNCION PARA OBTENER DETALLES DE UNA PERSONA
GO
CREATE OR ALTER FUNCTION DetallePersona (
    @IdPersona INT
)
RETURNS NVARCHAR(MAX)
AS
BEGIN
    DECLARE @Resultado NVARCHAR(MAX)

    SELECT @Resultado = 
        'Nombre: ' + p.Nombres + ' ' + p.Paterno + ' ' + p.Materno +
        ', CURP: ' + p.CURP +
        ', RFC: ' + p.RFC +
        ', Fecha de Nacimiento: ' + CONVERT(VARCHAR, p.FechaNacimiento, 103) +
        ', Género: ' + p.Genero +
        ', Teléfono: ' + p.Telefono +
        ', Email: ' + p.Email +
        ', Dirección: ' + p.Direccion +
        ', ' + dbo.f_detalleCP(p.idCP)
    FROM Personas p
    WHERE p.idPersona = @IdPersona

    RETURN @Resultado
END;
GO

-- ACTUALIZAR PERSONA
CREATE OR ALTER PROCEDURE sp_actualizarPersona
    @idPersona INT,
    @Nombres VARCHAR(100),
    @Paterno VARCHAR(100),
    @Materno VARCHAR(100),
    @CURP VARCHAR(18),
    @RFC VARCHAR(13),
    @FechaNacimiento DATE,
    @Genero VARCHAR(1),
    @Telefono VARCHAR(15),
    @Email VARCHAR(100),
    @Direccion VARCHAR(255),
    @CP INT
AS
BEGIN
    UPDATE Personas
    SET Nombres = @Nombres,
        Paterno = @Paterno,
        Materno = @Materno,
        CURP = @CURP,
        RFC = @RFC,
        FechaNacimiento = @FechaNacimiento,
        Genero = @Genero,
        Telefono = @Telefono,
        Email = @Email,
        Direccion = @Direccion,
        idCP = @CP
    WHERE idPersona = @idPersona;
END;
GO

-- BORRAR PERSONA
CREATE OR ALTER PROCEDURE sp_borrarPersona
    @idPersona INT
AS
BEGIN
    DELETE FROM Personas
    WHERE idPersona = @idPersona;
END;
GO




-- TABLA DE EMPLEADOS OSEASE LOS USUARIOS DEL SISTEMA
CREATE TABLE Empleados (
    idEmpleado INT PRIMARY KEY IDENTITY,
    idPersona INT NOT NULL,
    FechaContratacion DATE NOT NULL DEFAULT GETDATE(),
    Sueldo DECIMAL(10,2) NOT NULL,
    Estado VARCHAR(50) NOT NULL CHECK (Estado IN ('Activo', 'Inactivo')),
    PorcentajeDescuento DECIMAL(5,2) DEFAULT 5
);
GO

ALTER TABLE Empleados
ADD CONSTRAINT FK_Empleados_Personas
FOREIGN KEY (idPersona) REFERENCES Personas(idPersona)
ON DELETE CASCADE;
GO

-- DESCUENTOS POR ANTIGUEDAD PARA EMPLEADOS
CREATE OR ALTER PROCEDURE ActualizarDescuentosPorAntiguedad
AS
BEGIN
    UPDATE Empleados
    SET PorcentajeDescuento = 
        CASE 
            WHEN DATEDIFF(YEAR, FechaContratacion, GETDATE()) >= 8 THEN 11
            WHEN DATEDIFF(YEAR, FechaContratacion, GETDATE()) >= 5 THEN 9
            WHEN DATEDIFF(YEAR, FechaContratacion, GETDATE()) >= 2 THEN 7
            ELSE 5
        END;
END;
GO


-- TRIGGER PARA REGISTRAR CAMBIOS EN EMPLEADOS
GO
CREATE OR ALTER TRIGGER ActualizarEstadoEmpleado
ON Empleados
AFTER UPDATE
AS
BEGIN
    SET NOCOUNT ON;

    DECLARE @idEmpleado INT, @Estado VARCHAR(50), @Detalle NVARCHAR(MAX), @Anterior NVARCHAR(MAX), @Nuevo NVARCHAR(MAX);

    SELECT @idEmpleado = INSERTED.idEmpleado, @Estado = INSERTED.Estado
    FROM INSERTED;

    SELECT @Anterior = 'Estado: ' + DELETED.Estado
    FROM DELETED
    WHERE DELETED.idEmpleado = @idEmpleado;

    SELECT @Nuevo = 'Estado: ' + INSERTED.Estado
    FROM INSERTED
    WHERE INSERTED.idEmpleado = @idEmpleado;

    SET @Detalle = 'Se actualizó el estado del empleado con ID ' + CAST(@idEmpleado AS NVARCHAR);

    INSERT INTO LOG_EMPLEADOS (idEmpleado, Fecha, Accion, Detalle, Anterior, Nuevo)
    VALUES (@idEmpleado, GETDATE(), 'Actualización de Estado', @Detalle, @Anterior, @Nuevo);

    IF @Estado = 'Inactivo'
    BEGIN
        UPDATE Clientes
        SET TipoCliente = 'Ordinario'
        WHERE idPersona = (SELECT idPersona FROM Empleados WHERE idEmpleado = @idEmpleado);
    END
END;
GO

-- INSERTAR EMPLEADO
CREATE OR ALTER PROCEDURE InsertarEmpleado
    @idPersona INT,
    @FechaContratacion DATE = NULL,
    @Sueldo DECIMAL(10,2) = 0.00
AS
BEGIN
    IF @FechaContratacion IS NULL
    BEGIN
        SET @FechaContratacion = GETDATE();
    END

    INSERT INTO Empleados (idPersona, FechaContratacion, Sueldo, Estado)
    VALUES (@idPersona, @FechaContratacion, @Sueldo, 'Activo');
    
    EXECUTE dbo.InsertarCliente @idPersona, 'Empleado', 0, 0; 
    
    EXECUTE ActualizarDescuentosPorAntiguedad;
END;
GO

-- FUNCION PARA OBTENER DETALLES DEL EMPLEADO
GO
CREATE OR ALTER FUNCTION DetalleEmpleado (
    @IdEmpleado INT
)
RETURNS NVARCHAR(MAX)
AS
BEGIN
    DECLARE @Resultado NVARCHAR(MAX)

    SELECT @Resultado = 
        'Empleado: ' + CAST(e.idEmpleado AS VARCHAR) +
        ', ' + dbo.DetallePersona(p.idPersona) +
        ', Fecha de Contratación: ' + CONVERT(VARCHAR, e.FechaContratacion, 103) +
        ', Estado: ' + e.Estado +
        ', Porcentaje de Descuento: ' + CONVERT(VARCHAR, e.PorcentajeDescuento, 1) + '%'	
    FROM Empleados e 
    INNER JOIN Personas p ON e.idPersona = p.idPersona
    WHERE e.idEmpleado = @IdEmpleado

    RETURN @Resultado
END;
GO

-- ACTUALIZAR EMPLEADO
CREATE OR ALTER PROCEDURE sp_actualizarEmpleado
    @idEmpleado INT,
    @idPersona INT,
    @FechaContratacion DATE,
    @Sueldo DECIMAL(10,2),
    @Estado VARCHAR(50)
AS
BEGIN
    UPDATE Empleados
    SET idPersona = @idPersona,
        FechaContratacion = @FechaContratacion,
        Sueldo = @Sueldo,
        Estado = @Estado
    WHERE idEmpleado = @idEmpleado;
END;
GO

-- BORRAR EMPLEADO
CREATE OR ALTER PROCEDURE sp_borrarEmpleado
    @idEmpleado INT
AS
BEGIN
    DELETE FROM Empleados
    WHERE idEmpleado = @idEmpleado;
END;
GO


CREATE TABLE Usuarios (
    idUsuario INT PRIMARY KEY IDENTITY,
    idEmpleado INT NOT NULL FOREIGN KEY REFERENCES Empleados(idEmpleado),
    Usuario VARCHAR(50) NOT NULL UNIQUE,
    Password TEXT NOT NULL,
    Rol VARCHAR(20) CHECK (Rol IN ('Administrador', 'Cajero')),
    Token VARCHAR(100) NULL,
    FechaCreacion DATETIME DEFAULT GETDATE(),
)
GO

ALTER TABLE Usuarios ADD ImagenPerfil VARCHAR(MAX) NULL;
GO

CREATE OR ALTER PROCEDURE sp_insertarUsuario
    @idEmpleado INT,
    @Usuario VARCHAR(50),
    @Password TEXT,
    @Rol VARCHAR(20),
    @ImagenPerfil VARCHAR(MAX)
AS
BEGIN
    INSERT INTO Usuarios (idEmpleado, Usuario, Password, Rol, ImagenPerfil)
    VALUES (@idEmpleado, @Usuario, @Password, @Rol, @ImagenPerfil);
END;
GO

CREATE OR ALTER PROCEDURE sp_actualizarUsuario
    @idUsuario INT,
    @idEmpleado INT,
    @Usuario VARCHAR(50),
    @Password TEXT = NULL,  -- Marcar como opcional
    @Rol VARCHAR(20),
    @ImagenPerfil VARCHAR(MAX) = NULL -- Marcar como opcional
AS
BEGIN
    UPDATE Usuarios
    SET idEmpleado = @idEmpleado,
        Usuario = @Usuario,
        -- Clave: Solo actualiza Password si @Password NO es NULL Y NO es una cadena vacía.
        -- Si lo es, conserva el valor existente en la columna Password.
        Password = CASE WHEN @Password IS NOT NULL AND CAST(@Password AS VARCHAR(MAX)) <> '' THEN @Password ELSE Password END,
        Rol = @Rol,
        ImagenPerfil = @ImagenPerfil -- Esto maneja la imagen (puede ser NULL si se borra o no se sube)
    WHERE idUsuario = @idUsuario;
END;
GO

CREATE OR ALTER PROCEDURE sp_borrarUsuario
    @idUsuario INT
AS
BEGIN
    DELETE FROM Usuarios
    WHERE idUsuario = @idUsuario;
END;


go
CREATE OR ALTER PROCEDURE ActualizarDescuentosPorAntiguedad
AS
BEGIN
    UPDATE Empleados
    SET PorcentajeDescuento = 
        CASE 
            WHEN DATEDIFF(YEAR, FechaContratacion, GETDATE()) >= 8 THEN 11
            WHEN DATEDIFF(YEAR, FechaContratacion, GETDATE()) >= 5 THEN 9
            WHEN DATEDIFF(YEAR, FechaContratacion, GETDATE()) >= 2 THEN 7
            ELSE 5
        END;
END;
GO



CREATE TABLE LOG_EMPLEADOS (
    idLog INT PRIMARY KEY IDENTITY,
    idEmpleado INT NOT NULL,
    idUsuarioModificador INT NULL,
    Fecha DATE NOT NULL DEFAULT GETDATE(),
    Accion VARCHAR(50) NOT NULL,
    Detalle NVARCHAR(MAX) NOT NULL,
    Anterior NVARCHAR(MAX) NULL,
    Nuevo NVARCHAR(MAX) NULL
);
GO


GO
CREATE OR ALTER TRIGGER ActualizarEstadoEmpleado
ON Empleados
AFTER UPDATE
AS
BEGIN
    SET NOCOUNT ON;

    -- Variables para el log
    DECLARE @LogIdEmpleado INT;
    DECLARE @LogAccion VARCHAR(50);
    DECLARE @LogDetalle NVARCHAR(MAX);
    DECLARE @LogAnterior NVARCHAR(MAX);
    DECLARE @LogNuevo NVARCHAR(MAX);
    DECLARE @LogFecha DATETIME;
    DECLARE @Responsable INT;

    -- Variables para comparar valores antiguos y nuevos
    DECLARE @Old_idPersona INT, @New_idPersona INT;
    DECLARE @Old_FechaContratacion DATE, @New_FechaContratacion DATE;
    DECLARE @Old_Sueldo DECIMAL(10,2), @New_Sueldo DECIMAL(10,2);
    DECLARE @Old_Estado VARCHAR(50), @New_Estado VARCHAR(50);

    -- Obtener el responsable desde InfoAuditoriaResponsable
    DECLARE @IdEmpleadoDesdeTablaTemp INT;

    IF EXISTS (SELECT 1 FROM InfoAuditoriaResponsable)
    BEGIN
        SELECT TOP 1 @IdEmpleadoDesdeTablaTemp = IdResponsable FROM InfoAuditoriaResponsable;
    END

    IF @IdEmpleadoDesdeTablaTemp IS NULL OR @IdEmpleadoDesdeTablaTemp <= 0
    BEGIN
        SET @Responsable = 1; -- Fallback: administrador o genérico
    END
    ELSE
    BEGIN
        SET @Responsable = @IdEmpleadoDesdeTablaTemp;
    END

    -- Cursor para iterar sobre las filas afectadas
    DECLARE cur_empleados CURSOR LOCAL FAST_FORWARD FOR
    SELECT i.idEmpleado, 
           d.idPersona, i.idPersona,
           d.FechaContratacion, i.FechaContratacion,
           d.Sueldo, i.Sueldo,
           d.Estado, i.Estado
    FROM inserted i
    JOIN deleted d ON i.idEmpleado = d.idEmpleado;

    OPEN cur_empleados;
    FETCH NEXT FROM cur_empleados INTO 
        @LogIdEmpleado, 
        @Old_idPersona, @New_idPersona,
        @Old_FechaContratacion, @New_FechaContratacion,
        @Old_Sueldo, @New_Sueldo,
        @Old_Estado, @New_Estado;

    WHILE @@FETCH_STATUS = 0
    BEGIN
        SET @LogFecha = GETDATE();
        SET @LogAnterior = '';
        SET @LogNuevo = '';
        
        IF (@Old_Estado <> @New_Estado) AND 
           (@Old_idPersona = @New_idPersona) AND
           (ISNULL(@Old_FechaContratacion, '1900-01-01') = ISNULL(@New_FechaContratacion, '1900-01-01')) AND 
           (ISNULL(@Old_Sueldo, -1) = ISNULL(@New_Sueldo, -1)) 
        BEGIN
            SET @LogAccion = 'Actualización de Estado';
            SET @LogDetalle = 'Se actualizó solo el estado del empleado ID ' + CAST(@LogIdEmpleado AS VARCHAR(10)) + 
                              ' de "' + ISNULL(@Old_Estado, 'N/A') + '" a "' + ISNULL(@New_Estado, 'N/A') + '".';
            SET @LogAnterior = 'Estado: ' + ISNULL(@Old_Estado, 'N/A');
            SET @LogNuevo = 'Estado: ' + ISNULL(@New_Estado, 'N/A');
        END
        ELSE 
        BEGIN
            SET @LogAccion = 'Actualización General Empleado';
            SET @LogDetalle = 'Se actualizaron datos del empleado ID ' + CAST(@LogIdEmpleado AS VARCHAR(10)) + '.';
            
            SET @LogAnterior = 
                CASE WHEN @Old_idPersona <> @New_idPersona THEN 'idPersona: ' + ISNULL(CAST(@Old_idPersona AS VARCHAR(10)), 'N/A') + '; ' ELSE '' END +
                CASE WHEN ISNULL(@Old_FechaContratacion, '1900-01-01') <> ISNULL(@New_FechaContratacion, '1900-01-01') THEN 'FechaCont: ' + ISNULL(CONVERT(VARCHAR, @Old_FechaContratacion, 103), 'N/A') + '; ' ELSE '' END +
                CASE WHEN ISNULL(@Old_Sueldo, -1) <> ISNULL(@New_Sueldo, -1) THEN 'Sueldo: ' + ISNULL(CAST(@Old_Sueldo AS VARCHAR(20)), 'N/A') + '; ' ELSE '' END +
                CASE WHEN @Old_Estado <> @New_Estado THEN 'Estado: ' + ISNULL(@Old_Estado, 'N/A') + '; ' ELSE '' END;
            IF RIGHT(RTRIM(@LogAnterior), 1) = ';' SET @LogAnterior = LEFT(RTRIM(@LogAnterior), LEN(RTRIM(@LogAnterior)) - 1);

            SET @LogNuevo = 
                CASE WHEN @Old_idPersona <> @New_idPersona THEN 'idPersona: ' + ISNULL(CAST(@New_idPersona AS VARCHAR(10)), 'N/A') + '; ' ELSE '' END +
                CASE WHEN ISNULL(@Old_FechaContratacion, '1900-01-01') <> ISNULL(@New_FechaContratacion, '1900-01-01') THEN 'FechaCont: ' + ISNULL(CONVERT(VARCHAR, @New_FechaContratacion, 103), 'N/A') + '; ' ELSE '' END +
                CASE WHEN ISNULL(@Old_Sueldo, -1) <> ISNULL(@New_Sueldo, -1) THEN 'Sueldo: ' + ISNULL(CAST(@New_Sueldo AS VARCHAR(20)), 'N/A') + '; ' ELSE '' END +
                CASE WHEN @Old_Estado <> @New_Estado THEN 'Estado: ' + ISNULL(@New_Estado, 'N/A') + '; ' ELSE '' END;
            IF RIGHT(RTRIM(@LogNuevo), 1) = ';' SET @LogNuevo = LEFT(RTRIM(@LogNuevo), LEN(RTRIM(@LogNuevo)) - 1);

            IF @LogAnterior = '' AND @LogNuevo = '' AND @Old_Estado = @New_Estado 
                SET @LogDetalle = 'Actualización sin cambios netos detectados para Empleado ID ' + CAST(@LogIdEmpleado AS VARCHAR(10)) + '.';
        END

        IF @LogAnterior <> @LogNuevo OR (@Old_Estado <> @New_Estado) 
        BEGIN
            INSERT INTO LOG_EMPLEADOS (idEmpleado, Fecha, Accion, Detalle, Anterior, Nuevo, idUsuarioModificador)
            VALUES (@LogIdEmpleado, @LogFecha, @LogAccion, @LogDetalle, @LogAnterior, @LogNuevo, @Responsable);
        END

        IF @New_Estado = 'Inactivo' AND @Old_Estado <> 'Inactivo' 
        BEGIN
            UPDATE Clientes
            SET TipoCliente = 'Ordinario'
            WHERE idPersona = @New_idPersona; 
        END

        FETCH NEXT FROM cur_empleados INTO 
            @LogIdEmpleado, 
            @Old_idPersona, @New_idPersona,
            @Old_FechaContratacion, @New_FechaContratacion,
            @Old_Sueldo, @New_Sueldo,
            @Old_Estado, @New_Estado;
    END

    CLOSE cur_empleados;
    DEALLOCATE cur_empleados;

    TRUNCATE TABLE InfoAuditoriaResponsable;
END;
GO


CREATE OR ALTER PROCEDURE InsertarEmpleado
    @idPersona INT,
    @FechaContratacion DATE = NULL,
    @Sueldo DECIMAL(10,2) = 0.00
AS
BEGIN
    IF @FechaContratacion IS NULL
    BEGIN
        SET @FechaContratacion = GETDATE();
    END

    INSERT INTO Empleados (idPersona, FechaContratacion, Sueldo, Estado)
    VALUES (@idPersona, @FechaContratacion, @Sueldo, 'Activo');
    
    EXECUTE dbo.InsertarCliente @idPersona, 'Empleado', 0, 0; 
    
    EXECUTE ActualizarDescuentosPorAntiguedad;
END;
GO

CREATE OR ALTER PROCEDURE ActualizarEmpleado
    @idEmpleado INT,
    @idPersona INT,
    @FechaContratacion DATE,
    @Sueldo DECIMAL(10,2),
    @Estado VARCHAR(50)
AS
BEGIN
    UPDATE Empleados
    SET idPersona = @idPersona,
        FechaContratacion = @FechaContratacion,
        Sueldo = @Sueldo,
        Estado = @Estado
    WHERE idEmpleado = @idEmpleado;
END;
GO

CREATE OR ALTER PROCEDURE BorrarEmpleado
    @idEmpleado INT
AS
BEGIN
    DELETE FROM Empleados
    WHERE idEmpleado = @idEmpleado;
END;
GO

CREATE OR ALTER TRIGGER LogEliminacionEmpleado
ON Empleados
AFTER DELETE
AS
BEGIN
    SET NOCOUNT ON;

    -- Variables para el log
    DECLARE @LogIdEmpleado INT;
    DECLARE @LogAccion VARCHAR(50) = 'Eliminación de Empleado';
    DECLARE @LogDetalle NVARCHAR(MAX);
    DECLARE @LogAnterior NVARCHAR(MAX);
    DECLARE @LogFecha DATETIME;
    DECLARE @Responsable INT;
    DECLARE @Old_idPersona INT;
    DECLARE @Old_FechaContratacion DATE;
    DECLARE @Old_Sueldo DECIMAL(10,2);
    DECLARE @Old_Estado VARCHAR(50);

    -- Obtener el responsable desde InfoAuditoriaResponsable
    DECLARE @IdEmpleadoDesdeTablaTemp INT;
    IF EXISTS (SELECT 1 FROM InfoAuditoriaResponsable)
    BEGIN
        SELECT TOP 1 @IdEmpleadoDesdeTablaTemp = IdResponsable FROM InfoAuditoriaResponsable;
    END

    IF @IdEmpleadoDesdeTablaTemp IS NULL OR @IdEmpleadoDesdeTablaTemp <= 0
    BEGIN
        SET @Responsable = 1; -- Fallback
    END
    ELSE
    BEGIN
        SET @Responsable = @IdEmpleadoDesdeTablaTemp;
    END

    -- Cursor para recorrer los registros eliminados
    DECLARE cur_deleted CURSOR LOCAL FAST_FORWARD FOR
    SELECT idEmpleado, idPersona, FechaContratacion, Sueldo, Estado
    FROM deleted;

    OPEN cur_deleted;
    FETCH NEXT FROM cur_deleted INTO 
        @LogIdEmpleado, @Old_idPersona, @Old_FechaContratacion, @Old_Sueldo, @Old_Estado;

    WHILE @@FETCH_STATUS = 0
    BEGIN
        SET @LogFecha = GETDATE();

        SET @LogDetalle = 'Se eliminó el empleado ID ' + CAST(@LogIdEmpleado AS VARCHAR(10)) + '.';
        SET @LogAnterior = 
            'idPersona: ' + ISNULL(CAST(@Old_idPersona AS VARCHAR(10)), 'N/A') + '; ' +
            'FechaContratación: ' + ISNULL(CONVERT(VARCHAR, @Old_FechaContratacion, 103), 'N/A') + '; ' +
            'Sueldo: ' + ISNULL(CAST(@Old_Sueldo AS VARCHAR(20)), 'N/A') + '; ' +
            'Estado: ' + ISNULL(@Old_Estado, 'N/A');

        -- Insertar en el log
        INSERT INTO LOG_EMPLEADOS (idEmpleado, Fecha, Accion, Detalle, Anterior, Nuevo, idUsuarioModificador)
        VALUES (@LogIdEmpleado, @LogFecha, @LogAccion, @LogDetalle, @LogAnterior, NULL, @Responsable);

        -- Si el empleado eliminado estaba activo, degradar al cliente (si corresponde)
        IF @Old_Estado <> 'Inactivo'
        BEGIN
            UPDATE Clientes
            SET TipoCliente = 'Ordinario'
            WHERE idPersona = @Old_idPersona;
        END

        FETCH NEXT FROM cur_deleted INTO 
            @LogIdEmpleado, @Old_idPersona, @Old_FechaContratacion, @Old_Sueldo, @Old_Estado;
    END

    CLOSE cur_deleted;
    DEALLOCATE cur_deleted;

    TRUNCATE TABLE InfoAuditoriaResponsable;
END;
GO

SELECT * FROM Personas;
SELECT * FROM Empleados;

