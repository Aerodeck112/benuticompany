<?php use Benuti\Requests; $active = array_filter($f, static fn ($v) => $v !== ''); ?>
<div class="head"><h1>Solicitări</h1><a class="btn btn--primary" href="<?= e(url('admin/requests/new')) ?>">Adaugă solicitare</a></div>
<form method="get" action="<?= e(url('admin/requests')) ?>" class="filters">
  <div class="field field--grow"><label for="f-q">Caută</label><input id="f-q" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Referință, firmă, nume, telefon sau e-mail"></div>
  <details class="filters__more"<?= array_diff_key($active, ['q' => 1]) ? ' open' : '' ?>>
    <summary>Filtre<?= ($n = count(array_diff_key($active, ['q' => 1]))) ? ' (' . $n . ')' : '' ?></summary>
    <div class="filters__grid">
      <div class="field"><label for="f-status">Stare</label><select id="f-status" name="status"><option value="">Toate</option><option value="open"<?= $f['status'] === 'open' ? ' selected' : '' ?>>Deschise</option><?php foreach (Requests::STATUSES as $k => $v): ?><option value="<?= $k ?>"<?= $f['status'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="f-type">Tip</label><select id="f-type" name="type"><option value="">Toate</option><?php foreach (Requests::TYPES as $k => $v): ?><option value="<?= $k ?>"<?= $f['type'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="f-assigned">Responsabil</label><select id="f-assigned" name="assigned"><option value="">Oricine</option><option value="none"<?= $f['assigned'] === 'none' ? ' selected' : '' ?>>Nealocate</option><?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>"<?= $f['assigned'] === (string) $u['id'] ? ' selected' : '' ?>><?= e($u['name']) ?><?= $u['active'] ? '' : ' (inactiv)' ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="f-lc">Țară încărcare</label><select id="f-lc" name="load_country"><option value="">Oricare</option><?php foreach ($countries as $k => $v): ?><option value="<?= $k ?>"<?= $f['load_country'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="f-uc">Țară descărcare</label><select id="f-uc" name="unload_country"><option value="">Oricare</option><?php foreach ($countries as $k => $v): ?><option value="<?= $k ?>"<?= $f['unload_country'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="f-from">Primite de la</label><input id="f-from" type="date" name="from" value="<?= e($f['from']) ?>"></div>
      <div class="field"><label for="f-to">Până la</label><input id="f-to" type="date" name="to" value="<?= e($f['to']) ?>"></div>
      <label class="check"><input type="checkbox" name="due" value="1"<?= $f['due'] ? ' checked' : '' ?>> Doar reveniri scadente</label>
    </div>
  </details>
  <div class="filters__actions"><button class="btn btn--primary" type="submit">Aplică</button><?php if ($active): ?> <a class="btn" href="<?= e(url('admin/requests')) ?>">Șterge filtrele</a><?php endif; ?></div>
</form>
<div class="head head--sub">
  <p><?= (int) $total ?> <?= $total === 1 ? 'solicitare' : 'solicitări' ?><?= $active ? ' pentru filtrele alese' : '' ?></p>
<?php if ($canExport && $total): ?>
  <a class="btn" href="<?= e(url('admin/requests/export') . ($query ? '?' . $query : '')) ?>">Exportă CSV</a>
<?php endif; ?>
</div>
<?php if (!$rows): ?>
<section class="card empty"><h2>Nicio solicitare găsită</h2><p><?= $active ? 'Nimic nu corespunde filtrelor. Încercați o căutare mai scurtă sau ștergeți filtrele.' : 'Cererile din formularul site-ului apar aici automat. Pe cele primite telefonic le adăugați manual.' ?></p></section>
<?php else: ?>
<ul class="reqs reqs--list"><?php foreach ($rows as $r) { echo Benuti\View::partial('partials/admin-request-row', ['r' => $r]); } ?></ul>
<?php if ($pages > 1): ?>
<nav class="pager" aria-label="Pagini">
<?php if ($page > 1): ?><a class="btn" href="<?= e(url('admin/requests') . '?' . ($query ? $query . '&' : '') . 'p=' . ($page - 1)) ?>">Înapoi</a><?php endif; ?>
  <span>Pagina <?= $page ?> din <?= $pages ?></span>
<?php if ($page < $pages): ?><a class="btn" href="<?= e(url('admin/requests') . '?' . ($query ? $query . '&' : '') . 'p=' . ($page + 1)) ?>">Înainte</a><?php endif; ?>
</nav>
<?php endif; ?>
<?php endif; ?>
