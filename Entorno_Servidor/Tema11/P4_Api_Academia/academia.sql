CREATE DATABASE IF NOT EXISTS academia
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE academia;

DROP TABLE IF EXISTS asignaturas;

CREATE TABLE asignaturas (
  id_asignatura INT AUTO_INCREMENT PRIMARY KEY,
  nombre_asignatura VARCHAR(150) NOT NULL,
  creditos INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO asignaturas (nombre_asignatura, creditos) VALUES
('Desarrollo Web en Entorno Servidor', 9),
('Desarrollo Web en Entorno Cliente', 8),
('Despliegue de Aplicaciones Web', 5),
('Diseño de Interfaces Web', 6),
('Programación', 8),
('Bases de Datos', 6),
('Entornos de Desarrollo', 3),
('Sistemas Informáticos', 6);