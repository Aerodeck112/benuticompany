<?php $main = Benuti\Settings::phones()[0]['number'] ?? ''; ?>
<section class="sent" data-sent>
  <div class="wrap sent__in">
    <h1 class="phead__title" tabindex="-1"><?= e(t("sent.$kind.title")) ?></h1>
    <p class="lead"><?= e(t("sent.$kind.text")) ?></p>
    <div class="sent__ref">
      <span><?= e(t('sent.ref_label')) ?></span>
      <strong><?= e($reference) ?></strong>
    </div>
    <p><?= e(t('sent.ref_hint')) ?> <?= e(t('sent.email_note')) ?></p>
<?php if ($main !== ''): ?>
    <p><?= str_replace('{phone}', '<a class="link" href="' . e(tel_href($main)) . '">' . e($main) . '</a>', e(t('sent.call'))) ?></p>
<?php endif; ?>
    <p><a class="btn btn--ghost" href="<?= e(page_url('home')) ?>"><?= e(t('sent.home')) ?></a></p>
  </div>
</section>
