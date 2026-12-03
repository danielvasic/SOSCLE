<?php
// Lekcija (SCORM 1.2 paket): sadrzaj lijevo, dio lekcije u okviru desno. Logika u js/lekcija.js, API u js/scorm-api.js.
$this->load->view('static/header', array ('naslov' => $sadrzaj['ime'], 'logiraniKorisnik' => $logiraniKorisnik, 'id_kolegija' => $kolegij['id']));
$e = function ($t) { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); };
$nav = $sadrzaj['vrsta_navigacije'];
$broj = count($scos);
$ima_sadrzaj = in_array($nav, array ('tree', 'both'), TRUE) && count($stavke) > 1;
$ima_strelice = in_array($nav, array ('nextprev', 'both'), TRUE) && $broj > 1;
$zavrseno = 0;
foreach ($scos as $s) if (in_array($s['status'], array ('completed', 'passed'), TRUE)) $zavrseno++;
$stanje = function ($status) {
	if (in_array($status, array ('completed', 'passed'), TRUE)) return 'gotovo';
	if ($status == 'failed') return 'palo';
	if (in_array($status, array ('incomplete', 'browsed'), TRUE)) return 'u-tijeku';
	return '';
};
$lekcija = array (
	'pokusaj' => (int)$id_pokusaja,
	'dijelovi' => $scos,
	'pocetni' => (int)$pocetni,
);
?>
<div class="container-fluid lekcija<?php echo $ima_sadrzaj ? ' lekcija-sa-sadrzajem' : ''; ?>" id="lekcija">
	<header class="stranica-zaglavlje lekcija-zaglavlje">
		<div class="stranica-naslov">
			<a class="natrag-veza" href="<?php echo site_url('kolegiji/index/' . $kolegij['id']); ?>"><?php echo ikona('natrag', 'ik-mala'); ?> <?php echo $e($kolegij['ime']); ?></a>
			<h1><?php echo $e($sadrzaj['ime']); ?></h1>
		</div>
		<div class="stranica-akcije">
			<a class="btn" href="<?php echo site_url('rte/index/' . $sadrzaj['id']); ?>?novi_pokusaj=1" onclick="return confirm('Početi lekciju ispočetka? Dosadašnji pokušaj ostaje spremljen u statistikama.');"><?php echo ikona('ponovi', 'ik-mala'); ?> Ispočetka</a>
			<div class="dropdown radnje-vise">
				<a class="radnja dropdown-toggle" data-toggle="dropdown" href="javascript:void(0)" title="Više" aria-label="Više"><?php echo ikona('vise'); ?></a>
				<ul class="dropdown-menu">
					<li><a href="<?php echo base_url('scorms/paketi/' . $sadrzaj['id'] . '/imsmanifest.xml'); ?>" target="_blank" rel="noopener"><?php echo ikona('kod', 'ik-mala'); ?> Pogledaj manifest</a></li>
					<?php if (!empty($sadrzaj['putanja'])) { ?><li><a href="<?php echo base_url($sadrzaj['putanja']); ?>" download><?php echo ikona('preuzmi', 'ik-mala'); ?> Preuzmi SCORM paket</a></li><?php } ?>
				</ul>
			</div>
		</div>
	</header>

	<div class="lekcija-raspored">
		<?php if ($ima_sadrzaj) { ?>
		<nav class="lekcija-sadrzaj" id="lekcijaSadrzaj" aria-label="Sadržaj lekcije">
			<button type="button" class="lekcija-sadrzaj-glava" id="lekcijaSadrzajGumb" aria-expanded="false" aria-controls="lekcijaDijelovi">
				<span class="lekcija-sadrzaj-naslov"><?php echo $e($organizacija === '' || mb_strtolower(trim($organizacija), 'UTF-8') === mb_strtolower(trim($sadrzaj['ime']), 'UTF-8') ? 'Sadržaj lekcije' : $organizacija); ?></span>
				<span class="lekcija-napredak-tekst" id="napredakTekst"><?php echo $zavrseno . ' / ' . $broj; ?></span>
				<?php echo ikona('dolje', 'ik-mala lekcija-sadrzaj-strelica'); ?>
			</button>
			<div class="lekcija-napredak" aria-hidden="true"><span id="napredakTraka" style="width: <?php echo $broj ? round($zavrseno / $broj * 100) : 0; ?>%"></span></div>
			<ol class="lekcija-dijelovi" id="lekcijaDijelovi">
				<?php foreach ($stavke as $st) { ?>
				<?php if ($st['sco'] === NULL) { ?>
				<li class="lekcija-poglavlje" style="--razina: <?php echo (int)$st['razina']; ?>"><?php echo $e($st['naslov']); ?></li>
				<?php } else { $s = $scos[$st['sco']]; ?>
				<li style="--razina: <?php echo (int)$st['razina']; ?>">
					<button type="button" class="lekcija-dio" data-dio="<?php echo (int)$st['sco']; ?>" data-stanje="<?php echo $stanje($s['status']); ?>">
						<span class="dio-znak"><span class="dio-broj"><?php echo $st['sco'] + 1; ?></span><?php echo ikona('kvacica', 'dio-kvacica'); ?></span>
						<span class="dio-naslov"><?php echo $e($st['naslov']); ?></span>
					</button>
				</li>
				<?php } ?>
				<?php } ?>
			</ol>
		</nav>
		<?php } ?>

		<section class="lekcija-pozornica" id="pozornica" aria-label="Lekcija">
			<div class="pozornica-traka">
				<div class="pozornica-dio">
					<?php if ($broj > 1) { ?><span class="pozornica-redni" id="dioRedni"></span><?php } ?>
					<span class="pozornica-naslov" id="dioNaslov"></span>
				</div>
				<span class="oznaka" id="dioStatus" hidden></span>
				<span class="pozornica-bodovi" id="dioBodovi" hidden></span>
				<span class="pozornica-poruka" id="lekcijaPoruka" role="status" hidden></span>
				<div class="pozornica-gumbi">
					<?php if ($ima_strelice) { ?>
					<button type="button" class="gumb-ikona" id="prevSco" title="Prethodni dio" aria-label="Prethodni dio"><?php echo ikona('lijevo'); ?></button>
					<button type="button" class="btn btn-small" id="nextSco">Sljedeće <?php echo ikona('desno', 'ik-mala'); ?></button>
					<?php } ?>
					<button type="button" class="gumb-ikona" id="punZaslon" title="Cijeli zaslon" aria-label="Cijeli zaslon"><?php echo ikona('prosiri'); ?><?php echo ikona('smanji', 'ik-izlaz'); ?></button>
				</div>
			</div>
			<?php if ($broj) { ?>
			<iframe class="pozornica-okvir" id="frameWindow" name="windowFrame" title="<?php echo $e($sadrzaj['ime']); ?>" allow="fullscreen; autoplay"></iframe>
			<?php } else { ?>
			<?php echo prazno_stanje('slojevi', 'Lekcija se ne može otvoriti', 'SCORM paket nema nijedan dio koji se može pokrenuti (provjerite imsmanifest.xml).'); ?>
			<?php } ?>
		</section>
	</div>
</div>
<script type="text/javascript">var LEKCIJA = <?php echo json_encode($lekcija, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;</script>
<script type="text/javascript" src="<?php echo base_url('js/scorm-api.js') . "?v=" . SOSCLE_VERZIJA; ?>"></script>
<script type="text/javascript" src="<?php echo base_url('js/lekcija.js') . "?v=" . SOSCLE_VERZIJA; ?>"></script>
<?php $this->load->view('static/footer'); ?>
