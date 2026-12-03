<?php 
$podaci = array ('naslov' => "Upravljanje grupama", 'logiraniKorisnik' => $logiraniKorisnik, 'aktivan' => 'grupe');
$this->load->view('static/header', $podaci);
?>
<div class="container-fluid">
	<?php $this->load->view('static/stranica_zaglavlje', array ('naslov' => 'Grupe', 'opis' => 'Grupe povezuju korisnike s kolegijima i forumima.', 'natrag' => NULL, 'akcija' => array ('upravljanjeGrupama/dodaj', 'Nova grupa'))); ?>
    <div class="blok blok-tablica" id="sadrzaj">
    <?php if(count($grupe) > 0) { ?>
		<table class="table table-bordered table-striped">
        <thead>
        	<tr>
            	<th width="5%">#</th>
                <th width="10%">Ime grupe</th>
                <th width="45%">Opis grupe</th>
                <th width="10%">Broj sudionika</th>
                <th width="10%">Datum stvaranja</th>
                <th width="20%">Kontrole</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($grupe as $grupa) { ?>
        	<tr id="grupa<?php echo $grupa['id']; ?>">
            	<td><?php echo $grupa['id']; ?></td>
                <td><?php echo $grupa['ime']; ?></td>
                <td style="text-align:justify;"><p><?php echo $grupa['opis']; ?></p></td>
                <td id="broj_korisnika_<?php echo $grupa['id']; ?>"><?php echo $grupa['broj_korisnika']; ?></td>
                <td><?php echo hr_datum($grupa['vrijeme']) ?></td>
                <td class="radnje-stupac">
                <?php echo radnje_retka (array (
					array ('ikona' => 'olovka', 'naslov' => 'Uredi', 'href' => site_url('upravljanjeGrupama/uredi/' . $grupa['id'])),
					array ('ikona' => 'korisnik', 'naslov' => 'Korisnici u grupi', 'izbornik' => array (
						array ('ikona' => 'plus', 'tekst' => 'Dodaj korisnike', 'klasa' => 'dodaj_korisnike', 'name' => $grupa['id']),
						array ('ikona' => 'minus', 'tekst' => 'Makni korisnike', 'klasa' => 'brisi_korisnike', 'name' => $grupa['id']))),
					array ('ikona' => 'kanta', 'naslov' => 'Obriši', 'href' => site_url('upravljanjeGrupama/pobrisi/' . $grupa['id']), 'klasa' => 'brisi radnja-opasno'),
				)); ?>
                </td>
            </tr>
            <?php } ?>
        </tbody>
        </table>
		<?php echo generiraj_paginaciju ($path, $brojac); ?>
        <?php } else { ?>
        <?php echo prazno_stanje ('grupa', 'Još nema grupa', 'Grupe povezuju korisnike s kolegijima i forumima.', array ('upravljanjeGrupama/dodaj', 'Nova grupa')); ?> 
        <?php } ?>


		
    </div>
    
</div>
<script type="text/javascript" src="<?php echo base_url('js/odabir.js') . '?v=' . SOSCLE_VERZIJA; ?>"></script>
<script type="text/javascript">
$("body").prepend($("<div></div>").attr('id', "big_loader"));

// Upis korisnika u grupu i micanje iz nje (js/odabir.js)
function korisniciGrupe (id_grupe, upis) {
	var ime = $.trim($('#grupa' + id_grupe + ' td').eq(1).text()) || 'grupa';
	$("#big_loader").fadeIn();
	$.getJSON('<?php echo site_url('upravljanjeGrupama') ?>/' + (upis ? 'daj_korisnike_za_dodati' : 'daj_korisnike_za_brisati'), { id: id_grupe }, function (data) {
		$("#big_loader").fadeOut();
		SoscleOdabir.otvori({
			naslov: upis ? 'Upiši korisnike u grupu' : 'Makni korisnike iz grupe',
			opis: ime,
			gumb: upis ? 'Upiši' : 'Makni',
			opasno: !upis,
			prazno: upis ? 'Svi korisnici već su u ovoj grupi.' : 'U ovoj grupi još nema korisnika.',
			stavke: $.map(data, function (k) { return { id: k.id, ime: k.puno_ime, pod: k.uloga, slika: k.slika }; }),
			posalji: function (idovi, gotovo, greska) {
				$.post('<?php echo site_url('upravljanjeGrupama') ?>/' + (upis ? 'dodaj_korisnike' : 'brisi_korisnike'), { korisnici: idovi.join(','), grupa: id_grupe }, function (d) {
					if (d.uspjeh == 1) { $('#broj_korisnika_' + id_grupe).text(d.broj_korisnika); gotovo(); } else greska(d.greska);
				}, 'json').error(function () { greska(); });
			}
		});
	});
}
$(".dodaj_korisnike").click(function () { korisniciGrupe($(this).attr('name'), true); });
$(".brisi_korisnike").click(function () { korisniciGrupe($(this).attr('name'), false); });
</script>

<?php
$this->load->view('static/footer');
?>