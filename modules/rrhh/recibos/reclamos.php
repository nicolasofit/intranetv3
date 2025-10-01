<?php
/**
 * Gestión de Reclamos - Módulo RRHH
 * 
 * Permite gestionar los reclamos de recibos de sueldo
 * 
 * @author Nicolas Zucarelli
 * @version 1.0
 */

// Definir constante para permitir acceso
define('ACCESS_ALLOWED', true);

// Incluir sistemas necesarios
require_once '../../../includes/auth.php';
require_once '../../../includes/permissions.php';

// Verificar que el usuario esté logueado y tenga permisos de RRHH
$auth->requireLogin();

// Verificar permiso específico para gestionar reclamos
if (!hasPermission('subir_recibos')) {
    header('Location: /intranet/dashboard.php');
    exit();
}

// Obtener datos del usuario actual
$currentUser = $auth->getCurrentUser();

// Inicializar variables
$mensajeExito = '';
$mensajeError = '';
$reclamos = [];

try {
    $db = getDBConnection();
    
    // Obtener reclamos pendientes
    $sql = "SELECT r.*, u.nombre, u.apellido, u.email, u.sector,
                   gestor.nombre as gestor_nombre, gestor.apellido as gestor_apellido
            FROM recibos r 
            LEFT JOIN usuarios u ON r.legajo_empleado = u.legajo 
            LEFT JOIN usuarios gestor ON r.gestionado_por = gestor.id
            WHERE r.estado = 'reclamado' 
            ORDER BY r.reclamo_fecha DESC, r.periodo DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $reclamos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Error obteniendo reclamos: " . $e->getMessage());
    $mensajeError = "Error al cargar la lista de reclamos";
}

// Procesar gestión de reclamo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['gestionar_reclamo'])) {
    $reciboId = $_POST['recibo_id'];
    $accion = $_POST['accion_reclamo'];
    $observaciones = trim($_POST['observaciones'] ?? '');
    
    try {
        $db = getDBConnection();
        
        if ($accion === 'en_proceso') {
            $sql = "UPDATE recibos SET reclamo_estado = 'en_proceso', gestionado_por = :gestor_id WHERE id = :id";
        } elseif ($accion === 'resuelto') {
            if (empty($observaciones)) {
                $mensajeError = "Debe ingresar observaciones de resolución";
            } else {
                $sql = "UPDATE recibos SET reclamo_estado = 'resuelto', resolucion_observaciones = :observaciones, resolucion_fecha = NOW(), gestionado_por = :gestor_id WHERE id = :id";
            }
        }
        
        if (!isset($mensajeError)) {
            $stmt = $db->prepare($sql);
            $stmt->bindParam(':id', $reciboId, PDO::PARAM_INT);
            $stmt->bindParam(':gestor_id', $currentUser['id'], PDO::PARAM_INT);
            if ($accion === 'resuelto') {
                $stmt->bindParam(':observaciones', $observaciones, PDO::PARAM_STR);
            }
            
            if ($stmt->execute()) {
                $mensajeExito = "Reclamo actualizado correctamente";
                // Recargar página
                header('Location: reclamos.php?mensaje=' . urlencode($mensajeExito));
                exit();
            }
        }
        
    } catch (PDOException $e) {
        error_log("Error gestionando reclamo: " . $e->getMessage());
        $mensajeError = "Error al gestionar el reclamo";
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
    <title>Gestión de Reclamos - Intranet OFIT</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Estilos personalizados -->
    <link rel="stylesheet" href="../../../css/styles.css">
</head>
<body class="bg-gray-100 min-h-screen">
    
    <!-- Header/Navbar -->
    <header class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                
                <!-- Logo y breadcrumb -->
                <div class="flex items-center">
                    <a href="../../../dashboard.php" class="flex items-center hover:opacity-80 transition-opacity">
                        <div class="w-10 h-10 bg-blue-600 rounded-lg flex items-center justify-center">
                            <span class="text-white font-bold text-sm">OF</span>
                        </div>
                        <span class="ml-3 text-xl font-semibold text-gray-800">Intranet OFIT</span>
                    </a>
                    <span class="ml-4 text-gray-400">/</span>
                    <a href="../../" class="ml-4 text-lg text-gray-600 hover:text-blue-600">RRHH</a>
                    <span class="ml-4 text-gray-400">/</span>
                    <a href="../" class="ml-4 text-lg text-gray-600 hover:text-blue-600">Recibos</a>
                    <span class="ml-4 text-gray-400">/</span>
                    <span class="ml-4 text-lg text-gray-700 font-medium">Reclamos</span>
                </div>
            </div>
        </div>
    </header>

    <!-- Breadcrumb -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
        <nav class="flex" aria-label="Breadcrumb">
            <ol class="flex items-center space-x-2 text-sm">
                <li>
                    <a href="../../../dashboard.php" class="text-gray-500 hover:text-gray-700 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                        </svg>
                    </a>
                </li>
                <li class="flex items-center">
                    <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                    <a href="../../../dashboard.php" class="ml-2 text-gray-500 hover:text-gray-700 transition-colors">Dashboard</a>
                </li>
                <li class="flex items-center">
                    <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                    <a href="../../" class="ml-2 text-gray-500 hover:text-gray-700 transition-colors">RRHH</a>
                </li>
                <li class="flex items-center">
                    <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                    <a href="../" class="ml-2 text-gray-500 hover:text-gray-700 transition-colors">Recibos</a>
                </li>
                <li class="flex items-center">
                    <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                    <span class="ml-2 text-gray-700 font-medium">Reclamos</span>
                </li>
            </ol>
        </nav>
    </div>

    <!-- Contenido principal -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Título -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Gestión de Reclamos</h1>
            <p class="text-gray-600 mt-2">
                Gestione los reclamos de recibos de sueldo de los empleados
            </p>
        </div>

        <!-- Mensajes -->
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
                <div class="text-2xl font-bold text-gray-900"><?php echo count($reclamos); ?></div>
                <div class="text-sm text-gray-600">Total Reclamos</div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border p-6">
                <div class="text-2xl font-bold text-yellow-600">
                    <?php echo count(array_filter($reclamos, fn($r) => $r['reclamo_estado'] === 'pendiente')); ?>
                </div>
                <div class="text-sm text-gray-600">Pendientes</div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border p-6">
                <div class="text-2xl font-bold text-blue-600">
                    <?php echo count(array_filter($reclamos, fn($r) => $r['reclamo_estado'] === 'en_proceso')); ?>
                </div>
                <div class="text-sm text-gray-600">En Proceso</div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border p-6">
                <div class="text-2xl font-bold text-green-600">
                    <?php echo count(array_filter($reclamos, fn($r) => $r['reclamo_estado'] === 'resuelto')); ?>
                </div>
                <div class="text-sm text-gray-600">Resueltos</div>
            </div>
        </div>

        <!-- Lista de reclamos -->
        <div class="bg-white rounded-xl shadow-sm border">
            
            <!-- Header -->
            <div class="px-6 py-4 border-b">
                <h2 class="text-lg font-semibold text-gray-800">Reclamos de Recibos</h2>
                <p class="text-sm text-gray-600 mt-1">
                    <?php echo count($reclamos); ?> reclamo(s) encontrado(s)
                </p>
            </div>

            <!-- Contenido -->
            <div class="overflow-x-auto">
                <table class="w-full responsive-table">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Empleado</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Período</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reclamo</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Gestor</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (empty($reclamos)): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                    No hay reclamos pendientes
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($reclamos as $reclamo): ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    
                                    <!-- Empleado -->
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center mr-3">
                                                <span class="text-blue-600 font-medium text-xs">
                                                    <?php echo strtoupper(substr($reclamo['nombre'] ?? '?', 0, 1) . substr($reclamo['apellido'] ?? '?', 0, 1)); ?>
                                                </span>
                                            </div>
                                            <div>
                                                <div class="font-medium text-gray-900">
                                                    <?php echo htmlspecialchars($reclamo['nombre'] . ' ' . $reclamo['apellido']); ?>
                                                </div>
                                                <div class="text-sm text-gray-500">
                                                    Leg. <?php echo htmlspecialchars($reclamo['legajo_empleado']); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    
                                    <!-- Período -->
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?php echo date('F Y', strtotime($reclamo['periodo'])); ?>
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            <?php echo date('m/Y', strtotime($reclamo['periodo'])); ?>
                                        </div>
                                    </td>
                                    
                                    <!-- Reclamo -->
                                    <td class="px-6 py-4">
                                        <div class="text-sm text-gray-900 max-w-xs">
                                            <?php echo htmlspecialchars($reclamo['observaciones']); ?>
                                        </div>
                                        <div class="text-xs text-gray-500 mt-1">
                                            <?php echo date('d/m/Y H:i', strtotime($reclamo['reclamo_fecha'])); ?>
                                        </div>
                                    </td>
                                    
                                    <!-- Estado -->
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                            <?php echo $reclamo['reclamo_estado'] === 'resuelto' ? 'bg-green-100 text-green-800' :
                                                   ($reclamo['reclamo_estado'] === 'en_proceso' ? 'bg-blue-100 text-blue-800' : 
                                                   'bg-yellow-100 text-yellow-800'); ?>">
                                            <?php 
                                            $estados = [
                                                'pendiente' => 'Pendiente',
                                                'en_proceso' => 'En Proceso',
                                                'resuelto' => 'Resuelto'
                                            ];
                                            echo $estados[$reclamo['reclamo_estado']];
                                            ?>
                                        </span>
                                        <?php if ($reclamo['reclamo_estado'] === 'resuelto' && $reclamo['resolucion_fecha']): ?>
                                            <div class="text-xs text-gray-500 mt-1">
                                                Resuelto: <?php echo date('d/m/Y', strtotime($reclamo['resolucion_fecha'])); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <!-- Gestor -->
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if ($reclamo['gestor_nombre']): ?>
                                            <div class="text-sm text-gray-900">
                                                <?php echo htmlspecialchars($reclamo['gestor_nombre'] . ' ' . $reclamo['gestor_apellido']); ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-sm text-gray-500">Sin asignar</span>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <!-- Acciones -->
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="flex justify-end space-x-2">
                                            
                                            <!-- Ver detalles -->
                                            <button onclick="verDetalles(<?php echo $reclamo['id']; ?>)" 
                                                    class="text-blue-600 hover:text-blue-900 transition-colors"
                                                    title="Ver detalles">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                </svg>
                                            </button>
                                            
                                            <!-- Gestionar -->
                                            <?php if ($reclamo['reclamo_estado'] !== 'resuelto'): ?>
                                                <button onclick="gestionarReclamo(<?php echo $reclamo['id']; ?>, '<?php echo $reclamo['reclamo_estado']; ?>')" 
                                                        class="text-green-600 hover:text-green-900 transition-colors"
                                                        title="Gestionar reclamo">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                    </svg>
                                                </button>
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

    </div>

    <!-- Modal Detalles -->
    <div id="modalDetalles" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Detalles del Reclamo</h3>
                <div id="detalles-contenido" class="space-y-4 max-h-96 overflow-y-auto">
                    <!-- Contenido cargado por JavaScript -->
                </div>
                <div class="flex justify-end mt-6">
                    <button onclick="cerrarModalDetalles()" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-medium py-2 px-6 rounded-lg transition-colors">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Gestionar -->
    <div id="modalGestionar" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Gestionar Reclamo</h3>
                <form method="POST" action="" id="formGestionar">
                    <input type="hidden" id="reciboGestionId" name="recibo_id">
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Acción</label>
                            <select id="accion_reclamo" name="accion_reclamo" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="en_proceso">Marcar como En Proceso</option>
                                <option value="resuelto">Marcar como Resuelto</option>
                            </select>
                        </div>
                        
                        <div id="campo-observaciones" class="hidden">
                            <label for="observaciones" class="block text-sm font-medium text-gray-700 mb-2">
                                Observaciones de Resolución *
                            </label>
                            <textarea 
                                id="observaciones" 
                                name="observaciones" 
                                rows="4"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                placeholder="Describa la resolución del reclamo..."
                            ></textarea>
                        </div>
                    </div>
                    
                    <div class="flex justify-end space-x-3 mt-6">
                        <button type="button" onclick="cerrarModalGestionar()" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-medium py-2 px-6 rounded-lg transition-colors">
                            Cancelar
                        </button>
                        <button type="submit" name="gestionar_reclamo" class="bg-green-600 hover:bg-green-700 text-white font-medium py-2 px-6 rounded-lg transition-colors">
                            Aplicar Cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        // Modal Detalles
        function verDetalles(reciboId) {
            // Cargar detalles via AJAX
            fetch(`get_detalles.php?id=${reciboId}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('detalles-contenido').innerHTML = html;
                    document.getElementById('modalDetalles').classList.remove('hidden');
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('detalles-contenido').innerHTML = '<p class="text-red-600">Error al cargar los detalles</p>';
                    document.getElementById('modalDetalles').classList.remove('hidden');
                });
        }

        function cerrarModalDetalles() {
            document.getElementById('modalDetalles').classList.add('hidden');
        }

        // Modal Gestionar
        function gestionarReclamo(reciboId, estadoActual) {
            document.getElementById('reciboGestionId').value = reciboId;
            
            // Si ya está en proceso, preseleccionar "resuelto"
            if (estadoActual === 'en_proceso') {
                document.getElementById('accion_reclamo').value = 'resuelto';
                document.getElementById('campo-observaciones').classList.remove('hidden');
            }
            
            document.getElementById('modalGestionar').classList.remove('hidden');
        }

        function cerrarModalGestionar() {
            document.getElementById('modalGestionar').classList.add('hidden');
            document.getElementById('campo-observaciones').classList.add('hidden');
        }

        // Mostrar/ocultar campo observaciones
        document.getElementById('accion_reclamo').addEventListener('change', function() {
            if (this.value === 'resuelto') {
                document.getElementById('campo-observaciones').classList.remove('hidden');
            } else {
                document.getElementById('campo-observaciones').classList.add('hidden');
            }
        });

        // Cerrar modales al hacer click fuera
        window.onclick = function(event) {
            const modalDetalles = document.getElementById('modalDetalles');
            const modalGestionar = document.getElementById('modalGestionar');
            
            if (event.target === modalDetalles) {
                cerrarModalDetalles();
            }
            if (event.target === modalGestionar) {
                cerrarModalGestionar();
            }
        }
    </script>

</body>
</html>