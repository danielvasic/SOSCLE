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

	public function oznaci_procitano ($za, $od) {
		$this->db->where('za', (int)$za)->where('od', (int)$od)->where('vidjeno', 0);
		$this->db->update('chat', array ('vidjeno' => 1));
	}

	// Neprocitane poruke za korisnika, po posiljatelju: array(id_posiljatelja => broj).
	public function neprocitano ($za) {
		$this->db->select('od, COUNT(*) AS broj', FALSE)->where('za', (int)$za)->where('vidjeno', 0)->group_by('od');
		$broj = array ();
		foreach ($this->db->get('chat')->result_array() as $red) $broj[(int)$red['od']] = (int)$red['broj'];
		return $broj;
	}
}
