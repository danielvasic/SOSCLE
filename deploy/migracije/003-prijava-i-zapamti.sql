-- Neuspjele prijave (ogranicenje pokusaja) i "Zapamti me" kao slucajni token umjesto hasha lozinke u kolacicu.
CREATE TABLE IF NOT EXISTS `prijava_neuspjesna` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(100) COLLATE utf8_unicode_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8_unicode_ci NOT NULL,
  `vrijeme` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `email` (`email`,`vrijeme`),
  KEY `ip` (`ip`,`vrijeme`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;
CREATE TABLE IF NOT EXISTS `zapamti_me` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_korisnika` int(11) NOT NULL,
  `selektor` char(24) COLLATE utf8_unicode_ci NOT NULL,
  `token_hash` char(64) COLLATE utf8_unicode_ci NOT NULL,
  `istjece` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `selektor` (`selektor`),
  KEY `id_korisnika` (`id_korisnika`),
  CONSTRAINT `zapamti_me_ibfk_1` FOREIGN KEY (`id_korisnika`) REFERENCES `korisnik` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;
