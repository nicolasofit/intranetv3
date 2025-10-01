<?php
/**
 * Dashboard de Administración - Intranet OFIT
 * 
 * Panel principal del módulo de administración del sistema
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

// Verificar permiso específico para acceder al admin
if (!hasPermission('acceder_admin')) {
    header('Location: /intranet/dashboard.php');
    exit();
}

// Obtener datos del usuario actual
$currentUser = $auth->getCurrentUser();

// Obtener estadísticas para el dashboard
$estadisticas = obtenerEstadisticasAdmin();

// Función para obtener estadísticas del sistema
function obtenerEstadisticasAdmin() {
    $db = getDBConnection();
    $estadisticas = [];
    
    try {
        // Total de usuarios
        $sql = "SELECT COUNT(*) as total FROM usuarios WHERE suspendido = 0";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        $estadisticas['total_usuarios'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Total de roles
        $sql = "SELECT COUNT(*) as total FROM roles";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        $estadisticas['total_roles'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Total de permisos
        $sql = "SELECT COUNT(*) as total FROM permisos";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        $estadisticas['total_permisos'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Usuarios por sector
        $sql = "SELECT sector, COUNT(*) as cantidad 
                FROM usuarios 
                WHERE suspendido = 0 
                GROUP BY sector 
                ORDER BY cantidad DESC 
                LIMIT 5";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        $estadisticas['usuarios_por_sector'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Usuarios suspendidos
        $sql = "SELECT COUNT(*) as total FROM usuarios WHERE suspendido = 1";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        $estadisticas['usuarios_suspendidos'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
    } catch (PDOException $e) {
        error_log("Error obteniendo estadísticas admin: " . $e->getMessage());
    }
    
    return $estadisticas;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración - Intranet OFIT</title>
    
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
                    <span class="ml-4 text-lg text-gray-700 font-medium">Administración</span>

                </div>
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
                    <span class="ml-2 text-gray-700 font-medium">Administración</span>
                </li>
            </ol>
        </nav>
    </div>
                <!-- Menú usuario -->
                <div class="flex items-center space-x-4">
                    <div class="flex items-center space-x-3">
                        <div class="text-right hidden sm:block">
                            <div class="font-medium text-gray-800">
                                <?php echo htmlspecialchars($currentUser['nombre'] . ' ' . $currentUser['apellido']); ?>
                            </div>
                            <div class="text-sm text-gray-600">
                                <?php echo htmlspecialchars($currentUser['rol_nombre']); ?>
                            </div>
                        </div>
                        
                        <!-- Avatar usuario -->
                        <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center border-2 border-white">
                            <span class="text-blue-600 font-medium text-sm">
                                <?php echo strtoupper(substr($currentUser['nombre'], 0, 1) . substr($currentUser['apellido'], 0, 1)); ?>
                            </span>
                        </div>
                        
                        <!-- Menú desplegable -->
                        <div class="relative">
                            <button id="user-menu" class="p-1 text-gray-600 hover:text-blue-600 transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                            
                            <!-- Menú desplegable -->
                            <div id="user-dropdown" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border py-1 z-50">
                                <a href="../../dashboard.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Dashboard Principal</a>
                                <a href="#" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Mi Perfil</a>
                                <div class="border-t my-1"></div>
                                <a href="../../logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-gray-100">Cerrar Sesión</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Contenido principal -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Bienvenida -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Panel de Administración</h1>
            <p class="text-gray-600 mt-2">
                Gestiona usuarios, roles y permisos del sistema
            </p>
        </div>

        <!-- Tarjetas de estadísticas -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            
            <!-- Total de Usuarios -->
            <div class="bg-white rounded-xl shadow-sm border p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Usuarios Activos</p>
                        <p class="text-2xl font-bold text-gray-900 mt-1">
                            <?php echo $estadisticas['total_usuarios'] ?? 0; ?>
                        </p>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                        </svg>
                    </div>
                </div>
                <div class="mt-4 flex items-center text-sm text-gray-600">
                    <span class="flex items-center">
                        <svg class="w-4 h-4 text-red-500 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                        </svg>
                        <?php echo $estadisticas['usuarios_suspendidos'] ?? 0; ?> suspendidos
                    </span>
                </div>
            </div>
            
            <!-- Total de Roles -->
            <div class="bg-white rounded-xl shadow-sm border p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Roles del Sistema</p>
                        <p class="text-2xl font-bold text-gray-900 mt-1">
                            <?php echo $estadisticas['total_roles'] ?? 0; ?>
                        </p>
                    </div>
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                        </svg>
                    </div>
                </div>
                <div class="mt-4 text-sm text-gray-600">
                    Configuración de acceso
                </div>
            </div>
            
            <!-- Total de Permisos -->
            <div class="bg-white rounded-xl shadow-sm border p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Permisos Granulares</p>
                        <p class="text-2xl font-bold text-gray-900 mt-1">
                            <?php echo $estadisticas['total_permisos'] ?? 0; ?>
                        </p>
                    </div>
                    <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                        <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                        </svg>
                    </div>
                </div>
                <div class="mt-4 text-sm text-gray-600">
                    Control detallado de acceso
                </div>
            </div>
            
            <!-- Acciones Rápidas -->
            <div class="bg-white rounded-xl shadow-sm border p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Acciones Rápidas</p>
                        <p class="text-2xl font-bold text-gray-900 mt-1">3</p>
                    </div>
                    <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center">
                        <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                        </svg>
                    </div>
                </div>
                <div class="mt-4 text-sm text-gray-600">
                    Gestionar sistema
                </div>
            </div>
            
        </div>

        <!-- Grid de módulos de administración -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
            
            <!-- Gestión de Usuarios -->
            <div class="bg-white rounded-xl shadow-sm border p-6 hover:shadow-md transition-shadow">
                <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mb-4">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-gray-800 mb-2">Gestión de Usuarios</h3>
                <p class="text-gray-600 text-sm mb-4">Crear, editar y administrar usuarios del sistema</p>
                <a href="usuarios.php" class="inline-flex items-center text-blue-600 hover:text-blue-700 font-medium text-sm">
                    Gestionar Usuarios
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
            </div>
            
            <!-- Gestión de Roles -->
            <div class="bg-white rounded-xl shadow-sm border p-6 hover:shadow-md transition-shadow">
                <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mb-4">
                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-gray-800 mb-2">Gestión de Roles</h3>
                <p class="text-gray-600 text-sm mb-4">Administrar roles y agrupaciones de usuarios</p>
                <a href="roles.php" class="inline-flex items-center text-green-600 hover:text-green-700 font-medium text-sm">
                    Gestionar Roles
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
            </div>
            
            <!-- Gestión de Permisos -->
            <div class="bg-white rounded-xl shadow-sm border p-6 hover:shadow-md transition-shadow">
                <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center mb-4">
                    <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-gray-800 mb-2">Gestión de Permisos</h3>
                <p class="text-gray-600 text-sm mb-4">Configurar permisos granulares por rol</p>
                <a href="permisos.php" class="inline-flex items-center text-purple-600 hover:text-purple-700 font-medium text-sm">
                    Gestionar Permisos
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
            </div>
            
        </div>

        <!-- Sección de usuarios por sector -->
        <div class="bg-white rounded-xl shadow-sm border p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Distribución de Usuarios por Sector</h3>
            <div class="space-y-3">
                <?php if (!empty($estadisticas['usuarios_por_sector'])): ?>
                    <?php foreach ($estadisticas['usuarios_por_sector'] as $sector): ?>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-700"><?php echo htmlspecialchars($sector['sector'] ?: 'Sin sector'); ?></span>
                            <div class="flex items-center space-x-3">
                                <div class="w-32 bg-gray-200 rounded-full h-2">
                                    <div class="bg-blue-600 h-2 rounded-full" 
                                         style="width: <?php echo ($sector['cantidad'] / $estadisticas['total_usuarios']) * 100; ?>%">
                                    </div>
                                </div>
                                <span class="text-sm font-medium text-gray-900 w-8 text-right">
                                    <?php echo $sector['cantidad']; ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-gray-500 text-center py-4">No hay datos de sectores disponibles</p>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- Script para interactividad -->
    <script>
        // Menú desplegable del usuario
        document.getElementById('user-menu').addEventListener('click', function() {
            const dropdown = document.getElementById('user-dropdown');
            dropdown.classList.toggle('hidden');
        });

        // Cerrar menú al hacer click fuera
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('user-dropdown');
            const menuButton = document.getElementById('user-menu');
            
            if (!menuButton.contains(event.target) && !dropdown.contains(event.target)) {
                dropdown.classList.add('hidden');
            }
        });
    </script>

</body>
</html>