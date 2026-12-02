<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// 404 na hrvatskom (stil je u views/errors/html/error_404.php).
class MY_Exceptions extends CI_Exceptions {
	public function show_404($page = '', $log_error = TRUE)
	{
		$heading = 'Stranica ne postoji';
		$message = 'Stranica koju tražite ne postoji ili je premještena.';
		if ($log_error)
		{
			log_message('error', '404: '.$page);
		}
		echo $this->show_error($heading, $message, 'error_404', 404);
		exit(4); // EXIT_UNKNOWN_FILE
	}
}
