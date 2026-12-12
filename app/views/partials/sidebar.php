<?php
$menus = [
 'admin'=>[
  ['PRINCIPAL', [['admin/dashboard','grid-1x2','Dashboard']]],
  ['GESTIÓN', [['admin/usuarios','person-gear','Usuarios'],['admin/clientes','people','Clientes'],['admin/empresas','building','Empresas'],['admin/tecnicos','wrench-adjustable','Técnicos'],['admin/ciudades','geo-alt','Ciudades'],['admin/departamentos','map','Departamentos'],['admin/equipos','laptop','Equipos'],['admin/ordenes','clipboard-check','Órdenes de trabajo']]],
  ['OPERACIÓN', [['admin/diagnosticos','clipboard-pulse','Diagnósticos'],['admin/soluciones','lightbulb','Soluciones'],['admin/servicios','tools','Servicios'],['admin/inventario_productos','boxes','Inventario'],['admin/inventario_movimientos','arrow-left-right','Movimientos'],['admin/inventario_alertas','exclamation-triangle','Alertas de stock'],['admin/proveedores','truck','Proveedores']]],
  ['ADMINISTRACIÓN', [['admin/facturas_venta','receipt','Facturación'],['admin/facturas_entrada','file-earmark-arrow-down','Facturas de entrada'],['admin/pagos','credit-card','Pagos'],['admin/reportes','bar-chart-line','Reportes'],['admin/documentos','folder2-open','Documentos'],['admin/catalogos','collection','Catálogos'],['admin/roles_permisos','shield-lock','Roles y permisos'],['compartido/notificaciones','bell','Notificaciones'],['compartido/mensajes','chat-dots','Mensajes']]],
 ],
 'tecnico'=>[
  ['MI ESPACIO', [['tecnico/dashboard','grid-1x2','Dashboard'],['tecnico/mis_ordenes','clipboard-check','Mis órdenes'],['tecnico/diagnostico','clipboard-pulse','Diagnóstico'],['tecnico/inventario','boxes','Inventario'],['tecnico/historial_equipo','clock-history','Historial por equipo'],['compartido/notificaciones','bell','Notificaciones'],['compartido/mensajes','chat-dots','Mensajes']]],
 ],
 'cliente'=>[
  ['MI CUENTA', [['cliente/dashboard','grid-1x2','Dashboard'],['cliente/mis_equipos','laptop','Mis equipos'],['cliente/solicitar_servicio','plus-circle','Solicitar servicio'],['cliente/mis_ordenes','clipboard-check','Mis órdenes'],['cliente/diagnosticos','clipboard-pulse','Diagnósticos y soluciones'],['cliente/facturas','receipt','Mis facturas'],['cliente/documentos','file-earmark-pdf','Mis documentos'],['compartido/notificaciones','bell','Notificaciones'],['compartido/mensajes','chat-dots','Mensajes']]],
 ],
];
$groups=$menus[$currentRole??'cliente']??$menus['cliente'];
$demoUserName=current_user_name();
$roleNames=['admin'=>'Administrador','tecnico'=>'Técnico','cliente'=>'Cliente'];
$demoRoleName=$roleNames[$currentRole??'']??'Usuario';
?>
<aside class="app-sidebar" data-sidebar>
 <div class="sidebar-brand"><a href="<?= e(url(($currentRole??'cliente').'/dashboard')) ?>"><span class="brand-mark"><i class="bi bi-cpu-fill"></i></span><span>Fix<span class="brand-accent">Control</span><small><?= e($demoRoleName) ?></small></span></a><button class="sidebar-close" data-sidebar-close aria-label="Cerrar menú"><i class="bi bi-x-lg"></i></button></div>
 <div class="sidebar-profile"><span class="avatar avatar-sm"><?= e(strtoupper(substr($demoUserName,0,1))) ?></span><div><strong><?= e($demoUserName) ?></strong><small><?= e($demoRoleName) ?></small></div><span class="online-dot"></span></div>
 <nav class="sidebar-menu"><?php foreach($groups as [$group,$links]): ?><div class="menu-caption"><?= e($group) ?></div><?php foreach($links as [$href,$ico,$label]): ?><a class="menu-link <?= ($currentView??'')===$href?'active':'' ?>" href="<?= e(url($href)) ?>"><i class="bi bi-<?= e($ico) ?>"></i><span><?= e($label) ?></span></a><?php endforeach; ?><?php endforeach; ?></nav>
 <div class="sidebar-bottom"><a class="menu-link <?= ($currentView??'')==='compartido/perfil'?'active':'' ?>" href="<?= e(url('compartido/perfil')) ?>"><i class="bi bi-person-circle"></i><span>Mi perfil</span></a><form method="post" action="<?= e(url('auth/logout')) ?>" class="sidebar-logout"><?= csrf_field() ?><button class="menu-link border-0 bg-transparent w-100 text-start" type="submit"><i class="bi bi-box-arrow-left"></i><span>Cerrar sesión</span></button></form></div>
</aside><div class="sidebar-backdrop" data-sidebar-backdrop></div>
