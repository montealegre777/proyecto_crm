<?php
declare(strict_types=1);

final class InventarioModel extends Model
{
    public function activeProducts(): array
    {
        return $this->findAll('SELECT id_producto,nom_pro,cantidad_pro,precio_pro FROM producto WHERE estado_pro=1 AND cantidad_pro>0 ORDER BY nom_pro');
    }

    public function lowStock(): array
    {
        return $this->findAll('SELECT id_producto,nom_pro,cantidad_pro,stock_minimo FROM producto WHERE estado_pro=1 AND cantidad_pro<=stock_minimo ORDER BY cantidad_pro');
    }
}
