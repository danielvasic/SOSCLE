<?php
$this->load->view('static/header', array ('naslov' => $kolegij['ime'], 'logiraniKorisnik' => $logiraniKorisnik, 'id_kolegija' => $kolegij['id']));
$e = function ($t) { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); };
$broj = (int)$broj_sadrzaja;
?>
<div class="container-fluid">
	<header class="kolegij-glava" style="--h: <?php echo boja_kolegija($kolegij['ime']); ?>">
		<span class="kolegij-znak kolegij-znak-veliki"><?php echo $e(mb_strtoupper(mb_substr($kolegij['ime'], 0, 1, 'UTF-8'), 'UTF-8')); ?></span>
		<div>
			<p class="kolegij-glava-nadnaslov">Kolegij</p>
			<h1><?php echo $e($kolegij['ime']); ?></h1>
			<?php if (trim(strip_tags($kolegij['opis'])) !== '') { ?><p class="kolegij-glava-opis"><?php echo $e(strip_tags($kolegij['opis'])); ?></p><?php } ?>
		</div>
		<span class="kolegij-glava-broj"><?php echo ikona('knjiga', 'ik-mala'); ?><?php echo $broj . ' ' . mnozina($broj, 'lekcija', 'lekcije', 'lekcija'); ?></span>
	</header>

	<section class="blok blok-popis" id="sadrzaj">
		<?php if (count ($sadrzaji) > 0) { foreach ($sadrzaji as $s) { ?>
		<div class="lekcija-red">
			<span class="aktivnost-ikona tip-lekcije"><?php echo ikona('slojevi'); ?></span>
			<div class="lekcija-red-tekst">
				<a class="lekcija-red-ime" href="<?php echo site_url('rte/index/' . $s['id']); ?>"><?php echo $e($s['ime']); ?></a>
				<?php if (trim(strip_tags($s['opis'])) !== '') { ?><p><?php echo $e(strip_tags($s['opis'])); ?></p><?php } ?>
			</div>
			<div class="lekcija-red-akcije">
				<a class="btn btn-small" href="<?php echo site_url('rte/index/' . $s['id']); ?>?novi_pokusaj=1" title="Počni ispočetka (novi pokušaj)"><?php echo ikona('ponovi', 'ik-mala'); ?> Ispočetka</a>
				<a class="btn btn-primary btn-small" href="<?php echo site_url('rte/index/' . $s['id']); ?>"><?php echo ikona('igraj', 'ik-mala'); ?> Otvori</a>
			</div>
		</div>
		<?php } } else { ?>
		<div class="prazno-blok">
			<span class="prazno-ikona"><?php echo ikona('slojevi'); ?></span>
			<p>U ovom kolegiju još nema lekcija.</p>
		</div>
		<?php } ?>
	</section>
	<div class="pagination"><?php echo generiraj_paginaciju("kolegiji/index/" . $kolegij['id'], $broj_sadrzaja, 4); ?></div>
</div>
<?php $this->load->view('static/footer'); ?>
