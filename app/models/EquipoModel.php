<?php
declare(strict_types=1);

final class EquipoModel extends Model
{
    public function ownedBy(string $cc): array
    {
        return $this->findAll('SELECT cod_serial,marca,ram,almacenamiento FROM equipo_electronico WHERE cc=:cc AND estado_equi=1 ORDER BY marca',['cc'=>$cc]);
    }

    public function belongsTo(string $serial,string $cc): bool
    {
        return (bool)$this->execute('SELECT 1 FROM equipo_electronico WHERE cod_serial=:serial AND cc=:cc AND estado_equi=1',['serial'=>$serial,'cc'=>$cc])->fetchColumn();
    }
}
