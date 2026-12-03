<?php
// Poruke izmedju korisnika (tablica chat: od, za, poruka, vrijeme, vidjeno).
class Chat extends CI_Model {
	public function spasi ($za, $od, $poruka) {
		$this->db->insert('chat', array (
			'za' => (int)$za,
			'od' => (int)$od,
			'poruka' => $poruka,
			'vrijeme' => date('Y-m-d H:i:s'),
			'vidjeno' => 0
		));
		return $this->db->insert_id();
	}

	// Zadnjih $koliko poruka izmedju dvoje (ili samo novije od $nakon), od najstarije.
	public function razgovor ($a, $b, $nakon = 0, $koliko = 50) {
		$a = (int)$a; $b = (int)$b;
		$this->db->where("((od = $a AND za = $b) OR (od = $b AND za = $a))", NULL, FALSE);
		if ($nakon > 0) $this->db->where('id >', (int)$nakon);
		$this->db->order_by('id', 'DESC')->limit($koliko);
		return array_reverse($this->db->get('chat')->result_array());
	}

	// Vraca broj poruka koje su upravo oznacene (0 = nije bilo novih).
	public function oznaci_procitano ($za, $od) {
		$this->db->where('za', (int)$za)->where('od', (int)$od)->where('vidjeno', 0);
		$this->db->update('chat', array ('vidjeno' => 1));
		return $this->db->affected_rows();
	}

	// Zadnja poruka sa svakom osobom s kojom se korisnik dopisivao, od najnovije.
	public function razgovori ($id, $koliko = 20) {
		$id = (int)$id;
		$sql = "SELECT c.* FROM chat c
			JOIN (SELECT IF(od = $id, za, od) AS druga, MAX(id) AS zadnji
			      FROM chat WHERE od = $id OR za = $id GROUP BY druga) z ON c.id = z.zadnji
			ORDER BY c.id DESC LIMIT " . (int)$koliko;
		return $this->db->query($sql)->result_array();
	}

	// Neprocitane poruke za korisnika, po posiljatelju: array(id_posiljatelja => broj).
	public function neprocitano ($za) {
		$this->db->select('od, COUNT(*) AS broj', FALSE)->where('za', (int)$za)->where('vidjeno', 0)->group_by('od');
		$broj = array ();
		foreach ($this->db->get('chat')->result_array() as $red) $broj[(int)$red['od']] = (int)$red['broj'];
		return $broj;
	}
}
