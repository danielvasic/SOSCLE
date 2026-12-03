// Razgovor: plutajuci prozor dolje desno (views/static/razgovor.php, controllers/ChatKorisnika.php).
// Sve sto dolazi od korisnika umece se kao tekst (.text()), nikad kao HTML.
(function ($) {
	var dok = $('#razgovor');
	if (!dok.length) return;

	var URL = CI_ROOT + 'index.php/chatKorisnika/';
	var panel = $('#razgovorPanel'), gumb = $('#razgovorGumb');
	var popisPogled = $('#razgovorPopisPogled'), nitPogled = $('#razgovorNitPogled');
	var popis = $('#razgovorPopis'), poruke = $('#razgovorPoruke'), tekst = $('#razgovorTekst');
	var stanje = { otvoren: false, osoba: null, zadnji: 0, osobe: [], status: dok.data('status') || 'online', neprocitano: 0 };
	var timer = null, naslov = document.title, zaustavljeno = false;
	// Stanje po korisniku: inace bi nakon odjave i prijave drugog korisnika u istoj kartici ostao tudji razgovor.
	var KLJUC = 'soscleRazgovor:' + (dok.data('ja') || 0);

	function spremi () {
		try { sessionStorage.setItem(KLJUC, JSON.stringify({ otvoren: stanje.otvoren, osoba: stanje.osoba ? stanje.osoba.id : null })); } catch (e) {}
	}
	function ucitaj () {
		try { return JSON.parse(sessionStorage.getItem(KLJUC) || '{}') || {}; } catch (e) { return {}; }
	}

	function nazivStatusa (s) { return s === 'zauzet' ? 'Zauzet' : (s === 'offline' ? 'Nije na mreži' : 'Na mreži'); }

	function prikaziStatus () {
		dok.find('.razgovor-status button').each(function () {
			$(this).toggleClass('aktivan', $(this).data('status') === stanje.status);
		});
	}

	function osobaRed (o) {
		var a = $('<button type="button" class="razgovor-osoba"></button>').data('osoba', o);
		var slika = $('<span class="razgovor-slika"></span>').append($('<img class="avatar avatar-36" alt="" />').attr('src', o.avatar))
			.append($('<span class="tocka"></span>').addClass('tocka-' + o.status));
		var t = $('<span class="razgovor-osoba-tekst"></span>')
			.append($('<span class="razgovor-ime"></span>').text(o.ime))
			.append($('<span class="razgovor-uloga"></span>').text(o.uloga));
		a.append(slika).append(t);
		if (o.neprocitano > 0) a.append($('<span class="razgovor-novo-osoba"></span>').text(o.neprocitano));
		return a;
	}

	function prikaziPopis () {
		popis.empty();
		if (stanje.status === 'offline') {
			popis.append($('<p class="razgovor-napomena"></p>').text('Nevidljivi ste: drugi vas ne vide na mreži, ali vi i dalje vidite njih.'));
		}
		if (!stanje.osobe.length) {
			popis.append($('<p class="razgovor-prazno"></p>').text('Nitko drugi trenutno nije na mreži.'));
			return;
		}
		$.each(stanje.osobe, function (i, o) { popis.append(osobaRed(o)); });
	}

	function oznake () {
		var naMrezi = $.grep(stanje.osobe, function (o) { return o.status !== 'offline'; }).length;
		$('#razgovorOnline').text(naMrezi).toggleClass('nula', naMrezi === 0);
		var novo = $('#razgovorNovo');
		if (stanje.neprocitano > 0) novo.text(stanje.neprocitano).prop('hidden', false); else novo.prop('hidden', true);
		document.title = (stanje.neprocitano > 0 && !stanje.otvoren ? '(' + stanje.neprocitano + ') ' : '') + naslov;
	}

	function porukaEl (p) {
		return $('<div class="poruka"></div>').toggleClass('moja', p.moja).attr('data-id', p.id)
			.append($('<div class="poruka-tekst"></div>').text(p.tekst))
			.append($('<div class="poruka-vrijeme"></div>').text(p.sat).attr('title', p.vrijeme));
	}

	function dodajPoruke (lista) {
		var dno = poruke[0].scrollHeight - poruke.scrollTop() - poruke.outerHeight() < 40;
		if (lista.length) poruke.find('.razgovor-prazno').remove();
		$.each(lista, function (i, p) {
			if (poruke.find('.poruka[data-id="' + p.id + '"]').length) return;
			poruke.append(porukaEl(p));
			if (p.id > stanje.zadnji) stanje.zadnji = p.id;
		});
		if (dno || lista.length) poruke.scrollTop(poruke[0].scrollHeight);
	}

	function otvoriNit (osoba) {
		stanje.osoba = osoba; stanje.zadnji = 0;
		poruke.empty().append($('<p class="razgovor-prazno"></p>').text('Učitavam…'));
		$('#razgovorOsobaSlika').attr('src', osoba.avatar || '');
		$('#razgovorOsobaIme').text(osoba.ime || '').attr('href', osoba.profil || '#');
		$('#razgovorOsobaStatus').text(nazivStatusa(osoba.status));
		popisPogled.prop('hidden', true); nitPogled.prop('hidden', false);
		spremi();
		$.getJSON(URL + 'razgovor/' + osoba.id, function (d) {
			if (d.greska) { natrag(); return; }
			stanje.osoba = d.osoba;
			$('#razgovorOsobaSlika').attr('src', d.osoba.avatar);
			$('#razgovorOsobaIme').text(d.osoba.ime).attr('href', d.osoba.profil);
			$('#razgovorOsobaStatus').text(nazivStatusa(d.osoba.status));
			poruke.empty();
			if (!d.poruke.length) poruke.append($('<p class="razgovor-prazno"></p>').text('Još nema poruka. Pozdravite!'));
			dodajPoruke(d.poruke);
			tekst.focus();
			osvjezi();
		});
	}

	function natrag () {
		stanje.osoba = null;
		nitPogled.prop('hidden', true); popisPogled.prop('hidden', false);
		spremi(); prikaziPopis();
	}

	function otvori (da) {
		stanje.otvoren = da;
		panel.prop('hidden', !da);
		gumb.attr('aria-expanded', da ? 'true' : 'false');
		dok.toggleClass('otvoren', da);
		spremi(); oznake(); zakazi(0);
	}

	function osvjezi () {
		if (zaustavljeno) return;
		$.getJSON(URL + 'stanje', function (d) {
			if (d.prijava) { zaustavljeno = true; return; }
			stanje.osobe = d.osobe || []; stanje.neprocitano = d.neprocitano || 0; stanje.status = d.status;
			prikaziStatus(); oznake();
			if (!stanje.osoba) prikaziPopis();
		}).complete(function () { zakazi(); });
		if (stanje.osoba && stanje.otvoren) {
			$.getJSON(URL + 'razgovor/' + stanje.osoba.id, { nakon: stanje.zadnji }, function (d) {
				if (!d.greska) { dodajPoruke(d.poruke); $('#razgovorOsobaStatus').text(nazivStatusa(d.osoba.status)); }
			});
		}
	}

	function zakazi (za) {
		clearTimeout(timer);
		var odgoda = za !== undefined ? za : (stanje.otvoren && !document.hidden ? 5000 : 20000);
		timer = setTimeout(osvjezi, odgoda);
	}

	gumb.on('click', function () { otvori(!stanje.otvoren); });
	dok.on('click', '[data-razgovor-zatvori]', function () { otvori(false); });
	dok.on('click', '[data-razgovor-natrag]', natrag);
	popis.on('click', '.razgovor-osoba', function () { otvoriNit($(this).data('osoba')); });

	dok.on('click', '.razgovor-status button', function () {
		var s = $(this).data('status');
		$.getJSON(URL + 'postovi_status', { status: s }, function (d) {
			stanje.status = d.status; prikaziStatus(); prikaziPopis();
		});
	});

	$('#razgovorUnos').on('submit', function () {
		var t = $.trim(tekst.val());
		if (!t || !stanje.osoba) return false;
		tekst.val('').css('height', '');
		$.post(URL + 'posalji', { za: stanje.osoba.id, poruka: t }, function (d) {
			if (d.greska) { tekst.val(t); return; }
			dodajPoruke([d.poruka]);
		}, 'json').error(function () { tekst.val(t); });
		return false;
	});
	tekst.on('keydown', function (e) {
		if (e.which === 13 && !e.shiftKey) { $('#razgovorUnos').submit(); return false; }
	}).on('input', function () {
		this.style.height = ''; this.style.height = Math.min(this.scrollHeight, 120) + 'px';
	});
	$(document).on('keydown', function (e) { if (e.which === 27 && stanje.otvoren) otvori(false); });
	$(document).on('visibilitychange', function () { if (!document.hidden) zakazi(0); });

	// "Posalji poruku" na profilu i drugdje
	window.SoscleRazgovor = {
		otvori: function (osoba) { otvori(true); otvoriNit(osoba); }
	};
	$(document).on('click', '[data-razgovor-s]', function () {
		var el = $(this);
		window.SoscleRazgovor.otvori({ id: el.data('razgovor-s'), ime: el.data('ime'), avatar: el.data('avatar'), profil: el.data('profil'), status: '' });
		return false;
	});

	// Stanje s prethodne stranice
	var prije = ucitaj();
	prikaziStatus();
	if (prije.otvoren) {
		otvori(true);
		if (prije.osoba) otvoriNit({ id: prije.osoba });
	} else {
		osvjezi();
	}
})(jQuery);
