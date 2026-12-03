<?php 
$podaci = array ('naslov' => "Postovi", 'logiraniKorisnik' => $logiraniKorisnik, 'aktivan' => 'none', 'forumi' => TRUE);
$this->load->view('static/header', $podaci);

?>
<div id="loader_provjera_postova">
<p><img src="<?php echo base_url('/stil/moj_stil/loader.gif'); ?>" />&nbsp;Tražim nove objave...</p>
</div>
<div class="container-fluid" >
	<?php $this->load->view('static/stranica_zaglavlje', array (
		'naslov_html' => '<span id="ime_teme">' . htmlspecialchars($tema['ime'], ENT_QUOTES, 'UTF-8') . '</span>',
		'natrag' => array ('teme/index/' . $tema['id_foruma'], daj_ime_foruma($tema['id_foruma'])))); ?>
    <div class="tema-stranica" id="sadrzaj">
    <div id="fade"></div>
<?php
	$otvorena = $tema['status'] == 'otkljucan' && $forum['status'] == 'otkljucan';
	$moja_tema = $tema['id_korisnika'] == $logiraniKorisnik['id'];
?>
<?php if ($forum['status'] == 'zakljucan') { ?>
	<div id="upozorenje_zakljucana" class="alert alert-warning obavijest-tema"><?php echo ikona('zakljucano'); ?> Forum je zaključan, ne možete dodavati postove.</div>
<?php } else if ($tema['status'] != 'otkljucan') { ?>
	<div id="upozorenje_zakljucana" class="alert alert-warning obavijest-tema"><?php echo ikona('zakljucano'); ?> Tema je zatvorena, ne možete dodavati postove.</div>
<?php } ?>

	<article class="objava objava-uvod">
		<a class="objava-slika" href="<?php echo site_url('profil/pogledaj/' . $autor_teme['id']); ?>"><img class="avatar" src="<?php echo base_url('avatari/128x128/' . $autor_teme['avatar']); ?>" alt="" /></a>
		<div class="objava-stupac">
			<div class="objava-kartica">
				<header class="objava-glava">
					<a class="objava-autor" href="<?php echo site_url('profil/pogledaj/' . $autor_teme['id']); ?>"><?php echo htmlspecialchars($autor_teme['ime'] . ' ' . $autor_teme['prezime'], ENT_QUOTES, 'UTF-8'); ?></a>
					<span class="oznaka">Autor teme</span>
					<span class="objava-datum"><?php echo hr_datum($tema['datum']); ?></span>
				</header>
				<div class="objava-tekst" id="tema_opis"><?php echo $tema['opis']; ?></div>
			</div>
		</div>
	</article>

	<div class="tema-alati">
		<div class="tema-alati-lijevo">
<?php if ($otvorena) { ?>
			<a class="btn btn-primary" href="javascript:void(0)" id="komentiraj"><?php echo ikona('plus', 'ik-mala'); ?> Novi post</a>
<?php } else { ?>
			<a class="btn btn-primary disabled" href="javascript:void(0)" id="komentiraj"><?php echo ikona('plus', 'ik-mala'); ?> Novi post</a>
<?php } ?>
			<a class="btn" href="javascript:void(0)" id="prikazi" data-toggle="button" title="Prikaži ili skrij odgovore na postove"><?php echo ikona('razgovor', 'ik-mala'); ?> Svi odgovori</a>
		</div>
<?php if ($moja_tema) { ?>
		<div class="tema-alati-desno">
<?php if ($otvorena) { ?>
			<a class="btn" href="javascript:void(0)" id="zatvori" title="Zatvori temu"><?php echo ikona('zakljucano', 'ik-mala'); ?> Zatvori temu</a>
<?php } else { ?>
			<a class="btn active" href="javascript:void(0)" id="zatvori" title="Otvori temu"><?php echo ikona('zakljucano', 'ik-mala'); ?> Otvori temu</a>
<?php } ?>
			<a class="btn" href="javascript:void(0)" id="uredi" name="<?php echo $tema['id_foruma']; ?>" title="Uredi temu"><?php echo ikona('olovka', 'ik-mala'); ?> Uredi</a>
			<a class="btn brisi" href="<?php echo site_url('teme/brisi/'.$tema['id']); ?>" title="Obriši temu"><?php echo ikona('kanta', 'ik-mala'); ?> Obriši</a>
		</div>
<?php } ?>
	</div>

	<div id="postovi"></div>
	<div id="btn-center">
		<a href="javascript:void(0)" class="btn ucitaj_jos" name="1" id="jos_1">Učitaj starije postove</a>
	</div>
    </div>
</div>

	<div id="komentiraj_ui" class="modal hide fade">
       <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Zatvori">×</button>
            <h3>Dodaj post</h3>
       </div>
       <form class="form-horizontal" id="forma_za_dodavanje" method="post" action="<?php echo site_url('postovi/dodaj_post/'.$tema['id']) ?>">
           	<div class="modal-body">
            	<div class="alert alert-error" id="dodaj_post_greske"></div>
              	<div class="control-group">
                   	<label class="control-label">Naslov</label>
                    <div class="controls">
                      <input name="imePosta" type="text" class="input input-xlarge" value="<?php echo $tema['ime']; ?>" />
                    </div>
                </div>
                <div class="control-group">
                   	<label class="control-label">Tekst</label>
                    <div class="controls">
                      	<textarea name="sadrzajPosta" id="sadrzajPosta" rows="5" class="input input-xlarge" placeholder="Ovdje upišite vaš tekst"></textarea>
                    </div>
                </div>
            </div>
          	<div class="modal-footer">
                <div class="btn-group">
                        <button type="submit" id="spasi_post" class="btn btn-primary">Spasi</button>
                        <button type="reset" class="btn">Poništi</button>
                </div>
            </div>
        </form>
    </div>   
    
    <div id="dodaj_odgovor" class="modal hide fade">
       <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Zatvori">×</button>
            <h3>Dodaj odgovor</h3>
       </div>
       <form class="form-horizontal" id="forma_za_odgovaranje" method="post" action="<?php echo site_url('postovi/dodaj_odgovor/'.$tema['id']) ?>">
           	<div class="modal-body">
            	<div class="alert alert-error" id="odgovoriGreske"></div>
              	<div class="control-group">
                   	<label class="control-label">Naslov</label>
                    <div class="controls">
                      <input name="imeOdgovora" type="text" class="input input-xlarge" value="" />
                    </div>
                </div>
                <div class="control-group">
                   	<label class="control-label">Tekst</label>
                    <div class="controls">
                      	<textarea name="sadrzajOdgovora" id="sadrzajOdgovora" rows="5" class="input input-xlarge" placeholder="Ovdje upišite vaš tekst"></textarea>
                    </div>
                </div>
            </div>
          	<div class="modal-footer">
                <div class="btn-group">
                        <button type="submit" id="spasi_odgovor" class="btn btn-primary">Spasi</button>
                        <button type="reset" class="btn">Poništi</button>
                </div>
            </div>
        </form>
    </div> 
    
    <div id="uredi_ui" class="modal hide fade">
       <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Zatvori">×</button>
            <h3>Uredi temu</h3>
       </div>
       <form class="form-horizontal" id="forma_za_dodavanje" method="post" action="<?php echo site_url('postovi/dodaj_post/'.$tema['id']) ?>">
           	<div class="modal-body">
            	<div class="alert alert-error" id="uredi_temu_greske"></div>
              	<div class="control-group">
                   	<label class="control-label">Naslov</label>
                    <div class="controls">
                      <input name="ime" type="text" class="input input-xlarge" value="<?php echo $tema['ime']; ?>" />
                    </div>
                </div>
                <div class="control-group">
                   	<label class="control-label">Opis</label>
                    <div class="controls">
                      	<textarea name="opis" rows="5" id="tema_uredi_opis" class="input input-xlarge" placeholder="Ovdje upišite vaš tekst"></textarea>
                    </div>
                </div>
            </div>
          	<div class="modal-footer">
                <div class="btn-group">
                        <button type="submit" id="spasi_temu" class="btn btn-primary">Spasi</button>
                        <button type="reset" class="btn">Poništi</button>
                </div>
            </div>
        </form>
    </div>   


	<div id="uredi_post_ui" class="modal hide fade">
       <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Zatvori">×</button>
            <h3>Uredi post</h3>
       </div>
       <form class="form-horizontal" id="forma_za_dodavanje">
           	<div class="modal-body">
            	<div class="alert alert-error" id="uredi_post_greske"></div>
              	<div class="control-group">
                   	<label class="control-label">Naslov</label>
                    <div class="controls">
                      <input name="imeUredjenogPosta" type="text" class="input input-xlarge" />
                    </div>
                </div>
                <div class="control-group">
                   	<label class="control-label">Tekst</label>
                    <div class="controls">
                      	<textarea name="sadrzajUredjenogPosta" id="sadrzajUredjenogPosta" rows="5" class="input input-xlarge" placeholder="Ovdje upišite vaš tekst"></textarea>
                    </div>
                </div>
            </div>
          	<div class="modal-footer">
                <div class="btn-group">
                        <button type="submit" id="spasi_uredeni_post" class="btn btn-primary">Spasi</button>
                        <button type="reset" class="btn">Poništi</button>
                </div>
            </div>
        </form>
    </div>

<script type="text/javascript" src="<?php echo base_url('js/jquery.cookie.js') ?>" ></script>
<script type="text/javascript" src="<?php echo base_url('js/tema.js') . "?v=" . SOSCLE_VERZIJA ?>" ></script>
<script type="text/javascript" src="<?php echo base_url('js/post.js') . "?v=" . SOSCLE_VERZIJA ?>" ></script>
<script type="text/javascript">
var TEMA = new tema('<?php echo $tema['id'] ?>');
var POST = new post('<?php echo $forum['status'] == 'otkljucan' && $tema['status'] == 'otkljucan' ? "otkljucan" : "zakljucan"; ?>', $.cookie('prikazi_komentare'));
</script>
<script type="text/javascript" src="<?php echo base_url('js/postovi-events.js') . "?v=" . SOSCLE_VERZIJA ?>" ></script>

<?php
$this->load->view ('static/footer');
?>
