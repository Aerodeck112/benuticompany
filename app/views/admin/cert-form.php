<?php
use Benuti\Certs;
$v = static fn (string $k) => e($old[$k] ?? '');
$expired = $c && Certs::expired($c);
$public = $c ? Certs::publicFile($c) : null;
?>
<p class="crumb"><a href="<?= e(url('admin/certs')) ?>">Certificări și documente</a></p>
<h1><?= $c ? e($c['name']) : 'Document nou' ?></h1>
<?php if ($error): ?><div class="flash flash--err" role="alert"><?= e($error) ?></div><?php endif; ?>
<?php if ($c): ?>
<section class="card card--state">
  <h2>Publicare</h2>
<?php if ($expired): ?>
  <p><span class="chip chip--expired">Expirat</span> Documentul a expirat la <?= e(fmt_date($c['expires_at'])) ?> și nu este afișat pe site<?= (int) $c['published'] ? ', deși era publicat' : '' ?>. Încărcați documentul reînnoit și actualizați data de expirare.</p>
<?php elseif ((int) $c['published']): ?>
  <p><span class="chip chip--won">Public</span> Vizibil pe site din <?= e(fmt_date($c['published_at'], true)) ?>.
    <?= $public ? 'Vizitatorii pot deschide ' . ($public['slot'] === 'public' ? 'copia pentru public' : '<strong>documentul original</strong>') . '.' : 'Nu are fișier: apare doar în listă.' ?></p>
  <form method="post" action="<?= e(url('admin/certs/' . $c['id'] . '/publish')) ?>"><?= csrf_field() ?><input type="hidden" name="publish" value="0"><button class="btn" type="submit">Retrage de pe site</button></form>
<?php else: ?>
  <p><span class="chip chip--new">Privat</span> Documentul nu apare pe site și fișierul nu poate fi accesat din exterior.</p>
  <p><?= $public ? 'La publicare, vizitatorii vor putea deschide ' . ($public['slot'] === 'public' ? 'copia pentru public' : '<strong>documentul original</strong>. Dacă originalul conține date pe care nu vreți să le arătați, încărcați mai întâi o copie pentru public') . '.' : 'Nu are fișier: la publicare va apărea doar în listă, cu datele de mai jos.' ?></p>
  <form method="post" action="<?= e(url('admin/certs/' . $c['id'] . '/publish')) ?>"><?= csrf_field() ?><input type="hidden" name="publish" value="1"><button class="btn btn--primary" type="submit">Publică pe site</button></form>
<?php endif; ?>
</section>
<?php endif; ?>
<form method="post" action="<?= e(url($c ? 'admin/certs/' . $c['id'] : 'admin/certs/new')) ?>" enctype="multipart/form-data" class="form">
  <?= csrf_field() ?>
  <section class="card">
    <h2>Detalii</h2>
    <div class="grid">
      <div class="field"><label for="c-name">Denumire (română)</label><input id="c-name" name="name" type="text" value="<?= $v('name') ?>" maxlength="190" required></div>
      <div class="field"><label for="c-name_it">Denumire în italiană (opțional)</label><input id="c-name_it" name="name_it" type="text" value="<?= $v('name_it') ?>" maxlength="190" lang="it"></div>
      <div class="field"><label for="c-name_en">Denumire în engleză (opțional)</label><input id="c-name_en" name="name_en" type="text" value="<?= $v('name_en') ?>" maxlength="190" lang="en"></div>
      <div class="field"><label for="c-issuer">Emitent</label><input id="c-issuer" name="issuer" type="text" value="<?= $v('issuer') ?>" maxlength="190"></div>
      <div class="field"><label for="c-number">Număr (opțional)</label><input id="c-number" name="number" type="text" value="<?= $v('number') ?>" maxlength="80"></div>
      <div class="field"><label for="c-issued">Data emiterii</label><input id="c-issued" name="issued_at" type="date" value="<?= $v('issued_at') ?>"></div>
      <div class="field"><label for="c-expires">Data expirării (opțional)</label><input id="c-expires" name="expires_at" type="date" value="<?= $v('expires_at') ?>"><small>După această dată documentul este retras automat de pe site.</small></div>
    </div>
  </section>
  <section class="card">
    <h2>Fișiere</h2>
    <p class="muted">PDF, JPG, PNG sau WebP, maximum 10 MB. Fișierele sunt păstrate în afara zonei publice.</p>
<?php foreach (['private' => ['Document original', 'Rămâne privat. Este afișat public numai dacă publicați documentul fără copie pentru public.'], 'public' => ['Copie pentru public (opțional)', 'O variantă pregătită pentru afișare, de exemplu cu datele sensibile acoperite. Dacă există, numai ea este afișată vizitatorilor.']] as $slot => [$label, $hint]): ?>
    <div class="field">
      <label for="c-<?= $slot ?>"><?= e($label) ?></label>
<?php if ($c && $c[$slot . '_file']): ?>
      <p><a href="<?= e(url('admin/certs/' . $c['id'] . '/file/' . $slot)) ?>" target="_blank" rel="noopener"><?= e($c[$slot . '_name']) ?></a> <label class="check"><input type="checkbox" name="remove_<?= $slot ?>" value="1"> Șterge fișierul</label></p>
<?php endif; ?>
      <input id="c-<?= $slot ?>" type="file" name="<?= $slot ?>_file" accept="application/pdf,image/jpeg,image/png,image/webp">
      <small><?= e($hint) ?></small>
    </div>
<?php endforeach; ?>
  </section>
  <p><button class="btn btn--primary btn--big" type="submit">Salvează documentul</button></p>
</form>
<?php if ($c): ?>
<details class="card card--danger">
  <summary>Ștergere</summary>
  <p>Șterge documentul și fișierele lui. Operațiunea nu poate fi anulată.</p>
  <form method="post" action="<?= e(url('admin/certs/' . $c['id'] . '/delete')) ?>"><?= csrf_field() ?><button class="btn btn--danger" type="submit">Șterge documentul</button></form>
</details>
<?php endif; ?>
