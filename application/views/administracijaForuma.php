<?php 
$podaci = array ('naslov' => "Upravljanje forumima", 'logiraniKorisnik' => $logiraniKorisnik, 'aktivan' => 'forumi');
$this->load->view('static/header', $podaci);
?>
<div class="container-fluid">
	<?php $this->load->view('static/stranica_zaglavlje', array ('naslov' => 'Forumi', 'opis' => 'Forumi i grupe koje ih vide.', 'natrag' => NULL, 'akcija' => array ('upravljanjeForumima/dodaj', 'Novi forum'))); ?>
    <div class="blok blok-tablica" id="sadrzaj">
    <?php if (count($forumi) > 0) { ?>
		<table class="table table-condensed table-bordered table-striped">
        <thead>
        	<th width="5%"></th>
            <th width="55%">Naziv i opis foruma</th>
            <th width="10%">Autor</th>
            <th width="5%">Broj tema</th>
            <th width="5%">Broj postova</th>
            <th width="10%">Zadnja tema</th>
            <th width="10%">Kontrole</th>
        </thead>
        <tbody>
         <?php foreach ($forumi as $forum) { ?>
        	<tr id="forum<?php echo $forum['id_foruma'] ?>">
            	<td>
                <?php if ($forum['status'] == 'otkljucan') { ?>
                <span id="status_slika_<?php echo $forum['id_foruma'] ?>" class="ikona-st ikona-forum" title="Otvoren forum"></span>
                <?php } else if ($forum['status'] == 'zakljucan') { ?>
                <span id="status_slika_<?php echo $forum['id_foruma'] ?>" class="ikona-st ikona-zakljucano" title="Zaključan forum"></span>
                <?php } ?>
                </td>
                <td style="text-align:justify">
                    	<b><a href="<?php echo site_url('teme/index/'.$forum['id_foruma']); ?>"><?php echo $forum['ime_foruma'] ?></a></b>
                        <p><?php echo $forum['opis_foruma'] ?></p>
                </td>
                <td><a href="<?php echo site_url ('profil/pogledaj/'. $forum['id_korisnika'] ) ?>"><?php echo $forum['ime_korisnika'] .  " " . $forum['prezime'] ?></a></td>
                <td><span class="label label-danger"><?php echo broj_tema($forum['id_foruma']); ?></span></td>
                <td><span class="label label-danger"><?php echo broj_postova_forum($forum['id_foruma']); ?></span></td>
                <td><?php echo zadnja_tema($forum['id_foruma']) ?></td>
                <td class="radnje-stupac">
                <?php echo radnje_retka (array (
					array ('ikona' => 'olovka', 'naslov' => 'Uredi', 'href' => site_url('upravljanjeForumima/uredi/' . $forum['id_foruma'])),
					array ('ikona' => 'zakljucano', 'naslov' => $forum['status'] == 'zakljucan' ? 'Otključaj' : 'Zaključaj', 'href' => 'javascript:void(0)',
						'klasa' => 'toggle_zakljucaj' . ($forum['status'] == 'zakljucan' ? ' aktivna' : ''), 'name' => $forum['id_foruma']),
					array ('ikona' => 'kanta', 'naslov' => 'Obriši', 'href' => site_url('upravljanjeForumima/brisi/' . $forum['id_foruma']), 'klasa' => 'brisi radnja-opasno'),
				)); ?>
                </td>
            </tr>
          <?php } ?>
        </tbody>
        </table>
            
		<?php echo generiraj_paginaciju('upravljanjeForumima/index', $broj_foruma); ?>
        <?php } else { ?>
        <?php echo prazno_stanje ('forum', 'Još nema foruma', 'Forum vide samo grupe kojima ga dodijelite.', array ('upravljanjeForumima/dodaj', 'Novi forum')); ?> 
        <?php } ?>
    </div>
    
</div>

<script type="text/javascript">
$('body').append ($('<div></div>').attr('id', 'big_loader'));
$('.toggle_zakljucaj').click (function () {
	var gumb = $(this), id_foruma = gumb.attr('name');
	$("#big_loader").fadeIn();
	$.getJSON('<?php echo site_url ('upravljanjeForumima/toggle_zakljucaj'); ?>', {'id' : id_foruma}, function (data) {
		if (data.greska == 0) {
			$('#status_slika_'+id_foruma).attr ('class', 'ikona-st ' + (decodeURIComponent(data.url_slike).indexOf('Lock') >= 0 ? 'ikona-zakljucano' : 'ikona-forum'));
			gumb.attr({ title: data.status, 'aria-label': data.status }).toggleClass('aktivna', data.status == 'Otključaj');
		} else {
			alert (data.tekst);	
		}	
		$("#big_loader").fadeOut();
	});
});
</script>

<?php 
	$this->load->view ('static/footer');
?>
