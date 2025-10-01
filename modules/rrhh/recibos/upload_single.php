<?php
/**
 * Subida Individual de Recibos - Módulo RRHH
 * 
 * Permite subir un recibo específico para un empleado seleccionado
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

// Verificar permiso específico para subir recibos
if (!hasPermission('subir_recibos')) {
    header('Location: /intranet/dashboard.php');
    exit();
}

// Obtener datos del usuario actual
$currentUser = $auth->getCurrentUser();

// Configuración de uploads
$uploadDir = '../../../assets/uploads/recibos/';
$allowedTypes = ['application/pdf'];
$maxFileSize = 10 * 1024 * 1024; // 10MB

// Crear directorio si no existe
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Inicializar variables
$mensajeExito = '';
$mensajeError = '';
$empleados = [];

try {
    $db = getDBConnection();
    
    // Obtener lista de empleados activos
    $sqlEmpleados = "SELECT id, legajo, nombre, apellido, sector FROM usuarios WHERE suspendido = 0 ORDER BY nombre, apellido";
    $stmtEmpleados = $db->prepare($sqlEmpleados);
    $stmtEmpleados->execute();
    $empleados = $stmtEmpleados->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Error obteniendo empleados: " . $e->getMessage());
    $mensajeError = "Error al cargar la lista de empleados";
}

// Procesar subida individual
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['subir_individual'])) {
    $empleadoId = $_POST['empleado_id'];
    $periodo = $_POST['periodo'];
    
    try {
        // Obtener datos del empleado
        $sqlEmpleado = "SELECT legajo, nombre, apellido FROM usuarios WHERE id = :id AND suspendido = 0";
        $stmtEmpleado = $db->prepare($sqlEmpleado);
        $stmtEmpleado->bindParam(':id', $empleadoId, PDO::PARAM_INT);
        $stmtEmpleado->execute();
        $empleado = $stmtEmpleado->fetch(PDO::FETCH_ASSOC);
        
        if (!$empleado) {
            $mensajeError = "Empleado no encontrado o suspendido";
        } elseif (empty($_FILES['recibo']['name'])) {
            $mensajeError = "Debe seleccionar un archivo PDF";
        } else {
            $archivo = $_FILES['recibo'];
            
            // Validaciones del archivo
            if ($archivo['error'] !== UPLOAD_ERR_OK) {
                $mensajeError = "Error en la subida del archivo";
            } elseif (!in_array(mime_content_type($archivo['tmp_name']), $allowedTypes)) {
                $mensajeError = "Solo se permiten archivos PDF";
            } elseif ($archivo['size'] > $maxFileSize) {
                $mensajeError = "El archivo es demasiado grande. Máximo 10MB.";
            } else {
                // Verificar si ya existe un recibo para este período y legajo
                $sqlExistente = "SELECT id FROM recibos WHERE legajo_empleado = :legajo AND periodo = :periodo";
                $stmtExistente = $db->prepare($sqlExistente);
                $stmtExistente->bindParam(':legajo', $empleado['legajo'], PDO::PARAM_STR);
                $stmtExistente->bindParam(':periodo', $periodo, PDO::PARAM_STR);
                $stmtExistente->execute();
                
                if ($stmtExistente->fetch()) {
                    $mensajeError = "Ya existe un recibo para " . $empleado['nombre'] . " " . $empleado['apellido'] . " en el período " . date('m/Y', strtotime($periodo));
                } else {
                    // Generar nombre único para el archivo
                    $nuevoNombre = $empleado['legajo'] . '_' . date('Ym', strtotime($periodo)) . '_' . uniqid() . '.pdf';
                    $rutaDestino = $uploadDir . $nuevoNombre;
                    
                    // Mover archivo
                    if (move_uploaded_file($archivo['tmp_name'], $rutaDestino)) {
                        // Insertar en la base de datos
                        $sqlInsert = "INSERT INTO recibos (legajo_empleado, periodo, archivo_nombre, archivo_ruta, subido_por, estado) 
                                      VALUES (:legajo, :periodo, :archivo_nombre, :archivo_ruta, :subido_por, 'pendiente')";
                        $stmtInsert = $db->prepare($sqlInsert);
                        $stmtInsert->bindParam(':legajo', $empleado['legajo'], PDO::PARAM_STR);
                        $stmtInsert->bindParam(':periodo', $periodo, PDO::PARAM_STR);
                        $stmtInsert->bindParam(':archivo_nombre', $archivo['name'], PDO::PARAM_STR);
                        $stmtInsert->bindParam(':archivo_ruta', $rutaDestino, PDO::PARAM_STR);
                        $stmtInsert->bindParam(':subido_por', $currentUser['id'], PDO::PARAM_INT);
                        
                        if ($stmtInsert->execute()) {
                            $mensajeExito = "Recibo subido correctamente para " . $empleado['nombre'] . " " . $empleado['apellido'] . " (Período: " . date('m/Y', strtotime($periodo)) . ")";
                        } else {
                            unlink($rutaDestino);
                            $mensajeError = "Error al guardar en la base de datos";
                        }
                    } else {
                        $mensajeError = "Error al mover el archivo al servidor";
                    }
                }
            }
        }
        
    } catch (PDOException $e) {
        error_log("Error en subida individual: " . $e->getMessage());
        $mensajeError = "Error en el proceso de subida: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subir Recibo Individual - Intranet OFIT</title>
    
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
                    <span class="ml-4 text-lg text-gray-700 font-medium">Subir Individual</span>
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
                    <a href="../" class="ml-2 text-gray-500 hover:text-gray-700 transition-colors">Recibos</a>
                </li>
                <li class="flex items-center">
                    <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                    <span class="ml-2 text-gray-700 font-medium">Subir Individual</span>
                </li>
            </ol>
        </nav>
    </div>

    <!-- Contenido principal -->
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Título -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Subir Recibo Individual</h1>
            <p class="text-gray-600 mt-2">
                Suba un recibo específico para un empleado seleccionado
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

        <!-- Formulario -->
        <div class="bg-white rounded-xl shadow-sm border p-6">
            <form method="POST" action="" enctype="multipart/form-data" class="space-y-6">
                
                <!-- Selección de empleado -->
                <div>
                    <label for="empleado_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Empleado *
                    </label>
                    <select 
                        id="empleado_id" 
                        name="empleado_id" 
                        required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    >
                        <option value="">Seleccione un empleado</option>
                        <?php foreach ($empleados as $emp): ?>
                            <option value="<?php echo $emp['id']; ?>">
                                <?php echo htmlspecialchars($emp['nombre'] . ' ' . $emp['apellido'] . ' - Leg. ' . $emp['legajo'] . ' - ' . $emp['sector']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Período -->
                <div>
                    <label for="periodo" class="block text-sm font-medium text-gray-700 mb-2">
                        Período del Recibo *
                    </label>
                    <input 
                        type="month" 
                        id="periodo" 
                        name="periodo" 
                        required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        value="<?php echo date('Y-m'); ?>"
                    >
                </div>
                
                <!-- Archivo -->
                <div>
                    <label for="recibo" class="block text-sm font-medium text-gray-700 mb-2">
                        Archivo PDF *
                    </label>
                    <input 
                        type="file" 
                        id="recibo" 
                        name="recibo" 
                        required
                        accept=".pdf,application/pdf"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    >
                    <p class="text-xs text-gray-500 mt-1">Solo archivos PDF, máximo 10MB</p>
                </div>
                
                <!-- Botones -->
                <div class="flex justify-end space-x-3 pt-4 border-t">
                    <a href="../" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-medium py-2 px-6 rounded-lg transition-colors">
                        Cancelar
                    </a>
                    <button 
                        type="submit"
                        name="subir_individual"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-6 rounded-lg transition-colors focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                    >
                        Subir Recibo
                    </button>
                </div>
                
            </form>
        </div>

    </div>

</body>
</html>