<?php use Benuti\I18n; $k = $r['type'] === 'transport' ? 'mail.confirm_quote.intro' : 'mail.confirm_contact.intro'; ?>
<p style="margin:0;"><?= e(I18n::t($k, ['name' => $r['contact_name']], $lang)) ?></p>
<?= Benuti\View::partial('partials/email-summary', ['r' => $r, 'lang' => $lang, 'full' => false]) ?>
<p style="margin:0 0 12px;"><?= e(I18n::t('mail.outro', [], $lang)) ?></p>
<p style="margin:0;color:#3F5F6A;font-size:13px;"><?= e(I18n::t('mail.footer', ['site' => parse_url(Benuti\App::origin(), PHP_URL_HOST)], $lang)) ?></p>
