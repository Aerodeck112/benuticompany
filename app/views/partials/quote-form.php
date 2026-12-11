<?php
use Benuti\Csrf;
use Benuti\I18n;

/** @var array $old @var array $errors @var ?string $formError */
$old = $old ?? [];
$errors = $errors ?? [];
$italyHint = !empty($italyHint);
$id = static fn (string $n) => 'q-' . $n;
$val = static fn (string $n) => e($old[$n] ?? '');
$attrs = static function (string $n, ?string $hint = null) use ($errors, $id): string {
    $desc = array_filter([$hint ? $id($n) . '-hint' : null, isset($errors[$n]) ? $id($n) . '-err' : null]);
    return 'id="' . $id($n) . '" name="' . $n . '"' . ($desc ? ' aria-describedby="' . implode(' ', $desc) . '"' : '') . (isset($errors[$n]) ? ' aria-invalid="true"' : '');
};
$err = static fn (string $n) => '<p class="field__err" id="' . $id($n) . '-err" data-err-for="' . $n . '"' . (isset($errors[$n]) ? '' : ' hidden') . '>' . e($errors[$n] ?? '') . '</p>';
$opt = ' <span class="field__opt">(' . e(t('form.optional')) . ')</span>';
$countries = I18n::countries();
$select = static function (string $n) use ($countries, $old, $attrs): string {
    $h = '<select ' . $attrs($n) . ' required autocomplete="off"><option value="">' . e(t('form.country_choose')) . '</option>';
    foreach ($countries + ['ZZ' => t('form.country_other')] as $code => $name) {
        $h .= '<option value="' . $code . '"' . (($old[$n] ?? '') === $code ? ' selected' : '') . '>' . e($name) . '</option>';
    }
    return $h . '</select>';
};
$messages = [];
foreach (['load_country', 'unload_country', 'load_city', 'unload_city', 'date_or_flex', 'date_past', 'cargo', 'weight', 'pieces', 'contact_name', 'contact_one', 'phone', 'email'] as $k) {
    $messages[$k] = t('err.' . $k);
}
$step2Error = (bool) array_intersect(array_keys($errors), ['contact_name', 'company', 'phone', 'email']);
$step1Error = (bool) array_diff(array_keys($errors), ['contact_name', 'company', 'phone', 'email']);
?>
<form class="qform" method="post" action="<?= e(page_url('quote')) ?>#q-form" id="q-form" novalidate data-quote-form
      data-messages="<?= e(json_encode($messages, JSON_UNESCAPED_UNICODE)) ?>"
      data-start="<?= ($step2Error && !$step1Error) ? 2 : 1 ?>"<?= $errors || $formError ? ' data-has-errors' : '' ?>
      data-step-label="<?= e(t('form.step', ['n' => '{n}'])) ?>" data-sending="<?= e(t('form.sending')) ?>">
  <input type="hidden" name="_token" value="<?= e(Csrf::formToken('quote')) ?>">
  <div class="hp" aria-hidden="true"><label for="q-website"><?= e(t('form.hp')) ?></label><input type="text" id="q-website" name="website" tabindex="-1" autocomplete="off"></div>

  <ol class="qform__progress" data-progress aria-label="<?= e(t('form.step', ['n' => 1])) ?>">
    <li data-progress-step="1" aria-current="step"><span>1</span><?= e(t('form.step1')) ?></li>
    <li data-progress-step="2"><span>2</span><?= e(t('form.step2')) ?></li>
  </ol>

<?php if ($formError || $errors): ?>
  <div class="alert" role="alert" tabindex="-1" data-form-alert>
<?php if ($formError): ?>    <p><?= e($formError) ?></p>
<?php endif; ?>
<?php if ($errors): ?>    <p><?= e(t('form.errors_title')) ?></p>
    <ul><?php foreach ($errors as $n => $m): ?><li><a href="#<?= $id($n) ?>"><?= e($m) ?></a></li><?php endforeach; ?></ul>
<?php endif; ?>
  </div>
<?php endif; ?>

  <fieldset class="qform__step" data-step="1">
    <legend><span class="qform__count"><?= e(t('form.step', ['n' => 1])) ?></span> <?= e(t('form.step1')) ?></legend>

    <fieldset class="choice" data-italy<?= $italyHint ? '' : ' hidden' ?>>
      <legend><?= e(t('form.italy_legend')) ?></legend>
      <label><input type="radio" name="italy_role" value="load" data-italy-role> <?= e(t('form.italy_load')) ?></label>
      <label><input type="radio" name="italy_role" value="unload" data-italy-role> <?= e(t('form.italy_unload')) ?></label>
    </fieldset>

    <div class="qform__route">
      <fieldset class="group">
        <legend><?= e(t('form.load_legend')) ?></legend>
        <div class="field"><label for="<?= $id('load_country') ?>"><?= e(t('form.country')) ?></label><?= $select('load_country') ?><?= $err('load_country') ?></div>
        <div class="field"><label for="<?= $id('load_city') ?>"><?= e(t('form.load_city')) ?></label><input type="text" <?= $attrs('load_city', 'h') ?> value="<?= $val('load_city') ?>" required maxlength="120" autocomplete="off"><p class="field__hint" id="<?= $id('load_city') ?>-hint"><?= e(t('form.city_hint')) ?></p><?= $err('load_city') ?></div>
      </fieldset>
      <fieldset class="group">
        <legend><?= e(t('form.unload_legend')) ?></legend>
        <div class="field"><label for="<?= $id('unload_country') ?>"><?= e(t('form.country')) ?></label><?= $select('unload_country') ?><?= $err('unload_country') ?></div>
        <div class="field"><label for="<?= $id('unload_city') ?>"><?= e(t('form.unload_city')) ?></label><input type="text" <?= $attrs('unload_city') ?> value="<?= $val('unload_city') ?>" required maxlength="120" autocomplete="off"><?= $err('unload_city') ?></div>
      </fieldset>
    </div>

    <div class="qform__date">
      <div class="field"><label for="<?= $id('load_date') ?>"><?= e(t('form.load_date')) ?></label><input type="date" <?= $attrs('load_date', 'h') ?> value="<?= $val('load_date') ?>" min="<?= date('Y-m-d') ?>"><p class="field__hint" id="<?= $id('load_date') ?>-hint"><?= e(t('form.date_hint')) ?></p><?= $err('load_date') ?></div>
      <label class="check"><input type="checkbox" name="date_flexible" value="1" id="<?= $id('date_flexible') ?>"<?= !empty($old['date_flexible']) ? ' checked' : '' ?>> <?= e(t('form.date_flexible')) ?></label>
    </div>

    <div class="field"><label for="<?= $id('cargo') ?>"><?= e(t('form.cargo')) ?></label><textarea <?= $attrs('cargo', 'h') ?> rows="3" required maxlength="2000"><?= $val('cargo') ?></textarea><p class="field__hint" id="<?= $id('cargo') ?>-hint"><?= e(t('form.cargo_hint')) ?></p><?= $err('cargo') ?></div>

    <fieldset class="group group--optional">
      <legend><?= e(t('form.optional_legend')) ?></legend>
      <div class="qform__pair">
        <div class="field"><label for="<?= $id('weight') ?>"><?= e(t('form.weight')) ?></label>
          <div class="field__joined"><input type="text" inputmode="decimal" <?= $attrs('weight') ?> value="<?= $val('weight') ?>" maxlength="12" autocomplete="off">
            <select name="weight_unit" aria-label="<?= e(t('form.weight_unit')) ?>"><option value="kg"<?= ($old['weight_unit'] ?? '') !== 't' ? ' selected' : '' ?>><?= e(t('form.unit_kg')) ?></option><option value="t"<?= ($old['weight_unit'] ?? '') === 't' ? ' selected' : '' ?>><?= e(t('form.unit_t')) ?></option></select></div><?= $err('weight') ?></div>
        <div class="field"><label for="<?= $id('pieces') ?>"><?= e(t('form.pieces')) ?></label>
          <div class="field__joined"><input type="text" inputmode="numeric" <?= $attrs('pieces') ?> value="<?= $val('pieces') ?>" maxlength="5" autocomplete="off">
            <select name="pieces_unit" aria-label="<?= e(t('form.pieces_unit')) ?>"><option value="pallets"<?= ($old['pieces_unit'] ?? '') !== 'parcels' ? ' selected' : '' ?>><?= e(t('form.unit_pallets')) ?></option><option value="parcels"<?= ($old['pieces_unit'] ?? '') === 'parcels' ? ' selected' : '' ?>><?= e(t('form.unit_parcels')) ?></option></select></div><?= $err('pieces') ?></div>
      </div>
      <div class="field"><label for="<?= $id('dimensions') ?>"><?= e(t('form.dimensions')) ?></label><input type="text" <?= $attrs('dimensions', 'h') ?> value="<?= $val('dimensions') ?>" maxlength="190" autocomplete="off"><p class="field__hint" id="<?= $id('dimensions') ?>-hint"><?= e(t('form.dimensions_hint')) ?></p><?= $err('dimensions') ?></div>
      <div class="field"><label for="<?= $id('notes') ?>"><?= e(t('form.notes')) ?></label><textarea <?= $attrs('notes') ?> rows="2" maxlength="2000"><?= $val('notes') ?></textarea><?= $err('notes') ?></div>
    </fieldset>

    <div class="qform__actions" data-wizard-only hidden>
      <button type="button" class="btn btn--accent" data-next><?= e(t('form.next')) ?></button>
    </div>
  </fieldset>

  <fieldset class="qform__step" data-step="2">
    <legend><span class="qform__count"><?= e(t('form.step', ['n' => 2])) ?></span> <?= e(t('form.step2')) ?></legend>
    <p class="qform__summary" data-summary hidden></p>
    <div class="qform__pair">
      <div class="field"><label for="<?= $id('contact_name') ?>"><?= e(t('form.contact_name')) ?></label><input type="text" <?= $attrs('contact_name') ?> value="<?= $val('contact_name') ?>" required maxlength="120" autocomplete="name"><?= $err('contact_name') ?></div>
      <div class="field"><label for="<?= $id('company') ?>"><?= e(t('form.company')) ?><?= $opt ?></label><input type="text" <?= $attrs('company') ?> value="<?= $val('company') ?>" maxlength="160" autocomplete="organization"><?= $err('company') ?></div>
    </div>
    <p class="qform__rule" id="q-contact-rule"><?= e(t('form.contact_rule')) ?></p>
    <div class="qform__pair">
      <div class="field"><label for="<?= $id('phone') ?>"><?= e(t('form.phone')) ?></label><input type="tel" <?= str_replace('aria-describedby="', 'aria-describedby="q-contact-rule ', $attrs('phone', null)) ?><?= isset($errors['phone']) ? '' : ' aria-describedby="q-contact-rule"' ?> value="<?= $val('phone') ?>" maxlength="40" autocomplete="tel"><?= $err('phone') ?></div>
      <div class="field"><label for="<?= $id('email') ?>"><?= e(t('form.email')) ?></label><input type="email" <?= str_replace('aria-describedby="', 'aria-describedby="q-contact-rule ', $attrs('email', null)) ?><?= isset($errors['email']) ? '' : ' aria-describedby="q-contact-rule"' ?> value="<?= $val('email') ?>" maxlength="190" autocomplete="email"><?= $err('email') ?></div>
    </div>
    <div class="qform__privacy"><?= rich(t('form.privacy_note', ['url' => '/' . I18n::path('privacy')])) ?></div>
    <div class="qform__actions">
      <button type="button" class="btn btn--ghost" data-back data-wizard-only hidden><?= e(t('form.back')) ?></button>
      <button type="submit" class="btn btn--accent" data-submit><?= e(t('form.submit')) ?></button>
    </div>
  </fieldset>
</form>
