<?php
use Benuti\Auth;
use Benuti\I18n;
use Benuti\Requests;
$transport = $r['type'] === 'transport';
$kinds = ['created' => 'Înregistrare', 'status' => 'Stare', 'note' => 'Notiță', 'assign' => 'Responsabil', 'followup' => 'Revenire', 'email' => 'E-mail', 'edit' => 'Editare'];
$units = ['pallets' => 'paleți', 'parcels' => 'colete'];
?>
<p class="crumb"><a href="<?= e(url('admin/requests')) ?>">Solicitări</a></p>
<div class="head">
  <h1><?= e($r['reference']) ?> <span class="chip chip--<?= e($r['status']) ?>"><?= e(Requests::STATUSES[$r['status']]) ?></span></h1>
  <a class="btn" href="<?= e(url('admin/requests/' . $r['id'] . '/edit')) ?>">Editează datele</a>
</div>
<p class="muted"><?= e(Requests::TYPES[$r['type']]) ?> · <?= e(Requests::SOURCES[$r['source']] ?? $r['source']) ?> · limba <?= e(I18n::LANGS[$r['lang']] ?? $r['lang']) ?> · primită <?= e(fmt_date($r['created_at'], true)) ?></p>

<div class="cols">
  <div>
    <section class="card">
      <h2>Contact</h2>
      <p class="contact-name"><?= e($r['contact_name']) ?><?= $r['company'] ? ' <span class="muted">· ' . e($r['company']) . '</span>' : '' ?></p>
      <p class="contact-actions">
<?php if ($r['phone']): ?>        <a class="btn btn--primary btn--big" href="<?= e(tel_href($r['phone'])) ?>">Sună <?= e($r['phone']) ?></a>
<?php endif; ?>
<?php if ($r['email']): ?>        <a class="btn btn--big" href="mailto:<?= e($r['email']) ?>?subject=<?= rawurlencode($r['reference']) ?>">Scrie la <?= e($r['email']) ?></a>
<?php endif; ?>
      </p>
    </section>

<?php if ($transport): ?>
    <section class="card">
      <h2>Rută și marfă</h2>
      <dl class="kv">
        <div><dt>Încărcare</dt><dd><?= e(I18n::country($r['load_country'], 'ro')) ?>, <?= e($r['load_city']) ?></dd></div>
        <div><dt>Descărcare</dt><dd><?= e(I18n::country($r['unload_country'], 'ro')) ?>, <?= e($r['unload_city']) ?></dd></div>
        <div><dt>Data încărcării</dt><dd><?= $r['load_date'] ? e(fmt_date($r['load_date'])) : 'nespecificată' ?><?= $r['date_flexible'] ? ' · dată flexibilă' : '' ?></dd></div>
        <div class="kv__wide"><dt>Marfă</dt><dd><?= nl2br(e($r['cargo'])) ?></dd></div>
<?php if ($r['weight'] !== null): ?>        <div><dt>Greutate</dt><dd><?= e(rtrim(rtrim((string) $r['weight'], '0'), '.')) ?> <?= $r['weight_unit'] === 't' ? 'tone' : 'kg' ?></dd></div>
<?php endif; ?>
<?php if ($r['pieces'] !== null): ?>        <div><dt>Paleți / colete</dt><dd><?= (int) $r['pieces'] ?> <?= e($units[$r['pieces_unit']] ?? '') ?></dd></div>
<?php endif; ?>
<?php if ($r['dimensions']): ?>        <div><dt>Dimensiuni</dt><dd><?= e($r['dimensions']) ?></dd></div>
<?php endif; ?>
<?php if ($r['notes']): ?>        <div class="kv__wide"><dt>Observațiile solicitantului</dt><dd><?= nl2br(e($r['notes'])) ?></dd></div>
<?php endif; ?>
      </dl>
    </section>
<?php else: ?>
    <section class="card"><h2>Mesaj</h2><p><?= nl2br(e($r['message'])) ?></p></section>
<?php endif; ?>

    <section class="card" id="istoric">
      <h2>Notițe interne și istoric</h2>
      <form method="post" action="<?= e(url('admin/requests/' . $r['id'] . '/note')) ?>" class="form">
        <?= csrf_field() ?>
        <div class="field"><label for="note">Notiță nouă</label><textarea id="note" name="body" rows="3" required maxlength="4000" placeholder="Ce s-a discutat, ce urmează"></textarea><small>Notițele sunt vizibile doar în panou.</small></div>
        <button class="btn btn--primary" type="submit">Salvează notița</button>
      </form>
      <ol class="timeline">
<?php foreach ($events as $ev): ?>
        <li class="timeline__item timeline__item--<?= e($ev['kind']) ?>">
          <p class="timeline__meta"><strong><?= e($kinds[$ev['kind']] ?? $ev['kind']) ?></strong> · <?= e(fmt_date($ev['created_at'], true)) ?> · <?= e($ev['user_label'] ?: 'sistem') ?></p>
          <p><?= nl2br(e($ev['body'])) ?></p>
        </li>
<?php endforeach; ?>
      </ol>
    </section>
  </div>

  <div>
    <section class="card">
      <h2>Stare</h2>
      <p>Flux: Nouă → În analiză → Ofertă trimisă → Câștigată / Pierdută.</p>
      <div class="actions">
<?php foreach ($transitions as $to => $label): ?>
        <form method="post" action="<?= e(url('admin/requests/' . $r['id'] . '/status')) ?>">
          <?= csrf_field() ?><input type="hidden" name="to" value="<?= e($to) ?>">
<?php if ($to === 'lost'): ?>
          <div class="field"><label for="reason">Motiv (opțional)</label><input id="reason" type="text" name="reason" maxlength="300"></div>
<?php endif; ?>
          <button class="btn <?= in_array($to, ['review', 'offered', 'won'], true) && $r['status'] !== 'offered' || $to === 'won' ? 'btn--primary' : '' ?> btn--block" type="submit"><?= e($label) ?></button>
        </form>
<?php endforeach; ?>
      </div>
    </section>

    <section class="card">
      <h2>Responsabil și revenire</h2>
      <form method="post" action="<?= e(url('admin/requests/' . $r['id'] . '/manage')) ?>" class="form">
        <?= csrf_field() ?>
        <div class="field"><label for="assigned_to">Responsabil</label><select id="assigned_to" name="assigned_to"><option value="">Nealocată</option><?php foreach ($users as $u): if (!$u['active'] && (int) $u['id'] !== (int) $r['assigned_to']) { continue; } ?><option value="<?= (int) $u['id'] ?>"<?= (int) $r['assigned_to'] === (int) $u['id'] ? ' selected' : '' ?>><?= e($u['name']) ?><?= $u['active'] ? '' : ' (inactiv)' ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="follow_up_at">Dată de revenire</label><input id="follow_up_at" type="date" name="follow_up_at" value="<?= e($r['follow_up_at']) ?>"><small>Solicitarea apare în „Reveniri scadente” începând cu această zi.</small></div>
        <button class="btn btn--primary btn--block" type="submit">Salvează</button>
      </form>
    </section>

    <section class="card" id="emailuri">
      <h2>E-mailuri</h2>
<?php if (!$emails): ?>
      <p class="muted">Pentru această solicitare nu au fost generate e-mailuri (înregistrare manuală).</p>
<?php endif; ?>
      <ul class="mails">
<?php foreach ($emails as $m): ?>
        <li>
          <p><strong><?= $m['kind'] === 'notify' ? 'Notificare internă' : 'Confirmare către solicitant' ?></strong><br><?= e($m['recipient']) ?></p>
          <p><span class="chip chip--mail-<?= e($m['status']) ?>"><?= ['sent' => 'Trimis', 'failed' => 'Netrimis', 'pending' => 'În așteptare'][$m['status']] ?? e($m['status']) ?></span>
            <?= $m['sent_at'] ? e(fmt_date($m['sent_at'], true)) : '' ?> · <?= (int) $m['attempts'] ?> <?= (int) $m['attempts'] === 1 ? 'încercare' : 'încercări' ?></p>
<?php if ($m['status'] !== 'sent' && $m['error']): ?>          <p class="mails__err"><?= e($m['error']) ?></p>
<?php endif; ?>
          <form method="post" action="<?= e(url('admin/requests/' . $r['id'] . '/email/' . $m['id'])) ?>"><?= csrf_field() ?><button class="btn" type="submit"><?= $m['status'] === 'sent' ? 'Trimite din nou' : 'Retrimite' ?></button></form>
        </li>
<?php endforeach; ?>
      </ul>
    </section>

<?php if (Auth::isAdmin()): ?>
    <details class="card card--danger">
      <summary>Ștergere definitivă</summary>
      <p>Șterge solicitarea, notițele și istoricul ei. Folosiți opțiunea pentru cereri de ștergere a datelor personale. Operațiunea nu poate fi anulată.</p>
      <form method="post" action="<?= e(url('admin/requests/' . $r['id'] . '/delete')) ?>" class="form">
        <?= csrf_field() ?>
        <div class="field"><label for="confirm">Scrieți referința <?= e($r['reference']) ?> pentru confirmare</label><input id="confirm" name="confirm" type="text" required autocomplete="off"></div>
        <button class="btn btn--danger" type="submit">Șterge solicitarea</button>
      </form>
    </details>
<?php endif; ?>
  </div>
</div>
