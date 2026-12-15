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
('Sofá modular', 'ikea', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSQL8l7OfAZ74yNzJWyGLg4ZYMZKsfmvDzBAfuoTx8HJA&s=10', 399.95),
('Mesa de comedor', 'caressa', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSvgSt_m5HcCp3Z6GxXYEfHjTcJOpCtO7wACZJbHZZRNg&s=10', 189.50),
('Silla ergonómica', 'marcos', 'https://www.ofisillas.es/images/product/1/large/pl_1_1_8010.jpg', 79.99),
('Estantería alta', 'ikea', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTqqgvGsLys538a1RbehY-X1Z_sOTYfVIVj1W75Wwg39w&s', 120.00),
('Sillón de lectura', 'liddy', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSQD6GfQxV1oh60AdhJ4IoNynaFkqmd3onAeMiGmIAjAg&s=10', 249.00),
('Mesa auxiliar', 'caressa', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQpgOgrEjtJITE2nxtFT2iHg2IA2lxk5vZOHkJ-CBcQxg&s=10', 45.00),
('Cama doble', 'ikea', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQQiJSt-Qpg5QR7xU7ssRHaa3OHHRUSM0FW4Nt3aPvyig&s=10', 450.00),
('Escritorio minimalista', 'marcos', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRdpPy68mate_HIaTVbJSZJs2UcrR8ewQVydE2Wp2kDLw&s=10', 149.90),
('Silla de madera', 'liddy', 'https://cdn.sklum.com/es/wk/5022606/pack-de-4-sillas-de-jardin-con-reposabrazos-en-madera-de-acacia-y-tela-boucle-kandroa.jpg', 35.50),
('Armario ropero', 'ikea', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRDjH43Ekkfr8IXwi8Y7vum5vwE6b3Pn8bT7N_WwHaUjg&s=10', 520.00),
('Mesita de noche', 'caressa', 'https://decowood.com/es/268406-product_default/pack-de-2-mesitas-de-noche-de-madera-maciza-en-tono-roble-medio-de-40x60cm.jpg', 59.95),
('Lámpara de pie', 'marcos', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSGLbNeyNGbqnHGFeIjh0VtDopHLGX8cnNgu0Seop_Nmw&s=10', 49.00);