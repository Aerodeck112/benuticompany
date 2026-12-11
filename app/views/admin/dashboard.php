<h1>Panou</h1>
<?php foreach ($notices as $n): ?>
<div class="flash flash--warn"><?= e($n['text']) ?><?php if ($n['href']): ?> <a href="<?= e(url($n['href'])) ?>">Deschide</a><?php endif; ?></div>
<?php endforeach; ?>
<ul class="stats">
  <li><a href="<?= e(url('admin/requests') . '?status=new') ?>"><strong><?= (int) $counts['new'] ?></strong><span>Cereri noi</span></a></li>
  <li><a href="<?= e(url('admin/requests') . '?status=review') ?>"><strong><?= (int) $counts['review'] ?></strong><span>În lucru</span></a></li>
  <li><a href="<?= e(url('admin/requests') . '?status=offered') ?>"><strong><?= (int) $counts['offered'] ?></strong><span>Oferte trimise</span></a></li>
  <li class="<?= $due ? 'is-due' : '' ?>"><a href="<?= e(url('admin/requests') . '?due=1') ?>"><strong><?= (int) $due ?></strong><span>Reveniri scadente</span></a></li>
</ul>
<?php if ($total === 0): ?>
<section class="card empty">
  <h2>Încă nu există solicitări</h2>
  <p>Cererile trimise din formularul de pe site apar aici automat, cu un număr de referință. Când un client sună, înregistrați cererea manual, ca să aibă și ea referință și istoric.</p>
  <p><a class="btn btn--primary" href="<?= e(url('admin/requests/new')) ?>">Adaugă o solicitare primită telefonic</a> <a class="btn" href="<?= e(url('ro/cere-oferta')) ?>" target="_blank" rel="noopener">Deschide formularul public</a></p>
</section>
<?php else: ?>
<?php if ($dueList): ?>
<section class="card">
  <h2>De revenit astăzi sau cu termen depășit</h2>
  <ul class="reqs"><?php foreach ($dueList as $r) { echo Benuti\View::partial('partials/admin-request-row', ['r' => $r]); } ?></ul>
</section>
<?php endif; ?>
<section class="card">
  <div class="card__head"><h2>Ultimele solicitări</h2><a href="<?= e(url('admin/requests')) ?>">Toate solicitările</a></div>
  <ul class="reqs"><?php foreach ($latest as $r) { echo Benuti\View::partial('partials/admin-request-row', ['r' => $r]); } ?></ul>
</section>
<?php endif; ?>
