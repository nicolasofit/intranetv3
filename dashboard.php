<?php
/**
 * Dashboard Principal - Intranet OFIT
 * 
 * Página principal después del login con menú modular y responsive
 * 
 * @author Nicolas Zucarelli  
 * @version 1.0
 */

// Definir constante para permitir acceso
define('ACCESS_ALLOWED', true);

// Incluir sistema de autenticación
require_once 'includes/auth.php';

// Verificar que el usuario esté logueado
$auth->requireLogin();

// Obtener datos del usuario actual
$currentUser = $auth->getCurrentUser();

// Definir módulos disponibles según el rol (esto luego se moverá a la BD)
$modulosDisponibles = [
    'rrhh' => ['ADMIN', 'RRHH', 'JEFE DE AREA', 'RESPONSABLE', 'COLABORADOR', 'CEO', 'GERENCIA', 'ASISTENTE GERENCIA'], // RRHH incluye recibos, licencias y asistencias
    'newsletters' => ['ADMIN', 'MARKETING', 'JEFE DE AREA', 'CEO', 'GERENCIA'],
    'admin' => ['ADMIN', 'CEO', 'GERENCIA']
];

// Determinar qué módulos puede ver el usuario actual
$modulosUsuario = [];
foreach ($modulosDisponibles as $modulo => $rolesPermitidos) {
    if (in_array($currentUser['rol_nombre'], $rolesPermitidos)) {
        $modulosUsuario[$modulo] = true;
    }
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Intranet OFIT</title>
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Iconos (Heroicons) -->
    <script src="https://unpkg.com/@heroicons/vue@1.0.6/dist/heroicons.js"></script>
    
    <!-- Estilos personalizados -->
    <link rel="stylesheet" href="css/styles.css">
</head>
<body class="bg-gray-100 min-h-screen">
    
    <!-- Header/Navbar -->
    <header class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                
                <!-- Logo y título -->
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-blue-600 rounded-lg flex items-center justify-center">
                        <span class="text-white font-bold text-sm">OF</span>
                    </div>
                    <span class="ml-3 text-xl font-semibold text-gray-800">Intranet OFIT</span>
                </div>
                
                <!-- Menú usuario -->
                <div class="flex items-center space-x-4">
                    
                    <!-- Notificaciones (placeholder) -->
                    <button class="p-2 text-gray-600 hover:text-blue-600 transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5v-5zM10.5 3.75a6 6 0 0 1 11.5 2.25v6m-13.5 0h13.5"></path>
                        </svg>
                    </button>
                    
                    <!-- Información usuario -->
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
                            
                            <!-- Menú desplegable (oculto por defecto) -->
                            <div id="user-dropdown" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border py-1 z-50">
                                <a href="#" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Mi Perfil</a>
                                <a href="#" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Configuración</a>
                                <div class="border-t my-1"></div>
                                <a href="logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-gray-100">Cerrar Sesión</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Bienvenida -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">
                Bienvenido, <?php echo htmlspecialchars($currentUser['nombre']); ?>
            </h1>
            <p class="text-gray-600 mt-2">
                <?php echo date('l, j F Y'); ?> • 
                <span class="text-blue-600 font-medium"><?php echo htmlspecialchars($currentUser['sector']); ?></span>
            </p>
        </div>

        <!-- Grid de módulos -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-3 gap-6">
            
            <!-- Módulo Mi Perfil -->
            <div class="bg-white rounded-xl shadow-sm border p-6 hover:shadow-md transition-shadow">
                <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mb-4">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-gray-800 mb-2">Mi Perfil</h3>
                <p class="text-gray-600 text-sm mb-4">Información personal y laboral</p>
                <a href="#" class="inline-flex items-center text-blue-600 hover:text-blue-700 font-medium text-sm">
                    Ver Perfil
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
            </div>

            <!-- Módulo RRHH (ahora incluye recibos, licencias y asistencias) -->
            <?php if (isset($modulosUsuario['rrhh'])): ?>
            <div class="bg-white rounded-xl shadow-sm border p-6 hover:shadow-md transition-shadow">
                <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mb-4">
                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-gray-800 mb-2">Recursos Humanos</h3>
                <p class="text-gray-600 text-sm mb-4">Gestión de personal, recibos, licencias y asistencias</p>
                <a href="modules/rrhh/" class="inline-flex items-center text-green-600 hover:text-green-700 font-medium text-sm">
                    Acceder
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
            </div>
            <?php endif; ?>

            <!-- Módulo Newsletters -->
            <?php if (isset($modulosUsuario['newsletters'])): ?>
            <div class="bg-white rounded-xl shadow-sm border p-6 hover:shadow-md transition-shadow">
                <div class="w-12 h-12 bg-indigo-100 rounded-lg flex items-center justify-center mb-4">
                    <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-gray-800 mb-2">Newsletters</h3>
                <p class="text-gray-600 text-sm mb-4">Comunicaciones y novedades</p>
                <a href="modules/newsletters/" class="inline-flex items-center text-indigo-600 hover:text-indigo-700 font-medium text-sm">
                    Acceder
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
            </div>
            <?php endif; ?>

            <!-- Módulo Admin (solo para administradores) -->
<?php if (isset($modulosUsuario['admin'])): ?>
<div class="bg-white rounded-xl shadow-sm border p-6 hover:shadow-md transition-shadow border-2 border-yellow-200">
    <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center mb-4">
        <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
        </svg>
    </div>
    <h3 class="text-lg font-semibold text-gray-800 mb-2">Administración</h3>
    <p class="text-gray-600 text-sm mb-4">Gestión de usuarios y permisos</p>
    <a href="modules/admin/" class="inline-flex items-center text-yellow-600 hover:text-yellow-700 font-medium text-sm">
        Acceder
        <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
        </svg>
    </a>
</div>
<?php endif; ?>

        </div>

        <!-- Sección de información rápida -->
        <div class="mt-12 grid grid-cols-1 lg:grid-cols-2 gap-8">
            
            <!-- Próximos eventos -->
            <div class="bg-white rounded-xl shadow-sm border p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Próximos Eventos</h3>
                <div class="space-y-3">
                    <div class="flex items-center justify-between p-3 bg-blue-50 rounded-lg">
                        <div>
                            <div class="font-medium text-blue-800">Reunión de equipo</div>
                            <div class="text-sm text-blue-600">Hoy, 15:00 hs</div>
                        </div>
                        <span class="px-2 py-1 bg-blue-100 text-blue-700 text-xs rounded-full">Próximo</span>
                    </div>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <div>
                            <div class="font-medium text-gray-800">Cumpleaños compañeros</div>
                            <div class="text-sm text-gray-600">Mañana</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Enlaces rápidos -->
            <div class="bg-white rounded-xl shadow-sm border p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Enlaces Rápidos</h3>
                <div class="grid grid-cols-2 gap-3">
                    <a href="#" class="p-3 bg-gray-50 hover:bg-gray-100 rounded-lg text-center transition-colors">
                        <div class="text-gray-700 font-medium text-sm">Mi Perfil</div>
                    </a>
                    <a href="#" class="p-3 bg-gray-50 hover:bg-gray-100 rounded-lg text-center transition-colors">
                        <div class="text-gray-700 font-medium text-sm">Documentos</div>
                    </a>
                    <a href="#" class="p-3 bg-gray-50 hover:bg-gray-100 rounded-lg text-center transition-colors">
                        <div class="text-gray-700 font-medium text-sm">Calendario</div>
                    </a>
                    <a href="#" class="p-3 bg-gray-50 hover:bg-gray-100 rounded-lg text-center transition-colors">
                        <div class="text-gray-700 font-medium text-sm">Ayuda</div>
                    </a>
                </div>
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

        // Mostrar notificación de bienvenida
        document.addEventListener('DOMContentLoaded', function() {
            // Aquí podrías agregar notificaciones dinámicas
            console.log('Dashboard cargado correctamente');
        });
    </script>

</body>
</html>