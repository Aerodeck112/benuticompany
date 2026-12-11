<?php $s = static fn (string $k) => e(Benuti\Settings::get('mail.' . $k)); $enc = Benuti\Settings::get('mail.encryption'); $tr = Benuti\Settings::get('mail.transport'); ?>
<h1>Setări</h1>
<?= Benuti\View::partial('partials/settings-tabs', ['tab' => 'mail']) ?>
<?php if ($failed): ?><div class="flash flash--warn"><?= (int) $failed ?> e-mailuri nu au putut fi trimise. După ce testul reușește, deschideți solicitările respective și folosiți „Retrimite”.</div><?php endif; ?>
<form method="post" action="<?= e(url('admin/settings/mail')) ?>" class="form" autocomplete="off">
  <?= csrf_field() ?>
  <section class="card">
    <h2>Server de e-mail</h2>
    <p class="muted">Datele se găsesc în cPanel → Email Accounts → Connect Devices. Cel mai des: server mail.domeniul.ro, port 465, criptare SSL, utilizator = adresa de e-mail completă.</p>
    <div class="grid">
      <div class="field"><label for="m-transport">Metodă</label><select id="m-transport" name="transport"><option value="smtp"<?= $tr === 'smtp' ? ' selected' : '' ?>>SMTP (recomandat)</option><option value="mail"<?= $tr === 'mail' ? ' selected' : '' ?>>Funcția mail() a serverului</option></select></div>
      <div class="field"><label for="m-host">Server SMTP</label><input id="m-host" name="host" type="text" value="<?= $s('host') ?>" placeholder="mail.benuticompany.ro"></div>
      <div class="field"><label for="m-port">Port</label><input id="m-port" name="port" type="text" inputmode="numeric" value="<?= $s('port') ?>"></div>
      <div class="field"><label for="m-enc">Criptare</label><select id="m-enc" name="encryption"><option value="ssl"<?= $enc === 'ssl' ? ' selected' : '' ?>>SSL (port 465)</option><option value="tls"<?= $enc === 'tls' ? ' selected' : '' ?>>STARTTLS (port 587)</option><option value="none"<?= $enc === 'none' ? ' selected' : '' ?>>Fără criptare</option></select></div>
      <div class="field"><label for="m-user">Utilizator</label><input id="m-user" name="username" type="text" value="<?= $s('username') ?>" autocomplete="off"></div>
      <div class="field"><label for="m-pass">Parolă</label><input id="m-pass" name="password" type="password" value="" autocomplete="new-password" placeholder="<?= $hasPassword ? 'Parolă salvată. Lăsați gol pentru a o păstra' : '' ?>">
        <small>Parola este păstrată criptat și nu este afișată niciodată.</small>
<?php if ($hasPassword): ?>        <label class="check"><input type="checkbox" name="clear_password" value="1"> Șterge parola salvată</label>
<?php endif; ?>
      </div>
    </div>
  </section>
  <section class="card">
    <h2>Expeditor și notificări</h2>
    <div class="grid">
      <div class="field"><label for="m-from">Adresa expeditorului</label><input id="m-from" name="from_email" type="email" value="<?= $s('from_email') ?>" required><small>Trebuie să fie o adresă a domeniului, altfel mesajele pot ajunge în spam.</small></div>
      <div class="field"><label for="m-name">Numele expeditorului</label><input id="m-name" name="from_name" type="text" value="<?= $s('from_name') ?>" maxlength="80"></div>
      <div class="field"><label for="m-notify">Notificările despre cereri noi se trimit la</label><input id="m-notify" name="notify_to" type="email" value="<?= $s('notify_to') ?>" required></div>
    </div>
  </section>
  <p><button class="btn btn--primary btn--big" type="submit">Salvează setările</button></p>
</form>
<section class="card">
  <h2>Mesaj de test</h2>
  <p class="muted">Salvați mai întâi setările. Testul folosește setările salvate.</p>
  <form method="post" action="<?= e(url('admin/settings/mail/test')) ?>" class="form form--inline">
    <?= csrf_field() ?>
    <div class="field field--grow"><label for="m-to">Trimite către</label><input id="m-to" name="to" type="email" value="<?= e(Benuti\Auth::user()['email']) ?>" required></div>
    <button class="btn" type="submit">Trimite mesajul de test</button>
  </form>
</section>
