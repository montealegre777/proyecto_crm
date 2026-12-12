<?php
declare(strict_types=1);

final class CatalogController extends Controller
{
    public function index(string $route): void
    {
        $pdo=Database::connection();
        $catalogs=[
            'Estados'=>$pdo->query('SELECT id_estado AS id,nom_estado AS nombre FROM estado ORDER BY id_estado')->fetchAll(),
            'Prioridades'=>$pdo->query('SELECT id_prioridad AS id,nom_prioridad AS nombre,nivel_prioridad AS nivel,tiempo_respuesta FROM prioridad ORDER BY nivel_prioridad')->fetchAll(),
            'Tipos de equipo'=>$pdo->query('SELECT id_tip_equi AS id,nom_tip AS nombre FROM tipo_equi_elec ORDER BY nom_tip')->fetchAll(),
            'Categorías de producto'=>$pdo->query('SELECT id_categoria AS id,nom_categoria AS nombre FROM categoria ORDER BY nom_categoria')->fetchAll(),
            'Métodos de pago'=>$pdo->query('SELECT id_metodo AS id,nom_met AS nombre FROM metodo_pago ORDER BY nom_met')->fetchAll(),
            'Tipos de solución'=>$pdo->query('SELECT id_tip_solu AS id,nom_solu AS nombre,valor_solu AS valor FROM tipo_solucion ORDER BY nom_solu')->fetchAll(),
            'Tipos de reporte'=>$pdo->query('SELECT tr.id_tip_report AS id,tr.nom_report AS nombre,p.nom_prioridad AS prioridad FROM tipo_reporte_dano tr INNER JOIN prioridad p ON p.id_prioridad=tr.id_prioridad ORDER BY tr.nom_report')->fetchAll(),
        ];
        $this->render('admin/catalogos_real',['currentRole'=>'admin','currentView'=>$route,'pageTitle'=>'Catálogos','pageDescription'=>'Consulta los valores de referencia utilizados por los formularios.','catalogs'=>$catalogs],'panel');
    }
}
