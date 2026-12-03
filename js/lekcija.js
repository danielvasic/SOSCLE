// Lekcija (views/rte.php): otvaranje dijelova, stanje u sadrzaju i traci, cijeli zaslon.
// SCO trazi objekt API u roditeljskom prozoru (window.API), pa je API globalan i mijenja se po dijelu.
var API = null;

(function ($) {
	var L = window.LEKCIJA, D = L.dijelovi;
	var okvir = document.getElementById('frameWindow');
	var trenutni = -1, korak = 0, porukaTimer = null, naslovStranice = document.title;
	var NAZIVI = {
		'completed': ['Završeno', 'oznaka-uspjeh'], 'passed': ['Položeno', 'oznaka-uspjeh'],
		'failed': ['Nije položeno', 'oznaka-greska'], 'incomplete': ['U tijeku', 'oznaka-upozorenje'],
		'browsed': ['Pregledano', 'oznaka-info'], 'not attempted': ['Nije započeto', '']
	};
	if (!okvir || !D.length) return;

	function grupa (status) {
		if (status === 'completed' || status === 'passed') return 'gotovo';
		if (status === 'failed') return 'palo';
		if (status === 'incomplete' || status === 'browsed') return 'u-tijeku';
		return '';
	}

	// 1 bod, 2-4 boda, 5+ bodova (11-14 bodova); decimalni broj uvijek "bodova".
	function bodovi (b) {
		b = Math.round(b * 10) / 10;
		var n = Math.abs(b), d = n % 10, s = n % 100, rijec = 'bodova';
		if (n % 1 === 0 && d === 1 && s !== 11) rijec = 'bod';
		else if (n % 1 === 0 && d >= 2 && d <= 4 && (s < 12 || s > 14)) rijec = 'boda';
		return String(b).replace('.', ',') + ' ' + rijec;
	}

	function napredak () {
		var gotovo = 0;
		for (var i = 0; i < D.length; i++) if (grupa(D[i].status) === 'gotovo') gotovo++;
		$('#napredakTekst').text(gotovo + ' / ' + D.length);
		$('#napredakTraka').css('width', Math.round(gotovo / D.length * 100) + '%');
	}

	// Bodovi tek kad ih SCO stvarno postavi (zadana vrijednost u modelu je 0).
	function prikaziStanje (i) {
		var d = D[i], n = NAZIVI[d.status] || [d.status, ''];
		$('#dioStatus').text(n[0]).attr('class', 'oznaka ' + n[1]).prop('hidden', !d.status || d.status === 'not attempted');
		var b = parseFloat(d.bodovi), ima = d.bodovi !== '' && !isNaN(b) && (b !== 0 || d.status === 'passed' || d.status === 'failed');
		$('#dioBodovi').text(ima ? bodovi(b) : '').prop('hidden', !ima);
		$('.lekcija-dio[data-dio="' + i + '"]').attr('data-stanje', grupa(d.status));
		napredak();
	}

	function poruka (tekst) {
		clearTimeout(porukaTimer);
		$('#lekcijaPoruka').text(tekst).prop('hidden', false);
		porukaTimer = setTimeout(function () { $('#lekcijaPoruka').prop('hidden', true); }, 8000);
	}

	function oznaci (i) {
		$('.lekcija-dio').removeClass('aktivan').removeAttr('aria-current');
		$('.lekcija-dio[data-dio="' + i + '"]').addClass('aktivan').attr('aria-current', 'step');
		$('#dioRedni').text('Dio ' + (i + 1) + ' od ' + D.length);
		$('#dioNaslov').text(D[i].title);
		$('#prevSco').prop('disabled', i <= 0);
		$('#nextSco').prop('disabled', i >= D.length - 1);
		if (D.length > 1) document.title = D[i].title + ' · ' + naslovStranice;
		prikaziStanje(i);
	}

	// Prvo prazna stranica: stari dio se iskrca (i sam javi LMSFinish) dok mu je API jos na mjestu,
	// a tek onda novi API i novi dio. Bez toga bi stari dio pri zatvaranju pisao u novi.
	function otvori (i) {
		if (i < 0 || i >= D.length || i === trenutni) return;
		var stari = API, moj = ++korak;
		trenutni = i;
		oznaci(i);
		var ucitaj = function () {
			if (moj !== korak) return;
			if (stari) stari.zatvori();
			API = new SCORM_API_1_2(L.pokusaj, D[i], function (s) {
				if (s.greska) { poruka(s.greska); return; }
				if (moj !== korak) return;
				D[i].status = s.status;
				D[i].bodovi = s.bodovi;
				prikaziStanje(i);
			});
			window.API = API;
			okvir.onload = null;
			okvir.src = D[i].href;
		};
		if (!stari) { ucitaj(); return; }
		okvir.onload = ucitaj;
		okvir.src = 'about:blank';
	}

	$(document).on('click', '.lekcija-dio', function () {
		otvori(+$(this).attr('data-dio'));
		$('#lekcijaSadrzaj').removeClass('otvoren');
		$('#lekcijaSadrzajGumb').attr('aria-expanded', 'false');
	});
	$('#prevSco').on('click', function () { otvori(trenutni - 1); });
	$('#nextSco').on('click', function () { otvori(trenutni + 1); });
	$('#lekcijaSadrzajGumb').on('click', function () {
		var otvoren = $('#lekcijaSadrzaj').toggleClass('otvoren').hasClass('otvoren');
		$(this).attr('aria-expanded', otvoren ? 'true' : 'false');
	});

	// Cijeli zaslon: pozornica s trakom (navigacija ostaje dostupna). Gdje preglednik to ne da
	// (iPhone za elemente, ugradjeni preglednici), pozornica se rasiri preko cijelog prozora.
	var poz = document.getElementById('pozornica');
	var zahtjev = poz.requestFullscreen || poz.webkitRequestFullscreen;
	var izlaz = document.exitFullscreen || document.webkitExitFullscreen;
	var element = function () { return document.fullscreenElement || document.webkitFullscreenElement; };
	var gumb = function (pun) {
		$('#punZaslon').toggleClass('aktivan', pun).attr({ title: pun ? 'Izađi iz cijelog zaslona' : 'Cijeli zaslon', 'aria-label': pun ? 'Izađi iz cijelog zaslona' : 'Cijeli zaslon' });
	};
	var prozor = function (pun) {
		$(poz).toggleClass('pozornica-puna', pun);
		$('body').toggleClass('lekcija-puna', pun);
		gumb(pun);
	};
	$('#punZaslon').prop('hidden', false).on('click', function () {
		if (element()) { izlaz.call(document); return; }
		if ($(poz).hasClass('pozornica-puna')) { prozor(false); return; }
		if (!zahtjev || !(document.fullscreenEnabled || document.webkitFullscreenEnabled)) { prozor(true); return; }
		try {
			var p = zahtjev.call(poz);
			if (p && p.then) p.then(null, function () { prozor(true); });
			// Neki preglednici zahtjev ni ne odbiju ni ne ispune.
			setTimeout(function () { if (!element()) prozor(true); }, 1500);
		} catch (e) { prozor(true); }
	});
	$(document).on('fullscreenerror webkitfullscreenerror', function () { prozor(true); });
	$(document).on('fullscreenchange webkitfullscreenchange', function () {
		if (element()) { $(poz).removeClass('pozornica-puna'); $('body').removeClass('lekcija-puna'); }
		gumb(!!element());
	});
	$(document).on('keydown', function (e) { if (e.which === 27 && $(poz).hasClass('pozornica-puna')) prozor(false); });

	// Klik u okviru ne dolazi do stranice, pa otvoreni izbornik "Vise" ne bi nestao.
	$(window).on('blur', function () { $('.dropdown.open').removeClass('open'); });

	// Odlazak sa stranice: zavrsi otvoreni dio (sendBeacon, jer sinkroni zahtjev tada nije dopusten).
	$(window).on('beforeunload', function () { SOSCLE_ODLAZAK = true; });
	window.addEventListener('pagehide', function () { SOSCLE_ODLAZAK = true; if (API) API.zatvori(); });
	// Povratak iz predmemorije preglednika: dio je vec zavrsen, pa ga treba ponovno pokrenuti.
	window.addEventListener('pageshow', function (e) { if (e.persisted) window.location.reload(); });

	otvori(L.pocetni >= 0 && L.pocetni < D.length ? L.pocetni : 0);
})(jQuery);
