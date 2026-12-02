-- grupa_korisnik.id_korisnika i grupa_kolegij.id_kolegija pokazivali su sami na sebe
-- (REFERENCES grupa_korisnik(id) / grupa_kolegij(id)), pa upis korisnika ili kolegija u grupu nije prolazio.
ALTER TABLE `grupa_korisnik` DROP FOREIGN KEY IF EXISTS `grupa_korisnik_ibfk_2`;
ALTER TABLE `grupa_korisnik` ADD CONSTRAINT `grupa_korisnik_ibfk_2` FOREIGN KEY (`id_korisnika`) REFERENCES `korisnik` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `grupa_kolegij` DROP FOREIGN KEY IF EXISTS `grupa_kolegij_ibfk_2`;
ALTER TABLE `grupa_kolegij` ADD CONSTRAINT `grupa_kolegij_ibfk_2` FOREIGN KEY (`id_kolegija`) REFERENCES `kolegij` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
