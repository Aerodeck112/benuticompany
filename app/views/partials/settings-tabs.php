<nav class="subnav" aria-label="Setări">
  <a href="<?= e(url('admin/settings')) ?>"<?= $tab === 'company' ? ' aria-current="page"' : '' ?>>Datele firmei</a>
  <a href="<?= e(url('admin/settings/brand')) ?>"<?= $tab === 'brand' ? ' aria-current="page"' : '' ?>>Identitate vizuală</a>
  <a href="<?= e(url('admin/settings/mail')) ?>"<?= $tab === 'mail' ? ' aria-current="page"' : '' ?>>E-mail (SMTP)</a>
</nav>
