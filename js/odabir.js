// Prozor za odabir vise stavki: upis korisnika u grupu, grupe na kolegiju i micanje s njih.
// SoscleOdabir.otvori({
//   naslov, opis, stavke: [{ id, ime, pod, slika }], gumb: 'Upiši', opasno: false,
//   prazno: 'Nema koga dodati.', posalji: function (idovi, gotovo, greska) { ... }
// });
// Sve sto dolazi od korisnika umece se kao tekst (.text()), nikad kao HTML.
(function ($) {
	var modal = null, postavke = null;

	function bezKvacica (t) {
		t = String(t || '').toLowerCase();
		return t.normalize ? t.normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/đ/g, 'd') : t;
	}

	function inicijali (ime) {
		var dijelovi = $.trim(ime || '').split(/\s+/);
		return ((dijelovi[0] || '').charAt(0) + (dijelovi.length > 1 ? dijelovi[dijelovi.length - 1].charAt(0) : '')).toUpperCase();
	}

	function napravi () {
		modal = $(
			'<div class="modal hide fade odabir" tabindex="-1" role="dialog" aria-hidden="true">' +
				'<div class="modal-header">' +
					'<button type="button" class="close" data-dismiss="modal" aria-label="Zatvori">×</button>' +
					'<h3 class="odabir-naslov"></h3><p class="odabir-opis"></p>' +
				'</div>' +
				'<div class="odabir-alati">' +
					'<input type="search" class="odabir-trazi" placeholder="Pretraži po imenu…" autocomplete="off" aria-label="Pretraži" />' +
					'<label class="odabir-sve"><input type="checkbox" /> Označi sve</label>' +
				'</div>' +
				'<div class="modal-body odabir-popis" role="listbox" aria-multiselectable="true"></div>' +
				'<div class="modal-footer">' +
					'<span class="odabir-broj"></span>' +
					'<button type="button" class="btn" data-dismiss="modal">Odustani</button>' +
					'<button type="button" class="btn btn-primary odabir-potvrdi"></button>' +
				'</div>' +
			'</div>');
		$('body').append(modal);

		modal.on('input', '.odabir-trazi', filtriraj);
		modal.on('change', '.odabir-stavka input', osvjezi);
		modal.on('change', '.odabir-sve input', function () {
			var da = this.checked;
			modal.find('.odabir-stavka:visible input').prop('checked', da);
			osvjezi();
		});
		modal.on('click', '.odabir-potvrdi', potvrdi);
		modal.on('shown', function () { modal.find('.odabir-trazi:visible').focus(); });
	}

	function filtriraj () {
		var upit = bezKvacica(modal.find('.odabir-trazi').val());
		var vidljivo = 0;
		modal.find('.odabir-stavka').each(function () {
			var da = !upit || $(this).data('trazi').indexOf(upit) >= 0;
			$(this).toggle(da);
			if (da) vidljivo++;
		});
		modal.find('.odabir-nista').remove();
		if (!vidljivo) modal.find('.odabir-popis').append($('<p class="odabir-nista"></p>').text('Nitko ne odgovara pretrazi.'));
		osvjezi();
	}

	function osvjezi () {
		var sve = modal.find('.odabir-stavka input'), oznaceno = sve.filter(':checked');
		var vidljive = modal.find('.odabir-stavka:visible input');
		sve.each(function () { $(this).closest('.odabir-stavka').toggleClass('oznacena', this.checked); });
		modal.find('.odabir-sve input').prop('checked', vidljive.length > 0 && vidljive.filter(':checked').length === vidljive.length);
		modal.find('.odabir-broj').text(oznaceno.length ? 'Odabrano: ' + oznaceno.length : '');
		modal.find('.odabir-potvrdi')
			.text(postavke.gumb + (oznaceno.length ? ' (' + oznaceno.length + ')' : ''))
			.prop('disabled', !oznaceno.length);
	}

	function potvrdi () {
		var gumb = modal.find('.odabir-potvrdi');
		var idovi = modal.find('.odabir-stavka input:checked').map(function () { return this.value; }).get();
		if (!idovi.length) return;
		gumb.prop('disabled', true).addClass('ucitava');
		postavke.posalji(idovi, function () {
			gumb.removeClass('ucitava');
			modal.modal('hide');
		}, function (poruka) {
			gumb.removeClass('ucitava').prop('disabled', false);
			alert(poruka || 'Spremanje nije uspjelo, pokušajte ponovno.');
		});
	}

	window.SoscleOdabir = {
		otvori: function (p) {
			if (!modal) napravi();
			postavke = $.extend({ gumb: 'Spremi', opasno: false, prazno: 'Nema stavki za odabir.', opis: '' }, p);
			modal.find('.odabir-naslov').text(postavke.naslov);
			modal.find('.odabir-opis').text(postavke.opis).toggle(!!postavke.opis);
			modal.find('.odabir-potvrdi').toggleClass('btn-danger', postavke.opasno).toggleClass('btn-primary', !postavke.opasno);
			modal.find('.odabir-trazi').val('');

			var popis = modal.find('.odabir-popis').empty();
			$.each(postavke.stavke || [], function (i, s) {
				var red = $('<label class="odabir-stavka"></label>').data('trazi', bezKvacica(s.ime + ' ' + (s.pod || '')));
				red.append($('<input type="checkbox" />').val(s.id));
				red.append($('<span class="odabir-kvacica" aria-hidden="true"></span>'));
				if (s.slika) red.append($('<img class="odabir-slika" alt="" />').attr('src', s.slika));
				else red.append($('<span class="odabir-slika odabir-inicijali"></span>').text(inicijali(s.ime)));
				var tekst = $('<span class="odabir-tekst"></span>').append($('<span class="odabir-ime"></span>').text(s.ime));
				if (s.pod) tekst.append($('<span class="odabir-pod"></span>').text(s.pod));
				popis.append(red.append(tekst));
			});

			var ima = (postavke.stavke || []).length > 0;
			if (!ima) popis.append($('<p class="odabir-prazno"></p>').text(postavke.prazno));
			modal.find('.odabir-alati').toggle((postavke.stavke || []).length > 1);
			modal.find('.odabir-trazi').toggle((postavke.stavke || []).length > 6);
			modal.find('.odabir-potvrdi').toggle(ima);
			osvjezi();
			modal.modal('show');
		}
	};
})(jQuery);
