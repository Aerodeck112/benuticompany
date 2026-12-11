<!doctype html>
<html lang="<?= e($lang ?? 'ro') ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title><?= e($subject ?? 'Benuti Company') ?></title></head>
<body style="margin:0;padding:0;background:#F3EEE4;font-family:Arial,Helvetica,sans-serif;color:#0A2530;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F3EEE4;"><tr><td align="center" style="padding:24px 12px;">
  <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#FBF8F2;border-top:4px solid #FF6A13;">
    <tr><td style="padding:24px 28px 8px;"><img src="<?= e(Benuti\App::origin() . url('assets/brand/benuti-logo-email.png')) ?>" alt="Benuti Company" width="165" height="44" style="display:block;border:0;height:44px;width:auto;"></td></tr>
    <tr><td style="padding:12px 28px 28px;font-size:16px;line-height:1.55;">
<?= $content ?>
    </td></tr>
    <tr><td style="padding:16px 28px;background:#0A2530;color:#F3EEE4;font-size:13px;line-height:1.5;">
      Benuti Company SRL · <a href="mailto:<?= e(setting('company.email')) ?>" style="color:#F3EEE4;"><?= e(setting('company.email')) ?></a><?php foreach (Benuti\Settings::phones() as $p): ?> · <?= e($p['number']) ?><?php endforeach; ?>
    </td></tr>
  </table>
</td></tr></table>
</body></html>
