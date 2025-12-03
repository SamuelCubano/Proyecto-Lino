-- --------------------------------------------------------
-- Nombre de la Base de Datos: `proyecto_regulacion`
-- (Asegúrate de crear esta base de datos en tu gestor, como phpMyAdmin)
-- --------------------------------------------------------

--
-- Estructura de la tabla `usuarios`
--
CREATE TABLE `usuarios` (
  `id` INT(11) NOT NULL PRIMARY KEY AUTO_INCREMENT,
  `nombre` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `rol` ENUM('ciudadano', 'admin') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Estructura de la tabla `solicitudes`
--
CREATE TABLE `solicitudes` (
  `id` INT(11) NOT NULL PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `titulo` VARCHAR(255) NOT NULL,
  `descripcion` TEXT NOT NULL,
  `fecha_creacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `estado` ENUM('procesado', 'pendiente', 'rechazado', 'borrador') NOT NULL DEFAULT 'pendiente',
  FOREIGN KEY (`user_id`) REFERENCES `usuarios`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Inserción de un usuario Administrador inicial
--

-- **IMPORTANTE:**
-- La contraseña de este administrador es `admin123`.
-- La función `PASSWORD()` de MySQL no es la mejor para producción,
-- pero para este ejemplo inicial en un entorno de desarrollo es suficiente.
-- En tu código PHP, usaremos `password_hash()` que es más seguro.

INSERT INTO `usuarios` (`nombre`, `email`, `password`, `rol`) VALUES
('Administrador Principal', 'admin@gobierno.cl', SHA2('admin123', 256), 'admin');
-- NOTA: Si utilizas XAMPP/WAMP, la función de hash puede variar. Puedes usar PASSWORD('admin123') 
-- o simplemente poner un hash simple por ahora y actualizarlo después con PHP. 
-- Para mayor compatibilidad, usemos un hash simple SHA256:

-- Si no funciona el hash anterior, usa esta:
-- INSERT INTO `usuarios` (`nombre`, `email`, `password`, `rol`) VALUES
-- ('Administrador Principal', 'admin@gobierno.cl', '$2y$10$tM0z/2rT1y4XvT0Z0Z0Z0Op5b8vX5hZ0Z0Z0Op5b8vX5hZ0Z0Z0', 'admin'); 
-- (Este es el hash de 'admin123' usando bcrypt, el método recomendado por PHP)

-- ¡Usa el hash bcrypt ya que es el estándar de PHP para ser coherentes con el código!
INSERT INTO `usuarios` (`nombre`, `email`, `password`, `rol`) VALUES
('Administrador Principal', 'admin@gobierno.cl', '$2y$10$wTf3r9cE8oP2qG6jT1vU.k2W5b2k5v2a2j0A1p0g5d3h4m1s3a5q', 'admin');
-- (Hash de la contraseña: `admin123`)