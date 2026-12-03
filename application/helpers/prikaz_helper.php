<?php
if ( ! defined('BASEPATH')) exit('No direct script access allowed');
// Pomocne funkcije za prikaz; ucitava se automatski (config/autoload.php).

// Uloge su u bazi bez dijakritike (enum); za prikaz s njima.
if ( ! function_exists('naziv_uloge')) {
	function naziv_uloge ($uloga) {
		$nazivi = array ('Ucenik' => 'Učenik', 'Ucitelj' => 'Učitelj', 'Administrator' => 'Administrator');
		return isset($nazivi[$uloga]) ? $nazivi[$uloga] : $uloga;
	}
}

// Datum i vrijeme za prikaz: 02.12.2026. 14:05 (u bazi je 2026-12-02 14:05:11).
if ( ! function_exists('hr_datum')) {
	function hr_datum ($vrijeme) {
		$t = strtotime($vrijeme);
		return ($t && $vrijeme != '0000-00-00 00:00:00') ? date('d.m.Y. H:i', $t) : '';
	}
}

// Sto smije izaci iz SCORM paketa. Paket se raspakira u javnu mapu, pa PHP, .htaccess i slicno ne smiju
// (Apache u scorms/ i avatari/ ionako ne izvrsava PHP, vidi deploy/apache.conf).
if ( ! function_exists('scorm_dopustene_ekstenzije')) {
	function scorm_dopustene_ekstenzije () {
		return array ('html', 'htm', 'xhtml', 'xml', 'xsd', 'dtd', 'js', 'css', 'json', 'txt', 'csv', 'pdf',
			'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'bmp', 'ico',
			'mp3', 'mp4', 'm4a', 'm4v', 'webm', 'ogg', 'ogv', 'oga', 'wav', 'vtt', 'srt',
			'woff', 'woff2', 'ttf', 'otf', 'eot', 'swf', 'flv');
	}
}

// GET radnje koje mijenjaju stanje (brisanje i sl.): CodeIgniterov CSRF stiti samo POST,
// pa ove traze istu oznaku kao ?t= (dodaju je js/csrf.js i js/init.javascript.js).
if ( ! function_exists('provjeri_token_get')) {
	function provjeri_token_get () {
		$CI =& get_instance();
		$t = (string)$CI->input->get('t');
		$h = (string)$CI->security->get_csrf_hash();
		if ($t === '' || $h === '' || !hash_equals($h, $t)) {
			show_error('Zahtjev nije potvrđen: sigurnosna oznaka nedostaje ili je istekla. Vratite se, osvježite stranicu i pokušajte ponovno.', 403);
		}
	}
}

// Adresa klijenta iza Cloudflarea i traefika (REMOTE_ADDR je adresa proxyja).
if ( ! function_exists('ip_klijenta')) {
	function ip_klijenta () {
		foreach (array ('HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR') as $kljuc) {
			if (!empty($_SERVER[$kljuc])) {
				$ip = trim(current(explode(',', $_SERVER[$kljuc])));
				if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
			}
		}
		return '0.0.0.0';
	}
}

// Ikone (crtane linijom, 24x24, boja iz teksta). Upotreba: echo ikona('kuca');
if ( ! function_exists('ikona')) {
	function ikona ($ime, $klasa = '') {
		static $ikone = array (
			'kuca' => '<path d="m3 10 9-7 9 7v10a2 2 0 0 1-2 2h-4v-7H9v7H5a2 2 0 0 1-2-2z"/>',
			'forum' => '<path d="M14 9a2 2 0 0 1-2 2H6l-4 4V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2z"/><path d="M18 9h2a2 2 0 0 1 2 2v11l-4-4h-6a2 2 0 0 1-2-2v-1"/>',
			'knjiga' => '<path d="M2 4h6a4 4 0 0 1 4 4v13a3 3 0 0 0-3-3H2z"/><path d="M22 4h-6a4 4 0 0 0-4 4v13a3 3 0 0 1 3-3h7z"/>',
			'slojevi' => '<path d="m12 2 10 5-10 5L2 7z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/>',
			'grupa' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
			'korisnik' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
			'kartica' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M15 8h2M15 12h2M7 16h6"/>',
			'mapa' => '<path d="M4 20h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13c0 1.1.9 2 2 2Z"/>',
			'postavke' => '<path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/>',
			'odjava' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
			'grafikon' => '<path d="M3 3v18h18"/><path d="M18 17V9M13 17V5M8 17v-3"/>',
			'izbornik' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
			'zatvori' => '<path d="M18 6 6 18M6 6l12 12"/>',
			'razgovor' => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22z"/>',
			'posalji' => '<path d="m22 2-7 20-4-9-9-4z"/><path d="M22 2 11 13"/>',
			'natrag' => '<path d="m12 19-7-7 7-7M19 12H5"/>',
			'dolje' => '<path d="m6 9 6 6 6-6"/>',
			'desno' => '<path d="m9 18 6-6-6-6"/>',
			'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
			'lokacija' => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
			'sat' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
			'igraj' => '<circle cx="12" cy="12" r="10"/><path d="m10 8 6 4-6 4z"/>',
			'olovka' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
			'tema' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
			'plus' => '<path d="M12 5v14M5 12h14"/>',
			'ponovi' => '<path d="M3 12a9 9 0 0 1 15-6.7L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-15 6.7L3 16"/><path d="M8 16H3v5"/>',
			'zakljucano' => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
			'kanta' => '<path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
			'minus' => '<path d="M5 12h14"/>',
			'trazi' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
			'lijevo' => '<path d="m15 18-6-6 6-6"/>',
			'kvacica' => '<path d="M20 6 9 17l-5-5"/>',
			'vise' => '<circle cx="5" cy="12" r="1.2"/><circle cx="12" cy="12" r="1.2"/><circle cx="19" cy="12" r="1.2"/>',
			'prosiri' => '<path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/>',
			'smanji' => '<path d="M4 14h6v6M20 10h-6V4M14 10l7-7M3 21l7-7"/>',
			'preuzmi' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5M12 15V3"/>',
			'kod' => '<path d="m16 18 6-6-6-6M8 6l-6 6 6 6"/>',
		);
		$putanje = isset($ikone[$ime]) ? $ikone[$ime] : '';
		return '<svg class="ik' . ($klasa ? ' ' . $klasa : '') . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $putanje . '</svg>';
	}
}

// Kolegiji koje korisnik vidi: administrator sve, ostali kroz svoje grupe (bez ponavljanja).
if ( ! function_exists('kolegiji_korisnika')) {
	function kolegiji_korisnika ($korisnik) {
		$CI =& get_instance();
		$CI->load->model('kolegij');
		if ($korisnik['uloga'] == "Administrator") {
			$popis = $CI->kolegij->daj_sve("ASC");
		} else {
			$CI->load->model('grupa_kolegij');
			$CI->load->model('grupa_korisnik');
			$popis = array ();
			foreach ($CI->grupa_korisnik->daj_grupe_za_korisnika($korisnik['id']) as $gk) {
				foreach ($CI->grupa_kolegij->daj_kolegije_za_grupu($gk['id_grupe']) as $gkol) {
					$k = $CI->kolegij->daj($gkol['id_kolegija']);
					if ($k) $popis[] = $k;
				}
			}
		}
		$kolegiji = array ();
		foreach ($popis as $k) $kolegiji[$k['id']] = $k;
		uasort($kolegiji, function ($a, $b) { return strcasecmp($a['ime'], $b['ime']); });
		return array_values($kolegiji);
	}
}

// Postojana boja za kolegij (znak u bocnoj traci, kartice na pocetnoj).
if ( ! function_exists('boja_kolegija')) {
	function boja_kolegija ($ime) {
		return abs(crc32((string)$ime)) % 360;
	}
}

// Status lekcije (SCORM) na hrvatskom i klasa za oznaku.
if ( ! function_exists('status_lekcije')) {
	function status_lekcije ($status) {
		$s = array (
			'completed' => array ('Završeno', 'uspjeh'), 'passed' => array ('Položeno', 'uspjeh'),
			'failed' => array ('Nije položeno', 'greska'), 'incomplete' => array ('U tijeku', 'upozorenje'),
			'browsed' => array ('Pregledano', 'info'), 'not attempted' => array ('Nije započeto', ''),
		);
		$kljuc = strtolower(trim((string)$status));
		return isset($s[$kljuc]) ? $s[$kljuc] : array ((string)$status, '');
	}
}

// Hrvatska mnozina: 1 lekcija, 2-4 lekcije, 5+ lekcija (11-14 lekcija).
if ( ! function_exists('mnozina')) {
	function mnozina ($n, $jedan, $dva_do_cetiri, $vise) {
		$n = abs((int)$n); $d = $n % 10; $s = $n % 100;
		if ($d == 1 && $s != 11) return $jedan;
		if ($d >= 2 && $d <= 4 && ($s < 12 || $s > 14)) return $dva_do_cetiri;
		return $vise;
	}
}

// Akcije u retku tablice: ikone (Uredi, Obrisi ...) i, po potrebi, izbornik.
// Stavka: array ('ikona', 'naslov', 'href' | 'izbornik' => array (array ('ikona', 'tekst', 'klasa', 'name')), 'klasa', 'name').
// Izbornik se otvara uz gumb kao position: fixed (js/init.javascript.js), pa ga ne reze rub tablice.
if ( ! function_exists('radnje_retka')) {
	function radnje_retka ($stavke) {
		$e = function ($t) { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); };
		$html = '<div class="radnje">';
		foreach ($stavke as $s) {
			$klasa = 'radnja' . (isset($s['klasa']) ? ' ' . $s['klasa'] : '');
			$name = isset($s['name']) ? ' name="' . $e($s['name']) . '"' : '';
			if (isset($s['izbornik'])) {
				$html .= '<div class="dropdown radnje-vise">'
					. '<a class="' . $klasa . ' dropdown-toggle" data-toggle="dropdown" href="javascript:void(0)" title="' . $e($s['naslov']) . '" aria-label="' . $e($s['naslov']) . '">' . ikona($s['ikona']) . ikona('dolje', 'ik-strelica') . '</a>'
					. '<ul class="dropdown-menu">';
				foreach ($s['izbornik'] as $i) {
					$html .= '<li><a href="javascript:void(0)" class="' . $e(isset($i['klasa']) ? $i['klasa'] : '') . '"' . (isset($i['name']) ? ' name="' . $e($i['name']) . '"' : '') . '>'
						. ikona($i['ikona'], 'ik-mala') . ' ' . $e($i['tekst']) . '</a></li>';
				}
				$html .= '</ul></div>';
			} else {
				$html .= '<a class="' . $klasa . '"' . $name . ' href="' . $e($s['href']) . '" title="' . $e($s['naslov']) . '" aria-label="' . $e($s['naslov']) . '">' . ikona($s['ikona']) . '</a>';
			}
		}
		return $html . '</div>';
	}
}

// Prazno stanje popisa (umjesto okvira "Upozorenje"): ikona, naslov, kratko objasnjenje i po potrebi gumb.
if ( ! function_exists('prazno_stanje')) {
	function prazno_stanje ($ikona, $naslov, $tekst, $akcija = NULL) {
		$e = function ($t) { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); };
		$html = '<div class="prazno-stanje"><span class="prazno-stanje-ikona">' . ikona($ikona) . '</span>'
			. '<h3>' . $e($naslov) . '</h3><p>' . $e($tekst) . '</p>';
		if ($akcija) {
			$html .= '<a class="btn btn-primary" href="' . site_url($akcija[0]) . '">' . ikona('plus', 'ik-mala') . ' ' . $e($akcija[1]) . '</a>';
		}
		return $html . '</div>';
	}
}
