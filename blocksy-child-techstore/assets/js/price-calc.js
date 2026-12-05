/**
 * Calculatorul de preț (Tech Store → Calculator preț).
 * Aceeași formulă ca în inc/pricing.php și în foaia „Calculator preț” din Excel.
 * Procentele din formular sunt în %, în funcția calc() sunt fracții (0.21 = 21%).
 */
( function () {
	'use strict';

	function num( value, fallback ) {
		if ( value === null || value === undefined ) {
			return fallback;
		}
		var text = String( value ).trim().replace( /\s+/g, '' );
		if ( text === '' ) {
			return fallback;
		}
		if ( text.indexOf( ',' ) !== -1 && text.indexOf( '.' ) !== -1 ) {
			text = text.lastIndexOf( ',' ) > text.lastIndexOf( '.' ) ? text.replace( /\./g, '' ).replace( ',', '.' ) : text.replace( /,/g, '' );
		} else {
			text = text.replace( ',', '.' );
		}
		var n = parseFloat( text );
		return isFinite( n ) ? n : fallback;
	}

	function round2( x ) {
		return Math.round( ( x + Number.EPSILON ) * 100 ) / 100;
	}

	function roundup2( x ) {
		return Math.ceil( Number( ( x * 100 ).toFixed( 6 ) ) ) / 100;
	}

	function calc( i ) {
		var buy = Math.max( 0, num( i.buy, 0 ) );
		var stamp = Math.max( 0, num( i.stamp, 0 ) );
		var packaging = Math.max( 0, num( i.packaging, 0 ) );
		var transport = Math.max( 0, num( i.transport, 0 ) );
		var vat = Math.max( 0, num( i.vat, 0 ) );
		var discount = Math.min( 1, Math.max( 0, num( i.discount, 0 ) ) );
		var commission = Math.max( 0, num( i.commission, 0 ) );
		var reserve = Math.max( 0, num( i.reserve, 0 ) );
		var margin = Math.max( 0, num( i.margin, 0 ) );
		var markup = Math.max( 0, num( i.markup, 0 ) );
		var market = Math.max( 0, num( i.market, 0 ) );
		var mode = i.mode === 'markup' ? 'markup' : 'margin';
		var ending = i.ending === 'none' ? 'none' : '90';

		var variable = commission + reserve;
		var cost = round2( ( buy * ( 1 - discount ) + stamp ) * ( 1 + vat ) );
		var base = cost + packaging + transport;
		var out = { ok: false, cost: cost, breakeven: null, price_margin: null, price: null, contribution: null, margin: null, stamp_in_price: round2( stamp * ( 1 + vat ) ), at_market: null, verdict: 'none', error: '' };

		if ( buy <= 0 ) {
			out.error = 'no_buy';
			return out;
		}
		if ( 1 - variable <= 0 ) {
			out.error = 'rates_too_high';
			return out;
		}
		out.breakeven = roundup2( base / ( 1 - variable ) );

		var raw;
		if ( mode === 'markup' ) {
			raw = cost * markup;
		} else {
			if ( 1 - variable - margin <= 0 ) {
				out.error = 'margin_too_high';
				return out;
			}
			raw = roundup2( base / ( 1 - variable - margin ) );
		}
		out.price_margin = round2( raw );
		var price = ending === 'none' ? round2( raw ) : round2( Math.ceil( Number( Math.max( 0, raw - 0.9 ).toFixed( 6 ) ) ) + 0.9 );
		out.price = price;
		out.contribution = round2( price * ( 1 - variable ) - base );
		out.margin = price > 0 ? out.contribution / price : null;
		out.ok = true;
		if ( market > 0 ) {
			out.at_market = round2( market * ( 1 - variable ) - base );
			out.verdict = price <= market ? 'at_or_below' : 'above';
		}
		return out;
	}

	if ( typeof module !== 'undefined' && module.exports ) {
		module.exports = { calc: calc, num: num };
		return;
	}
	window.tsPriceCalc = { calc: calc, num: num, round2: round2 };

	/* ---- pagina din administrare ---- */
	var form = document.getElementById( 'ts-calc' );
	if ( ! form ) {
		return;
	}

	function field( name ) {
		var el = form.elements[ name ];
		return el ? el.value : '';
	}

	function fmt( n ) {
		return n === null || n === undefined || ! isFinite( n ) ? '–' : n.toFixed( 2 ).replace( '.', ',' );
	}

	function set( id, text, cls ) {
		var el = document.getElementById( id );
		if ( ! el ) {
			return;
		}
		el.textContent = text;
		if ( cls !== undefined ) {
			el.className = 'ts-calc__value ' + cls;
		}
	}

	function run() {
		var mode = form.querySelector( 'input[name="mode"]:checked' );
		var r = calc( {
			buy: field( 'buy' ), stamp: field( 'stamp' ), packaging: field( 'packaging' ), transport: field( 'transport' ),
			vat: num( field( 'vat' ), 0 ) / 100, discount: num( field( 'discount' ), 0 ) / 100,
			commission: num( field( 'commission' ), 0 ) / 100, reserve: num( field( 'reserve' ), 0 ) / 100,
			margin: num( field( 'margin' ), 0 ) / 100, markup: field( 'markup' ), market: field( 'market' ),
			mode: mode ? mode.value : 'margin', ending: field( 'ending' )
		} );
		var msgs = window.tsCalcMessages || {};
		var err = document.getElementById( 'ts-calc-error' );
		err.textContent = r.error ? ( msgs[ r.error ] || r.error ) : '';
		err.hidden = ! r.error;

		set( 'ts-r-cost', fmt( r.cost ) );
		set( 'ts-r-breakeven', fmt( r.breakeven ) );
		set( 'ts-r-pricemargin', r.ok ? fmt( r.price_margin ) : '–' );
		set( 'ts-r-price', r.ok ? fmt( r.price ) : '–' );
		set( 'ts-r-contribution', r.ok ? fmt( r.contribution ) : '–' );
		set( 'ts-r-margin', r.ok && r.margin !== null ? ( r.margin * 100 ).toFixed( 1 ).replace( '.', ',' ) + '%' : '–' );
		set( 'ts-r-stamp', fmt( r.stamp_in_price ) );
		set( 'ts-r-atmarket', r.at_market === null ? '–' : fmt( r.at_market ) );
		set( 'ts-r-verdict', r.verdict === 'none' ? ( msgs.no_ref || '–' ) : ( r.verdict === 'above' ? ( msgs.above || '' ) : ( msgs.at_or_below || '' ) ) );

		var applyBtn = document.getElementById( 'ts-calc-apply' );
		if ( applyBtn ) {
			applyBtn.disabled = ! r.ok;
		}
		var markupRow = document.getElementById( 'ts-row-markup' );
		var marginRow = document.getElementById( 'ts-row-margin' );
		if ( markupRow && marginRow ) {
			markupRow.hidden = ! ( mode && mode.value === 'markup' );
			marginRow.hidden = mode && mode.value === 'markup';
		}
	}

	form.addEventListener( 'input', run );
	form.addEventListener( 'change', run );
	run();
}() );
