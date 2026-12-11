<?php /** @var array $phones */ ?>
<ul class="phones">
<?php foreach ($phones as $p): ?>
  <li><a href="<?= e(tel_href($p['number'])) ?>" aria-label="<?= e(t('ui.call_number', ['phone' => $p['number']])) ?>"><?= e($p['number']) ?></a><?= $p['label'] !== '' ? '<span>' . e($p['label']) . '</span>' : '' ?></li>
<?php endforeach; ?>
</ul>
