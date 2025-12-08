-- Borrar tablas si existen para un reinicio limpio
DROP TABLE IF EXISTS `productos`;
DROP TABLE IF EXISTS `emprendedores`;
DROP TABLE IF EXISTS `usuarios`;

-- Tabla de usuarios para autenticación
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre_usuario` VARCHAR(100) NOT NULL UNIQUE,
  `contrasena` VARCHAR(255) NOT NULL,
  `rol` VARCHAR(50) NOT NULL DEFAULT 'emprendedor',
  `fecha_creacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de emprendedores con datos de contacto y enlace a usuario
CREATE TABLE IF NOT EXISTS `emprendedores` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `usuario_id` INT NOT NULL UNIQUE,
  `nombre` VARCHAR(255) NOT NULL,
  `apellido` VARCHAR(255) NOT NULL,
  `rubro` VARCHAR(255) NOT NULL,
  `telefono` VARCHAR(20) NOT NULL,
  `email` VARCHAR(255) UNIQUE,
  `fecha_registro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de productos con campo para la imagen
CREATE TABLE IF NOT EXISTS `productos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(255) NOT NULL,
  `descripcion` TEXT,
  `precio` DECIMAL(10, 2) NOT NULL,
  `stock` INT NOT NULL,
  `imagen` VARCHAR(255) DEFAULT 'default.jpg',
  `emprendedor_id` INT NOT NULL,
  `fecha_creacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`emprendedor_id`) REFERENCES `emprendedores`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Datos de ejemplo
-- Contraseña para todos los usuarios de ejemplo: 'password123'
-- Hash generado con password_hash('password123', PASSWORD_DEFAULT)
INSERT INTO `usuarios` (`nombre_usuario`, `contrasena`, `rol`) VALUES
('admin', '$2y$10$9.B2.b2j.X3/2v3b2pP.X.Cr9r6/E.wZ.x3O.p1.b3f5E/1w.b4f6', 'admin'),
('juan.quispe', '$2y$10$9.B2.b2j.X3/2v3b2pP.X.Cr9r6/E.wZ.x3O.p1.b3f5E/1w.b4f6', 'emprendedor'),
('maria.mamani', '$2y$10$9.B2.b2j.X3/2v3b2pP.X.Cr9r6/E.wZ.x3O.p1.b3f5E/1w.b4f6', 'emprendedor');

INSERT INTO `emprendedores` (`usuario_id`, `nombre`, `apellido`, `rubro`, `telefono`, `email`) VALUES
(2, 'Juan', 'Quispe', 'Artesanías en aguayo', '71234567', 'juan.q@example.com'),
(3, 'María', 'Mamani', 'Comida rápida (salteñas)', '69876543', 'maria.m@example.com');

INSERT INTO `productos` (`nombre`, `descripcion`, `precio`, `stock`, `emprendedor_id`, `imagen`) VALUES
('Aguayo Tradicional', 'Tejido a mano con lana de alpaca, colores vibrantes.', 150.50, 10, 1, 'aguayo.jpg'),
('Salteña de Carne', 'Jugosa y picante, receta tradicional de la abuela.', 8.00, 50, 2, 'saltena.jpg');
