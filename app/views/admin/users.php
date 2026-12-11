<div class="head"><h1>Utilizatori</h1><a class="btn btn--primary" href="<?= e(url('admin/users/new')) ?>">Adaugă utilizator</a></div>
<p class="muted">Administratorul configurează site-ul, utilizatorii și conținutul. Dispecerul lucrează numai cu solicitările.</p>
<ul class="list">
<?php foreach ($rows as $u): ?>
  <li><a href="<?= e(url('admin/users/' . $u['id'])) ?>">
    <strong><?= e($u['name']) ?> <span class="chip chip--<?= $u['role'] === 'admin' ? 'offered' : 'review' ?>"><?= e(Benuti\Auth::ROLES[$u['role']] ?? $u['role']) ?></span><?= $u['active'] ? '' : ' <span class="chip chip--lost">Dezactivat</span>' ?></strong>
    <span><?= e($u['email']) ?> · <?= $u['last_login_at'] ? 'ultima autentificare ' . e(fmt_date($u['last_login_at'], true)) : 'nu s-a autentificat încă' ?></span>
  </a></li>
<?php endforeach; ?>
</ul>
