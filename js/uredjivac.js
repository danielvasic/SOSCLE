// Uredjivac teksta: Quill 2 umjesto nicEdita (2008.). Svaki <textarea> osim onih s klasom
// bez-uredivaca dobiva uredjivac; tekst se stalno prepisuje natrag u textarea, pa obicne forme
// salju HTML kao i prije. nicEditors.findEditor(id) ostaje kao spojni sloj za postojeci kod foruma.
(function () {
	var uredjivaci = {};
	var alati = [[{ header: [2, 3, false] }], ['bold', 'italic', 'underline'], [{ list: 'ordered' }, { list: 'bullet' }], ['link', 'blockquote', 'code-block'], ['clean']];

	function html (q) {
		if (q.getLength() <= 1) return '';
		// getSemanticHTML daje prave <ul>/<ol>, ali u 2.0.3 svaki razmak pretvara u &nbsp;.
		return q.getSemanticHTML ? q.getSemanticHTML().replace(/&nbsp;/g, ' ') : q.root.innerHTML;
	}

	// dangerouslyPasteHTML bez indeksa postavlja kursor, pa uredjivac uzme fokus i stranica skoci do njega.
	function postavi (q, sadrzaj) {
		q.setContents(sadrzaj ? q.clipboard.convert({ html: sadrzaj }) : [], 'silent');
	}

	function napravi (polje) {
		if (polje._uredjivac || /\bbez-uredivaca\b/.test(polje.className) || typeof Quill === 'undefined') return;
		var omot = document.createElement('div');
		omot.className = 'uredjivac';
		var mjesto = document.createElement('div');
		omot.appendChild(mjesto);
		polje.parentNode.insertBefore(omot, polje);
		polje.style.display = 'none';
		var q = new Quill(mjesto, { theme: 'snow', placeholder: polje.getAttribute('placeholder') || 'Napišite tekst…', modules: { toolbar: alati } });
		if (polje.value) postavi(q, polje.value);
		var spremi = function () { polje.value = html(q); };
		q.on('text-change', spremi);
		spremi();
		polje._uredjivac = {
			quill: q,
			getContent: function () { return html(q); },
			setContent: function (sadrzaj) { postavi(q, sadrzaj); spremi(); },
			saveContent: spremi
		};
		if (polje.id) uredjivaci[polje.id] = polje._uredjivac;
		// "Poništi" (reset forme) vraca textarea na pocetni tekst; uredjivac mora za njim.
		if (polje.form) polje.form.addEventListener('reset', function () {
			setTimeout(function () { polje._uredjivac.setContent(polje.defaultValue); }, 0);
		});
	}

	function sve () {
		var polja = document.getElementsByTagName('textarea');
		for (var i = 0; i < polja.length; i++) napravi(polja[i]);
	}

	window.nicEditors = { editors: [], findEditor: function (id) { return uredjivaci[id]; } };
	window.SoscleUredjivac = { napravi: napravi, sve: sve };
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', sve); else sve();
})();
