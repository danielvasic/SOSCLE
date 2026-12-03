<?php
$podaci = array ('logiraniKorisnik' => $logiraniKorisnik, 'aktivan' => 'forumi', 'naslov' => 'Uređivanje foruma');
$this->load->view ('static/header', $podaci);
if (isset ($preusmjeri) ) { 
?>
<meta http-equiv="refresh" content="5;url=<?php echo site_url ('upravljanjeForumima/index') ?>">
<?php } ?>
<div class="container-fluid">
	<?php $this->load->view('static/stranica_zaglavlje', array ('naslov' => 'Uredi forum', 'opis' => NULL, 'natrag' => array ('upravljanjeForumima/index', 'Forumi'), 'akcija' => NULL)); ?>
    <div class="obrazac" id="sadrzaj">
        <?php if (isset ($greska)) { ?>
        <div class="alert alert-error">
        	<button type="button" class="close" data-dismiss="alert">×</button>
           <p><b>Dogodila se greška</b></p>
           <p><?php echo validation_errors(); ?></p>
        </div>
        <?php } ?>
        <?php if (isset ($success)) { ?>
        <div class="alert alert-success">
        	<button type="button" class="close" data-dismiss="alert">×</button>
           <b>Bravo</b> uspješno ste ažurirali forum.
        </div>
        <?php } ?>
        
        <form class="form-horizontal" action="<?php site_url ('upravljanjeForumina/dodaj'); ?>" method="POST">
        	<fieldset>
            	<div class="control-group">
                	<label class="control-label">Ime foruma <span class="red">*</span></label>
                    <div class="controls offset2">
                    	<input type="text" name="imeForuma" class="input-xxlarge" value="<?php echo $forum['ime']; ?>" placeholder="Unesite ime foruma" />
                    </div>
                </div>
                
                <div class="control-group">
                	<label class="control-label">Odaberite grupe <span class="red">*</span></label>
                    <div class="controls offset2">
                    	<select multiple="multiple" class="input-xxlarge" name="grupe[]">
                        <?php foreach ($grupe as $grupa): ?>
                        <option value="<?php echo $grupa['id'] ?>"
                        <?php
						foreach ($forum_grupe as $forum_grupa) {
							if ($grupa['id'] == $forum_grupa['id']) { ?>
                        		selected="selected"
                        		<?php 
								break;
							} ?>
						<?php 
						} ?>
                        >
                        	<?php echo $grupa['ime'] ?>
                        </option>
                        <?php endforeach; ?>
                        </select>
                        <div class="help-block">Držite CTRL (ili CMD na Macintosh sustavima) za dodavanja i brisanje sa liste.</div>
                    </div>
                </div>
                
                <div class="control-group">
                	<label class="control-label">Status foruma <span class="red">*</span></label>
                    <div class="controls offset2">
                    	<select class="input-xxlarge" name="status">
                        	<option value="otkljucan"
                            <?php if ($forum['status'] == 'otkljucan') { ?>
                            selected="selected"
                            <?php } ?>
                            >Otključan</option>
                            <option value="zakljucan"
                            <?php if ($forum['status'] == 'zakljucan') { ?>
                            selected="selected"
                            <?php } ?>
                            >Zaključan</option>
                        </select>
                    </div>
                </div>
                
                <div class="control-group">
                	<label class="control-label">Opis foruma <span class="red">*</span></label>
                    <div class="controls offset2">
                    	<textarea rows="3" name="opisForuma" class="input-xxlarge" placeholder="Unesite opis foruma"><?php echo $forum['opis']; ?></textarea>
                        <div class="help-block">Polja označena sa <span class="red">*</span> su potrebna</div>
                    </div>
                </div>
                
                <div class="form-actions">
                	<div class="btn-group">
                    	<button class="btn btn-primary" type="submit">Spasi</button>
                        <button class="btn" type="reset">Poništi</button>
                    </div>
                </div>
			</fieldset>
		</form>
    </div>
    
</div>
<?php
$this->load->view ('static/footer');
?>