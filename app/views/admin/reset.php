<h1>Parolă nouă</h1>
<?php if (!empty($error)): ?><div class="flash flash--err" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="<?= e(url('admin/reset')) ?>" class="form">
  <?= csrf_field() ?>
  <input type="hidden" name="token" value="<?= e($token) ?>">
  <div class="field"><label for="password">Parola nouă</label><input id="password" name="password" type="password" required minlength="12" autocomplete="new-password"><small>Minimum 12 caractere, cu litere și cel puțin o cifră sau un simbol.</small></div>
  <div class="field"><label for="password2">Repetați parola</label><input id="password2" name="password2" type="password" required autocomplete="new-password"></div>
  <button class="btn btn--primary btn--block" type="submit">Salvează parola</button>
</form>
