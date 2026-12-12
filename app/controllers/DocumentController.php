<?php
declare(strict_types=1);

final class DocumentController extends Controller
{
    public function index(string $route): void
    {
        $pdo=Database::connection();$error=null;
        $uploadDir=dirname(__DIR__,2).'/storage/uploads';
        if(!is_dir($uploadDir) && !mkdir($uploadDir,0770,true) && !is_dir($uploadDir)) throw new RuntimeException('No fue posible crear el directorio privado de documentos.');
        if($_SERVER['REQUEST_METHOD']==='POST'){
            try{Csrf::requireValid();if(empty($_FILES['archivo'])||$_FILES['archivo']['error']!==UPLOAD_ERR_OK)throw new RuntimeException('Selecciona un archivo válido.');
                $file=$_FILES['archivo'];if($file['size']>8*1024*1024)throw new RuntimeException('El archivo supera el límite de 8 MB.');
                $finfo=new finfo(FILEINFO_MIME_TYPE);$mime=$finfo->file($file['tmp_name']);$allowed=['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png','text/plain'=>'txt'];if(!isset($allowed[$mime]))throw new RuntimeException('Formato no permitido. Usa PDF, JPG, PNG o TXT.');
                $serial=trim((string)($_POST['cod_serial']??''));$orderId=trim((string)($_POST['id_orden']??''));$description=trim((string)($_POST['descripcion']??''));$visible=isset($_POST['visible_cliente'])?1:0;
                $orderInfo=null;
                if($serial!==''){$q=$pdo->prepare('SELECT cc FROM equipo_electronico WHERE cod_serial=:serial');$q->execute(['serial'=>$serial]);$teamOwner=$q->fetchColumn();if(!$teamOwner)throw new InvalidArgumentException('El serial del equipo no existe.');}
                if($orderId!==''){$q=$pdo->prepare('SELECT r.cc AS cliente,r.cod_serial FROM orden_trabajo o INNER JOIN reporte_dano r ON r.id_reporte=o.id_reporte WHERE o.id_orden=:id');$q->execute(['id'=>(int)$orderId]);$orderInfo=$q->fetch();if(!$orderInfo)throw new InvalidArgumentException('La orden indicada no existe.');if($serial!=='' && $serial!==$orderInfo['cod_serial'])throw new InvalidArgumentException('El equipo seleccionado no corresponde a esa orden.');if($serial==='' )$serial=(string)$orderInfo['cod_serial'];if(isset($teamOwner) && $teamOwner!==$orderInfo['cliente'])throw new InvalidArgumentException('El equipo y la orden pertenecen a clientes diferentes.');}
                $stored=bin2hex(random_bytes(16)).'.'.$allowed[$mime];$fullPath=$uploadDir.'/'.$stored;if(!move_uploaded_file($file['tmp_name'],$fullPath))throw new RuntimeException('No fue posible almacenar el archivo.');
                try {
                    $stmt=$pdo->prepare('INSERT INTO documento (nombre_original,ruta_archivo,mime_type,tamano_bytes,descripcion,cc_subio,cod_serial,id_orden,visible_cliente) VALUES (:name,:path,:mime,:size,:description,:cc,:serial,:order,:visible)');
                    $stmt->execute(['name'=>substr(basename((string)$file['name']),0,255),'path'=>'storage/uploads/'.$stored,'mime'=>$mime,'size'=>(int)$file['size'],'description'=>$description?:null,'cc'=>Auth::id(),'serial'=>$serial?:null,'order'=>$orderId!==''?(int)$orderId:null,'visible'=>$visible]);
                } catch(Throwable $dbError) { if(is_file($fullPath)) @unlink($fullPath); throw $dbError; }
                Flash::set('success','Documento cargado en almacenamiento privado.');self::redirect($route);
            }catch(Throwable $e){$error=$e->getMessage();}
        }
        $rows=$pdo->query('SELECT d.id_documento,d.nombre_original,d.mime_type,d.tamano_bytes,d.fecha_subida,d.visible_cliente,d.cod_serial,d.id_orden,CONCAT(u.nom_usu," ",u.apellido_usu) AS subio FROM documento d INNER JOIN usuario u ON u.cc=d.cc_subio ORDER BY d.fecha_subida DESC LIMIT 100')->fetchAll();
        $this->render('admin/documentos_real',['currentRole'=>'admin','currentView'=>$route,'pageTitle'=>'Gestión documental','pageDescription'=>'Almacena informes y evidencias de mantenimiento fuera del directorio público.','rows'=>$rows,'error'=>$error],'panel');
    }
    public function client(string $route): void
    {
        $pdo=Database::connection();
        $stmt=$pdo->prepare('SELECT DISTINCT d.id_documento,d.nombre_original,d.mime_type,d.fecha_subida,d.descripcion,d.cod_serial,d.id_orden FROM documento d LEFT JOIN equipo_electronico e ON e.cod_serial=d.cod_serial LEFT JOIN orden_trabajo o ON o.id_orden=d.id_orden LEFT JOIN reporte_dano r ON r.id_reporte=o.id_reporte WHERE d.visible_cliente=1 AND (e.cc=:cc1 OR r.cc=:cc2) ORDER BY d.fecha_subida DESC');
        $stmt->execute(['cc1'=>Auth::id(),'cc2'=>Auth::id()]);
        $rows=$stmt->fetchAll();
        $this->render('cliente/documentos_real',['currentRole'=>'cliente','currentView'=>$route,'pageTitle'=>'Mis documentos','pageDescription'=>'Informes y archivos compartidos por el equipo de mantenimiento.','rows'=>$rows],'panel');
    }

    public function download(string $route): void
    {
        $id=(int)($_GET['id']??0); if($id<1){self::renderError(404);return;}
        $pdo=Database::connection();
        $stmt=$pdo->prepare('SELECT d.*,e.cc AS equipo_cliente,o.cc AS orden_tecnico,r.cc AS orden_cliente FROM documento d LEFT JOIN equipo_electronico e ON e.cod_serial=d.cod_serial LEFT JOIN orden_trabajo o ON o.id_orden=d.id_orden LEFT JOIN reporte_dano r ON r.id_reporte=o.id_reporte WHERE d.id_documento=:id LIMIT 1');
        $stmt->execute(['id'=>$id]);$doc=$stmt->fetch();if(!$doc){self::renderError(404);return;}
        $role=Auth::role();$allowed=$role==='admin';
        if($role==='tecnico')$allowed=($doc['cc_subio']===Auth::id())||($doc['orden_tecnico']===Auth::id());
        if($role==='cliente')$allowed=(int)$doc['visible_cliente']===1 && (($doc['equipo_cliente']===Auth::id())||($doc['orden_cliente']===Auth::id()));
        if(!$allowed){self::renderError(403);return;}
        $relative=(string)$doc['ruta_archivo'];
        if(!str_starts_with($relative,'storage/uploads/')){self::renderError(404);return;}
        $root=realpath(dirname(__DIR__,2).'/storage/uploads');$file=realpath(dirname(__DIR__,2).'/'.$relative);
        if(!$root||!$file||!str_starts_with($file,$root.DIRECTORY_SEPARATOR)||!is_file($file)){self::renderError(404);return;}
        $name=str_replace(["\r","\n",'"'],'_',basename((string)$doc['nombre_original']));
        header('Content-Type: '.(string)$doc['mime_type']);header('Content-Length: '.(string)filesize($file));header('Content-Disposition: attachment; filename="download"; filename*=UTF-8\'\''.rawurlencode($name));header('X-Content-Type-Options: nosniff');
        readfile($file);exit;
    }

}
