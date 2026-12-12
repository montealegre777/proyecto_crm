<?php
declare(strict_types=1);

final class OrdenTrabajoModel extends Model
{
    public function assignedTo(string $cc): array
    {
        return $this->findAll('SELECT o.id_orden,o.fecha_inicio,o.descripcion_orden,es.nom_estado AS estado,r.cod_serial,eq.marca,CONCAT(c.nom_usu," ",c.apellido_usu) AS cliente FROM orden_trabajo o INNER JOIN estado es ON es.id_estado=o.id_estado INNER JOIN reporte_dano r ON r.id_reporte=o.id_reporte INNER JOIN equipo_electronico eq ON eq.cod_serial=r.cod_serial INNER JOIN usuario c ON c.cc=r.cc WHERE o.cc=:cc ORDER BY o.fecha_inicio DESC',['cc'=>$cc]);
    }

    public function ownedByClient(string $cc): array
    {
        return $this->findAll('SELECT r.id_reporte,r.fecha_inicio,r.descripcion_reporte,eq.cod_serial,eq.marca,tr.nom_report AS tipo,es.nom_estado AS estado,o.id_orden FROM reporte_dano r INNER JOIN equipo_electronico eq ON eq.cod_serial=r.cod_serial INNER JOIN tipo_reporte_dano tr ON tr.id_tip_report=r.id_tip_report INNER JOIN estado es ON es.id_estado=r.id_estado LEFT JOIN orden_trabajo o ON o.id_reporte=r.id_reporte WHERE r.cc=:cc ORDER BY r.fecha_inicio DESC',['cc'=>$cc]);
    }
}
