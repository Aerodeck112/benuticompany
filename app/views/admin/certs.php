<?php use Benuti\Certs; ?>
<div class="head"><h1>Certificări și documente</h1><a class="btn btn--primary" href="<?= e(url('admin/certs/new')) ?>">Adaugă document</a></div>
<p class="muted">Un document este vizibil pe site numai dacă este publicat explicit și nu a expirat. Documentele expirate sunt retrase automat. Pagina „Certificări” intră în meniu și în sitemap când există cel puțin un document public.</p>
<?php if (!$rows): ?>
<section class="card empty"><h2>Niciun document</h2><p>Adăugați licențe, certificate sau asigurări pe care firma vrea să le prezinte. Fișierul rămâne privat până îl publicați.</p></section>
<?php else: ?>
<ul class="list list--docs">
<?php foreach ($rows as $c): $state = Certs::expired($c) ? ['expired', 'Expirat'] : ((int) $c['published'] ? ['won', 'Public'] : ['new', 'Privat']);
    $soon = !Certs::expired($c) && $c['expires_at'] && $c['expires_at'] <= date('Y-m-d', strtotime('+30 days')); ?>
  <li><a href="<?= e(url('admin/certs/' . $c['id'])) ?>">
    <strong><?= e($c['name']) ?> <span class="chip chip--<?= $state[0] ?>"><?= $state[1] ?></span><?= $soon ? ' <span class="chip chip--review">Expiră curând</span>' : '' ?><?= Certs::expired($c) && (int) $c['published'] ? ' <span class="chip chip--lost">Retras automat</span>' : '' ?></strong>
    <span><?= e($c['issuer'] ?: 'Fără emitent') ?><?= $c['expires_at'] ? ' · valabil până la ' . e(fmt_date($c['expires_at'])) : ' · fără dată de expirare' ?><?= $c['private_file'] || $c['public_file'] ? '' : ' · fără fișier' ?></span>
  </a></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
