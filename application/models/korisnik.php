<?php

class korisnik extends CI_Model {
	private $id;
	public function provjeri_login ($email, $lozinka) {
		// Prijava lozinkom. Lozinke su bcrypt (password_hash); stari md5 zapisi
		// prihvacaju se jos jednom i odmah prevode u bcrypt.
		$query = $this->db->get_where('korisnik', array('email' => $email), 1);
		if ($query->num_rows() == 0) return -1;
		$red = $query->row_array();
		$hash = $red['lozinka'];
		if (strlen($hash) == 32 && ctype_xdigit($hash)) {
			if (!hash_equals(strtolower($hash), md5($lozinka))) return -1;
			$this->postavi_lozinku($red['id'], $lozinka);
		} elseif (!password_verify($lozinka, $hash)) {
			return -1;
		} elseif (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
			$this->postavi_lozinku($red['id'], $lozinka);
		}
		return $red['id'];
	}

	public function provjeri_sesiju ($id, $hash) {
		// Sesija nosi hash lozinke: promjena lozinke odjavljuje sve druge sesije.
		$query = $this->db->get_where('korisnik', array('id' => (int)$id), 1);
		if ($query->num_rows() == 0) return -1;
		$red = $query->row_array();
		return hash_equals($red['lozinka'], (string)$hash) ? (int)$red['id'] : -1;
	}

	public function postavi_lozinku ($id, $lozinka) {
		$this->db->where('id', $id);
		$this->db->update('korisnik', array('lozinka' => password_hash($lozinka, PASSWORD_DEFAULT)));

		$this->zaboravi_racunala($id);
	}

	public function daj_po_emailu ($email) {
		$query = $this->db->get_where('korisnik', array('email' => $email), 1);
		return $query->num_rows() ? $query->row_array() : NULL;
	}

	public function daj_logiranog_korisnika () {
		return $this->daj_korisnika($this->id);	
	}
	
	public function je_logiran () {
		$id = $this->session->userdata(PREFIX.'id');
		$lozinka = $this->session->userdata(PREFIX.'lozinka');
		if ($id && $lozinka) {
			$id = $this->provjeri_sesiju($this->encrypt->decode($id), $this->encrypt->decode($lozinka));
		} else {
			$id = $this->iz_zapamcenog();
		}
		if ($id < 0) return FALSE;
		$this->id = $id;
		$this->azuriraj_zadnju_aktivnost($id);
		return TRUE;
	}

	// "Zapamti me": slucajni token iz kolacica (vidi models/prijava.php); vrijedi li, otvara novu sesiju.
	private function iz_zapamcenog () {
		$kolacic = $this->input->cookie(PREFIX.'zapamti');
		if (!$kolacic) return -1;
		$CI =& get_instance();
		$CI->load->model('prijava');
		$id = $CI->prijava->provjeri_zapamceno($kolacic);
		if (!$id) return -1;
		$korisnik = $this->daj_korisnika($id);
		if (!$korisnik) return -1;
		$this->session->set_userdata(array (
			PREFIX.'id' => $this->encrypt->encode($korisnik['id']),
			PREFIX.'lozinka' => $this->encrypt->encode($korisnik['lozinka'])
		));
		return (int)$korisnik['id'];
	}

	private function zaboravi_racunala ($id_korisnika) {
		$CI =& get_instance();
		$CI->load->model('prijava');
		$CI->prijava->zaboravi_sve($id_korisnika);
	}
	
	public function dodaj_korisnika ($ime, $prezime, $email, $lozinka, $uloga, $grad, $avatar = "", $opis = "") {
		$avatar = $this->provjeri_avatar($avatar, $uloga);
		$puno_ime = $ime . " " . $prezime;
		$spasi_korisnika = array (
			'ime' => $ime,
			'prezime' => $prezime,
			'puno_ime' => $puno_ime,
			'email' => $email,
			'lozinka' => password_hash($lozinka, PASSWORD_DEFAULT),
			'uloga' => $uloga,
			'grad' => $grad,
			'avatar' => $avatar,
			'opis' => $opis
		);
		$this->db->insert ('korisnik', $spasi_korisnika);
		return $this->db->insert_id();
	}
	
	public function postoji_mail ($email) {
		$this->db->where('email', $email);
		if ($this->db->count_all_results('korisnik') > 0) return TRUE;
		return FALSE;
	}
	
	public function azuriraj_status ($id_korisnika, $status) {
		if ($status != "online" && $status != "offline" && $status != "zauzet") { $status = 'offline'; }
		if($this->postoji_korisnik($id_korisnika)) {
			$this->db->where ('id', $id_korisnika);
			$this->db->update ('korisnik', array ('status' => $status));
			return $status;
		}
	}
	
	public function azuriraj_zadnju_aktivnost ($id_korisnika) {
		if($this->postoji_korisnik($id_korisnika)) {
			$this->db->where ('id', $id_korisnika);
			$this->db->update ('korisnik', array ('zadnja_aktivnost' => date("Y-m-d H:i:s")));
		}
	}
	
	public function daj_korisnike ($pocetak, $limit, $order = "ASC") {
		$this->db->order_by('id', $order);
		$query = $this->db->get ('korisnik', $limit, $pocetak);
		return $query->result_array ();
	}
	
	public function daj_ucenike ($order = "ASC") {
		$this->db->where ('uloga', 'Ucenik');
		$this->db->order_by('id', $order);
		$query = $this->db->get ('korisnik');
		return $query->result_array ();
	}
	
	public function broj_korisnika () {
		$this->db->from('korisnik');
		$query = $this->db->get();
		return $query->num_rows();
	}
	
	public function brisi ($id) {
		$korisnik = $this->daj_korisnika($id);
		$this->pobrisi_avatar ($korisnik['avatar']);
		$this->db->delete('korisnik', array('id' => $id)); 	
	}
	
	public function postoji_korisnik ($id) {
		$this->db->from('korisnik');
		$this->db->where('id', $id);
		$query = $this->db->get();
		return $query->num_rows() > 0 ? TRUE : FALSE;	
	}
	
	public function pretrazi ($vrijednost, $limit = 0, $offset = BROJ_STAVKI, $order = "DESC") {
			$this->db->like('ime', $vrijednost, 'both');
			$this->db->or_like('prezime', $vrijednost, 'both'); 
			$this->db->or_like('puno_ime', $vrijednost, 'both'); 	
			if (!($limit == 0 && $offset == 0)) $this->db->limit ($offset, $limit);
			$this->db->order_by ('id', $order);
			$upit = $this->db->get('korisnik');
			return $upit->result_array ();
	}
	public function daj_korisnika ($id) {
		$this->db->where ('id', $id);
		$query = $this->db->get ('korisnik');
		return $query->row_array();
	}
	
	public function uredi_korisnika ($id, $ime, $prezime, $email, $lozinka, $uloga, $grad, $avatar = "", $opis = ""){
		$avatar = $this->provjeri_avatar($avatar, $uloga);
		$puno_ime = $ime . " " . $prezime;
		$spasi_korisnika = array (
			'ime' => $ime,
			'prezime' => $prezime,
			'puno_ime' => $puno_ime,
			'email' => $email,
			'uloga' => $uloga,
			'grad' => $grad,
			'avatar' => $avatar,
			'opis' => $opis
		);
		
		if ($lozinka != "") {
			$spasi_korisnika['lozinka'] = password_hash($lozinka, PASSWORD_DEFAULT);
			$this->zaboravi_racunala($id);
		}
		
		$this->db->where('id', $id);
		$this->db->update('korisnik', $spasi_korisnika);
		return $this->db->affected_rows();
	}
	
	public function pobrisi_avatar ($avatar) {
		$avatari = array ('administratorblank.png', 'studentblank.png', 'teacherblank.png');
		if (!in_array ($avatar, $avatari)) {
			unlink ('./avatari/48x48/'.$avatar);
			unlink ('./avatari/128x128/'.$avatar);
		}
	}
	
	private function provjeri_avatar ($avatar, $uloga) {
		$avatari = array ('administratorblank.png', 'studentblank.png', 'teacherblank.png');
		if ($avatar === "" || in_array ($avatar, $avatari)) {
			switch ($uloga) {
				case 'Ucenik':
					$avatar = "studentblank.png";
					break;
				case 'Ucitelj':
					$avatar = "teacherblank.png";
					break;	
				case 'Administrator':
					$avatar = "administratorblank.png";
					break;
			}	
		}
		return $avatar;
	}
	
	public function __construct () {
		parent::__construct();
		$this->load->library('session');
		$this->load->library("encrypt");
	}	
}
?>