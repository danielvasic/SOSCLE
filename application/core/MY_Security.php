<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Hrvatska poruka kad CSRF oznaka nedostaje ili je istekla (vidi js/csrf.js).
class MY_Security extends CI_Security {
	public function csrf_show_error()
	{
		show_error('Zahtjev nije potvrđen: sigurnosna oznaka nedostaje ili je istekla. Vratite se, osvježite stranicu i pokušajte ponovno.', 403, 'Zahtjev nije potvrđen');
	}
}
