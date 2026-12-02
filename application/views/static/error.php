<?php 
$this->load->view('static/header', array ('naslov' => "Greška"));
$povratak = site_url(isset($url) ? $url : 'profil/index');
if (isset ($preusmjeri)) { ?>
<meta http-equiv="refresh" content="<?php echo (int)$vrijeme; ?>;url=<?php echo $povratak; ?>">
<?php } ?>
<div class="container-fluid">
	<div class="poruka-stranica">
		<div class="poruka-ikona poruka-greska" aria-hidden="true">!</div>
		<h3>Nešto nije u redu</h3>
		<p><?php echo $greska; ?></p>
		<?php if (isset ($preusmjeri)) { ?><p class="poruka-sitno">Za nekoliko sekundi vraćamo vas natrag.</p><?php } ?>
		<a class="btn btn-primary" href="<?php echo $povratak; ?>">Natrag</a>
	</div>
</div>
<?php $this->load->view('static/footer'); ?>
