// CSRF: CodeIgniter trazi oznaku iz kolacica soscle_csrf u svakom POST-u i mijenja je nakon
// svakog POST-a, pa se cita iz kolacica u trenutku slanja. GET radnje koje mijenjaju stanje
// (brisanje, zakljucavanje, spremanje SCORM podataka) dobivaju istu oznaku kao ?t=.
var SOSCLE_CSRF = 'soscle_csrf';

function soscleCsrf () {
	var m = document.cookie.match(new RegExp('(?:^|; )' + SOSCLE_CSRF + '=([^;]*)'));
	return m ? decodeURIComponent(m[1]) : '';
}

function soscleIstiPosluzitelj (url) {
	var a = document.createElement('a');
	a.href = url || window.location.href;
	return !a.host || a.host === window.location.host;
}

function soscleSaOznakom (url) {
	var t = soscleCsrf();
	if (!t || !soscleIstiPosluzitelj(url)) return url;
	return url + (url.indexOf('?') < 0 ? '?' : '&') + 't=' + encodeURIComponent(t);
}

$.ajaxPrefilter(function (options) {
	if (!soscleIstiPosluzitelj(options.url)) return;
	var t = soscleCsrf();
	if (!t) return;
	if ((options.type || 'GET').toUpperCase() === 'POST') {
		if (!options.data || typeof options.data === 'string') {
			options.data = (options.data ? options.data + '&' : '') + SOSCLE_CSRF + '=' + encodeURIComponent(t);
		}
	} else {
		options.url = soscleSaOznakom(options.url);
	}
});

$(document).on('submit', 'form', function () {
	if ((this.getAttribute('method') || '').toLowerCase() !== 'post') return;
	if (!soscleIstiPosluzitelj(this.getAttribute('action'))) return;
	var polje = $(this).find('input[name="' + SOSCLE_CSRF + '"]');
	if (!polje.length) polje = $('<input type="hidden" />').attr('name', SOSCLE_CSRF).appendTo(this);
	polje.val(soscleCsrf());
});
