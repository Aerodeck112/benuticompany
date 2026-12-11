<?php $s = static fn (string $k) => e(Benuti\Settings::get('company.' . $k)); ?>
<h1>Setări</h1>
<?= Benuti\View::partial('partials/settings-tabs', ['tab' => 'company']) ?>
<form method="post" action="<?= e(url('admin/settings')) ?>" class="form">
  <?= csrf_field() ?>
  <section class="card">
    <h2>Contact public</h2>
    <div class="grid">
      <div class="field"><label for="s-brand">Numele afișat</label><input id="s-brand" name="brand" type="text" value="<?= $s('brand') ?>" maxlength="80" required></div>
      <div class="field"><label for="s-email">E-mail public</label><input id="s-email" name="email" type="email" value="<?= $s('email') ?>" required></div>
    </div>
    <fieldset class="phones-edit">
      <legend>Telefoane</legend>
      <p class="muted">Primul număr este cel folosit de butoanele „Sună”. Eticheta este opțională și apare lângă număr (de exemplu „Dispecerat”). Lăsați-o goală dacă numărul nu are o funcție confirmată.</p>
<?php $list = array_pad($phones, max(4, count($phones) + 1), ['number' => '', 'label' => '']); foreach ($list as $i => $p): ?>
      <div class="grid">
        <div class="field"><label for="p-n-<?= $i ?>">Număr <?= $i + 1 ?></label><input id="p-n-<?= $i ?>" name="phone_number[<?= $i ?>]" type="tel" value="<?= e($p['number']) ?>" maxlength="40"></div>
        <div class="field"><label for="p-l-<?= $i ?>">Etichetă (opțional)</label><input id="p-l-<?= $i ?>" name="phone_label[<?= $i ?>]" type="text" value="<?= e($p['label']) ?>" maxlength="60"></div>
      </div>
<?php endforeach; ?>
    </fieldset>
    <div class="field"><label for="s-schedule">Program (opțional)</label><textarea id="s-schedule" name="schedule" rows="2" maxlength="300"><?= $s('schedule') ?></textarea><small>Apare pe pagina de contact numai dacă este completat.</small></div>
  </section>
  <section class="card">
    <h2>Date de identificare</h2>
    <p class="muted">Apar pe site (pagina Companie, subsol, date structurate) numai după completare. Până atunci site-ul nu afișează nimic în locul lor.</p>
    <div class="grid">
      <div class="field"><label for="s-legal">Denumirea oficială</label><input id="s-legal" name="legal_name" type="text" value="<?= $s('legal_name') ?>" maxlength="160" required></div>
      <div class="field"><label for="s-cui">CUI / cod fiscal</label><input id="s-cui" name="cui" type="text" value="<?= $s('cui') ?>" maxlength="30"></div>
      <div class="field"><label for="s-reg">Nr. Registrul Comerțului</label><input id="s-reg" name="reg_com" type="text" value="<?= $s('reg_com') ?>" maxlength="40" placeholder="J00/0000/0000"></div>
    </div>
  </section>
  <section class="card">
    <h2>Sediu</h2>
    <p class="muted">Adresa apare pe site după ce completați strada și localitatea. Harta apare numai dacă adăugați și coordonatele.</p>
    <div class="grid">
      <div class="field"><label for="s-street">Stradă și număr</label><input id="s-street" name="address_street" type="text" value="<?= $s('address_street') ?>" maxlength="160"></div>
      <div class="field"><label for="s-city">Localitate</label><input id="s-city" name="address_city" type="text" value="<?= $s('address_city') ?>" maxlength="80"></div>
      <div class="field"><label for="s-county">Județ</label><input id="s-county" name="address_county" type="text" value="<?= $s('address_county') ?>" maxlength="80"></div>
      <div class="field"><label for="s-postal">Cod poștal</label><input id="s-postal" name="address_postal" type="text" value="<?= $s('address_postal') ?>" maxlength="12"></div>
      <div class="field"><label for="s-country">Țară (cod din 2 litere)</label><input id="s-country" name="address_country" type="text" value="<?= $s('address_country') ?>" maxlength="2"></div>
      <div class="field"><label for="s-lat">Latitudine (opțional)</label><input id="s-lat" name="geo_lat" type="text" inputmode="decimal" value="<?= $s('geo_lat') ?>"></div>
      <div class="field"><label for="s-lng">Longitudine (opțional)</label><input id="s-lng" name="geo_lng" type="text" inputmode="decimal" value="<?= $s('geo_lng') ?>"></div>
    </div>
  </section>
  <section class="card">
    <h2>CRM</h2>
    <label class="check"><input type="checkbox" name="dispatcher_export" value="1"<?= Benuti\Settings::get('crm.dispatcher_export') === '1' ? ' checked' : '' ?>> Dispecerii pot exporta solicitările în CSV</label>
    <p class="muted">Implicit, exportul este permis numai administratorilor. Fiecare export este trecut în jurnal.</p>
  </section>
  <p><button class="btn btn--primary btn--big" type="submit">Salvează</button></p>
</form>
