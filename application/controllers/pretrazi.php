<?php
class Pretrazi extends CI_Controller {
	var $logiraniKorisnik;
	public function __construct () {
		parent::__construct ();
		$this->load->model ('korisnik');
		
		$this->config->load('instalacija');
		if ($this->config->item('instalirano') == "FALSE") {
			redirect ('instalacija/index');
		}
		
		if (!$this->korisnik->je_logiran()) { 
		 echo json_encode (array ("greska"=>1, "tekst" => "Niste ulogirani na sustav, molimo logirajte se da bi koristili ovu funkcionalnost."));
		} else {
			$this->logiraniKorisnik = $this->korisnik->daj_logiranog_korisnika();	
		}	
	}
	
	public function korisnika () {
		$vrijednost = trim((string)$this->input->get('q'));
		$korisnici = array ();
		if (mb_strlen($vrijednost, 'UTF-8') < 2) { echo json_encode ($korisnici); return; }
		foreach (array_slice($this->korisnik->pretrazi($vrijednost), 0, 8) as $rezultat) {
			$korisnici[] = array (
				'ime' => $rezultat['puno_ime'],
				'uloga' => naziv_uloge($rezultat['uloga']),
				'url' => site_url('profil/pogledaj/'.$rezultat['id']),
				'avatar' => base_url('avatari/48x48/'.$rezultat['avatar'])
			);
		}
		echo json_encode ($korisnici);
	}	
}
?>