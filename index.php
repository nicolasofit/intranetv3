<?php
/**
 * Página de Login - Intranet OFIT
 * 
 * Página principal de acceso al sistema con DNI y contraseña
 * Diseño completamente responsive
 * 
 * @author Nicolas Zucarelli
 * @version 1.0
 */
// Definir constante para permitir acceso
define('ACCESS_ALLOWED', true);
// Incluir sistema de autenticación
require_once 'includes/auth.php';

// Redirigir si ya está logueado
$auth->redirectIfLoggedIn();

// Variables para el formulario
$dni = '';
$error = '';

// Procesar formulario de login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dni = trim($_POST['dni'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Validar campos obligatorios
    if (empty($dni) || empty($password)) {
        $error = 'Por favor, complete todos los campos';
    } else {
        // Intentar login
        $user = $auth->login($dni, $password);
        
        if ($user) {
            // Login exitoso - redirigir al dashboard
            header('Location: dashboard.php');
            exit();
        } else {
            $error = 'DNI o contraseña incorrectos';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Intranet OFIT</title>
    
    <!-- Tailwind CSS CDN para diseño responsive rápido -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Estilos personalizados -->
    <link rel="stylesheet" href="css/styles.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/img/favicon.ico">
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center">
    
    <!-- Contenedor principal del login -->
    <div class="max-w-md w-full mx-4">
        
        <!-- Tarjeta de login -->
        <div class="bg-white rounded-2xl shadow-lg p-8">
            
            <!-- Logo y título -->
            <div class="text-center mb-8">
                <div class="w-16 h-16 bg-blue-600 rounded-full flex items-center justify-center mx-auto mb-4">
                    <span class="text-white font-bold text-xl">OF</span>
                </div>
                <h1 class="text-2xl font-bold text-gray-800">Intranet OFIT</h1>
                <p class="text-gray-600 mt-2">Ingrese sus credenciales</p>
            </div>
            
            <!-- Mensaje de error -->
            <?php if (!empty($error)): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <!-- Formulario de login -->
            <form method="POST" action="" class="space-y-6">
                
                <!-- Campo DNI -->
                <div>
                    <label for="dni" class="block text-sm font-medium text-gray-700 mb-2">
                        DNI
                    </label>
                    <input 
                        type="text" 
                        id="dni" 
                        name="dni" 
                        value="<?php echo htmlspecialchars($dni); ?>"
                        required
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                        placeholder="Ingrese su DNI"
                        autocomplete="username"
                    >
                </div>
                
                <!-- Campo Contraseña -->
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                        Contraseña
                    </label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        required
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                        placeholder="Ingrese su contraseña"
                        autocomplete="current-password"
                    >
                </div>
                
                <!-- Botón de ingreso -->
                <button 
                    type="submit"
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-3 px-4 rounded-lg transition-colors focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                >
                    Ingresar
                </button>
                
            </form>
            
            <!-- Información adicional -->
            <div class="mt-6 text-center">
                <p class="text-sm text-gray-600">
                    ¿Problemas para acceder? Contacte a <a href="#" class="text-blue-600 hover:text-blue-700">soporte</a>
                </p>
            </div>
            
        </div>
        
        <!-- Footer -->
        <div class="text-center mt-8">
            <p class="text-sm text-gray-500">
                &copy; <?php echo date('Y'); ?> OFIT - Todos los derechos reservados
            </p>
        </div>
        
    </div>

    <!-- Script para mejoras de UX -->
    <script>
        // Focus automático en el campo DNI al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('dni').focus();
        });
        
        // Validación básica del formulario
        document.querySelector('form').addEventListener('submit', function(e) {
            const dni = document.getElementById('dni').value.trim();
            const password = document.getElementById('password').value;
            
            if (!dni || !password) {
                e.preventDefault();
                alert('Por favor, complete todos los campos');
            }
        });
    </script>

</body>
</html>