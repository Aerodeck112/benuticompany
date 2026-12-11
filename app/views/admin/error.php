<!doctype html>
<html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Eroare · Panou Benuti Company</title>
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>"></head>
<body class="guest"><main class="guest__box">
<h1><?= ['403' => 'Acces interzis', '404' => 'Pagina nu există', '405' => 'Operațiune nepermisă'][(string) $status] ?? 'A apărut o eroare' ?></h1>
<p><?= $status === 403 ? 'Contul dumneavoastră nu are dreptul să deschidă această pagină. Dacă aveți nevoie de acces, vorbiți cu un administrator.' : ($status >= 500 ? 'Eroarea a fost înregistrată în storage/logs/app.log. Încercați din nou.' : 'Verificați adresa sau întoarceți-vă în panou.') ?></p>
<p><a class="btn btn--primary" href="<?= e(url('admin')) ?>">Înapoi în panou</a></p>
</main></body></html>
