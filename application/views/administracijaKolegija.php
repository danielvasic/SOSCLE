<?php 
$podaci = array ('naslov' => "Upravljanje kolegijima", 'logiraniKorisnik' => $logiraniKorisnik, 'aktivan' => 'kolegiji');
$this->load->view('static/header', $podaci);
?>
<div class="container-fluid">
	<?php $this->load->view('static/stranica_zaglavlje', array ('naslov' => 'Kolegiji', 'opis' => 'Grupe kolegiju dodajete u izborniku uz svaki kolegij.', 'natrag' => NULL, 'akcija' => array ('upravljanjeKolegijima/dodaj', 'Novi kolegij'))); ?>
    <div class="blok blok-tablica" id="sadrzaj">
        <?php if (count ($kolegiji) > 0) { ?> 
		<table class="table table-bordered table-striped">
        <thead>
        	<tr>
            	<th width="5%">#</th>
                <th width="10%">Ime</th>
                <th width="30%">Opis</th>
                <th width="5%">Broj lekcija</th>
                <th width="10%">Datum</th>
                <th width="10%">Autor</th>
                <th width="5%">Broj grupa</th>
                <th width="25%">Kontrole</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($kolegiji as $kolegij) : ?>
        	<tr id="kolegij<?php echo $kolegij['id']; ?>">
            	<td><?php echo $kolegij['id']; ?></td>
                <td><a href="<?php echo site_url('kolegiji/index/'.$kolegij['id']); ?>" target="_blank"><?php echo $kolegij['ime']; ?></a></td>
                <td class="opis-stupac">	
					<?php echo $kolegij['opis']; ?>
                </td>
                <td><?php echo broj_sadrzaja($kolegij['id']); ?></td>
                <td><?php echo hr_datum($kolegij['datum']); ?></td>
                <td><?php echo daj_korisnika ($kolegij['id_korisnika']); ?></td>
                <td id="kolegij_br_grupa_<?php echo $kolegij['id']; ?>"><?php echo broj_grupa($kolegij['id']); ?></td>
                <td class="radnje-stupac">
                <?php echo radnje_retka (array (
					array ('ikona' => 'olovka', 'naslov' => 'Uredi', 'href' => site_url('upravljanjeKolegijima/uredi/' . $kolegij['id'])),
					array ('ikona' => 'grupa', 'naslov' => 'Grupe na kolegiju', 'izbornik' => array (
						array ('ikona' => 'plus', 'tekst' => 'Dodaj grupe', 'klasa' => 'dodaj_grupe', 'name' => $kolegij['id']),
						array ('ikona' => 'minus', 'tekst' => 'Makni grupe', 'klasa' => 'brisi_grupe', 'name' => $kolegij['id']))),
					array ('ikona' => 'kanta', 'naslov' => 'Obriši', 'href' => site_url('upravljanjeKolegijima/brisi/' . $kolegij['id']), 'klasa' => 'brisi radnja-opasno'),
				)); ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        </table>

        <?php echo generiraj_paginaciju ('upravljanjeKolegijima/index', $broj_stavki); ?>
        <?php } else { ?>
        <?php echo prazno_stanje ('knjiga', 'Još nema kolegija', 'Kolegij okuplja nastavne sadržaje; grupe mu dodajete nakon što ga napravite.', array ('upravljanjeKolegijima/dodaj', 'Novi kolegij')); ?> 
        <?php } ?>
    </div>
</div>

<script type="text/javascript" src="<?php echo base_url('js/odabir.js') . '?v=' . SOSCLE_VERZIJA; ?>"></script>
<script type="text/javascript">
$("body").prepend($("<div></div>").attr('id', 'big_loader'));

// Grupe koje vide kolegij: dodavanje i micanje (js/odabir.js)
function grupeKolegija (id_kolegija, dodaj) {
	var ime = $.trim($('#kolegij' + id_kolegija + ' td').eq(1).text()) || 'kolegij';
	$("#big_loader").show();
	$.getJSON('<?php echo site_url('upravljanjeKolegijima') ?>/' + (dodaj ? 'daj_za_dodati/' : 'daj_za_brisati/') + id_kolegija, {}, function (data) {
		$("#big_loader").hide();
		SoscleOdabir.otvori({
			naslov: dodaj ? 'Dodaj grupe na kolegij' : 'Makni grupe s kolegija',
			opis: ime,
			gumb: dodaj ? 'Dodaj' : 'Makni',
			opasno: !dodaj,
			prazno: dodaj ? 'Sve grupe već vide ovaj kolegij.' : 'Ovaj kolegij još ne vidi nijedna grupa.',
			stavke: $.map(data, function (g) { return { id: g.id, ime: g.ime, pod: $('<div>').html(g.opis || '').text() }; }),
			posalji: function (idovi, gotovo, greska) {
				$.post('<?php echo site_url('upravljanjeKolegijima') ?>/' + (dodaj ? 'dodaj_grupe/' : 'brisi_grupe/') + id_kolegija, { grupe: idovi.join(',') }, function (d) {
					$('#kolegij_br_grupa_' + id_kolegija).text(d.broj_grupa); gotovo();
				}, 'json').error(function () { greska(); });
			}
		});
	});
}
$(".dodaj_grupe").click(function () { grupeKolegija($(this).attr('name'), true); });
$(".brisi_grupe").click(function () { grupeKolegija($(this).attr('name'), false); });
</script>
<?php
$this->load->view('static/footer');
?>