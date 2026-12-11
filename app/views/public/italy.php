<?= Benuti\View::partial('partials/page-head', ['h1' => t('italy.title'), 'lead' => t('italy.lead')]) ?>
<section class="sec">
  <div class="wrap article">
    <div class="prose">
      <?= rich(t('italy.body')) ?>
      <p class="prose__cta"><a class="btn btn--accent btn--lg" href="<?= e(page_url('quote', null, ['italia' => 1])) ?>"><?= e(t('italy.cta')) ?></a></p>
      <p class="muted"><?= e(t('italy.cta_note')) ?></p>
    </div>
    <aside class="article__side article__side--map">
      <img src="<?= e(asset('img/map-europe.svg')) ?>" alt="<?= e(t('home.italy.map_alt')) ?>" width="720" height="640" decoding="async">
      <h2 class="h3"><?= e(t('home.call.title')) ?></h2>
      <?= Benuti\View::partial('partials/phones', ['phones' => $phones]) ?>
    </aside>
  </div>
</section>
