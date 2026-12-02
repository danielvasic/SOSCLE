<?php
// Jednokratne poveznice za novu lozinku. U bazi je samo sha256 tokena; sam token ide samo mailom.
class Reset_lozinke extends CI_Model {
	const TRAJANJE = 3600;        // poveznica vrijedi sat vremena
	const NAJVISE_NA_SAT = 3;     // vise zahtjeva za isti racun u sat vremena se tiho odbija

	public function stvori ($id_korisnika) {
		$this->db->where('id_korisnika', $id_korisnika);
		$this->db->where('stvoreno >', date('Y-m-d H:i:s', time() - 3600));
		if ($this->db->count_all_results('reset_lozinke') >= self::NAJVISE_NA_SAT) return NULL;

		$token = bin2hex(openssl_random_pseudo_bytes(32));
		$this->db->insert('reset_lozinke', array(
			'id_korisnika' => $id_korisnika,
			'token_hash' => hash('sha256', $token),
			'stvoreno' => date('Y-m-d H:i:s'),
			'istjece' => date('Y-m-d H:i:s', time() + self::TRAJANJE),
		));
		return $token;
	}

	// Vraca zapis za vazecu, neiskoristenu poveznicu, inace NULL.
	public function provjeri ($token) {
		if (!preg_match('/^[0-9a-f]{64}$/', (string)$token)) return NULL;
		$query = $this->db->get_where('reset_lozinke', array('token_hash' => hash('sha256', $token)), 1);
		if ($query->num_rows() == 0) return NULL;
		$red = $query->row_array();
		if ($red['iskoristeno'] !== NULL || strtotime($red['istjece']) < time()) return NULL;
		return $red;
	}

	// Ponistava sve otvorene poveznice korisnika, ne samo iskoristenu.
	public function iskoristi ($id_korisnika) {
		$this->db->where('id_korisnika', $id_korisnika);
		$this->db->where('iskoristeno IS NULL', NULL, FALSE);
		$this->db->update('reset_lozinke', array('iskoristeno' => date('Y-m-d H:i:s')));
	}
}
