<?php
declare(strict_types=1);

final class ReportController extends Controller
{
    public function index(string $route): void
    {
        $pdo=Database::connection();
        $orders=$pdo->query('SELECT es.nom_estado AS estado,COUNT(*) AS cantidad FROM orden_trabajo o INNER JOIN estado es ON es.id_estado=o.id_estado GROUP BY es.id_estado,es.nom_estado ORDER BY es.id_estado')->fetchAll();
        $stock=$pdo->query('SELECT id_producto,nom_pro,cantidad_pro,stock_minimo FROM producto WHERE estado_pro=1 AND cantidad_pro<=stock_minimo ORDER BY cantidad_pro')->fetchAll();
        $monthly=$pdo->query('SELECT DATE_FORMAT(fecha_fac_ven,"%Y-%m") AS mes,SUM(total_ven) AS total FROM factura_venta GROUP BY DATE_FORMAT(fecha_fac_ven,"%Y-%m") ORDER BY mes DESC LIMIT 12')->fetchAll();
        $technicians=$pdo->query('SELECT CONCAT(u.nom_usu," ",u.apellido_usu) AS tecnico,COUNT(o.id_orden) AS ordenes FROM usuario u LEFT JOIN orden_trabajo o ON o.cc=u.cc WHERE u.id_rol=2 GROUP BY u.cc,u.nom_usu,u.apellido_usu ORDER BY ordenes DESC')->fetchAll();
        $this->render('admin/reportes_real',['currentRole'=>'admin','currentView'=>$route,'pageTitle'=>'Reportes e indicadores','pageDescription'=>'Indicadores calculados a partir de órdenes, inventario y facturación.','orders'=>$orders,'stock'=>$stock,'monthly'=>$monthly,'technicians'=>$technicians],'panel');
    }
}
