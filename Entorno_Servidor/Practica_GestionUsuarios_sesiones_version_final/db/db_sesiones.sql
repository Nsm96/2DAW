CREATE DATABASE IF NOT EXISTS sesiones_usuarios CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sesiones_usuarios;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(50) NOT NULL UNIQUE,
    nombre VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    tipo ENUM('admin', 'socio', 'normal') NOT NULL DEFAULT 'normal'
) ENGINE=InnoDB;

INSERT INTO usuarios (login, nombre, password, tipo) VALUES
('admin', 'Administrador', '$2y$10$8K1p/a0dL1LXMIgoEDFrwOfMQ16p6h2uK8/0t3y3h8C8H3B8uE5yK', 'admin'),
('laura', 'Laura Martínez', '$2y$10$wH8x6sV9zQ4mN2pL7rK1uO3tY5vX8zB2nM4qW6eR8tY0uI2oP4aS6', 'socio'),
('carlos', 'Carlos Gómez', '$2y$10$wH8x6sV9zQ4mN2pL7rK1uO3tY5vX8zB2nM4qW6eR8tY0uI2oP4aS6', 'normal');