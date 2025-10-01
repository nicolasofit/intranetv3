<?php
/**
 * Gestión de Usuarios - Módulo Administración
 * 
 * Permite crear, editar, suspender y administrar usuarios del sistema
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

// Verificar permiso específico para gestionar usuarios
if (!hasPermission('gestionar_usuarios')) {
    header('Location: /intranet/dashboard.php');
    exit();
}

// Inicializar variables
$mensajeExito = '';
$mensajeError = '';
$usuarios = [];
$roles = [];

// Obtener lista de usuarios
try {
    $db = getDBConnection();
    
    // Obtener usuarios con información de rol
    $sql = "SELECT u.*, r.nombre as rol_nombre 
            FROM usuarios u 
            LEFT JOIN usuarios_roles ur ON u.id = ur.usuario_id 
            LEFT JOIN roles r ON ur.rol_id = r.id 
            ORDER BY u.nombre, u.apellido";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener roles para el formulario
    $sql = "SELECT * FROM roles ORDER BY nombre";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Error obteniendo usuarios: " . $e->getMessage());
    $mensajeError = "Error al cargar la lista de usuarios";
}

// Procesar suspensión/activación de usuario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_usuario'])) {
    $usuarioId = $_POST['usuario_id'];
    $accion = $_POST['accion_usuario'];
    
    try {
        if ($accion === 'suspender') {
            $sql = "UPDATE usuarios SET suspendido = 1 WHERE id = :id";
        } elseif ($accion === 'activar') {
            $sql = "UPDATE usuarios SET suspendido = 0 WHERE id = :id";
        }
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id', $usuarioId, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $mensajeExito = "Usuario " . ($accion === 'suspender' ? 'suspendido' : 'activado') . " correctamente";
            // Recargar usuarios
            header('Location: usuarios.php?mensaje=' . urlencode($mensajeExito));
            exit();
        }
        
    } catch (PDOException $e) {
        error_log("Error actualizando usuario: " . $e->getMessage());
        $mensajeError = "Error al " . ($accion === 'suspender' ? 'suspender' : 'activar') . " el usuario";
    }
}

// Mostrar mensaje de éxito si viene por URL
if (isset($_GET['mensaje'])) {
    $mensajeExito = urldecode($_GET['mensaje']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios - Intranet OFIT</title>
    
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
                    <span class="ml-4 text-lg text-gray-700 font-medium">Usuarios</span>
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
                    <span class="ml-2 text-gray-700 font-medium">Usuarios</span>
                </li>
            </ol>
        </nav>
    </div>

    <!-- Contenido principal -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Título y botones de acción -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between mb-8">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Gestión de Usuarios</h1>
                <p class="text-gray-600 mt-2">
                    Administra los usuarios del sistema y sus permisos
                </p>
            </div>
            <div class="mt-4 lg:mt-0">
                <button class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg transition-colors focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    Nuevo Usuario
                </button>
            </div>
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

        <!-- Tarjetas de estadísticas -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-sm border p-6">
                <div class="text-2xl font-bold text-gray-900">
                    <?php echo count($usuarios); ?>
                </div>
                <div class="text-sm text-gray-600">Total Usuarios</div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border p-6">
                <div class="text-2xl font-bold text-green-600">
                    <?php echo count(array_filter($usuarios, fn($u) => !$u['suspendido'])); ?>
                </div>
                <div class="text-sm text-gray-600">Usuarios Activos</div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border p-6">
                <div class="text-2xl font-bold text-red-600">
                    <?php echo count(array_filter($usuarios, fn($u) => $u['suspendido'])); ?>
                </div>
                <div class="text-sm text-gray-600">Usuarios Suspendidos</div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border p-6">
                <div class="text-2xl font-bold text-blue-600">
                    <?php echo count($roles); ?>
                </div>
                <div class="text-sm text-gray-600">Roles Disponibles</div>
            </div>
        </div>

                <!-- Filtros y búsqueda -->
        <div class="bg-white rounded-xl shadow-sm border p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                
                <!-- Buscador por nombre/dni/legajo -->
                <div class="md:col-span-2">
                    <label for="busqueda" class="block text-sm font-medium text-gray-700 mb-2">
                        Buscar usuario
                    </label>
                    <div class="relative">
                        <input 
                            type="text" 
                            id="busqueda"
                            name="busqueda" 
                            placeholder="Nombre, apellido, DNI o legajo..."
                            class="w-full px-4 py-2 pl-10 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            onkeyup="filtrarUsuarios()"
                        >
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                        </div>
                    </div>
                </div>
                
                <!-- Filtro por estado -->
                <div>
                    <label for="filtro_estado" class="block text-sm font-medium text-gray-700 mb-2">
                        Estado
                    </label>
                    <select 
                        id="filtro_estado" 
                        name="filtro_estado"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        onchange="filtrarUsuarios()"
                    >
                        <option value="">Todos los estados</option>
                        <option value="activo">Activos</option>
                        <option value="suspendido">Suspendidos</option>
                    </select>
                </div>
                
                <!-- Filtro por rol -->
                <div>
                    <label for="filtro_rol" class="block text-sm font-medium text-gray-700 mb-2">
                        Rol
                    </label>
                    <select 
                        id="filtro_rol" 
                        name="filtro_rol"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        onchange="filtrarUsuarios()"
                    >
                        <option value="">Todos los roles</option>
                        <?php foreach ($roles as $rol): ?>
                            <option value="<?php echo htmlspecialchars($rol['nombre']); ?>">
                                <?php echo htmlspecialchars($rol['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
            </div>
            
            <!-- Contador de resultados -->
            <div class="mt-4 flex items-center justify-between">
                <div class="text-sm text-gray-600">
                    <span id="contador-resultados"><?php echo count($usuarios); ?></span> usuarios encontrados
                </div>
                <button 
                    id="btn-limpiar-filtros"
                    class="text-sm text-gray-600 hover:text-gray-800 transition-colors"
                    onclick="limpiarFiltros()"
                >
                    Limpiar filtros
                </button>
            </div>
        </div>
        <!-- Tabla de usuarios -->
        <div class="bg-white rounded-xl shadow-sm border">
            
            <!-- Header de la tabla -->
            <div class="px-6 py-4 border-b">
                <h2 class="text-lg font-semibold text-gray-800">Lista de Usuarios</h2>
            </div>

            <!-- Contenido de la tabla -->
            <div class="overflow-x-auto">
                <table class="w-full responsive-table">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Usuario</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">DNI/Legajo</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sector/Cargo</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rol</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (empty($usuarios)): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                    No hay usuarios registrados en el sistema
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($usuarios as $usuario): ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <!-- Información del usuario -->
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center mr-3">
                                                <span class="text-blue-600 font-medium text-sm">
                                                    <?php echo strtoupper(substr($usuario['nombre'], 0, 1) . substr($usuario['apellido'], 0, 1)); ?>
                                                </span>
                                            </div>
                                            <div>
                                                <div class="font-medium text-gray-900">
                                                    <?php echo htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellido']); ?>
                                                </div>
                                                <div class="text-sm text-gray-500">
                                                    <?php echo htmlspecialchars($usuario['email'] ?? 'Sin email'); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    
                                    <!-- DNI y Legajo -->
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900"><?php echo htmlspecialchars($usuario['dni']); ?></div>
                                        <div class="text-sm text-gray-500">Leg. <?php echo htmlspecialchars($usuario['legajo']); ?></div>
                                    </td>
                                    
                                    <!-- Sector y Cargo -->
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900"><?php echo htmlspecialchars($usuario['sector']); ?></div>
                                        <div class="text-sm text-gray-500"><?php echo htmlspecialchars($usuario['cargo']); ?></div>
                                    </td>
                                    
                                    <!-- Rol -->
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                            <?php echo $usuario['rol_nombre'] === 'ADMIN' ? 'bg-purple-100 text-purple-800' :
                                                   ($usuario['rol_nombre'] === 'RRHH' ? 'bg-green-100 text-green-800' :
                                                   'bg-blue-100 text-blue-800'); ?>">
                                            <?php echo htmlspecialchars($usuario['rol_nombre'] ?? 'Sin rol'); ?>
                                        </span>
                                    </td>
                                    
                                    <!-- Estado -->
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                            <?php echo $usuario['suspendido'] ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800'; ?>">
                                            <?php echo $usuario['suspendido'] ? 'Suspendido' : 'Activo'; ?>
                                        </span>
                                    </td>
                                    
                                    <!-- Acciones -->
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="flex justify-end space-x-2">
                                            <!-- Editar -->
                                            <button class="text-blue-600 hover:text-blue-900 transition-colors" title="Editar usuario">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                </svg>
                                            </button>
                                            
                                            <!-- Suspender/Activar -->
                                            <form method="POST" action="" class="inline">
                                                <input type="hidden" name="usuario_id" value="<?php echo $usuario['id']; ?>">
                                                <?php if ($usuario['suspendido']): ?>
                                                    <button type="submit" name="accion_usuario" value="activar" 
                                                            class="text-green-600 hover:text-green-900 transition-colors" title="Activar usuario">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                        </svg>
                                                    </button>
                                                <?php else: ?>
                                                    <button type="submit" name="accion_usuario" value="suspender" 
                                                            class="text-red-600 hover:text-red-900 transition-colors" title="Suspender usuario">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                        </svg>
                                                    </button>
                                                <?php endif; ?>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Footer de la tabla -->
            <div class="px-6 py-4 border-t bg-gray-50">
                <div class="flex items-center justify-between">
                    <div class="text-sm text-gray-600">
                        Mostrando <span class="font-medium"><?php echo count($usuarios); ?></span> usuarios
                    </div>
                    <div class="text-sm text-gray-600">
                        <!-- Aquí iría la paginación si hay muchos usuarios -->
                    </div>
                </div>
            </div>
            
        </div>

    </div>

    <!-- Scripts -->
    <script>
        // Confirmación para suspender usuario
        document.querySelectorAll('form button[value="suspender"]').forEach(button => {
            button.addEventListener('click', function(e) {
                if (!confirm('¿Estás seguro de que quieres suspender este usuario?')) {
                    e.preventDefault();
                }
            });
        });
    </script>

    <!-- Scripts avanzados para búsqueda y filtros -->
    <script>
        function filtrarUsuarios() {
            const busqueda = document.getElementById('busqueda').value.toLowerCase();
            const filtroEstado = document.getElementById('filtro_estado').value;
            const filtroRol = document.getElementById('filtro_rol').value;
            
            const filas = document.querySelectorAll('tbody tr');
            let usuariosVisibles = 0;
            
            filas.forEach(fila => {
                if (fila.cells.length < 6) return; // Saltar fila vacía
                
                const nombre = fila.cells[0].textContent.toLowerCase();
                const dniLegajo = fila.cells[1].textContent.toLowerCase();
                const rol = fila.cells[3].textContent.trim();
                const estado = fila.cells[4].textContent.trim().toLowerCase();
                
                // Aplicar filtros
                let coincideBusqueda = nombre.includes(busqueda) || dniLegajo.includes(busqueda);
                let coincideEstado = !filtroEstado || 
                    (filtroEstado === 'activo' && estado === 'activo') ||
                    (filtroEstado === 'suspendido' && estado === 'suspendido');
                let coincideRol = !filtroRol || rol === filtroRol;
                
                // Mostrar/ocultar fila
                if (coincideBusqueda && coincideEstado && coincideRol) {
                    fila.style.display = '';
                    usuariosVisibles++;
                } else {
                    fila.style.display = 'none';
                }
            });
            
            // Actualizar contador
            document.getElementById('contador-resultados').textContent = usuariosVisibles;
            
            // Mostrar mensaje si no hay resultados
            const mensajeNoResultados = document.getElementById('mensaje-no-resultados');
            if (usuariosVisibles === 0) {
                if (!mensajeNoResultados) {
                    const tbody = document.querySelector('tbody');
                    const tr = document.createElement('tr');
                    tr.id = 'mensaje-no-resultados';
                    tr.innerHTML = `
                        <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                            No se encontraron usuarios que coincidan con los filtros
                        </td>
                    `;
                    tbody.appendChild(tr);
                }
            } else if (mensajeNoResultados) {
                mensajeNoResultados.remove();
            }
        }
        
        function limpiarFiltros() {
            document.getElementById('busqueda').value = '';
            document.getElementById('filtro_estado').value = '';
            document.getElementById('filtro_rol').value = '';
            filtrarUsuarios();
        }
        
        // Búsqueda en tiempo real con debounce
        let timeoutBusqueda;
        document.getElementById('busqueda').addEventListener('input', function() {
            clearTimeout(timeoutBusqueda);
            timeoutBusqueda = setTimeout(filtrarUsuarios, 300);
        });
        
        // Cargar filtros desde URL si existen
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('busqueda')) {
                document.getElementById('busqueda').value = urlParams.get('busqueda');
            }
            if (urlParams.has('estado')) {
                document.getElementById('filtro_estado').value = urlParams.get('estado');
            }
            if (urlParams.has('rol')) {
                document.getElementById('filtro_rol').value = urlParams.get('rol');
            }
            
            // Aplicar filtros si hay alguno activo
            if (urlParams.has('busqueda') || urlParams.has('estado') || urlParams.has('rol')) {
                setTimeout(filtrarUsuarios, 100);
            }
        });
    </script>


</body>
</html>