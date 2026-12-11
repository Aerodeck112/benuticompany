<h1>Conținut</h1>
<p class="muted">Textele site-ului în română, italiană și engleză, plus titlurile și descrierile pentru motoarele de căutare. Un câmp lăsat gol revine la textul implicit.</p>
<ul class="list">
<?php foreach ($schema as $key => $g):
    $n = 0; foreach ($g['fields'] as $k => $_) { $n += $counts[$k] ?? 0; } ?>
  <li><a href="<?= e(url('admin/content/' . $key)) ?>"><strong><?= e($g['label']) ?></strong><span><?= count($g['fields']) ?> câmpuri<?= $n ? ' · ' . $n . ' personalizate' : '' ?></span></a></li>
<?php endforeach; ?>
</ul>
<p class="muted">Telefoanele, e-mailul și datele juridice se editează în <a href="<?= e(url('admin/settings')) ?>">Setări</a>. Documentele se gestionează în <a href="<?= e(url('admin/certs')) ?>">Certificări</a>.</p>
