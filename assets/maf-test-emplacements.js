/* Le test des 12 colocs sur le site : bandeau, question dans un article, petite carte à gauche. */
(function () {
	'use strict';
	var MOIS = 30 * 864e5;
	function lis(c) { try { return localStorage.getItem(c); } catch (e) { return null; } }
	function ecris(c, v) { try { localStorage.setItem(c, v); } catch (e) {} }
	function seance(c, v) { try { sessionStorage.setItem(c, v); } catch (e) {} }

	document.addEventListener('click', function (e) {
		var l = e.target.closest('[data-mt12]');
		if (l) { seance('maf12-de', l.getAttribute('data-mt12')); }
		else if (e.target.closest('.mt12-chip')) { seance('maf12-de', 'raccourci'); }

		// bandeau fermé pour 30 jours
		var x = e.target.closest('.mt12-band .mt12-x');
		if (x) { ecris('maf12-bandeau', Date.now() + MOIS); document.documentElement.className += ' mt12-off'; return; }

		// question dans un article : première réponse, puis invitation au test complet
		var r = e.target.closest('.mt12-r button');
		if (r) {
			var b = r.closest('.mt12-bloc'), z = b.querySelector('.mt12-rep');
			b.querySelectorAll('.mt12-r button').forEach(function (o) { o.setAttribute('aria-pressed', o === r ? 'true' : 'false'); });
			z.querySelector('img').src = b.getAttribute('data-img') + 't-' + r.getAttribute('data-c') + '.webp';
			z.querySelector('strong').textContent = r.getAttribute('data-nom');
			z.hidden = false;
			b.querySelector('.mt12-pied').hidden = true;
			seance('maf12-amorce', JSON.stringify({ im: b.getAttribute('data-im'), v: +r.getAttribute('data-v') }));
		}
	});

	/* Petite carte : s'ouvre à la moitié de l'article, se replie en languette si la lecture continue. */
	var c = document.querySelector('.mt12-coin');
	if (!c || lis('maf-12-colocs') || +lis('maf12-coin-non') > Date.now()) { return; }
	var art = document.querySelector('.entry-content') || document.body, etat = 0, depart = 0, attente = false, lang = c.querySelector('.mt12-lang');
	function cookies() { var k = document.querySelector('.cmplz-cookiebanner.cmplz-show'); return !!k && window.innerWidth < 900; }
	function ouvrir(oui) { c.classList.toggle('est-ouvert', oui); lang.setAttribute('aria-expanded', oui ? 'true' : 'false'); c.querySelector('.mt12-coin-c').inert = !oui; }
	function suivre() {
		attente = false;
		var r = art.getBoundingClientRect(), y = window.scrollY;
		if (etat === 0 && -r.top + window.innerHeight * 0.6 > r.height * 0.5 && !cookies()) {
			c.hidden = false; c.offsetWidth;
			// ouverture automatique une fois par mois, sinon seulement la languette
			if (+lis('maf12-coin-vu') > Date.now()) { etat = 2; ouvrir(false); }
			else { ecris('maf12-coin-vu', Date.now() + MOIS); etat = 1; depart = y; ouvrir(true); }
			c.classList.add('est-la');
		} else if (etat === 1 && Math.abs(y - depart) > 700) { etat = 2; ouvrir(false); }
	}
	window.addEventListener('scroll', function () { if (!attente) { attente = true; requestAnimationFrame(suivre); } }, { passive: true });
	lang.addEventListener('click', function () { etat = 2; ouvrir(!c.classList.contains('est-ouvert')); });
	c.querySelector('.mt12-x').addEventListener('click', function () { ecris('maf12-coin-non', Date.now() + MOIS); etat = 3; c.classList.remove('est-la', 'est-ouvert'); setTimeout(function () { c.hidden = true; }, 350); });
})();
