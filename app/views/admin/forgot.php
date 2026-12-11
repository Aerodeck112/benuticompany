<h1>Resetarea parolei</h1>
<p>Scrieți adresa de e-mail a contului. Dacă e-mailul site-ului este configurat, primiți un link valabil o oră. Altfel, cereți unui administrator să vă seteze o parolă nouă.</p>
<form method="post" action="<?= e(url('admin/forgot')) ?>" class="form">
  <?= csrf_field() ?>
  <div class="field"><label for="email">E-mail</label><input id="email" name="email" type="email" required autocomplete="username"></div>
  <button class="btn btn--primary btn--block" type="submit">Trimite linkul</button>
</form>
<p><a href="<?= e(url('admin/login')) ?>">Înapoi la autentificare</a></p>
