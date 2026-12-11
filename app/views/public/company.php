<?php
use Benuti\Settings;
$address = Settings::address();
$cui = trim((string) Settings::get('company.cui'));
$reg = trim((string) Settings::get('company.reg_com'));
?>
<?= Benuti\View::partial('partials/page-head', ['h1' => t('company.title'), 'lead' => t('company.lead')]) ?>
<section class="sec">
  <div class="wrap article">
    <div class="prose">
      <h2><?= e(t('company.mission_title')) ?></h2>
      <p><?= e(t('company.mission_text')) ?></p>
      <?= rich(t('company.body')) ?>
    </div>
    <aside class="article__side">
      <h2 class="h3"><?= e(t('company.contact_title')) ?></h2>
      <?= Benuti\View::partial('partials/phones', ['phones' => $phones]) ?>
      <p><a class="link" href="mailto:<?= e($email) ?>"><?= e($email) ?></a></p>
<?php if ($cui !== '' || $reg !== '' || $address): ?>
      <h2 class="h3"><?= e(t('company.legal_title')) ?></h2>
      <dl class="facts">
        <dt><?= e(Settings::get('company.legal_name')) ?></dt>
<?php if ($cui !== ''): ?>        <dd>CUI <?= e($cui) ?></dd>
<?php endif; ?>
<?php if ($reg !== ''): ?>        <dd><?= e($reg) ?></dd>
<?php endif; ?>
<?php if ($address): ?>        <dd><?= e($address['street']) ?>, <?= e(trim($address['postal'] . ' ' . $address['city'])) ?><?= $address['county'] !== '' ? ', ' . e($address['county']) : '' ?></dd>
<?php endif; ?>
      </dl>
<?php endif; ?>
      <a class="btn btn--accent btn--block" href="<?= e(page_url('quote')) ?>"><?= e(t('nav.quote')) ?></a>
    </aside>
  </div>
</section>
<section class="sec sec--gallery">
  <div class="wrap">
    <h2 class="h2"><?= e(t('company.gallery_title')) ?></h2>
    <ul class="gallery">
<?php foreach (['trailer-forestier', 'trailer-combina', 'platforma-tevi', 'trailer-basculanta', 'trailer-seara'] as $i => $img): ?>
      <li class="gallery__item<?= $i === 0 ? ' gallery__item--wide' : '' ?>"><?= photo($img, $i === 0 ? '100vw' : '(max-width: 760px) 100vw, 50vw') ?></li>
<?php endforeach; ?>
    </ul>
  </div>
</section>
