<?php
declare(strict_types=1);

final class InvoiceController extends Controller
{
    public function sales(string $route): void
    {
        $pdo=Database::connection();
        if($_SERVER['REQUEST_METHOD']==='POST'){
            try{
                Csrf::requireValid();$orderId=(int)($_POST['id_orden']??0);if($orderId<1)throw new InvalidArgumentException('Selecciona una orden para facturar.');
                $pdo->beginTransaction();
                $check=$pdo->prepare('SELECT o.id_orden,o.id_estado FROM orden_trabajo o WHERE o.id_orden=:id FOR UPDATE');$check->execute(['id'=>$orderId]);$order=$check->fetch();
                if(!$order)throw new RuntimeException('La orden seleccionada no existe.');
                if((int)$order['id_estado']<4)throw new RuntimeException('Solo se pueden facturar órdenes finalizadas o entregadas.');
                $exists=$pdo->prepare('SELECT id_factura_ven FROM factura_venta WHERE id_orden=:id');$exists->execute(['id'=>$orderId]);if($exists->fetchColumn())throw new RuntimeException('Esta orden ya tiene una factura.');
                $total=(new FacturaModel($pdo))->totalOrden($orderId);
                if($total<=0)throw new RuntimeException('La orden no tiene servicios ni repuestos valorizados; registra al menos un servicio o repuesto antes de facturar.');
                $pdo->prepare('INSERT INTO factura_venta (fecha_fac_ven,total_ven,id_orden,id_metodo) VALUES (CURDATE(),:total,:order,NULL)')->execute(['total'=>$total,'order'=>$orderId]);
                $id=(int)$pdo->lastInsertId();
                $client=$pdo->prepare('SELECT r.cc FROM orden_trabajo o INNER JOIN reporte_dano r ON r.id_reporte=o.id_reporte WHERE o.id_orden=:id');$client->execute(['id'=>$orderId]);$clientCc=$client->fetchColumn();
                $pdo->prepare('INSERT INTO notificacion (mensaje,estado_noti,fecha_envio,cc,id_orden,tipo_noti) VALUES (:msg,0,NOW(),:cc,:order,"factura")')->execute(['msg'=>'Se generó la factura #'.$id.' por valor de '.$total.'.','cc'=>$clientCc,'order'=>$orderId]);
                $pdo->commit();Flash::set('success','Factura #'.$id.' generada por '.money($total).'.');self::redirect($route);
            }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();Flash::set('danger',$e->getMessage());self::redirect($route);}
        }
        $invoices=$pdo->query('SELECT f.id_factura_ven,f.fecha_fac_ven,f.total_ven,f.id_orden,(SELECT COALESCE(SUM(p.valor_pago),0) FROM pago p WHERE p.id_factura_ven=f.id_factura_ven AND p.estado_pago="confirmado") AS pagado FROM factura_venta f ORDER BY f.fecha_fac_ven DESC')->fetchAll();
        $orders=$pdo->query('SELECT o.id_orden,o.fecha_fin,r.cod_serial,CONCAT(c.nom_usu," ",c.apellido_usu) AS cliente FROM orden_trabajo o INNER JOIN reporte_dano r ON r.id_reporte=o.id_reporte INNER JOIN usuario c ON c.cc=r.cc LEFT JOIN factura_venta f ON f.id_orden=o.id_orden WHERE o.id_estado IN (4,5) AND f.id_factura_ven IS NULL ORDER BY o.fecha_fin')->fetchAll();
        $this->render('admin/facturas_venta_real',['currentRole'=>'admin','currentView'=>$route,'pageTitle'=>'Facturación','pageDescription'=>'Genera facturas a partir de órdenes finalizadas.','invoices'=>$invoices,'orders'=>$orders],'panel');
    }

    public function payments(string $route): void
    {
        $pdo=Database::connection();
        if($_SERVER['REQUEST_METHOD']==='POST'){
            try{Csrf::requireValid();$invoice=(int)($_POST['id_factura_ven']??0);$method=(int)($_POST['id_metodo']??0);$amount=(float)($_POST['valor_pago']??0);$reference=trim((string)($_POST['referencia_pago']??''));$note=trim((string)($_POST['observaciones']??''));
                if($invoice<1||$method<1||$amount<=0)throw new InvalidArgumentException('Selecciona factura, método de pago y un valor positivo.');
                $pdo->beginTransaction();$lock=$pdo->prepare('SELECT total_ven FROM factura_venta WHERE id_factura_ven=:id FOR UPDATE');$lock->execute(['id'=>$invoice]);$bill=$lock->fetch();if(!$bill)throw new RuntimeException('La factura no existe.');
                $paid=$pdo->prepare('SELECT COALESCE(SUM(valor_pago),0) FROM pago WHERE id_factura_ven=:id AND estado_pago="confirmado"');$paid->execute(['id'=>$invoice]);$balance=(float)$bill['total_ven']-(float)$paid->fetchColumn();if($amount>$balance+0.009)throw new RuntimeException('El pago supera el saldo pendiente de la factura ('.money($balance).').');
                $pdo->prepare('INSERT INTO pago (id_factura_ven,id_metodo,valor_pago,referencia_pago,estado_pago,observaciones) VALUES (:invoice,:method,:amount,:reference,"confirmado",:note)')->execute(['invoice'=>$invoice,'method'=>$method,'amount'=>$amount,'reference'=>$reference?:null,'note'=>$note?:null]);
                $pdo->commit();Flash::set('success','Pago registrado y confirmado.');self::redirect($route);
            }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();Flash::set('danger',$e->getMessage());self::redirect($route);}
        }
        $invoices=$pdo->query('SELECT f.id_factura_ven,f.total_ven,(SELECT COALESCE(SUM(p.valor_pago),0) FROM pago p WHERE p.id_factura_ven=f.id_factura_ven AND p.estado_pago="confirmado") AS pagado FROM factura_venta f WHERE f.total_ven>(SELECT COALESCE(SUM(p2.valor_pago),0) FROM pago p2 WHERE p2.id_factura_ven=f.id_factura_ven AND p2.estado_pago="confirmado") ORDER BY f.id_factura_ven')->fetchAll();
        $methods=$pdo->query('SELECT id_metodo,nom_met FROM metodo_pago ORDER BY nom_met')->fetchAll();
        $payments=$pdo->query('SELECT p.id_pago,p.id_factura_ven,p.valor_pago,p.fecha_pago,p.referencia_pago,p.estado_pago,mp.nom_met AS metodo FROM pago p INNER JOIN metodo_pago mp ON mp.id_metodo=p.id_metodo ORDER BY p.fecha_pago DESC LIMIT 100')->fetchAll();
        $this->render('admin/pagos_real',['currentRole'=>'admin','currentView'=>$route,'pageTitle'=>'Pagos','pageDescription'=>'Registra pagos parciales o totales y consulta su historial.','invoices'=>$invoices,'methods'=>$methods,'payments'=>$payments],'panel');
    }

    public function incoming(string $route): void
    {
        $pdo=Database::connection();
        if($_SERVER['REQUEST_METHOD']==='POST'){
            try{Csrf::requireValid();$provider=trim((string)($_POST['nit_pro']??''));$method=(int)($_POST['id_metodo']??0);$product=(int)($_POST['id_producto']??0);$qty=(int)($_POST['cantidad']??0);$unit=(float)($_POST['costo_unitario']??0);$date=trim((string)($_POST['fecha_fac_ent']??date('Y-m-d')));
                if($provider===''||$method<1||$product<1||$qty<1||$unit<0)throw new InvalidArgumentException('Completa proveedor, método, producto, cantidad y costo unitario.');
                $total=$qty*$unit;if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date))throw new InvalidArgumentException('La fecha no es válida.');
                $pdo->beginTransaction();$p=$pdo->prepare('SELECT id_producto FROM producto WHERE id_producto=:id AND estado_pro=1 FOR UPDATE');$p->execute(['id'=>$product]);if(!$p->fetchColumn())throw new RuntimeException('Producto no encontrado o inactivo.');
                $pdo->prepare('INSERT INTO factura_entrada (fecha_fac_ent,total_ent,nit_pro,id_metodo) VALUES (:date,:total,:provider,:method)')->execute(['date'=>$date,'total'=>$total,'provider'=>$provider,'method'=>$method]);$bill=(int)$pdo->lastInsertId();
                $pdo->prepare('UPDATE producto SET cantidad_pro=cantidad_pro+:qty WHERE id_producto=:id')->execute(['qty'=>$qty,'id'=>$product]);
                $pdo->prepare('INSERT INTO proveedor_producto (nit_pro,id_producto,costo_unitario,estado_relacion) VALUES (:provider,:product,:cost,1) ON DUPLICATE KEY UPDATE costo_unitario=VALUES(costo_unitario),estado_relacion=1')->execute(['provider'=>$provider,'product'=>$product,'cost'=>$unit]);
                $pdo->prepare('INSERT INTO movimiento_inventario (id_producto,tipo_movimiento,cantidad,cc,id_factura_ent,observacion) VALUES (:product,"entrada",:qty,:cc,:bill,:note)')->execute(['product'=>$product,'qty'=>$qty,'cc'=>Auth::id(),'bill'=>$bill,'note'=>'Ingreso por factura de compra #'.$bill]);
                $pdo->commit();Flash::set('success','Factura de entrada #'.$bill.' registrada; se actualizaron las existencias.');self::redirect($route);
            }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();Flash::set('danger',$e->getMessage());self::redirect($route);}
        }
        $providers=$pdo->query('SELECT nit_pro,nom_proveedor FROM proveedor WHERE estado_prove=1 ORDER BY nom_proveedor')->fetchAll();$methods=$pdo->query('SELECT id_metodo,nom_met FROM metodo_pago ORDER BY nom_met')->fetchAll();$products=$pdo->query('SELECT id_producto,nom_pro,cantidad_pro FROM producto WHERE estado_pro=1 ORDER BY nom_pro')->fetchAll();
        $rows=$pdo->query('SELECT f.id_factura_ent,f.fecha_fac_ent,f.total_ent,p.nom_proveedor,mp.nom_met FROM factura_entrada f INNER JOIN proveedor p ON p.nit_pro=f.nit_pro INNER JOIN metodo_pago mp ON mp.id_metodo=f.id_metodo ORDER BY f.fecha_fac_ent DESC LIMIT 100')->fetchAll();
        $this->render('admin/facturas_entrada_real',['currentRole'=>'admin','currentView'=>$route,'pageTitle'=>'Facturas de entrada','pageDescription'=>'Registra una compra de repuestos y actualiza el inventario.','providers'=>$providers,'methods'=>$methods,'products'=>$products,'rows'=>$rows],'panel');
    }
}
