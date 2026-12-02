<?php $this->load->view('static/javno_header', array('naslov' => 'Nova lozinka')); ?>
<div class="section">
  <div class="section-head">
    <h3>Nova lozinka</h3>
  </div>
  <div class="section-body">
    <?php if (isset($gotovo)) { ?>
    <div class="alert alert-success">
      <p><b>Lozinka je promijenjena.</b></p>
      <p>Sada se možete prijaviti novom lozinkom.</p>
    </div>
    <div class="form-actions">
      <span></span>
      <a class="btn btn-primary" href="<?php echo site_url('loginKorisnika/index'); ?>">Na prijavu</a>
    </div>
    <?php } elseif (!$vazeca) { ?>
    <div class="alert alert-error">
      <p><b>Poveznica ne vrijedi.</b></p>
      <p>Istekla je (vrijedi sat vremena), već je iskorištena ili nije cijela. Zatražite novu na prijavi, pod „Zaboravili ste lozinku?”.</p>
    </div>
    <div class="form-actions">
      <span></span>
      <a class="btn btn-primary" href="<?php echo site_url('loginKorisnika/index'); ?>">Na prijavu</a>
    </div>
    <?php } else { ?>
    <?php if (isset($greske)) { ?>
    <div class="alert alert-error"><?php echo $greske; ?></div>
    <?php } ?>
    <form action="<?php echo site_url('loginKorisnika/novaLozinka/' . $token); ?>" method="post" class="no-margin">
      <label for="lozinka">Nova lozinka</label>
      <input type="password" class="input-mysize" id="lozinka" name="lozinka" autocomplete="new-password" minlength="8" required autofocus />
      <p class="help-block">Barem 8 znakova.</p>
      <label for="ponovi">Ponovite lozinku</label>
      <input type="password" class="input-mysize" id="ponovi" name="ponovi" autocomplete="new-password" minlength="8" required />
      <div class="form-actions">
        <a href="<?php echo site_url('loginKorisnika/index'); ?>">Odustani</a>
        <input type="submit" class="btn btn-primary" value="Spremi lozinku" />
      </div>
    </form>
    <?php } ?>
  </div>
</div>
<?php $this->load->view('static/javno_footer'); ?>
