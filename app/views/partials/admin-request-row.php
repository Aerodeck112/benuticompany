<?php
use Benuti\Requests;
/** @var array $r */
$overdue = $r['follow_up_at'] && $r['follow_up_at'] <= date('Y-m-d') && in_array($r['status'], Requests::OPEN, true);
?>
<li class="req">
  <a class="req__main" href="<?= e(url('admin/requests/' . $r['id'])) ?>">
    <span class="req__ref"><?= e($r['reference']) ?></span>
    <span class="chip chip--<?= e($r['status']) ?>"><?= e(Requests::STATUSES[$r['status']] ?? $r['status']) ?></span>
    <span class="req__route"><?= $r['type'] === 'contact' ? 'Mesaj de contact: ' . e(excerpt($r['message'], 70)) : e(Requests::route($r, 'ro')) ?></span>
    <span class="req__meta">
      <?= e($r['contact_name']) ?><?= $r['company'] ? ' · ' . e($r['company']) : '' ?>
      <?php if ($r['type'] === 'transport'): ?> · Încărcare: <?= $r['load_date'] ? e(fmt_date($r['load_date'])) . ($r['date_flexible'] ? ' (flexibilă)' : '') : 'dată flexibilă' ?><?php endif; ?>
      · Primită <?= e(fmt_date($r['created_at'], true)) ?><?= $r['assignee'] ? ' · ' . e($r['assignee']) : ' · nealocată' ?>
      <?php if ($r['follow_up_at']): ?> · <strong class="<?= $overdue ? 'is-due' : '' ?>">Revenire <?= e(fmt_date($r['follow_up_at'])) ?></strong><?php endif; ?>
    </span>
  </a>
<?php if ($r['phone']): ?>
  <a class="req__call" href="<?= e(tel_href($r['phone'])) ?>" aria-label="Sună la <?= e($r['phone']) ?> (<?= e($r['contact_name']) ?>)"><?= e($r['phone']) ?></a>
<?php elseif ($r['email']): ?>
  <a class="req__call" href="mailto:<?= e($r['email']) ?>">E-mail</a>
<?php endif; ?>
</li>
