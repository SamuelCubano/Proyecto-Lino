<?php
// Configuración de la base de datos
define('DB_HOST', 'localhost'); // Generalmente es 'localhost' si usas XAMPP/WAMP/MAMP
define('DB_USER', 'root');     // El usuario por defecto de XAMPP/WAMP es 'root'
define('DB_PASS', '');         // La contraseña por defecto de XAMPP/WAMP es vacía
define('DB_NAME', 'proyecto_regulacion'); // El nombre de la BD que creaste

class Conexion {
    private static $conexion = null;

    /**
     * Constructor privado para evitar instanciación externa (Singleton Pattern).
     */
    private function __construct() {
        // Nada aquí
    }

    /**
     * Método estático para obtener la única instancia de conexión.
     * @return PDO Objeto de conexión PDO.
     */
    public static function obtener_conexion() {
        if (self::$conexion === null) {
            try {
                // Creamos la conexión PDO
                self::$conexion = new PDO(
                    "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8",
                    DB_USER,
                    DB_PASS,
                    array(
                        // Configuraciones para manejar errores y excepciones
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
                    )
                );
                // Opcional: Establecer el modo de fetch por defecto a asociativo
                self::$conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

            } catch (PDOException $e) {
                // En caso de error de conexión
                die("Error de conexión a la base de datos: " . $e->getMessage());
            }
        }
        return self::$conexion;
    }

    /**
     * Evitar la clonación.
     */
    private function __clone() {
        // Nada aquí
    }
}

// Ejemplo de uso:
// $db = Conexion::obtener_conexion();
// Ahora puedes usar $db para ejecutar consultas seguras.
?>