// SCORM 1.2 Run-Time okruzenje (API koji SCO trazi u roditeljskom prozoru).
//
// Jedan objekt po dijelu lekcije (SCO-u): js/lekcija.js ga stvara prije svakog ucitavanja dijela.
// Prije je postojao jedan API za cijelu lekciju, pa drugi dio nije mogao LMSInitialize i pisao je
// u prvi; elementi kojih nije bilo u pocetnom modelu (cmi.suspend_data, interakcije) nisu se spremali.
//
// Spremanje: POST na rte/spasi_sesiju (CSRF oznaku dodaje js/csrf.js). SCORM 1.2 ocekuje odgovor
// odmah, pa je zahtjev sinkron; pri zatvaranju stranice preglednik sinkroni zahtjev ne dopusta, pa
// tada ide navigator.sendBeacon. javi({status, bodovi} ili {greska}) dojavljuje promjene sucelju.
var SOSCLE_ODLAZAK = false;

function SCORM_API_1_2 (id_pokusaja, sco, javi) {
	var DA = "true", NE = "false";
	var greska = "0";
	var podaci = {};
	var pokrenut = false, zavrsen = false, pocetak = 0;
	var adresa = CI_ROOT + 'index.php/rte/';
	var SAMO_CITANJE = {
		'cmi._version': 1, 'cmi.core._children': 1, 'cmi.core.student_id': 1, 'cmi.core.student_name': 1,
		'cmi.core.credit': 1, 'cmi.core.entry': 1, 'cmi.core.total_time': 1, 'cmi.core.lesson_mode': 1,
		'cmi.core.score._children': 1, 'cmi.launch_data': 1, 'cmi.student_data.mastery_score': 1
	};
	var SAMO_PISANJE = { 'cmi.core.exit': 1, 'cmi.core.session_time': 1 };
	var STATUSI = { 'passed': 1, 'completed': 1, 'failed': 1, 'incomplete': 1, 'browsed': 1 };
	var IZLAZI = { '': 1, 'time-out': 1, 'suspend': 1, 'logout': 1 };
	var OPISI = {
		'0': 'No error', '101': 'General exception', '201': 'Invalid argument error',
		'202': 'Element cannot have children', '203': 'Element not an array - cannot have count',
		'301': 'Not initialized', '401': 'Not implemented error', '402': 'Invalid set value, element is a keyword',
		'403': 'Element is read only', '404': 'Element is write only', '405': 'Incorrect data type'
	};
	javi = javi || function () {};

	var kljucna = function (ime) { return /(^|\.)_(children|count|version)$/.test(ime); };
	var prazan = function (a) { return a === '' || a === undefined || a === null; };

	// _count nizova racuna se iz postojecih elemenata (cmi.interactions.N.*, cmi.objectives.N.*).
	var brojaci = function () {
		$.each(['interactions', 'objectives'], function (_, niz) {
			var n = 0, uzorak = new RegExp('^cmi\\.' + niz + '\\.(\\d+)\\.');
			for (var k in podaci) {
				var m = uzorak.exec(k);
				if (m) n = Math.max(n, +m[1] + 1);
			}
			podaci['cmi.' + niz + '._count'] = String(n);
		});
	};

	var obavijesti = function () {
		javi({ status: podaci['cmi.core.lesson_status'] || 'not attempted', bodovi: podaci['cmi.core.score.raw'] || '' });
	};

	var trajanje = function () {
		var s = Math.max(0, Math.round((new Date().getTime() - pocetak) / 1000));
		var h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60);
		s = s % 60;
		return ('000' + h).slice(-4) + ':' + ('0' + m).slice(-2) + ':' + ('0' + s).slice(-2);
	};

	var paket = function (zavrsi) {
		var p = { sco_id: sco.identifier, sco_title: sco.title };
		for (var k in podaci) {
			if (!kljucna(k) && k !== 'cmi.launch_data' && k !== 'cmi.student_data.mastery_score') p['data[' + k + ']'] = podaci[k];
		}
		if (zavrsi) { p.zavrsi = 1; p.masteryscore = sco.masteryscore || ''; }
		return p;
	};

	var na_izlazu = function (p) {
		if (!navigator.sendBeacon || !window.FormData) return false;
		var f = new FormData();
		for (var k in p) f.append(k, p[k]);
		f.append(SOSCLE_CSRF, soscleCsrf());
		return navigator.sendBeacon(adresa + 'spasi_sesiju/' + id_pokusaja, f);
	};

	var posalji = function (zavrsi) {
		var p = paket(zavrsi), ok = false;
		if (SOSCLE_ODLAZAK) return na_izlazu(p);
		$.ajax({
			url: adresa + 'spasi_sesiju/' + id_pokusaja, type: 'POST', data: $.param(p), async: false, dataType: 'json',
			success: function (d) {
				ok = !!d && d.result === 'true';
				if (ok && d.status) podaci['cmi.core.lesson_status'] = d.status;
				if (!ok) javi({ greska: 'Napredak nije spremljen.' });
			},
			error: function (xhr) {
				if (xhr.status <= 0 && na_izlazu(p)) { ok = true; return; }
				javi({ greska: 'Napredak se trenutno ne sprema. Provjerite vezu.' });
			}
		});
		return ok;
	};

	// Pocetni podaci: zadani model i ono sto je ovaj dio vec spremio u pokusaju.
	$.ajax({
		url: adresa + 'inicializiraj_sesiju/' + id_pokusaja, data: { sco: sco.identifier },
		type: 'GET', async: false, dataType: 'json',
		success: function (d) {
			if ($.isArray(d)) for (var i = 0; i < d.length; i++) podaci[d[i].element] = d[i].value === null ? '' : String(d[i].value);
		},
		error: function () { javi({ greska: 'Spremljeni napredak se ne može učitati.' }); }
	});
	podaci['cmi.launch_data'] = sco.datafromlms || '';
	if (!prazan(sco.masteryscore)) podaci['cmi.student_data.mastery_score'] = String(sco.masteryscore);
	brojaci();

	this.LMSInitialize = function (arg) {
		greska = '0';
		if (!prazan(arg)) { greska = '201'; return NE; }
		if (pokrenut || zavrsen) { greska = '101'; return NE; }
		pokrenut = true;
		pocetak = new Date().getTime();
		return DA;
	};

	this.LMSFinish = function (arg) {
		greska = '0';
		if (!prazan(arg)) { greska = '201'; return NE; }
		if (!pokrenut || zavrsen) { greska = '301'; return NE; }
		// SCO koji ne javi trajanje dobiva vrijeme od LMSInitialize (inace ukupno vrijeme ostaje 0).
		if (!podaci['cmi.core.session_time']) podaci['cmi.core.session_time'] = trajanje();
		zavrsen = true;
		var ok = posalji(true);
		obavijesti();
		if (!ok) greska = '101';
		return ok ? DA : NE;
	};

	this.LMSGetValue = function (ime) {
		greska = '0';
		if (!pokrenut || zavrsen) { greska = '301'; return ''; }
		ime = prazan(ime) ? '' : String(ime);
		if (ime === '') { greska = '201'; return ''; }
		if (SAMO_PISANJE[ime] || (/^cmi\.interactions\.\d+\./.test(ime) && !kljucna(ime))) { greska = '404'; return ''; }
		if (podaci.hasOwnProperty(ime)) return podaci[ime];
		greska = /^cmi\./.test(ime) ? '401' : '201';
		return '';
	};

	this.LMSSetValue = function (ime, vrijednost) {
		greska = '0';
		if (!pokrenut || zavrsen) { greska = '301'; return NE; }
		ime = prazan(ime) ? '' : String(ime);
		vrijednost = prazan(vrijednost) ? '' : String(vrijednost);
		if (kljucna(ime)) { greska = '402'; return NE; }
		if (SAMO_CITANJE[ime]) { greska = '403'; return NE; }
		if (!/^cmi\.[a-z0-9_.]+$/i.test(ime) || ime.length > 75) { greska = '401'; return NE; }
		if (ime === 'cmi.core.lesson_status') {
			vrijednost = vrijednost.toLowerCase();
			if (!STATUSI[vrijednost]) { greska = '405'; return NE; }
		}
		if (ime === 'cmi.core.exit' && !IZLAZI[vrijednost]) { greska = '405'; return NE; }
		podaci[ime] = vrijednost;
		if (/^cmi\.(interactions|objectives)\.\d+\./.test(ime)) brojaci();
		if (ime === 'cmi.core.lesson_status' || ime === 'cmi.core.score.raw') obavijesti();
		return DA;
	};

	this.LMSCommit = function (arg) {
		greska = '0';
		if (!prazan(arg)) { greska = '201'; return NE; }
		if (!pokrenut || zavrsen) { greska = '301'; return NE; }
		var ok = posalji(false);
		obavijesti();
		if (!ok) greska = '101';
		return ok ? DA : NE;
	};

	this.LMSGetLastError = function () { return greska; };
	this.LMSGetErrorString = function (kod) { return OPISI[String(kod)] || ''; };
	this.LMSGetDiagnostic = function (kod) { return OPISI[prazan(kod) ? greska : String(kod)] || ''; };
	this.LMSversion = '1.0';

	// Za js/lekcija.js: zavrsi dio koji je SCO ostavio otvorenog (prelazak na drugi dio, odlazak sa stranice).
	this.zatvori = function () { if (pokrenut && !zavrsen) this.LMSFinish(''); };
	this.stanje = obavijesti;
}
