<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// SCORM API salje podatke kao data[cmi.core.lesson_status]=...; CI3 ne dopusta tocku u
// kljucevima, pa bi se svi kljucevi slili u jedan prazan i nista se ne bi spremilo.
// Jedina razlika od CI_Input::_clean_input_keys je tocka u dopustenim znakovima.
class MY_Input extends CI_Input {
	protected function _clean_input_keys($str, $fatal = TRUE)
	{
		if ( ! preg_match('/^[a-z0-9:_\/|.-]+$/i', $str))
		{
			if ($fatal === TRUE)
			{
				return FALSE;
			}
			set_status_header(503);
			echo 'Disallowed Key Characters.';
			exit(7); // EXIT_USER_INPUT
		}

		if (UTF8_ENABLED === TRUE)
		{
			return $this->uni->clean_string($str);
		}

		return $str;
	}
}
