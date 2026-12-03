// JavaScript Document

$(".alert").fadeIn();
// Siroke tablice u omotac koji se pomice vodoravno (stil u soscle.css).
$("#sadrzaj table.table").not(".tablica-omot > table").wrap('<div class="tablica-omot"></div>');
$('.dropdown-toggle').dropdown();
$('[rel=tooltip]').tooltip();
$("#restore").click (function (e) {
	$("#greskaPovratak").hide();
	$("#uspjehPovratak").hide();
});

$("#refresh").button();


$('.brisi').click (function () {
	if (confirm ("Jeste li sigurni da želite obrisati?")) {
		window.location.href = soscleSaOznakom($(this).attr('href'));
	}
	return false;
});

// Zaboravljena lozinka: odgovor je isti postojao racun ili ne (vidi loginKorisnika::vratiLozinku).
$("#vratiLozinkuForma").submit (function () {
	var email = $.trim($("#emailModal").val());
	$("#greskaPovratak, #uspjehPovratak").hide();
	if (email == "") {
		$("#greskaTekst").text("Upišite email adresu računa.");
		$("#greskaPovratak").show();
		return false;
	}
	$("#vrati").attr("disabled", "disabled");
	$("#loaderVratiLozinku").show();
	$.post(CI_ROOT + 'index.php/loginKorisnika/vratiLozinku', { "email": email }, function (data) {
		if (data.greska == 0) {
			$("#uspjehPovratak").show();
			$("#emailModal").val("");
		} else {
			$("#greskaTekst").text(data.tekst || "Zahtjev nije uspio, pokušajte ponovno.");
			$("#greskaPovratak").show();
		}
	}, "json").error(function () {
		$("#greskaTekst").text("Zahtjev nije uspio, pokušajte ponovno.");
		$("#greskaPovratak").show();
	}).complete(function () {
		$("#loaderVratiLozinku").hide();
		$("#vrati").removeAttr("disabled");
	});
	return false;
});

// Trazilica korisnika u gornjoj traci: odgoda 200 ms, strelice i Enter, Esc i klik izvan zatvaraju.
(function () {
	var polje = $("#pretrazi"), lista = $("#rezultati"), odgoda = null, zadnji = "";
	if (!polje.length) return;

	function zatvori () { lista.removeClass("otvoreno").empty(); polje.attr("aria-expanded", "false"); }
	function oznaci (smjer) {
		var stavke = lista.find("a.rezultat"), i = stavke.index(stavke.filter(".aktivan"));
		if (!stavke.length) return;
		i = (i + smjer + stavke.length) % stavke.length;
		stavke.removeClass("aktivan").eq(i).addClass("aktivan");
	}
	function prikazi (podaci, upit) {
		lista.empty();
		if (!podaci.length) {
			lista.append($("<div></div>").addClass("rezultat-prazno").text("Nema korisnika za „" + upit + "”."));
		}
		$.each(podaci, function (i, k) {
			var a = $("<a></a>").addClass("rezultat").attr({ href: k.url, role: "option" });
			a.append($("<img />").attr({ src: k.avatar, alt: "" }));
			a.append($("<span></span>").addClass("rezultat-tekst")
				.append($("<span></span>").addClass("rezultat-ime").text(k.ime))
				.append($("<span></span>").addClass("rezultat-uloga").text(k.uloga || "")));
			lista.append(a);
		});
		lista.addClass("otvoreno");
		polje.attr("aria-expanded", "true");
	}
	polje.on("input", function () {
		var upit = $.trim(polje.val());
		clearTimeout(odgoda);
		if (upit.length < 2) { zadnji = ""; zatvori(); return; }
		odgoda = setTimeout(function () {
			zadnji = upit;
			$.getJSON(CI_ROOT + "index.php/pretrazi/korisnika", { q: upit }, function (podaci) {
				if (upit === zadnji) prikazi(podaci, upit);
			});
		}, 200);
	});
	polje.on("keydown", function (e) {
		if (e.which == 40) { oznaci(1); return false; }
		if (e.which == 38) { oznaci(-1); return false; }
		if (e.which == 13) {
			var a = lista.find("a.aktivan").length ? lista.find("a.aktivan") : lista.find("a.rezultat").first();
			if (a.length) window.location.href = a.attr("href");
			return false;
		}
		if (e.which == 27) { zatvori(); polje.blur(); }
	});
	lista.on("mouseenter", "a.rezultat", function () { lista.find("a.rezultat").removeClass("aktivan"); $(this).addClass("aktivan"); });
	$(document).on("click", function (e) { if (!$(e.target).closest(".trazilica").length) zatvori(); });
	// "/" bilo gdje izvan polja za unos fokusira trazilicu
	$(document).on("keydown", function (e) {
		if (e.which == 191 && !$(e.target).is("input, textarea, select, [contenteditable]")) { polje.focus(); return false; }
	});
})();
// Bocna traka na mobitelu: hamburger otvara, sjena/Esc/odabir zatvaraju.
$(document).on('click', '[data-bocna-otvori]', function () { $('body').toggleClass('bocna-otvorena'); });
$(document).on('click', '[data-bocna-zatvori], .bocna a', function () { $('body').removeClass('bocna-otvorena'); });
$(document).on('keydown', function (e) { if (e.which == 27) $('body').removeClass('bocna-otvorena'); });
