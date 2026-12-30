(function () {
	var D = window.mafClics, noms = ['Clic réel', 'Douteux', 'Robot probable'], pays = null;
	try { pays = new Intl.DisplayNames(['fr'], { type: 'region' }); } catch (e) {}
	function el(tag, cls, txt) { var x = document.createElement(tag); if (cls) { x.className = cls; } if (txt) { x.textContent = txt; } return x; }
	function nomPays(c) { try { return (c && pays && pays.of(c)) || c || 'Inconnu'; } catch (e) { return c; } }

	/* Sous chaque IP : pastille, drapeau, région (France) ou pays. */
	Object.keys(D.clics).forEach(function (id) {
		var f = D.clics[id], a = document.querySelector('#record_' + id + ' a[href*="ip="]');
		if (!a) { return; }
		var o = el('div', 'maf-o'), p = nomPays(f.p);
		o.appendChild(el('span', 'maf-p maf-p' + f.n));
		if (f.p) {
			var i = el('img');
			i.alt = f.p;
			i.src = D.drapeau + f.p.split('').map(function (c) { return (c.charCodeAt(0) + 127397).toString(16); }).join('-') + '.svg';
			o.appendChild(i);
		}
		o.appendChild(el('span', '', f.p === 'FR' && f.r ? f.r : p));
		o.title = noms[f.n] + ' : ' + f.t + '\n' + [p, f.r, f.v].filter(Boolean).join(', ') + (f.v ? ' (ville approximative)' : '') + (f.o ? '\nRéseau : ' + f.o : '');
		a.parentNode.appendChild(o);
	});

	/* Au-dessus de la recherche : les filtres avec leur nombre de clics. */
	var zone = document.getElementById('search_pane'), barre = el('div', 'maf-f'), couleur = { reels: 0, douteux: 1, robots: 2 };
	if (zone) { zone.parentNode.insertBefore(barre, zone); }
	D.filtres.forEach(function (f, n) {
		if (n) { barre.appendChild(el('i', '', '|')); }
		var a = el('a', f.cle === D.filtre ? 'on' : '');
		a.href = f.url;
		if (f.cle in couleur) { a.appendChild(el('span', 'maf-p maf-p' + couleur[f.cle])); }
		a.appendChild(document.createTextNode(f.texte + ' (' + f.nb.toLocaleString('fr-FR') + ')'));
		barre.appendChild(a);
	});
	if (D.filtres.length) {
		var s = el('small', '', 'Localisation : '), l = el('a', '', 'DB-IP');
		l.href = 'https://db-ip.com'; l.target = '_blank'; l.rel = 'noopener';
		s.appendChild(l); barre.appendChild(s);
	}

	/* Nombre de lignes par page. */
	if (D.lignes.length) {
		var b = el('span', 'maf-n', 'Lignes : ');
		D.lignes.forEach(function (x) { var a = el('a', x.on ? 'on' : '', String(x.n)); a.href = x.url; b.appendChild(a); });
		barre.appendChild(b);
	}

	/* L'export reprend le filtre affiché. */
	if (D.filtre) {
		document.querySelectorAll('a[href*="prli_download_csv_hit_report"]').forEach(function (a) { a.href += '&maf_ip=' + D.filtre; });
	}

	/* Première installation ou adresses en attente : on termine, puis on recharge. */
	if (D.reste !== 0 && zone) {
		var m = el('small', '', D.reste < 0 ? 'Installation de la localisation des clics, une minute environ…' : 'Analyse des adresses en cours…');
		barre.appendChild(m);
		(function suite() {
			fetch(window.ajaxurl, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams({ action: 'mafv_ip_avancer', _ajax_nonce: D.nonce }) })
				.then(function (r) { return r.json(); })
				.then(function (r) {
					if (!r.success) { m.textContent = 'Localisation indisponible pour le moment (' + r.data + ').'; return; }
					if (r.data.reste > 0) { m.textContent = 'Analyse des adresses : encore ' + r.data.reste.toLocaleString('fr-FR') + '…'; suite(); return; }
					window.location.reload();
				})
				.catch(function () { m.textContent = 'Localisation indisponible pour le moment. Recharge la page pour réessayer.'; });
		})();
	}
})();
