/**
 * Tech Store – comportament front-end.
 * Fără dependențe (fără jQuery). Se încarcă cu „defer”.
 */
(function () {
	'use strict';

	/**
	 * Bara fixă „Adaugă în coș” pe mobil: apare după ce butonul principal
	 * iese din ecran și declanșează formularul original (inclusiv la variații).
	 */
	function initStickyAddToCart() {
		var bar = document.querySelector('[data-ts-sticky-atc]');
		var mainButton = document.querySelector('form.cart .single_add_to_cart_button');
		if (!bar || !mainButton || !('IntersectionObserver' in window)) {
			return;
		}

		bar.hidden = false;

		var observer = new IntersectionObserver(function (entries) {
			var visible = entries[0].isIntersecting;
			var pastIt = entries[0].boundingClientRect.top < 0;
			bar.classList.toggle('is-visible', !visible && pastIt);
		});
		observer.observe(mainButton);

		bar.querySelector('[data-ts-sticky-atc-button]').addEventListener('click', function () {
			var form = mainButton.closest('form.cart');
			var needsChoice = form && form.classList.contains('variations_form') &&
				mainButton.classList.contains('disabled');

			if (needsChoice) {
				form.scrollIntoView({ behavior: 'smooth', block: 'center' });
				var firstSelect = form.querySelector('select');
				if (firstSelect) {
					firstSelect.focus({ preventScroll: true });
				}
				return;
			}
			mainButton.click();
		});
	}

	/**
	 * Filtrele automate: un singur buton „Filtre” care deschide un panou lateral.
	 * După alegerea unui filtru pagina se reîncarcă (linkuri WooCommerce); panoul se redeschide
	 * singur, cu aceleași secțiuni deschise, ca să se poată alege mai multe filtre la rând.
	 */
	function initFilters() {
		var root = document.querySelector('[data-ts-filters]');
		if (!root) {
			return;
		}
		var KEY = 'tsFiltersReopen';
		var groups = Array.prototype.slice.call(root.querySelectorAll('.ts-fgroup'));
		var scroller = root.querySelector('.ts-filters__groups');
		var openBtn = root.querySelector('[data-ts-filters-open]');

		function store(value) {
			try {
				if (value) { window.sessionStorage.setItem(KEY, JSON.stringify(value)); } else { window.sessionStorage.removeItem(KEY); }
			} catch (e) { /* stocarea poate fi blocată: panoul pur și simplu rămâne închis */ }
		}

		function load() {
			try {
				var raw = window.sessionStorage.getItem(KEY);
				window.sessionStorage.removeItem(KEY);
				return raw ? JSON.parse(raw) : null;
			} catch (e) {
				return null;
			}
		}

		function setOpen(open) {
			root.classList.toggle('is-open', open);
			document.documentElement.classList.toggle('ts-filters-open', open);
			document.documentElement.style.overflow = open ? 'hidden' : '';
			if (openBtn) { openBtn.setAttribute('aria-expanded', open ? 'true' : 'false'); }
			if (open) {
				// Secțiunile cu filtre active se deschid singure.
				groups.forEach(function (g) { if (g.classList.contains('is-active')) { g.open = true; } });
			}
		}

		// Înainte de reîncărcare reținem ce secțiuni erau deschise și cât era derulat panoul.
		function remember() {
			store({
				open: groups.map(function (g, i) { return g.open ? i : -1; }).filter(function (i) { return i >= 0; }),
				top: scroller ? scroller.scrollTop : 0
			});
		}
		root.querySelectorAll('.ts-fopt, .ts-filters__clear').forEach(function (el) {
			el.addEventListener('click', remember);
		});
		root.querySelectorAll('.ts-fprice').forEach(function (form) {
			form.addEventListener('submit', remember);
		});

		if (openBtn) { openBtn.addEventListener('click', function () { setOpen(true); }); }
		root.querySelectorAll('[data-ts-filters-close]').forEach(function (el) {
			el.addEventListener('click', function () { setOpen(false); });
		});
		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape' && root.classList.contains('is-open')) {
				setOpen(false);
				if (openBtn) { openBtn.focus(); }
			}
		});

		var saved = load();
		if (saved) {
			setOpen(true);
			(saved.open || []).forEach(function (i) { if (groups[i]) { groups[i].open = true; } });
			if (scroller) { scroller.scrollTop = saved.top || 0; }
		}
	}

	/**
	 * Luminile animate (prima secțiune, banda din Magazin) se opresc când nu sunt pe ecran:
	 * placa video nu mai desenează cadre pentru ce nu se vede. Clasa ts-fx-paused e în main.css.
	 */
	function initPauseOffscreen() {
		var items = document.querySelectorAll('.ts-hero--pc, .ts-shop-led .hero-section');
		if (!items.length || !('IntersectionObserver' in window)) {
			return;
		}
		var observer = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				entry.target.classList.toggle('ts-fx-paused', !entry.isIntersecting);
			});
		});
		Array.prototype.forEach.call(items, function (el) { observer.observe(el); });
	}

	function init() {
		initStickyAddToCart();
		initFilters();
		initPauseOffscreen();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
