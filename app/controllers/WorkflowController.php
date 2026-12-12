<?php
declare(strict_types=1);

final class WorkflowController extends Controller
{
    private function roleId(string $role): int { return ['admin'=>1,'tecnico'=>2,'cliente'=>4][$role] ?? 0; }

    public function requestService(string $route): void
    {
        $cc=(string)Auth::id(); $pdo=Database::connection();
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            try {
                Csrf::requireValid();
                $serial=trim((string)($_POST['cod_serial']??''));
                $type=(int)($_POST['id_tip_report']??0);
                $description=trim((string)($_POST['descripcion_reporte']??''));
                if ($serial===''||$type<1||$description==='') throw new InvalidArgumentException('Selecciona un equipo, el tipo de solicitud y describe el problema.');
                if (!(new EquipoModel($pdo))->belongsTo($serial, $cc)) throw new RuntimeException('El equipo seleccionado no pertenece a tu cuenta o está inactivo.');
                $priority=$pdo->prepare('SELECT id_prioridad FROM tipo_reporte_dano WHERE id_tip_report=:id');
                $priority->execute(['id'=>$type]); if (!$priority->fetchColumn()) throw new InvalidArgumentException('El tipo de solicitud seleccionado no existe.');
                $pdo->beginTransaction();
                $stmt=$pdo->prepare('INSERT INTO reporte_dano (id_estado,id_tip_report,cc,cod_serial,descripcion_reporte) VALUES (1,:type,:cc,:serial,:description)');
                $stmt->execute(['type'=>$type,'cc'=>$cc,'serial'=>$serial,'description'=>$description]);
                $reportId=(int)$pdo->lastInsertId();
                $admins=$pdo->query('SELECT cc FROM usuario WHERE id_rol=1 AND estado_usu=1')->fetchAll(PDO::FETCH_COLUMN);
                $notification=$pdo->prepare('INSERT INTO notificacion (mensaje,estado_noti,fecha_envio,cc,id_orden,tipo_noti) VALUES (:message,0,NOW(),:cc,NULL,"solicitud")');
                foreach($admins as $adminCc) $notification->execute(['message'=>'Nueva solicitud de mantenimiento #'.$reportId.'.','cc'=>$adminCc]);
                $pdo->commit();
                Flash::set('success','Solicitud recibida con el número #' . $reportId . '. El administrador revisará tu solicitud.');
                self::redirect('cliente/mis_ordenes');
            } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); Flash::set('danger',$e->getMessage()); self::redirect($route); }
        }
        $equipos=(new EquipoModel($pdo))->ownedBy($cc);
        $tipos=$pdo->query('SELECT id_tip_report,nom_report FROM tipo_reporte_dano ORDER BY nom_report')->fetchAll();
        $this->render('cliente/solicitar_servicio_real',['currentRole'=>'cliente','currentView'=>$route,'pageTitle'=>'Solicitar servicio','pageDescription'=>'Registra una solicitud para uno de tus equipos.','equipos'=>$equipos,'tipos'=>$tipos], 'panel');
    }

    public function adminOrders(string $route): void
    {
        $pdo=Database::connection();
        $rows=$pdo->query('SELECT o.id_orden,o.fecha_inicio,o.fecha_fin,o.id_estado,es.nom_estado AS estado,o.descripcion_orden,eq.cod_serial,eq.marca,CONCAT(cl.nom_usu," ",cl.apellido_usu) AS cliente,CONCAT(te.nom_usu," ",te.apellido_usu) AS tecnico,r.id_reporte FROM orden_trabajo o INNER JOIN estado es ON es.id_estado=o.id_estado INNER JOIN reporte_dano r ON r.id_reporte=o.id_reporte INNER JOIN equipo_electronico eq ON eq.cod_serial=r.cod_serial INNER JOIN usuario cl ON cl.cc=r.cc INNER JOIN usuario te ON te.cc=o.cc ORDER BY o.fecha_inicio DESC')->fetchAll();
        $requests=$pdo->query('SELECT r.id_reporte,r.fecha_inicio,eq.cod_serial,eq.marca,CONCAT(u.nom_usu," ",u.apellido_usu) AS cliente,tr.nom_report AS tipo,LEFT(r.descripcion_reporte,140) AS descripcion FROM reporte_dano r INNER JOIN equipo_electronico eq ON eq.cod_serial=r.cod_serial INNER JOIN usuario u ON u.cc=r.cc INNER JOIN tipo_reporte_dano tr ON tr.id_tip_report=r.id_tip_report LEFT JOIN orden_trabajo o ON o.id_reporte=r.id_reporte WHERE o.id_orden IS NULL ORDER BY r.fecha_inicio DESC')->fetchAll();
        $this->render('admin/ordenes_real',['currentRole'=>'admin','currentView'=>$route,'pageTitle'=>'Órdenes de trabajo','pageDescription'=>'Solicitudes recibidas y órdenes asignadas a los técnicos.','rows'=>$rows,'requests'=>$requests], 'panel');
    }

    public function createOrder(string $route): void
    {
        $pdo=Database::connection();
        if($_SERVER['REQUEST_METHOD']==='POST'){
            try{
                Csrf::requireValid();
                $report=(int)($_POST['id_reporte']??0);$tech=trim((string)($_POST['cc_tecnico']??''));$service=(int)($_POST['id_tipo_ser']??0);$description=trim((string)($_POST['descripcion_orden']??''));
                if($report<1||$tech===''||$service<1||$description==='')throw new InvalidArgumentException('Completa la solicitud, el técnico, el servicio y la descripción.');
                $techCheck=$pdo->prepare('SELECT 1 FROM usuario WHERE cc=:cc AND id_rol=2 AND estado_usu=1');$techCheck->execute(['cc'=>$tech]);if(!$techCheck->fetchColumn())throw new InvalidArgumentException('El usuario seleccionado no es un técnico activo.');
                $pdo->beginTransaction();$requestCheck=$pdo->prepare('SELECT id_reporte,cc,cod_serial FROM reporte_dano WHERE id_reporte=:id FOR UPDATE');$requestCheck->execute(['id'=>$report]);$req=$requestCheck->fetch();if(!$req)throw new RuntimeException('La solicitud no existe.');$existing=$pdo->prepare('SELECT id_orden FROM orden_trabajo WHERE id_reporte=:id LIMIT 1');$existing->execute(['id'=>$report]);if($existing->fetchColumn())throw new RuntimeException('La solicitud ya tiene una orden asignada.');
                $serviceStmt=$pdo->prepare('SELECT costo FROM tipo_servicio WHERE id_tipo_ser=:id');$serviceStmt->execute(['id'=>$service]);$cost=$serviceStmt->fetchColumn();if($cost===false)throw new InvalidArgumentException('El servicio seleccionado no existe.');
                $insert=$pdo->prepare('INSERT INTO orden_trabajo (descripcion_orden,cc,id_reporte,id_estado) VALUES (:description,:tech,:report,2)');
                $insert->execute(['description'=>$description,'tech'=>$tech,'report'=>$report]);$orderId=(int)$pdo->lastInsertId();
                $pdo->prepare('INSERT INTO detalle_orden_tip_servicio (id_orden,id_tipo_ser,cantidad,precio_unitario) VALUES (:order,:service,1,:cost)')->execute(['order'=>$orderId,'service'=>$service,'cost'=>$cost]);
                $pdo->prepare('UPDATE reporte_dano SET id_estado=2 WHERE id_reporte=:id')->execute(['id'=>$report]);
                $notify=$pdo->prepare('INSERT INTO notificacion (mensaje,estado_noti,fecha_envio,cc,id_orden,tipo_noti) VALUES (:msg,0,NOW(),:cc,:order,"orden")');
                $notify->execute(['msg'=>'Se creó la orden #'.$orderId.' para tu equipo '.$req['cod_serial'].'.','cc'=>$req['cc'],'order'=>$orderId]);
                $notify->execute(['msg'=>'Se te asignó la orden #'.$orderId.'.','cc'=>$tech,'order'=>$orderId]);
                $pdo->commit();Flash::set('success','Orden #'.$orderId.' creada y asignada correctamente.');self::redirect('admin/orden_detalle',['id'=>$orderId]);
            }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();Flash::set('danger',$e->getMessage());self::redirect($route);}
        }
        $requests=$pdo->query('SELECT r.id_reporte,r.cod_serial,eq.marca,CONCAT(u.nom_usu," ",u.apellido_usu) AS cliente FROM reporte_dano r INNER JOIN equipo_electronico eq ON eq.cod_serial=r.cod_serial INNER JOIN usuario u ON u.cc=r.cc LEFT JOIN orden_trabajo o ON o.id_reporte=r.id_reporte WHERE o.id_orden IS NULL ORDER BY r.fecha_inicio')->fetchAll();
        $techs=$pdo->query('SELECT cc,CONCAT(nom_usu," ",apellido_usu) AS nombre FROM usuario WHERE id_rol=2 AND estado_usu=1 ORDER BY nom_usu')->fetchAll();
        $services=$pdo->query('SELECT id_tipo_ser,nom_tip_pro,costo FROM tipo_servicio ORDER BY nom_tip_pro')->fetchAll();
        $this->render('admin/orden_crear_real',['currentRole'=>'admin','currentView'=>$route,'pageTitle'=>'Crear orden','pageDescription'=>'Convierte una solicitud pendiente en una orden de trabajo.','requests'=>$requests,'techs'=>$techs,'services'=>$services], 'panel');
    }

    public function assignOrder(string $route): void
    {
        $pdo=Database::connection();$id=(int)($_GET['id']??$_POST['id_orden']??0);
        if($_SERVER['REQUEST_METHOD']==='POST'){
            try{Csrf::requireValid();$tech=trim((string)($_POST['cc_tecnico']??''));$state=(int)($_POST['id_estado']??2);
                $valid=$pdo->prepare('SELECT 1 FROM usuario WHERE cc=:cc AND id_rol=2 AND estado_usu=1');$valid->execute(['cc'=>$tech]);if(!$valid->fetchColumn())throw new InvalidArgumentException('Selecciona un técnico activo.');
                if (!in_array($state, [1,2,3,4,5], true)) throw new InvalidArgumentException('Selecciona un estado válido.');
                $pdo->beginTransaction();
                $q=$pdo->prepare('SELECT o.id_reporte,o.cc AS tecnico_anterior,o.id_estado,r.cc AS cliente,r.cod_serial,o.descripcion_orden FROM orden_trabajo o INNER JOIN reporte_dano r ON r.id_reporte=o.id_reporte WHERE o.id_orden=:id FOR UPDATE');
                $q->execute(['id'=>$id]);$old=$q->fetch();if(!$old)throw new RuntimeException('La orden no existe.');
                $finished = $state >= 4;
                $pdo->prepare('UPDATE orden_trabajo SET cc=:cc,id_estado=:state,fecha_fin=IF(:finished=1,NOW(),NULL) WHERE id_orden=:id')->execute(['cc'=>$tech,'state'=>$state,'finished'=>$finished?1:0,'id'=>$id]);
                $pdo->prepare('UPDATE reporte_dano SET id_estado=:state,fecha_fin=IF(:finished=1,NOW(),NULL) WHERE id_reporte=:report')->execute(['state'=>$state,'finished'=>$finished?1:0,'report'=>$old['id_reporte']]);
                if ((int)$old['id_estado'] !== $state || (string)$old['tecnico_anterior'] !== $tech) {
                    $sum=$pdo->prepare('SELECT COALESCE((SELECT SUM(cantidad*precio_unitario) FROM detalle_orden_tip_servicio WHERE id_orden=:id1),0)+COALESCE((SELECT SUM(cantidad*precio_unitario) FROM detalle_orden_producto WHERE id_orden=:id2),0)');
                    $sum->execute(['id1'=>$id,'id2'=>$id]);$cost=(float)$sum->fetchColumn();
                    $stateName=$pdo->prepare('SELECT nom_estado FROM estado WHERE id_estado=:id');$stateName->execute(['id'=>$state]);$stateLabel=(string)$stateName->fetchColumn();
                    $pdo->prepare('INSERT INTO historial_mantenimiento (observaciones,costo_total,cod_serial,fecha,id_orden,cc_tecnico) VALUES (:obs,:cost,:serial,NOW(),:order,:tech)')->execute(['obs'=>'Asignación/estado administrativo actualizado a: '.$stateLabel.'. '.$old['descripcion_orden'],'cost'=>$cost,'serial'=>$old['cod_serial'],'order'=>$id,'tech'=>$tech]);
                }
                $notify=$pdo->prepare('INSERT INTO notificacion (mensaje,estado_noti,fecha_envio,cc,id_orden,tipo_noti) VALUES (:msg,0,NOW(),:cc,:order,"asignacion")');
                $notify->execute(['msg'=>'La orden #'.$id.' fue asignada o reasignada a tu usuario.','cc'=>$tech,'order'=>$id]);
                $notify->execute(['msg'=>'La orden #'.$id.' fue actualizada. Estado: '.$state.'.','cc'=>$old['cliente'],'order'=>$id]);
                $pdo->commit();Flash::set('success','Técnico y estado actualizados.');self::redirect('admin/orden_detalle',['id'=>$id]);
            }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();Flash::set('danger',$e->getMessage());self::redirect($route,['id'=>$id]);}
        }
        $stmt=$pdo->prepare('SELECT o.*,r.cod_serial,r.cc AS cc_cliente FROM orden_trabajo o INNER JOIN reporte_dano r ON r.id_reporte=o.id_reporte WHERE o.id_orden=:id');$stmt->execute(['id'=>$id]);$order=$stmt->fetch();
        if(!$order){self::renderError(404);return;}
        $techs=$pdo->query('SELECT cc,CONCAT(nom_usu," ",apellido_usu) AS nombre FROM usuario WHERE id_rol=2 AND estado_usu=1 ORDER BY nom_usu')->fetchAll();
        $states=$pdo->query('SELECT id_estado,nom_estado FROM estado ORDER BY id_estado')->fetchAll();
        $this->render('admin/orden_asignacion_real',['currentRole'=>'admin','currentView'=>$route,'pageTitle'=>'Asignar técnico','pageDescription'=>'Actualiza responsable y estado de la orden.','order'=>$order,'techs'=>$techs,'states'=>$states], 'panel');
    }

    public function orderDetail(string $route): void
    {
        $pdo=Database::connection();$id=(int)($_GET['id']??$_POST['id_orden']??0);$role=Auth::role();$cc=Auth::id();
        if ($id < 1) { self::redirect(match($role){'tecnico'=>'tecnico/mis_ordenes','cliente'=>'cliente/mis_ordenes',default=>'admin/ordenes'}); }
        $stmt=$pdo->prepare('SELECT o.*,es.nom_estado AS estado,r.cc AS cc_cliente,r.cod_serial,r.descripcion_reporte,r.id_reporte,eq.marca,te.nom_tip AS tipo_equipo,CONCAT(cl.nom_usu," ",cl.apellido_usu) AS cliente,cl.tel_usu AS telefono_cliente,CONCAT(t.nom_usu," ",t.apellido_usu) AS tecnico FROM orden_trabajo o INNER JOIN estado es ON es.id_estado=o.id_estado INNER JOIN reporte_dano r ON r.id_reporte=o.id_reporte INNER JOIN equipo_electronico eq ON eq.cod_serial=r.cod_serial INNER JOIN tipo_equi_elec te ON te.id_tip_equi=eq.id_tip_equi INNER JOIN usuario cl ON cl.cc=r.cc INNER JOIN usuario t ON t.cc=o.cc WHERE o.id_orden=:id');$stmt->execute(['id'=>$id]);$order=$stmt->fetch();
        if(!$order){self::renderError(404);return;}
        if($role==='tecnico' && $order['cc']!==$cc){self::renderError(403);return;}
        if($role==='cliente' && $order['cc_cliente']!==$cc){self::renderError(403);return;}

        if($_SERVER['REQUEST_METHOD']==='POST'){
            try{
                Csrf::requireValid();$action=(string)($_POST['_action']??'state');
                if($action==='part' && $role==='tecnico'){
                    if ((int)$order['id_estado'] >= 4) throw new RuntimeException('No puedes registrar repuestos en una orden finalizada o entregada.');
                    $product=(int)($_POST['id_producto']??0);$qty=(int)($_POST['cantidad']??0);if($product<1||$qty<1)throw new InvalidArgumentException('Selecciona un repuesto y una cantidad válida.');
                    $pdo->beginTransaction();$lock=$pdo->prepare('SELECT nom_pro,precio_pro,cantidad_pro FROM producto WHERE id_producto=:id AND estado_pro=1 FOR UPDATE');$lock->execute(['id'=>$product]);$p=$lock->fetch();if(!$p || (int)$p['cantidad_pro']<$qty)throw new RuntimeException('No hay existencias suficientes para completar la salida.');
                    $detail=$pdo->prepare('INSERT INTO detalle_orden_producto (id_producto,id_orden,cantidad,precio_unitario) VALUES (:product,:order,:qty,:price) ON DUPLICATE KEY UPDATE cantidad=cantidad+VALUES(cantidad)');$detail->execute(['product'=>$product,'order'=>$id,'qty'=>$qty,'price'=>$p['precio_pro']]);
                    $pdo->prepare('UPDATE producto SET cantidad_pro=cantidad_pro-:qty WHERE id_producto=:id')->execute(['qty'=>$qty,'id'=>$product]);
                    $pdo->prepare('INSERT INTO movimiento_inventario (id_producto,tipo_movimiento,cantidad,cc,id_orden,observacion) VALUES (:product,"salida",:qty,:cc,:order,:obs)')->execute(['product'=>$product,'qty'=>$qty,'cc'=>$cc,'order'=>$id,'obs'=>'Repuesto utilizado en orden #'.$id]);
                    $pdo->commit();Flash::set('success','Repuesto agregado a la orden y descontado del inventario.');self::redirect($route,['id'=>$id]);
                }
                if($action==='state' && in_array($role,['tecnico','admin'],true)){
                    $state=(int)($_POST['id_estado']??0);$allowed=$role==='tecnico'?[3,4]:[1,2,3,4,5];if(!in_array($state,$allowed,true))throw new InvalidArgumentException('El estado seleccionado no está permitido para tu rol.');
                    if($role==='tecnico' && (int)$order['id_estado']>=4) throw new RuntimeException('La orden ya está finalizada o entregada; solicita a administración cualquier reapertura.');
                    if($role==='tecnico' && $state===4){$hasDiagnosis=$pdo->prepare('SELECT 1 FROM diagnostico WHERE id_orden=:id LIMIT 1');$hasDiagnosis->execute(['id'=>$id]);if(!$hasDiagnosis->fetchColumn())throw new RuntimeException('Registra al menos un diagnóstico antes de finalizar la orden.');}
                    $pdo->beginTransaction();$pdo->prepare('UPDATE orden_trabajo SET id_estado=:state,fecha_fin=IF(:finish=1,NOW(),NULL) WHERE id_orden=:id')->execute(['state'=>$state,'finish'=>$state>=4?1:0,'id'=>$id]);$pdo->prepare('UPDATE reporte_dano SET id_estado=:state,fecha_fin=IF(:finish=1,NOW(),NULL) WHERE id_reporte=:report')->execute(['state'=>$state,'finish'=>$state>=4?1:0,'report'=>$order['id_reporte']]);
                    if($state !== (int)$order['id_estado']){
                        $sum=$pdo->prepare('SELECT COALESCE((SELECT SUM(cantidad*precio_unitario) FROM detalle_orden_tip_servicio WHERE id_orden=:id),0)+COALESCE((SELECT SUM(cantidad*precio_unitario) FROM detalle_orden_producto WHERE id_orden=:id2),0)');$sum->execute(['id'=>$id,'id2'=>$id]);$cost=(float)$sum->fetchColumn();
                        $stateName=$pdo->prepare('SELECT nom_estado FROM estado WHERE id_estado=:id');$stateName->execute(['id'=>$state]);$stateLabel=(string)$stateName->fetchColumn();
                        $hist=$pdo->prepare('INSERT INTO historial_mantenimiento (observaciones,costo_total,cod_serial,fecha,id_orden,cc_tecnico) VALUES (:obs,:cost,:serial,NOW(),:order,:tech)');$hist->execute(['obs'=>'Cambio de estado de la orden a: '.$stateLabel.'. '.$order['descripcion_orden'],'cost'=>$cost,'serial'=>$order['cod_serial'],'order'=>$id,'tech'=>$order['cc']]);
                    }
                    $notification=$pdo->prepare('INSERT INTO notificacion (mensaje,estado_noti,fecha_envio,cc,id_orden,tipo_noti) VALUES (:msg,0,NOW(),:cc,:order,"estado")');$notification->execute(['msg'=>'La orden #'.$id.' cambió al estado '.$state.'.','cc'=>$order['cc_cliente'],'order'=>$id]);
                    $pdo->commit();Flash::set('success','El estado de la orden fue actualizado.');self::redirect($route,['id'=>$id]);
                }
                throw new RuntimeException('La acción no está disponible para este perfil.');
            }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();Flash::set('danger',$e->getMessage());self::redirect($route,['id'=>$id]);}
        }

        $d=$pdo->prepare('SELECT d.id_diagnostico,d.fecha_diag,d.descripcion_diag FROM diagnostico d WHERE d.id_orden=:id ORDER BY d.fecha_diag DESC');$d->execute(['id'=>$id]);$diagnostics=$d->fetchAll();
        $p=$pdo->prepare('SELECT p.nom_pro,det.cantidad,det.precio_unitario,det.cantidad*det.precio_unitario AS subtotal FROM detalle_orden_producto det INNER JOIN producto p ON p.id_producto=det.id_producto WHERE det.id_orden=:id');$p->execute(['id'=>$id]);$parts=$p->fetchAll();
        $s=$pdo->prepare('SELECT ts.nom_tip_pro,det.cantidad,det.precio_unitario,det.cantidad*det.precio_unitario AS subtotal FROM detalle_orden_tip_servicio det INNER JOIN tipo_servicio ts ON ts.id_tipo_ser=det.id_tipo_ser WHERE det.id_orden=:id');$s->execute(['id'=>$id]);$services=$s->fetchAll();
        $products=(new InventarioModel($pdo))->activeProducts();
        $states=$pdo->query('SELECT id_estado,nom_estado FROM estado ORDER BY id_estado')->fetchAll();
        $this->render('compartido/orden_detalle_real',['currentRole'=>$role,'currentView'=>$route,'pageTitle'=>'Orden #'.$id,'pageDescription'=>'Seguimiento y registro de actividades de mantenimiento.','order'=>$order,'diagnostics'=>$diagnostics,'parts'=>$parts,'services'=>$services,'products'=>$products,'states'=>$states], 'panel');
    }

    public function diagnosis(string $route): void
    {
        $pdo=Database::connection();$role=Auth::role();$cc=Auth::id();$error=null;
        if($_SERVER['REQUEST_METHOD']==='POST'){
            try{Csrf::requireValid();$id=(int)($_POST['id_orden']??0);$description=trim((string)($_POST['descripcion_diag']??''));$solution=(int)($_POST['id_solucion']??0);
                if($id<1||$description==='')throw new InvalidArgumentException('Selecciona una orden y describe el diagnóstico.');
                $q=$pdo->prepare('SELECT o.cc,o.id_estado,r.cod_serial,r.cc AS cliente FROM orden_trabajo o INNER JOIN reporte_dano r ON r.id_reporte=o.id_reporte WHERE o.id_orden=:id');$q->execute(['id'=>$id]);$order=$q->fetch();if(!$order)throw new RuntimeException('La orden no existe.');if($role==='tecnico'&&$order['cc']!==$cc)throw new RuntimeException('La orden no está asignada a tu usuario.');if((int)$order['id_estado']>=4)throw new RuntimeException('No puedes registrar un diagnóstico nuevo en una orden finalizada o entregada.');
                $pdo->beginTransaction();$ins=$pdo->prepare('INSERT INTO diagnostico (descripcion_diag,estado_diag,cod_serial,id_orden) VALUES (:description,1,:serial,:order)');$ins->execute(['description'=>$description,'serial'=>$order['cod_serial'],'order'=>$id]);$diagnosisId=(int)$pdo->lastInsertId();
                if($solution>0){$pdo->prepare('INSERT INTO detalle_diag_solu (id_solucion,id_diagnostico) VALUES (:solution,:diagnosis)')->execute(['solution'=>$solution,'diagnosis'=>$diagnosisId]);}
                $pdo->prepare('INSERT INTO notificacion (mensaje,estado_noti,fecha_envio,cc,id_orden,tipo_noti) VALUES (:msg,0,NOW(),:cc,:order,"diagnostico")')->execute(['msg'=>'Se registró un diagnóstico para la orden #'.$id.'.','cc'=>$order['cliente'],'order'=>$id]);
                $pdo->commit();Flash::set('success','Diagnóstico registrado correctamente.');self::redirect('tecnico/orden_detalle',['id'=>$id]);
            }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e->getMessage();}
        }
        if($role==='tecnico'){$q=$pdo->prepare('SELECT o.id_orden,r.cod_serial FROM orden_trabajo o INNER JOIN reporte_dano r ON r.id_reporte=o.id_reporte WHERE o.cc=:cc AND o.id_estado NOT IN (4,5) ORDER BY o.fecha_inicio DESC');$q->execute(['cc'=>$cc]);$orders=$q->fetchAll();}
        else{$orders=$pdo->query('SELECT o.id_orden,r.cod_serial FROM orden_trabajo o INNER JOIN reporte_dano r ON r.id_reporte=o.id_reporte WHERE o.id_estado NOT IN (4,5) ORDER BY o.fecha_inicio DESC')->fetchAll();}
        $solutions=$pdo->query('SELECT s.id_solucion,ts.nom_solu,LEFT(s.descrip_solu,100) AS descripcion FROM solucion s INNER JOIN tipo_solucion ts ON ts.id_tip_solu=s.id_tip_solu ORDER BY ts.nom_solu')->fetchAll();
        $this->render('tecnico/diagnostico_real',['currentRole'=>$role,'currentView'=>$route,'pageTitle'=>'Registrar diagnóstico','pageDescription'=>'Documenta el hallazgo técnico asociado a una orden.','orders'=>$orders,'solutions'=>$solutions,'error'=>$error], 'panel');
    }

    public function clientOrders(string $route): void
    {
        $pdo=Database::connection();$rows=(new OrdenTrabajoModel($pdo))->ownedByClient((string)Auth::id());
        $this->render('cliente/ordenes_real',['currentRole'=>'cliente','currentView'=>$route,'pageTitle'=>$route==='cliente/seguimiento'?'Seguimiento de servicios':'Mis órdenes','pageDescription'=>'Consulta el estado de las solicitudes y órdenes de tus equipos.','rows'=>$rows], 'panel');
    }

    public function technicianOrders(string $route): void
    {
        $pdo=Database::connection();$rows=(new OrdenTrabajoModel($pdo))->assignedTo((string)Auth::id());
        $this->render('tecnico/ordenes_real',['currentRole'=>'tecnico','currentView'=>$route,'pageTitle'=>'Mis órdenes','pageDescription'=>'Órdenes asignadas para diagnóstico y mantenimiento.','rows'=>$rows], 'panel');
    }

    public function clientDiagnoses(string $route): void
    {
        $pdo=Database::connection();$stmt=$pdo->prepare('SELECT d.id_diagnostico,d.fecha_diag,d.descripcion_diag,d.cod_serial,d.id_orden,(SELECT GROUP_CONCAT(CONCAT(ts.nom_solu, ": ", s.descrip_solu) SEPARATOR " | ") FROM detalle_diag_solu dds INNER JOIN solucion s ON s.id_solucion=dds.id_solucion INNER JOIN tipo_solucion ts ON ts.id_tip_solu=s.id_tip_solu WHERE dds.id_diagnostico=d.id_diagnostico) AS soluciones FROM diagnostico d INNER JOIN equipo_electronico eq ON eq.cod_serial=d.cod_serial WHERE eq.cc=:cc ORDER BY d.fecha_diag DESC');$stmt->execute(['cc'=>Auth::id()]);$rows=$stmt->fetchAll();
        $this->render('cliente/diagnosticos_real',['currentRole'=>'cliente','currentView'=>$route,'pageTitle'=>'Diagnósticos y soluciones','pageDescription'=>'Consulta los informes técnicos de tus equipos.','rows'=>$rows], 'panel');
    }

    public function clientInvoices(string $route): void
    {
        $pdo=Database::connection();$stmt=$pdo->prepare('SELECT f.id_factura_ven,f.fecha_fac_ven,f.total_ven,o.id_orden,(SELECT COALESCE(SUM(p.valor_pago),0) FROM pago p WHERE p.id_factura_ven=f.id_factura_ven AND p.estado_pago="confirmado") AS pagado FROM factura_venta f INNER JOIN orden_trabajo o ON o.id_orden=f.id_orden INNER JOIN reporte_dano r ON r.id_reporte=o.id_reporte WHERE r.cc=:cc ORDER BY f.fecha_fac_ven DESC');$stmt->execute(['cc'=>Auth::id()]);$rows=$stmt->fetchAll();
        $this->render('cliente/facturas_real',['currentRole'=>'cliente','currentView'=>$route,'pageTitle'=>'Mis facturas','pageDescription'=>'Consulta los cobros y pagos asociados a tus servicios.','rows'=>$rows], 'panel');
    }

    public function technicianHistory(string $route): void
    {
        $pdo=Database::connection();$q=trim((string)($_GET['q']??''));$sql='SELECT h.fecha,h.cod_serial,h.observaciones,h.costo_total,h.id_orden,CONCAT(u.nom_usu," ",u.apellido_usu) AS tecnico FROM historial_mantenimiento h INNER JOIN usuario u ON u.cc=h.cc_tecnico WHERE h.cc_tecnico=:cc';$params=['cc'=>Auth::id()];
        if($q!==''){$sql.=' AND (h.cod_serial LIKE :q OR h.observaciones LIKE :q)';$params['q']='%'.$q.'%';}$sql.=' ORDER BY h.fecha DESC LIMIT 100';$stmt=$pdo->prepare($sql);$stmt->execute($params);$rows=$stmt->fetchAll();
        $this->render('tecnico/historial_real',['currentRole'=>'tecnico','currentView'=>$route,'pageTitle'=>'Historial por equipo','pageDescription'=>'Consulta intervenciones anteriores de los equipos.','rows'=>$rows,'search'=>$q], 'panel');
    }

    public function notifications(string $route): void
    {
        $pdo=Database::connection();
        if($_SERVER['REQUEST_METHOD']==='POST'){
            try{Csrf::requireValid();$id=(int)($_POST['id_noti']??0);$stmt=$pdo->prepare('UPDATE notificacion SET estado_noti=1,fecha_recibido=NOW() WHERE id_noti=:id AND cc=:cc');$stmt->execute(['id'=>$id,'cc'=>Auth::id()]);Flash::set('success','Notificación marcada como leída.');}
            catch(Throwable $e){Flash::set('danger',$e->getMessage());}self::redirect($route);
        }
        $stmt=$pdo->prepare('SELECT id_noti,mensaje,estado_noti,fecha_envio,id_orden,tipo_noti FROM notificacion WHERE cc=:cc ORDER BY fecha_envio DESC LIMIT 100');$stmt->execute(['cc'=>Auth::id()]);$rows=$stmt->fetchAll();
        $this->render('compartido/notificaciones_real',['currentRole'=>Auth::role(),'currentView'=>$route,'pageTitle'=>'Notificaciones','pageDescription'=>'Actualizaciones de tus solicitudes y órdenes.','rows'=>$rows], 'panel');
    }

    public function messages(string $route): void
    {
        $pdo = Database::connection();
        $role = Auth::role();
        $sender = (string) Auth::id();

        // Los mensajes privados no deben convertirse en un canal para consultar
        // usuarios de otras empresas u órdenes ajenas.
        if ($role === 'admin') {
            $recipientRule = 'u.cc <> :sender AND u.estado_usu = 1';
            $recipientParams = ['sender' => $sender];
        } elseif ($role === 'tecnico') {
            $recipientRule = 'u.cc <> :sender AND u.estado_usu = 1 AND (
                u.id_rol = 1 OR (u.id_rol = 4 AND EXISTS (
                    SELECT 1 FROM orden_trabajo o
                    INNER JOIN reporte_dano r ON r.id_reporte = o.id_reporte
                    WHERE o.cc = :sender_order AND r.cc = u.cc
                ))
            )';
            $recipientParams = ['sender' => $sender, 'sender_order' => $sender];
        } else {
            $recipientRule = 'u.cc <> :sender AND u.estado_usu = 1 AND (
                u.id_rol = 1 OR (u.id_rol = 2 AND EXISTS (
                    SELECT 1 FROM orden_trabajo o
                    INNER JOIN reporte_dano r ON r.id_reporte = o.id_reporte
                    WHERE r.cc = :sender_client AND o.cc = u.cc
                ))
            )';
            $recipientParams = ['sender' => $sender, 'sender_client' => $sender];
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                Csrf::requireValid();
                $to = trim((string) ($_POST['cc_destinatario'] ?? ''));
                $subject = trim((string) ($_POST['asunto'] ?? ''));
                $body = trim((string) ($_POST['contenido'] ?? ''));
                if ($to === '' || $subject === '' || $body === '') {
                    throw new InvalidArgumentException('Completa destinatario, asunto y mensaje.');
                }
                if (strlen($subject) > 600 || strlen($body) > 40000) {
                    throw new InvalidArgumentException('El asunto o el mensaje superan el tamaño permitido.');
                }
                $check = $pdo->prepare('SELECT 1 FROM usuario u WHERE u.cc = :recipient AND ' . $recipientRule . ' LIMIT 1');
                $check->execute(['recipient' => $to] + $recipientParams);
                if (!$check->fetchColumn()) {
                    throw new RuntimeException('No puedes enviar mensajes a ese usuario. Solo puedes contactar a administración y a las personas vinculadas con tus órdenes.');
                }
                $insert = $pdo->prepare('INSERT INTO mensaje (cc_remitente, cc_destinatario, asunto, contenido, fecha_envio, estado_mensaje) VALUES (:from, :to, :subject, :body, NOW(), "enviado")');
                $insert->execute(['from' => $sender, 'to' => $to, 'subject' => $subject, 'body' => $body]);
                Flash::set('success', 'Mensaje enviado.');
            } catch (Throwable $e) {
                Flash::set('danger', $e->getMessage());
            }
            self::redirect($route);
        }

        $pdo->prepare('UPDATE mensaje SET estado_mensaje = "leido", fecha_lectura = NOW() WHERE cc_destinatario = :cc AND estado_mensaje = "enviado"')->execute(['cc' => $sender]);
        $stmt = $pdo->prepare('SELECT m.id_mensaje, m.cc_remitente, m.cc_destinatario, m.asunto, m.contenido, m.fecha_envio, m.estado_mensaje, CONCAT(a.nom_usu, " ", a.apellido_usu) AS remitente, CONCAT(b.nom_usu, " ", b.apellido_usu) AS destinatario FROM mensaje m INNER JOIN usuario a ON a.cc = m.cc_remitente INNER JOIN usuario b ON b.cc = m.cc_destinatario WHERE m.cc_remitente = :cc1 OR m.cc_destinatario = :cc2 ORDER BY m.fecha_envio DESC LIMIT 100');
        $stmt->execute(['cc1' => $sender, 'cc2' => $sender]);
        $rows = $stmt->fetchAll();

        $people = $pdo->prepare('SELECT u.cc, CONCAT(u.nom_usu, " ", u.apellido_usu, " · ", r.nom_rol) AS label FROM usuario u INNER JOIN rol r ON r.id_rol = u.id_rol WHERE ' . $recipientRule . ' ORDER BY u.nom_usu');
        $people->execute($recipientParams);
        $this->render('compartido/mensajes_real', [
            'currentRole' => $role,
            'currentView' => $route,
            'pageTitle' => 'Mensajes',
            'pageDescription' => 'Comunicación entre cliente, técnico y administración.',
            'rows' => $rows,
            'people' => $people->fetchAll(),
        ], 'panel');
    }
}
