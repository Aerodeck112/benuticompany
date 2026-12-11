<p class="crumb"><a href="<?= e(url('admin/users')) ?>">Utilizatori</a></p>
<h1><?= $u ? e($u['name']) : 'Utilizator nou' ?></h1>
<?php if ($error): ?><div class="flash flash--err" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="<?= e(url($u ? 'admin/users/' . $u['id'] : 'admin/users/new')) ?>" class="form form--narrow" autocomplete="off">
  <?= csrf_field() ?>
  <section class="card">
    <div class="field"><label for="u-name">Nume</label><input id="u-name" name="name" type="text" value="<?= e($old['name'] ?? '') ?>" maxlength="120" required></div>
    <div class="field"><label for="u-email">E-mail (folosit la autentificare)</label><input id="u-email" name="email" type="email" value="<?= e($old['email'] ?? '') ?>" maxlength="190" required autocomplete="off"></div>
    <div class="field"><label for="u-role">Rol</label><select id="u-role" name="role"><?php foreach (Benuti\Auth::ROLES as $k => $label): ?><option value="<?= $k ?>"<?= ($old['role'] ?? '') === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="u-pass"><?= $u ? 'Parolă nouă (lăsați gol pentru a o păstra)' : 'Parolă' ?></label><input id="u-pass" name="password" type="password" autocomplete="new-password" minlength="12"<?= $u ? '' : ' required' ?>><small>Minimum 12 caractere, cu litere și cel puțin o cifră sau un simbol. Transmiteți-o utilizatorului pe un canal sigur; o poate schimba din „Contul meu”.</small></div>
    <label class="check"><input type="checkbox" name="active" value="1"<?= !empty($old['active']) ? ' checked' : '' ?>> Cont activ</label>
    <p class="muted">Un cont dezactivat nu se mai poate autentifica, dar rămâne în istoricul solicitărilor.</p>
  </section>
  <p><button class="btn btn--primary btn--big" type="submit">Salvează</button></p>
</form>
