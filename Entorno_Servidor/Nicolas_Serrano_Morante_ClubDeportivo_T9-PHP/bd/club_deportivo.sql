CREATE DATABASE IF NOT EXISTS club_deportivo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE club_deportivo;

-- 1. Tabla socio
CREATE TABLE socio (
    Id INT AUTO_INCREMENT PRIMARY KEY,
    Nombre VARCHAR(100) NOT NULL,
    Edad INT NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    `Teléfono` VARCHAR(15) NOT NULL,
    Foto VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

-- 2. Tabla servicio
CREATE TABLE servicio (
    Id INT AUTO_INCREMENT PRIMARY KEY,
    `Descripción` VARCHAR(150) NOT NULL,
    `Duración` INT NOT NULL, -- En minutos
    Precio DECIMAL(6,2) NOT NULL
) ENGINE=InnoDB;

-- 3. Tabla testimonio
CREATE TABLE testimonio (
    Id INT AUTO_INCREMENT PRIMARY KEY,
    Autor INT NOT NULL,
    Contenido TEXT NOT NULL,
    fecha DATE NOT NULL,
    FOREIGN KEY (Autor) REFERENCES socio(Id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Tabla noticia
CREATE TABLE noticia (
    Id INT AUTO_INCREMENT PRIMARY KEY,
    Titulo VARCHAR(150) NOT NULL,
    Contenido TEXT NOT NULL,
    Imagen VARCHAR(255) NOT NULL,
    `Fecha publicación` DATE NOT NULL
) ENGINE=InnoDB;

-- 5. Tabla citas
CREATE TABLE citas (
    socio INT NOT NULL,
    servicio INT NOT NULL,
    Fecha DATE NOT NULL,
    Hora TIME NOT NULL,
    PRIMARY KEY (socio, Fecha, Hora),
    FOREIGN KEY (socio) REFERENCES socio(Id) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (servicio) REFERENCES servicio(Id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;