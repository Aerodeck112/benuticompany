<!doctype html>
<html lang="ro">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> · Panou Benuti Company</title>
<link rel="icon" href="<?= e(asset('brand/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="guest">
  <main class="guest__box">
    <img src="<?= e(asset('brand/benuti-logo-on-dark.svg')) ?>" alt="Benuti Company" width="180" height="48">
    <?= $content ?>
  </main>
</body>
</html>
