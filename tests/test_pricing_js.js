// Calculatorul din browser (assets/js/price-calc.js) trebuie să dea aceleași valori ca Excel și ca inc/pricing.php.
// Rulare: node tests/test_pricing_js.js
const { calc, num } = require( '../blocksy-child-techstore/assets/js/price-calc.js' );
let fail = 0;
function check( name, ok, info ) { if ( ok ) { console.log( 'ok   ' + name ); } else { fail++; console.log( 'FAIL ' + name + ' ' + ( info || '' ) ); } }
const base = { vat: 0.21, commission: 0.02, reserve: 0.02, margin: 0.2, ending: '90', mode: 'margin' };
const cases = [
	[ 29.03, 0, 2, 48.9, 9.81 ], [ 48.06, 0, 2, 79.9, 16.55 ], [ 43.38, 0, 2, 71.9, 14.53 ], [ 29.62, 0.12, 3, 51.9, 10.83 ],
	[ 52.14, 0.12, 3, 87.9, 18.15 ], [ 51.13, 0.6, 3, 86.9, 17.83 ], [ 37.67, 0.12, 3, 64.9, 13.57 ], [ 35.78, 0.12, 3, 61.9, 12.98 ],
	[ 28.77, 0.12, 3, 50.9, 10.9 ], [ 32.05, 0.07, 2, 53.9, 10.87 ], [ 30.16, 0.07, 2, 50.9, 10.28 ], [ 91.04, 0.6, 4, 151.9, 30.94 ],
	[ 103.49, 0.6, 4, 171.9, 35.07 ], [ 77.08, 0.07, 3, 126.9, 25.47 ], [ 24.82, 0, 2, 42.9, 9.15 ], [ 79.09, 0, 2, 128.9, 26.04 ],
	[ 30.5, 0, 2, 51.9, 10.91 ], [ 11.06, 0, 2, 20.9, 4.68 ], [ 101.52, 0.07, 3, 165.9, 33.34 ], [ 303.42, 0.6, 4, 489.9, 98.44 ], [ 145.96, 0, 3, 236.9, 47.81 ],
];
const bad = [];
for ( const c of cases ) {
	const r = calc( Object.assign( {}, base, { buy: c[0], stamp: c[1], packaging: c[2] } ) );
	if ( Math.abs( r.price - c[3] ) > 1e-4 || Math.abs( r.contribution - c[4] ) > 1e-4 ) { bad.push( c[0] + ' => ' + r.price + '/' + r.contribution ); }
}
check( cases.length + ' rânduri din Excel (JS)', ! bad.length, bad.join( '; ' ) );
const r = calc( Object.assign( {}, base, { buy: 29.62, stamp: 0.12, packaging: 3, market: 47 } ) );
check( 'exemplul 1: cost 35,99 / prag 40,62 / 51,31 / 51,90', r.cost === 35.99 && r.breakeven === 40.62 && r.price_margin === 51.31 && r.price === 51.9 );
check( 'peste reper', r.verdict === 'above' );
check( 'mod adaos 1,5', calc( Object.assign( {}, base, { buy: 29.03, packaging: 2, mode: 'markup', markup: 1.5 } ) ).price === 52.9 );
check( 'fără preț de achiziție', calc( Object.assign( {}, base, { buy: 0 } ) ).error === 'no_buy' );
check( 'număr cu virgulă și cu mii', num( '1.299,90', 0 ) === 1299.9 && num( '47,9', 0 ) === 47.9 && num( '', 5 ) === 5 );
process.exit( fail ? 1 : 0 );
