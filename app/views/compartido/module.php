<div class="row g-4">
  <?php if (!empty($definition['fields']) && (!empty($definition['create']) || !empty($editRecord))): ?>
  <div class="col-12 col-xl-4">
    <section class="surface-card form-card">
      <div class="card-heading"><div><span class="eyebrow"><?= $editRecord ? 'ACTUALIZAR REGISTRO' : 'NUEVO REGISTRO' ?></span><h2><?= $editRecord ? 'Editar información' : 'Agregar registro' ?></h2><p><?= e($definition['description']) ?></p></div><span class="heading-icon"><i class="bi bi-pencil-square"></i></span></div>
      <form method="post" action="<?= e(url($currentView)) ?>" class="needs-validation" novalidate>
        <?= csrf_field() ?><input type="hidden" name="_action" value="save"><input type="hidden" name="_id" value="<?= e($editRecord[$definition['pk']] ?? '') ?>">
        <?php foreach ($definition['fields'] as $field): $name=$field['name']; if ($editRecord && $name===$definition['pk']) continue; $value=$editRecord[$name]??''; $type=$field['type']??'text'; ?>
          <div class="mb-3"><label class="form-label" for="field_<?= e($name) ?>"><?= e($field['label']) ?><?= !empty($field['required'])?' *':'' ?></label>
            <?php if ($type==='select'): ?>
              <select class="form-select" id="field_<?= e($name) ?>" name="<?= e($name) ?>" <?= !empty($field['required'])?'required':'' ?>><option value="">Selecciona...</option>
                <?php $options=$field['options']??($lookups[$field['lookup']??'']??[]); foreach($options as $option): $ov=is_array($option)?($option['id']??''):$option; $ol=is_array($option)?($option['label']??$ov):$option; ?><option value="<?= e($ov) ?>" <?= (string)$value===(string)$ov?'selected':'' ?>><?= e($ol) ?></option><?php endforeach; ?>
              </select>
            <?php elseif ($type==='textarea'): ?><textarea class="form-control" id="field_<?= e($name) ?>" name="<?= e($name) ?>" rows="3" <?= !empty($field['required'])?'required':'' ?>><?= e($value) ?></textarea>
            <?php else: ?><input class="form-control" id="field_<?= e($name) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>" value="<?= $type==='password'?'':e($value) ?>" <?= (!empty($field['required']) || (!$editRecord && $type==='password'))?'required':'' ?> <?= isset($field['min'])?'min="'.e($field['min']).'"':'' ?> <?= isset($field['step'])?'step="'.e($field['step']).'"':'' ?> placeholder="<?= $type==='password' && $editRecord?'Dejar vacío para conservar':'' ?>">
            <?php endif; ?>
            <?php if(!empty($field['help'])): ?><div class="form-text"><?= e($field['help']) ?></div><?php endif; ?><div class="invalid-feedback">Revisa este campo.</div>
          </div>
        <?php endforeach; ?>
        <div class="d-flex flex-wrap gap-2"><button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle me-1"></i><?= $editRecord?'Guardar cambios':'Crear registro' ?></button><?php if($editRecord): ?><a class="btn btn-light" href="<?= e(url($currentView)) ?>">Cancelar</a><?php endif; ?></div>
      </form>
    </section>
  </div>
  <?php endif; ?>
  <div class="col-12 <?= !empty($definition['fields']) && (!empty($definition['create']) || !empty($editRecord))?'col-xl-8':'' ?>">
    <section class="surface-card table-card">
      <div class="card-heading"><div><span class="eyebrow">BASE DE DATOS</span><h2><?= e($definition['title']) ?></h2><p><?= e($definition['description']) ?></p></div><span class="count-pill"><?= (int)$pagination['total'] ?> registros</span></div>
      <form method="get" action="<?= e(url($currentView)) ?>" class="table-toolbar"><div class="search-field flex-grow-1"><i class="bi bi-search"></i><input type="search" class="form-control" name="q" value="<?= e($search) ?>" placeholder="Buscar por nombre, código o descripción..."></div><button class="btn btn-outline-secondary btn-sm" type="submit">Buscar</button><?php if($search!==''): ?><a class="btn btn-light btn-sm" href="<?= e(url($currentView)) ?>">Limpiar</a><?php endif; ?></form>
      <div class="table-responsive"><table class="table align-middle data-table"><thead><tr><?php foreach($definition['columns'] as $column): ?><th><?= e($column['label']) ?></th><?php endforeach; ?><?php if(!empty($definition['update']) || !empty($definition['soft_delete'])): ?><th class="text-end">Acciones</th><?php endif; ?></tr></thead><tbody>
        <?php foreach($rows as $row): ?><tr><?php foreach($definition['columns'] as $column): $value=$row[$column['key']]??''; ?><td><?php if(($column['type']??'')==='money'): ?><strong><?= e(money($value)) ?></strong><?php elseif(($column['type']??'')==='status'): ?><span class="status-badge"><span></span><?= e($value) ?></span><?php else: ?><?= e($value) ?><?php endif; ?></td><?php endforeach; ?>
          <?php if(!empty($definition['update']) || !empty($definition['soft_delete'])): ?><td class="text-end"><div class="table-actions">
            <?php if(!empty($definition['update'])): $id=$row[$definition['pk']]??''; ?><a class="icon-action" title="Editar" href="<?= e(url($currentView).'?edit='.urlencode((string)$id)) ?>"><i class="bi bi-pencil"></i></a><?php endif; ?>
            <?php if(!empty($definition['soft_delete'])): ?><form method="post" action="<?= e(url($currentView)) ?>" onsubmit="return confirm('¿Deseas desactivar este registro? Se conservará el historial relacionado.');" class="d-inline"><?= csrf_field() ?><input type="hidden" name="_action" value="delete"><input type="hidden" name="id" value="<?= e($row[$definition['pk']]??'') ?>"><input type="hidden" name="confirm_delete" value="1"><button class="icon-action danger" title="Desactivar" type="submit"><i class="bi bi-person-x"></i></button></form><?php endif; ?>
          </div></td><?php endif; ?></tr><?php endforeach; ?>
        <?php if(!$rows): ?><tr><td colspan="<?= count($definition['columns'])+(!empty($definition['update'])||!empty($definition['soft_delete'])?1:0) ?>" class="empty-state">No se encontraron registros.</td></tr><?php endif; ?>
      </tbody></table></div>
      <?php if($pagination['pages']>1): ?><nav class="d-flex justify-content-between align-items-center mt-3" aria-label="Paginación"><small class="text-muted">Página <?= (int)$pagination['page'] ?> de <?= (int)$pagination['pages'] ?></small><div class="btn-group btn-group-sm"><?php for($i=1;$i<=$pagination['pages'];$i++): ?><a class="btn <?= $i===$pagination['page']?'btn-primary':'btn-outline-secondary' ?>" href="<?= e(url($currentView).'?'.http_build_query(array_filter(['q'=>$search,'page'=>$i]))) ?>"><?= $i ?></a><?php endfor; ?></div></nav><?php endif; ?>
    </section>
  </div>
</div>
