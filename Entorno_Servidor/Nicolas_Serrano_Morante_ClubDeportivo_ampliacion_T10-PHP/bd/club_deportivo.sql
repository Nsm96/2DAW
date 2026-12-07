DROP DATABASE IF EXISTS club_deportivo_t10;
CREATE DATABASE club_deportivo_t10 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE club_deportivo_t10;

CREATE TABLE socio (
    Id INT AUTO_INCREMENT PRIMARY KEY,
    dni VARCHAR(15) NULL UNIQUE,
    Nombre VARCHAR(100) NOT NULL,
    Edad INT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    `Teléfono` VARCHAR(15) NULL,
    Foto VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE servicio (
    Id INT AUTO_INCREMENT PRIMARY KEY,
    `Descripción` VARCHAR(150) NOT NULL,
    `Duración` INT NOT NULL,
    Precio DECIMAL(6,2) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE testimonio (
    Id INT AUTO_INCREMENT PRIMARY KEY,
    Autor INT NOT NULL,
    Contenido TEXT NOT NULL,
    fecha DATE NOT NULL,
    FOREIGN KEY (Autor) REFERENCES socio(Id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE noticia (
    Id INT AUTO_INCREMENT PRIMARY KEY,
    Titulo VARCHAR(150) NOT NULL,
    Contenido TEXT NOT NULL,
    Imagen VARCHAR(255) NOT NULL,
    `Fecha publicación` DATE NOT NULL
) ENGINE=InnoDB;

CREATE TABLE citas (
    socio INT NOT NULL,
    servicio INT NOT NULL,
    Fecha DATE NOT NULL,
    Hora TIME NOT NULL,
    PRIMARY KEY (socio, Fecha, Hora),
    FOREIGN KEY (socio) REFERENCES socio(Id) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (servicio) REFERENCES servicio(Id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

SET SESSION sql_mode = 'NO_AUTO_VALUE_ON_ZERO';

INSERT INTO socio (Id, dni, Nombre, Edad, usuario, password, `Teléfono`, Foto) VALUES
(0, NULL, 'Administrador', NULL, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, NULL);

INSERT INTO socio (Id, dni, Nombre, Edad, usuario, password, `Teléfono`, Foto) VALUES
(1, '11111111A', 'Laura Martínez', 28, 'lauram', '$2y$10$wT.o9L1eY7qE2bB8fK3xNu4G/8yN5v.jK9mP2rQ7sT1uV4wX6yZ8a', '611222333', 'imagenes/socios/socio1.jpg'),
(2, '22222222B', 'Carlos Gómez', 35, 'carlosg', '$2y$10$wT.o9L1eY7qE2bB8fK3xNu4G/8yN5v.jK9mP2rQ7sT1uV4wX6yZ8a', '622333444', 'imagenes/socios/socio2.jpg'),
(3, '33333333C', 'Elena Navarro', 24, 'elenan', '$2y$10$wT.o9L1eY7qE2bB8fK3xNu4G/8yN5v.jK9mP2rQ7sT1uV4wX6yZ8a', '633444555', 'imagenes/socios/socio3.jpg'),
(4, '44444444D', 'Javier Ruiz', 42, 'javierr', '$2y$10$wT.o9L1eY7qE2bB8fK3xNu4G/8yN5v.jK9mP2rQ7sT1uV4wX6yZ8a', '644555666', 'imagenes/socios/socio4.jpg');

INSERT INTO servicio (Id, `Descripción`, `Duración`, Precio) VALUES
(1, 'Alquiler Pista de Pádel', 90, 18.00),
(2, 'Entrenamiento Personal', 60, 30.00),
(3, 'Sesión de Fisioterapia', 45, 35.50),
(4, 'Acceso Sala Musculación', 120, 8.00);

INSERT INTO testimonio (Id, Autor, Contenido, fecha) VALUES
(1, 1, 'Las pistas de pádel están siempre impecables y reservar cita desde la web es comodísimo.', '2026-11-10'),
(2, 2, 'El servicio de fisioterapia me ayudó a recuperarme en tiempo récord. Trato muy profesional.', '2026-11-18'),
(3, 3, 'Muy buen ambiente en la sala de entrenamiento y monitores siempre atentos.', '2026-11-25');

INSERT INTO noticia (Id, Titulo, Contenido, Imagen, `Fecha publicación`) VALUES
(1, 'Nuevas pistas de pádel cubiertas', 'Hemos finalizado las obras de techado en las pistas 3 y 4 para que puedas jugar durante todo el año sin importar el tiempo. Ya puedes reservar tu pista desde la sección de citas.', 'imagenes/noticias/noticia1.jpg', '2026-11-05'),
(2, 'Torneo de Invierno de Pádel', 'Abiertas las inscripciones para el torneo social de invierno en categorías masculina, femenina y mixta. Consulta las bases y horarios disponibles en recepción.', 'imagenes/noticias/noticia2.jpg', '2026-11-12'),
(3, 'Ampliación de horario en sala fitness', 'A partir de este mes abrimos nuestras instalaciones desde las 7:00 de la mañana de lunes a viernes para que todos los socios puedan entrenar antes de su jornada laboral.', 'imagenes/noticias/noticia3.jpg', '2026-11-20'),
(4, 'Nuevo servicio de fisioterapia y recuperación', 'Incorporamos sesiones individuales de fisioterapia deportiva y descarga muscular para ayudar a nuestros socios a prevenir lesiones y mejorar su rendimiento.', 'imagenes/noticias/noticia4.jpg', '2026-11-26'),
(5, 'Especial Navidad: Jornada de puertas abiertas', 'El próximo mes celebraremos nuestra jornada navideña con clases dirigidas gratuitas, partidos de exhibición y actividades para socios y familiares.', 'imagenes/noticias/noticia5.jpg', '2026-12-15');

INSERT INTO citas (socio, servicio, Fecha, Hora) VALUES
(1, 1, '2026-11-15', '10:00:00'),
(2, 3, '2026-11-28', '18:00:00'),
(1, 2, '2026-12-10', '17:30:00'),
(3, 2, '2026-12-10', '17:30:00'),
(4, 1, '2026-12-18', '19:00:00');