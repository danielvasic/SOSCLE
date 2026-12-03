<?php
$this->load->view('static/header', array ('naslov' => "Statistike: " . $korisnik['ime'] . " " . $korisnik['prezime'], 'logiraniKorisnik' => $logiraniKorisnik));
?>
<div class="container-fluid">
  <?php $this->load->view('static/profil_zaglavlje', array ('korisnik' => $korisnik, 'logiraniKorisnik' => $logiraniKorisnik, 'kartica' => 'statistike')); ?>
  <section class="blok" id="sadrzaj">
    <header class="blok-zaglavlje">
      <h2>Lekcije</h2>
      <div class="blok-akcije">
        <span class="oznaka oznaka-info">Postova: <?php echo (int)$broj_postova; ?></span>
        <a href="#" id="open_stats" name="<?php echo $korisnik['id'] ?>" class="btn btn-small"><?php echo ikona('grafikon', 'ik-mala'); ?> Postovi kroz vrijeme</a>
      </div>
    </header>
          <div id="statistike_ui" class="modal hide fade">
            <div class="modal-header">
              <button type="button" class="close" data-dismiss="modal">&times;</button>
              <h3>Broj postova</h3>
            </div>
            <div class="modal-body" id="statistike" style="width:500px; height:300px;"></div>
          </div>
        <?php if (count ($statistike) > 0) { ?>
        <div class="control-group">
          <table class="table table-bordered table-striped table-condensed">
            <thead>
              <tr>
                <th>#</th>
                <th>Ime lekcije</th>
                <th>Kolegij</th>
                <th>Broj pokušaja</th>
                <th>Vrijeme</th>
                <th>Status</th>
                <th>Prosjek ostvarenih bodova</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($statistike as $statistika) { ?>
              <tr>
                <td><?php echo $statistika['id']; ?></td>
                <td><a href="<?php echo site_url('rte/index/'.$statistika['lekcija']['id']); ?>"> <?php echo $statistika['lekcija']['ime']; ?></a></td>
                <td><a href="<?php echo site_url('kolegiji/index/'.$statistika['kolegij']['id']); ?>"> <?php echo $statistika['kolegij']['ime']; ?></a></td>
                <td><a href="#" class="otvori_pokusaje btn btn-small" data-id="<?php echo $korisnik['id']; ?>" name="<?php echo $statistika['lekcija']['id']; ?>"> <?php echo $statistika['broj_pokusaja'] ?></a></td>
                <td><span class="badge badge-info"><?php echo isset($statistika['vrijeme']['vrijednost']) ? $statistika['vrijeme']['vrijednost'] : ''; ?></span></td>
                <td><?php $st = status_lekcije(isset($statistika['status']['vrijednost']) ? $statistika['status']['vrijednost'] : ''); ?><span class="oznaka oznaka-<?php echo $st[1]; ?>"><?php echo $st[0] !== '' ? $st[0] : '—'; ?></span></td>
                <td><span class="badge badge-warning"><?php echo $statistika['rezultat']; ?></span></td>
              </tr>
              <?php } ?>
            </tbody>
          </table>
          <div id="pokusaji_ui" class="modal hide fade">
            <div class="modal-header">
              <button type="button" class="close" data-dismiss="modal">&times;</button>
              <h3>Prikaz pokusaja za lekciju <a id="lekcija" href="#"></a></h3>
            </div>
            <ul class="nav nav-tabs" id="navigacija">
              <li class="active" style="margin-left:10px;"><a href="#" id="scorm_vars" class="otvori_pokusaje"<i class="icon icon-user"></i>&nbsp;SCORM podaci</a></li>
              <li><a href="#" class="graph"><i class="icon icon-tasks"></i>&nbsp;Graf</a></li>
            </ul>
            <div class="modal-body" id="pokusaji"> </div>
          </div>
        </div>
        <?php } else { ?>
        <div class="alert alert-info">
          <p>Još nema podataka o lekcijama za ovog korisnika.</p>
        </div>
        <?php } ?>
  </section>
</div>

<script src="<?php echo base_url('stil/js/highcharts.js'); ?>"></script> 
<script src="<?php echo base_url('stil/js/modules/exporting.js'); ?>"></script> 
<script type="text/javascript">
$("body").prepend($("<div></div>").attr('id', 'big_loader'))
$(function () {
    var chart;
    $("#open_stats").click(function() {
		var id = $(this).attr('name');
		$("#big_loader").show();
    	$.getJSON(CI_ROOT+'index.php/profil/postovi_statistike/'+id, {}, function (data) {
			chart = new Highcharts.Chart({
				chart: {
					renderTo: 'statistike',
					type: 'line',
					marginRight: 130,
					marginBottom: 25
				},
				title: {
					text: 'Broj postova korisnika',
					x: -20 //center
				},
				subtitle: {
					text: 'Od pocetka vremena',
					x: -20
				},
				xAxis: {
					categories: data.podaci.categories
				},
				yAxis: {
					title: {
						text: 'Broj postova'
					},
					plotLines: [{
						value: 0,
						width: 1,
						color: '#808080'
					}]
				},
				tooltip: {
					formatter: function() {
							return '<b>'+ this.series.name +'</b><br/>'+
							this.x +': '+ this.y +' postova';
					}
				},
				legend: {
					layout: 'vertical',
					align: 'right',
					verticalAlign: 'top',
					x: -10,
					y: 100,
					borderWidth: 0
				},
				series: [data.podaci]
			});
			chart.setSize($("#statistike").width(), $("#statistike").height());
			$("#statistike_ui").modal('show');
			$("#big_loader").hide();
			
		});
    }); 
});

$(".graph").click(function(e) {
	var id = $(this).attr('name');
	var id_korisnika = $(this).attr('data-id');
	
	$("#big_loader").show();
	
	$("#navigacija li").removeClass('active');
	$(this).parent('li').addClass('active');
	$.getJSON(CI_ROOT+'index.php/profil/graf_pokusaja/', {'id_sadrzaja' : id, 'id_korisnika' : id_korisnika}, function (data) { 
		chart = new Highcharts.Chart({
				chart: {
					renderTo: 'pokusaji',
					type: 'line',
					marginRight: 130,
					marginBottom: 25
				},
				title: {
					text: 'Postignuti rezultati po pokusijima',
					x: -20 //center
				},
				subtitle: {
					text: data.korisnik,
					x: -20
				},
				xAxis: {
					categories: data.categories
				},
				yAxis: {
					title: {
						text: 'Broj bodova'
					},
					plotLines: [{
						value: 0,
						width: 1,
						color: '#808080'
					}]
				},
				tooltip: {
					formatter: function() {
							return '<b>'+ this.series.name +'</b><br/>'+
							this.x +': '+ this.y +' bodova';
					}
				},
				legend: {
					layout: 'vertical',
					align: 'right',
					verticalAlign: 'top',
					x: -10,
					y: 100,
					borderWidth: 0
				},
				series: [data.podaci]
			});
			$("#big_loader").hide();
	
	});
});

$(".otvori_pokusaje").click(function (e) {
	var id = $(this).attr('name');
	var id_korisnika = $(this).attr('data-id');
	$("#navigacija li").removeClass('active');
	$("#scorm_vars").attr('name', id).attr('data-id', id_korisnika).bind('click', function (e) {$(this).parent('li').addClass('active');}).parent('li').addClass('active');
	$(".graph").attr('name', id).attr('data-id', id_korisnika);
	$("#big_loader").show();
	$.getJSON(CI_ROOT+'index.php/profil/statistike_pokusaja/', {'id_sadrzaja' : id, 'id_korisnika' : id_korisnika}, function (data) {
		$("#pokusaji").html("");
		for (i in data) {	
			if (i == 0) $("#lekcija").attr('href', CI_ROOT+'index.php/rte/index/'+data[i].sadrzaj_id).html(data[i].sadrzaj_ime);
			$("#pokusaji").append(napravi_tablicu_pokusaja (data[i]));
			$("#pokusaji").append($("<br />"));
		}
		
		$("#big_loader").hide();
		$("#pokusaji_ui").modal('show');
	});
});

function napravi_tablicu_pokusaja (pokusaj) {
	var table = $("<table></table>").addClass('table').addClass('table-striped').addClass('table-bordered')
	var _tr1 = $("<tr></tr>");
	var _tr2 = $("<tr></tr>");
	
	var _th1 = $("<th></th>").attr("colspan", "2").html($("<h3></h3>").html("Pokusaj br. " + pokusaj.id));
	_tr1.html(_th1);
	table.html(_tr1);
	
	var _th2 = $("<th></th>").attr("colspan", "2").html($("<h4></h4>").html("SCORM varijable"));
	_tr2.html(_th2);
	table.append(_tr2);
	var varijable = pokusaj.vrijednosti;
	
	for (i in varijable) {
		if (i == 0) {
			var _tr3 = $("<tr></tr>");
			var _td1 = $("<td></td>").attr('colspan', '2').html(varijable[i].sco_title);
			_tr3.html(_td1);
			table.append(_tr3);
		}
		var _tr4 = $("<tr></tr>");
		
		var _td2 = $("<td></td>").html(varijable[i].element);
		var _td3 = $("<td></td>").html(varijable[i].vrijednost);
		_tr4.append (_td2);
		_tr4.append (_td3);
		table.append(_tr4);	
	}
    return table;
}
</script> 
<?php 
$this->load->view ("static/footer");
?>
