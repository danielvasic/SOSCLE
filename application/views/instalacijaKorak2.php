<?php $this->load->view('static/javno_header', array('naslov' => 'Instalacija')); ?>
<div class="section">
	<div class="section-head">
    	<h3>Instalacija sustava - Postavljanje administratora</h3>
    </div>
    <?php if(isset($greska)) { ?>
    <div class="alert alert-error" style="margin:10px;">
    	<h4>Nastala je greska</h4>
        <p><?php echo $greska; ?></p>
    </div>
    <?php } ?>
	<div class="section-body">
            <form action="<?php echo site_url('instalacija/napraviKorisnika'); ?>" method="post">
            	<label>Ime:</label>
                <input type="text" class="input-large input-mysize" name="ime" placeholder="Unesite Vaše ime" value="<?php echo set_value('ime'); ?>"/>
                
                <label>Prezime:</label>
                <input type="text" class="input-large input-mysize" name="prezime" placeholder="Unesite Vaše prezime" value="<?php echo set_value('prezime'); ?>"/>
                
                <label>Email:</label>
                <input type="text" class="input-large input-mysize" name="email" placeholder="Unesite Vašu email adresu" value="<?php echo set_value('email'); ?>"/>
                
                <label>Grad:</label>
                <input type="text" class="input-large input-mysize" name="grad" placeholder="Unesite Vaše prebivalište" value="<?php echo set_value('grad'); ?>"/>
                
                <label>Lozinka:</label>
                <input type="password" class="input-large input-mysize" name="lozinka" placeholder="Unesite Vašu lozinku" />
    
                <div class="form-actions">
                    <input type="submit" class="btn btn-primary btn-large" name="prijava" value="Sljedeci korak" />
                </div>
            </form>
    </div>
</div>
<?php $this->load->view('static/javno_footer'); ?>
