<?php
$this->load->view('static/header', array ('naslov' => 'Početna', 'logiraniKorisnik' => $logiraniKorisnik));
$e = function ($t) { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); };
$sat = (int)date('G');
$pozdrav = $sat < 10 ? 'Dobro jutro' : ($sat < 18 ? 'Dobar dan' : 'Dobra večer');
$dani = array ('nedjelja', 'ponedjeljak', 'utorak', 'srijeda', 'četvrtak', 'petak', 'subota');
?>
<div class="container-fluid pocetna">
	<header class="pocetna-pozdrav">
		<div>
			<p class="pocetna-datum"><?php echo ucfirst($dani[(int)date('w')]) . ', ' . date('d.m.Y.'); ?></p>
			<h1><?php echo $pozdrav . ', ' . $e($logiraniKorisnik['ime']); ?></h1>
		</div>
		<a class="btn" href="<?php echo site_url('profil/pogledaj/' . $logiraniKorisnik['id']); ?>"><?php echo ikona('korisnik', 'ik-mala'); ?> Moj profil</a>
	</header>

	<?php if (count($nastavak)) { ?>
	<section class="pocetna-odjeljak">
		<h2>Nastavite gdje ste stali</h2>
		<div class="nastavak-mreza">
			<?php foreach ($nastavak as $a) { $st = status_lekcije($a['status_kod']); ?>
			<a class="nastavak-kartica" href="<?php echo site_url('rte/index/' . $a['lekcija']['id']); ?>">
				<span class="nastavak-ikona"><?php echo ikona('igraj'); ?></span>
				<span class="nastavak-tekst">
					<span class="nastavak-ime"><?php echo $e($a['lekcija']['ime']); ?></span>
					<span class="nastavak-kolegij"><?php echo $e($a['kolegij']['ime']); ?></span>
				</span>
				<?php if ($st[0]) { ?><span class="oznaka oznaka-<?php echo $st[1]; ?>"><?php echo $st[0]; ?></span><?php } ?>
			</a>
			<?php } ?>
		</div>
	</section>
	<?php } ?>

	<div class="pocetna-mreza">
		<section class="pocetna-odjeljak">
			<h2>Moji kolegiji</h2>
			<?php if (count($kolegiji)) { ?>
			<div class="kolegiji-mreza">
				<?php foreach ($kolegiji as $k) { ?>
				<a class="kolegij-kartica" href="<?php echo site_url('kolegiji/index/' . $k['id']); ?>" style="--h: <?php echo boja_kolegija($k['ime']); ?>">
					<span class="kolegij-kartica-traka"></span>
					<span class="kolegij-znak kolegij-znak-veliki"><?php echo $e(mb_strtoupper(mb_substr($k['ime'], 0, 1, 'UTF-8'), 'UTF-8')); ?></span>
					<span class="kolegij-kartica-ime"><?php echo $e($k['ime']); ?></span>
					<span class="kolegij-kartica-opis"><?php echo $e(strip_tags($k['opis'])); ?></span>
					<span class="kolegij-kartica-dno"><?php echo ikona('knjiga', 'ik-mala'); ?><?php echo (int)$k['broj_lekcija']; ?> <?php echo mnozina($k['broj_lekcija'], 'lekcija', 'lekcije', 'lekcija'); ?></span>
				</a>
				<?php } ?>
			</div>
			<?php } else { ?>
			<div class="prazno-blok">
				<span class="prazno-ikona"><?php echo ikona('knjiga'); ?></span>
				<p>Još niste upisani ni na jedan kolegij. Upis rade administratori kroz grupe.</p>
			</div>
			<?php } ?>
		</section>

		<section class="pocetna-odjeljak">
			<div class="odjeljak-naslov">
				<h2>Nove teme na forumima</h2>
				<a href="<?php echo site_url('forumi'); ?>">Svi forumi <?php echo ikona('desno', 'ik-mala'); ?></a>
			</div>
			<div class="blok blok-popis">
				<?php if (count($teme)) { foreach ($teme as $t) { ?>
				<a class="tema-red" href="<?php echo site_url('postovi/index/' . $t['id']); ?>">
					<img class="avatar avatar-36" src="<?php echo base_url('avatari/48x48/' . $t['autor_avatar']); ?>" alt="" />
					<span class="tema-red-tekst">
						<span class="tema-red-ime"><?php echo $e($t['ime']); ?></span>
						<span class="tema-red-meta"><?php echo $e($t['autor_ime'] . ' ' . $t['autor_prezime']); ?> · <?php echo $e($t['forum']); ?></span>
					</span>
					<span class="aktivnost-vrijeme ago" title="<?php echo $e($t['datum']); ?>"></span>
				</a>
				<?php } } else { ?>
				<p class="prazno-malo">Na vašim forumima još nema tema.</p>
				<?php } ?>
			</div>
		</section>
	</div>
</div>
<script type="text/javascript">$('.ago').timeago();</script>
<?php $this->load->view('static/footer'); ?>
