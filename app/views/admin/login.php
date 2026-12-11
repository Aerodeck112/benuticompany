<h1>Autentificare</h1>
<?php foreach ($flashes ?? [] as $f): ?><div class="flash flash--<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div><?php endforeach; ?>
<?php if (!empty($error)): ?><div class="flash flash--err" role="alert"><?= e($error) ?></div><?php endif; ?>
<?php if (!Benuti\App::isHttps()): ?><div class="flash flash--warn">Conexiunea nu este criptată (HTTP). Activați HTTPS înainte de a folosi panoul pe domeniul public.</div><?php endif; ?>
<form method="post" action="<?= e(url('admin/login')) ?>" class="form">
  <?= csrf_field() ?>
  <div class="field"><label for="email">E-mail</label><input id="email" name="email" type="email" value="<?= e($email ?? '') ?>" required autocomplete="username" autofocus></div>
  <div class="field"><label for="password">Parolă</label><input id="password" name="password" type="password" required autocomplete="current-password"></div>
  <button class="btn btn--primary btn--block" type="submit">Intră în panou</button>
</form>
<p><a href="<?= e(url('admin/forgot')) ?>">Am uitat parola</a></p>
