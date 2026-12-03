<?php 
$podaci = array ('naslov' => "Upravljanje nastavnim sadržajem", 'logiraniKorisnik' => $logiraniKorisnik, 'aktivan' => 'sadrzaj');
$this->load->view('static/header', $podaci);
?>
<div class="container-fluid">
	<?php $this->load->view('static/stranica_zaglavlje', array ('naslov' => 'Nastavni sadržaj', 'opis' => 'SCORM paketi (lekcije) po kolegijima.', 'natrag' => NULL, 'akcija' => array ('upravljanjeSadrzajem/dodaj', 'Novi paket'))); ?>
    <div class="blok blok-tablica" id="sadrzaj">
    <?php if (count($sadrzaji) > 0 ) { ?>
		<table class="table table-condensed table-striped table-bordered">
        <thead>
        	<th width="5%">#</th>
            <th width="60%" style="text-align:justify">Naziv i opis paketa</th>
            <th width="10%">Autor</th>
            <th width="10%">Kolegij</th>
            <th width="15%">Kontrole</th>
        </thead>
        <tbody>
        <?php foreach ($sadrzaji as $sadrzaj) { ?>
        	<tr>
            	<td><span class="ikona-st ikona-lekcija" rel="tooltip" title="Lekcija broj <?php echo $sadrzaj['id'] ?>"></span></td>
                <td style="text-align:justify">
                    	<b><a href="#<?php echo $sadrzaj['id'] ?>"><?php echo $sadrzaj['ime'] ?></a></b>
                        <p><?php echo $sadrzaj['opis'] ?></p>
                </td>
                <td><?php echo daj_korisnika($sadrzaj['id_korisnika']); ?></td>
                <td><a href="<?php echo site_url("kolegiji/index/".$sadrzaj['id_kolegija']); ?>"><?php echo daj_ime_kolegija( $sadrzaj['id_kolegija']) ?></a></td>
                <td class="radnje-stupac">
                <?php echo radnje_retka (array (
					array ('ikona' => 'olovka', 'naslov' => 'Uredi', 'href' => site_url('upravljanjeSadrzajem/uredi/' . $sadrzaj['id'])),
					array ('ikona' => 'kanta', 'naslov' => 'Obriši', 'href' => site_url('upravljanjeSadrzajem/brisi/' . $sadrzaj['id']), 'klasa' => 'brisi radnja-opasno'),
				)); ?>
                </td>
            </tr>
        <?php } ?>
        </tbody>
        </table>        
        
        <div class="pagination pull-left">
            <?php  echo generiraj_paginaciju("upravljanjeSadrzajem/index", $broj_sadrzaja); ?>
        </div>
        <?php } else { ?>
        <?php echo prazno_stanje ('slojevi', 'Još nema nastavnih sadržaja', 'Dodajte SCORM paket i povežite ga s kolegijem.', array ('upravljanjeSadrzajem/dodaj', 'Novi paket')); ?>
        <?php } ?>


    </div>
    
</div>

<?php
$this->load->view('static/footer');
?>