<?php
declare(strict_types=1);

final class DashboardController extends Controller
{
    public function index(string $route): void
    {
        $role=Auth::role(); $cc=Auth::id(); $pdo=Database::connection();
        $stats=[]; $recent=[];
        if ($role==='admin') {
            $stats=[
                ['label'=>'Usuarios activos','value'=>(int)$pdo->query('SELECT COUNT(*) FROM usuario WHERE estado_usu=1')->fetchColumn(),'icon'=>'people'],
                ['label'=>'Equipos registrados','value'=>(int)$pdo->query('SELECT COUNT(*) FROM equipo_electronico')->fetchColumn(),'icon'=>'laptop'],
                ['label'=>'Órdenes abiertas','value'=>(int)$pdo->query('SELECT COUNT(*) FROM orden_trabajo o INNER JOIN estado e ON e.id_estado=o.id_estado WHERE e.nom_estado NOT IN ("Finalizado","Entregado")')->fetchColumn(),'icon'=>'clipboard-check'],
                ['label'=>'Productos bajo mínimo','value'=>(int)$pdo->query('SELECT COUNT(*) FROM producto WHERE estado_pro=1 AND cantidad_pro<=stock_minimo')->fetchColumn(),'icon'=>'exclamation-triangle'],
            ];
            $recent=$pdo->query('SELECT o.id_orden,o.fecha_inicio,o.id_estado,CONCAT(t.nom_usu," ",t.apellido_usu) AS tecnico,eq.cod_serial,CONCAT(c.nom_usu," ",c.apellido_usu) AS cliente,es.nom_estado AS estado FROM orden_trabajo o INNER JOIN usuario t ON t.cc=o.cc INNER JOIN reporte_dano r ON r.id_reporte=o.id_reporte INNER JOIN usuario c ON c.cc=r.cc INNER JOIN equipo_electronico eq ON eq.cod_serial=r.cod_serial INNER JOIN estado es ON es.id_estado=o.id_estado ORDER BY o.fecha_inicio DESC LIMIT 8')->fetchAll();
        } elseif ($role==='tecnico') {
            $stmt=$pdo->prepare('SELECT COUNT(*) FROM orden_trabajo WHERE cc=:cc');$stmt->execute(['cc'=>$cc]);$total=(int)$stmt->fetchColumn();
            $stmt=$pdo->prepare('SELECT COUNT(*) FROM orden_trabajo o INNER JOIN estado e ON e.id_estado=o.id_estado WHERE o.cc=:cc AND e.nom_estado NOT IN ("Finalizado","Entregado")');$stmt->execute(['cc'=>$cc]);$open=(int)$stmt->fetchColumn();
            $stats=[['label'=>'Mis órdenes','value'=>$total,'icon'=>'clipboard-check'],['label'=>'Pendientes / en proceso','value'=>$open,'icon'=>'clock'],['label'=>'Repuestos disponibles','value'=>(int)$pdo->query('SELECT COUNT(*) FROM producto WHERE estado_pro=1 AND cantidad_pro>0')->fetchColumn(),'icon'=>'boxes']];
            $stmt=$pdo->prepare('SELECT o.id_orden,o.fecha_inicio,es.nom_estado AS estado,eq.cod_serial,CONCAT(c.nom_usu," ",c.apellido_usu) AS cliente FROM orden_trabajo o INNER JOIN reporte_dano r ON r.id_reporte=o.id_reporte INNER JOIN usuario c ON c.cc=r.cc INNER JOIN equipo_electronico eq ON eq.cod_serial=r.cod_serial INNER JOIN estado es ON es.id_estado=o.id_estado WHERE o.cc=:cc ORDER BY o.fecha_inicio DESC LIMIT 8');$stmt->execute(['cc'=>$cc]);$recent=$stmt->fetchAll();
        } else {
            $stmt=$pdo->prepare('SELECT COUNT(*) FROM equipo_electronico WHERE cc=:cc');$stmt->execute(['cc'=>$cc]);$equipos=(int)$stmt->fetchColumn();
            $stmt=$pdo->prepare('SELECT COUNT(*) FROM reporte_dano r LEFT JOIN orden_trabajo o ON o.id_reporte=r.id_reporte WHERE r.cc=:cc AND (o.id_orden IS NULL OR o.id_estado NOT IN (4,5))');$stmt->execute(['cc'=>$cc]);$abiertas=(int)$stmt->fetchColumn();
            $stmt=$pdo->prepare('SELECT COUNT(*) FROM factura_venta f INNER JOIN orden_trabajo o ON o.id_orden=f.id_orden INNER JOIN reporte_dano r ON r.id_reporte=o.id_reporte WHERE r.cc=:cc');$stmt->execute(['cc'=>$cc]);$facturas=(int)$stmt->fetchColumn();
            $stats=[['label'=>'Mis equipos','value'=>$equipos,'icon'=>'laptop'],['label'=>'Solicitudes abiertas','value'=>$abiertas,'icon'=>'activity'],['label'=>'Mis facturas','value'=>$facturas,'icon'=>'receipt']];
            $stmt=$pdo->prepare('SELECT r.id_reporte,r.fecha_inicio,es.nom_estado AS estado,eq.cod_serial,eq.marca,o.id_orden FROM reporte_dano r INNER JOIN equipo_electronico eq ON eq.cod_serial=r.cod_serial INNER JOIN estado es ON es.id_estado=r.id_estado LEFT JOIN orden_trabajo o ON o.id_reporte=r.id_reporte WHERE r.cc=:cc ORDER BY r.fecha_inicio DESC LIMIT 8');$stmt->execute(['cc'=>$cc]);$recent=$stmt->fetchAll();
        }
        $this->render('compartido/dashboard',['currentRole'=>$role,'currentView'=>$route,'pageTitle'=>'Dashboard','pageDescription'=>'Resumen actualizado de la operación.','stats'=>$stats,'recent'=>$recent], 'panel');
    }
}
