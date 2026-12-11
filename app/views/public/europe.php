<?= Benuti\View::partial('partials/page-head', ['h1' => t('europe.title'), 'lead' => t('europe.lead')]) ?>
<section class="sec">
  <div class="wrap article">
    <div class="prose"><?= rich(t('europe.body')) ?></div>
    <aside class="article__side">
      <a class="btn btn--accent btn--block" href="<?= e(page_url('quote')) ?>"><?= e(t('europe.cta')) ?></a>
      <h2 class="h3"><?= e(t('home.call.title')) ?></h2>
      <?= Benuti\View::partial('partials/phones', ['phones' => $phones]) ?>
    </aside>
  </div>
</section>
