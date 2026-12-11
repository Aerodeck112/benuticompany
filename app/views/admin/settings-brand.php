<?php use Benuti\Settings; ?>
<h1>Setări</h1>
<?= Benuti\View::partial('partials/settings-tabs', ['tab' => 'brand']) ?>
<form method="post" action="<?= e(url('admin/settings/brand')) ?>" enctype="multipart/form-data" class="form">
  <?= csrf_field() ?>
  <section class="card">
    <h2>Logo</h2>
    <p class="muted">Site-ul folosește logoul Benuti livrat cu aplicația. Încărcați alte fișiere numai dacă logoul se schimbă. Formate: PNG, JPG sau WebP, maximum 2 MB, raport recomandat 15:4, cu fundal transparent.</p>
<?php foreach (['logo_light' => ['Logo pentru fundal deschis', 'brand/benuti-logo-on-light.svg', 'light'], 'logo_dark' => ['Logo pentru fundal închis', 'brand/benuti-logo-on-dark.svg', 'dark'], 'og_image' => ['Imagine pentru distribuire (1200 × 630)', 'img/og-default.jpg', 'og']] as $slot => [$label, $default, $kind]): $custom = (string) Settings::get('brand.' . $slot); ?>
    <div class="brand-slot">
      <div class="brand-slot__preview brand-slot__preview--<?= $kind ?>"><img src="<?= e($custom !== '' ? url('uploads/brand/' . $custom) : asset($default)) ?>" alt="Previzualizare: <?= e($label) ?>"></div>
      <div class="field"><label for="b-<?= $slot ?>"><?= e($label) ?></label><input id="b-<?= $slot ?>" type="file" name="<?= $slot ?>" accept="image/png,image/jpeg,image/webp">
<?php if ($custom !== ''): ?>        <label class="check"><input type="checkbox" name="remove_<?= $slot ?>" value="1"> Revino la imaginea implicită</label>
<?php else: ?>        <small>Se folosește imaginea implicită.</small>
<?php endif; ?>
      </div>
    </div>
<?php endforeach; ?>
  </section>
  <section class="card">
    <h2>Culoare de accent</h2>
    <div class="field field--inline"><label for="b-accent">Portocaliul de semnalizare</label><input id="b-accent" type="color" name="accent" value="<?= e(Settings::get('brand.accent')) ?>"></div>
    <p class="muted">Implicit #FF6A13. Culoarea este folosită pe butoane cu text închis: alegeți o nuanță deschisă, pe care textul bleumarin rămâne lizibil.</p>
  </section>
  <p><button class="btn btn--primary btn--big" type="submit">Salvează</button></p>
</form>
