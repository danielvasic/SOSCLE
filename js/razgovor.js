// Poruke: plutajuci prozor dolje desno (views/static/razgovor.php, controllers/ChatKorisnika.php).
// Uzivo preko WebSocketa (deploy/ws/server.js): nova poruka, "piše…", "Viđeno" i tko je na mrezi stizu odmah.
// Kad veze nema (posluzitelj nije postavljen, mreza pala), sve radi kao prije: preglednik pita svakih 5-20 s.
// Sve sto dolazi od korisnika umece se kao tekst (.text()), nikad kao HTML.
(function ($) {
	var dok = $('#razgovor');
	if (!dok.length) return;

	var URL = CI_ROOT + 'index.php/chatKorisnika/';
	var panel = $('#razgovorPanel'), gumb = $('#razgovorGumb');
	var popisPogled = $('#razgovorPopisPogled'), nitPogled = $('#razgovorNitPogled');
	var popis = $('#razgovorPopis'), poruke = $('#razgovorPoruke'), tekst = $('#razgovorTekst'), trazi = $('#razgovorTrazi');
	var ja = dok.data('ja') || 0;
	var S = {
		otvoren: false, osoba: null, zadnji: 0, status: dok.data('status') || 'online',
		osobe: [], razgovori: [], neprocitano: 0, upit: '', rezultati: [], pise: {}
	};
	var timer = null, odgodaStanja = null, odgodaTrazenja = null, naslov = document.title, zaustavljeno = false;
	// Stanje po korisniku: inace bi nakon odjave i prijave drugog korisnika u istoj kartici ostao tudji razgovor.
	var KLJUC = 'soscleRazgovor:' + ja;
	var ws = null, uzivo = false, pokusaji = 0, wsTimer = null, zadnjePisem = 0;

	function spremi () {
		try { sessionStorage.setItem(KLJUC, JSON.stringify({ otvoren: S.otvoren, osoba: S.osoba ? S.osoba.id : null })); } catch (e) {}
	}
	function ucitaj () {
		try { return JSON.parse(sessionStorage.getItem(KLJUC) || '{}') || {}; } catch (e) { return {}; }
	}

	// ---------- vrijeme ----------
	var DANI = ['ned', 'pon', 'uto', 'sri', 'čet', 'pet', 'sub'];
	function ponoc (d) { d = new Date(d); d.setHours(0, 0, 0, 0); return d; }
	function danaPrije (ts) { return Math.round((ponoc(new Date()) - ponoc(new Date(ts * 1000))) / 86400000); }
	function dvije (n) { return (n < 10 ? '0' : '') + n; }
	function kratkoVrijeme (ts) {
		var d = new Date(ts * 1000), r = danaPrije(ts);
		if (r <= 0) return dvije(d.getHours()) + ':' + dvije(d.getMinutes());
		if (r === 1) return 'Jučer';
		if (r < 7) return DANI[d.getDay()];
		return d.getDate() + '.' + (d.getMonth() + 1) + '.';
	}
	function nazivDana (p) {
		var r = danaPrije(p.ts), d = new Date(p.ts * 1000);
		if (r <= 0) return 'Danas';
		if (r === 1) return 'Jučer';
		return d.getDate() + '.' + (d.getMonth() + 1) + '.' + d.getFullYear() + '.';
	}
	function nazivStatusa (s) { return s === 'zauzet' ? 'Zauzet' : (s === 'online' ? 'Na mreži' : 'Nije na mreži'); }

	// ---------- popis ----------
	function slikaEl (o, velicina) {
		return $('<span class="razgovor-slika"></span>')
			.append($('<img class="avatar" alt="" />').attr('src', o.avatar || '').css({ width: velicina, height: velicina }))
			.append($('<span class="tocka"></span>').addClass('tocka-' + (o.status || 'offline')));
	}

	function redOsobe (o, r) {
		var red = $('<button type="button" class="razgovor-red"></button>').data('osoba', o).toggleClass('neprocitano', !!(r && r.neprocitano));
		var gore = $('<span class="razgovor-red-gore"></span>').append($('<span class="razgovor-ime"></span>').text(o.ime));
		if (r && r.zadnja) gore.append($('<span class="razgovor-kada"></span>').text(kratkoVrijeme(r.zadnja.ts)));
		var dolje = $('<span class="razgovor-red-dolje"></span>');
		if (S.pise[o.id]) dolje.append($('<span class="razgovor-pregled razgovor-pise-tekst"></span>').text('piše…'));
		else if (r && r.zadnja) dolje.append($('<span class="razgovor-pregled"></span>').text((r.zadnja.moja ? 'Vi: ' : '') + r.zadnja.tekst));
		else dolje.append($('<span class="razgovor-pregled"></span>').text(o.uloga || ''));
		if (r && r.neprocitano) dolje.append($('<span class="razgovor-novo-osoba"></span>').text(r.neprocitano));
		return red.append(slikaEl(o, 40)).append($('<span class="razgovor-red-tekst"></span>').append(gore).append(dolje));
	}

	function prikaziPopis () {
		popis.empty();
		if (S.upit) {
			popis.append($('<div class="razgovor-odjeljak"></div>').text('Rezultati'));
			if (!S.rezultati.length) popis.append($('<p class="razgovor-sitno"></p>').text('Nitko ne odgovara traženju.'));
			$.each(S.rezultati, function (i, o) { popis.append(redOsobe(o, null)); });
			return;
		}
		if (S.status === 'offline') {
			popis.append($('<p class="razgovor-napomena"></p>').text('Nevidljivi ste: drugi vas ne vide na mreži, ali poruke i dalje stižu.'));
		}
		if (S.osobe.length) {
			var traka = $('<div class="razgovor-mreza"></div>');
			$.each(S.osobe, function (i, o) {
				traka.append($('<button type="button" class="razgovor-mreza-osoba"></button>').data('osoba', o).attr('title', o.ime)
					.append(slikaEl(o, 44)).append($('<span class="razgovor-mreza-ime"></span>').text(o.ime.split(' ')[0])));
			});
			popis.append($('<div class="razgovor-odjeljak"></div>').text('Na mreži · ' + S.osobe.length)).append(traka);
		}
		popis.append($('<div class="razgovor-odjeljak"></div>').text('Razgovori'));
		if (!S.razgovori.length) {
			popis.append($('<div class="razgovor-prazno"></div>')
				.append($('<strong></strong>').text('Još nemate razgovora'))
				.append($('<span></span>').text('Potražite osobu iznad ili odaberite nekoga tko je na mreži.')));
			return;
		}
		$.each(S.razgovori, function (i, r) { popis.append(redOsobe(r.osoba, r)); });
	}

	function prikaziStatus () {
		dok.find('.razgovor-status button').each(function () {
			$(this).toggleClass('aktivan', $(this).data('status') === S.status);
		});
	}

	function oznake () {
		$('#razgovorOnline').text(S.osobe.length).toggleClass('nula', !S.osobe.length);
		var novo = $('#razgovorNovo');
		if (S.neprocitano > 0) novo.text(S.neprocitano).prop('hidden', false); else novo.prop('hidden', true);
		document.title = (S.neprocitano > 0 ? '(' + S.neprocitano + ') ' : '') + naslov;
	}

	// ---------- razgovor s jednom osobom ----------
	function naDnu () { return poruke[0].scrollHeight - poruke.scrollTop() - poruke.outerHeight() < 80; }
	function naDno () { poruke.scrollTop(poruke[0].scrollHeight); }

	function porukaEl (p) {
		return $('<div class="poruka"></div>').toggleClass('moja', !!p.moja)
			.attr({ 'data-id': p.id, 'data-ts': p.ts, 'data-datum': p.datum, 'data-vidjeno': p.vidjeno ? '1' : '0' })
			.append($('<div class="poruka-tekst"></div>').text(p.tekst).attr('title', p.vrijeme))
			.append($('<div class="poruka-vrijeme"></div>').text(p.sat));
	}

	function oznaciVidjeno () {
		poruke.find('.poruka-vidjeno').remove();
		var zadnja = poruke.find('.poruka').last();
		if (zadnja.hasClass('moja') && zadnja.attr('data-vidjeno') === '1') {
			zadnja.after($('<div class="poruka-vidjeno"></div>').text('Viđeno'));
		}
	}

	function dodajPoruke (lista) {
		if (!lista || !lista.length) return;
		var dno = naDnu();
		poruke.find('.razgovor-prazno').remove();
		var pise = poruke.find('.poruka-pise').detach();
		$.each(lista, function (i, p) {
			if (poruke.find('.poruka[data-id="' + p.id + '"]').length) return;
			var zadnja = poruke.find('.poruka').last(), el = porukaEl(p);
			if (!zadnja.length || zadnja.attr('data-datum') !== p.datum) {
				poruke.append($('<div class="poruke-dan"></div>').text(nazivDana(p)));
			} else if (zadnja.hasClass('moja') === !!p.moja && p.ts - parseInt(zadnja.attr('data-ts'), 10) < 300) {
				// Niz poruka iste osobe u par minuta: zbijeno, vrijeme samo ispod zadnje.
				zadnja.addClass('bez-vremena');
				el.addClass('nastavak');
			}
			poruke.append(el);
			if (p.id > S.zadnji) S.zadnji = p.id;
		});
		poruke.append(pise);
		oznaciVidjeno();
		if (dno) naDno();
	}

	function azurirajZaglavljeNiti () {
		if (!S.osoba) return;
		var o = S.osoba;
		// Svjezi status iz popisa (stanje se osvjezava neovisno o otvorenom razgovoru).
		$.each(S.osobe.concat($.map(S.razgovori, function (r) { return r.osoba; })), function (i, x) { if (x.id === o.id) { o.status = x.status; return false; } });
		$('#razgovorOsobaSlika').attr('src', o.avatar || '');
		$('#razgovorOsobaTocka').attr('class', 'tocka tocka-' + (o.status || 'offline'));
		$('#razgovorOsobaIme').text(o.ime || '').attr('href', o.profil || '#');
		$('#razgovorOsobaStatus').text(S.pise[o.id] ? 'piše…' : nazivStatusa(o.status)).toggleClass('pise', !!S.pise[o.id]);
	}

	function otvoriNit (osoba) {
		S.osoba = $.extend({}, osoba); S.zadnji = 0;
		S.upit = ''; trazi.val('');
		poruke.empty().append($('<p class="razgovor-prazno"></p>').text('Učitavam…'));
		azurirajZaglavljeNiti();
		popisPogled.prop('hidden', true); nitPogled.prop('hidden', false);
		spremi();
		var id = S.osoba.id;
		$.getJSON(URL + 'razgovor/' + id, function (d) {
			if (d.greska) { natrag(); return; }
			if (!S.osoba || S.osoba.id !== id) return;
			S.osoba = $.extend(S.osoba, d.osoba);
			azurirajZaglavljeNiti();
			poruke.empty();
			if (!d.poruke.length) {
				poruke.append($('<div class="razgovor-prazno razgovor-pocetak"></div>')
					.append(slikaEl(d.osoba, 56))
					.append($('<strong></strong>').text(d.osoba.ime))
					.append($('<span></span>').text('Još nemate poruka. Napišite prvu!')));
			}
			dodajPoruke(d.poruke);
			naDno();
			prikaziPisanje();
			tekst.focus();
			uskoro();
		});
	}

	function natrag () {
		S.osoba = null;
		nitPogled.prop('hidden', true); popisPogled.prop('hidden', false);
		spremi(); prikaziPopis(); uskoro();
	}

	function otvori (da) {
		S.otvoren = da;
		panel.prop('hidden', !da);
		gumb.attr('aria-expanded', da ? 'true' : 'false');
		dok.toggleClass('otvoren', da);
		spremi(); oznake();
		if (da) { osvjeziStanje(); dohvatiNovo(); }
		ciklus();
	}

	// ---------- "piše…" ----------
	function prikaziPisanje () {
		var nit = S.osoba && S.pise[S.osoba.id], el = poruke.find('.poruka-pise');
		if (nit && !el.length) {
			var dno = naDnu();
			poruke.append('<div class="poruka-pise" aria-label="piše"><span></span><span></span><span></span></div>');
			if (dno) naDno();
		} else if (!nit) el.remove();
		azurirajZaglavljeNiti();
		if (!S.osoba && S.otvoren) prikaziPopis();
	}
	function pise (id) {
		clearTimeout(S.pise[id]);
		S.pise[id] = setTimeout(function () { delete S.pise[id]; prikaziPisanje(); }, 4000);
		prikaziPisanje();
	}
	function prestao (id) {
		if (!S.pise[id]) return;
		clearTimeout(S.pise[id]); delete S.pise[id]; prikaziPisanje();
	}

	// ---------- posluzitelj ----------
	function zaustavi () {
		zaustavljeno = true;
		clearTimeout(timer); clearTimeout(wsTimer);
		if (ws) { try { ws.close(); } catch (e) {} }
	}

	function osvjeziStanje () {
		if (zaustavljeno) return;
		$.getJSON(URL + 'stanje', function (d) {
			if (d.prijava) { zaustavi(); return; }
			S.osobe = d.osobe || []; S.razgovori = d.razgovori || []; S.neprocitano = d.neprocitano || 0; S.status = d.status;
			prikaziStatus(); oznake();
			if (S.osoba) azurirajZaglavljeNiti(); else if (S.otvoren) prikaziPopis();
		});
	}
	function uskoro () {
		clearTimeout(odgodaStanja);
		odgodaStanja = setTimeout(osvjeziStanje, 300);
	}

	// Novije poruke otvorenog razgovora; posluzitelj ih ujedno oznaci procitanima (i javi "Viđeno").
	function dohvatiNovo () {
		if (zaustavljeno || !S.osoba || !S.otvoren || document.hidden) return;
		var id = S.osoba.id;
		$.getJSON(URL + 'razgovor/' + id, { nakon: S.zadnji }, function (d) {
			if (d.greska || !S.osoba || S.osoba.id !== id) return;
			S.osoba.status = d.osoba.status;
			azurirajZaglavljeNiti();
			if (d.poruke.length) { dodajPoruke(d.poruke); uskoro(); }
		});
	}

	// Uzivo: stanje rijetko (sigurnosna mreza), bez veze kao prije.
	function ciklus () {
		clearTimeout(timer);
		if (zaustavljeno) return;
		var odgoda = uzivo ? 60000 : (S.otvoren && !document.hidden ? 5000 : 20000);
		timer = setTimeout(function () { osvjeziStanje(); if (!uzivo) dohvatiNovo(); ciklus(); }, odgoda);
	}

	function dogadjaj (d) {
		if (d.tip === 'poruka' && d.poruka) {
			var druga = d.od ? d.od.id : d.s;
			if (d.od) prestao(druga);
			if (S.osoba && S.osoba.id === druga && S.otvoren && !document.hidden) {
				dodajPoruke([d.poruka]);
				if (!d.poruka.moja) dohvatiNovo();
			} else if (!d.poruka.moja) {
				S.neprocitano++; oznake();
			}
			uskoro();
		} else if (d.tip === 'pise') {
			pise(d.od);
		} else if (d.tip === 'procitano') {
			if (S.osoba && S.osoba.id === d.od) { poruke.find('.poruka.moja').attr('data-vidjeno', '1'); oznaciVidjeno(); }
		} else if (d.tip === 'prisutnost') {
			uskoro();
		}
	}

	function spojiUzivo () {
		clearTimeout(wsTimer);
		if (zaustavljeno || ws || !window.WebSocket) return;
		$.getJSON(URL + 'ulaznica', function (d) {
			if (d && d.prijava) { zaustavi(); return; }
			if (!d || !d.ulaznica) return; // posluzitelj uzivo nije postavljen: ostaje povremeno pitanje
			var izvor = (CI_ROOT.match(/^https?:\/\/[^\/]+/) || [location.protocol + '//' + location.host])[0];
			try { ws = new WebSocket(izvor.replace(/^http/, 'ws') + d.put + '?u=' + encodeURIComponent(d.ulaznica)); }
			catch (e) { ws = null; ponovo(); return; }
			ws.onopen = function () {
				uzivo = true; pokusaji = 0; dok.addClass('uzivo');
				osvjeziStanje(); dohvatiNovo(); ciklus();
			};
			ws.onmessage = function (e) {
				var p;
				try { p = JSON.parse(e.data); } catch (x) { return; }
				dogadjaj(p);
			};
			ws.onclose = function () {
				ws = null;
				if (uzivo) { uzivo = false; dok.removeClass('uzivo'); ciklus(); }
				ponovo();
			};
		}).error(ponovo);
	}
	function ponovo () {
		if (zaustavljeno) return;
		pokusaji++;
		clearTimeout(wsTimer);
		wsTimer = setTimeout(spojiUzivo, Math.min(60000, 1000 * Math.pow(2, Math.min(pokusaji, 6))) + Math.random() * 1000);
	}

	// ---------- dogadjaji sucelja ----------
	gumb.on('click', function () { otvori(!S.otvoren); });
	dok.on('click', '[data-razgovor-zatvori]', function () { otvori(false); });
	dok.on('click', '[data-razgovor-natrag]', natrag);
	popis.on('click', '.razgovor-red, .razgovor-mreza-osoba', function () { otvoriNit($(this).data('osoba')); });

	dok.on('click', '.razgovor-status button', function () {
		var s = $(this).data('status');
		$.getJSON(URL + 'postovi_status', { status: s }, function (d) {
			S.status = d.status; prikaziStatus(); prikaziPopis();
		});
	});

	trazi.on('input', function () {
		var q = $.trim(trazi.val());
		clearTimeout(odgodaTrazenja);
		if (q.length < 2) { S.upit = ''; prikaziPopis(); return; }
		odgodaTrazenja = setTimeout(function () {
			$.getJSON(URL + 'trazi', { q: q }, function (d) {
				if ($.trim(trazi.val()) !== q) return;
				S.upit = q; S.rezultati = d.osobe || []; prikaziPopis();
			});
		}, 250);
	}).on('keydown', function (e) {
		if (e.which === 27 && trazi.val()) { trazi.val('').trigger('input'); return false; }
		if (e.which === 13) { popis.find('.razgovor-red').first().click(); return false; }
	});

	$('#razgovorUnos').on('submit', function () {
		var t = $.trim(tekst.val());
		if (!t || !S.osoba) return false;
		var za = S.osoba.id;
		tekst.val('').css('height', '');
		$.post(URL + 'posalji', { za: za, poruka: t }, function (d) {
			if (d.greska) { tekst.val(t); return; }
			if (S.osoba && S.osoba.id === za) { dodajPoruke([d.poruka]); naDno(); }
			uskoro();
		}, 'json').error(function () { tekst.val(t); });
		return false;
	});
	tekst.on('keydown', function (e) {
		if (e.which === 13 && !e.shiftKey) { $('#razgovorUnos').submit(); return false; }
	}).on('input', function () {
		this.style.height = ''; this.style.height = Math.min(this.scrollHeight, 120) + 'px';
		if (uzivo && ws && S.osoba && $.trim(this.value) && Date.now() - zadnjePisem > 2500) {
			zadnjePisem = Date.now();
			try { ws.send(JSON.stringify({ tip: 'pise', za: S.osoba.id })); } catch (e) {}
		}
	});
	$(document).on('keydown', function (e) { if (e.which === 27 && S.otvoren) otvori(false); });
	$(document).on('visibilitychange', function () {
		if (document.hidden) return;
		dohvatiNovo();
		if (!uzivo) osvjeziStanje();
		ciklus();
	});

	// "Pošalji poruku" na profilu i drugdje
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
		osvjeziStanje();
		ciklus();
	}
	spojiUzivo();
})(jQuery);
