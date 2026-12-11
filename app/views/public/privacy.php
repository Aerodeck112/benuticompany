<?= Benuti\View::partial('partials/page-head', ['h1' => t('privacy.title'), 'lead' => t('privacy.lead')]) ?>
<section class="sec">
  <div class="wrap"><div class="prose prose--wide"><?= rich(t('privacy.body')) ?></div></div>
</section>
