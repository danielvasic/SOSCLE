// SOSCLE: razgovor uzivo. Ovaj posluzitelj ne zna nista o bazi: PHP (controllers/ChatKorisnika.php)
// sprema poruke i javlja dogadjaje na /objavi, a ovdje se samo prosljedjuju otvorenim karticama.
//
//   preglednik --wss /ws?u=<ulaznica>--> Apache (ProxyPass /ws) --> ovaj posluzitelj
//   PHP --POST /objavi, GET /prisutni (zaglavlje X-Soscle-Kljuc)--> ovaj posluzitelj (samo unutar Dockera)
//
// Ulaznica: base64url(JSON {id, exp}) + "." + base64url(HMAC-SHA256), kljuc SOSCLE_WS_KLJUC (deploy/.env).
'use strict';
const http = require('http');
const crypto = require('crypto');
const { WebSocketServer } = require('ws');

const KLJUC = process.env.SOSCLE_WS_KLJUC || '';
const PORT = parseInt(process.env.PORT || '8080', 10);
if (KLJUC.length < 32) {
	console.error('SOSCLE_WS_KLJUC nije postavljen (deploy/.env, barem 32 znaka).');
	process.exit(1);
}

const veze = new Map(); // id korisnika -> Set(ws)
const NAJVISE_VEZA_PO_KORISNIKU = 20;

function jednako (a, b) {
	const x = Buffer.from(String(a)), y = Buffer.from(String(b));
	return x.length === y.length && crypto.timingSafeEqual(x, y);
}

function provjeriUlaznicu (ulaznica) {
	const [podaci, potpis] = String(ulaznica || '').split('.');
	if (!podaci || !potpis) return 0;
	const ocekivano = crypto.createHmac('sha256', KLJUC).update(podaci).digest('base64url');
	if (!jednako(potpis, ocekivano)) return 0;
	let d;
	try { d = JSON.parse(Buffer.from(podaci, 'base64url').toString('utf8')); } catch (e) { return 0; }
	if (!d || !Number.isInteger(d.id) || d.id <= 0 || !(d.exp > Date.now() / 1000)) return 0;
	return d.id;
}

function posalji (id, dogadjaj) {
	const skup = veze.get(id);
	if (!skup) return 0;
	const tekst = JSON.stringify(dogadjaj);
	for (const ws of skup) if (ws.readyState === ws.OPEN) ws.send(tekst);
	return skup.size;
}

function svima (dogadjaj, osim) {
	for (const id of veze.keys()) if (id !== osim) posalji(id, dogadjaj);
}

// "Netko je dosao ili otisao": kartice same pitaju PHP za novi popis (on zna tko je nevidljiv).
let prisutnostTimer = null;
function javiPrisutnost () {
	clearTimeout(prisutnostTimer);
	prisutnostTimer = setTimeout(() => svima({ tip: 'prisutnost' }), 500);
}

function citajTijelo (req, najvise) {
	return new Promise((rijesi, odbij) => {
		let duljina = 0; const dijelovi = [];
		req.on('data', (d) => {
			duljina += d.length;
			if (duljina > najvise) { odbij(new Error('preveliko')); req.destroy(); return; }
			dijelovi.push(d);
		});
		req.on('end', () => rijesi(Buffer.concat(dijelovi).toString('utf8')));
		req.on('error', odbij);
	});
}

function odgovor (res, kod, podaci) {
	res.writeHead(kod, { 'Content-Type': 'application/json; charset=utf-8', 'Cache-Control': 'no-store' });
	res.end(JSON.stringify(podaci));
}

const posluzitelj = http.createServer(async (req, res) => {
	const put = (req.url || '').split('?')[0];
	if (req.method === 'GET' && put === '/zdravlje') return odgovor(res, 200, { ok: 1, korisnika: veze.size });

	// Sve ostalo je samo za PHP.
	if (!jednako(req.headers['x-soscle-kljuc'] || '', KLJUC)) return odgovor(res, 403, { greska: 'kljuc' });

	if (req.method === 'GET' && put === '/prisutni') {
		return odgovor(res, 200, { prisutni: [...veze.keys()] });
	}
	if (req.method === 'POST' && put === '/objavi') {
		let tijelo;
		try { tijelo = JSON.parse(await citajTijelo(req, 256 * 1024)); } catch (e) { return odgovor(res, 400, { greska: 'tijelo' }); }
		const objave = Array.isArray(tijelo.objave) ? tijelo.objave : [tijelo];
		let poslano = 0;
		for (const o of objave) {
			if (!o || typeof o.dogadjaj !== 'object' || !o.dogadjaj) continue;
			if (o.za === '*') { svima(o.dogadjaj); continue; }
			for (const id of (Array.isArray(o.za) ? o.za : [])) poslano += posalji(parseInt(id, 10), o.dogadjaj);
		}
		return odgovor(res, 200, { ok: 1, poslano });
	}
	odgovor(res, 404, { greska: 'nema' });
});

const wss = new WebSocketServer({ noServer: true, maxPayload: 4096 });

posluzitelj.on('upgrade', (req, socket, glava) => {
	const url = new URL(req.url || '/', 'http://x');
	const id = url.pathname === '/ws' ? provjeriUlaznicu(url.searchParams.get('u')) : 0;
	// Stranica s druge domene ne moze otvoriti vezu ni s ukradenom ulaznicom.
	const izvor = req.headers.origin;
	// Apache (ProxyPreserveHost) ostavlja izvorni Host; X-Forwarded-Host zna biti lista (traefik, pa Apache).
	const hostovi = [req.headers.host].concat(String(req.headers['x-forwarded-host'] || '').split(',')).map((h) => String(h || '').trim()).filter(Boolean);
	let istiIzvor = false;
	try { istiIzvor = !izvor || hostovi.includes(new URL(izvor).host); } catch (e) {}
	const postojece = veze.get(id);
	if (!id || !istiIzvor || (postojece && postojece.size >= NAJVISE_VEZA_PO_KORISNIKU)) {
		socket.write('HTTP/1.1 403 Forbidden\r\nConnection: close\r\n\r\n');
		socket.destroy();
		return;
	}
	wss.handleUpgrade(req, socket, glava, (ws) => wss.emit('connection', ws, id));
});

wss.on('connection', (ws, id) => {
	ws.idKorisnika = id;
	ws.ziv = true;
	ws.zadnjePise = 0;
	if (!veze.has(id)) { veze.set(id, new Set()); javiPrisutnost(); }
	veze.get(id).add(ws);

	ws.on('pong', () => { ws.ziv = true; });
	ws.on('message', (podaci, binarno) => {
		if (binarno) return;
		let d;
		try { d = JSON.parse(podaci.toString('utf8')); } catch (e) { return; }
		// Jedino sto preglednik smije poslati: "pisem" osobi s kojom ima otvoren razgovor.
		if (d && d.tip === 'pise' && Number.isInteger(d.za) && d.za !== id) {
			const sad = Date.now();
			if (sad - ws.zadnjePise < 1000) return;
			ws.zadnjePise = sad;
			posalji(d.za, { tip: 'pise', od: id });
		}
	});
	ws.on('close', () => {
		const skup = veze.get(id);
		if (!skup) return;
		skup.delete(ws);
		if (!skup.size) { veze.delete(id); javiPrisutnost(); }
	});
	ws.on('error', () => {});
});

// Mrtve veze (laptop zaklopljen, mreza pala) se izbacuju; ping drzi i proxyje (Apache, Cloudflare) budnima.
setInterval(() => {
	for (const ws of wss.clients) {
		if (!ws.ziv) { ws.terminate(); continue; }
		ws.ziv = false;
		ws.ping();
	}
}, 30000);

posluzitelj.listen(PORT, () => console.log('soscle-ws slusa na ' + PORT));
for (const signal of ['SIGTERM', 'SIGINT']) {
	process.on(signal, () => { for (const ws of wss.clients) ws.close(1001); posluzitelj.close(() => process.exit(0)); setTimeout(() => process.exit(0), 2000); });
}
