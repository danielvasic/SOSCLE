<?php $this->load->view('static/javno_header', array('naslov' => 'Prijava')); ?>
<div class="modal hide fade" id="myModal">
  <div class="modal-header">
    <button type="button" class="close" data-dismiss="modal" aria-label="Zatvori">×</button>
    <h3>Zaboravljena lozinka</h3>
  </div>
  <form action="<?php echo site_url('loginKorisnika/vratiLozinku'); ?>" id="vratiLozinkuForma" class="no-margin" method="post">
    <div class="modal-body">
      <div class="alert alert-error" id="greskaPovratak">
        <p id="greskaTekst">Upišite ispravnu email adresu.</p>
      </div>
      <div class="alert alert-success" id="uspjehPovratak">
        <p><b>Provjerite email.</b></p>
        <p>Ako račun s tom adresom postoji, poslali smo poveznicu za novu lozinku. Vrijedi sat vremena; provjerite i mapu neželjene pošte.</p>
      </div>
      <label for="emailModal">Email adresa računa</label>
      <input type="email" name="email" id="emailModal" placeholder="ime.prezime@primjer.hr" class="input-mysize" autocomplete="email" />
      <div class="loader" id="loaderVratiLozinku"></div>
      <p class="help-block">Lozinka se ne mijenja dok ne otvorite poveznicu iz maila i ne upišete novu.</p>
    </div>
    <div class="modal-footer">
      <button type="reset" class="btn" data-dismiss="modal">Zatvori</button>
      <button type="submit" class="btn btn-primary" id="vrati">Pošalji poveznicu</button>
    </div>
  </form>
</div>
<div class="section">
  <div class="section-head">
    <h3>Prijava</h3>
  </div>
  <div class="section-body">
    <?php if (isset($error) && $error == TRUE) { ?>
    <div class="alert alert-error">
      <button type="button" class="close" data-dismiss="alert">×</button>
      <?php echo validation_errors(); ?>
    </div>
    <?php } ?>
    <?php if (isset($blokirano)) { ?>
    <div class="alert alert-error">
      <p><b>Previše neuspjelih prijava.</b></p>
      <p>Pokušajte ponovno za 15 minuta ili zatražite novu lozinku.</p>
    </div>
    <?php } ?>
    <?php if (isset($loginError) && $loginError == TRUE) { ?>
    <div class="alert alert-error">
      <button type="button" class="close" data-dismiss="alert">×</button>
      <p>Email ili lozinka nisu ispravni.</p>
    </div>
    <?php } ?>
    <form action="<?php echo site_url("loginKorisnika"); ?>" class="no-margin" method="post">
      <label for="email">Email</label>
      <input type="email" class="input-mysize" id="email" name="email" value="<?php echo htmlspecialchars((string)$this->input->post('email'), ENT_QUOTES, 'UTF-8'); ?>" placeholder="ime.prezime@primjer.hr" autocomplete="username" autofocus />
      <label for="lozinka">Lozinka</label>
      <input type="password" class="input-mysize" id="lozinka" name="lozinka" placeholder="Lozinka" autocomplete="current-password" />
      <p class="help-block"><a href="#myModal" data-toggle="modal" id="restore">Zaboravili ste lozinku?</a></p>
      <div class="form-actions">
        <label><input type="checkbox" name="zapamti_me" value="TRUE" />Zapamti me 30 dana</label>
        <input type="submit" class="btn btn-primary" name="prijava" value="Prijavi se" />
      </div>
    </form>
  </div>
</div>
<?php $this->load->view('static/javno_footer'); ?>
