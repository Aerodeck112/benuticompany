<?php $k = ($status ?? 500) === 404 ? '404' : '500'; ?>
<section class="sent">
  <div class="wrap sent__in">
    <h1 class="phead__title"><?= e(t("ui.error.$k.title")) ?></h1>
    <p class="lead"><?= e(t("ui.error.$k.text")) ?></p>
    <p class="hero__cta"><a class="btn btn--accent" href="<?= e(page_url('quote')) ?>"><?= e(t('nav.quote')) ?></a> <a class="btn btn--ghost" href="<?= e(page_url('home')) ?>"><?= e(t('nav.home')) ?></a></p>
  </div>
</section>
