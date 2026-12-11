<h1>Contul meu</h1>
<section class="card">
  <dl class="kv"><div><dt>Nume</dt><dd><?= e(Benuti\Auth::user()['name']) ?></dd></div><div><dt>E-mail</dt><dd><?= e(Benuti\Auth::user()['email']) ?></dd></div><div><dt>Rol</dt><dd><?= e(Benuti\Auth::ROLES[Benuti\Auth::user()['role']]) ?></dd></div></dl>
</section>
<section class="card">
  <h2>Schimbarea parolei</h2>
  <form method="post" action="<?= e(url('admin/account')) ?>" class="form form--narrow">
    <?= csrf_field() ?>
    <div class="field"><label for="current">Parola actuală</label><input id="current" name="current" type="password" required autocomplete="current-password"></div>
    <div class="field"><label for="password">Parola nouă</label><input id="password" name="password" type="password" required minlength="12" autocomplete="new-password"><small>Minimum 12 caractere, cu litere și cel puțin o cifră sau un simbol.</small></div>
    <div class="field"><label for="password2">Repetați parola nouă</label><input id="password2" name="password2" type="password" required autocomplete="new-password"></div>
    <button class="btn btn--primary" type="submit">Schimbă parola</button>
  </form>
</section>
