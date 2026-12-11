<?php use Benuti\Certs; ?>
<?= Benuti\View::partial('partials/page-head', ['h1' => t('certs.title'), 'lead' => t('certs.lead')]) ?>
<section class="sec">
  <div class="wrap">
<?php if (!$certs): ?>
    <p class="lead"><?= e(t('certs.empty')) ?></p>
<?php else: ?>
    <ul class="docs">
<?php foreach ($certs as $c): $file = Certs::publicFile($c); ?>
      <li class="docs__item">
        <h2 class="h3"><?= e(Certs::name($c)) ?></h2>
        <dl class="docs__meta">
<?php if ($c['issuer']): ?>          <div><dt><?= e(t('certs.issuer')) ?></dt><dd><?= e($c['issuer']) ?></dd></div>
<?php endif; ?>
<?php if ($c['number']): ?>          <div><dt><?= e(t('certs.number')) ?></dt><dd><?= e($c['number']) ?></dd></div>
<?php endif; ?>
<?php if ($c['issued_at']): ?>          <div><dt><?= e(t('certs.issued')) ?></dt><dd><?= e(fmt_date($c['issued_at'])) ?></dd></div>
<?php endif; ?>
<?php if ($c['expires_at']): ?>          <div><dt><?= e(t('certs.expires')) ?></dt><dd><?= e(fmt_date($c['expires_at'])) ?></dd></div>
<?php endif; ?>
        </dl>
<?php if ($file): ?>
        <a class="link" href="<?= e(url('doc/' . $c['id'])) ?>" target="_blank" rel="noopener"><?= e(t('certs.open')) ?> (<?= e(strtoupper(Certs::MIMES[$file['mime']] ?? '')) ?>)</a>
<?php endif; ?>
      </li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
  </div>
</section>
