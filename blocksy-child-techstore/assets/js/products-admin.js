/**
 * Tech Store → Produse: tabelul de gestiune.
 *  - recalculează pe loc costul, marja și „cât se mai poate adăuga” când se schimbă un număr;
 *  - trimite la salvare doar rândurile modificate (și nu depășește max_input_vars din PHP);
 *  - „Ecran complet”: ecranul browserului când se poate, altfel un strat peste administrare.
 */
( function () {
	'use strict';

	var cfg = window.tsProducts || { rates: {}, msg: {} };
	var pc = window.tsPriceCalc;
	var wrap = document.getElementById( 'ts-products-wrap' );
	if ( ! wrap ) {
		return;
	}
	var msg = cfg.msg || {};
	var rates = cfg.rates || {};
	var STORE = 'tsProductsFull';

	function safeGet() {
		try {
			return window.sessionStorage.getItem( STORE );
		} catch ( e ) {
			return null;
		}
	}
	function safeSet( value ) {
		try {
			if ( value ) {
				window.sessionStorage.setItem( STORE, '1' );
			} else {
				window.sessionStorage.removeItem( STORE );
			}
		} catch ( e ) { /* fără stocare: nu e grav */ }
	}

	/* ---- ecran complet ---- */
	var button = document.getElementById( 'ts-products-full' );

	function setFull( on, useApi ) {
		wrap.classList.toggle( 'is-full', on );
		document.body.classList.toggle( 'ts-products-full', on );
		if ( button ) {
			button.textContent = on ? ( msg.exit || 'Exit' ) : ( msg.enter || 'Full screen' );
		}
		safeSet( on );
		if ( on && useApi && wrap.requestFullscreen ) {
			wrap.requestFullscreen().catch( function () { /* rămâne stratul peste pagină */ } );
		}
		if ( ! on && document.fullscreenElement && document.exitFullscreen ) {
			document.exitFullscreen().catch( function () {} );
		}
	}

	if ( button ) {
		button.addEventListener( 'click', function () {
			setFull( ! wrap.classList.contains( 'is-full' ), true );
		} );
	}
	document.addEventListener( 'fullscreenchange', function () {
		if ( ! document.fullscreenElement && wrap.classList.contains( 'is-full' ) ) {
			setFull( false, false );
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Escape' && wrap.classList.contains( 'is-full' ) ) {
			setFull( false, false );
		}
	} );
	if ( safeGet() ) {
		setFull( true, false ); // după „Salvează” se revine tot în ecran complet
	}

	/* ---- calcul pe rând ---- */
	function fmt( n ) {
		return n === null || n === undefined || ! isFinite( n ) ? '–' : n.toFixed( 2 ).replace( '.', ',' );
	}
	function val( row, key ) {
		var el = row.querySelector( '[data-f="' + key + '"]' );
		return el ? el.value : '';
	}

	function recompute( row ) {
		if ( ! pc ) {
			return;
		}
		var num = pc.num;
		var packaging = val( row, 'packaging' );
		var r = pc.calc( {
			buy: val( row, 'buy' ), stamp: val( row, 'stamp' ),
			packaging: packaging === '' ? rates.packaging : packaging,
			transport: row.getAttribute( 'data-transport' ),
			vat: rates.vat, commission: rates.commission, reserve: rates.reserve, margin: rates.margin,
			ending: rates.ending, market: val( row, 'market' )
		} );
		var sale = num( val( row, 'sale' ), 0 );
		var price = sale > 0 ? sale : num( val( row, 'regular' ), 0 );
		var hasBuy = num( val( row, 'buy' ), 0 ) > 0;
		var lei = ' ' + ( msg.lei || 'lei' );

		var costCell = row.querySelector( '.ts-cell-cost' );
		if ( costCell ) {
			costCell.textContent = hasBuy ? fmt( r.cost ) : '–';
		}

		var marginCell = row.querySelector( '.ts-cell-margin' );
		if ( marginCell ) {
			if ( hasBuy && price > 0 ) {
				var variable = ( rates.commission || 0 ) + ( rates.reserve || 0 );
				var base = r.cost + num( packaging === '' ? rates.packaging : packaging, 0 ) + num( row.getAttribute( 'data-transport' ), 0 );
				var contribution = pc.round2( price * ( 1 - variable ) - base );
				var margin = contribution / price;
				var level = margin < 0 ? 'bad' : ( margin < ( rates.margin || 0 ) - 0.02 ? 'low' : 'ok' );
				marginCell.innerHTML = '';
				var strong = document.createElement( 'span' );
				strong.className = 'ts-margin ts-margin--' + level;
				strong.textContent = ( margin * 100 ).toFixed( 1 ).replace( '.', ',' ) + '%';
				var small = document.createElement( 'small' );
				small.textContent = fmt( contribution ) + lei;
				marginCell.appendChild( strong );
				marginCell.appendChild( document.createElement( 'br' ) );
				marginCell.appendChild( small );
			} else {
				marginCell.textContent = '–';
			}
		}

		var roomCell = row.querySelector( '.ts-cell-room' );
		if ( roomCell ) {
			roomCell.innerHTML = '';
			var any = false;
			if ( price > 0 && r.ok ) {
				var diff = pc.round2( r.price - price );
				if ( diff > 0 ) {
					var b = document.createElement( 'strong' );
					b.textContent = '+' + fmt( diff ) + lei;
					roomCell.appendChild( b );
					roomCell.appendChild( document.createTextNode( ' ' + ( msg.to_target || '' ) ) );
				} else {
					roomCell.appendChild( document.createTextNode( msg.reached || '' ) );
				}
				roomCell.appendChild( document.createElement( 'br' ) );
				any = true;
			}
			var market = num( val( row, 'market' ), 0 );
			if ( price > 0 && market > 0 ) {
				var m = pc.round2( market - price );
				var s = document.createElement( 'small' );
				s.textContent = m >= 0 ? '+' + fmt( m ) + lei + ' ' + ( msg.to_market || '' ) : fmt( Math.abs( m ) ) + lei + ' ' + ( msg.over_market || '' );
				roomCell.appendChild( s );
				any = true;
			}
			if ( ! any ) {
				roomCell.textContent = '–';
			}
		}
	}

	var form = document.getElementById( 'ts-products-form' );
	if ( ! form ) {
		return;
	}

	/**
	 * „Stare stoc” și „Cantitate stoc” se mișcă împreună, ca să se vadă înainte de salvare ce se va scrie:
	 *  - Stoc epuizat / Precomandă → 0 bucăți; În stoc cu 0 bucăți → cantitatea se golește (nu se numără);
	 *  - o cantitate mai mare ca 0 → În stoc; 0 bucăți → Stoc epuizat (sau rămâne Precomandă).
	 */
	function syncStock( row, target ) {
		var status = row.querySelector( '[name$="[stock_status]"]' );
		var qty = row.querySelector( '[name$="[qty]"]' );
		if ( ! status || ! qty ) {
			return;
		}
		if ( target === status ) {
			if ( status.value === 'outofstock' || status.value === 'onbackorder' ) {
				qty.value = '0';
			} else if ( status.value === 'instock' && ( qty.value === '' || parseInt( qty.value, 10 ) <= 0 ) ) {
				qty.value = '';
			}
		} else if ( target === qty && qty.value !== '' ) {
			var n = parseInt( qty.value, 10 );
			if ( n > 0 ) {
				status.value = 'instock';
			} else if ( status.value === 'instock' ) {
				status.value = 'outofstock';
			}
		}
	}

	function onChange( e ) {
		var row = e.target.closest ? e.target.closest( 'tr[data-id]' ) : null;
		if ( ! row || ! e.target.name || e.target.name.indexOf( 'p[' ) !== 0 ) {
			return;
		}
		if ( e.type === 'change' ) {
			syncStock( row, e.target );
		}
		row.setAttribute( 'data-dirty', '1' );
		row.classList.add( 'ts-row-dirty' );
		recompute( row );
	}
	form.addEventListener( 'input', onChange );
	form.addEventListener( 'change', onChange );

	/* bifa din antet */
	var all = form.querySelector( '.ts-check-all' );
	if ( all ) {
		all.addEventListener( 'change', function () {
			form.querySelectorAll( 'input[name="sel[]"]' ).forEach( function ( box ) {
				box.checked = all.checked;
			} );
		} );
	}

	/* La salvare trimitem doar rândurile modificate; la acțiuni în masă, niciun câmp de rând. */
	form.addEventListener( 'submit', function ( e ) {
		var action = e.submitter && e.submitter.value ? e.submitter.value : 'save';
		var off = [];
		form.querySelectorAll( 'tr[data-id]' ).forEach( function ( row ) {
			if ( action !== 'save' || ! row.getAttribute( 'data-dirty' ) ) {
				row.querySelectorAll( '[name^="p["]' ).forEach( function ( el ) {
					if ( ! el.disabled ) {
						el.disabled = true;
						off.push( el );
					}
				} );
			}
		} );
		window.setTimeout( function () {
			off.forEach( function ( el ) {
				el.disabled = false;
			} );
		}, 0 );
	} );
}() );
