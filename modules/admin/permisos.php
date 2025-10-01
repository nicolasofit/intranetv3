<?php
/**
 * Gestión de Permisos - Módulo Administración
 * 
 * Permite crear, asignar y gestionar permisos granulares por rol
 * 
 * @author Nicolas Zucarelli
 * @version 1.0
 */

// Definir constante para permitir acceso
define('ACCESS_ALLOWED', true);

// Incluir sistemas necesarios
require_once '../../includes/auth.php';
require_once '../../includes/permissions.php';

// Verificar que el usuario esté logueado y tenga permisos de administración
$auth->requireLogin();

// Verificar permiso específico para gestionar permisos
if (!hasPermission('gestionar_permisos')) {
    header('Location: /intranet/dashboard.php');
    exit();
}

// Inicializar clases
$permissions = new Permissions();

// Obtener datos para la página
$roles = obtenerRoles();
$permisosPorModulo = $permissions->getPermissionsByModule();
$permisosPorRol = [];

// Obtener permisos actuales de cada rol
foreach ($roles as $rol) {
    $permisosPorRol[$rol['id']] = $permissions->getRolePermissions($rol['id']);
}

// Mensajes
$mensajeExito = '';
$mensajeError = '';

// Procesar creación de nuevo permiso
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_permiso'])) {
    $nombre = trim($_POST['nuevo_permiso_nombre']);
    $modulo = trim($_POST['nuevo_permiso_modulo']);
    $descripcion = trim($_POST['nuevo_permiso_descripcion']);
    
    if (empty($nombre) || empty($modulo) || empty($descripcion)) {
        $mensajeError = "Todos los campos son obligatorios";
    } else {
        try {
            $db = getDBConnection();
            $sql = "INSERT INTO permisos (nombre, descripcion, modulo) VALUES (:nombre, :descripcion, :modulo)";
            $stmt = $db->prepare($sql);
            $stmt->bindParam(':nombre', $nombre, PDO::PARAM_STR);
            $stmt->bindParam(':descripcion', $descripcion, PDO::PARAM_STR);
            $stmt->bindParam(':modulo', $modulo, PDO::PARAM_STR);
            
            if ($stmt->execute()) {
                $mensajeExito = "Permiso creado correctamente";
                // Recargar permisos
                $permisosPorModulo = $permissions->getPermissionsByModule();
            } else {
                $mensajeError = "Error al crear el permiso";
            }
            
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // Duplicate entry
                $mensajeError = "Ya existe un permiso con ese nombre";
            } else {
                error_log("Error creando permiso: " . $e->getMessage());
                $mensajeError = "Error al crear el permiso";
            }
        }
    }
}

// Procesar formulario de asignación de permisos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['asignar_permisos'])) {
    $rolId = $_POST['rol_id'];
    $permisosSeleccionados = $_POST['permisos'] ?? [];
    
    // Obtener permisos actuales del rol
    $permisosActuales = $permissions->getRolePermissions($rolId);
    $permisosActualesIds = array_column($permisosActuales, 'id');
    
    // Permisos a agregar
    $permisosAAgregar = array_diff($permisosSeleccionados, $permisosActualesIds);
    
    // Permisos a remover
    $permisosARemover = array_diff($permisosActualesIds, $permisosSeleccionados);
    
    // Ejecutar cambios
    $cambiosRealizados = 0;
    
    foreach ($permisosAAgregar as $permisoId) {
        if ($permissions->assignPermissionToRole($rolId, $permisoId)) {
            $cambiosRealizados++;
        }
    }
    
    foreach ($permisosARemover as $permisoId) {
        if ($permissions->removePermissionFromRole($rolId, $permisoId)) {
            $cambiosRealizados++;
        }
    }
    
    if ($cambiosRealizados > 0) {
        $mensajeExito = "Permisos actualizados correctamente. Se realizaron $cambiosRealizados cambios.";
        // Recargar datos
        $permisosPorRol[$rolId] = $permissions->getRolePermissions($rolId);
    } else {
        $mensajeError = "No se realizaron cambios en los permisos.";
    }
}

// Función auxiliar para obtener todos los roles
function obtenerRoles() {
    $db = getDBConnection();
    try {
        $sql = "SELECT * FROM roles ORDER BY nombre";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error obteniendo roles: " . $e->getMessage());
        return [];
    }
}

// Función auxiliar para verificar si un rol tiene un permiso
function rolTienePermiso($rolId, $permisoId, $permisosPorRol) {
    if (!isset($permisosPorRol[$rolId])) {
        return false;
    }
    
    foreach ($permisosPorRol[$rolId] as $permiso) {
        if ($permiso['id'] == $permisoId) {
            return true;
        }
    }
    
    return false;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Permisos - Intranet OFIT</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Estilos personalizados -->
    <link rel="stylesheet" href="../../css/styles.css">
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
                    <span class="ml-4 text-lg text-gray-700 font-medium">Permisos</span>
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
                    <span class="ml-2 text-gray-700 font-medium">Permisos</span>
                </li>
            </ol>
        </nav>
    </div>

    <!-- Contenido principal -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Título y descripción -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Gestión de Permisos</h1>
            <p class="text-gray-600 mt-2">
                Crea y asigna permisos granulares para cada rol del sistema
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

        <!-- Panel de creación de nuevos permisos -->
        <div class="bg-white rounded-xl shadow-sm border p-6 mb-8">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Crear Nuevo Permiso</h2>
            
            <form method="POST" action="" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label for="nuevo_permiso_nombre" class="block text-sm font-medium text-gray-700 mb-2">
                        Nombre del Permiso *
                    </label>
                    <input 
                        type="text" 
                        id="nuevo_permiso_nombre" 
                        name="nuevo_permiso_nombre" 
                        required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        placeholder="Ej: exportar_reportes"
                        pattern="[a-z_]+"
                        title="Solo letras minúsculas y guiones bajos"
                    >
                    <p class="text-xs text-gray-500 mt-1">Solo minúsculas y _</p>
                </div>
                
                <div>
                    <label for="nuevo_permiso_modulo" class="block text-sm font-medium text-gray-700 mb-2">
                        Módulo *
                    </label>
                    <input 
                        type="text" 
                        id="nuevo_permiso_modulo" 
                        name="nuevo_permiso_modulo" 
                        required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        placeholder="Ej: reportes"
                    >
                    <p class="text-xs text-gray-500 mt-1">Módulo asociado</p>
                </div>
                
                <div class="md:col-span-2">
                    <label for="nuevo_permiso_descripcion" class="block text-sm font-medium text-gray-700 mb-2">
                        Descripción *
                    </label>
                    <input 
                        type="text" 
                        id="nuevo_permiso_descripcion" 
                        name="nuevo_permiso_descripcion" 
                        required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        placeholder="Ej: Permite exportar reportes a Excel"
                    >
                </div>
                
                <div class="md:col-span-4">
                    <button 
                        type="submit"
                        name="crear_permiso"
                        class="bg-green-600 hover:bg-green-700 text-white font-medium py-2 px-6 rounded-lg transition-colors focus:ring-2 focus:ring-green-500 focus:ring-offset-2"
                    >
                        <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        Crear Nuevo Permiso
                    </button>
                </div>
            </form>
        </div>

        <!-- Formulario de gestión de permisos -->
        <div class="bg-white rounded-xl shadow-sm border p-6 mb-8">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Asignar Permisos por Rol</h2>
            
            <form method="POST" action="">
                <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
                    
                    <!-- Selección de Rol -->
                    <div class="lg:col-span-1">
                        <label for="rol_id" class="block text-sm font-medium text-gray-700 mb-2">
                            Seleccionar Rol
                        </label>
                        <select 
                            id="rol_id" 
                            name="rol_id" 
                            required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            onchange="this.form.submit()"
                        >
                            <option value="">Seleccione un rol</option>
                            <?php foreach ($roles as $rol): ?>
                                <option value="<?php echo $rol['id']; ?>" 
                                    <?php echo (isset($_POST['rol_id']) && $_POST['rol_id'] == $rol['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($rol['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Permisos por Módulo -->
                    <div class="lg:col-span-3">
                        <?php if (isset($_POST['rol_id'])): ?>
                            <div class="space-y-6">
                                <?php foreach ($permisosPorModulo as $modulo => $permisos): ?>
                                    <div class="border border-gray-200 rounded-lg">
                                        <div class="bg-gray-50 px-4 py-3 border-b">
                                            <h3 class="font-semibold text-gray-800 text-lg">
                                                <?php echo ucfirst($modulo); ?>
                                            </h3>
                                            <p class="text-sm text-gray-600 mt-1">
                                                <?php echo count($permisos); ?> permiso(s) disponible(s)
                                            </p>
                                        </div>
                                        <div class="p-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <?php foreach ($permisos as $permiso): ?>
                                                <label class="flex items-start space-x-3 p-3 hover:bg-gray-50 rounded-lg cursor-pointer">
                                                    <input 
                                                        type="checkbox" 
                                                        name="permisos[]" 
                                                        value="<?php echo $permiso['id']; ?>"
                                                        class="mt-1 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                                        <?php echo rolTienePermiso($_POST['rol_id'], $permiso['id'], $permisosPorRol) ? 'checked' : ''; ?>
                                                    >
                                                    <div>
                                                        <div class="font-medium text-gray-800">
                                                            <?php echo htmlspecialchars($permiso['nombre']); ?>
                                                        </div>
                                                        <div class="text-sm text-gray-600 mt-1">
                                                            <?php echo htmlspecialchars($permiso['descripcion']); ?>
                                                        </div>
                                                        <div class="text-xs text-gray-500 mt-1">
                                                            ID: <?php echo $permiso['id']; ?>
                                                        </div>
                                                    </div>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                
                                <!-- Botón de guardar -->
                                <div class="flex justify-end pt-4 border-t">
                                    <button 
                                        type="submit"
                                        name="asignar_permisos"
                                        class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-6 rounded-lg transition-colors focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                                    >
                                        Guardar Permisos
                                    </button>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-8 text-gray-500">
                                <svg class="w-12 h-12 mx-auto text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                                </svg>
                                <p class="mt-4">Selecciona un rol para gestionar sus permisos</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                </div>
            </form>
        </div>

        <!-- Resumen de permisos por rol -->
        <div class="bg-white rounded-xl shadow-sm border p-6">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Resumen de Permisos por Rol</h2>
            
            <div class="overflow-x-auto">
                <table class="w-full responsive-table">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rol</th>
                            <?php foreach ($permisosPorModulo as $modulo => $permisos): ?>
                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    <?php echo ucfirst($modulo); ?>
                                </th>
                            <?php endforeach; ?>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($roles as $rol): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 whitespace-nowrap font-medium text-gray-900">
                                    <?php echo htmlspecialchars($rol['nombre']); ?>
                                </td>
                                <?php 
                                $totalPermisos = 0;
                                foreach ($permisosPorModulo as $modulo => $permisos): 
                                    $permisosEnModulo = count($permisos);
                                    $permisosAsignados = 0;
                                    
                                    foreach ($permisos as $permiso) {
                                        if (rolTienePermiso($rol['id'], $permiso['id'], $permisosPorRol)) {
                                            $permisosAsignados++;
                                        }
                                    }
                                    
                                    $totalPermisos += $permisosAsignados;
                                ?>
                                    <td class="px-4 py-3 text-center">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                            <?php echo $permisosAsignados == $permisosEnModulo ? 'bg-green-100 text-green-800' : 
                                                   ($permisosAsignados > 0 ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800'); ?>">
                                            <?php echo $permisosAsignados . '/' . $permisosEnModulo; ?>
                                        </span>
                                    </td>
                                <?php endforeach; ?>
                                <td class="px-4 py-3 text-right font-medium text-gray-900">
                                    <?php echo $totalPermisos; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- Scripts -->
    <script>
        // Auto-submit al cambiar rol (si no hay permisos seleccionados)
        document.getElementById('rol_id').addEventListener('change', function() {
            if (!document.querySelector('input[name="permisos[]"]:checked')) {
                this.form.submit();
            }
        });

        // Validación de nombre de permiso
        document.getElementById('nuevo_permiso_nombre').addEventListener('input', function(e) {
            this.value = this.value.toLowerCase().replace(/[^a-z_]/g, '');
        });
    </script>

</body>
</html>