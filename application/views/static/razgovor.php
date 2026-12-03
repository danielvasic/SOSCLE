<?php
// Plutajuci razgovor (dolje desno), na svim stranicama; logika u js/razgovor.js.
$status = isset($logiraniKorisnik['status']) && $logiraniKorisnik['status'] ? $logiraniKorisnik['status'] : 'online';
?>
<div class="razgovor" id="razgovor" data-ja="<?php echo (int)$logiraniKorisnik['id']; ?>" data-status="<?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>">
	<section class="razgovor-panel" id="razgovorPanel" aria-label="Poruke" hidden>
		<div class="razgovor-pogled" id="razgovorPopisPogled">
			<header class="razgovor-zaglavlje">
				<div class="razgovor-naslov">Poruke</div>
				<span class="razgovor-uzivo-oznaka" title="Poruke stižu odmah (veza uživo)">uživo</span>
				<button type="button" class="gumb-ikona" data-razgovor-zatvori aria-label="Zatvori poruke"><?php echo ikona('zatvori'); ?></button>
			</header>
			<div class="razgovor-trazi">
				<?php echo ikona('trazi'); ?>
				<input type="search" id="razgovorTrazi" class="bez-uredivaca" placeholder="Pronađi osobu…" autocomplete="off" aria-label="Pronađi osobu" />
			</div>
			<div class="razgovor-popis" id="razgovorPopis"></div>
			<footer class="razgovor-status" role="group" aria-label="Moj status">
				<button type="button" data-status="online"><span class="tocka tocka-online"></span>Na mreži</button>
				<button type="button" data-status="zauzet"><span class="tocka tocka-zauzet"></span>Zauzet</button>
				<button type="button" data-status="offline"><span class="tocka tocka-offline"></span>Nevidljiv</button>
			</footer>
		</div>
		<div class="razgovor-pogled" id="razgovorNitPogled" hidden>
			<header class="razgovor-zaglavlje">
				<button type="button" class="gumb-ikona" data-razgovor-natrag aria-label="Natrag na poruke"><?php echo ikona('natrag'); ?></button>
				<span class="razgovor-slika"><img class="avatar" id="razgovorOsobaSlika" src="" alt="" /><span class="tocka" id="razgovorOsobaTocka"></span></span>
				<div class="razgovor-osoba-tekst">
					<a class="razgovor-osoba-ime" id="razgovorOsobaIme" href="#"></a>
					<span class="razgovor-osoba-status" id="razgovorOsobaStatus"></span>
				</div>
				<button type="button" class="gumb-ikona" data-razgovor-zatvori aria-label="Zatvori poruke"><?php echo ikona('zatvori'); ?></button>
			</header>
			<div class="razgovor-poruke" id="razgovorPoruke" aria-live="polite"></div>
			<form class="razgovor-unos" id="razgovorUnos" autocomplete="off">
				<textarea id="razgovorTekst" class="bez-uredivaca" rows="1" maxlength="2000" placeholder="Napišite poruku…" aria-label="Poruka"></textarea>
				<button type="submit" class="gumb-ikona gumb-posalji" aria-label="Pošalji"><?php echo ikona('posalji'); ?></button>
			</form>
		</div>
	</section>
	<button type="button" class="razgovor-gumb" id="razgovorGumb" aria-expanded="false" aria-controls="razgovorPanel">
		<?php echo ikona('razgovor'); ?><span>Poruke</span>
		<span class="razgovor-broj" id="razgovorOnline" title="Na mreži">0</span>
		<span class="razgovor-novo" id="razgovorNovo" hidden></span>
	</button>
</div>
