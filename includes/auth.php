<?php
/**
 * Sistema de Autenticación - Intranet OFIT
 * 
 * Maneja login, verificación de sesiones y control de acceso
 * 
 * @author Nicolas Zucarelli
 * @version 1.0
 * @package includes
 */

// Definir constante para permitir acceso
if (!defined('ACCESS_ALLOWED')) {
    exit('Acceso directo no permitido');
}

// Incluir configuración de base de datos
require_once 'config.php';

/**
 * Clase Auth - Maneja autenticación y autorización de usuarios
 */
class Auth {
    private $db;
    
    /**
     * Constructor - Inicializa la conexión a la base de datos
     */
    public function __construct() {
        $this->db = getDBConnection();
    }
    
    /**
     * Verificar login con DNI y password
     * 
     * @param string $dni Número de DNI del usuario
     * @param string $password Contraseña del usuario
     * @return array|false Datos del usuario si login es exitoso, false si falla
     */
    public function login($dni, $password) {
        try {
            // Consulta para obtener usuario por DNI
            $sql = "SELECT u.*, r.id as rol_id, r.nombre as rol_nombre 
                    FROM usuarios u 
                    LEFT JOIN usuarios_roles ur ON u.id = ur.usuario_id 
                    LEFT JOIN roles r ON ur.rol_id = r.id 
                    WHERE u.dni = :dni AND u.suspendido = 0";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':dni', $dni, PDO::PARAM_STR);
            $stmt->execute();
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Verificar si se encontró el usuario y la contraseña es correcta
            if ($user && $this->verifyPassword($password, $user['password'])) {
                // Establecer datos de sesión
                $this->setUserSession($user);
                return $user;
            }
            
            return false;
            
        } catch (PDOException $e) {
            error_log("Error en login: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Verificar contraseña (compatibilidad con contraseñas en texto plano y hash)
     * 
     * @param string $inputPassword Contraseña ingresada por el usuario
     * @param string $storedPassword Contraseña almacenada en la base de datos
     * @return bool True si la contraseña es correcta
     */
    private function verifyPassword($inputPassword, $storedPassword) {
        // Si la contraseña almacenada está hasheada
        if (password_verify($inputPassword, $storedPassword)) {
            return true;
        }
        
        // Si la contraseña está en texto plano (para migración)
        if ($inputPassword === $storedPassword) {
            // Aquí podrías agregar lógica para hashear la contraseña antigua
            return true;
        }
        
        return false;
    }
    
    /**
     * Establecer datos del usuario en la sesión
     * 
     * @param array $user Datos del usuario
     */
    private function setUserSession($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_dni'] = $user['dni'];
        $_SESSION['user_nombre'] = $user['nombre'];
        $_SESSION['user_apellido'] = $user['apellido'];
        $_SESSION['user_legajo'] = $user['legajo'];
        $_SESSION['user_rol_id'] = $user['rol_id'];
        $_SESSION['user_rol_nombre'] = $user['rol_nombre'];
        $_SESSION['user_sector'] = $user['sector'];
        $_SESSION['user_foto'] = $user['foto'] ?? 'default-avatar.png';
        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();
    }
    
    /**
     * Verificar si el usuario está logueado
     * 
     * @return bool True si el usuario tiene sesión activa
     */
    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    /**
     * Verificar si la sesión ha expirado
     * 
     * @return bool True si la sesión ha expirado
     */
    public function isSessionExpired() {
        if (!isset($_SESSION['login_time'])) {
            return true;
        }
        
        $currentTime = time();
        $loginTime = $_SESSION['login_time'];
        
        return ($currentTime - $loginTime) > SESSION_TIMEOUT;
    }
    
    /**
     * Cerrar sesión del usuario
     */
    public function logout() {
        // Limpiar todas las variables de sesión
        $_SESSION = array();
        
        // Destruir la sesión
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
    }
    
    /**
     * Obtener datos del usuario actual desde la sesión
     * 
     * @return array|null Datos del usuario o null si no hay sesión
     */
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        return [
            'id' => $_SESSION['user_id'],
            'dni' => $_SESSION['user_dni'],
            'nombre' => $_SESSION['user_nombre'],
            'apellido' => $_SESSION['user_apellido'],
            'legajo' => $_SESSION['user_legajo'],
            'rol_id' => $_SESSION['user_rol_id'],
            'rol_nombre' => $_SESSION['user_rol_nombre'],
            'sector' => $_SESSION['user_sector'],
            'foto' => $_SESSION['user_foto']
        ];
    }
    
    /**
     * Obtener el ID del rol del usuario actual
     * 
     * @return int|null ID del rol o null si no hay sesión
     */
    public function getUserRoleId() {
        $user = $this->getCurrentUser();
        return $user ? $user['rol_id'] : null;
    }
    
    /**
     * Verificar si el usuario tiene un rol específico
     * 
     * @param string $rolNombre Nombre del rol a verificar
     * @return bool True si el usuario tiene el rol
     */
    public function hasRole($rolNombre) {
        $user = $this->getCurrentUser();
        return $user && $user['rol_nombre'] === $rolNombre;
    }
    
    /**
     * Redirigir a login si no está autenticado
     */
    public function requireLogin() {
        if (!$this->isLoggedIn() || $this->isSessionExpired()) {
            header('Location: /intranet/index.php');
            exit();
        }
    }
    
    /**
     * Redirigir a dashboard si ya está autenticado
     */
    public function redirectIfLoggedIn() {
        if ($this->isLoggedIn() && !$this->isSessionExpired()) {
            header('Location: /intranet/dashboard.php');
            exit();
        }
    }
    
    /**
     * Hashear una contraseña para almacenamiento seguro
     * 
     * @param string $password Contraseña en texto plano
     * @return string Contraseña hasheada
     */
    public function hashPassword($password) {
        return password_hash($password, PASSWORD_DEFAULT);
    }
    
    /**
     * Verificar si la contraseña necesita ser hasheada (para migración)
     * 
     * @param string $password Contraseña almacenada
     * @return bool True si la contraseña no está hasheada
     */
    public function needsRehash($password) {
        return !password_needs_rehash($password, PASSWORD_DEFAULT);
    }
}

// Crear instancia global de Auth
$auth = new Auth();

?>