<?php
declare(strict_types=1);

$routes = [];
$add = static function(array $paths, string $controller, string $action, array $roles = [], string $methods = 'GET|POST', ?string $permission = null) use (&$routes): void {
    foreach ($paths as $path) {
        $routes[$path] = ['controller'=>$controller,'action'=>$action,'methods'=>explode('|',$methods)];
        if ($roles) $routes[$path]['roles'] = $roles;
        if ($permission) $routes[$path]['permission'] = $permission;
    }
};

$add(['publico/index','publico/servicios','publico/nosotros'], PublicController::class, 'show', [], 'GET');
$add(['publico/contacto'], PublicController::class, 'show', [], 'GET|POST');
$add(['auth/login'], AuthController::class, 'login', [], 'GET|POST');
$add(['auth/registro'], AuthController::class, 'register', [], 'GET|POST');
$add(['auth/recuperar'], AuthController::class, 'forgot', [], 'GET|POST');
$add(['auth/restablecer'], AuthController::class, 'reset', [], 'GET|POST');
$add(['auth/logout'], AuthController::class, 'logout', ['admin','tecnico','cliente'], 'POST');

$add(['admin/dashboard'], DashboardController::class, 'index', ['admin'], 'GET');
$add(['tecnico/dashboard'], DashboardController::class, 'index', ['tecnico'], 'GET');
$add(['cliente/dashboard'], DashboardController::class, 'index', ['cliente'], 'GET');
$add(['admin/usuarios','admin/clientes','admin/tecnicos','admin/empresas','admin/ciudades','admin/departamentos','admin/equipos','admin/diagnosticos','admin/soluciones','admin/servicios','admin/inventario_productos','admin/inventario_movimientos','admin/inventario_alertas','admin/proveedores','admin/roles_permisos','tecnico/inventario','cliente/mis_equipos','compartido/perfil'], ModuleController::class, 'index', ['admin','tecnico','cliente'], 'GET|POST');
$add(['admin/ordenes'], WorkflowController::class, 'adminOrders', ['admin'], 'GET');
$add(['admin/orden_crear'], WorkflowController::class, 'createOrder', ['admin'], 'GET|POST');
$add(['admin/orden_asignacion'], WorkflowController::class, 'assignOrder', ['admin'], 'GET|POST');
$add(['admin/orden_detalle'], WorkflowController::class, 'orderDetail', ['admin'], 'GET|POST');
$add(['tecnico/orden_detalle'], WorkflowController::class, 'orderDetail', ['tecnico'], 'GET|POST');
$add(['cliente/seguimiento'], WorkflowController::class, 'orderDetail', ['cliente'], 'GET');
$add(['tecnico/mis_ordenes'], WorkflowController::class, 'technicianOrders', ['tecnico'], 'GET');
$add(['tecnico/diagnostico'], WorkflowController::class, 'diagnosis', ['tecnico'], 'GET|POST');
$add(['tecnico/historial_equipo'], WorkflowController::class, 'technicianHistory', ['tecnico'], 'GET');
$add(['cliente/solicitar_servicio'], WorkflowController::class, 'requestService', ['cliente'], 'GET|POST');
$add(['cliente/mis_ordenes'], WorkflowController::class, 'clientOrders', ['cliente'], 'GET');
$add(['cliente/diagnosticos'], WorkflowController::class, 'clientDiagnoses', ['cliente'], 'GET');
$add(['cliente/facturas'], WorkflowController::class, 'clientInvoices', ['cliente'], 'GET');
$add(['compartido/notificaciones'], WorkflowController::class, 'notifications', ['admin','tecnico','cliente'], 'GET|POST');
$add(['compartido/mensajes'], WorkflowController::class, 'messages', ['admin','tecnico','cliente'], 'GET|POST');
$add(['admin/facturas_venta'], InvoiceController::class, 'sales', ['admin'], 'GET|POST');
$add(['admin/pagos'], InvoiceController::class, 'payments', ['admin'], 'GET|POST');
$add(['admin/facturas_entrada'], InvoiceController::class, 'incoming', ['admin'], 'GET|POST');
$add(['admin/reportes'], ReportController::class, 'index', ['admin'], 'GET');
$add(['admin/catalogos'], CatalogController::class, 'index', ['admin'], 'GET');
$add(['admin/documentos'], DocumentController::class, 'index', ['admin'], 'GET|POST');
$add(['cliente/documentos'], DocumentController::class, 'client', ['cliente'], 'GET');
$add(['compartido/documento_descargar'], DocumentController::class, 'download', ['admin','tecnico','cliente'], 'GET');

return $routes;
