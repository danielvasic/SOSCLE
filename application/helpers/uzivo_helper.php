<?php
if ( ! defined('BASEPATH')) exit('No direct script access allowed');

// Razgovor uzivo: veza s posluziteljem deploy/ws/server.js (kontejner soscle-ws).
// PHP sprema poruke i provjerava prava; WebSocket samo prosljedjuje dogadjaje otvorenim karticama.
// Bez kljuca ili kad posluzitelj ne odgovara, sve funkcije vracaju NULL/FALSE i razgovor radi
// kao prije (preglednik pita za novo svakih 5-20 s).

if ( ! function_exists('uzivo_kljuc')) {
	function uzivo_kljuc () {
		$k = getenv('SOSCLE_WS_KLJUC');
		return ($k && strlen($k) >= 32) ? $k : NULL;
	}
}

if ( ! function_exists('uzivo_b64')) {
	function uzivo_b64 ($s) {
		return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
	}
}

// Ulaznica za spajanje na /ws: {id, exp} potpisan HMAC-om; vrijedi 60 sekundi.
if ( ! function_exists('uzivo_ulaznica')) {
	function uzivo_ulaznica ($id_korisnika) {
		$k = uzivo_kljuc();
		if (!$k) return NULL;
		$podaci = uzivo_b64(json_encode(array ('id' => (int)$id_korisnika, 'exp' => time() + 60)));
		return $podaci . '.' . uzivo_b64(hash_hmac('sha256', $podaci, $k, TRUE));
	}
}

if ( ! function_exists('uzivo_zahtjev')) {
	function uzivo_zahtjev ($metoda, $put, $tijelo = NULL) {
		$k = uzivo_kljuc();
		if (!$k) return NULL;
		$adresa = getenv('SOSCLE_WS_URL') ? rtrim(getenv('SOSCLE_WS_URL'), '/') : 'http://soscle-ws:8080';
		$kontekst = stream_context_create(array ('http' => array (
			'method' => $metoda,
			'timeout' => 0.5,
			'ignore_errors' => TRUE,
			'header' => "X-Soscle-Kljuc: " . $k . "\r\nContent-Type: application/json\r\n",
			'content' => $tijelo === NULL ? '' : json_encode($tijelo),
		)));
		$prije = ini_set('default_socket_timeout', '1');
		$odgovor = @file_get_contents($adresa . $put, FALSE, $kontekst);
		if ($prije !== FALSE) ini_set('default_socket_timeout', $prije);
		if ($odgovor === FALSE || empty($http_response_header) || strpos($http_response_header[0], ' 200') === FALSE) return NULL;
		$podaci = json_decode($odgovor, TRUE);
		return is_array($podaci) ? $podaci : NULL;
	}
}

// Objave: array (array ('za' => array(id, ...) ili '*', 'dogadjaj' => array (...)), ...)
if ( ! function_exists('uzivo_objavi')) {
	function uzivo_objavi ($objave) {
		return uzivo_zahtjev('POST', '/objavi', array ('objave' => $objave)) !== NULL;
	}
}

// Tko ima otvorenu barem jednu karticu; NULL kad posluzitelj nije dostupan.
if ( ! function_exists('uzivo_prisutni')) {
	function uzivo_prisutni () {
		static $prisutni = FALSE;
		if ($prisutni === FALSE) {
			$r = uzivo_zahtjev('GET', '/prisutni');
			$prisutni = (isset($r['prisutni']) && is_array($r['prisutni'])) ? array_map('intval', $r['prisutni']) : NULL;
		}
		return $prisutni;
	}
}
