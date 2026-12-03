<?php
// Razgovor (js/razgovor.js). Sve u JSON-u, poruke se u pregledniku umecu kao tekst.
class ChatKorisnika extends CI_Controller {
	var $logiraniKorisnik;
	const NA_MREZI_SEKUNDI = 120;

	public function __construct () {
		parent::__construct();
		$this->config->load('instalacija');
		if ($this->config->item('instalirano') == "FALSE") {
			redirect ('instalacija/index');
		}
		$this->load->model('korisnik');
		if (!$this->korisnik->je_logiran()) {
			header('Content-Type: application/json; charset=utf-8');
			echo json_encode(array ('greska' => 1, 'prijava' => 1));
			exit;
		}
		$this->logiraniKorisnik = $this->korisnik->daj_logiranog_korisnika();
		$this->load->model('chat');
	}

	// Tko je na mrezi (bez onih koji su nevidljivi) i koliko je neprocitanih poruka.
	public function stanje () {
		$od = date('Y-m-d H:i:s', time() - self::NA_MREZI_SEKUNDI);
		$neprocitano = $this->chat->neprocitano($this->logiraniKorisnik['id']);
		$this->db->where('zadnja_aktivnost >', $od)->where('id !=', $this->logiraniKorisnik['id'])->where('status !=', 'offline');
		$this->db->order_by('ime', 'ASC');
		$online = array ();
		foreach ($this->db->get('korisnik')->result_array() as $k) $online[(int)$k['id']] = $this->osoba($k);
		// I oni koji nisu na mrezi, a poslali su neprocitanu poruku.
		foreach ($neprocitano as $id => $broj) {
			if (!isset($online[$id]) && ($k = $this->korisnik->daj_korisnika($id))) {
				$o = $this->osoba($k); $o['status'] = 'offline'; $online[$id] = $o;
			}
		}
		foreach ($online as $id => $o) $online[$id]['neprocitano'] = isset($neprocitano[$id]) ? $neprocitano[$id] : 0;
		$this->json(array (
			'status' => $this->logiraniKorisnik['status'] ? $this->logiraniKorisnik['status'] : 'online',
			'osobe' => array_values($online),
			'neprocitano' => array_sum($neprocitano),
		));
	}

	// Poruke s jednom osobom; ?nakon=<id> vraca samo novije. Dolazne oznacava procitanima.
	public function razgovor ($id = 0) {
		$osoba = $this->korisnik->daj_korisnika((int)$id);
		if (!$osoba || $osoba['id'] == $this->logiraniKorisnik['id']) {
			$this->json(array ('greska' => 1, 'tekst' => 'Korisnik ne postoji.'));
			return;
		}
		$poruke = array ();
		foreach ($this->chat->razgovor($this->logiraniKorisnik['id'], $osoba['id'], (int)$this->input->get('nakon')) as $p) {
			$poruke[] = $this->poruka($p);
		}
		$this->chat->oznaci_procitano($this->logiraniKorisnik['id'], $osoba['id']);
		$this->json(array ('greska' => 0, 'osoba' => $this->osoba($osoba), 'poruke' => $poruke));
	}

	public function posalji () {
		$za = (int)$this->input->post('za');
		$tekst = trim((string)$this->input->post('poruka'));
		$osoba = $this->korisnik->daj_korisnika($za);
		if (!$osoba || $za == $this->logiraniKorisnik['id'] || $tekst === '') {
			$this->json(array ('greska' => 1, 'tekst' => 'Poruka nije poslana.'));
			return;
		}
		$tekst = mb_substr($tekst, 0, 2000, 'UTF-8');
		$id = $this->chat->spasi($za, $this->logiraniKorisnik['id'], $tekst);
		$this->json(array ('greska' => 0, 'poruka' => $this->poruka(array ('id' => $id, 'od' => $this->logiraniKorisnik['id'], 'za' => $za, 'poruka' => $tekst, 'vrijeme' => date('Y-m-d H:i:s')))));
	}

	public function postovi_status () {
		provjeri_token_get();
		$status = $this->input->get('status');
		$this->korisnik->azuriraj_status($this->logiraniKorisnik['id'], $status);
		$k = $this->korisnik->daj_korisnika($this->logiraniKorisnik['id']);
		$this->json(array ('status' => $k['status']));
	}

	private function osoba ($k) {
		return array (
			'id' => (int)$k['id'],
			'ime' => $k['ime'] . ' ' . $k['prezime'],
			'uloga' => naziv_uloge($k['uloga']),
			'avatar' => base_url('avatari/48x48/' . $k['avatar']),
			'profil' => site_url('profil/pogledaj/' . $k['id']),
			'status' => $k['status'] ? $k['status'] : 'offline',
		);
	}

	private function poruka ($p) {
		return array (
			'id' => (int)$p['id'],
			'moja' => (int)$p['od'] == (int)$this->logiraniKorisnik['id'],
			'tekst' => $p['poruka'],
			'vrijeme' => date('d.m.Y. H:i', strtotime($p['vrijeme'])),
			'sat' => date('H:i', strtotime($p['vrijeme'])),
		);
	}

	private function json ($podaci) {
		$this->output->set_content_type('application/json', 'utf-8')->set_output(json_encode($podaci));
	}
}
