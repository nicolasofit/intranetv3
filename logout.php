<?php
/**
 * Cerrar Sesión - Intranet OFIT
 * 
 * Maneja el cierre seguro de sesiones con página de confirmación
 * 
 * @author Nicolas Zucarelli
 * @version 1.0
 */

// Iniciar sesión para poder cerrarla
session_start();

// Verificar si se debe mostrar la página de confirmación o ejecutar el logout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_logout'])) {
    
    // Incluir sistema de autenticación
    require_once 'includes/auth.php';
    $auth = new Auth();
    
    // Obtener datos del usuario para logs (antes de cerrar sesión)
    $userData = $auth->getCurrentUser();
    $userName = $userData ? $userData['nombre'] . ' ' . $userData['apellido'] : 'Usuario desconocido';
    
    // Cerrar la sesión
    $auth->logout();
    
    // Registrar cierre de sesión para auditoría
    error_log("Sesión cerrada para: " . $userName . " - IP: " . $_SERVER['REMOTE_ADDR'] . " - Fecha: " . date('Y-m-d H:i:s'));
    
    // Redireccionar al login con mensaje de éxito
    header('Location: index.php?logout=success');
    exit();
    
} else {
    // Mostrar página de confirmación de logout
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Cerrar Sesión - Intranet OFIT</title>
        
        <!-- Tailwind CSS CDN -->
        <script src="https://cdn.tailwindcss.com"></script>
        
        <!-- Estilos personalizados -->
        <link rel="stylesheet" href="css/styles.css">
    </head>
    <body class="bg-gray-50 min-h-screen flex items-center justify-center">
        
        <!-- Contenedor principal -->
        <div class="max-w-md w-full mx-4">
            
            <!-- Tarjeta de confirmación -->
            <div class="bg-white rounded-2xl shadow-lg p-8 text-center">
                
                <!-- Icono de advertencia -->
                <div class="w-16 h-16 bg-yellow-100 rounded-full flex items-center justify-center mx-auto mb-6">
                    <svg class="w-8 h-8 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                    </svg>
                </div>
                
                <!-- Título y mensaje -->
                <h1 class="text-2xl font-bold text-gray-800 mb-4">¿Cerrar Sesión?</h1>
                <p class="text-gray-600 mb-8">
                    Estás a punto de salir de la Intranet OFIT. 
                    ¿Estás seguro de que deseas continuar?
                </p>
                
                <!-- Botones de acción -->
                <form method="POST" action="" class="space-y-4">
                    <button 
                        type="submit"
                        name="confirm_logout"
                        value="1"
                        class="w-full bg-red-600 hover:bg-red-700 text-white font-medium py-3 px-4 rounded-lg transition-colors focus:ring-2 focus:ring-red-500 focus:ring-offset-2"
                    >
                        Sí, Cerrar Sesión
                    </button>
                    
                    <a 
                        href="dashboard.php"
                        class="w-full inline-block bg-gray-200 hover:bg-gray-300 text-gray-800 font-medium py-3 px-4 rounded-lg transition-colors text-center focus:ring-2 focus:ring-gray-500 focus:ring-offset-2"
                    >
                        Cancelar y Volver
                    </a>
                </form>
                
                <!-- Información de seguridad -->
                <div class="mt-6 p-4 bg-blue-50 rounded-lg">
                    <p class="text-sm text-blue-700">
                        🔒 Por seguridad, todas las sesiones se cierran automáticamente después de 1 hora de inactividad.
                    </p>
                </div>
                
            </div>
            
            <!-- Footer -->
            <div class="text-center mt-8">
                <p class="text-sm text-gray-500">
                    &copy; <?php echo date('Y'); ?> OFIT - Sistema Intranet
                </p>
            </div>
            
        </div>

        <!-- Script para mejorar la UX -->
        <script>
            // Prevenir envío múltiple del formulario
            document.querySelector('form').addEventListener('submit', function(e) {
                const submitButton = this.querySelector('button[type="submit"]');
                submitButton.disabled = true;
                submitButton.innerHTML = 'Cerrando sesión...';
            });

            // Redirección automática opcional después de 30 segundos
            setTimeout(() => {
                document.querySelector('a[href="dashboard.php"]').click();
            }, 30000);
        </script>

    </body>
    </html>
    <?php
}
?>