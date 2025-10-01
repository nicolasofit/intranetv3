<?php
/**
 * Obtener detalles de reclamo - AJAX
 */

define('ACCESS_ALLOWED', true);
require_once '../../../includes/auth.php';
require_once '../../../includes/permissions.php';

$auth->requireLogin();

if (!hasPermission('subir_recibos') || !isset($_GET['id'])) {
    http_response_code(403);
    exit('Acceso denegado');
}

try {
    $db = getDBConnection();
    
    $sql = "SELECT r.*, u.nombre, u.apellido, u.email, u.sector, u.cargo,
                   gestor.nombre as gestor_nombre, gestor.apellido as gestor_apellido
            FROM recibos r 
            LEFT JOIN usuarios u ON r.legajo_empleado = u.legajo 
            LEFT JOIN usuarios gestor ON r.gestionado_por = gestor.id
            WHERE r.id = :id";
    
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':id', $_GET['id'], PDO::PARAM_INT);
    $stmt->execute();
    $reclamo = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$reclamo) {
        echo '<p class="text-red-600">Reclamo no encontrado</p>';
        exit;
    }
    
    $estados = [
        'pendiente' => 'Pendiente',
        'en_proceso' => 'En Proceso', 
        'resuelto' => 'Resuelto'
    ];
    
    ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-4">
            <h4 class="font-medium text-gray-900">Información del Empleado</h4>
            <div class="space-y-2 text-sm">
                <div><span class="font-medium">Nombre:</span> <?php echo htmlspecialchars($reclamo['nombre'] . ' ' . $reclamo['apellido']); ?></div>
                <div><span class="font-medium">Legajo:</span> <?php echo htmlspecialchars($reclamo['legajo_empleado']); ?></div>
                <div><span class="font-medium">Sector:</span> <?php echo htmlspecialchars($reclamo['sector']); ?></div>
                <div><span class="font-medium">Cargo:</span> <?php echo htmlspecialchars($reclamo['cargo']); ?></div>
                <div><span class="font-medium">Email:</span> <?php echo htmlspecialchars($reclamo['email']); ?></div>
            </div>
        </div>
        
        <div class="space-y-4">
            <h4 class="font-medium text-gray-900">Información del Recibo</h4>
            <div class="space-y-2 text-sm">
                <div><span class="font-medium">Período:</span> <?php echo date('F Y', strtotime($reclamo['periodo'])); ?></div>
                <div><span class="font-medium">Archivo:</span> <?php echo htmlspecialchars($reclamo['archivo_nombre']); ?></div>
                <div><span class="font-medium">Subido:</span> <?php echo date('d/m/Y H:i', strtotime($reclamo['fecha_subida'])); ?></div>
            </div>
        </div>
        
        <div class="md:col-span-2 space-y-4">
            <h4 class="font-medium text-gray-900">Detalles del Reclamo</h4>
            <div class="bg-gray-50 rounded-lg p-4">
                <div class="text-sm">
                    <div class="mb-3">
                        <span class="font-medium">Estado:</span>
                        <span class="ml-2 px-2 py-1 rounded-full text-xs 
                            <?php echo $reclamo['reclamo_estado'] === 'resuelto' ? 'bg-green-100 text-green-800' :
                                   ($reclamo['reclamo_estado'] === 'en_proceso' ? 'bg-blue-100 text-blue-800' : 
                                   'bg-yellow-100 text-yellow-800'); ?>">
                            <?php echo $estados[$reclamo['reclamo_estado']]; ?>
                        </span>
                    </div>
                    
                    <div class="mb-3">
                        <div class="font-medium">Motivo del Reclamo:</div>
                        <div class="mt-1 p-3 bg-white rounded border"><?php echo nl2br(htmlspecialchars($reclamo['observaciones'])); ?></div>
                        <div class="text-xs text-gray-500 mt-1">
                            Fecha del reclamo: <?php echo date('d/m/Y H:i', strtotime($reclamo['reclamo_fecha'])); ?>
                        </div>
                    </div>
                    
                    <?php if ($reclamo['reclamo_estado'] === 'resuelto' && $reclamo['resolucion_observaciones']): ?>
                    <div class="mb-3">
                        <div class="font-medium">Resolución:</div>
                        <div class="mt-1 p-3 bg-white rounded border"><?php echo nl2br(htmlspecialchars($reclamo['resolucion_observaciones'])); ?></div>
                        <div class="text-xs text-gray-500 mt-1">
                            Fecha de resolución: <?php echo date('d/m/Y H:i', strtotime($reclamo['resolucion_fecha'])); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($reclamo['gestor_nombre']): ?>
                    <div>
                        <span class="font-medium">Gestor asignado:</span>
                        <?php echo htmlspecialchars($reclamo['gestor_nombre'] . ' ' . $reclamo['gestor_apellido']); ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php
    
} catch (PDOException $e) {
    echo '<p class="text-red-600">Error al cargar los detalles del reclamo</p>';
}
?>