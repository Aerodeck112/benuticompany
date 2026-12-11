<?php
use Benuti\Auth;
use Benuti\Updater;
$admin = ($user['role'] ?? '') === 'admin';
$items = [['dashboard', 'admin', 'Panou'], ['requests', 'admin/requests', 'Solicitări'], ['new', 'admin/requests/new', 'Adaugă solicitare']];
$adminItems = [['content', 'admin/content', 'Conținut'], ['certs', 'admin/certs', 'Certificări'], ['settings', 'admin/settings', 'Setări'], ['users', 'admin/users', 'Utilizatori'], ['audit', 'admin/audit', 'Jurnal'], ['system', 'admin/system', 'Sistem']];
$pending = $admin ? Updater::pending() : null;
?>
<!doctype html>
<html lang="ro">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> · Panou Benuti Company</title>
<link rel="icon" href="<?= e(asset('brand/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
<script type="module" src="<?= e(asset('js/admin.js')) ?>"></script>
</head>
<body>
<a class="skip" href="#main">Sari la conținut</a>
<div class="shell">
  <header class="side">
    <a class="side__logo" href="<?= e(url('admin')) ?>"><img src="<?= e(asset('brand/benuti-logo-on-dark.svg')) ?>" alt="Benuti Company — panou" width="150" height="40"></a>
    <button class="side__toggle" type="button" aria-expanded="false" aria-controls="side-nav" data-side-toggle>Meniu</button>
    <nav class="side__nav" id="side-nav" aria-label="Meniul panoului">
      <ul>
<?php foreach ($items as [$key, $href, $label]): ?>
        <li><a href="<?= e(url($href)) ?>"<?= $section === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
<?php endforeach; ?>
      </ul>
<?php if ($admin): ?>
      <p class="side__label">Administrare</p>
      <ul>
<?php foreach ($adminItems as [$key, $href, $label]): ?>
        <li><a href="<?= e(url($href)) ?>"<?= $section === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
<?php endforeach; ?>
      </ul>
<?php endif; ?>
      <div class="side__user">
        <a href="<?= e(url('admin/account')) ?>"<?= $section === 'account' ? ' aria-current="page"' : '' ?>><?= e($user['name']) ?><small><?= e(Auth::ROLES[$user['role']] ?? '') ?></small></a>
        <form method="post" action="<?= e(url('admin/logout')) ?>"><?= csrf_field() ?><button type="submit" class="linkbtn">Ieșire</button></form>
        <a href="<?= e(url('ro/')) ?>" target="_blank" rel="noopener">Vezi site-ul</a>
      </div>
    </nav>
  </header>
  <main class="main" id="main">
<?php if ($pending): ?>
    <div class="flash flash--err" role="alert">O actualizare (<?= e($pending['from']) ?> → <?= e($pending['to']) ?>) nu a fost încheiată. <a href="<?= e(url('admin/system/update/finish')) ?>">Finalizează actualizarea</a></div>
<?php endif; ?>
<?php foreach ($flashes as $f): ?>
    <div class="flash flash--<?= e($f['type']) ?>" role="<?= $f['type'] === 'err' ? 'alert' : 'status' ?>"><?= e($f['message']) ?></div>
<?php endforeach; ?>
    <?= $content ?>
  </main>
</div>
<nav class="tabs" aria-label="Acces rapid">
  <a href="<?= e(url('admin')) ?>"<?= $section === 'dashboard' ? ' aria-current="page"' : '' ?>>Panou</a>
  <a href="<?= e(url('admin/requests')) ?>"<?= $section === 'requests' ? ' aria-current="page"' : '' ?>>Solicitări</a>
  <a href="<?= e(url('admin/requests/new')) ?>"<?= $section === 'new' ? ' aria-current="page"' : '' ?>>Adaugă</a>
</nav>
</body>
</html>
