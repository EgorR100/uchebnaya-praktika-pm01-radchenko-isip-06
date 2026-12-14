CREATE DATABASE PlusNavykDB;
GO

USE PlusNavykDB;
GO

CREATE TABLE Организации (
    id_организации INT IDENTITY(1,1) NOT NULL,
    наименование NVARCHAR(200) NOT NULL,
    описание NVARCHAR(MAX) NULL,
    дата_регистрации DATETIME2(0) NOT NULL CONSTRAINT DF_Организации_Дата DEFAULT SYSDATETIME(),
    активна BIT NOT NULL CONSTRAINT DF_Организации_Активна DEFAULT 1,
    CONSTRAINT PK_Организации PRIMARY KEY (id_организации)
);

CREATE TABLE Отделы (
    id_отдела INT IDENTITY(1,1) NOT NULL,
    id_организации INT NOT NULL,
    наименование NVARCHAR(150) NOT NULL,
    CONSTRAINT PK_Отделы PRIMARY KEY (id_отдела),
    CONSTRAINT FK_Отделы_Организации FOREIGN KEY (id_организации)
        REFERENCES Организации(id_организации) ON DELETE CASCADE,
    CONSTRAINT UQ_Отделы_ОргНаименование UNIQUE (id_организации, наименование)
);

CREATE TABLE Должности (
    id_должности INT IDENTITY(1,1) NOT NULL,
    id_организации INT NOT NULL,
    id_отдела INT NOT NULL,
    наименование NVARCHAR(150) NOT NULL,
    CONSTRAINT PK_Должности PRIMARY KEY (id_должности),
    CONSTRAINT FK_Должности_Организации FOREIGN KEY (id_организации)
        REFERENCES Организации(id_организации) ON DELETE CASCADE,
    CONSTRAINT FK_Должности_Отделы FOREIGN KEY (id_отдела)
        REFERENCES Отделы(id_отдела) ON DELETE NO ACTION,
    CONSTRAINT UQ_Должности_ОргОтделНаименование UNIQUE (id_организации, id_отдела, наименование)
);

CREATE TABLE Пользователи (
    id_пользователя INT IDENTITY(1,1) NOT NULL,
    роль NVARCHAR(20) NOT NULL,
    id_организации INT NULL,
    id_должности INT NULL,
    фио NVARCHAR(200) NOT NULL,
    логин NVARCHAR(100) NOT NULL,
    email NVARCHAR(150) NOT NULL,
    хеш_пароля NVARCHAR(255) NOT NULL,
    согласие_на_обработку_пдн BIT NOT NULL CONSTRAINT DF_Пользователи_Согласие DEFAULT 0,
    активен BIT NOT NULL CONSTRAINT DF_Пользователи_Активен DEFAULT 1,
    CONSTRAINT PK_Пользователи PRIMARY KEY (id_пользователя),
    CONSTRAINT UQ_Пользователи_Логин UNIQUE (логин),
    CONSTRAINT UQ_Пользователи_Email UNIQUE (email),
    CONSTRAINT CK_Пользователи_Роль CHECK (роль IN (N'admin', N'hr', N'employee')),
    CONSTRAINT FK_Пользователи_Организации FOREIGN KEY (id_организации)
        REFERENCES Организации(id_организации) ON DELETE NO ACTION,
    CONSTRAINT FK_Пользователи_Должности FOREIGN KEY (id_должности)
        REFERENCES Должности(id_должности) ON DELETE NO ACTION
);

CREATE TABLE Компетенции (
    id_компетенции INT IDENTITY(1,1) NOT NULL,
    id_организации INT NOT NULL,
    наименование NVARCHAR(200) NOT NULL,
    описание NVARCHAR(MAX) NULL,
    CONSTRAINT PK_Компетенции PRIMARY KEY (id_компетенции),
    CONSTRAINT FK_Компетенции_Организации FOREIGN KEY (id_организации)
        REFERENCES Организации(id_организации) ON DELETE CASCADE,
    CONSTRAINT UQ_Компетенции_ОргНаименование UNIQUE (id_организации, наименование)
);

CREATE TABLE Компетенции_должностей (
    id_должности INT NOT NULL,
    id_компетенции INT NOT NULL,
    требуемый_уровень TINYINT NOT NULL,
    CONSTRAINT PK_Компетенции_должностей PRIMARY KEY (id_должности, id_компетенции),
    CONSTRAINT FK_КомпДолж_Должности FOREIGN KEY (id_должности)
        REFERENCES Должности(id_должности) ON DELETE CASCADE,
    CONSTRAINT FK_КомпДолж_Компетенции FOREIGN KEY (id_компетенции)
        REFERENCES Компетенции(id_компетенции) ON DELETE NO ACTION,
    CONSTRAINT CK_КомпДолж_Уровень CHECK (требуемый_уровень IN (1, 2, 3))
);

CREATE TABLE Компетенции_сотрудников (
    id_пользователя INT NOT NULL,
    id_компетенции INT NOT NULL,
    текущий_уровень TINYINT NOT NULL,
    дата_подтверждения DATETIME2(0) NOT NULL CONSTRAINT DF_КомпСотр_Дата DEFAULT SYSDATETIME(),
    CONSTRAINT PK_Компетенции_сотрудников PRIMARY KEY (id_пользователя, id_компетенции),
    CONSTRAINT FK_КомпСотр_Пользователи FOREIGN KEY (id_пользователя)
        REFERENCES Пользователи(id_пользователя) ON DELETE CASCADE,
    CONSTRAINT FK_КомпСотр_Компетенции FOREIGN KEY (id_компетенции)
        REFERENCES Компетенции(id_компетенции) ON DELETE NO ACTION,
    CONSTRAINT CK_КомпСотр_Уровень CHECK (текущий_уровень IN (1, 2, 3))
);

CREATE TABLE Курсы (
    id_курса INT IDENTITY(1,1) NOT NULL,
    id_организации INT NOT NULL,
    id_компетенции INT NOT NULL,
    присваиваемый_уровень TINYINT NOT NULL,
    наименование NVARCHAR(250) NOT NULL,
    текст_теории NVARCHAR(MAX) NOT NULL,
    порог_прохождения INT NOT NULL CONSTRAINT DF_Курсы_Порог DEFAULT 80,
    макс_попыток INT NULL,
    CONSTRAINT PK_Курсы PRIMARY KEY (id_курса),
    CONSTRAINT FK_Курсы_Организации FOREIGN KEY (id_организации)
        REFERENCES Организации(id_организации) ON DELETE CASCADE,
    CONSTRAINT FK_Курсы_Компетенции FOREIGN KEY (id_компетенции)
        REFERENCES Компетенции(id_компетенции) ON DELETE NO ACTION,
    CONSTRAINT CK_Курсы_Уровень CHECK (присваиваемый_уровень IN (1, 2, 3)),
    CONSTRAINT CK_Курсы_Порог CHECK (порог_прохождения BETWEEN 1 AND 100),
    CONSTRAINT CK_Курсы_Попытки CHECK (макс_попыток IS NULL OR макс_попыток >= 1)
);

CREATE TABLE Вопросы (
    id_вопроса INT IDENTITY(1,1) NOT NULL,
    id_курса INT NOT NULL,
    текст_вопроса NVARCHAR(MAX) NOT NULL,
    порядок_сортировки INT NOT NULL CONSTRAINT DF_Вопросы_Порядок DEFAULT 1,
    CONSTRAINT PK_Вопросы PRIMARY KEY (id_вопроса),
    CONSTRAINT FK_Вопросы_Курсы FOREIGN KEY (id_курса)
        REFERENCES Курсы(id_курса) ON DELETE CASCADE
);

CREATE TABLE Варианты_ответов (
    id_варианта INT IDENTITY(1,1) NOT NULL,
    id_вопроса INT NOT NULL,
    текст_варианта NVARCHAR(1000) NOT NULL,
    верный BIT NOT NULL CONSTRAINT DF_Варианты_Верный DEFAULT 0,
    CONSTRAINT PK_Варианты_ответов PRIMARY KEY (id_варианта),
    CONSTRAINT FK_Варианты_Вопросы FOREIGN KEY (id_вопроса)
        REFERENCES Вопросы(id_вопроса) ON DELETE CASCADE
);

CREATE UNIQUE INDEX UX_Варианты_ОдинВерныйНаВопрос
    ON Варианты_ответов(id_вопроса)
    WHERE верный = 1;

CREATE TABLE Назначения_курсов (
    id_назначения INT IDENTITY(1,1) NOT NULL,
    id_курса INT NOT NULL,
    id_сотрудника INT NOT NULL,
    id_назначившего INT NOT NULL,
    дата_назначения DATETIME2(0) NOT NULL CONSTRAINT DF_Назначения_Дата DEFAULT SYSDATETIME(),
    теория_изучена BIT NOT NULL CONSTRAINT DF_Назначения_Теория DEFAULT 0,
    статус NVARCHAR(20) NOT NULL CONSTRAINT DF_Назначения_Статус DEFAULT N'assigned',
    лучший_результат INT NULL,
    использовано_попыток INT NOT NULL CONSTRAINT DF_Назначения_Попытки DEFAULT 0,
    CONSTRAINT PK_Назначения_курсов PRIMARY KEY (id_назначения),
    CONSTRAINT UQ_Назначения_КурсСотрудник UNIQUE (id_курса, id_сотрудника),
    CONSTRAINT FK_Назначения_Курсы FOREIGN KEY (id_курса)
        REFERENCES Курсы(id_курса) ON DELETE CASCADE,
    CONSTRAINT FK_Назначения_Сотрудники FOREIGN KEY (id_сотрудника)
        REFERENCES Пользователи(id_пользователя) ON DELETE CASCADE,
    CONSTRAINT FK_Назначения_Назначившие FOREIGN KEY (id_назначившего)
        REFERENCES Пользователи(id_пользователя) ON DELETE NO ACTION,
    CONSTRAINT CK_Назначения_Статус CHECK (статус IN (N'assigned', N'in_progress', N'passed', N'failed')),
    CONSTRAINT CK_Назначения_Результат CHECK (лучший_результат IS NULL OR лучший_результат BETWEEN 0 AND 100),
    CONSTRAINT CK_Назначения_Попытки CHECK (использовано_попыток >= 0)
);

CREATE TABLE Попытки_тестирования (
    id_попытки INT IDENTITY(1,1) NOT NULL,
    id_назначения INT NOT NULL,
    верных_ответов INT NOT NULL,
    всего_вопросов INT NOT NULL,
    процент_результата INT NOT NULL,
    сдан BIT NOT NULL,
    дата_завершения DATETIME2(0) NOT NULL CONSTRAINT DF_Попытки_Дата DEFAULT SYSDATETIME(),
    CONSTRAINT PK_Попытки_тестирования PRIMARY KEY (id_попытки),
    CONSTRAINT FK_Попытки_Назначения FOREIGN KEY (id_назначения)
        REFERENCES Назначения_курсов(id_назначения) ON DELETE CASCADE,
    CONSTRAINT CK_Попытки_Процент CHECK (процент_результата BETWEEN 0 AND 100)
);

CREATE TABLE Журнал_действий (
    id_записи BIGINT IDENTITY(1,1) NOT NULL,
    id_организации INT NULL,
    id_пользователя INT NULL,
    тип_события NVARCHAR(100) NOT NULL,
    детали NVARCHAR(MAX) NULL,
    дата_время DATETIME2(0) NOT NULL CONSTRAINT DF_Журнал_Дата DEFAULT SYSDATETIME(),
    CONSTRAINT PK_Журнал_действий PRIMARY KEY (id_записи),
    CONSTRAINT FK_Журнал_Организации FOREIGN KEY (id_организации)
        REFERENCES Организации(id_организации) ON DELETE SET NULL,
    CONSTRAINT FK_Журнал_Пользователи FOREIGN KEY (id_пользователя)
        REFERENCES Пользователи(id_пользователя) ON DELETE NO ACTION
);

CREATE INDEX IX_Журнал_ДатаВремя_Desc ON Журнал_действий(дата_время DESC);
GO
