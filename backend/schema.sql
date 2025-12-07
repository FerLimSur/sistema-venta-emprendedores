CREATE TABLE IF NOT EXISTS `emprendedores` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(255) NOT NULL,
  `apellido` VARCHAR(255) NOT NULL,
  `rubro` VARCHAR(255) NOT NULL,
  `telefono` VARCHAR(20),
  `fecha_registro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `productos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(255) NOT NULL,
  `descripcion` TEXT,
  `precio` DECIMAL(10, 2) NOT NULL,
  `stock` INT NOT NULL,
  `emprendedor_id` INT,
  `fecha_creacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`emprendedor_id`) REFERENCES `emprendedores`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Datos de ejemplo para emprendedores de Villa Esperanza
INSERT INTO `emprendedores` (`nombre`, `apellido`, `rubro`, `telefono`) VALUES
('Juan', 'Quispe', 'Artesanías en aguayo', '71234567'),
('María', 'Mamani', 'Comida rápida (salteñas)', '69876543'),
('Carlos', 'Condori', 'Ropa de alpaca', '77711223');
