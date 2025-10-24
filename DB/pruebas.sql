USE SistemaVentas;
GO

CREATE TABLE Employees (
    EmployeeID INT PRIMARY KEY IDENTITY(1,1),
    Name NVARCHAR(100) NOT NULL
);

-- Tabla de log
CREATE TABLE EmployeeChangesLog (
    LogID INT PRIMARY KEY IDENTITY(1,1),
    EmployeeID INT,
    OldName NVARCHAR(100),
    NewName NVARCHAR(100),
    ChangedBy INT,
    ChangeDate DATETIME DEFAULT GETDATE()
);
GO
-- Trigger para auditar cambios
CREATE TRIGGER trg_Employees_Update
ON Employees
AFTER UPDATE
AS
BEGIN
    SET NOCOUNT ON;

    DECLARE @UserID INT = CAST(SESSION_CONTEXT(N'CurrentUserID') AS INT);

    INSERT INTO EmployeeChangesLog (EmployeeID, OldName, NewName, ChangedBy)
    SELECT 
        i.EmployeeID,
        d.Name AS OldName,
        i.Name AS NewName,
        ISNULL(@UserID, -1)  -- -1 si no se pasó usuario
    FROM inserted i
    INNER JOIN deleted d ON i.EmployeeID = d.EmployeeID;
END
GO