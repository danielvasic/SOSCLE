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
