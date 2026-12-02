<?php 
$this->load->view('static/header', array ('naslov' => "Obavijest"));
?>
<div class="container-fluid">
	<div class="poruka-stranica">
		<div class="poruka-ikona" aria-hidden="true">i</div>
		<h3>Obavijest</h3>
		<p><?php echo $greska; ?></p>
		<a class="btn btn-primary" href="<?php echo site_url('profil/index'); ?>">Na početnu</a>
	</div>
</div>
<?php $this->load->view('static/footer'); ?>
