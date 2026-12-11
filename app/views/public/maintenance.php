<?php
$phone = Benuti\Settings::phones()[0]['number'] ?? '';
$email = (string) Benuti\Settings::get('company.email');
$text = e(t('ui.maintenance.text'));
$text = str_replace('{phone}', '<a href="' . e(tel_href($phone)) . '">' . e($phone) . '</a>', $text);
$text = str_replace('{email}', '<a href="mailto:' . e($email) . '">' . e($email) . '</a>', $text);
?>
<!doctype html>
<html lang="<?= e(Benuti\I18n::lang()) ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title><?= e(t('ui.maintenance.title')) ?> | Benuti Company</title>
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>"></head>
<body class="maint">
  <main class="maint__in">
    <img src="<?= e(asset('brand/benuti-logo-on-dark.svg')) ?>" alt="Benuti Company" width="210" height="56">
    <h1><?= e(t('ui.maintenance.title')) ?></h1>
    <p><?= $text ?></p>
  </main>
</body>
</html>
