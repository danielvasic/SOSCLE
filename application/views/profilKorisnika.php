<?php
$this->load->view('static/header', array ('naslov' => $korisnik['ime'] . " " . $korisnik['prezime'], 'logiraniKorisnik' => $logiraniKorisnik));
$e = function ($t) { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); };
$moj = ($korisnik['id'] == $logiraniKorisnik['id']);
?>
<div class="container-fluid">
	<?php $this->load->view('static/profil_zaglavlje', array ('korisnik' => $korisnik, 'logiraniKorisnik' => $logiraniKorisnik, 'kartica' => 'pregled')); ?>

	<div class="profil-mreza">
		<section class="blok profil-aktivnosti">
			<header class="blok-zaglavlje">
				<h2>Nedavne aktivnosti</h2>
				<div class="segmenti" role="tablist" aria-label="Vrsta aktivnosti">
					<button type="button" class="aktivan" data-vrsta="lekcije">Lekcije</button>
					<button type="button" data-vrsta="postovi">Postovi</button>
					<button type="button" data-vrsta="teme">Teme</button>
					<button type="button" data-vrsta="forumi">Forumi</button>
				</div>
			</header>
			<div class="aktivnosti" id="aktivnosti">
				<?php if (!count($lekcije)) { ?>
				<p class="prazno-malo">Još nema lekcija.</p>
				<?php } foreach ($lekcije as $a) { $st = status_lekcije($a['status_kod']); ?>
				<div class="aktivnost">
					<span class="aktivnost-ikona tip-lekcija"><?php echo ikona('knjiga'); ?></span>
					<div class="aktivnost-tekst">
						<a href="<?php echo site_url('rte/index/' . $a['lekcija']['id']); ?>"><?php echo $e($a['lekcija']['ime']); ?></a>
						u kolegiju <a href="<?php echo site_url('kolegiji/index/' . $a['kolegij']['id']); ?>"><?php echo $e($a['kolegij']['ime']); ?></a>
						<?php if ($st[0]) { ?><span class="oznaka oznaka-<?php echo $st[1]; ?>"><?php echo $st[0]; ?></span><?php } ?>
						<span class="aktivnost-bodovi"><?php echo (int)$a['rezultat']; ?> bodova</span>
					</div>
					<span class="aktivnost-vrijeme ago" title="<?php echo $e($a['datum']); ?>"></span>
				</div>
				<?php } ?>
			</div>
		</section>

		<aside class="profil-strana">
			<section class="blok">
				<h2>O meni</h2>
				<?php if (trim(strip_tags((string)$korisnik['opis'])) !== '') { ?>
				<div class="o-meni"><?php echo $korisnik['opis']; ?></div>
				<?php } else { ?>
				<p class="prazno-malo"><?php echo $moj ? 'Još niste ništa napisali o sebi. <a href="' . site_url('upravljanjeProfilom/index') . '">Dodajte opis</a>.' : 'Korisnik još nije ništa napisao o sebi.'; ?></p>
				<?php } ?>
			</section>
			<?php if ($korisnik['uloga'] != "Administrator") { ?>
			<section class="blok">
				<h2>Grupe</h2>
				<?php if (!empty($grupe)) { ?>
				<div class="cipovi"><?php foreach ($grupe as $g) { ?><span class="cip"><?php echo ikona('grupa', 'ik-mala'); ?><?php echo $e($g['ime']); ?></span><?php } ?></div>
				<?php } else { ?><p class="prazno-malo">Nije ni u jednoj grupi.</p><?php } ?>
			</section>
			<section class="blok">
				<h2>Kolegiji</h2>
				<?php if (!empty($kolegiji)) { ?>
				<ul class="popis-kolegija">
					<?php foreach ($kolegiji as $k) { ?><li><a href="<?php echo $k['url']; ?>"><span class="kolegij-znak" style="--h: <?php echo boja_kolegija($k['ime']); ?>"><?php echo $e(mb_strtoupper(mb_substr($k['ime'], 0, 1, 'UTF-8'), 'UTF-8')); ?></span><?php echo $e($k['ime']); ?></a></li><?php } ?>
				</ul>
				<?php } else { ?><p class="prazno-malo">Nije upisan ni na jedan kolegij.</p><?php } ?>
			</section>
			<?php } ?>
		</aside>
	</div>
</div>
<script type="text/javascript">
(function ($) {
	var adrese = {
		lekcije: '<?php echo site_url('profil/lekcije/' . $korisnik['id']); ?>',
		postovi: '<?php echo site_url('profil/postovi/' . $korisnik['id']); ?>',
		teme: '<?php echo site_url('profil/teme/' . $korisnik['id']); ?>',
		forumi: '<?php echo site_url('profil/forumi/' . $korisnik['id']); ?>'
	};
	var ikone = {
		lekcije: <?php echo json_encode(ikona('knjiga')); ?>, postovi: <?php echo json_encode(ikona('olovka')); ?>,
		teme: <?php echo json_encode(ikona('tema')); ?>, forumi: <?php echo json_encode(ikona('forum')); ?>
	};
	var statusi = { completed: ['Završeno', 'uspjeh'], passed: ['Položeno', 'uspjeh'], failed: ['Nije položeno', 'greska'],
		incomplete: ['U tijeku', 'upozorenje'], browsed: ['Pregledano', 'info'], 'not attempted': ['Nije započeto', ''] };
	var prazno = { lekcije: 'Još nema lekcija.', postovi: 'Još nema postova.', teme: 'Još nema tema.', forumi: 'Još nema foruma.' };

	function veza (href, tekst) { return $('<a></a>').attr('href', decodeURIComponent(href || '#')).text(tekst || ''); }
	function red (vrsta, sadrzaj, datum) {
		return $('<div class="aktivnost"></div>')
			.append($('<span class="aktivnost-ikona"></span>').addClass('tip-' + vrsta).html(ikone[vrsta]))
			.append($('<div class="aktivnost-tekst"></div>').append(sadrzaj))
			.append($('<span class="aktivnost-vrijeme ago"></span>').attr('title', datum));
	}
	var graditelji = {
		lekcije: function (d) {
			var st = statusi[d.status_kod] || ['', ''];
			var s = [veza(CI_ROOT + 'index.php/rte/index/' + d.lekcija.id, d.lekcija.ime), ' u kolegiju ',
				veza(CI_ROOT + 'index.php/kolegiji/index/' + d.kolegij.id, d.kolegij.ime), ' '];
			if (st[0]) s.push($('<span class="oznaka"></span>').addClass('oznaka-' + st[1]).text(st[0]), ' ');
			s.push($('<span class="aktivnost-bodovi"></span>').text((parseInt(d.rezultat, 10) || 0) + ' bodova'));
			return red('lekcije', s, d.datum);
		},
		postovi: function (d) { return red('postovi', ['Odgovor ', veza(d.url_posta, d.ime_posta), ' u temi ', veza(d.url_teme, d.ime_teme)], d.datum); },
		teme: function (d) { return red('teme', ['Nova tema ', veza(d.url_teme, d.ime_teme)], d.datum); },
		forumi: function (d) { return red('forumi', ['Novi forum ', veza(d.url_foruma, d.ime_foruma)], d.datum); }
	};

	$('.segmenti button').on('click', function () {
		var vrsta = $(this).data('vrsta'), cilj = $('#aktivnosti');
		$('.segmenti button').removeClass('aktivan'); $(this).addClass('aktivan');
		cilj.addClass('ucitava');
		$.getJSON(adrese[vrsta], function (podaci) {
			cilj.empty();
			if (!podaci || !podaci.length) cilj.append($('<p class="prazno-malo"></p>').text(prazno[vrsta]));
			$.each(podaci || [], function (i, d) { cilj.append(graditelji[vrsta](d)); });
			cilj.find('.ago').timeago();
		}).complete(function () { cilj.removeClass('ucitava'); });
	});
	$('.ago').timeago();
})(jQuery);
</script>
<?php $this->load->view('static/footer'); ?>
