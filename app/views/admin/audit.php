<h1>Jurnal</h1>
<p class="muted">Autentificări și modificări importante. Jurnalul nu conține parole și nici conținutul solicitărilor.</p>
<div class="tablewrap"><table class="table">
  <thead><tr><th scope="col">Când</th><th scope="col">Cine</th><th scope="col">Acțiune</th><th scope="col">Detalii</th><th scope="col">IP</th></tr></thead>
  <tbody>
<?php foreach ($rows as $a): ?>
    <tr><td><?= e(fmt_date($a['created_at'], true)) ?></td><td><?= e($a['user_label'] ?: 'sistem') ?></td><td><?= e(str_replace('_', ' ', $a['action'])) ?></td><td><?= e(trim(($a['entity'] ? $a['entity'] . ($a['entity_id'] ? ' #' . $a['entity_id'] : '') . ' ' : '') . $a['details'])) ?></td><td><?= e($a['ip']) ?></td></tr>
<?php endforeach; ?>
  </tbody>
</table></div>
<?php if ($pages > 1): ?>
<nav class="pager" aria-label="Pagini">
<?php if ($page > 1): ?><a class="btn" href="<?= e(url('admin/audit') . '?p=' . ($page - 1)) ?>">Mai noi</a><?php endif; ?>
  <span>Pagina <?= $page ?> din <?= $pages ?></span>
<?php if ($page < $pages): ?><a class="btn" href="<?= e(url('admin/audit') . '?p=' . ($page + 1)) ?>">Mai vechi</a><?php endif; ?>
</nav>
<?php endif; ?>
