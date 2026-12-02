-- password_hash (bcrypt) treba vise od 32 znaka; stari md5 zapisi ostaju i prevode se pri prvoj prijavi.
ALTER TABLE `korisnik` MODIFY `lozinka` varchar(255) COLLATE utf8_unicode_ci NOT NULL;
-- Jednokratne poveznice za novu lozinku: cuva se samo sha256 tokena, nikad sam token.
CREATE TABLE IF NOT EXISTS `reset_lozinke` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_korisnika` int(11) NOT NULL,
  `token_hash` char(64) COLLATE utf8_unicode_ci NOT NULL,
  `stvoreno` datetime NOT NULL,
  `istjece` datetime NOT NULL,
  `iskoristeno` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token_hash` (`token_hash`),
  KEY `id_korisnika` (`id_korisnika`),
  CONSTRAINT `reset_lozinke_ibfk_1` FOREIGN KEY (`id_korisnika`) REFERENCES `korisnik` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;
