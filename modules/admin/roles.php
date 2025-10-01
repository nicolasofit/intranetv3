<?php
/**
 * Gestión de Roles - Módulo Administración
 * 
 * Permite crear, editar y administrar roles del sistema
 * 
 * @author Nicolas Zucarelli
 * @version 2.0
 */

// Definir constante para permitir acceso
define('ACCESS_ALLOWED', true);

// Incluir sistemas necesarios
require_once '../../includes/auth.php';
require_once '../../includes/permissions.php';

// Verificar que el usuario esté logueado y tenga permisos de administración
$auth->requireLogin();

// Verificar permiso específico para gestionar roles
if (!hasPermission('gestionar_roles')) {
    header('Location: /intranet/dashboard.php');
    exit();
}

// Inicializar variables
$mensajeExito = '';
$mensajeError = '';
$roles = [];
$usuariosPorRol = [];

// Obtener datos
try {
    $db = getDBConnection();
    
    // Obtener todos los roles
    $sql = "SELECT * FROM roles ORDER BY nombre";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener cantidad de usuarios por rol
    foreach ($roles as $rol) {
        $sql = "SELECT COUNT(*) as cantidad 
                FROM usuarios_roles 
                WHERE rol_id = :rol_id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':rol_id', $rol['id'], PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $usuariosPorRol[$rol['id']] = $result['cantidad'];
    }
    
} catch (PDOException $e) {
    error_log("Error obteniendo roles: " . $e->getMessage());
    $mensajeError = "Error al cargar la lista de roles";
}

// Procesar creación de nuevo rol
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_rol'])) {
    $nombreRol = trim($_POST['nombre_rol']);
    $descripcion = trim($_POST['descripcion']);
    $color = $_POST['color'];
    
    if (empty($nombreRol)) {
        $mensajeError = "El nombre del rol es obligatorio";
    } elseif (empty($descripcion)) {
        $mensajeError = "La descripción del rol es obligatoria";
    } elseif (empty($color)) {
        $mensajeError = "Debe seleccionar un color para el rol";
    } else {
        try {
            $sql = "INSERT INTO roles (nombre, descripcion, color) VALUES (:nombre, :descripcion, :color)";
            $stmt = $db->prepare($sql);
            $stmt->bindParam(':nombre', $nombreRol, PDO::PARAM_STR);
            $stmt->bindParam(':descripcion', $descripcion, PDO::PARAM_STR);
            $stmt->bindParam(':color', $color, PDO::PARAM_STR);
            
            if ($stmt->execute()) {
                $mensajeExito = "Rol creado correctamente";
                // Recargar página
                header('Location: roles.php?mensaje=' . urlencode($mensajeExito));
                exit();
            }
            
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // Duplicate entry
                $mensajeError = "Ya existe un rol con ese nombre";
            } else {
                error_log("Error creando rol: " . $e->getMessage());
                $mensajeError = "Error al crear el rol";
            }
        }
    }
}

// Procesar eliminación de rol
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_rol'])) {
    $rolId = $_POST['rol_id'];
    
    // Verificar que el rol no tenga usuarios asignados
    if (isset($usuariosPorRol[$rolId]) && $usuariosPorRol[$rolId] > 0) {
        $mensajeError = "No se puede eliminar un rol que tiene usuarios asignados";
    } else {
        try {
            $sql = "DELETE FROM roles WHERE id = :id";
            $stmt = $db->prepare($sql);
            $stmt->bindParam(':id', $rolId, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                $mensajeExito = "Rol eliminado correctamente";
                // Recargar página
                header('Location: roles.php?mensaje=' . urlencode($mensajeExito));
                exit();
            }
            
        } catch (PDOException $e) {
            error_log("Error eliminando rol: " . $e->getMessage());
            $mensajeError = "Error al eliminar el rol";
        }
    }
}

// Mostrar mensaje de éxito si viene por URL
if (isset($_GET['mensaje'])) {
    $mensajeExito = urldecode($_GET['mensaje']);
}

// Colores predefinidos para la paleta
$coloresDisponibles = [
    '#DC2626' => 'Rojo',
    '#2563EB' => 'Azul', 
    '#16A34A' => 'Verde',
    '#9333EA' => 'Púrpura',
    '#EA580C' => 'Naranja',
    '#D97706' => 'Ámbar',
    '#DB2777' => 'Rosa',
    '#0891B2' => 'Cian'
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Roles - Intranet OFIT</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Estilos personalizados -->
    <style>
        .color-option {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
            border: 3px solid transparent;
        }
        .color-option:hover {
            transform: scale(1.1);
        }
        .color-option.selected {
            border-color: #1f2937;
            transform: scale(1.1);
        }
        .role-color-badge {
            width: 16px;
            height: 16px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">
    
    <!-- Header/Navbar -->
    <header class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                
                <!-- Logo y breadcrumb -->
                <div class="flex items-center">
                    <a href="../../dashboard.php" class="flex items-center hover:opacity-80 transition-opacity">
                        <div class="w-10 h-10 bg-blue-600 rounded-lg flex items-center justify-center">
                            <span class="text-white font-bold text-sm">OF</span>
                        </div>
                        <span class="ml-3 text-xl font-semibold text-gray-800">Intranet OFIT</span>
                    </a>
                    <span class="ml-4 text-gray-400">/</span>
                    <a href="../" class="ml-4 text-lg text-gray-600 hover:text-blue-600">Administración</a>
                    <span class="ml-4 text-gray-400">/</span>
                    <span class="ml-4 text-lg text-gray-700 font-medium">Roles</span>
                </div>
                
                <!-- Menú usuario -->
                <div class="flex items-center space-x-4">
                    <!-- ... (igual que en los otros headers) ... -->
                </div>
            </div>
        </div>
    </header>

    <!-- Breadcrumb de navegación -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
        <nav class="flex" aria-label="Breadcrumb">
            <ol class="flex items-center space-x-2 text-sm">
                <li>
                    <a href="../../dashboard.php" class="text-gray-500 hover:text-gray-700 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                        </svg>
                    </a>
                </li>
                <li class="flex items-center">
                    <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                    <a href="../../dashboard.php" class="ml-2 text-gray-500 hover:text-gray-700 transition-colors">Dashboard</a>
                </li>
                <li class="flex items-center">
                    <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                    <a href="../" class="ml-2 text-gray-500 hover:text-gray-700 transition-colors">Administración</a>
                </li>
                <li class="flex items-center">
                    <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                    <span class="ml-2 text-gray-700 font-medium">Roles</span>
                </li>
            </ol>
        </nav>
    </div>

    <!-- Contenido principal -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Título y descripción -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Gestión de Roles</h1>
            <p class="text-gray-600 mt-2">
                Administra los roles del sistema con descripción y color personalizado
            </p>
        </div>

        <!-- Mensajes de éxito/error -->
        <?php if (!empty($mensajeExito)): ?>
            <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6">
                <?php echo htmlspecialchars($mensajeExito); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($mensajeError)): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
                <?php echo htmlspecialchars($mensajeError); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Panel de creación de roles -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-xl shadow-sm border p-6">
                    <h2 class="text-xl font-semibold text-gray-800 mb-4">➕ Crear Nuevo Rol</h2>
                    
                    <form method="POST" action="" id="roleForm">
                        <div class="space-y-4">
                            <!-- Nombre del Rol -->
                            <div>
                                <label for="nombre_rol" class="block text-sm font-medium text-gray-700 mb-2">
                                    Nombre del Rol *
                                </label>
                                <input 
                                    type="text" 
                                    id="nombre_rol" 
                                    name="nombre_rol" 
                                    required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                    placeholder="Ej: SUPERVISOR, AUDITOR"
                                    maxlength="50"
                                    value="<?php echo isset($_POST['nombre_rol']) ? htmlspecialchars($_POST['nombre_rol']) : ''; ?>"
                                >
                                <p class="text-xs text-gray-500 mt-1">
                                    Use nombres en mayúsculas para consistencia
                                </p>
                            </div>
                            
                            <!-- Descripción -->
                            <div>
                                <label for="descripcion" class="block text-sm font-medium text-gray-700 mb-2">
                                    Descripción *
                                </label>
                                <textarea 
                                    id="descripcion" 
                                    name="descripcion" 
                                    required
                                    rows="3"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                    placeholder="Breve descripción de las funciones del rol"
                                    maxlength="200"
                                ><?php echo isset($_POST['descripcion']) ? htmlspecialchars($_POST['descripcion']) : ''; ?></textarea>
                                <p class="text-xs text-gray-500 mt-1">
                                    Máximo 200 caracteres
                                </p>
                            </div>
                            
                            <!-- Selector de Color -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Color del Rol *
                                </label>
                                <input type="hidden" id="color_seleccionado" name="color" required>
                                
                                <div class="grid grid-cols-4 gap-3 mb-2">
                                    <?php foreach ($coloresDisponibles as $codigo => $nombre): ?>
                                        <div class="flex flex-col items-center">
                                            <div class="color-option" 
                                                 style="background-color: <?php echo $codigo; ?>"
                                                 data-color="<?php echo $codigo; ?>"
                                                 onclick="seleccionarColor('<?php echo $codigo; ?>')">
                                            </div>
                                            <span class="text-xs text-gray-600 mt-1"><?php echo $nombre; ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <p class="text-xs text-gray-500">
                                    Seleccione un color para identificar visualmente el rol
                                </p>
                            </div>
                            
                            <button 
                                type="submit"
                                name="crear_rol"
                                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg transition-colors focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                            >
                                <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                </svg>
                                Crear Rol
                            </button>
                        </div>
                    </form>
                    
                    <!-- Información -->
                    <div class="mt-6 p-4 bg-blue-50 rounded-lg">
                        <h3 class="text-sm font-medium text-blue-800 mb-2">💡 Información</h3>
                        <ul class="text-xs text-blue-700 space-y-1">
                            <li>• Los roles definen los permisos del sistema</li>
                            <li>• La descripción ayuda a entender las funciones</li>
                            <li>• El color permite identificación visual rápida</li>
                            <li>• No se pueden eliminar roles con usuarios asignados</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <!-- Lista de roles existentes -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-xl shadow-sm border">
                    
                    <!-- Header -->
                    <div class="px-6 py-4 border-b">
                        <h2 class="text-lg font-semibold text-gray-800">Roles del Sistema</h2>
                        <p class="text-sm text-gray-600 mt-1">
                            <?php echo count($roles); ?> roles configurados
                        </p>
                    </div>

                    <!-- Contenido -->
                    <div class="overflow-x-auto">
                        <table class="w-full responsive-table">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rol</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Descripción</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Usuarios</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (empty($roles)): ?>
                                    <tr>
                                        <td colspan="4" class="px-6 py-8 text-center text-gray-500">
                                            No hay roles configurados en el sistema
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($roles as $rol): ?>
                                        <tr class="hover:bg-gray-50 transition-colors">
                                            <!-- Nombre del rol con color -->
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center mr-3" style="background-color: <?php echo $rol['color'] ?? '#6B7280'; ?>">
                                                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                                                        </svg>
                                                    </div>
                                                    <div>
                                                        <div class="font-medium text-gray-900">
                                                            <?php echo htmlspecialchars($rol['nombre']); ?>
                                                        </div>
                                                        <div class="text-sm text-gray-500">
                                                            <?php 
                                                                $permisos = new Permissions();
                                                                $totalPermisos = count($permisos->getRolePermissions($rol['id']));
                                                                echo $totalPermisos . ' permiso(s)';
                                                            ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            
                                            <!-- Descripción -->
                                            <td class="px-6 py-4">
                                                <div class="text-sm text-gray-600 max-w-xs">
                                                    <?php echo htmlspecialchars($rol['descripcion'] ?? 'Sin descripción'); ?>
                                                </div>
                                            </td>
                                            
                                            <!-- Cantidad de usuarios -->
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                                        <?php echo ($usuariosPorRol[$rol['id']] ?? 0) > 0 ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; ?>">
                                                        <?php echo $usuariosPorRol[$rol['id']] ?? 0; ?> usuario(s)
                                                    </span>
                                                </div>
                                            </td>
                                            
                                            <!-- Acciones -->
                                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                                <div class="flex justify-end space-x-2">
                                                    <!-- Editar permisos -->
                                                    <a href="permisos.php?rol_id=<?php echo $rol['id']; ?>" 
                                                       class="text-blue-600 hover:text-blue-900 transition-colors"
                                                       title="Gestionar permisos">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                                                        </svg>
                                                    </a>
                                                    
                                                    <!-- Eliminar rol -->
                                                    <?php if (($usuariosPorRol[$rol['id']] ?? 0) === 0): ?>
                                                        <form method="POST" action="" class="inline">
                                                            <input type="hidden" name="rol_id" value="<?php echo $rol['id']; ?>">
                                                            <button type="submit" 
                                                                    name="eliminar_rol" 
                                                                    class="text-red-600 hover:text-red-900 transition-colors"
                                                                    onclick="return confirm('¿Estás seguro de que quieres eliminar este rol?')"
                                                                    title="Eliminar rol">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                                </svg>
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <span class="text-gray-400 cursor-not-allowed" title="No se puede eliminar - tiene usuarios asignados">
                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                                                            </svg>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Información de roles predefinidos -->
                <div class="mt-6 bg-white rounded-xl shadow-sm border p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Roles Predefinidos</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                        <div class="space-y-2">
                            <div class="flex items-center space-x-2">
                                <span class="role-color-badge" style="background-color: #DC2626"></span>
                                <span class="font-medium">ADMIN</span>
                                <span class="text-gray-500">- Acceso total al sistema</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="role-color-badge" style="background-color: #2563EB"></span>
                                <span class="font-medium">RRHH</span>
                                <span class="text-gray-500">- Gestión de personal</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="role-color-badge" style="background-color: #16A34A"></span>
                                <span class="font-medium">COLABORADOR</span>
                                <span class="text-gray-500">- Usuario básico</span>
                            </div>
                        </div>
                        <div class="space-y-2">
                            <div class="flex items-center space-x-2">
                                <span class="role-color-badge" style="background-color: #9333EA"></span>
                                <span class="font-medium">JEFE DE AREA</span>
                                <span class="text-gray-500">- Supervisión de área</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="role-color-badge" style="background-color: #EA580C"></span>
                                <span class="font-medium">RESPONSABLE</span>
                                <span class="text-gray-500">- Responsable de sector</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="role-color-badge" style="background-color: #DB2777"></span>
                                <span class="font-medium">MARKETING</span>
                                <span class="text-gray-500">- Comunicaciones</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
        </div>

    </div>

    <!-- Script para manejar selección de colores -->
    <script>
        function seleccionarColor(color) {
            // Remover selección anterior
            document.querySelectorAll('.color-option').forEach(option => {
                option.classList.remove('selected');
            });
            
            // Marcar como seleccionado
            event.target.classList.add('selected');
            
            // Actualizar campo oculto
            document.getElementById('color_seleccionado').value = color;
        }
        
        // Validación del formulario
        document.getElementById('roleForm').addEventListener('submit', function(e) {
            const colorSeleccionado = document.getElementById('color_seleccionado').value;
            if (!colorSeleccionado) {
                e.preventDefault();
                alert('Por favor seleccione un color para el rol');
                return false;
            }
        });
        
        // Seleccionar primer color por defecto al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            const primerColor = document.querySelector('.color-option');
            if (primerColor) {
                primerColor.click();
            }
        });
    </script>

</body>
</html>