<?php use Benuti\I18n; use Benuti\Requests;
echo Requests::TYPES[$r['type']] . " nouă: " . $r['reference'] . "\n\n";
if ($r['type'] === 'transport') {
    echo "Rută: " . Requests::route($r, 'ro') . "\nData încărcării: " . ($r['load_date'] ? fmt_date($r['load_date']) : 'flexibilă') . ($r['date_flexible'] && $r['load_date'] ? ' (flexibilă)' : '') . "\nMarfă: " . $r['cargo'] . "\n";
} else {
    echo "Mesaj: " . $r['message'] . "\n";
}
echo "\nContact: " . $r['contact_name'] . ($r['company'] ? ', ' . $r['company'] : '') . "\n" . ($r['phone'] ? "Telefon: " . $r['phone'] . "\n" : '') . ($r['email'] ? "E-mail: " . $r['email'] . "\n" : '');
echo "\nPanou: " . abs_url('admin/requests/' . $r['id']) . "\n";
