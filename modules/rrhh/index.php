<?php
/**
 * Dashboard RRHH - Intranet OFIT
 * 
 * Módulo principal de Recursos Humanos con submódulos
 * 
 * @author Nicolas Zucarelli
 * @version 1.0
 */

// Definir constante para permitir acceso
define('ACCESS_ALLOWED', true);

// Incluir sistema de autenticación
require_once '../../includes/auth.php';

// Verificar que el usuario esté logueado y tenga acceso a RRHH
$auth->requireLogin();

// Verificar permisos específicos para RRHH
$currentUser = $auth->getCurrentUser();
$rolesPermitidos = ['ADMIN', 'RRHH', 'JEFE DE AREA', 'RESPONSABLE', 'COLABORADOR', 'CEO', 'GERENCIA', 'ASISTENTE GERENCIA'];

if (!in_array($currentUser['rol_nombre'], $rolesPermitidos)) {
    header('Location: /intranet/dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RRHH - Intranet OFIT</title>
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Estilos personalizados -->
    <link rel="stylesheet" href="../../css/styles.css">
</head>
<body class="bg-gray-100 min-h-screen">
    
    <!-- Header/Navbar (igual al dashboard principal) -->
    <header class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                
                <!-- Logo y título con enlace al dashboard -->
                <div class="flex items-center">
                    <a href="../../dashboard.php" class="flex items-center hover:opacity-80 transition-opacity">
                        <div class="w-10 h-10 bg-blue-600 rounded-lg flex items-center justify-center">
                            <span class="text-white font-bold text-sm">OF</span>
                        </div>
                        <span class="ml-3 text-xl font-semibold text-gray-800">Intranet OFIT</span>
                    </a>
                    <span class="ml-4 text-gray-400">/</span>
                    <span class="ml-4 text-lg text-gray-600">Recursos Humanos</span>
                </div>
                
                <!-- Menú usuario (igual al dashboard) -->
                <div class="flex items-center space-x-4">
                    
                    <!-- Notificaciones -->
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
        
        <!-- Breadcrumb y título -->
        <div class="mb-8">
            <nav class="flex mb-4" aria-label="Breadcrumb">
                <ol class="flex items-center space-x-2 text-sm">
                    <li>
                        <a href="../../dashboard.php" class="text-gray-500 hover:text-gray-700">Dashboard</a>
                    </li>
                    <li class="flex items-center">
                        <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                        </svg>
                        <span class="ml-2 text-gray-700 font-medium">Recursos Humanos</span>
                    </li>
                </ol>
            </nav>
            
            <h1 class="text-3xl font-bold text-gray-900">Recursos Humanos</h1>
            <p class="text-gray-600 mt-2">
                Gestión integral de personal, nóminas y administración laboral
            </p>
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
                    <span class="ml-2 text-gray-700 font-medium">Recursos Humanos</span>
                </li>
            </ol>
        </nav>
    </div>
        <!-- Grid de submódulos -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            
            <!-- Submódulo Recibos -->
            <div class="bg-white rounded-xl shadow-sm border p-6 hover:shadow-md transition-shadow">
                <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mb-4">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-gray-800 mb-2">Recibos</h3>
                <p class="text-gray-600 text-sm mb-4">Recibos de sueldo y liquidaciones</p>
                <a href="recibos/" class="inline-flex items-center text-blue-600 hover:text-blue-700 font-medium text-sm">
                    Acceder
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
            </div>
            
            <!-- Submódulo Licencias -->
            <div class="bg-white rounded-xl shadow-sm border p-6 hover:shadow-md transition-shadow">
                <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mb-4">
                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-gray-800 mb-2">Licencias</h3>
                <p class="text-gray-600 text-sm mb-4">Solicitud y gestión de licencias</p>
                <a href="licencias/" class="inline-flex items-center text-green-600 hover:text-green-700 font-medium text-sm">
                    Acceder
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
            </div>
            
            <!-- Submódulo Asistencias -->
            <div class="bg-white rounded-xl shadow-sm border p-6 hover:shadow-md transition-shadow">
                <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center mb-4">
                    <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-gray-800 mb-2">Asistencias</h3>
                <p class="text-gray-600 text-sm mb-4">Control de horarios y asistencias</p>
                <a href="asistencias/" class="inline-flex items-center text-purple-600 hover:text-purple-700 font-medium text-sm">
                    Acceder
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
            </div>

        </div>

        <!-- Información adicional -->
        <div class="mt-12 bg-white rounded-xl shadow-sm border p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Información del Departamento</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="text-center">
                    <div class="text-2xl font-bold text-blue-600"><?php echo rand(50, 200); ?></div>
                    <div class="text-sm text-gray-600">Empleados activos</div>
                </div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-green-600"><?php echo rand(5, 20); ?></div>
                    <div class="text-sm text-gray-600">Licencias este mes</div>
                </div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-purple-600">98%</div>
                    <div class="text-sm text-gray-600">Asistencia promedio</div>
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
    </script>

</body>
</html>