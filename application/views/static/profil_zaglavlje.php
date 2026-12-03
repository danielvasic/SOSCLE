<?php
// Zaglavlje profila (profil, statistike, postavke). Ulaz: $korisnik, $logiraniKorisnik, $kartica.
$moj = ($korisnik['id'] == $logiraniKorisnik['id']);
$e = function ($t) { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); };
$aktivan_prije = '';
if (!empty($korisnik['zadnja_aktivnost'])) $aktivan_prije = hr_datum($korisnik['zadnja_aktivnost']);
?>
<section class="profil-glava">
	<div class="profil-naslovnica" style="--h: <?php echo boja_kolegija($korisnik['ime'] . $korisnik['prezime']); ?>"></div>
	<div class="profil-osnovno">
		<img class="profil-avatar" src="<?php echo base_url('avatari/128x128/' . $korisnik['avatar']); ?>" alt="" />
		<div class="profil-ime">
			<h1><?php echo $e($korisnik['ime'] . ' ' . $korisnik['prezime']); ?></h1>
			<div class="profil-podaci">
				<span class="oznaka-uloga"><?php echo naziv_uloge($korisnik['uloga']); ?></span>
				<a href="mailto:<?php echo $e($korisnik['email']); ?>"><?php echo ikona('mail', 'ik-mala'); ?><?php echo $e($korisnik['email']); ?></a>
				<?php if ($korisnik['grad']) { ?><span><?php echo ikona('lokacija', 'ik-mala'); ?><?php echo $e($korisnik['grad']); ?></span><?php } ?>
				<?php if ($aktivan_prije) { ?><span title="Zadnji pristup sustavu"><?php echo ikona('sat', 'ik-mala'); ?><?php echo $aktivan_prije; ?></span><?php } ?>
			</div>
		</div>
		<div class="profil-akcije">
			<?php if ($moj) { ?>
			<a class="btn" href="<?php echo site_url('upravljanjeProfilom/index'); ?>"><?php echo ikona('postavke', 'ik-mala'); ?> Uredi profil</a>
			<?php } else { ?>
			<a class="btn btn-primary" href="#" data-razgovor-s="<?php echo (int)$korisnik['id']; ?>" data-ime="<?php echo $e($korisnik['ime'] . ' ' . $korisnik['prezime']); ?>" data-avatar="<?php echo base_url('avatari/48x48/' . $korisnik['avatar']); ?>" data-profil="<?php echo site_url('profil/pogledaj/' . $korisnik['id']); ?>"><?php echo ikona('razgovor', 'ik-mala'); ?> Pošalji poruku</a>
			<?php } ?>
		</div>
	</div>
	<nav class="profil-kartice">
		<a class="<?php echo $kartica == 'pregled' ? 'aktivna' : ''; ?>" href="<?php echo site_url('profil/pogledaj/' . $korisnik['id']); ?>">Pregled</a>
		<a class="<?php echo $kartica == 'statistike' ? 'aktivna' : ''; ?>" href="<?php echo site_url('profil/statistike/' . $korisnik['id']); ?>">Statistike</a>
		<?php if ($moj) { ?><a class="<?php echo $kartica == 'postavke' ? 'aktivna' : ''; ?>" href="<?php echo site_url('upravljanjeProfilom/index'); ?>">Postavke</a><?php } ?>
	</nav>
</section>
