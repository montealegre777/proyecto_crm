<?php
declare(strict_types=1);

final class UsuarioModel extends Model
{
    public function findByEmail(string $email): ?array
    {
        return $this->findOne('SELECT u.cc,u.nom_usu,u.apellido_usu,u.correo_usu,u.contra,u.estado_usu,u.id_rol,r.codigo_rol,r.nom_rol FROM usuario u INNER JOIN rol r ON r.id_rol=u.id_rol WHERE u.correo_usu=:email LIMIT 1',['email'=>trim($email)]);
    }

    public function activeTechnicians(): array
    {
        return $this->findAll('SELECT cc,CONCAT(nom_usu," ",apellido_usu) AS nombre FROM usuario WHERE id_rol=2 AND estado_usu=1 ORDER BY nom_usu');
    }
}
