<?php
declare(strict_types=1);

final class ModuleRepository extends Model
{
    public function paginate(array $definition, string $search, int $page, int $perPage = 15): array
    {
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;
        [$whereSql, $params] = $this->whereFor($definition, $search);
        $from = $definition['from'] ?? $definition['table'];
        $group = !empty($definition['group']) ? ' GROUP BY ' . $definition['group'] : '';
        $order = $definition['order'] ?? $definition['pk'];

        if ($group !== '') {
            $countSql = 'SELECT COUNT(*) FROM (SELECT 1 FROM ' . $from . $whereSql . $group . ') count_rows';
        } else {
            $countSql = 'SELECT COUNT(*) FROM ' . $from . $whereSql;
        }
        $count = (int) $this->execute($countSql, $params)->fetchColumn();
        $sql = 'SELECT ' . $definition['select'] . ' FROM ' . $from . $whereSql . $group . ' ORDER BY ' . $order . ' LIMIT :limit OFFSET :offset';
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) $stmt->bindValue(':' . ltrim((string) $key, ':'), $value);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return ['rows'=>$stmt->fetchAll(),'total'=>$count,'page'=>$page,'per_page'=>$perPage,'pages'=>max(1,(int) ceil($count/$perPage))];
    }

    private function whereFor(array $definition, string $search): array
    {
        $parts = [];
        $params = $definition['params'] ?? [];
        if (!empty($definition['where'])) $parts[] = '(' . $definition['where'] . ')';
        if ($search !== '' && !empty($definition['search'])) {
            $searchParts = [];
            foreach ($definition['search'] as $index => $column) {
                $key = 'search_' . $index;
                $searchParts[] = $column . ' LIKE :' . $key;
                $params[$key] = '%' . $search . '%';
            }
            $parts[] = '(' . implode(' OR ', $searchParts) . ')';
        }
        return [$parts ? ' WHERE ' . implode(' AND ', $parts) : '', $params];
    }

    public function findForEdit(array $definition, string $id): ?array
    {
        $table = $definition['table'];
        $pk = $definition['pk'];
        $params = ['id'=>$id];
        $where = "`{$pk}` = :id";
        $scopeSql = '';
        $scopeParams = $definition['params'] ?? [];
        if (!empty($definition['where'])) {
            $scopeSql .= ' AND `' . $pk . '` IN (SELECT DISTINCT `' . $pk . '` FROM ' . ($definition['from'] ?? $table) . ' WHERE (' . $definition['where'] . '))';
        }
        if (!empty($definition['own_column'])) {
            $scopeSql .= ' AND `' . $definition['own_column'] . '` = :owner';
            $params['owner'] = Auth::id();
        }
        $params = array_merge($params, $scopeParams);
        return $this->findOne("SELECT * FROM `{$table}` WHERE {$where}{$scopeSql} LIMIT 1", $params);
    }

    public function save(array $definition, array $input, ?string $id = null): void
    {
        $table = $definition['table'];
        $pk = $definition['pk'];
        $allowed = [];
        foreach ($definition['fields'] as $field) $allowed[$field['name']] = $field;
        $values = [];
        foreach ($allowed as $name => $field) {
            if (!array_key_exists($name, $input)) continue;
            $value = is_string($input[$name]) ? trim($input[$name]) : $input[$name];
            if ($value === '' && empty($field['required'])) $value = null;
            if (!empty($field['required']) && ($value === null || $value === '')) {
                if ($field['type'] === 'password' && $id !== null) continue;
                throw new InvalidArgumentException('El campo "' . $field['label'] . '" es obligatorio.');
            }
            if ($field['type'] === 'email' && $value !== null && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('El correo electrónico no tiene un formato válido.');
            }
            if ($field['type'] === 'password') {
                if ($value === null || $value === '') continue;
                if (strlen((string) $value) < 10) throw new InvalidArgumentException('La contraseña debe tener al menos 10 caracteres.');
                $value = password_hash((string) $value, PASSWORD_ARGON2ID);
                if ($name === 'contra') $values['debe_cambiar_contra'] = 0;
            }
            $values[$name] = $value;
        }
        foreach (($definition['fixed'] ?? []) as $name => $value) $values[$name] = $value;
        if (isset($values['contra']) && !str_starts_with((string) $values['contra'], '$argon2')) {
            throw new RuntimeException('No fue posible generar el hash seguro de la contraseña.');
        }
        if (!$values) throw new InvalidArgumentException('No hay datos para guardar.');

        if ($id === null) {
            if (isset($allowed['contra']) && !isset($values['contra'])) throw new InvalidArgumentException('Debes definir una contraseña inicial.');
            $columns = array_keys($values);
            $quoted = array_map(static fn($c) => '`' . $c . '`', $columns);
            $placeholders = array_map(static fn($c) => ':' . $c, $columns);
            $sql = 'INSERT INTO `' . $table . '` (' . implode(',', $quoted) . ') VALUES (' . implode(',', $placeholders) . ')';
            $this->execute($sql, $values);
            return;
        }

        if ($pk === 'cc' && $table === 'usuario') {
            // El documento identifica de manera permanente a la cuenta.
            unset($values['cc']);
        }
        if (!$values) throw new InvalidArgumentException('No hay cambios para guardar.');
        $set = [];
        foreach (array_keys($values) as $column) $set[] = '`' . $column . '` = :' . $column;
        $params = $values + ['_id'=>$id];
        $where = "`{$pk}` = :_id";
        if (!empty($definition['where'])) {
            $where .= ' AND `' . $pk . '` IN (SELECT DISTINCT `' . $pk . '` FROM ' . ($definition['from'] ?? $table) . ' WHERE (' . $definition['where'] . '))';
            $params = array_merge($params, $definition['params'] ?? []);
        }
        if (!empty($definition['own_column'])) {
            $where .= ' AND `' . $definition['own_column'] . '` = :_owner';
            $params['_owner'] = Auth::id();
        }
        $stmt = $this->execute('UPDATE `' . $table . '` SET ' . implode(',', $set) . ' WHERE ' . $where, $params);
        if ($stmt->rowCount() === 0 && !$this->findForEdit($definition, $id)) {
            throw new RuntimeException('El registro no existe o no pertenece a este módulo.');
        }
    }

    public function deactivate(array $definition, string $id): void
    {
        $column = $definition['soft_delete'] ?? null;
        if (!$column) throw new RuntimeException('Este tipo de registro no se elimina desde el panel para preservar la integridad histórica.');
        $table = $definition['table'];
        $pk = $definition['pk'];
        $sql = "UPDATE `{$table}` SET `{$column}` = 0 WHERE `{$pk}` = :id";
        $params = ['id'=>$id];
        if (!empty($definition['where'])) {
            $sql .= ' AND `' . $pk . '` IN (SELECT DISTINCT `' . $pk . '` FROM ' . ($definition['from'] ?? $table) . ' WHERE (' . $definition['where'] . '))';
            $params = array_merge($params, $definition['params'] ?? []);
        }
        if (!empty($definition['own_column'])) {
            $sql .= ' AND `' . $definition['own_column'] . '` = :owner';
            $params['owner'] = Auth::id();
        }
        $stmt = $this->execute($sql, $params);
        if ($stmt->rowCount() === 0) throw new RuntimeException('El registro no existe o no pertenece a este módulo.');
    }
}
