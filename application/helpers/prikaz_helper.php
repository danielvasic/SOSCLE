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
