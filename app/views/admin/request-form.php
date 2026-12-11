<?php
use Benuti\Requests;
$editing = $r !== null;
$type = $old['type'] ?? 'transport';
$v = static fn (string $k) => e($old[$k] ?? '');
$err = static fn (string $k) => isset($errors[$k]) ? '<small class="err" id="e-' . $k . '">' . e($errors[$k]) . '</small>' : '';
$a = static fn (string $k) => 'id="r-' . $k . '" name="' . $k . '"' . (isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="e-' . $k . '"' : '');
$country = static function (string $k) use ($countries, $old, $a): string {
    $h = '<select ' . $a($k) . '><option value="">Alege țara</option>';
    foreach ($countries + ['ZZ' => 'Altă țară'] as $code => $name) {
        $h .= '<option value="' . $code . '"' . (($old[$k] ?? '') === $code ? ' selected' : '') . '>' . e($name) . '</option>';
    }
    return $h . '</select>';
};
?>
<p class="crumb"><a href="<?= e(url($editing ? 'admin/requests/' . $r['id'] : 'admin/requests')) ?>"><?= $editing ? e($r['reference']) : 'Solicitări' ?></a></p>
<h1><?= $editing ? 'Editare ' . e($r['reference']) : 'Solicitare nouă' ?></h1>
<?php if (!$editing): ?><p class="muted">Pentru cererile primite la telefon sau pe e-mail. Solicitarea primește automat o referință și vă este alocată.</p><?php endif; ?>
<?php if ($errors): ?><div class="flash flash--err" role="alert">Verificați câmpurile marcate.</div><?php endif; ?>
<form method="post" action="<?= e(url($editing ? 'admin/requests/' . $r['id'] . '/edit' : 'admin/requests/new')) ?>" class="form" novalidate data-request-form>
  <?= csrf_field() ?>
  <section class="card">
    <div class="grid">
<?php if (!$editing): ?>
      <div class="field"><label for="r-type">Tipul solicitării</label><select id="r-type" name="type" data-type><?php foreach (Requests::TYPES as $k => $label): ?><option value="<?= $k ?>"<?= $type === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
<?php endif; ?>
      <div class="field"><label for="r-source">Sursă</label><select id="r-source" name="source"><?php foreach (Requests::SOURCES as $k => $label): ?><option value="<?= $k ?>"<?= ($old['source'] ?? '') === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="r-lang">Limba clientului</label><select id="r-lang" name="lang"><?php foreach (Benuti\I18n::LANGS as $k => $label): ?><option value="<?= $k ?>"<?= ($old['lang'] ?? 'ro') === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
    </div>
  </section>
  <section class="card">
    <h2>Contact</h2>
    <div class="grid">
      <div class="field"><label for="r-contact_name">Persoană de contact</label><input type="text" <?= $a('contact_name') ?> value="<?= $v('contact_name') ?>" maxlength="120" required><?= $err('contact_name') ?></div>
      <div class="field"><label for="r-company">Companie (opțional)</label><input type="text" <?= $a('company') ?> value="<?= $v('company') ?>" maxlength="160"><?= $err('company') ?></div>
      <div class="field"><label for="r-phone">Telefon</label><input type="tel" <?= $a('phone') ?> value="<?= $v('phone') ?>" maxlength="40"><?= $err('phone') ?></div>
      <div class="field"><label for="r-email">E-mail</label><input type="email" <?= $a('email') ?> value="<?= $v('email') ?>" maxlength="190"><?= $err('email') ?></div>
    </div>
    <p class="muted">Este nevoie de cel puțin un telefon sau un e-mail.</p>
  </section>
  <section class="card" data-for="transport"<?= $type === 'transport' ? '' : ' hidden' ?>>
    <h2>Transport</h2>
    <div class="grid">
      <div class="field"><label for="r-load_country">Țara de încărcare</label><?= $country('load_country') ?><?= $err('load_country') ?></div>
      <div class="field"><label for="r-load_city">Localitatea de încărcare</label><input type="text" <?= $a('load_city') ?> value="<?= $v('load_city') ?>" maxlength="120"><?= $err('load_city') ?></div>
      <div class="field"><label for="r-unload_country">Țara de descărcare</label><?= $country('unload_country') ?><?= $err('unload_country') ?></div>
      <div class="field"><label for="r-unload_city">Localitatea de descărcare</label><input type="text" <?= $a('unload_city') ?> value="<?= $v('unload_city') ?>" maxlength="120"><?= $err('unload_city') ?></div>
      <div class="field"><label for="r-load_date">Data estimată a încărcării</label><input type="date" <?= $a('load_date') ?> value="<?= $v('load_date') ?>"><?= $err('load_date') ?></div>
      <label class="check"><input type="checkbox" name="date_flexible" value="1"<?= !empty($old['date_flexible']) ? ' checked' : '' ?>> Data este flexibilă</label>
    </div>
    <div class="field"><label for="r-cargo">Descrierea mărfii</label><textarea <?= $a('cargo') ?> rows="3" maxlength="2000"><?= $v('cargo') ?></textarea><?= $err('cargo') ?></div>
    <div class="grid">
      <div class="field"><label for="r-weight">Greutate (opțional)</label><div class="joined"><input type="text" inputmode="decimal" <?= $a('weight') ?> value="<?= e(isset($old['weight']) ? rtrim(rtrim((string) $old['weight'], '0'), '.') : '') ?>"><select name="weight_unit" aria-label="Unitate"><option value="kg">kg</option><option value="t"<?= ($old['weight_unit'] ?? '') === 't' ? ' selected' : '' ?>>tone</option></select></div><?= $err('weight') ?></div>
      <div class="field"><label for="r-pieces">Paleți sau colete (opțional)</label><div class="joined"><input type="text" inputmode="numeric" <?= $a('pieces') ?> value="<?= $v('pieces') ?>"><select name="pieces_unit" aria-label="Tip"><option value="pallets">paleți</option><option value="parcels"<?= ($old['pieces_unit'] ?? '') === 'parcels' ? ' selected' : '' ?>>colete</option></select></div><?= $err('pieces') ?></div>
      <div class="field"><label for="r-dimensions">Dimensiuni (opțional)</label><input type="text" <?= $a('dimensions') ?> value="<?= $v('dimensions') ?>" maxlength="190"><?= $err('dimensions') ?></div>
    </div>
    <div class="field"><label for="r-notes">Observațiile solicitantului (opțional)</label><textarea <?= $a('notes') ?> rows="2" maxlength="2000"><?= $v('notes') ?></textarea><?= $err('notes') ?></div>
  </section>
  <section class="card" data-for="contact"<?= $type === 'contact' ? '' : ' hidden' ?>>
    <h2>Mesaj</h2>
    <div class="field"><label for="r-message">Despre ce este vorba</label><textarea <?= $a('message') ?> rows="4" maxlength="3000"><?= $v('message') ?></textarea><?= $err('message') ?></div>
  </section>
<?php if (!$editing): ?>
  <section class="card">
    <div class="field"><label for="r-first_note">Notiță internă (opțional)</label><textarea id="r-first_note" name="first_note" rows="2" maxlength="2000" placeholder="Ce s-a discutat la telefon"></textarea></div>
  </section>
<?php endif; ?>
  <p><button class="btn btn--primary btn--big" type="submit"><?= $editing ? 'Salvează modificările' : 'Înregistrează solicitarea' ?></button></p>
</form>
