<?php
use Benuti\I18n;
use Benuti\Requests;
/** @var array $r @var string $lang @var bool $full */
$t = static fn (string $k) => e(I18n::t($k, [], $lang));
$row = static fn (string $label, string $value) => '<tr><td style="padding:6px 12px 6px 0;color:#3F5F6A;vertical-align:top;white-space:nowrap;">' . $label . '</td><td style="padding:6px 0;"><strong style="font-weight:600;">' . $value . '</strong></td></tr>';
$units = ['pallets' => I18n::t('form.unit_pallets', [], $lang), 'parcels' => I18n::t('form.unit_parcels', [], $lang)];
?>
<table role="presentation" cellpadding="0" cellspacing="0" style="margin:16px 0;font-size:15px;line-height:1.45;border-top:1px solid #d9d4c8;border-bottom:1px solid #d9d4c8;width:100%;">
<?= $row($t('mail.ref'), '<span style="font-size:18px;">' . e($r['reference']) . '</span>') ?>
<?php if ($r['type'] === 'transport'): ?>
<?= $row($t('mail.route'), e(Requests::route($r, $lang))) ?>
<?= $row($t('mail.date'), $r['load_date'] ? e(fmt_date($r['load_date'])) . ($r['date_flexible'] ? ' (' . $t('mail.date_flexible') . ')' : '') : $t('mail.date_flexible')) ?>
<?= $row($t('mail.cargo'), nl2br(e($r['cargo']))) ?>
<?php if (!empty($full)): ?>
<?php if ($r['weight'] !== null): ?><?= $row('Greutate', e(rtrim(rtrim((string) $r['weight'], '0'), '.')) . ' ' . ($r['weight_unit'] === 't' ? 'tone' : 'kg')) ?><?php endif; ?>
<?php if ($r['pieces'] !== null): ?><?= $row('Paleți / colete', (int) $r['pieces'] . ' ' . e($units[$r['pieces_unit']] ?? '')) ?><?php endif; ?>
<?php if ($r['dimensions']): ?><?= $row('Dimensiuni', e($r['dimensions'])) ?><?php endif; ?>
<?php if ($r['notes']): ?><?= $row('Observații', nl2br(e($r['notes']))) ?><?php endif; ?>
<?php endif; ?>
<?php else: ?>
<?= $row($t('mail.message'), nl2br(e($r['message']))) ?>
<?php endif; ?>
<?php if (!empty($full)): ?>
<?= $row('Contact', e($r['contact_name']) . ($r['company'] ? ', ' . e($r['company']) : '')) ?>
<?php if ($r['phone']): ?><?= $row('Telefon', '<a href="' . e(tel_href($r['phone'])) . '" style="color:#0A2530;">' . e($r['phone']) . '</a>') ?><?php endif; ?>
<?php if ($r['email']): ?><?= $row('E-mail', '<a href="mailto:' . e($r['email']) . '" style="color:#0A2530;">' . e($r['email']) . '</a>') ?><?php endif; ?>
<?= $row('Limba cererii', e(I18n::LANGS[$r['lang']] ?? $r['lang'])) ?>
<?php endif; ?>
</table>
