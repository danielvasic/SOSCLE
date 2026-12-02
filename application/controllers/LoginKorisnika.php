<?php
class LoginKorisnika extends CI_Controller {
	const ZAPAMTI_SEKUNDI = 2592000; // "Zapamti me": 30 dana

	public function __construct () {
		parent::__construct();
		$this->load->library('form_validation');
		$this->load->model('korisnik');
		$this->load->library('session');
		$this->load->helper('url');

		$this->config->load('instalacija');
		if ($this->config->item('instalirano') == "FALSE") {
			redirect ('instalacija/index');
		}
	}

	public function index () {
		$podaci = array (
			'error' => FALSE,
			'potvrda' => FALSE
		);
		if ($this->korisnik->je_logiran()) {
			redirect ('profil/index');
		}
		if (count ($_POST)) {
			if ($this->provjeriPolja () === TRUE) {
				$email = $this->input->post ('email');
				$lozinka = $this->input->post ('lozinka');
				$ip = ip_klijenta();
				$this->load->model('prijava');
				if ($this->prijava->blokirano($email, $ip)) {
					$podaci['blokirano'] = TRUE;
				} else {
					$id = $this->korisnik->provjeri_login($email, $lozinka);
					if ($id > 0) {
						$this->prijava->ocisti($email);
						// Ponovno citanje: prijava je mozda upravo prevela md5 u bcrypt.
						$korisnik = $this->korisnik->daj_korisnika ($id);
						$this->korisnik->azuriraj_status ($korisnik['id'], 'online');
						$this->korisnik->azuriraj_zadnju_aktivnost ($korisnik['id']);
						$this->session->sess_regenerate(TRUE);
						$this->session->set_userdata(array (
							PREFIX.'id' => (int)$korisnik['id'],
							PREFIX.'lozinka' => $korisnik['lozinka']
						));
						if ($this->input->post('zapamti_me') == "TRUE") {
							// Slucajni token u bazi (models/prijava.php), ne podaci za prijavu u kolacicu.
							$this->postavi_kolacic(PREFIX.'zapamti', $this->prijava->zapamti($korisnik['id']), time() + self::ZAPAMTI_SEKUNDI);
						}
						redirect ('profil/index');
					} else {
						$this->prijava->zabiljezi_neuspjeh($email, $ip);
						$podaci['loginError'] = TRUE;
					}
				}
			} else {
				$podaci['error'] = TRUE;
			}
		}
		$this->load->view ('loginKorisnika', $podaci);
	}

	public function odlogiraj () {
		if ($this->korisnik->je_logiran()) {
			$korisnik = $this->korisnik->daj_logiranog_korisnika();
			$this->korisnik->azuriraj_status ($korisnik['id'], 'offline');
		}
		$this->session->unset_userdata(array (PREFIX."id", PREFIX."email", PREFIX."lozinka"));
		$this->session->sess_regenerate(TRUE);
		$zapamceno = $this->input->cookie(PREFIX.'zapamti');
		if ($zapamceno) {
			$this->load->model('prijava');
			$this->prijava->zaboravi($zapamceno);
		}
		// soscle_id i soscle_lozinka su stari "Zapamti me" kolacici (do 2.12.2026.).
		foreach (array (PREFIX."zapamti", PREFIX."id", PREFIX."email", PREFIX."lozinka") as $ime) {
			$this->postavi_kolacic($ime, "", time() - 3600);
		}
		redirect ('loginKorisnika/index');
	}

	// Zahtjev za novom lozinkom (AJAX s prijave). Odgovor je uvijek isti, da se po njemu
	// ne moze pogoditi postoji li racun; lozinka se ne mijenja dok vlasnik ne otvori poveznicu.
	public function vratiLozinku () {
		$email = trim((string)$this->input->post('email'));
		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
			echo json_encode (array ("greska" => 1, "tekst" => "Upišite ispravnu email adresu."));
			return;
		}
		$korisnik = $this->korisnik->daj_po_emailu($email);
		if ($korisnik) {
			$this->load->model('reset_lozinke');
			$token = $this->reset_lozinke->stvori($korisnik['id']);
			if ($token !== NULL && !$this->posalji_poveznicu($korisnik, $token)) {
				log_message('error', 'Reset lozinke: mail za korisnika ' . $korisnik['id'] . ' nije poslan.');
			}
		}
		echo json_encode (array ("greska" => 0));
	}

	// Stranica s poveznice iz maila: nova lozinka dvaput.
	public function novaLozinka ($token = '') {
		$this->load->model('reset_lozinke');
		$zahtjev = $this->reset_lozinke->provjeri($token);
		$podaci = array ('token' => $token, 'vazeca' => $zahtjev !== NULL);
		if ($zahtjev !== NULL && count($_POST)) {
			$this->form_validation->set_message ('required', 'Polje %s je obavezno.');
			$this->form_validation->set_message ('min_length', '%s mora imati barem 8 znakova.');
			$this->form_validation->set_message ('matches', 'Lozinke se ne podudaraju.');
			$this->form_validation->set_rules ('lozinka', 'Nova lozinka', 'required|min_length[8]');
			$this->form_validation->set_rules ('ponovi', 'Ponovljena lozinka', 'required|matches[lozinka]');
			if ($this->form_validation->run() === TRUE) {
				$this->korisnik->postavi_lozinku($zahtjev['id_korisnika'], $this->input->post('lozinka'));
				$this->reset_lozinke->iskoristi($zahtjev['id_korisnika']);
				$this->session->unset_userdata(array (PREFIX."id", PREFIX."lozinka"));
				$podaci['gotovo'] = TRUE;
			} else {
				$podaci['greske'] = validation_errors();
			}
		}
		$this->load->view ('novaLozinka', $podaci);
	}

	private function posalji_poveznicu ($korisnik, $token) {
		$poveznica = site_url('loginKorisnika/novaLozinka/' . $token);
		$naslov = "SOSCLE: postavljanje nove lozinke";
		$poruka = "<p>Pozdrav " . htmlspecialchars($korisnik['ime'], ENT_QUOTES, 'UTF-8') . ",</p>"
			. "<p>netko je zatražio novu lozinku za vaš račun na sustavu SOSCLE. Novu lozinku postavite ovdje:</p>"
			. "<p><a href=\"" . $poveznica . "\">" . $poveznica . "</a></p>"
			. "<p>Poveznica vrijedi sat vremena i može se iskoristiti samo jednom. "
			. "Ako niste vi tražili novu lozinku, zanemarite ovu poruku: stara lozinka i dalje vrijedi.</p>";

		// Razvoj: SOSCLE_MAIL_LOG=1 sprema poruku u application/logs umjesto slanja.
		if (getenv('SOSCLE_MAIL_LOG')) {
			$datoteka = APPPATH . 'logs/mail-' . date('Ymd-His') . '-' . $korisnik['id'] . '.html';
			return file_put_contents($datoteka, "<!-- za: " . $korisnik['email'] . " | " . $naslov . " -->\n" . $poruka) !== FALSE;
		}

		$this->load->library('email', array (
			// SMTP iz instalacija.php (u Dockeru iz deploy/.env); bez njega PHP mail(), koji u kontejneru ne radi.
			'protocol' => $this->config->item('smtp_host') ? 'smtp' : 'mail',
			'smtp_host' => $this->config->item('smtp_host'),
			'smtp_user' => $this->config->item('smtp_user'),
			'smtp_pass' => $this->config->item('smtp_pass'),
			'smtp_port' => $this->config->item('smtp_port'),
			'smtp_timeout' => 10,
			'newline' => "\r\n",
			'crlf' => "\r\n",
			'mailtype' => 'html',
			'charset' => 'utf-8'
		));
		$this->email->to($korisnik['email']);
		$this->email->from($this->config->item('smtp_user'), 'SOSCLE');
		$this->email->subject($naslov);
		$this->email->message($poruka);
		return $this->email->send();
	}

	private function postavi_kolacic ($ime, $vrijednost, $istjece) {
		setcookie($ime, $vrijednost, array (
			'expires' => $istjece,
			'path' => $this->config->item('cookie_path'),
			'domain' => $this->config->item('cookie_domain'),
			'secure' => (bool)$this->config->item('cookie_secure'),
			'httponly' => TRUE,
			'samesite' => 'Lax'
		));
	}

	public function provjeriPolja (){
		$this->form_validation->set_message ('required', 'Polje %s je obavezno');
		$this->form_validation->set_rules ("email", "Email", "trim|xss_clean|required|valid_email");
		$this->form_validation->set_rules ("lozinka", "Lozinka", "required");
		return $this->form_validation->run();
	}

}
?>
