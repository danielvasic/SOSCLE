<?php
// Ogranicenje neuspjelih prijava i "Zapamti me" tokeni.
class Prijava extends CI_Model {
	const PROZOR = 900;            // 15 minuta
	const NAJVISE_ZA_EMAIL = 5;    // promasaja za isti racun u prozoru
	const NAJVISE_ZA_IP = 30;      // promasaja s iste adrese u prozoru (vise racuna)
	const ZAPAMTI_DANA = 30;

	public function blokirano ($email, $ip) {
		$od = date('Y-m-d H:i:s', time() - self::PROZOR);
		$this->db->where('email', strtolower($email))->where('vrijeme >', $od);
		if ($this->db->count_all_results('prijava_neuspjesna') >= self::NAJVISE_ZA_EMAIL) return TRUE;
		$this->db->where('ip', $ip)->where('vrijeme >', $od);
		return $this->db->count_all_results('prijava_neuspjesna') >= self::NAJVISE_ZA_IP;
	}

	public function zabiljezi_neuspjeh ($email, $ip) {
		$this->db->insert('prijava_neuspjesna', array ('email' => strtolower(substr($email, 0, 100)), 'ip' => substr($ip, 0, 45), 'vrijeme' => date('Y-m-d H:i:s')));
		$this->db->where('vrijeme <', date('Y-m-d H:i:s', time() - 86400))->delete('prijava_neuspjesna');
	}

	public function ocisti ($email) {
		$this->db->where('email', strtolower($email))->delete('prijava_neuspjesna');
	}

	// Kolacic je "selektor:validator"; u bazi je samo sha256 validatora.
	public function zapamti ($id_korisnika) {
		$selektor = bin2hex(openssl_random_pseudo_bytes(12));
		$validator = bin2hex(openssl_random_pseudo_bytes(32));
		$this->db->insert('zapamti_me', array (
			'id_korisnika' => $id_korisnika,
			'selektor' => $selektor,
			'token_hash' => hash('sha256', $validator),
			'istjece' => date('Y-m-d H:i:s', time() + self::ZAPAMTI_DANA * 86400),
		));
		return $selektor . ':' . $validator;
	}

	public function provjeri_zapamceno ($kolacic) {
		if (!preg_match('/^([0-9a-f]{24}):([0-9a-f]{64})$/', (string)$kolacic, $m)) return NULL;
		$red = $this->db->get_where('zapamti_me', array ('selektor' => $m[1]), 1)->row_array();
		if (!$red || strtotime($red['istjece']) < time()) return NULL;
		return hash_equals($red['token_hash'], hash('sha256', $m[2])) ? (int)$red['id_korisnika'] : NULL;
	}

	public function zaboravi ($kolacic) {
		if (preg_match('/^([0-9a-f]{24}):/', (string)$kolacic, $m)) $this->db->where('selektor', $m[1])->delete('zapamti_me');
	}

	// Nova lozinka (reset, profil, administrator) ponistava sva zapamcena racunala.
	public function zaboravi_sve ($id_korisnika) {
		$this->db->where('id_korisnika', $id_korisnika)->delete('zapamti_me');
	}
}
