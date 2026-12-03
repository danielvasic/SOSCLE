<?php
// Razgovor (js/razgovor.js). Sve u JSON-u, poruke se u pregledniku umecu kao tekst.
// Uzivo: nakon spremanja PHP javlja dogadjaj posluzitelju deploy/ws (helpers/uzivo_helper.php), a on ga
// prosljedjuje otvorenim karticama. Bez njega preglednik sam pita za novo (stanje, razgovor?nakon=).
class ChatKorisnika extends CI_Controller {
	var $logiraniKorisnik;
	const NA_MREZI_SEKUNDI = 120;
	private $na_mrezi = NULL;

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
		$this->load->helper('uzivo');
	}

	// Tko je na mrezi, nedavni razgovori i broj neprocitanih.
	public function stanje () {
		$ja = (int)$this->logiraniKorisnik['id'];
		// Kad nema posluzitelja uzivo, "na mrezi" znaci da je preglednik pitao u zadnje 2 minute.
		$this->korisnik->azuriraj_zadnju_aktivnost($ja);
		$na_mrezi = $this->na_mrezi();
		$neprocitano = $this->chat->neprocitano($ja);

		$osobe = array ();
		$drugi = array_values(array_diff($na_mrezi, array ($ja)));
		if ($drugi) {
			$this->db->where_in('id', $drugi)->order_by('ime', 'ASC')->order_by('prezime', 'ASC');
			foreach ($this->db->get('korisnik')->result_array() as $k) $osobe[] = $this->osoba($k);
		}

		$zadnje = $this->chat->razgovori($ja);
		$ids = array ();
		foreach ($zadnje as $p) $ids[] = (int)($p['od'] == $ja ? $p['za'] : $p['od']);
		// Neprocitane od nekoga tko nije medju zadnjih 20 razgovora (rijetko, ali ne smije nestati).
		foreach (array_keys($neprocitano) as $id) if (!in_array($id, $ids)) $ids[] = $id;
		$korisnici = array ();
		if ($ids) {
			$this->db->where_in('id', $ids);
			foreach ($this->db->get('korisnik')->result_array() as $k) $korisnici[(int)$k['id']] = $k;
		}
		$razgovori = array ();
		foreach ($zadnje as $p) {
			$id = (int)($p['od'] == $ja ? $p['za'] : $p['od']);
			if (!isset($korisnici[$id])) continue;
			$razgovori[] = array (
				'osoba' => $this->osoba($korisnici[$id]),
				'zadnja' => array (
					'tekst' => mb_substr(preg_replace('/\s+/u', ' ', $p['poruka']), 0, 90, 'UTF-8'),
					'moja' => (int)$p['od'] == $ja,
					'ts' => strtotime($p['vrijeme']),
				),
				'neprocitano' => isset($neprocitano[$id]) ? $neprocitano[$id] : 0,
			);
		}
		foreach ($neprocitano as $id => $broj) {
			$ima = FALSE;
			foreach ($razgovori as $r) if ($r['osoba']['id'] == $id) { $ima = TRUE; break; }
			if (!$ima && isset($korisnici[$id])) {
				$razgovori[] = array ('osoba' => $this->osoba($korisnici[$id]), 'zadnja' => NULL, 'neprocitano' => $broj);
			}
		}

		$this->json(array (
			'status' => $this->logiraniKorisnik['status'] ? $this->logiraniKorisnik['status'] : 'online',
			'osobe' => $osobe,
			'razgovori' => $razgovori,
			'neprocitano' => array_sum($neprocitano),
		));
	}

	// Ulaznica za WebSocket (vrijedi 60 s); bez posluzitelja uzivo vraca null.
	public function ulaznica () {
		$this->json(array ('ulaznica' => uzivo_ulaznica($this->logiraniKorisnik['id']), 'put' => '/ws'));
	}

	// Poruke s jednom osobom; ?nakon=<id> vraca samo novije. Dolazne oznacava procitanima.
	public function razgovor ($id = 0) {
		$ja = (int)$this->logiraniKorisnik['id'];
		$osoba = $this->korisnik->daj_korisnika((int)$id);
		if (!$osoba || $osoba['id'] == $ja) {
			$this->json(array ('greska' => 1, 'tekst' => 'Korisnik ne postoji.'));
			return;
		}
		$poruke = array ();
		foreach ($this->chat->razgovor($ja, $osoba['id'], (int)$this->input->get('nakon')) as $p) {
			$poruke[] = $this->poruka($p, $ja);
		}
		if ($this->chat->oznaci_procitano($ja, $osoba['id']) > 0) {
			uzivo_objavi(array (array ('za' => array ((int)$osoba['id']), 'dogadjaj' => array ('tip' => 'procitano', 'od' => $ja))));
		}
		$this->json(array ('greska' => 0, 'osoba' => $this->osoba($osoba), 'poruke' => $poruke));
	}

	public function posalji () {
		$ja = (int)$this->logiraniKorisnik['id'];
		$za = (int)$this->input->post('za');
		$tekst = trim((string)$this->input->post('poruka'));
		$osoba = $this->korisnik->daj_korisnika($za);
		if (!$osoba || $za == $ja || $tekst === '') {
			$this->json(array ('greska' => 1, 'tekst' => 'Poruka nije poslana.'));
			return;
		}
		$tekst = mb_substr($tekst, 0, 2000, 'UTF-8');
		$id = $this->chat->spasi($za, $ja, $tekst);
		$red = array ('id' => $id, 'od' => $ja, 'za' => $za, 'poruka' => $tekst, 'vrijeme' => date('Y-m-d H:i:s'), 'vidjeno' => 0);
		// Primatelju poruka i tko je salje; posiljatelju (ostalim njegovim karticama) ista poruka kao njegova.
		$ja_osoba = $this->osoba($this->logiraniKorisnik);
		if ($ja_osoba['status'] == 'offline' && $this->logiraniKorisnik['status'] != 'offline') $ja_osoba['status'] = 'online';
		uzivo_objavi(array (
			array ('za' => array ($za), 'dogadjaj' => array ('tip' => 'poruka', 'od' => $ja_osoba, 'poruka' => $this->poruka($red, $za))),
			array ('za' => array ($ja), 'dogadjaj' => array ('tip' => 'poruka', 's' => $za, 'poruka' => $this->poruka($red, $ja))),
		));
		$this->json(array ('greska' => 0, 'poruka' => $this->poruka($red, $ja)));
	}

	public function postovi_status () {
		provjeri_token_get();
		$status = $this->input->get('status');
		if (in_array($status, array ('online', 'zauzet', 'offline'), TRUE)) {
			$this->korisnik->azuriraj_status($this->logiraniKorisnik['id'], $status);
			uzivo_objavi(array (array ('za' => '*', 'dogadjaj' => array ('tip' => 'prisutnost'))));
		}
		$k = $this->korisnik->daj_korisnika($this->logiraniKorisnik['id']);
		$this->json(array ('status' => $k['status']));
	}

	// Trazenje osobe za novi razgovor (ime, prezime ili email).
	public function trazi () {
		$upit = trim((string)$this->input->get('q'));
		$osobe = array ();
		if (mb_strlen($upit, 'UTF-8') >= 2) {
			foreach ($this->korisnik->pretrazi($upit) as $k) {
				if ((int)$k['id'] == (int)$this->logiraniKorisnik['id']) continue;
				$osobe[] = $this->osoba($this->korisnik->daj_korisnika($k['id']));
				if (count($osobe) >= 8) break;
			}
		}
		$this->json(array ('osobe' => $osobe));
	}

	// Id-ovi onih koji su na mrezi i nisu nevidljivi.
	private function na_mrezi () {
		if ($this->na_mrezi !== NULL) return $this->na_mrezi;
		$prisutni = uzivo_prisutni();
		if ($prisutni !== NULL) {
			if (!$prisutni) return $this->na_mrezi = array ();
			$this->db->where_in('id', $prisutni);
		} else {
			$this->db->where('zadnja_aktivnost >', date('Y-m-d H:i:s', time() - self::NA_MREZI_SEKUNDI));
		}
		$this->db->select('id')->where('status !=', 'offline');
		$ids = array ();
		foreach ($this->db->get('korisnik')->result_array() as $r) $ids[] = (int)$r['id'];
		return $this->na_mrezi = $ids;
	}

	private function osoba ($k) {
		$na_mrezi = in_array((int)$k['id'], $this->na_mrezi());
		return array (
			'id' => (int)$k['id'],
			'ime' => $k['ime'] . ' ' . $k['prezime'],
			'uloga' => naziv_uloge($k['uloga']),
			'avatar' => base_url('avatari/48x48/' . $k['avatar']),
			'profil' => site_url('profil/pogledaj/' . $k['id']),
			'status' => $na_mrezi ? ($k['status'] && $k['status'] != 'offline' ? $k['status'] : 'online') : 'offline',
		);
	}

	// Poruka kako je vidi korisnik $ja (moja = on ju je poslao).
	private function poruka ($p, $ja) {
		$t = strtotime($p['vrijeme']);
		return array (
			'id' => (int)$p['id'],
			'moja' => (int)$p['od'] == (int)$ja,
			'tekst' => $p['poruka'],
			'vrijeme' => date('d.m.Y. H:i', $t),
			'sat' => date('H:i', $t),
			'datum' => date('Y-m-d', $t),
			'ts' => $t,
			'vidjeno' => !empty($p['vidjeno']),
		);
	}

	private function json ($podaci) {
		$this->output->set_content_type('application/json', 'utf-8')->set_output(json_encode($podaci));
	}
}
