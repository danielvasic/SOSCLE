
<!DOCTYPE html>
<html lang="hr">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo $naslov ?> · SOSCLE</title>
<link rel="stylesheet" type="text/css" href="<?php echo base_url("stil/bootstrap/css/bootstrap.css"); ?>" />
<link rel="stylesheet" type="text/css" href="<?php echo base_url("stil/mojStil.css") . "?v=" . SOSCLE_VERZIJA; ?>" />

<link type="text/css" rel="stylesheet" media="all" href="<?php echo base_url("stil/chat/css/chat.css"); ?>" />
<link type="text/css" rel="stylesheet" media="all" href="<?php echo base_url("stil/chat/css/screen.css"); ?>" />
<link rel="stylesheet" type="text/css" href="<?php echo base_url("stil/soscle.css") . "?v=" . SOSCLE_VERZIJA; ?>" />
<link rel="icon" type="image/svg+xml" href="<?php echo base_url("stil/moj_stil/logo.svg"); ?>" />

<script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/jquery/1.7.2/jquery.js"></script>
<script type="text/javascript" src="<?php echo base_url("js/csrf.js") . "?v=" . SOSCLE_VERZIJA; ?>"></script>


<script type="text/javascript" src="<?php echo base_url("js/timeago.jquery.js"); ?>"></script>
<script type="text/javascript" src="<?php echo base_url("stil/nicedit/nicEdit.js"); ?>"></script>
<script type="text/javascript">
        var CI_ROOT = "<?php echo base_url() ?>";
		var STATUS = "<?php echo $logiraniKorisnik['status']; ?>";
		// nicEdit na svako polje osim onih s klasom bez-uredivaca (npr. poruka u razgovoru).
		bkLib.onDomLoaded(function() {
			var polja = document.getElementsByTagName('textarea'), popis = [];
			for (var i = 0; i < polja.length; i++) if (!/\bbez-uredivaca\b/.test(polja[i].className)) popis.push(polja[i]);
			for (var j = 0; j < popis.length; j++) nicEditors.editors.push(new nicEditor({maxHeight: 250, iconsPath: '<?php echo base_url('stil/nicedit/nicEditorIcons.gif'); ?>'}).panelInstance(popis[j]));
		});
</script>

</head>

<?php
// Bocna traka: aktivna stavka prema kontroleru (i kolegiju), upravljanje prema ulozi.
$CI =& get_instance();
$kontroler = strtolower($CI->router->fetch_class());
$metoda = strtolower($CI->router->fetch_method());
$aktivni_kolegij = 0;
if (in_array($kontroler, array ('kolegiji', 'rte'))) {
	$aktivni_kolegij = isset($id_kolegija) ? (int)$id_kolegija : (isset($kolegij['id']) ? (int)$kolegij['id'] : (isset($sadrzaj['id_kolegija']) ? (int)$sadrzaj['id_kolegija'] : 0));
}
$moji_kolegiji = kolegiji_korisnika($logiraniKorisnik);
$upravljanje = array (
	'kolegiji' => array ('upravljanjekolegijima', 'Kolegiji', 'mapa'),
	'sadrzaji' => array ('upravljanjesadrzajem', 'Nastavni sadržaj', 'slojevi'),
	'grupe' => array ('upravljanjegrupama', 'Grupe', 'grupa'),
	'korisnici' => array ('upravljanjekorisnicima', 'Korisnici', 'kartica'),
	'forumi' => array ('upravljanjeforumima', 'Forumi', 'forum'),
);
$putanje = array ('upravljanjekolegijima' => 'upravljanjeKolegijima', 'upravljanjesadrzajem' => 'upravljanjeSadrzajem',
	'upravljanjegrupama' => 'upravljanjeGrupama', 'upravljanjekorisnicima' => 'upravljanjeKorisnicima', 'upravljanjeforumima' => 'upravljanjeForumima');
$smije = array ();
foreach ($upravljanje as $kljuc => $stavka) {
	if ($logiraniKorisnik['uloga'] != 'Ucenik' && provjeri_dopustenja($logiraniKorisnik['uloga'], $kljuc)) $smije[$kljuc] = $stavka;
}
$avatar48 = base_url('avatari/48x48/' . $logiraniKorisnik['avatar']);
$puno_ime = htmlspecialchars($logiraniKorisnik['ime'] . ' ' . $logiraniKorisnik['prezime'], ENT_QUOTES, 'UTF-8');
?>
<body class="aplikacija">
<div class="bocna-sjena" data-bocna-zatvori></div>
<aside class="bocna" id="bocna" aria-label="Glavna navigacija">
	<a class="bocna-logo" href="<?php echo site_url('profil/index'); ?>"><img src="<?php echo base_url('stil/moj_stil/logo.svg'); ?>" alt="" />SOSCLE</a>
	<nav class="bocna-nav">
		<a class="bocna-stavka<?php if ($kontroler == 'profil' && $metoda == 'index') echo ' aktivna'; ?>" href="<?php echo site_url('profil/index'); ?>"><?php echo ikona('kuca'); ?><span>Početna</span></a>
		<a class="bocna-stavka<?php if (in_array($kontroler, array ('forumi', 'teme', 'postovi'))) echo ' aktivna'; ?>" href="<?php echo site_url('forumi'); ?>"><?php echo ikona('forum'); ?><span>Forumi</span></a>

		<div class="bocna-naslov">Kolegiji</div>
		<?php if (count($moji_kolegiji)) { foreach ($moji_kolegiji as $k) { ?>
		<a class="bocna-stavka<?php if ($aktivni_kolegij == $k['id']) echo ' aktivna'; ?>" href="<?php echo site_url('kolegiji/index/' . $k['id']); ?>" title="<?php echo htmlspecialchars($k['ime'], ENT_QUOTES, 'UTF-8'); ?>">
			<span class="kolegij-znak" style="--h: <?php echo boja_kolegija($k['ime']); ?>"><?php echo htmlspecialchars(mb_strtoupper(mb_substr($k['ime'], 0, 1, 'UTF-8'), 'UTF-8'), ENT_QUOTES, 'UTF-8'); ?></span><span><?php echo htmlspecialchars($k['ime'], ENT_QUOTES, 'UTF-8'); ?></span>
		</a>
		<?php } } else { ?>
		<p class="bocna-prazno">Još niste upisani ni na jedan kolegij.</p>
		<?php } ?>

		<?php if (count($smije)) { ?>
		<div class="bocna-naslov">Upravljanje</div>
		<?php foreach ($smije as $stavka) { ?>
		<a class="bocna-stavka<?php if ($kontroler == $stavka[0]) echo ' aktivna'; ?>" href="<?php echo site_url($putanje[$stavka[0]] . '/index'); ?>"><?php echo ikona($stavka[2]); ?><span><?php echo $stavka[1]; ?></span></a>
		<?php } } ?>
	</nav>
	<div class="bocna-dno">SOSCLE &middot; &copy; Daniel Vasić</div>
</aside>

<div class="glavno">
	<header class="gornja-traka">
		<button type="button" class="gumb-ikona bocna-otvori" data-bocna-otvori aria-label="Izbornik" aria-controls="bocna"><?php echo ikona('izbornik'); ?></button>
		<form class="trazilica" onsubmit="return false;" role="search">
			<svg class="trazilica-ikona" viewBox="0 0 20 20" aria-hidden="true"><circle cx="8.5" cy="8.5" r="5.75" fill="none" stroke="currentColor" stroke-width="2"/><path d="m13 13 4.5 4.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
			<input type="search" class="search-query" id="pretrazi" placeholder="Traži korisnike" autocomplete="off" aria-label="Traži korisnike" aria-controls="rezultati" />
			<kbd class="trazilica-precac" title="Prečac: /">/</kbd>
			<div id="rezultati" role="listbox" aria-label="Rezultati pretrage"></div>
		</form>
		<div class="gornja-desno">
			<div class="dropdown korisnik-izbornik">
				<a href="#" class="dropdown-toggle korisnik-gumb" data-toggle="dropdown" aria-label="Korisnički izbornik">
					<img class="avatar avatar-32" src="<?php echo $avatar48; ?>" alt="" />
					<span class="korisnik-ime"><?php echo $puno_ime; ?></span><?php echo ikona('dolje', 'ik-mala'); ?>
				</a>
				<ul class="dropdown-menu pull-right korisnik-meni">
					<li class="korisnik-kartica">
						<img class="avatar avatar-40" src="<?php echo $avatar48; ?>" alt="" />
						<div>
							<div class="korisnik-kartica-ime"><?php echo $puno_ime; ?></div>
							<div class="korisnik-kartica-mail"><?php echo htmlspecialchars($logiraniKorisnik['email'], ENT_QUOTES, 'UTF-8'); ?></div>
							<span class="oznaka-uloga"><?php echo naziv_uloge($logiraniKorisnik['uloga']); ?></span>
						</div>
					</li>
					<li class="divider"></li>
					<li><a href="<?php echo site_url('profil/pogledaj/' . $logiraniKorisnik['id']); ?>"><?php echo ikona('korisnik'); ?> Moj profil</a></li>
					<li><a href="<?php echo site_url('profil/statistike/' . $logiraniKorisnik['id']); ?>"><?php echo ikona('grafikon'); ?> Moje statistike</a></li>
					<li><a href="<?php echo site_url('upravljanjeProfilom/index'); ?>"><?php echo ikona('postavke'); ?> Postavke profila</a></li>
					<li class="divider"></li>
					<li><a class="odjava" href="<?php echo site_url('loginKorisnika/odlogiraj'); ?>"><?php echo ikona('odjava'); ?> Odjavi se</a></li>
				</ul>
			</div>
		</div>
	</header>
	<main class="stranica" id="stranica">
