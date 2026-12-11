<?php use Benuti\App; $size = static fn (int $b) => $b > 1048576 ? round($b / 1048576, 1) . ' MB' : max(1, (int) round($b / 1024)) . ' KB'; ?>
<h1>Sistem</h1>
<section class="card">
  <dl class="kv">
    <div><dt>Versiunea aplicației</dt><dd><?= e(App::version()) ?></dd></div>
    <div><dt>PHP</dt><dd><?= e(PHP_VERSION) ?></dd></div>
    <div><dt>Baza de date</dt><dd><?= e($dbVersion) ?></dd></div>
    <div><dt>Limită încărcare fișiere</dt><dd><?= e($uploadMax) ?></dd></div>
  </dl>
<?php if ($pendingMigrations && !$pending): ?><div class="flash flash--warn">Există migrări neaplicate: <?= e(implode(', ', $pendingMigrations)) ?>. Aplicați din nou pachetul de actualizare.</div><?php endif; ?>
</section>

<section class="card">
  <h2>Mod de mentenanță</h2>
  <p><?= $maintenance ? '<span class="chip chip--lost">Activ</span> Vizitatorii văd pagina de mentenanță, cu telefonul și e-mailul firmei. Panoul rămâne accesibil.' : 'Site-ul este deschis vizitatorilor. În mentenanță, paginile publice afișează un mesaj scurt cu datele de contact; panoul rămâne accesibil.' ?></p>
  <form method="post" action="<?= e(url('admin/system/maintenance')) ?>"><?= csrf_field() ?><input type="hidden" name="on" value="<?= $maintenance ? '0' : '1' ?>"><button class="btn<?= $maintenance ? ' btn--primary' : '' ?>" type="submit"><?= $maintenance ? 'Oprește mentenanța' : 'Pornește mentenanța' ?></button></form>
</section>

<section class="card">
  <h2>Backup</h2>
  <p>Un backup conține baza de date, documentele încărcate, imaginile de identitate și fișierul de configurare. Descărcați-l și păstrați-l în afara serverului: arhiva conține date de acces.</p>
  <form method="post" action="<?= e(url('admin/system/backup')) ?>"><?= csrf_field() ?><button class="btn btn--primary" type="submit">Creează backup acum</button></form>
<?php if ($backups): ?>
  <ul class="files">
<?php foreach ($backups as $b): ?>
    <li><span><strong><?= e($b['name']) ?></strong><br><?= e(date('d.m.Y H:i', $b['time'])) ?> · <?= $size($b['size']) ?></span>
      <span class="files__actions"><a class="btn" href="<?= e(url('admin/system/backup/' . $b['name'])) ?>">Descarcă</a>
      <form method="post" action="<?= e(url('admin/system/backup/' . $b['name'] . '/delete')) ?>"><?= csrf_field() ?><button class="btn btn--danger" type="submit" data-confirm="Ștergeți backupul <?= e($b['name']) ?>?">Șterge</button></form></span></li>
<?php endforeach; ?>
  </ul>
<?php else: ?>
  <p class="muted">Nu există încă niciun backup.</p>
<?php endif; ?>
</section>

<section class="card" id="actualizare">
  <h2>Actualizare</h2>
<?php if ($pending): ?>
  <div class="flash flash--err">Actualizarea <?= e($pending['from']) ?> → <?= e($pending['to']) ?> a început la <?= e(fmt_date($pending['started_at'], true)) ?> și nu s-a încheiat. <a href="<?= e(url('admin/system/update/finish')) ?>">Finalizează actualizarea</a></div>
<?php elseif ($package && $package['manifest']): $m = $package['manifest']; ?>
  <dl class="kv">
    <div><dt>Pachet încărcat</dt><dd>versiunea <?= e($m['version']) ?></dd></div>
    <div><dt>Semnătură</dt><dd><span class="chip chip--won">Validă</span></dd></div>
    <div><dt>Construit la</dt><dd><?= e(fmt_date($m['built_at'] ?? '', true)) ?></dd></div>
    <div><dt>Fișiere</dt><dd><?= count($m['files']) ?></dd></div>
<?php if (!empty($m['notes'])): ?>    <div class="kv__wide"><dt>Note</dt><dd><?= nl2br(e($m['notes'])) ?></dd></div>
<?php endif; ?>
  </dl>
<?php if ($package['ok']): ?>
  <p>La aplicare: site-ul intră în mentenanță, se face automat un backup complet (date și cod), se înlocuiesc fișierele aplicației și se aplică migrările. Configurarea, documentele încărcate și datele din CRM nu sunt atinse. Dacă un pas eșuează, versiunea <?= e(App::version()) ?> este pusă la loc.</p>
  <div class="actions actions--row">
    <form method="post" action="<?= e(url('admin/system/update/apply')) ?>"><?= csrf_field() ?><button class="btn btn--primary btn--big" type="submit" data-confirm="Aplicați actualizarea la versiunea <?= e($m['version']) ?>?">Aplică actualizarea <?= e(App::version()) ?> → <?= e($m['version']) ?></button></form>
    <form method="post" action="<?= e(url('admin/system/update/cancel')) ?>"><?= csrf_field() ?><button class="btn" type="submit">Renunță</button></form>
  </div>
<?php else: ?>
  <div class="flash flash--err"><ul><?php foreach ($package['errors'] as $e2): ?><li><?= e($e2) ?></li><?php endforeach; ?></ul></div>
  <form method="post" action="<?= e(url('admin/system/update/cancel')) ?>"><?= csrf_field() ?><button class="btn" type="submit">Elimină pachetul</button></form>
<?php endif; ?>
<?php else: ?>
  <p>Încărcați pachetul de actualizare primit (fișier <code>benuti-company-X.Y.Z-update.zip</code>). Pachetul este verificat înainte de orice modificare: semnătura emitentului, versiunea și fiecare fișier din arhivă.</p>
  <form method="post" action="<?= e(url('admin/system/update')) ?>" enctype="multipart/form-data" class="form form--inline">
    <?= csrf_field() ?>
    <div class="field field--grow"><label for="package">Pachet de actualizare (.zip)</label><input id="package" type="file" name="package" accept=".zip,application/zip" required></div>
    <button class="btn btn--primary" type="submit">Încarcă și verifică</button>
  </form>
<?php endif; ?>
</section>
