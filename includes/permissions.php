<?php
/**
 * Sistema de Permisos Granulares - Intranet OFIT
 * 
 * Maneja permisos específicos por módulo y función
 * 
 * @author Nicolas Zucarelli
 * @version 1.0
 * @package includes
 */

// Definir constante para permitir acceso
if (!defined('ACCESS_ALLOWED')) {
    exit('Acceso directo no permitido');
}

/**
 * Clase Permissions - Maneja permisos granulares del sistema
 */
class Permissions {
    private $db;
    private $userRolId;
    
    /**
     * Constructor - Inicializa la conexión y el rol del usuario
     * 
     * @param int $userRolId ID del rol del usuario actual
     */
    public function __construct($userRolId = null) {
        $this->db = getDBConnection();
        $this->userRolId = $userRolId;
    }
    
    /**
     * Establecer el rol del usuario para las verificaciones
     * 
     * @param int $rolId ID del rol del usuario
     */
    public function setUserRol($rolId) {
        $this->userRolId = $rolId;
    }
    
    /**
     * Verificar si el usuario actual tiene un permiso específico
     * 
     * @param string $permisoNombre Nombre del permiso a verificar
     * @return bool True si el usuario tiene el permiso
     */
    public function hasPermission($permisoNombre) {
        if (!$this->userRolId) {
            return false;
        }
        
        try {
            $sql = "SELECT COUNT(*) as count 
                    FROM roles_permisos rp 
                    JOIN permisos p ON rp.permiso_id = p.id 
                    WHERE rp.rol_id = :rol_id AND p.nombre = :permiso_nombre";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':rol_id', $this->userRolId, PDO::PARAM_INT);
            $stmt->bindParam(':permiso_nombre', $permisoNombre, PDO::PARAM_STR);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] > 0;
            
        } catch (PDOException $e) {
            error_log("Error verificando permiso: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtener todos los permisos de un rol específico
     * 
     * @param int $rolId ID del rol
     * @return array Lista de permisos del rol
     */
    public function getRolePermissions($rolId) {
        try {
            $sql = "SELECT p.* 
                    FROM permisos p 
                    JOIN roles_permisos rp ON p.id = rp.permiso_id 
                    WHERE rp.rol_id = :rol_id 
                    ORDER BY p.modulo, p.nombre";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':rol_id', $rolId, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error obteniendo permisos del rol: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtener todos los permisos disponibles en el sistema
     * 
     * @return array Lista de todos los permisos
     */
    public function getAllPermissions() {
        try {
            $sql = "SELECT * FROM permisos ORDER BY modulo, nombre";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error obteniendo todos los permisos: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Asignar un permiso a un rol
     * 
     * @param int $rolId ID del rol
     * @param int $permisoId ID del permiso
     * @return bool True si se asignó correctamente
     */
    public function assignPermissionToRole($rolId, $permisoId) {
        try {
            $sql = "INSERT IGNORE INTO roles_permisos (rol_id, permiso_id) VALUES (:rol_id, :permiso_id)";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':rol_id', $rolId, PDO::PARAM_INT);
            $stmt->bindParam(':permiso_id', $permisoId, PDO::PARAM_INT);
            
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Error asignando permiso al rol: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Remover un permiso de un rol
     * 
     * @param int $rolId ID del rol
     * @param int $permisoId ID del permiso
     * @return bool True si se removió correctamente
     */
    public function removePermissionFromRole($rolId, $permisoId) {
        try {
            $sql = "DELETE FROM roles_permisos WHERE rol_id = :rol_id AND permiso_id = :permiso_id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':rol_id', $rolId, PDO::PARAM_INT);
            $stmt->bindParam(':permiso_id', $permisoId, PDO::PARAM_INT);
            
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Error removiendo permiso del rol: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Verificar acceso a un módulo (función de conveniencia)
     * 
     * @param string $modulo Nombre del módulo
     * @return bool True si tiene acceso al módulo
     */
    public function canAccessModule($modulo) {
        $permiso = 'acceder_' . $modulo;
        return $this->hasPermission($permiso);
    }
    
    /**
     * Obtener permisos agrupados por módulo
     * 
     * @return array Permisos agrupados por módulo
     */
    public function getPermissionsByModule() {
        $permisos = $this->getAllPermissions();
        $agrupados = [];
        
        foreach ($permisos as $permiso) {
            $modulo = $permiso['modulo'];
            if (!isset($agrupados[$modulo])) {
                $agrupados[$modulo] = [];
            }
            $agrupados[$modulo][] = $permiso;
        }
        
        return $agrupados;
    }
}

// Función auxiliar para verificación rápida de permisos
function hasPermission($permisoNombre) {
    static $permissions = null;
    
    if ($permissions === null) {
        // Obtener el rol del usuario de la sesión
        $userRolId = isset($_SESSION['user_rol_id']) ? $_SESSION['user_rol_id'] : null;
        $permissions = new Permissions($userRolId);
    }
    
    return $permissions->hasPermission($permisoNombre);
}

// Función auxiliar para verificar acceso a módulo
function canAccessModule($modulo) {
    return hasPermission('acceder_' . $modulo);
}

?>