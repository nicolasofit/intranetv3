<?php
/**
 * Subida Masiva de Recibos - Módulo RRHH
 * 
 * Permite subir recibos de sueldo en lote con asignación automática por legajo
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
$resultados = [];

// Procesar subida de archivos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['recibos'])) {
    try {
        $db = getDBConnection();
        
        // Verificar que se hayan subido archivos
        if (empty($_FILES['recibos']['name'][0])) {
            $mensajeError = "No se seleccionaron archivos";
        } else {
            $archivosSubidos = 0;
            $archivosConError = 0;
            
            // Procesar cada archivo
            foreach ($_FILES['recibos']['name'] as $key => $nombreArchivo) {
                $archivoTmp = $_FILES['recibos']['tmp_name'][$key];
                $archivoSize = $_FILES['recibos']['size'][$key];
                $archivoError = $_FILES['recibos']['error'][$key];
                
                // Saltar si hay error en el archivo
                if ($archivoError !== UPLOAD_ERR_OK) {
                    $resultados[] = [
                        'archivo' => $nombreArchivo,
                        'estado' => 'error',
                        'mensaje' => 'Error en la subida del archivo'
                    ];
                    $archivosConError++;
                    continue;
                }
                
                // Validar tipo de archivo
                $fileType = mime_content_type($archivoTmp);
                if (!in_array($fileType, $allowedTypes)) {
                    $resultados[] = [
                        'archivo' => $nombreArchivo,
                        'estado' => 'error',
                        'mensaje' => 'Tipo de archivo no permitido. Solo se aceptan PDF.'
                    ];
                    $archivosConError++;
                    continue;
                }
                
                // Validar tamaño
                if ($archivoSize > $maxFileSize) {
                    $resultados[] = [
                        'archivo' => $nombreArchivo,
                        'estado' => 'error',
                        'mensaje' => 'Archivo demasiado grande. Máximo 10MB.'
                    ];
                    $archivosConError++;
                    continue;
                }
                
                // Extraer información del nombre del archivo
                // Formato esperado: LEGAJO_YYYYMM.pdf o similar
                $infoArchivo = pathinfo($nombreArchivo);
                $nombreSinExtension = $infoArchivo['filename'];
                
                // Intentar extraer legajo y período del nombre del archivo
                $legajo = extraerLegajo($nombreSinExtension);
                $periodo = extraerPeriodo($nombreSinExtension);
                
                if (!$legajo) {
                    $resultados[] = [
                        'archivo' => $nombreArchivo,
                        'estado' => 'error',
                        'mensaje' => 'No se pudo identificar el legajo en el nombre del archivo'
                    ];
                    $archivosConError++;
                    continue;
                }
                
                if (!$periodo) {
                    $resultados[] = [
                        'archivo' => $nombreArchivo,
                        'estado' => 'error',
                        'mensaje' => 'No se pudo identificar el período en el nombre del archivo'
                    ];
                    $archivosConError++;
                    continue;
                }
                
                // Verificar que el legajo exista en la base de datos
                $sqlVerificar = "SELECT id, nombre, apellido FROM usuarios WHERE legajo = :legajo AND suspendido = 0";
                $stmtVerificar = $db->prepare($sqlVerificar);
                $stmtVerificar->bindParam(':legajo', $legajo, PDO::PARAM_STR);
                $stmtVerificar->execute();
                $empleado = $stmtVerificar->fetch(PDO::FETCH_ASSOC);
                
                if (!$empleado) {
                    $resultados[] = [
                        'archivo' => $nombreArchivo,
                        'estado' => 'error',
                        'mensaje' => "Legajo $legajo no encontrado o empleado suspendido"
                    ];
                    $archivosConError++;
                    continue;
                }
                
                // Verificar si ya existe un recibo para este período y legajo
                $sqlExistente = "SELECT id FROM recibos WHERE legajo_empleado = :legajo AND periodo = :periodo";
                $stmtExistente = $db->prepare($sqlExistente);
                $stmtExistente->bindParam(':legajo', $legajo, PDO::PARAM_STR);
                $stmtExistente->bindParam(':periodo', $periodo, PDO::PARAM_STR);
                $stmtExistente->execute();
                
                if ($stmtExistente->fetch()) {
                    $resultados[] = [
                        'archivo' => $nombreArchivo,
                        'estado' => 'error',
                        'mensaje' => "Ya existe un recibo para $legajo en el período " . date('m/Y', strtotime($periodo))
                    ];
                    $archivosConError++;
                    continue;
                }
                
                // Generar nombre único para el archivo
                $nuevoNombre = $legajo . '_' . date('Ym', strtotime($periodo)) . '_' . uniqid() . '.pdf';
                $rutaDestino = $uploadDir . $nuevoNombre;
                
                // Mover archivo
                if (move_uploaded_file($archivoTmp, $rutaDestino)) {
                    // Insertar en la base de datos
                    $sqlInsert = "INSERT INTO recibos (legajo_empleado, periodo, archivo_nombre, archivo_ruta, subido_por, estado) 
                                  VALUES (:legajo, :periodo, :archivo_nombre, :archivo_ruta, :subido_por, 'pendiente')";
                    $stmtInsert = $db->prepare($sqlInsert);
                    $stmtInsert->bindParam(':legajo', $legajo, PDO::PARAM_STR);
                    $stmtInsert->bindParam(':periodo', $periodo, PDO::PARAM_STR);
                    $stmtInsert->bindParam(':archivo_nombre', $nombreArchivo, PDO::PARAM_STR);
                    $stmtInsert->bindParam(':archivo_ruta', $rutaDestino, PDO::PARAM_STR);
                    $stmtInsert->bindParam(':subido_por', $currentUser['id'], PDO::PARAM_INT);
                    
                    if ($stmtInsert->execute()) {
                        $resultados[] = [
                            'archivo' => $nombreArchivo,
                            'estado' => 'success',
                            'mensaje' => "Recibo subido para " . $empleado['nombre'] . " " . $empleado['apellido'] . " (Leg. $legajo) - " . date('m/Y', strtotime($periodo))
                        ];
                        $archivosSubidos++;
                    } else {
                        // Si falla la BD, eliminar el archivo
                        unlink($rutaDestino);
                        $resultados[] = [
                            'archivo' => $nombreArchivo,
                            'estado' => 'error',
                            'mensaje' => 'Error al guardar en la base de datos'
                        ];
                        $archivosConError++;
                    }
                } else {
                    $resultados[] = [
                        'archivo' => $nombreArchivo,
                        'estado' => 'error',
                        'mensaje' => 'Error al mover el archivo al servidor'
                    ];
                    $archivosConError++;
                }
            }
            
            // Resumen final
            if ($archivosSubidos > 0) {
                $mensajeExito = "Subida completada: $archivosSubidos archivo(s) subido(s) correctamente";
                if ($archivosConError > 0) {
                    $mensajeExito .= ", $archivosConError archivo(s) con error";
                }
            } else {
                $mensajeError = "No se pudo subir ningún archivo. Revise los errores.";
            }
        }
        
    } catch (PDOException $e) {
        error_log("Error en subida de recibos: " . $e->getMessage());
        $mensajeError = "Error en el proceso de subida: " . $e->getMessage();
    }
}

// Función para extraer legajo del nombre del archivo
function extraerLegajo($nombreArchivo) {
    // Patrones comunes para extraer legajo
    $patrones = [
        '/^(\d+)_/',           // 123456_202401.pdf
        '/legajo?[_-]?(\d+)/i', // legajo123456.pdf, legajo_123456.pdf
        '/^leg?[_-]?(\d+)/i',   // leg123456.pdf, leg_123456.pdf
        '/^(\d{4,})/',         // 123456202401.pdf
    ];
    
    foreach ($patrones as $patron) {
        if (preg_match($patron, $nombreArchivo, $matches)) {
            return $matches[1];
        }
    }
    
    // Si no coincide con patrones, intentar extraer números consecutivos
    if (preg_match('/(\d{4,})/', $nombreArchivo, $matches)) {
        return $matches[1];
    }
    
    return null;
}

// Función para extraer período del nombre del archivo
function extraerPeriodo($nombreArchivo) {
    // Buscar patrones de fecha YYYYMM, YYYY-MM, etc.
    $patrones = [
        '/(20\d{2})(0[1-9]|1[0-2])/', // YYYYMM
        '/(20\d{2})-(0[1-9]|1[0-2])/', // YYYY-MM
        '/(0[1-9]|1[0-2])-(20\d{2})/', // MM-YYYY
    ];
    
    foreach ($patrones as $patron) {
        if (preg_match($patron, $nombreArchivo, $matches)) {
            if (strlen($matches[1]) === 4) {
                // Formato YYYYMM o YYYY-MM
                $year = $matches[1];
                $month = $matches[2];
            } else {
                // Formato MM-YYYY
                $year = $matches[2];
                $month = $matches[1];
            }
            return $year . '-' . $month . '-01';
        }
    }
    
    // Si no encuentra patrón, usar el mes anterior por defecto
    return date('Y-m-01', strtotime('first day of previous month'));
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subir Recibos - Intranet OFIT</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Dropzone CSS -->
    <link rel="stylesheet" href="https://unpkg.com/dropzone@5/dist/min/dropzone.min.css" type="text/css" />
    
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
                    <span class="ml-4 text-lg text-gray-700 font-medium">Subir Recibos</span>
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
                    <a href="../" class="ml-2 text-gray-500 hover:text-gray-700 transition-colors">Recibos</a>
                </li>
                <li class="flex items-center">
                    <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                    <span class="ml-2 text-gray-700 font-medium">Subir Recibos</span>
                </li>
            </ol>
        </nav>
    </div>

    <!-- Contenido principal -->
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Título y descripción -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Subida Masiva de Recibos</h1>
            <p class="text-gray-600 mt-2">
                Suba múltiples recibos de sueldo en formato PDF. El sistema asignará automáticamente cada recibo a su empleado correspondiente.
            </p>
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

        <!-- Panel de subida -->
        <div class="bg-white rounded-xl shadow-sm border p-6 mb-8">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Subir Archivos PDF</h2>
            
            <form method="POST" action="" enctype="multipart/form-data" class="space-y-6">
                
                <!-- Zona de drop -->
                <div class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-blue-400 transition-colors">
                    <svg class="w-12 h-12 mx-auto text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                    </svg>
                    
                    <p class="text-lg font-medium text-gray-700 mb-2">
                        Arrastre los archivos PDF aquí o haga click para seleccionar
                    </p>
                    <p class="text-sm text-gray-500 mb-4">
                        Formatos aceptados: PDF • Máximo 10MB por archivo
                    </p>
                    
                    <input 
                        type="file" 
                        id="recibos" 
                        name="recibos[]" 
                        multiple
                        accept=".pdf,application/pdf"
                        class="hidden"
                        onchange="mostrarArchivosSeleccionados()"
                    >
                    
                    <button 
                        type="button"
                        onclick="document.getElementById('recibos').click()"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-6 rounded-lg transition-colors focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                    >
                        Seleccionar Archivos
                    </button>
                </div>
                
                <!-- Lista de archivos seleccionados -->
                <div id="lista-archivos" class="hidden space-y-2">
                    <h3 class="font-medium text-gray-700">Archivos seleccionados:</h3>
                    <div id="nombres-archivos" class="text-sm text-gray-600 max-h-32 overflow-y-auto"></div>
                </div>
                
                <!-- Información importante -->
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <h3 class="text-sm font-medium text-blue-800 mb-2">💡 Información Importante</h3>
                    <ul class="text-xs text-blue-700 space-y-1">
                        <li>• <strong>Formato del nombre:</strong> El sistema intentará extraer el legajo y período del nombre del archivo</li>
                        <li>• <strong>Ejemplos de nombres:</strong> <code>123456_202401.pdf</code>, <code>legajo123456_012024.pdf</code>, <code>1019_enero2024.pdf</code></li>
                        <li>• <strong>Recomendado:</strong> <code>LEGAJO_AAAAMM.pdf</code> (ej: <code>1019_202401.pdf</code>)</li>
                        <li>• Los recibos se asignarán automáticamente al empleado correspondiente</li>
                        <li>• Los empleados recibirán notificación cuando sus recibos estén disponibles</li>
                    </ul>
                </div>
                
                <!-- Botón de subida -->
                <div class="flex justify-end">
                    <a href="../" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-medium py-2 px-6 rounded-lg transition-colors mr-3">
                        Cancelar
                    </a>
                    <button 
                        type="submit"
                        class="bg-green-600 hover:bg-green-700 text-white font-medium py-2 px-6 rounded-lg transition-colors focus:ring-2 focus:ring-green-500 focus:ring-offset-2"
                    >
                        <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                        </svg>
                        Subir Recibos
                    </button>
                </div>
                
            </form>
        </div>

        <!-- Resultados de subida (si hay) -->
        <?php if (!empty($resultados)): ?>
        <div class="bg-white rounded-xl shadow-sm border p-6">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Resultados de la Subida</h2>
            
            <div class="space-y-3 max-h-96 overflow-y-auto">
                <?php foreach ($resultados as $resultado): ?>
                    <div class="flex items-center justify-between p-3 rounded-lg 
                        <?php echo $resultado['estado'] === 'success' ? 'bg-green-50 border border-green-200' : 'bg-red-50 border border-red-200'; ?>">
                        <div class="flex items-center space-x-3">
                            <?php if ($resultado['estado'] === 'success'): ?>
                                <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            <?php else: ?>
                                <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            <?php endif; ?>
                            <span class="font-medium <?php echo $resultado['estado'] === 'success' ? 'text-green-800' : 'text-red-800'; ?>">
                                <?php echo htmlspecialchars($resultado['archivo']); ?>
                            </span>
                        </div>
                        <span class="text-sm <?php echo $resultado['estado'] === 'success' ? 'text-green-700' : 'text-red-700'; ?>">
                            <?php echo htmlspecialchars($resultado['mensaje']); ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

    </div>

    <!-- Scripts -->
    <script>
        function mostrarArchivosSeleccionados() {
            const input = document.getElementById('recibos');
            const lista = document.getElementById('lista-archivos');
            const nombres = document.getElementById('nombres-archivos');
            
            if (input.files.length > 0) {
                lista.classList.remove('hidden');
                nombres.innerHTML = '';
                
                for (let i = 0; i < input.files.length; i++) {
                    const file = input.files[i];
                    const div = document.createElement('div');
                    div.className = 'flex items-center space-x-2 p-2 bg-gray-50 rounded';
                    div.innerHTML = `
                        <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <span class="text-sm">${file.name}</span>
                        <span class="text-xs text-gray-500">(${(file.size / 1024 / 1024).toFixed(2)} MB)</span>
                    `;
                    nombres.appendChild(div);
                }
            } else {
                lista.classList.add('hidden');
            }
        }

        // Drag and drop
        const dropZone = document.querySelector('.border-dashed');
        
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, preventDefaults, false);
        });

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, highlight, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, unhighlight, false);
        });

        function highlight() {
            dropZone.classList.add('border-blue-400', 'bg-blue-50');
        }

        function unhighlight() {
            dropZone.classList.remove('border-blue-400', 'bg-blue-50');
        }

        dropZone.addEventListener('drop', handleDrop, false);

        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            document.getElementById('recibos').files = files;
            mostrarArchivosSeleccionados();
        }
    </script>

</body>
</html>