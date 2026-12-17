<?php
use Benuti\App;
use Benuti\Certs;
use Benuti\I18n;
use Benuti\Settings;

$lang = I18n::lang();
$page = $page ?? 'home';
$phones = Settings::phones();
$mainPhone = $phones[0]['number'] ?? '';
$email = (string) Settings::get('company.email');
$brand = (string) Settings::get('company.brand');
$hasCerts = (bool) Certs::published();
$isPage = isset(I18n::SLUGS[$page]);
$canonical = $isPage ? abs_url(I18n::path($page, $lang)) : null;
$dark = $page === 'home';
$logoDark = Settings::get('brand.logo_dark') ? url('uploads/brand/' . Settings::get('brand.logo_dark')) : asset('brand/benuti-logo-on-dark.svg');
$logoLight = Settings::get('brand.logo_light') ? url('uploads/brand/' . Settings::get('brand.logo_light')) : asset('brand/benuti-logo-on-light.svg');
$og = Settings::get('brand.og_image') ? abs_url('uploads/brand/' . Settings::get('brand.og_image')) : App::origin() . asset('img/og-default.jpg');
$accent = (string) Settings::get('brand.accent');
$nav = ['europe', 'italy', 'company'];
if ($hasCerts) {
    $nav[] = 'certs';
}
$nav[] = 'contact';
$address = Settings::address();
$org = array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    'name' => $brand,
    'legalName' => (string) Settings::get('company.legal_name'),
    'url' => abs_url(''),
    'logo' => App::origin() . url('assets/brand/icon-512.png'),
    'email' => $email,
    'telephone' => array_map(static fn ($p) => substr(tel_href($p['number']), 4), $phones),
    'taxID' => trim((string) Settings::get('company.cui')),
    'address' => $address ? array_filter([
        '@type' => 'PostalAddress', 'streetAddress' => $address['street'], 'addressLocality' => $address['city'],
        'addressRegion' => $address['county'], 'postalCode' => $address['postal'], 'addressCountry' => $address['country'],
    ]) : null,
]);
?>
<!doctype html>
<html lang="<?= e($lang) ?>" class="no-js"<?= preg_match('/^#[0-9a-fA-F]{6}$/', $accent) && strcasecmp($accent, '#FF6A13') ? ' style="--accent:' . e($accent) . '"' : '' ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? $brand) ?></title>
<?php if (!empty($description)): ?><meta name="description" content="<?= e($description) ?>">
<?php endif; ?>
<?php if (!empty($noindex) || !$isPage): ?><meta name="robots" content="noindex, follow">
<?php else: ?><link rel="canonical" href="<?= e($canonical) ?>">
<?php foreach (array_keys(I18n::LANGS) as $l): ?><link rel="alternate" hreflang="<?= $l ?>" href="<?= e(abs_url(I18n::path($page, $l))) ?>">
<?php endforeach; ?><link rel="alternate" hreflang="x-default" href="<?= e(abs_url(I18n::path($page, I18n::DEFAULT))) ?>">
<?php endif; ?>
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= e($brand) ?>">
<meta property="og:title" content="<?= e($title ?? $brand) ?>">
<?php if (!empty($description)): ?><meta property="og:description" content="<?= e($description) ?>">
<?php endif; ?>
<?php if ($canonical): ?><meta property="og:url" content="<?= e($canonical) ?>">
<?php endif; ?>
<meta property="og:locale" content="<?= e(I18n::LOCALES[$lang]) ?>">
<meta property="og:image" content="<?= e($og) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#0A2530">
<link rel="icon" href="<?= e(url('favicon.ico')) ?>" sizes="32x32">
<link rel="icon" href="<?= e(asset('brand/favicon.svg')) ?>" type="image/svg+xml">
<link rel="apple-touch-icon" href="<?= e(asset('brand/apple-touch-icon.png')) ?>">
<link rel="preload" href="<?= e(url('assets/fonts/barlow-condensed-latin-700-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e(url('assets/fonts/barlow-latin-400-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
<script type="application/ld+json"><?= json_encode($org, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script type="module" src="<?= e(asset('js/site.js')) ?>"></script>
</head>
<body class="page-<?= e($page) ?><?= $dark ? ' has-dark-top' : '' ?>">
<a class="skip" href="#main"><?= e(t('nav.skip')) ?></a>
<header class="top<?= $dark ? ' top--dark' : '' ?>" data-top>
  <div class="wrap top__in">
    <a class="top__logo" href="<?= e(page_url('home')) ?>" aria-label="<?= e($brand) ?>: <?= e(t('nav.home')) ?>">
      <img src="<?= e($dark ? $logoDark : $logoLight) ?>" alt="<?= e($brand) ?>" width="165" height="44">
    </a>
    <button class="top__toggle" type="button" aria-expanded="false" aria-controls="nav" data-nav-toggle>
      <span class="top__toggle-bars" aria-hidden="true"></span><span class="vh" data-open="<?= e(t('nav.menu')) ?>" data-close="<?= e(t('nav.close')) ?>"><?= e(t('nav.menu')) ?></span>
    </button>
    <nav class="top__nav" id="nav" aria-label="<?= e(t('nav.main')) ?>">
      <ul class="top__links">
<?php foreach ($nav as $n): ?>
        <li><a href="<?= e(page_url($n)) ?>"<?= $n === $page ? ' aria-current="page"' : '' ?>><?= e(t('nav.' . $n)) ?></a></li>
<?php endforeach; ?>
      </ul>
      <ul class="top__langs" aria-label="<?= e(t('nav.lang')) ?>">
<?php foreach (I18n::LANGS as $l => $name): ?>
        <li><a href="<?= e($isPage ? page_url($page, $l) : url($l . '/')) ?>" lang="<?= $l ?>" hreflang="<?= $l ?>"<?= $l === $lang ? ' aria-current="true"' : '' ?> title="<?= e($name) ?>"><?= strtoupper($l) ?></a></li>
<?php endforeach; ?>
      </ul>
      <a class="btn btn--accent top__cta" href="<?= e(page_url('quote')) ?>"><?= e(t('nav.quote')) ?></a>
    </nav>
  </div>
</header>
<main id="main">
<?= $content ?>
</main>
<footer class="foot">
  <div class="wrap foot__in">
    <div class="foot__brand">
      <img src="<?= e($logoDark) ?>" alt="<?= e($brand) ?>" width="165" height="44" loading="lazy">
      <p><?= e(t('ui.footer.tagline')) ?></p>
    </div>
    <div>
      <h2 class="foot__h"><?= e(t('ui.footer.contact')) ?></h2>
      <ul class="foot__list">
<?php foreach ($phones as $p): ?>
        <li><a href="<?= e(tel_href($p['number'])) ?>"><?= e($p['number']) ?></a><?= $p['label'] !== '' ? ' <span class="foot__muted">' . e($p['label']) . '</span>' : '' ?></li>
<?php endforeach; ?>
        <li><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></li>
<?php if ($address): ?>
        <li class="foot__muted"><?= e($address['street']) ?>, <?= e(trim($address['postal'] . ' ' . $address['city'])) ?><?= $address['county'] !== '' ? ', ' . e($address['county']) : '' ?></li>
<?php endif; ?>
      </ul>
    </div>
    <div>
      <h2 class="foot__h"><?= e(t('ui.footer.pages')) ?></h2>
      <ul class="foot__list">
<?php foreach ([...$nav, 'quote', 'privacy'] as $n): ?>
        <li><a href="<?= e(page_url($n)) ?>"><?= e(t('nav.' . $n)) ?></a></li>
<?php endforeach; ?>
      </ul>
    </div>
  </div>
  <div class="wrap foot__base">
    <p><?= e(t('ui.footer.rights', ['year' => date('Y')])) ?><?php
      $legal = array_filter([trim((string) Settings::get('company.cui')) !== '' ? 'CUI ' . Settings::get('company.cui') : '', trim((string) Settings::get('company.reg_com'))]);
      echo $legal ? ' · ' . e(implode(' · ', $legal)) : ''; ?></p>
    <p><a lang="en" href="https://vitim.ro/servicii/site-uri-web" rel="noopener" target="_blank">Powered by VITIM</a></p>
  </div>
</footer>
<?php if (empty($hideBar) && $mainPhone !== ''): ?>
<div class="bar" data-bar>
  <a class="bar__call" href="<?= e(tel_href($mainPhone)) ?>"><svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20"><path fill="currentColor" d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1z"/></svg><?= e(t('ui.call')) ?></a>
  <a class="bar__quote" href="<?= e(page_url('quote')) ?>"><?= e(t('ui.quote_short')) ?></a>
</div>
<?php endif; ?>
</body>
</html>
