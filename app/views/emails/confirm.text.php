<?php use Benuti\I18n; use Benuti\Requests;
$t = static fn (string $k, array $v = []) => I18n::t($k, $v, $lang);
echo $t($r['type'] === 'transport' ? 'mail.confirm_quote.intro' : 'mail.confirm_contact.intro', ['name' => $r['contact_name']]) . "\n\n";
echo $t('mail.ref') . ': ' . $r['reference'] . "\n";
if ($r['type'] === 'transport') {
    echo $t('mail.route') . ': ' . Requests::route($r, $lang) . "\n" . $t('mail.date') . ': ' . ($r['load_date'] ? fmt_date($r['load_date']) : $t('mail.date_flexible')) . "\n" . $t('mail.cargo') . ': ' . $r['cargo'] . "\n";
} else {
    echo $t('mail.message') . ': ' . $r['message'] . "\n";
}
echo "\n" . $t('mail.outro') . "\n\nBenuti Company SRL\n" . setting('company.email') . "\n";
