<?php
declare(strict_types=1);

final class NotificacionModel extends Model
{
    public function forUser(string $cc): array
    {
        return $this->findAll('SELECT id_noti,mensaje,estado_noti,fecha_envio,id_orden,tipo_noti FROM notificacion WHERE cc=:cc ORDER BY fecha_envio DESC LIMIT 100',['cc'=>$cc]);
    }
}
