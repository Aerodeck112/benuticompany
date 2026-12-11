<?= Benuti\View::partial('partials/page-head', ['h1' => t('quote.title'), 'lead' => t('quote.lead')]) ?>
<section class="sec sec--quote sec--flush">
  <div class="wrap quote">
    <div class="quote__form">
      <?= Benuti\View::partial('partials/quote-form', ['old' => $old, 'errors' => $errors, 'formError' => $formError, 'italyHint' => $italyHint ?? false]) ?>
    </div>
    <aside class="quote__call">
      <h2 class="h3"><?= e(t('quote.aside_title')) ?></h2>
      <p><?= e(t('quote.aside_text')) ?></p>
      <?= Benuti\View::partial('partials/phones', ['phones' => $phones]) ?>
    </aside>
  </div>
</section>
