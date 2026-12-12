<section class="surface-card table-card">
  <div class="card-heading">
    <div><span class="eyebrow">TRAZABILIDAD TÉCNICA</span><h2>Historial de intervenciones</h2><p>Se muestran los mantenimientos y cambios de estado registrados por tu usuario.</p></div>
    <span class="count-pill"><?= count($rows) ?> registros</span>
  </div>
  <form method="get" action="<?= e(url($currentView)) ?>" class="table-toolbar">
    <div class="search-field flex-grow-1"><i class="bi bi-search"></i><input type="search" name="q" class="form-control" value="<?= e($search ?? '') ?>" placeholder="Buscar por serial o descripción..."></div>
    <button class="btn btn-outline-secondary btn-sm" type="submit">Buscar</button>
    <?php if (!empty($search)): ?><a class="btn btn-light btn-sm" href="<?= e(url($currentView)) ?>">Limpiar</a><?php endif; ?>
  </form>
  <div class="table-responsive"><table class="table align-middle data-table">
    <thead><tr><th>Fecha</th><th>Equipo</th><th>Orden</th><th>Observaciones</th><th>Costo registrado</th><th>Técnico</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $row): ?>
        <tr><td><?= e(date_label($row['fecha'], true)) ?></td><td><strong><?= e($row['cod_serial']) ?></strong></td><td><?= $row['id_orden'] ? '#'.(int)$row['id_orden'] : '—' ?></td><td><?= e($row['observaciones']) ?></td><td><?= e(money($row['costo_total'])) ?></td><td><?= e($row['tecnico']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="6" class="empty-state">Todavía no tienes intervenciones en el historial.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>
