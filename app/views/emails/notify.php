<?php use Benuti\Requests; ?>
<h1 style="font-size:22px;line-height:1.25;margin:0 0 8px;"><?= e(Requests::TYPES[$r['type']]) ?> nouă</h1>
<p style="margin:0;">Primită <?= e(fmt_date($r['created_at'], true)) ?> prin formularul site-ului.</p>
<?= Benuti\View::partial('partials/email-summary', ['r' => $r, 'lang' => 'ro', 'full' => true]) ?>
<p style="margin:20px 0 0;"><a href="<?= e(abs_url('admin/requests/' . $r['id'])) ?>" style="display:inline-block;background:#FF6A13;color:#071D26;font-weight:bold;text-decoration:none;padding:12px 20px;border-radius:4px;">Deschide solicitarea în panou</a></p>
