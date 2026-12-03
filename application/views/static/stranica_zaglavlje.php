<?php
// Zaglavlje stranice: povratna veza, naslov, opis i glavna radnja.
// Ulaz: $naslov, opcionalno $opis, $natrag = array(url, tekst), $akcija = array(url, tekst), $akcije_html (sirovi HTML).
$e = function ($t) { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); };
?>
<header class="stranica-zaglavlje">
	<div class="stranica-naslov">
		<?php if (!empty($natrag)) { ?><a class="natrag-veza" href="<?php echo site_url($natrag[0]); ?>"><?php echo ikona('natrag', 'ik-mala'); ?> <?php echo $e($natrag[1]); ?></a><?php } ?>
		<h1><?php echo isset($naslov_html) ? $naslov_html : $e($naslov); ?></h1>
		<?php if (!empty($opis)) { ?><p><?php echo $e($opis); ?></p><?php } ?>
	</div>
	<?php if (!empty($akcija) || !empty($akcije_html)) { ?>
	<div class="stranica-akcije">
		<?php if (!empty($akcije_html)) echo $akcije_html; ?>
		<?php if (!empty($akcija)) { ?><a class="btn btn-primary" href="<?php echo site_url($akcija[0]); ?>"><?php echo ikona('plus', 'ik-mala'); ?> <?php echo $e($akcija[1]); ?></a><?php } ?>
	</div>
	<?php } ?>
</header>
