// Postovi teme (views/postovi.php, controllers/Postovi.php).
var STAVKI_PO_STRANICI = 10; // BROJ_STAVKI u config/constants.php

var post = function (STATUS, kolacic_prikazi_komentare) {
	var prikazi_komentare = kolacic_prikazi_komentare;
	var id;
	var status = STATUS;
	var that = this;

	this.postavi_id = function (id_posta) { id = id_posta; }
	this.daj_id = function () { return id; }
	this.daj_prikazi_komentare = function () { return prikazi_komentare; }
	this.postavi_prikazi_komentare = function (vrijednost) { prikazi_komentare = vrijednost; }

	this.ucitaj = function () {
		$.ajax({
			url: CI_ROOT + 'index.php/postovi/daj_postove/' + TEMA.daj_id(),
			data: {},
			dataType: 'json',
			async: false,
			type: 'GET',
			success: function (data) {
				for (var i in data) {
					$("#postovi").append(napravi_post(data[i]));
					if (prikazi_komentare == 'prikazi') that.daj_odgovore(data[i].id_posta);
				}
				if (!data.length) {
					$("#postovi").html($('<p class="tema-prazno"></p>').text('Još nitko nije odgovorio. Budite prvi!'));
				}
				if (data.length < STAVKI_PO_STRANICI) $("#btn-center").hide();
				$("#big_loader").hide();
				$("#fade").hide();
			}
		});
	}

	this.ucitaj_jos = function (id_stranice) {
		$.ajax({
			url: CI_ROOT + 'index.php/postovi/daj_postove/' + TEMA.daj_id() + '/' + id_stranice,
			data: {},
			dataType: 'json',
			async: false,
			type: 'GET',
			success: function (data) {
				for (var i in data) {
					$("#postovi").append(napravi_post(data[i]));
					if (prikazi_komentare == 'prikazi') that.daj_odgovore(data[i].id_posta);
				}
				if (data.length < STAVKI_PO_STRANICI) {
					$("#btn-center").html($('<p class="tema-kraj"></p>').text('To su svi postovi u ovoj temi.'));
				} else {
					var sljedeca = parseInt(id_stranice, 10) + 1;
					$("#btn-center").html($('<a href="javascript:void(0)" class="btn ucitaj_jos"></a>')
						.attr({ name: sljedeca, id: 'jos_' + sljedeca }).text('Učitaj starije postove'));
				}
			}
		});
	}

	this.spasi = function (ime, sadrzaj) {
		if (ime != "" && sadrzaj != "") {
			$.ajax({
				url: $("#forma_za_dodavanje").attr('action'),
				data: { 'imePosta': ime, 'sadrzajPosta': sadrzaj },
				dataType: 'json',
				async: false,
				type: 'POST',
				success: function (data) {
					if (data.greska == 0) {
						var post = napravi_post(data);
						$("#postovi .tema-prazno").remove();
						$("#postovi").prepend(post);
						$("#komentiraj_ui").modal('hide');
						$('textarea[name=sadrzajPosta]').val("");
					} else {
						$("#dodaj_post_greske").html("<b>Nastala je greška: </b>" + data.tekst).fadeIn();
					}
					$("#big_loader").hide();
					$("#fade").hide();
				}
			});
		} else {
			$("#dodaj_post_greske").html("<b>Nastala je greška: </b><p>Niste unijeli sve potrebne podatke.</p>").fadeIn();
			$("#big_loader").fadeOut();
			$("#fade").hide();
		}
	}

	this.uredi = function (id_posta, ime, sadrzaj) {
		if (ime != "" && sadrzaj != "") {
			$.ajax({
				url: CI_ROOT + 'index.php/postovi/uredi_post/' + id_posta,
				data: { 'imePosta': ime, 'sadrzajPosta': sadrzaj },
				dataType: 'json',
				type: 'POST',
				async: false,
				success: function (data) {
					if (data.greska == 0) {
						$('#post' + data.id_posta).empty().append(sadrzaj_posta(data));
						$("#uredi_post_ui").modal('hide');
					} else {
						$("#uredi_post_greske").html('<b>Dogodila se greška: </b><p>' + data.tekst + "</p>").show();
					}
				}
			});
		} else {
			alert("Niste unijeli sve podatke, molimo provjerite Vaš unos.");
		}
		$("#big_loader").hide();
	}

	this.daj_post = function (id_posta) {
		var post;
		$.ajax({
			url: CI_ROOT + 'index.php/postovi/uredi_post/' + id_posta,
			dataType: "json",
			async: false,
			type: "GET",
			data: {},
			success: function (data) { post = data; }
		});
		return post;
	}

	this.odgovori = function (ime, sadrzaj) {
		if (ime != "" && sadrzaj != "") {
			$.ajax({
				url: CI_ROOT + 'index.php/postovi/dodaj_odgovor/' + TEMA.daj_id(),
				data: { 'id_posta': id, 'ime': ime, 'sadrzaj': sadrzaj },
				dataType: 'json',
				async: false,
				type: 'POST',
				success: function (data) {
					$("#big_loader").hide();
					if (data.greska == 0) {
						$("#post_odgovori_" + id).prepend(napravi_post(data)).show();
						$("#dodaj_odgovor").modal('hide');
					} else {
						$("#odgovoriGreske").html(data.tekst).show();
					}
				}
			});
		} else {
			alert("Niste unijeli sve potrebne podatke, molimo provjerite vaš unos.");
			$("#big_loader").hide();
		}
	}

	this.daj_odgovore = function (id) {
		var id_posta = id;
		$.ajax({
			url: CI_ROOT + 'index.php/postovi/daj_odgovore/' + TEMA.daj_id(),
			data: { 'id_posta': id_posta },
			dataType: 'json',
			type: 'GET',
			success: function (data) {
				$("#post_odgovori_" + id_posta).html("");
				for (var i in data) {
					$("#post_odgovori_" + id_posta).prepend(napravi_post(data[i]));
					$(".diskusija[name=" + id_posta + "]").addClass('active');
					that.daj_odgovore(data[i].id_posta);
				}
				$("#post_odgovori_" + id_posta).fadeIn();
			}
		});
	}

	// Izgled posta: kartica s autorom, tekstom i radnjama; odgovori su ispod kartice, uvuceni.
	function svg (putanje) {
		return '<svg class="ik ik-mala" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + putanje + '</svg>';
	}
	var IKONE = {
		odgovori: svg('<path d="m9 17-5-5 5-5"/><path d="M20 18v-2a4 4 0 0 0-4-4H4"/>'),
		uredi: svg('<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>'),
		odgovori_broj: svg('<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22z"/>')
	};
	var ULOGE = { 'Ucitelj': 'Učitelj', 'Administrator': 'Administrator' };

	function gumb (klasa, id_posta, ikona, tekst, naslov) {
		return $('<button type="button" class="btn-tekst"></button>').addClass(klasa)
			.attr({ name: id_posta, title: naslov || tekst }).html(ikona).append($('<span></span>').text(tekst));
	}

	function broj_odgovora (n) {
		return n + (n % 10 == 1 && n % 100 != 11 ? ' odgovor' : ' odgovora');
	}

	// Sadrzaj kartice (#post<ID>): zaglavlje, tekst, radnje. Uredjivanje posta zamjenjuje samo ovo.
	function sadrzaj_posta (post) {
		var glava = $('<header class="objava-glava"></header>')
			.append($('<a class="objava-autor"></a>').attr('href', post.url_korisnika).text(post.ime_korisnika));
		if (ULOGE[post.uloga]) glava.append($('<span class="oznaka"></span>').text(ULOGE[post.uloga]));
		glava.append($('<span class="objava-datum"></span>').text(post.datum));

		var tekst = $('<div class="objava-tekst"></div>');
		var naslov = $.trim(post.ime_posta || ''), tema = $.trim($('#ime_teme').text());
		if (naslov && naslov != tema && naslov != 'Re: ' + tema) tekst.append($('<p class="objava-naslov"></p>').text(naslov));
		tekst.append(post.sadrzaj_posta); // HTML iz uredjivaca (posluzitelj ga cisti s xss_clean)

		var radnje = $('<footer class="objava-radnje"></footer>');
		if (status == 'otkljucan') {
			radnje.append(gumb('odgovori', post.id_posta, IKONE.odgovori, 'Odgovori'));
			if (post.id_korisnika == post.id_autora) radnje.append(gumb('uredi', post.id_posta, IKONE.uredi, 'Uredi'));
		}
		var n = parseInt(post.broj_odgovora, 10) || 0;
		if (n > 0) {
			var d = gumb('diskusija', post.id_posta, IKONE.odgovori_broj, broj_odgovora(n), 'Prikaži ili skrij odgovore');
			if (prikazi_komentare == 'prikazi') d.addClass('active');
			radnje.append(d);
		}
		return $([glava[0], tekst[0], radnje[0]]);
	}

	function napravi_post (post) {
		var red = $('<article class="objava"></article>').attr('id', 'post_wrapper' + post.id_posta);
		red.append($('<a class="objava-slika"></a>').attr('href', post.url_korisnika)
			.append($('<img class="avatar" alt="" />').attr('src', post.url_avatara)));
		var stupac = $('<div class="objava-stupac"></div>');
		stupac.append($('<div class="objava-kartica"></div>').attr('id', 'post' + post.id_posta).append(sadrzaj_posta(post)));
		stupac.append($('<div class="post-odgovori"></div>').attr('id', 'post_odgovori_' + post.id_posta));
		red.append(stupac);
		return red;
	}
}
