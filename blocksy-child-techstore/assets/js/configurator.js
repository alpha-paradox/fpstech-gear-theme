/**
 * Tech Store – Configurator PC.
 *
 * Fără dependențe. Datele vin din REST (techstore/v1/configurator/*).
 * Compatibilitatea se verifică aici, din atributele produselor:
 *   socket (procesor ↔ placă de bază ↔ cooler), tip memorie (RAM ↔ placă/procesor),
 *   format (placă de bază ↔ carcasă), putere (sursă ↔ consum estimat).
 * Configurația se păstrează în browser și se poate trimite prin link (?config=cpu:12,mb:34).
 */
(function () {
	'use strict';

	var root = document.querySelector('[data-ts-configurator]');
	if (!root) {
		return;
	}
	var cfgEl = root.querySelector('.tsc-config');
	var app = root.querySelector('.tsc__app');
	var CFG = JSON.parse(cfgEl.textContent);
	var STORE_KEY = 'ts_configurator_v1';

	var state = {
		selected: {}, // slot => produs
		lists: {}, // slot => produse (cache)
		modal: { slot: null, search: '', showAll: false, loading: false },
		assembly: false
	};

	var TRASH = '<svg class="ts-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 002 2h6a2 2 0 002-2l1-12M9 7V4h6v3"/></svg>';

	/* ------------------------------------------------------------------ *
	 * Utilitare
	 * ------------------------------------------------------------------ */

	function el(tag, attrs, children) {
		var node = document.createElement(tag);
		Object.keys(attrs || {}).forEach(function (k) {
			var v = attrs[k];
			if (v === null || v === undefined || v === false) { return; }
			if (k === 'class') { node.className = v; }
			else if (k === 'html') { node.innerHTML = v; }
			else if (k === 'text') { node.textContent = v; }
			else if (k.indexOf('on') === 0) { node.addEventListener(k.slice(2), v); }
			else { node.setAttribute(k, v === true ? '' : v); }
		});
		(children || []).forEach(function (c) {
			if (c === null || c === undefined || c === false) { return; }
			node.appendChild(typeof c === 'string' ? document.createTextNode(c) : c);
		});
		return node;
	}

	function money(value) {
		var c = CFG.currency;
		var fixed = Number(value || 0).toFixed(c.decimals);
		var parts = fixed.split('.');
		var intPart = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, c.thousand);
		var num = intPart + (parts[1] ? c.decimal + parts[1] : '');
		if (c.trim && parts[1] && /^0+$/.test(parts[1])) { num = intPart; }
		switch (c.pos) {
			case 'left': return c.symbol + num;
			case 'left_space': return c.symbol + ' ' + num;
			case 'right': return num + c.symbol;
			default: return num + ' ' + c.symbol;
		}
	}

	function slotDef(key) {
		for (var i = 0; i < CFG.slots.length; i++) {
			if (CFG.slots[i].key === key) { return CFG.slots[i]; }
		}
		return null;
	}

	/** „Memorie RAM” → „memorie RAM” (doar prima literă, ca să rămână RAM, SSD etc.). */
	function lowerFirst(text) { return text.charAt(0).toLowerCase() + text.slice(1); }

	function norm(v) { return String(v || '').toUpperCase().replace(/[\s\-_]+/g, ''); }

	function intersects(a, b) {
		var nb = b.map(norm);
		return a.map(norm).some(function (x) { return nb.indexOf(x) !== -1; });
	}

	var FORM_RANK = { EATX: 4, ATX: 3, MICROATX: 2, MATX: 2, MINIITX: 1, ITX: 1 };
	function formRank(list, pick) {
		var ranks = (list || []).map(function (f) { return FORM_RANK[norm(f)] || 0; }).filter(Boolean);
		if (!ranks.length) { return 0; }
		return pick === 'min' ? Math.min.apply(null, ranks) : Math.max.apply(null, ranks);
	}

	/* ------------------------------------------------------------------ *
	 * Consum și compatibilitate
	 * ------------------------------------------------------------------ */

	function power(sel) {
		var assumed = [];
		var cpu = 0;
		var gpu = 0;
		if (sel.cpu) {
			cpu = sel.cpu.watt || 125;
			if (!sel.cpu.watt) { assumed.push('procesor'); }
		}
		if (sel.gpu) {
			gpu = sel.gpu.watt || 250;
			if (!sel.gpu.watt) { assumed.push('placa video'); }
		}
		var estimate = cpu + gpu + 75; // placă de bază, RAM, stocare, ventilatoare
		var recommended = Math.ceil((estimate * CFG.psuHeadroom) / 50) * 50;
		return { estimate: estimate, recommended: recommended, assumed: assumed, relevant: !!(sel.cpu || sel.gpu) };
	}

	/**
	 * Toate problemele unei configurații: { slots: [a, b], level: 'error'|'warn', msg }.
	 */
	function checks(sel) {
		var out = [];
		function err(a, b, msg) { out.push({ slots: [a, b], level: 'error', msg: msg }); }
		function warn(a, b, msg) { out.push({ slots: [a, b], level: 'warn', msg: msg }); }

		if (sel.cpu && sel.mb) {
			if (sel.cpu.socket.length && sel.mb.socket.length) {
				if (!intersects(sel.cpu.socket, sel.mb.socket)) {
					err('cpu', 'mb', 'Socket diferit: procesorul e ' + sel.cpu.socket.join('/') + ', placa de bază e ' + sel.mb.socket.join('/') + '.');
				}
			} else {
				warn('cpu', 'mb', 'Socket-ul nu a putut fi verificat (lipsește la ' + (sel.cpu.socket.length ? 'placa de bază' : 'procesor') + ').');
			}
		}
		if (sel.ram && sel.mb) {
			if (sel.ram.mem.length && sel.mb.mem.length) {
				if (!intersects(sel.ram.mem, sel.mb.mem)) {
					err('ram', 'mb', 'Memoria ' + sel.ram.mem.join('/') + ' nu e suportată de placa de bază (' + sel.mb.mem.join('/') + ').');
				}
			} else {
				warn('ram', 'mb', 'Tipul memoriei nu a putut fi verificat cu placa de bază.');
			}
		}
		if (sel.ram && sel.cpu && sel.ram.mem.length && sel.cpu.mem.length && !intersects(sel.ram.mem, sel.cpu.mem)) {
			err('ram', 'cpu', 'Procesorul suportă ' + sel.cpu.mem.join('/') + ', nu ' + sel.ram.mem.join('/') + '.');
		}
		if (sel.mb && sel.case) {
			var mbRank = formRank(sel.mb.form, 'min');
			var caseRank = formRank(sel.case.form, 'max');
			if (mbRank && caseRank) {
				if (mbRank > caseRank) {
					err('mb', 'case', 'Placa de bază (' + sel.mb.form.join('/') + ') nu încape în carcasă (' + sel.case.form.join('/') + ').');
				}
			} else {
				warn('mb', 'case', 'Formatul plăcii de bază nu a putut fi verificat cu carcasa.');
			}
		}
		if (sel.cooler && sel.cpu && sel.cooler.socket.length && sel.cpu.socket.length && !intersects(sel.cpu.socket, sel.cooler.socket)) {
			err('cooler', 'cpu', 'Coolerul nu suportă socket-ul ' + sel.cpu.socket.join('/') + '.');
		}
		if (sel.psu) {
			var p = power(sel);
			if (!sel.psu.watt) {
				warn('psu', 'psu', 'Puterea sursei nu e specificată; verificați-o manual.');
			} else if (p.relevant && sel.psu.watt < p.recommended) {
				err('psu', sel.gpu ? 'gpu' : 'cpu', 'Sursa de ' + sel.psu.watt + ' W e sub puterea recomandată (' + p.recommended + ' W).');
			}
		}
		return out;
	}

	/** Problemele pe care le-ar produce un produs pus în poziția „slot”. */
	function candidateProblems(slot, product) {
		var sel = Object.assign({}, state.selected);
		sel[slot] = product;
		return checks(sel).filter(function (c) {
			return c.level === 'error' && c.slots.indexOf(slot) !== -1;
		});
	}

	/* ------------------------------------------------------------------ *
	 * Date: REST + salvare locală + link
	 * ------------------------------------------------------------------ */

	function fetchJSON(url) {
		return fetch(url, { credentials: 'same-origin' }).then(function (r) {
			if (!r.ok) { throw new Error('HTTP ' + r.status); }
			return r.json();
		});
	}

	function loadSlot(slot, search) {
		var key = slot + '|' + (search || '');
		if (state.lists[key]) { return Promise.resolve(state.lists[key]); }
		var url = CFG.rest + 'products?slot=' + encodeURIComponent(slot) + '&search=' + encodeURIComponent(search || '');
		return fetchJSON(url).then(function (data) {
			state.lists[key] = data.items || [];
			return state.lists[key];
		});
	}

	function save() {
		var ids = {};
		Object.keys(state.selected).forEach(function (k) { ids[k] = state.selected[k].id; });
		try { localStorage.setItem(STORE_KEY, JSON.stringify({ ids: ids, assembly: state.assembly })); } catch (e) { /* mod privat */ }
	}

	function configParam() {
		return Object.keys(state.selected).map(function (k) { return k + ':' + state.selected[k].id; }).join(',');
	}

	function restore() {
		var pairs = {};
		var fromUrl = new URLSearchParams(window.location.search).get('config');
		if (fromUrl) {
			fromUrl.split(',').forEach(function (pair) {
				var bits = pair.split(':');
				if (bits.length === 2 && slotDef(bits[0]) && /^\d+$/.test(bits[1])) { pairs[bits[0]] = parseInt(bits[1], 10); }
			});
		} else {
			try {
				var saved = JSON.parse(localStorage.getItem(STORE_KEY) || 'null');
				if (saved && saved.ids) { pairs = saved.ids; state.assembly = !!saved.assembly; }
			} catch (e) { /* ignorat */ }
		}
		var ids = Object.keys(pairs).map(function (k) { return pairs[k]; });
		if (!ids.length) { return Promise.resolve(); }
		return fetchJSON(CFG.rest + 'items?ids=' + ids.join(',')).then(function (data) {
			var byId = {};
			(data.items || []).forEach(function (p) { byId[p.id] = p; });
			Object.keys(pairs).forEach(function (slot) {
				if (byId[pairs[slot]]) { state.selected[slot] = byId[pairs[slot]]; }
			});
		}).catch(function () { /* configurația salvată nu mai e validă */ });
	}

	/* ------------------------------------------------------------------ *
	 * Elimină tot
	 * ------------------------------------------------------------------ */

	var live;

	/** Anunț pentru cititoarele de ecran (regiunea rămâne în pagină la re-randare). */
	function announce(message) {
		if (!live) {
			live = el('p', { class: 'screen-reader-text', role: 'status', 'aria-live': 'polite' });
			root.appendChild(live);
		}
		live.textContent = '';
		setTimeout(function () { live.textContent = message; }, 60);
	}

	/** Dacă configurația a fost deschisă dintr-un link (?config=…), linkul nu o mai readuce după eliminare. */
	function stripConfigParam() {
		try {
			var url = new URL(window.location.href);
			if (url.searchParams.has('config')) {
				url.searchParams.delete('config');
				window.history.replaceState(null, '', url.toString());
			}
		} catch (e) { /* browser vechi: ignorat */ }
	}

	function selectedCount() { return Object.keys(state.selected).length; }

	/** Elimină toate piesele alese (și asamblarea) dintr-un click, după confirmare. */
	function clearAll() {
		var n = selectedCount();
		if (!n && !state.assembly) { return; }
		var question = n > 1 ? 'Eliminați toate cele ' + n + ' componente alese?' : (n === 1 ? 'Eliminați componenta aleasă?' : 'Eliminați serviciul de asamblare ales?');
		if (!window.confirm(question)) { return; }
		state.selected = {};
		state.assembly = false;
		save();
		stripConfigParam();
		render();
		announce('Toate componentele au fost eliminate.');
		var first = app.querySelector('.tsc-choose');
		if (first && first.focus) { first.focus({ preventScroll: true }); }
	}

	/* ------------------------------------------------------------------ *
	 * Randare
	 * ------------------------------------------------------------------ */

	function chips(list) {
		if (!list || !list.length) { return null; }
		return el('ul', { class: 'tsc-chips' }, list.map(function (s) { return el('li', { text: s }); }));
	}

	function stockBadge(stock) {
		if (!stock) { return null; }
		return el('span', { class: 'tsc-stock tsc-stock--' + stock.state }, [el('i', { 'aria-hidden': 'true' }), stock.label]);
	}

	function renderSlot(def, problems) {
		var product = state.selected[def.key];
		var mine = problems.filter(function (c) { return c.slots.indexOf(def.key) !== -1; });
		var hasError = mine.some(function (c) { return c.level === 'error'; });

		var head = el('div', { class: 'tsc-slot__head' }, [
			el('span', { class: 'tsc-slot__icon', html: def.icon }),
			el('div', { class: 'tsc-slot__titles' }, [
				el('span', { class: 'tsc-slot__label' }, [def.label, def.required ? null : el('em', { class: 'tsc-slot__opt', text: 'opțional' })]),
				el('span', { class: 'tsc-slot__hint', text: def.hint })
			])
		]);

		var body;
		if (product) {
			body = el('div', { class: 'tsc-pick' }, [
				el('img', { class: 'tsc-pick__img', src: product.image, alt: '', loading: 'lazy', width: '72', height: '72' }),
				el('div', { class: 'tsc-pick__info' }, [
					el('a', { class: 'tsc-pick__name', href: product.url, target: '_blank', rel: 'noopener', text: product.name }),
					chips(product.specs),
					stockBadge(product.stock)
				]),
				el('div', { class: 'tsc-pick__side' }, [
					el('span', { class: 'tsc-pick__price', text: money(product.price) }),
					el('div', { class: 'tsc-pick__actions' }, [
						el('button', { type: 'button', class: 'tsc-link', text: 'Schimbă', onclick: function () { openModal(def.key); } }),
						el('button', { type: 'button', class: 'tsc-link tsc-link--muted', text: 'Elimină', onclick: function () { delete state.selected[def.key]; save(); render(); } })
					])
				])
			]);
		} else {
			body = el('button', { type: 'button', class: 'tsc-choose', onclick: function () { openModal(def.key); } }, [
				el('span', { text: 'Alege ' + lowerFirst(def.label) }),
				el('span', { class: 'tsc-choose__icon', html: CFG.icons.arrow })
			]);
		}

		var notes = mine.length ? el('ul', { class: 'tsc-slot__notes' }, mine.map(function (c) {
			return el('li', { class: 'is-' + c.level, text: c.msg });
		})) : null;

		return el('div', { class: 'tsc-slot' + (product ? ' is-filled' : '') + (hasError ? ' has-error' : ''), 'data-slot': def.key }, [head, body, notes]);
	}

	function renderSummary(problems) {
		var total = 0;
		var lines = [];
		CFG.slots.forEach(function (def) {
			var p = state.selected[def.key];
			if (p) {
				total += p.price;
				lines.push(el('li', {}, [el('span', { text: def.label }), el('strong', { text: money(p.price) })]));
			}
		});
		if (CFG.assembly && state.assembly) {
			total += CFG.assembly.price;
			lines.push(el('li', {}, [el('span', { text: CFG.assembly.name }), el('strong', { text: money(CFG.assembly.price) })]));
		}

		var errors = problems.filter(function (c) { return c.level === 'error'; });
		var warns = problems.filter(function (c) { return c.level === 'warn'; });
		var missing = CFG.slots.filter(function (d) { return d.required && !state.selected[d.key]; }).map(function (d) { return d.label; });
		var count = Object.keys(state.selected).length;
		var p = power(state.selected);

		var status;
		if (!count) {
			status = el('p', { class: 'tsc-status', text: 'Alegeți prima componentă, de preferat procesorul.' });
		} else if (errors.length) {
			status = el('p', { class: 'tsc-status is-error', text: errors.length === 1 ? 'O incompatibilitate de rezolvat.' : errors.length + ' incompatibilități de rezolvat.' });
		} else if (missing.length) {
			status = el('p', { class: 'tsc-status is-info', text: 'Compatibil până acum. Mai lipsesc: ' + missing.join(', ') + '.' });
		} else {
			status = el('p', { class: 'tsc-status is-ok', html: CFG.icons.check + '<span>Configurație completă și compatibilă.</span>' });
		}

		var infos = [];
		if (p.relevant) {
			infos.push(el('li', { html: CFG.icons.bolt + '<span>Consum estimat ~' + p.estimate + ' W · sursă recomandată ≥ ' + p.recommended + ' W' + (p.assumed.length ? ' (estimare: lipsește consumul pentru ' + p.assumed.join(', ') + ')' : '') + '</span>' }));
		}
		if (count && !state.selected.gpu) {
			infos.push(el('li', { text: 'Fără placă video: procesorul trebuie să aibă grafică integrată.' }));
		}
		if (state.selected.cpu && !state.selected.cooler) {
			infos.push(el('li', { text: 'Fără cooler separat: verificați că procesorul include cooler în cutie (varianta „Box”).' }));
		}
		warns.forEach(function (w) { infos.push(el('li', { class: 'is-warn', text: w.msg })); });

		var form = el('form', { method: 'post', action: window.location.href.split('#')[0], class: 'tsc-cartform' }, [
			el('input', { type: 'hidden', name: 'ts_config_add', value: '1' })
		]);
		CFG.slots.forEach(function (def) {
			if (state.selected[def.key]) {
				form.appendChild(el('input', { type: 'hidden', name: 'ts_ids[]', value: String(state.selected[def.key].id) }));
			}
		});
		if (CFG.assembly && state.assembly) {
			form.appendChild(el('input', { type: 'hidden', name: 'ts_assembly', value: '1' }));
		}
		form.appendChild(el('button', {
			type: 'submit',
			class: 'tsc-btn tsc-btn--primary',
			disabled: !count || errors.length ? true : null,
			text: errors.length ? 'Rezolvați incompatibilitățile' : 'Adaugă configurația în coș'
		}));

		var assembly = CFG.assembly ? el('label', { class: 'tsc-assembly' }, [
			el('input', { type: 'checkbox', checked: state.assembly ? true : null, onchange: function (e) { state.assembly = e.target.checked; save(); render(); } }),
			el('span', { text: 'Adaugă ' + CFG.assembly.name + ' (' + money(CFG.assembly.price) + ')' })
		]) : null;

		var extra = [];
		if (count) {
			if (CFG.whatsapp) {
				extra.push(el('a', { class: 'tsc-btn tsc-btn--ghost', href: shareText('whatsapp'), target: '_blank', rel: 'noopener', text: 'Cere verificare pe WhatsApp' }));
			} else if (CFG.email) {
				extra.push(el('a', { class: 'tsc-btn tsc-btn--ghost', href: shareText('email'), text: 'Cere verificare pe email' }));
			}
			extra.push(el('div', { class: 'tsc-mini' }, [
				el('button', { type: 'button', class: 'tsc-link', text: 'Copiază link-ul configurației', onclick: copyLink }),
				el('button', { type: 'button', class: 'tsc-link tsc-link--muted', text: 'Elimină tot', onclick: clearAll })
			]));
		}

		return el('aside', { class: 'tsc-summary', 'aria-label': 'Rezumat configurație' }, [
			el('p', { class: 'tsc-summary__title', text: 'Configurația ta' }),
			lines.length ? el('ul', { class: 'tsc-summary__lines' }, lines) : null,
			el('div', { class: 'tsc-summary__total' }, [el('span', { text: 'Total' }), el('strong', { text: money(total) })]),
			el('p', { class: 'tsc-summary__vat', text: 'Prețuri cu TVA inclus. Transportul se calculează în coș.' }),
			status,
			infos.length ? el('ul', { class: 'tsc-summary__info' }, infos) : null,
			assembly,
			form
		].concat(extra));
	}

	function render() {
		var problems = checks(state.selected);
		var toolbar = (selectedCount() || state.assembly) ? el('div', { class: 'tsc-toolbar' }, [
			el('span', { class: 'tsc-toolbar__count', text: selectedCount() + ' din ' + CFG.slots.length + ' componente alese' }),
			el('button', { type: 'button', class: 'tsc-btn tsc-btn--ghost tsc-btn--danger tsc-btn--sm tsc-clear', html: TRASH + '<span>Elimină tot</span>', onclick: clearAll })
		]) : null;
		var slots = el('div', { class: 'tsc-slots' }, [toolbar].concat(CFG.slots.map(function (def) { return renderSlot(def, problems); })));
		var summary = renderSummary(problems);

		var total = 0;
		Object.keys(state.selected).forEach(function (k) { total += state.selected[k].price; });
		if (CFG.assembly && state.assembly) { total += CFG.assembly.price; }
		var mbar = el('div', { class: 'tsc-mbar' }, [
			el('div', {}, [el('span', { text: 'Total' }), el('strong', { text: money(total) })]),
			el('button', { type: 'button', class: 'tsc-btn tsc-btn--primary', text: 'Vezi rezumatul', onclick: function () { summary.scrollIntoView({ behavior: 'smooth', block: 'start' }); } })
		]);

		app.innerHTML = '';
		app.appendChild(el('div', { class: 'tsc-layout' }, [slots, summary]));
		app.appendChild(mbar);
	}

	/* ------------------------------------------------------------------ *
	 * Fereastra de alegere
	 * ------------------------------------------------------------------ */

	var modal;
	var lastFocus;

	function buildModal() {
		modal = el('div', { class: 'tsc-modal', hidden: true, role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'tsc-modal-title' });
		modal.innerHTML =
			'<div class="tsc-modal__backdrop" data-close></div>' +
			'<div class="tsc-modal__panel">' +
			'<div class="tsc-modal__head"><h2 id="tsc-modal-title" class="tsc-modal__title"></h2>' +
			'<button type="button" class="tsc-modal__close" data-close aria-label="Închide">×</button></div>' +
			'<div class="tsc-modal__tools">' +
			'<input type="search" class="tsc-modal__search" placeholder="Caută după nume, model…" aria-label="Caută">' +
			'<label class="tsc-modal__toggle"><input type="checkbox" class="tsc-modal__all"> <span>Arată și produsele incompatibile</span></label>' +
			'</div>' +
			'<div class="tsc-modal__list" tabindex="-1"></div>' +
			'</div>';
		document.body.appendChild(modal);

		modal.addEventListener('click', function (e) { if (e.target.hasAttribute('data-close')) { closeModal(); } });
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) { closeModal(); } });

		var timer;
		modal.querySelector('.tsc-modal__search').addEventListener('input', function (e) {
			clearTimeout(timer);
			var value = e.target.value.trim();
			timer = setTimeout(function () { state.modal.search = value; fillModal(); }, 300);
		});
		modal.querySelector('.tsc-modal__all').addEventListener('change', function (e) {
			state.modal.showAll = e.target.checked;
			fillModal();
		});
	}

	function openModal(slot) {
		if (!modal) { buildModal(); }
		lastFocus = document.activeElement;
		state.modal.slot = slot;
		state.modal.search = '';
		modal.querySelector('.tsc-modal__search').value = '';
		modal.querySelector('.tsc-modal__title').textContent = 'Alege ' + lowerFirst(slotDef(slot).label);
		modal.hidden = false;
		document.documentElement.classList.add('tsc-lock');
		modal.querySelector('.tsc-modal__search').focus();
		fillModal();
	}

	function closeModal() {
		modal.hidden = true;
		document.documentElement.classList.remove('tsc-lock');
		if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
	}

	function fillModal() {
		var list = modal.querySelector('.tsc-modal__list');
		var slot = state.modal.slot;
		list.innerHTML = '<p class="tsc-modal__empty">Se încarcă produsele…</p>';

		loadSlot(slot, state.modal.search).then(function (items) {
			if (state.modal.slot !== slot) { return; }
			var rows = items.map(function (p) { return { p: p, problems: candidateProblems(slot, p) }; });
			var ok = rows.filter(function (r) { return !r.problems.length; });
			var bad = rows.filter(function (r) { return r.problems.length; });
			var shown = state.modal.showAll ? ok.concat(bad) : ok;

			list.innerHTML = '';
			if (!items.length) {
				list.appendChild(el('p', { class: 'tsc-modal__empty', text: state.modal.search ? 'Niciun produs găsit pentru „' + state.modal.search + '”.' : 'Nu există încă produse disponibile în această categorie.' }));
				return;
			}
			if (!shown.length) {
				list.appendChild(el('p', { class: 'tsc-modal__empty', text: 'Niciun produs compatibil cu componentele alese. Bifați „Arată și produsele incompatibile” sau schimbați o componentă aleasă anterior.' }));
				return;
			}
			if (bad.length && !state.modal.showAll) {
				list.appendChild(el('p', { class: 'tsc-modal__note', text: ok.length + ' compatibile · ' + bad.length + ' ascunse (incompatibile)' }));
			}
			shown.forEach(function (r) {
				var p = r.p;
				var current = state.selected[slot] && state.selected[slot].id === p.id;
				list.appendChild(el('div', { class: 'tsc-item' + (r.problems.length ? ' is-bad' : '') + (current ? ' is-current' : '') }, [
					el('img', { class: 'tsc-item__img', src: p.image, alt: '', loading: 'lazy', width: '64', height: '64' }),
					el('div', { class: 'tsc-item__info' }, [
						el('span', { class: 'tsc-item__name', text: p.name }),
						chips(p.specs),
						r.problems.length ? el('span', { class: 'tsc-item__why', text: r.problems[0].msg }) : stockBadge(p.stock)
					]),
					el('div', { class: 'tsc-item__side' }, [
						el('span', { class: 'tsc-item__price', text: money(p.price) }),
						el('button', {
							type: 'button',
							class: 'tsc-btn ' + (r.problems.length ? 'tsc-btn--ghost' : 'tsc-btn--primary') + ' tsc-btn--sm',
							disabled: r.problems.length ? true : null,
							text: current ? 'Ales' : (r.problems.length ? 'Incompatibil' : 'Alege'),
							onclick: function () { state.selected[slot] = p; save(); render(); closeModal(); }
						})
					])
				]));
			});
		}).catch(function () {
			list.innerHTML = '';
			list.appendChild(el('p', { class: 'tsc-modal__empty', text: 'Produsele nu au putut fi încărcate. Reîncercați peste câteva secunde.' }));
		});
	}

	/* ------------------------------------------------------------------ *
	 * Partajare
	 * ------------------------------------------------------------------ */

	function configLink() {
		var url = new URL(window.location.href);
		url.hash = '';
		url.searchParams.set('config', configParam());
		return url.toString();
	}

	function shareText(channel) {
		var lines = ['Bună ziua! Vă rog să verificați această configurație:'];
		var total = 0;
		CFG.slots.forEach(function (def) {
			var p = state.selected[def.key];
			if (p) { total += p.price; lines.push('• ' + def.label + ': ' + p.name + ' – ' + money(p.price)); }
		});
		lines.push('Total: ' + money(total));
		lines.push(configLink());
		var text = lines.join('\n');
		if (channel === 'whatsapp') {
			return CFG.whatsapp.split('?')[0] + '?text=' + encodeURIComponent(text);
		}
		return 'mailto:' + CFG.email + '?subject=' + encodeURIComponent('Verificare configurație PC') + '&body=' + encodeURIComponent(text);
	}

	function copyLink(e) {
		var btn = e.currentTarget;
		var link = configLink();
		var done = function () { btn.textContent = 'Link copiat ✓'; setTimeout(function () { btn.textContent = 'Copiază link-ul configurației'; }, 2000); };
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(link).then(done, function () { window.prompt('Copiați link-ul:', link); });
		} else {
			window.prompt('Copiați link-ul:', link);
		}
	}

	/* ------------------------------------------------------------------ */

	restore().then(render, render);
})();
