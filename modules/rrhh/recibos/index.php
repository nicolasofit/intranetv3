<?php
/**
 * Gestión de Recibos - Módulo RRHH
 * 
 * Permite visualizar, descargar y gestionar conformidad de recibos
 * 
 * @author Nicolas Zucarelli
 * @version 1.0
 */

// Definir constante para permitir acceso
define('ACCESS_ALLOWED', true);

// Incluir sistemas necesarios
require_once '../../../includes/auth.php';
require_once '../../../includes/permissions.php';

// Verificar que el usuario esté logueado
$auth->requireLogin();

// Verificar permisos para ver recibos
if (!hasPermission('ver_recibos')) {
    header('Location: /intranet/dashboard.php');
    exit();
}

// Obtener datos del usuario actual
$currentUser = $auth->getCurrentUser();
$esRRHH = hasPermission('subir_recibos'); // Solo RRHH puede subir recibos

// Inicializar variables
$recibos = [];
$periodosDisponibles = [];
$mensajeExito = '';
$mensajeError = '';

// Determinar el legajo para filtrar (empleado ve solo sus recibos, RRHH ve todos)
$legajoFiltro = $esRRHH ? ($_GET['legajo'] ?? $currentUser['user_legajo']) : $currentUser['user_legajo'];

// Obtener parámetros de búsqueda
$periodoFiltro = $_GET['periodo'] ?? '';
$estadoFiltro = $_GET['estado'] ?? '';

try {
    $db = getDBConnection();
    
    // Construir consulta base
    $sql = "SELECT r.*, u.nombre, u.apellido, u.sector, u.cargo 
            FROM recibos r 
            LEFT JOIN usuarios u ON r.legajo_empleado = u.legajo 
            WHERE 1=1";
    
    $params = [];
    
    // Si no es RRHH, solo puede ver sus propios recibos
    if (!$esRRHH) {
        $sql .= " AND r.legajo_empleado = :legajo";
        $params[':legajo'] = $currentUser['user_legajo'];
    } elseif (!empty($legajoFiltro)) {
        $sql .= " AND r.legajo_empleado = :legajo";
        $params[':legajo'] = $legajoFiltro;
    }
    
    // Filtro por período
    if (!empty($periodoFiltro)) {
        $sql .= " AND r.periodo = :periodo";
        $params[':periodo'] = $periodoFiltro;
    }
    
    // Filtro por estado
    if (!empty($estadoFiltro)) {
        $sql .= " AND r.estado = :estado";
        $params[':estado'] = $estadoFiltro;
    }
    
    $sql .= " ORDER BY r.periodo DESC, r.created_at DESC";
    
    $stmt = $db->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $recibos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener períodos disponibles para el filtro
    $sqlPeriodos = "SELECT DISTINCT periodo FROM recibos ORDER BY periodo DESC";
    $stmtPeriodos = $db->prepare($sqlPeriodos);
    $stmtPeriodos->execute();
    $periodosDisponibles = $stmtPeriodos->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener lista de empleados para RRHH
    $empleados = [];
    if ($esRRHH) {
        $sqlEmpleados = "SELECT legajo, nombre, apellido FROM usuarios WHERE suspendido = 0 ORDER BY nombre, apellido";
        $stmtEmpleados = $db->prepare($sqlEmpleados);
        $stmtEmpleados->execute();
        $empleados = $stmtEmpleados->fetchAll(PDO::FETCH_ASSOC);
    }
    
} catch (PDOException $e) {
    error_log("Error obteniendo recibos: " . $e->getMessage());
    $mensajeError = "Error al cargar la lista de recibos";
}

// Procesar conformidad/reclamo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_recibo'])) {
    $reciboId = $_POST['recibo_id'];
    $accion = $_POST['accion_recibo'];
    $observaciones = trim($_POST['observaciones'] ?? '');
    
    try {
        if ($accion === 'conforme') {
            $sql = "UPDATE recibos SET estado = 'conforme', fecha_conformidad = NOW() WHERE id = :id";
        } elseif ($accion === 'reclamado') {
            if (empty($observaciones)) {
                $mensajeError = "Debe ingresar observaciones para el reclamo";
            } else {
                $sql = "UPDATE recibos SET estado = 'reclamado', observaciones = :observaciones WHERE id = :id";
            }
        }
        
        if (!isset($mensajeError)) {
            $stmt = $db->prepare($sql);
            $stmt->bindParam(':id', $reciboId, PDO::PARAM_INT);
            if ($accion === 'reclamado') {
                $stmt->bindParam(':observaciones', $observaciones, PDO::PARAM_STR);
            }
            
            if ($stmt->execute()) {
                $mensajeExito = "Recibo marcado como " . ($accion === 'conforme' ? 'conforme' : 'con reclamo');
                // Recargar página
                header('Location: index.php?' . http_build_query($_GET));
                exit();
            }
        }
        
    } catch (PDOException $e) {
        error_log("Error actualizando recibo: " . $e->getMessage());
        $mensajeError = "Error al actualizar el recibo";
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
    <title>Recibos de Sueldo - Intranet OFIT</title>
    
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
                    <span class="ml-4 text-lg text-gray-700 font-medium">Recibos</span>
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
                    <span class="ml-2 text-gray-700 font-medium">Recibos</span>
                </li>
            </ol>
        </nav>
    </div>

    <!-- Contenido principal -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Título y botones de acción -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between mb-8">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Recibos de Sueldo</h1>
                <p class="text-gray-600 mt-2">
                    <?php echo $esRRHH ? 'Gestión de recibos para todos los empleados' : 'Tus recibos de sueldo disponibles'; ?>
                </p>
            </div>
            <div class="mt-4 lg:mt-0 flex space-x-3">
                <?php if ($esRRHH): ?>
                    <a href="upload.php" class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg transition-colors focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                        <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                        </svg>
                        Subir Recibos
                    </a>
                <?php endif; ?>
                <button onclick="window.print()" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-medium py-2 px-4 rounded-lg transition-colors">
                    <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                    </svg>
                    Imprimir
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

        <!-- Filtros -->
        <div class="bg-white rounded-xl shadow-sm border p-6 mb-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-4">Filtros de Búsqueda</h2>
            
            <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                
                <!-- Filtro por empleado (solo RRHH) -->
                <?php if ($esRRHH && !empty($empleados)): ?>
                <div>
                    <label for="legajo" class="block text-sm font-medium text-gray-700 mb-2">
                        Empleado
                    </label>
                    <select 
                        id="legajo" 
                        name="legajo" 
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    >
                        <option value="">Todos los empleados</option>
                        <?php foreach ($empleados as $empleado): ?>
                            <option value="<?php echo htmlspecialchars($empleado['legajo']); ?>" 
                                <?php echo $legajoFiltro == $empleado['legajo'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($empleado['nombre'] . ' ' . $empleado['apellido']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                
                <!-- Filtro por período -->
                <div>
                    <label for="periodo" class="block text-sm font-medium text-gray-700 mb-2">
                        Período
                    </label>
                    <select 
                        id="periodo" 
                        name="periodo" 
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    >
                        <option value="">Todos los períodos</option>
                        <?php foreach ($periodosDisponibles as $periodo): ?>
                            <option value="<?php echo htmlspecialchars($periodo['periodo']); ?>" 
                                <?php echo $periodoFiltro == $periodo['periodo'] ? 'selected' : ''; ?>>
                                <?php echo date('m/Y', strtotime($periodo['periodo'])); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Filtro por estado -->
                <div>
                    <label for="estado" class="block text-sm font-medium text-gray-700 mb-2">
                        Estado
                    </label>
                    <select 
                        id="estado" 
                        name="estado" 
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    >
                        <option value="">Todos los estados</option>
                        <option value="pendiente" <?php echo $estadoFiltro == 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                        <option value="conforme" <?php echo $estadoFiltro == 'conforme' ? 'selected' : ''; ?>>Conforme</option>
                        <option value="reclamado" <?php echo $estadoFiltro == 'reclamado' ? 'selected' : ''; ?>>Reclamado</option>
                    </select>
                </div>
                
                <!-- Botones -->
                <div class="flex items-end space-x-2">
                    <button 
                        type="submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg transition-colors focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                    >
                        Aplicar Filtros
                    </button>
                    <a 
                        href="index.php" 
                        class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-medium py-2 px-4 rounded-lg transition-colors"
                    >
                        Limpiar
                    </a>
                </div>
                
            </form>
        </div>

        <!-- Tarjetas de estadísticas -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
            <div class="bg-white rounded-xl shadow-sm border p-6">
                <div class="text-2xl font-bold text-gray-900"><?php echo count($recibos); ?></div>
                <div class="text-sm text-gray-600">Total Recibos</div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border p-6">
                <div class="text-2xl font-bold text-green-600">
                    <?php echo count(array_filter($recibos, fn($r) => $r['estado'] === 'conforme')); ?>
                </div>
                <div class="text-sm text-gray-600">Conformes</div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border p-6">
                <div class="text-2xl font-bold text-yellow-600">
                    <?php echo count(array_filter($recibos, fn($r) => $r['estado'] === 'pendiente')); ?>
                </div>
                <div class="text-sm text-gray-600">Pendientes</div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border p-6">
                <div class="text-2xl font-bold text-red-600">
                    <?php echo count(array_filter($recibos, fn($r) => $r['estado'] === 'reclamado')); ?>
                </div>
                <div class="text-sm text-gray-600">Reclamados</div>
            </div>
        </div>

        <!-- Lista de recibos -->
        <div class="bg-white rounded-xl shadow-sm border">
            
            <!-- Header -->
            <div class="px-6 py-4 border-b">
                <h2 class="text-lg font-semibold text-gray-800">
                    <?php echo $esRRHH ? 'Lista de Recibos' : 'Tus Recibos de Sueldo'; ?>
                </h2>
                <p class="text-sm text-gray-600 mt-1">
                    <?php echo count($recibos); ?> recibo(s) encontrado(s)
                </p>
            </div>

            <!-- Contenido -->
            <div class="overflow-x-auto">
                <table class="w-full responsive-table">
                    <thead class="bg-gray-50">
                        <tr>
                            <?php if ($esRRHH): ?>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Empleado</th>
                            <?php endif; ?>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Período</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Archivo</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fecha Subida</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (empty($recibos)): ?>
                            <tr>
                                <td colspan="<?php echo $esRRHH ? '6' : '5'; ?>" class="px-6 py-8 text-center text-gray-500">
                                    No se encontraron recibos que coincidan con los filtros
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recibos as $recibo): ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    
                                    <!-- Información del empleado (solo RRHH) -->
                                    <?php if ($esRRHH): ?>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center mr-3">
                                                <span class="text-blue-600 font-medium text-xs">
                                                    <?php echo strtoupper(substr($recibo['nombre'] ?? '?', 0, 1) . substr($recibo['apellido'] ?? '?', 0, 1)); ?>
                                                </span>
                                            </div>
                                            <div>
                                                <div class="font-medium text-gray-900">
                                                    <?php echo htmlspecialchars($recibo['nombre'] . ' ' . $recibo['apellido']); ?>
                                                </div>
                                                <div class="text-sm text-gray-500">
                                                    Leg. <?php echo htmlspecialchars($recibo['legajo_empleado']); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <?php endif; ?>
                                    
                                    <!-- Período -->
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?php echo date('F Y', strtotime($recibo['periodo'])); ?>
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            <?php echo date('m/Y', strtotime($recibo['periodo'])); ?>
                                        </div>
                                    </td>
                                    
                                    <!-- Archivo -->
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900">
                                            <?php echo htmlspecialchars($recibo['archivo_nombre']); ?>
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            <?php echo round(filesize($recibo['archivo_ruta']) / 1024 / 1024, 2); ?> MB
                                        </div>
                                    </td>
                                    
                                    <!-- Estado -->
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                            <?php echo $recibo['estado'] === 'conforme' ? 'bg-green-100 text-green-800' :
                                                   ($recibo['estado'] === 'reclamado' ? 'bg-red-100 text-red-800' : 
                                                   'bg-yellow-100 text-yellow-800'); ?>">
                                            <?php echo ucfirst($recibo['estado']); ?>
                                        </span>
                                        <?php if ($recibo['estado'] === 'conforme' && $recibo['fecha_conformidad']): ?>
                                            <div class="text-xs text-gray-500 mt-1">
                                                <?php echo date('d/m/Y H:i', strtotime($recibo['fecha_conformidad'])); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <!-- Fecha Subida -->
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo date('d/m/Y', strtotime($recibo['fecha_subida'])); ?>
                                    </td>
                                    
                                    <!-- Acciones -->
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="flex justify-end space-x-2">
                                            
                                            <!-- Descargar -->
                                            <a href="<?php echo $recibo['archivo_ruta']; ?>" 
                                               download="<?php echo htmlspecialchars($recibo['archivo_nombre']); ?>"
                                               class="text-blue-600 hover:text-blue-900 transition-colors"
                                               title="Descargar recibo">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                                </svg>
                                            </a>
                                            
                                            <!-- Conformidad/Reclamo (solo para empleados y recibos pendientes) -->
                                            <?php if (!$esRRHH && $recibo['estado'] === 'pendiente'): ?>
                                                <!-- Modal para conformidad -->
                                                <button onclick="abrirModalConformidad(<?php echo $recibo['id']; ?>)" 
                                                        class="text-green-600 hover:text-green-900 transition-colors"
                                                        title="Marcar como conforme">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                    </svg>
                                                </button>
                                                
                                                <!-- Modal para reclamo -->
                                                <button onclick="abrirModalReclamo(<?php echo $recibo['id']; ?>)" 
                                                        class="text-red-600 hover:text-red-900 transition-colors"
                                                        title="Realizar reclamo">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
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

    <!-- Modales para conformidad y reclamos -->
    <?php if (!$esRRHH): ?>
    <!-- Modal Conformidad -->
    <div id="modalConformidad" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <h3 class="text-lg font-medium text-gray-900">Confirmar Conformidad</h3>
                <div class="mt-2 px-7 py-3">
                    <p class="text-sm text-gray-500">
                        ¿Está conforme con el recibo de sueldo? Esta acción no se puede deshacer.
                    </p>
                </div>
                <div class="flex justify-center space-x-3 mt-4">
                    <form method="POST" action="" class="inline">
                        <input type="hidden" id="reciboConformidadId" name="recibo_id">
                        <input type="hidden" name="accion_recibo" value="conforme">
                        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-medium py-2 px-4 rounded-lg transition-colors">
                            Sí, estoy conforme
                        </button>
                    </form>
                    <button onclick="cerrarModalConformidad()" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-medium py-2 px-4 rounded-lg transition-colors">
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Reclamo -->
    <div id="modalReclamo" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <h3 class="text-lg font-medium text-gray-900">Realizar Reclamo</h3>
                <div class="mt-2 px-7 py-3">
                    <form method="POST" action="" id="formReclamo">
                        <input type="hidden" id="reciboReclamoId" name="recibo_id">
                        <input type="hidden" name="accion_recibo" value="reclamado">
                        <textarea 
                            name="observaciones" 
                            required
                            rows="4"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            placeholder="Describa el motivo de su reclamo..."
                        ></textarea>
                        <p class="text-xs text-gray-500 mt-2 text-left">
                            Por favor, sea específico en su reclamo para poder ayudarle mejor.
                        </p>
                    </form>
                </div>
                <div class="flex justify-center space-x-3 mt-4">
                    <button type="submit" form="formReclamo" class="bg-red-600 hover:bg-red-700 text-white font-medium py-2 px-4 rounded-lg transition-colors">
                        Enviar Reclamo
                    </button>
                    <button onclick="cerrarModalReclamo()" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-medium py-2 px-4 rounded-lg transition-colors">
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Scripts -->
    <script>
        // Funciones para los modales
        function abrirModalConformidad(reciboId) {
            document.getElementById('reciboConformidadId').value = reciboId;
            document.getElementById('modalConformidad').classList.remove('hidden');
        }

        function cerrarModalConformidad() {
            document.getElementById('modalConformidad').classList.add('hidden');
        }

        function abrirModalReclamo(reciboId) {
            document.getElementById('reciboReclamoId').value = reciboId;
            document.getElementById('modalReclamo').classList.remove('hidden');
        }

        function cerrarModalReclamo() {
            document.getElementById('modalReclamo').classList.add('hidden');
        }

        // Cerrar modales al hacer click fuera
        window.onclick = function(event) {
            const modalConformidad = document.getElementById('modalConformidad');
            const modalReclamo = document.getElementById('modalReclamo');
            
            if (event.target === modalConformidad) {
                cerrarModalConformidad();
            }
            if (event.target === modalReclamo) {
                cerrarModalReclamo();
            }
        }
    </script>

</body>
</html>