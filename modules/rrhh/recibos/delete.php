<?php
/**
 * Eliminación de Recibos - Módulo RRHH
 * 
 * Permite eliminar recibos individuales o masivos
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

// Verificar permiso específico para eliminar recibos
if (!hasPermission('subir_recibos')) { // Mismo permiso que subir
    header('Location: /intranet/dashboard.php');
    exit();
}

// Obtener datos del usuario actual
$currentUser = $auth->getCurrentUser();

// Inicializar variables
$mensajeExito = '';
$mensajeError = '';

// Procesar eliminación individual
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_recibo'])) {
    $reciboId = $_POST['recibo_id'];
    
    try {
        $db = getDBConnection();
        
        // Obtener información del recibo para eliminar el archivo
        $sqlInfo = "SELECT archivo_ruta FROM recibos WHERE id = :id";
        $stmtInfo = $db->prepare($sqlInfo);
        $stmtInfo->bindParam(':id', $reciboId, PDO::PARAM_INT);
        $stmtInfo->execute();
        $recibo = $stmtInfo->fetch(PDO::FETCH_ASSOC);
        
        if ($recibo) {
            // Eliminar de la base de datos
            $sqlDelete = "DELETE FROM recibos WHERE id = :id";
            $stmtDelete = $db->prepare($sqlDelete);
            $stmtDelete->bindParam(':id', $reciboId, PDO::PARAM_INT);
            
            if ($stmtDelete->execute()) {
                // Eliminar archivo físico
                if (file_exists($recibo['archivo_ruta'])) {
                    unlink($recibo['archivo_ruta']);
                }
                $mensajeExito = "Recibo eliminado correctamente";
            } else {
                $mensajeError = "Error al eliminar el recibo de la base de datos";
            }
        } else {
            $mensajeError = "Recibo no encontrado";
        }
        
    } catch (PDOException $e) {
        error_log("Error eliminando recibo: " . $e->getMessage());
        $mensajeError = "Error al eliminar el recibo";
    }
}

// Procesar eliminación masiva
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_masivo'])) {
    $recibosIds = $_POST['recibos_ids'] ?? [];
    
    if (empty($recibosIds)) {
        $mensajeError = "No se seleccionaron recibos para eliminar";
    } else {
        try {
            $db = getDBConnection();
            $eliminados = 0;
            $errores = 0;
            
            foreach ($recibosIds as $reciboId) {
                // Obtener información del recibo
                $sqlInfo = "SELECT archivo_ruta FROM recibos WHERE id = :id";
                $stmtInfo = $db->prepare($sqlInfo);
                $stmtInfo->bindParam(':id', $reciboId, PDO::PARAM_INT);
                $stmtInfo->execute();
                $recibo = $stmtInfo->fetch(PDO::FETCH_ASSOC);
                
                if ($recibo) {
                    // Eliminar de la base de datos
                    $sqlDelete = "DELETE FROM recibos WHERE id = :id";
                    $stmtDelete = $db->prepare($sqlDelete);
                    $stmtDelete->bindParam(':id', $reciboId, PDO::PARAM_INT);
                    
                    if ($stmtDelete->execute()) {
                        // Eliminar archivo físico
                        if (file_exists($recibo['archivo_ruta'])) {
                            unlink($recibo['archivo_ruta']);
                        }
                        $eliminados++;
                    } else {
                        $errores++;
                    }
                } else {
                    $errores++;
                }
            }
            
            if ($eliminados > 0) {
                $mensajeExito = "Se eliminaron $eliminados recibo(s) correctamente";
                if ($errores > 0) {
                    $mensajeExito .= ", $errores recibo(s) no pudieron eliminarse";
                }
            } else {
                $mensajeError = "No se pudo eliminar ningún recibo";
            }
            
        } catch (PDOException $e) {
            error_log("Error en eliminación masiva: " . $e->getMessage());
            $mensajeError = "Error en el proceso de eliminación";
        }
    }
}

// Redirigir si no hay acción específica
if (!isset($_GET['id']) && !isset($_GET['masivo'])) {
    header('Location: index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eliminar Recibos - Intranet OFIT</title>
    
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
                    <span class="ml-4 text-lg text-gray-700 font-medium">Eliminar</span>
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
                    <span class="ml-2 text-gray-700 font-medium">Eliminar</span>
                </li>
            </ol>
        </nav>
    </div>

    <!-- Contenido principal -->
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Título -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">
                <?php echo isset($_GET['masivo']) ? 'Eliminación Masiva' : 'Eliminar Recibo'; ?>
            </h1>
            <p class="text-gray-600 mt-2 text-red-600 font-medium">
                ⚠️ Esta acción no se puede deshacer
            </p>
        </div>

        <!-- Mensajes -->
        <?php if (!empty($mensajeExito)): ?>
            <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6">
                <?php echo htmlspecialchars($mensajeExito); ?>
            </div>
            <div class="text-center">
                <a href="../" class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-6 rounded-lg transition-colors">
                    Volver a Recibos
                </a>
            </div>
        <?php elseif (!empty($mensajeError)): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
                <?php echo htmlspecialchars($mensajeError); ?>
            </div>
            <div class="text-center">
                <a href="../" class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-6 rounded-lg transition-colors">
                    Volver a Recibos
                </a>
            </div>
        <?php else: ?>
            <!-- Formulario de confirmación -->
            <div class="bg-white rounded-xl shadow-sm border p-6">
                
                <?php if (isset($_GET['masivo'])): ?>
                    <!-- Eliminación masiva -->
                    <div class="text-center">
                        <svg class="w-16 h-16 mx-auto text-red-500 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.35 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                        </svg>
                        
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">Confirmar Eliminación Masiva</h2>
                        <p class="text-gray-600 mb-6">
                            Está a punto de eliminar múltiples recibos de sueldo. Esta acción eliminará tanto los registros de la base de datos como los archivos PDF físicos.
                        </p>
                        
                        <form method="POST" action="">
                            <input type="hidden" name="recibos_ids" value='<?php echo json_encode($_GET['ids'] ?? []); ?>'>
                            
                            <div class="flex justify-center space-x-3">
                                <a href="../" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-medium py-2 px-6 rounded-lg transition-colors">
                                    Cancelar
                                </a>
                                <button 
                                    type="submit"
                                    name="eliminar_masivo"
                                    class="bg-red-600 hover:bg-red-700 text-white font-medium py-2 px-6 rounded-lg transition-colors focus:ring-2 focus:ring-red-500 focus:ring-offset-2"
                                >
                                    Eliminar Recibos Seleccionados
                                </button>
                            </div>
                        </form>
                    </div>
                    
                <?php else: ?>
                    <!-- Eliminación individual -->
                    <?php
                    try {
                        $db = getDBConnection();
                        $sql = "SELECT r.*, u.nombre, u.apellido FROM recibos r 
                                LEFT JOIN usuarios u ON r.legajo_empleado = u.legajo 
                                WHERE r.id = :id";
                        $stmt = $db->prepare($sql);
                        $stmt->bindParam(':id', $_GET['id'], PDO::PARAM_INT);
                        $stmt->execute();
                        $recibo = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if (!$recibo) {
                            echo '<div class="text-center text-red-600">Recibo no encontrado</div>';
                        } else {
                    ?>
                            <div class="text-center">
                                <svg class="w-16 h-16 mx-auto text-red-500 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.35 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                                </svg>
                                
                                <h2 class="text-xl font-semibold text-gray-800 mb-4">Confirmar Eliminación</h2>
                                
                                <!-- Información del recibo -->
                                <div class="bg-gray-50 rounded-lg p-4 mb-6 text-left">
                                    <div class="grid grid-cols-2 gap-4 text-sm">
                                        <div>
                                            <span class="font-medium">Empleado:</span>
                                            <p><?php echo htmlspecialchars($recibo['nombre'] . ' ' . $recibo['apellido']); ?></p>
                                        </div>
                                        <div>
                                            <span class="font-medium">Legajo:</span>
                                            <p><?php echo htmlspecialchars($recibo['legajo_empleado']); ?></p>
                                        </div>
                                        <div>
                                            <span class="font-medium">Período:</span>
                                            <p><?php echo date('F Y', strtotime($recibo['periodo'])); ?></p>
                                        </div>
                                        <div>
                                            <span class="font-medium">Archivo:</span>
                                            <p><?php echo htmlspecialchars($recibo['archivo_nombre']); ?></p>
                                        </div>
                                        <div>
                                            <span class="font-medium">Estado:</span>
                                            <p class="capitalize"><?php echo htmlspecialchars($recibo['estado']); ?></p>
                                        </div>
                                    </div>
                                </div>
                                
                                <p class="text-gray-600 mb-6">
                                    Está a punto de eliminar este recibo de sueldo. Esta acción eliminará tanto el registro de la base de datos como el archivo PDF físico.
                                </p>
                                
                                <form method="POST" action="">
                                    <input type="hidden" name="recibo_id" value="<?php echo $recibo['id']; ?>">
                                    
                                    <div class="flex justify-center space-x-3">
                                        <a href="../" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-medium py-2 px-6 rounded-lg transition-colors">
                                            Cancelar
                                        </a>
                                        <button 
                                            type="submit"
                                            name="eliminar_recibo"
                                            class="bg-red-600 hover:bg-red-700 text-white font-medium py-2 px-6 rounded-lg transition-colors focus:ring-2 focus:ring-red-500 focus:ring-offset-2"
                                        >
                                            Eliminar Recibo
                                        </button>
                                    </div>
                                </form>
                            </div>
                    <?php 
                        }
                    } catch (PDOException $e) {
                        echo '<div class="text-center text-red-600">Error al cargar información del recibo</div>';
                    }
                    ?>
                <?php endif; ?>
                
            </div>
        <?php endif; ?>

    </div>

</body>
</html>