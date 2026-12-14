CREATE DATABASE IF NOT EXISTS muebles
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE muebles;

DROP TABLE IF EXISTS mobiliario;

CREATE TABLE mobiliario (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    company VARCHAR(100) NOT NULL,
    image VARCHAR(255) NOT NULL,
    price DECIMAL(10, 2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO mobiliario (title, company, image, price) VALUES
('Sofá modular', 'ikea', 'https://picsum.photos/seed/sofa/400/300', 399.95),
('Mesa de comedor', 'caressa', 'https://picsum.photos/seed/mesa/400/300', 189.50),
('Silla ergonómica', 'marcos', 'https://picsum.photos/seed/silla1/400/300', 79.99),
('Estantería alta', 'ikea', 'https://picsum.photos/seed/estanteria/400/300', 120.00),
('Sillón de lectura', 'liddy', 'https://picsum.photos/seed/sillon/400/300', 249.00),
('Mesa auxiliar', 'caressa', 'https://picsum.photos/seed/auxiliar/400/300', 45.00),
('Cama doble', 'ikea', 'https://picsum.photos/seed/cama/400/300', 450.00),
('Escritorio minimalista', 'marcos', 'https://picsum.photos/seed/escritorio/400/300', 149.90),
('Silla de madera', 'liddy', 'https://picsum.photos/seed/silla2/400/300', 35.50),
('Armario ropero', 'ikea', 'https://picsum.photos/seed/armario/400/300', 520.00),
('Mesita de noche', 'caressa', 'https://picsum.photos/seed/mesita/400/300', 59.95),
('Lámpara de pie', 'marcos', 'https://picsum.photos/seed/lampara/400/300', 49.00);