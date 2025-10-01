<?php
/**
 * Configuración de la aplicación - Intranet OFIT
 * 
 * Este archivo maneja la conexión a la base de datos y configuraciones globales
 * 
 * @author Nicolas Zucarelli
 * @version 1.0
 * @package includes
 */

// Definir constante ROOT_PATH para control de acceso
define('ROOT_PATH', realpath(dirname(__FILE__) . '/../'));


/**
 * Configuración de la base de datos MySQL
 */
define('DB_HOST', 'localhost');      // Servidor de base de datos
define('DB_NAME', 'intranet3');      // Nombre de la base de datos
define('DB_USER', 'root');           // Usuario de MySQL
define('DB_PASS', '');               // Contraseña (vacía en desarrollo)
define('DB_CHARSET', 'utf8mb4');     // Codificación de caracteres

/**
 * Configuración de rutas de la aplicación
 */
define('ROOT_URL', '/intranet');     // URL base de la aplicación
define('UPLOADS_PATH', $_SERVER['DOCUMENT_ROOT'] . '/intranet/assets/uploads/'); // Ruta para archivos subidos
define('AVATARS_PATH', $_SERVER['DOCUMENT_ROOT'] . '/intranet/assets/avatars/'); // Ruta para avatars

/**
 * Configuración de sesión
 */
session_start(); // Iniciar sesión para toda la aplicación
define('SESSION_TIMEOUT', 3600); // Tiempo de expiración de sesión en segundos (1 hora)

/**
 * Manejo de errores (modo desarrollo)
 */
error_reporting(E_ALL);              // Reportar todos los errores
ini_set('display_errors', 1);        // Mostrar errores en pantalla (cambiar a 0 en producción)
ini_set('log_errors', 1);            // Guardar errores en log
ini_set('error_log', $_SERVER['DOCUMENT_ROOT'] . '/intranet/php_errors.log'); // Archivo de log

/**
 * Clase Database - Maneja la conexión a MySQL
 */
class Database {
    private $host = DB_HOST;
    private $dbname = DB_NAME;
    private $user = DB_USER;
    private $pass = DB_PASS;
    private $charset = DB_CHARSET;
    private $connection;
    
    /**
     * Constructor - Establece la conexión a la base de datos
     * 
     * @throws Exception Si la conexión falla
     */
    public function __construct() {
        try {
            // Cadena de conexión PDO
            $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset={$this->charset}";
            
            // Opciones de PDO para manejo de errores y caracteres
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,      // Lanzar excepciones en errores
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Retornar arrays asociativos por defecto
                PDO::ATTR_EMULATE_PREPARES => false,              // Usar prepared statements nativos
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4" // Establecer codificación
            ];
            
            // Crear instancia de PDO
            $this->connection = new PDO($dsn, $this->user, $this->pass, $options);
            
        } catch (PDOException $e) {
            // Error en la conexión
            throw new Exception("Error de conexión a la base de datos: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener la conexión a la base de datos
     * 
     * @return PDO Instancia de la conexión PDO
     */
    public function getConnection() {
        return $this->connection;
    }
    
    /**
     * Cerrar la conexión a la base de datos
     */
    public function closeConnection() {
        $this->connection = null;
    }
}

// Función auxiliar para obtener conexión rápida
function getDBConnection() {
    static $db = null;
    if ($db === null) {
        $db = new Database();
    }
    return $db->getConnection();
}

?>