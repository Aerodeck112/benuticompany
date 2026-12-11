<?php
use Benuti\Certs;
/** @var array $phones @var array $certs */
$main = $phones[0]['number'] ?? '';
?>
<section class="hero">
  <div class="wrap hero__in">
    <div class="hero__copy">
      <p class="hero__kicker"><?= e(t('home.hero.kicker')) ?></p>
      <h1 class="hero__title"><?= e(t('home.hero.title')) ?></h1>
      <p class="hero__text"><?= e(t('home.hero.text')) ?></p>
      <div class="hero__cta">
        <a class="btn btn--accent btn--lg" href="#oferta"><?= e(t('home.hero.cta')) ?></a>
<?php if ($main !== ''): ?>
        <a class="btn btn--line btn--lg" href="<?= e(tel_href($main)) ?>"><?= e(t('home.hero.call')) ?><span class="btn__sub"><?= e($main) ?></span></a>
<?php endif; ?>
      </div>
    </div>
    <div class="hero__stage" data-hero-stage data-scene="<?= e(asset('js/hero-scene.js')) ?>">
      <picture class="hero__poster">
        <source media="(max-width: 760px)" type="image/avif" srcset="<?= e(asset('img/hero-truck-mobile.avif')) ?>">
        <source media="(max-width: 760px)" type="image/webp" srcset="<?= e(asset('img/hero-truck-mobile.webp')) ?>">
        <source type="image/avif" srcset="<?= e(asset('img/hero-truck-desktop.avif')) ?> 1440w, <?= e(asset('img/hero-truck-desktop-2160.avif')) ?> 2160w" sizes="(max-width: 1100px) 100vw, 62vw">
        <source type="image/webp" srcset="<?= e(asset('img/hero-truck-desktop.webp')) ?> 1440w, <?= e(asset('img/hero-truck-desktop-2160.webp')) ?> 2160w" sizes="(max-width: 1100px) 100vw, 62vw">
        <img src="<?= e(asset('img/hero-truck-desktop.webp')) ?>" alt="<?= e(t('home.hero.alt')) ?>" width="1440" height="960" fetchpriority="high" decoding="async">
      </picture>
      <canvas class="hero__canvas" data-hero-canvas aria-hidden="true"></canvas>
    </div>
  </div>
  <div class="hero__road" aria-hidden="true"></div>
</section>

<section class="sec sec--europe lane">
  <div class="wrap split">
    <div class="split__main">
      <h2 class="h2"><?= e(t('home.europe.title')) ?></h2>
      <p class="lead"><?= e(t('home.europe.lead')) ?></p>
      <p><?= e(t('home.europe.body')) ?></p>
      <p><a class="link" href="<?= e(page_url('europe')) ?>"><?= e(t('home.europe.link')) ?></a></p>
    </div>
    <div class="split__side">
      <h3 class="h3"><?= e(t('home.europe.list_title')) ?></h3>
      <div class="dashlist"><?= rich(t('home.europe.list')) ?></div>
    </div>
  </div>
</section>

<section class="sec sec--italy lane lane--end" id="italia">
  <div class="wrap italy">
    <div class="italy__copy">
      <h2 class="h2"><?= e(t('home.italy.title')) ?></h2>
      <p class="lead"><?= e(t('home.italy.text')) ?></p>
      <p class="italy__cta">
        <a class="btn btn--accent" href="<?= e(page_url('quote', null, ['italia' => 1])) ?>"><?= e(t('home.italy.cta')) ?></a>
        <a class="link link--light" href="<?= e(page_url('italy')) ?>"><?= e(t('home.italy.link')) ?></a>
      </p>
    </div>
    <div class="italy__map">
      <img src="<?= e(asset('img/map-europe.svg')) ?>" alt="<?= e(t('home.italy.map_alt')) ?>" width="720" height="640" loading="lazy" decoding="async">
    </div>
  </div>
</section>

<section class="sec sec--services">
  <div class="wrap">
    <div class="services__head">
      <h2 class="h2"><?= e(t('home.services.title')) ?></h2>
      <p class="lead"><?= e(t('home.services.lead')) ?></p>
    </div>
    <div class="services__pair">
<?php foreach (['intl' => 'prelata-international', 'national' => 'platforma-plase'] as $key => $img): ?>
      <article class="svc">
        <div class="svc__img"><?= photo($img, '(max-width: 760px) 100vw, 46vw') ?></div>
        <h3 class="h3"><?= e(t("home.services.$key.title")) ?></h3>
        <p><?= e(t("home.services.$key.text")) ?></p>
      </article>
<?php endforeach; ?>
    </div>
  </div>
  <article class="svc-wide">
    <div class="svc-wide__img"><?= photo('agabaritic-lazi', '(max-width: 900px) 100vw, 58vw') ?></div>
    <div class="svc-wide__copy">
      <h3 class="h2"><?= e(t('home.services.oversize.title')) ?></h3>
      <p class="lead"><?= e(t('home.services.oversize.text')) ?></p>
      <p><a class="btn btn--accent" href="#oferta"><?= e(t('home.services.cta')) ?></a></p>
    </div>
  </article>
  <div class="wrap why">
    <div class="why__list">
      <h2 class="h2"><?= e(t('home.why.title')) ?></h2>
      <div class="dashlist"><?= rich(t('home.why.list')) ?></div>
    </div>
    <div class="why__img"><?= photo('flota', '(max-width: 900px) 100vw, 50vw') ?></div>
  </div>
</section>

<section class="sec sec--steps">
  <div class="wrap">
    <h2 class="h2"><?= e(t('home.steps.title')) ?></h2>
    <ol class="steps">
<?php foreach ([1, 2, 3] as $n): ?>
      <li class="steps__item">
        <span class="steps__n" aria-hidden="true"><?= $n ?></span>
        <h3 class="h3"><?= e(t("home.steps.$n.title")) ?></h3>
        <p><?= e(t("home.steps.$n.text")) ?></p>
      </li>
<?php endforeach; ?>
    </ol>
  </div>
</section>

<?php if ($certs): ?>
<section class="sec sec--certs">
  <div class="wrap split">
    <div class="split__main">
      <h2 class="h2"><?= e(t('home.certs.title')) ?></h2>
      <p class="lead"><?= e(t('home.certs.text')) ?></p>
      <p><a class="link" href="<?= e(page_url('certs')) ?>"><?= e(t('home.certs.link')) ?></a></p>
    </div>
    <ul class="split__side doclist">
<?php foreach (array_slice($certs, 0, 4) as $c): ?>
      <li><strong><?= e(Certs::name($c)) ?></strong><?php if ($c['issuer']): ?><span><?= e($c['issuer']) ?></span><?php endif; ?></li>
<?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<section class="sec sec--quote" id="oferta">
  <div class="wrap quote">
    <div class="quote__form">
      <h2 class="h2"><?= e(t('home.quote.title')) ?></h2>
      <p class="lead"><?= e(t('home.quote.text')) ?></p>
      <?= Benuti\View::partial('partials/quote-form', ['old' => [], 'errors' => [], 'formError' => null]) ?>
    </div>
    <aside class="quote__call">
      <h2 class="h3"><?= e(t('home.call.title')) ?></h2>
      <p><?= e(t('home.call.text')) ?></p>
      <?= Benuti\View::partial('partials/phones', ['phones' => $phones]) ?>
      <p><a class="link" href="mailto:<?= e($email) ?>"><?= e($email) ?></a></p>
    </aside>
  </div>
</section>
