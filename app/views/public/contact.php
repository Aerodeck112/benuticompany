<?php
use Benuti\Csrf;
use Benuti\Settings;
$address = Settings::address();
$schedule = trim((string) Settings::get('company.schedule'));
$val = static fn (string $n) => e($old[$n] ?? '');
$field = static function (string $n, string $extra = '') use ($errors): string {
    $d = array_filter([$extra, isset($errors[$n]) ? "c-$n-err" : '']);
    return 'id="c-' . $n . '" name="' . $n . '"' . ($d ? ' aria-describedby="' . implode(' ', $d) . '"' : '') . (isset($errors[$n]) ? ' aria-invalid="true"' : '');
};
$err = static fn (string $n) => isset($errors[$n]) ? '<p class="field__err" id="c-' . $n . '-err">' . e($errors[$n]) . '</p>' : '';
?>
<?= Benuti\View::partial('partials/page-head', ['h1' => t('contact.title'), 'lead' => t('contact.lead')]) ?>
<section class="sec">
  <div class="wrap contact">
    <div class="contact__direct">
      <h2 class="h3"><?= e(t('contact.phones_title')) ?></h2>
      <?= Benuti\View::partial('partials/phones', ['phones' => $phones]) ?>
      <h2 class="h3"><?= e(t('contact.email_title')) ?></h2>
      <p class="contact__mail"><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></p>
<?php if ($schedule !== ''): ?>
      <h2 class="h3"><?= e(t('contact.schedule_title')) ?></h2>
      <p><?= nl2br(e($schedule)) ?></p>
<?php endif; ?>
<?php if ($address): ?>
      <h2 class="h3"><?= e(t('contact.address_title')) ?></h2>
      <address><?= e(Settings::get('company.legal_name')) ?><br><?= e($address['street']) ?><br><?= e(trim($address['postal'] . ' ' . $address['city'])) ?><?= $address['county'] !== '' ? ', ' . e($address['county']) : '' ?></address>
<?php if (is_numeric($address['lat']) && is_numeric($address['lng'])):
    $lat = (float) $address['lat']; $lng = (float) $address['lng'];
    $bbox = implode(',', [$lng - 0.012, $lat - 0.007, $lng + 0.012, $lat + 0.007]); ?>
      <div class="map" data-map="https://www.openstreetmap.org/export/embed.html?bbox=<?= e($bbox) ?>&amp;layer=mapnik&amp;marker=<?= e($lat . ',' . $lng) ?>">
        <button type="button" class="btn btn--ghost" data-map-load hidden><?= e(t('contact.map_button')) ?></button>
        <p class="muted"><?= e(t('contact.map_note')) ?></p>
        <p><a class="link" href="https://www.openstreetmap.org/?mlat=<?= e($lat) ?>&amp;mlon=<?= e($lng) ?>#map=16/<?= e($lat) ?>/<?= e($lng) ?>" rel="noopener" target="_blank"><?= e(t('contact.map_link')) ?></a></p>
      </div>
<?php endif; ?>
<?php endif; ?>
      <p><a class="btn btn--accent" href="<?= e(page_url('quote')) ?>"><?= e(t('contact.quote_link')) ?></a></p>
    </div>
    <div class="contact__form">
      <h2 class="h2"><?= e(t('contact.form_title')) ?></h2>
      <p><?= e(t('contact.form_text')) ?></p>
      <form class="qform qform--simple" method="post" action="<?= e(page_url('contact')) ?>#c-form" id="c-form" novalidate data-simple-form data-sending="<?= e(t('form.sending')) ?>">
        <input type="hidden" name="_token" value="<?= e(Csrf::formToken('contact')) ?>">
        <div class="hp" aria-hidden="true"><label for="c-website"><?= e(t('form.hp')) ?></label><input type="text" id="c-website" name="website" tabindex="-1" autocomplete="off"></div>
<?php if ($formError || $errors): ?>
        <div class="alert" role="alert" tabindex="-1" data-form-alert>
<?php if ($formError): ?>          <p><?= e($formError) ?></p>
<?php endif; ?>
<?php if ($errors): ?>          <p><?= e(t('form.errors_title')) ?></p>
          <ul><?php foreach ($errors as $n => $m): ?><li><a href="#c-<?= e($n) ?>"><?= e($m) ?></a></li><?php endforeach; ?></ul>
<?php endif; ?>
        </div>
<?php endif; ?>
        <div class="field"><label for="c-contact_name"><?= e(t('form.contact_name')) ?></label><input type="text" <?= $field('contact_name') ?> value="<?= $val('contact_name') ?>" required maxlength="120" autocomplete="name"><?= $err('contact_name') ?></div>
        <p class="qform__rule" id="c-rule"><?= e(t('form.contact_rule')) ?></p>
        <div class="qform__pair">
          <div class="field"><label for="c-phone"><?= e(t('form.phone')) ?></label><input type="tel" <?= $field('phone', 'c-rule') ?> value="<?= $val('phone') ?>" maxlength="40" autocomplete="tel"><?= $err('phone') ?></div>
          <div class="field"><label for="c-email"><?= e(t('form.email')) ?></label><input type="email" <?= $field('email', 'c-rule') ?> value="<?= $val('email') ?>" maxlength="190" autocomplete="email"><?= $err('email') ?></div>
        </div>
        <div class="field"><label for="c-message"><?= e(t('form.message')) ?></label><textarea <?= $field('message') ?> rows="5" required maxlength="3000"><?= $val('message') ?></textarea><?= $err('message') ?></div>
        <div class="qform__privacy"><?= rich(t('form.privacy_note', ['url' => '/' . Benuti\I18n::path('privacy')])) ?></div>
        <div class="qform__actions"><button type="submit" class="btn btn--accent" data-submit><?= e(t('form.send_message')) ?></button></div>
      </form>
    </div>
  </div>
</section>
