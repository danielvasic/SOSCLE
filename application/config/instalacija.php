<?php  if ( ! defined('BASEPATH')) exit('No direct script access allowed');
$config['protocol'] = 'smtp';
// Dvostruki navodnici: instalacija (spasi_u_config) prepisuje samo takve retke.
$config['smtp_host'] = "";
$config['smtp_user'] = "";
$config['smtp_pass'] = "";
$config['smtp_port'] = "";
$config['mailtype'] = "html";
$config['charset'] = "iso-8859-1";
$config['instalirano'] = "FALSE";
$config['instalirana_baza'] = "FALSE";
$config['instaliran_korisnik'] = "FALSE";

// Docker: SMTP iz okoline (deploy/.env), npr. ssl://smtp.gmail.com i port 465.
// CodeIgniter 2.1.2 ne zna STARTTLS, pa port 587 ne radi.
if (getenv('SOSCLE_SMTP_HOST')) {
	$config['smtp_host'] = getenv('SOSCLE_SMTP_HOST');
	$config['smtp_user'] = getenv('SOSCLE_SMTP_USER');
	$config['smtp_pass'] = getenv('SOSCLE_SMTP_PASS');
	$config['smtp_port'] = getenv('SOSCLE_SMTP_PORT');
}
?>