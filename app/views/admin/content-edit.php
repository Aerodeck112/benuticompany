<?php use Benuti\I18n; $defaults = I18n::defaults($lang); ?>
<p class="crumb"><a href="<?= e(url('admin/content')) ?>">Conținut</a></p>
<h1><?= e($schema['label']) ?></h1>
<nav class="subnav" aria-label="Limba textelor">
<?php foreach (I18n::LANGS as $l => $name): ?>
  <a href="<?= e(url('admin/content/' . $group) . '?lang=' . $l) ?>"<?= $l === $lang ? ' aria-current="page"' : '' ?>><?= e($name) ?></a>
<?php endforeach; ?>
</nav>
<form method="post" action="<?= e(url('admin/content/' . $group)) ?>" class="form">
  <?= csrf_field() ?>
  <input type="hidden" name="lang" value="<?= e($lang) ?>">
  <section class="card">
<?php foreach ($schema['fields'] as $key => [$label, $type]):
    $custom = $saved[$lang][$key] ?? '';
    $value = $custom !== '' ? $custom : ($defaults[$key] ?? '');
    $id = 'c-' . str_replace('.', '-', $key); ?>
    <div class="field">
      <label for="<?= $id ?>"><?= e($label) ?><?= $custom !== '' ? ' <span class="chip chip--custom">personalizat</span>' : '' ?></label>
<?php if ($type === 'line'): ?>
      <input id="<?= $id ?>" type="text" name="c[<?= e($key) ?>]" value="<?= e($value) ?>" maxlength="300" lang="<?= e($lang) ?>">
<?php else: ?>
      <textarea id="<?= $id ?>" name="c[<?= e($key) ?>]" rows="<?= $type === 'rich' ? max(6, min(24, substr_count($value, "\n") + 4)) : 3 ?>" lang="<?= e($lang) ?>"><?= e($value) ?></textarea>
<?php endif; ?>
<?php if ($type === 'rich'): ?>      <small>Formatare: rând gol între paragrafe; „## ” la început de rând pentru subtitlu; „- ” pentru listă; **text** pentru îngroșat; [text](adresă) pentru link.</small>
<?php endif; ?>
    </div>
<?php endforeach; ?>
  </section>
  <p class="sticky-actions"><button class="btn btn--primary btn--big" type="submit">Salvează textele în <?= e(I18n::LANGS[$lang]) ?></button> <a class="btn" href="<?= e(page_url($group === 'general' ? 'home' : $group, $lang)) ?>" target="_blank" rel="noopener">Vezi pagina</a></p>
</form>
