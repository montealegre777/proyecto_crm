<?php
declare(strict_types=1);

final class FacturaModel extends Model
{
    public function totalOrden(int $idOrden): float
    {
        $stmt=$this->execute('SELECT COALESCE((SELECT SUM(cantidad*precio_unitario) FROM detalle_orden_tip_servicio WHERE id_orden=:id1),0)+COALESCE((SELECT SUM(cantidad*precio_unitario) FROM detalle_orden_producto WHERE id_orden=:id2),0)',['id1'=>$idOrden,'id2'=>$idOrden]);
        return (float)$stmt->fetchColumn();
    }
}
