<?php
class Rte extends CI_Controller {
	var $logiraniKorisnik;
	public function __construct () {
		parent::__construct();
		
		$this->load->helper(array ('paginacija_helper', 'menu_helper', 'greske_helper', 'forum_helper', 'grupe_helper', 'sco_helper', 'array_helper'));
		$this->load->library ('imsmanifest.php');
		$this->load->model('sadrzaj');
		$this->load->model('kolegij');
		$this->load->model('korisnik');
		$this->load->model('scormvarijable');
		$this->load->model('pokusaj');
		$this->load->model('grupa_kolegij');
		$this->load->model('grupa_korisnik');
		
		$this->config->load('instalacija');
		if ($this->config->item('instalirano') == "FALSE") {
			redirect ('instalacija/index');
		}
		
		if ($this->korisnik->je_logiran()) {
			$this->logiraniKorisnik = $this->korisnik->daj_logiranog_korisnika();
		} else {
			redirect ('loginKorisnika/index');	
		}
	}
	
	
	
	public function index ($id = 0) {
		$id = (int)$id;
		if (!$this->sadrzaj->postoji ($id)) {
			prikazi_gresku ($this->logiraniKorisnik, "Došlo je do pogreške taj sadržaj ne postoji.", 'profil/index');
			return;
		}
		$sadrzaj = $this->sadrzaj->daj($id);
		if (!$this->provjeri_grupe($sadrzaj['id_kolegija'])) {
			prikazi_gresku ($this->logiraniKorisnik, "Nemate pristup sadržaju pokušajte sa drugim sadrzajem.", 'profil/index');
			return;
		}

		// Novi pokusaj pa preusmjeravanje: osvjezavanje stranice inace otvara jos jedan pokusaj.
		if ($this->input->get ('novi_pokusaj')) {
			$this->pokusaj->spasi ($this->logiraniKorisnik['id'], $id);
			redirect ('rte/index/' . $id);
		}
		$zadnji = $this->pokusaj->daj_za ($this->logiraniKorisnik['id'], $id, 0, 1, "DESC");
		$id_pokusaja = count($zadnji) > 0 ? (int)$zadnji[0]['id'] : (int)$this->pokusaj->spasi ($this->logiraniKorisnik['id'], $id);

		$manifest = new Imsmanifest();
		$manifest->init ('scorms/paketi/'.$id.'/imsmanifest.xml');
		// Prije je adresa bila sastavljena rucno s fiksnim /soscle/ (lokalni XAMPP), pa SCO-ovi nigdje drugdje nisu radili.
		$put = rtrim(base_url('scorms/paketi/'.$id), '/');

		$resursi = array ();
		foreach ((array)$manifest->getResource() as $r) $resursi[$r->getIdentifier()] = $r;

		// Zadana organizacija (ili prva). Prije su se prikazivale sve i iz svake samo stavke prvog razine,
		// pa se ugnijezdeni SCO nije mogao otvoriti ni preko "Sljedeca".
		$organizacija = $manifest->getDefaultOrganization();
		if (!$organizacija) {
			$sve = (array)$manifest->getOrganization();
			$organizacija = count($sve) ? $sve[0] : NULL;
		}

		// Stanje svakog dijela u ovom pokusaju (kvacice u sadrzaju lekcije).
		$stanja = array ();
		$this->db->select('sco_id, element, vrijednost')->where('id_pokusaja', $id_pokusaja)
			->where_in('element', array ('cmi.core.lesson_status', 'cmi.core.score.raw'));
		foreach ($this->db->get('scormvarijable')->result_array() as $r) $stanja[$r['sco_id']][$r['element']] = $r['vrijednost'];

		$stavke = array ();
		$scos = array ();
		if ($organizacija) $this->stavke ($organizacija->getItems(), 0, $resursi, $put, $stanja, $stavke, $scos);

		// Pocinje se od prvog dijela koji jos nije zavrsen.
		$pocetni = 0;
		foreach ($scos as $i => $sco) {
			if (!in_array($sco['status'], array ('completed', 'passed'), TRUE)) { $pocetni = $i; break; }
		}

		$podaci = array (
			'logiraniKorisnik' => $this->logiraniKorisnik,
			'sadrzaj' => $sadrzaj,
			'kolegij' => $this->kolegij->daj($sadrzaj['id_kolegija']),
			'id_pokusaja' => $id_pokusaja,
			'organizacija' => $organizacija ? $organizacija->getTitle() : '',
			'stavke' => $stavke,
			'scos' => $scos,
			'pocetni' => $pocetni,
		);
		$this->load->view("rte", $podaci);
	}

	// Stavke organizacije u ravnom popisu (s razinom); one bez resursa su samo naslovi poglavlja.
	private function stavke ($items, $razina, $resursi, $put, $stanja, &$stavke, &$scos) {
		foreach ($items as $item) {
			$ref = $item->getIdentifierref();
			$href = '';
			if ($ref !== '' && isset($resursi[$ref]) && $resursi[$ref]->getHref() !== '') {
				$href = $resursi[$ref]->getHref();
				if (!preg_match('#^https?://#i', $href)) $href = $put . '/' . ltrim($href, '/');
			}
			$stavka = array ('naslov' => $item->getTitle(), 'razina' => $razina, 'sco' => NULL);
			if ($href !== '') {
				$sid = $item->getIdentifier();
				$stavka['sco'] = count($scos);
				$scos[] = array (
					'title' => $item->getTitle(),
					'identifier' => $sid,
					'href' => $href,
					'masteryscore' => $item->getMasteryScore(),
					'datafromlms' => $item->getDataFromLms(),
					'status' => isset($stanja[$sid]['cmi.core.lesson_status']) && $stanja[$sid]['cmi.core.lesson_status'] !== '' ? $stanja[$sid]['cmi.core.lesson_status'] : 'not attempted',
					'bodovi' => isset($stanja[$sid]['cmi.core.score.raw']) ? $stanja[$sid]['cmi.core.score.raw'] : '',
				);
			}
			$stavke[] = $stavka;
			if ($item->hasSubitems()) $this->stavke ($item->getSubitems(), $razina + 1, $resursi, $put, $stanja, $stavke, $scos);
		}
	}

	private function provjeri_grupe ($id_kolegija) {
		if($this->logiraniKorisnik['uloga'] == "Administrator") return TRUE;
		$grupe_kolegiji = $this->grupa_kolegij->daj_grupe_za_kolegij($id_kolegija);
		$grupe_korisnici = $this->grupa_korisnik->daj_grupe_za_korisnika ($this->logiraniKorisnik['id']);
		foreach ($grupe_kolegiji as $grupa_kolegij) {
			foreach ($grupe_korisnici as $grupa_korisnik) {
				if ($grupa_korisnik['id_grupe'] === $grupa_kolegij['id_grupe']) return TRUE;	
			}
		}
		return FALSE;
	}
	
	// Pokusaj (i njegove SCORM varijable) smije citati i mijenjati samo onaj ciji je.
	// Prije se provjeravalo samo postoji li, pa se po broju moglo dirati tudje bodove.
	private function moj_pokusaj ($id) {
		return $this->db->get_where('pokusaj', array ('id' => (int)$id, 'id_korisnika' => $this->logiraniKorisnik['id']), 1)->num_rows() > 0;
	}

	public function inicializiraj_sesiju ($id) {
		if ($this->moj_pokusaj ($id)) {
			// ?sco= (js/scorm-api.js od 12/2026) ili stari ?sco_id= koji je bio dvaput kodiran.
			$sco = $this->input->get ('sco');
			$sco_id = $sco !== NULL ? (string)$sco : urldecode((string)$this->input->get ('sco_id'));
			$standard_datamodel = $this->daj_model_podataka($id, $sco_id);
			header ("Content-Type: application/json;charset=utf-8");
			echo json_encode ($standard_datamodel);
		} else {
			header ("Content-Type: application/json;charset=utf-8");
			echo json_encode (array ("greska" => 1, "tekst" => "Pokusaj ne postoji!"));
		}
	}
	
	private function daj_model_podataka ($id, $sco_id) {
			// Prvo pokretanje dijela je "ab-initio"; nakon prekida (exit=suspend) zavrsi() upise "resume".
			$prvi_put = count($this->scormvarijable->daj ($sco_id, $id)) == 0;
			$standard_datamodel = array (
					array ('element' => 'cmi._version', 'value' => '3.4'),
					array ('element' => 'cmi.core._children', 'value' => 'student_id,student_name,lesson_location,credit,lesson_status,entry,score,total_time,lesson_mode,exit,session_time'),
					array ('element' => 'cmi.core.student_name', 'value' => $this->logiraniKorisnik['prezime'] . ", " . $this->logiraniKorisnik['ime']),
					array ('element' => 'cmi.core.student_id', 'value' => $this->logiraniKorisnik['id']),
					array ('element' => 'cmi.core.lesson_status', 'value' => 'not attempted'),
					array ('element' => 'cmi.core.lesson_location', 'value' => ''),
					array ('element' => 'cmi.core.credit', 'value' => 'credit'),
					array ('element' => 'cmi.core.lesson_mode', 'value' => 'normal'),
					array ('element' => 'cmi.core.entry', 'value' => $prvi_put ? 'ab-initio' : ''),
					array ('element' => 'cmi.core.score', 'value' => '0'),
					array ('element' => 'cmi.core.score._children', 'value' => 'raw,min,max'),
					array ('element' => 'cmi.core.score.raw', 'value' => '0'),
					array ('element' => 'cmi.core.score.min', 'value' => '0'),
					array ('element' => 'cmi.core.score.max', 'value' => '0'),
					array ('element' => 'cmi.core.total_time', 'value' => '00:00:0000'),
					array ('element' => 'cmi.core.session_time', 'value' => ''),
					array ('element' => 'cmi.core.exit', 'value' => ''),
					array ('element' => 'cmi.suspend_data', 'value' => ''),
			);
			
			$scormvarijable = $this->scormvarijable->daj ($sco_id, $id);
	
			if (count($scormvarijable) > 0) {
				
				foreach ($scormvarijable as $scormvarijabla) {
						$in_array = false;
						for ($i=0; $i<count($standard_datamodel);$i++) {
							if ($scormvarijabla['element'] == $standard_datamodel[$i]['element']) {
								$standard_datamodel[$i]['value'] = $scormvarijabla['vrijednost'];	
								$in_array = true;
								break;
							}
						}
						if (!$in_array) {
							$datamodel =  array ('element' => $scormvarijabla['element'], 'value' => $scormvarijabla['vrijednost']);
							array_push ($standard_datamodel, $datamodel);	
						}
				}
			}
			return $standard_datamodel;	
	}
	
	// Spremanje SCORM podataka. js/scorm-api.js salje POST (CSRF provjerava CodeIgniter); GET s ?t= ostaje
	// za stare otvorene stranice. U GET-u je adresa bila preduga za cmi.suspend_data, a dvostruki urldecode
	// je pretvarao "+" u razmak. POST sa zavrsi=1 ujedno zavrsava SCO (LMSFinish i zatvaranje stranice).
	public function spasi_sesiju ($id) {
		$post = $this->input->method() === 'post';
		if (!$post) provjeri_token_get();
		header ("Content-Type: application/json;charset=utf-8");
		if (!$this->moj_pokusaj ($id)) {
			echo json_encode (array ("greska" => 1, "tekst" => "Pokusaj ne postoji!"));
			return;
		}
		$ulaz = function ($kljuc) use ($post) { return $post ? $this->input->post($kljuc) : $this->input->get($kljuc); };
		$sco_id = (string)$ulaz('sco_id');
		$sco_title = (string)$ulaz('sco_title');
		if (!$post) { $sco_id = urldecode($sco_id); $sco_title = urldecode($sco_title); }
		$sco_title = mb_substr($sco_title, 0, 250, 'UTF-8');

		$data = $ulaz('data');
		foreach (is_array($data) ? $data : array () as $element => $value) {
			$element = (string)$element;
			$value = is_array($value) ? '' : (string)$value;
			if (!$post) { $element = urldecode($element); $value = urldecode($value); }
			if (!preg_match('/^cmi\.[a-z0-9_.]{1,71}$/i', $element)) continue;
			$id_varijable = $this->scormvarijable->postoji_element($id, $sco_id, $element);
			if ($id_varijable > 0) {
				$this->scormvarijable->azuriraj ($id_varijable, $id, $sco_id, $sco_title, $element, $value);
			} else {
				$this->scormvarijable->spasi ($id, $sco_id, $sco_title, $element, $value);
			}
		}

		$odgovor = array ("result" => "true");
		if ($post && $this->input->post('zavrsi')) {
			$odgovor['time'] = $this->zavrsi ($id, $sco_id, (string)$this->input->post('masteryscore'));
		}
		$status = $this->scormvarijable->daj_za_sco_element ($id, $sco_id, 'cmi.core.lesson_status');
		$odgovor['status'] = isset($status['vrijednost']) ? $status['vrijednost'] : '';
		echo json_encode ($odgovor);
	}

	public function zavrsi_sesiju ($id) {
		provjeri_token_get();
		$vrijeme = '';
		if ($this->moj_pokusaj ($id)) {
			$vrijeme = $this->zavrsi ($id, urldecode($this->input->get ('sco_id')), urldecode((string)$this->input->get ('masteryscore')));
		}
		header ("Content-Type: application/json;charset=ISO-8859-1");
		echo json_encode(array ("result" => "true", 'time' => $vrijeme));
	}

	// Kraj SCO-a: status prema masteryscore, entry za nastavak, ukupno vrijeme.
	private function zavrsi ($id, $sco_id, $mastery_score) {
		$mastery_score = trim($mastery_score);
		// Samo ako paket zadaje adlcp:masteryscore; inace ostaje status koji je javio SCO
		// (prije je prazan masteryscore postao 0, pa je svaka lekcija bila "passed").
		if ($mastery_score !== '' && is_numeric($mastery_score)) {
			$rezultat = $this->scormvarijable->daj_za_sco_element($id, $sco_id, 'cmi.core.score.raw');
			// Bez bodova ostaje status koji je javio SCO (prije je prazan rezultat bio 0, pa "failed").
			if (isset($rezultat['vrijednost']) && is_numeric($rezultat['vrijednost'])) {
				$status = (float)$rezultat['vrijednost'] >= (float)$mastery_score ? 'passed' : 'failed';
				$this->scormvarijable->azuriraj_element ($id, $sco_id, 'cmi.core.lesson_status', $status);
			}
		}

		$exit = $this->scormvarijable->daj_za_sco_element ($id, $sco_id, 'cmi.core.exit');
		$entry = (isset($exit['vrijednost']) && $exit['vrijednost'] == "suspend") ? 'resume' : '';
		$this->scormvarijable->azuriraj_element($id, $sco_id, 'cmi.core.entry', $entry);

		$ukupno_vrijeme = $this->scormvarijable->daj_za_sco_element ($id, $sco_id, 'cmi.core.total_time');
		$ukupno_sekundi = $this->u_sekunde(isset($ukupno_vrijeme['vrijednost']) ? $ukupno_vrijeme['vrijednost'] : '');
		$vrijeme_sesije = $this->scormvarijable->daj_za_sco_element ($id, $sco_id, 'cmi.core.session_time');
		$ukupno_sekundi += $this->u_sekunde(isset($vrijeme_sesije['vrijednost']) ? $vrijeme_sesije['vrijednost'] : '');

		$sati = intval ($ukupno_sekundi/3600);
		$ukupno_sekundi -= $sati*3600;
		$minuta = intval($ukupno_sekundi/60);
		$ukupno_sekundi -= $minuta * 60;

		$vrijeme = sprintf("%04d:%02d:%02d", $sati, $minuta, $ukupno_sekundi);
		$this->scormvarijable->azuriraj_element ($id, $sco_id, 'cmi.core.total_time', $vrijeme);
		$this->scormvarijable->azuriraj_element ($id, $sco_id,'cmi.core.session_time', '');
		return $vrijeme;
	}

	// SCORM 1.2 vrijeme (HHHH:MM:SS ili HH:MM:SS.SS) u sekunde; neispravno ili prazno je 0.
	private function u_sekunde ($vrijeme) {
		$dijelovi = explode(':', (string)$vrijeme);
		if (count($dijelovi) != 3) return 0;
		return (int)$dijelovi[0] * 3600 + (int)$dijelovi[1] * 60 + (int)floor((float)$dijelovi[2]);
	}
}

?>