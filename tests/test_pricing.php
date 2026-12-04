<?php
/**
 * Teste pentru inc/pricing.php: formula trebuie să dea exact valorile din foaia „Calculator preț” (Excel).
 *
 * Rulare: php tests/test_pricing.php
 */

define( 'ABSPATH', __DIR__ );
require dirname( __DIR__ ) . '/blocksy-child-techstore/inc/pricing.php';

$failures = 0;
function check( $name, $ok, $info = '' ) {
	global $failures;
	if ( $ok ) {
		echo "ok   $name\n";
	} else {
		++$failures;
		echo "FAIL $name $info\n";
	}
}
function near( $a, $b, $eps = 0.0001 ) {
	return null !== $a && abs( $a - $b ) < $eps;
}

// Valorile implicite fără WordPress: TVA 21%, comision 2%, rezervă 2%, marjă 20%, ambalaj 3, ,90.
$d = techstore_price_defaults();
check( 'implicite: TVA 21%, comision 2%, rezervă 2%, marjă 20%', near( $d['vat'], 0.21 ) && near( $d['commission'], 0.02 ) && near( $d['reserve'], 0.02 ) && near( $d['margin'], 0.2 ) );

// Exemplul din Excel (celula B5:B14): un produs de test → 51,90 lei.
$r = techstore_price_calc( array( 'buy' => 29.62, 'stamp' => 0.12, 'packaging' => 3, 'market' => 47 ) );
check( 'exemplul 1: cost 35,99', near( $r['cost'], 35.99 ), (string) $r['cost'] );
check( 'exemplul 1: prag 40,62', near( $r['breakeven'], 40.62 ), (string) $r['breakeven'] );
check( 'exemplul 1: preț pentru marjă 51,31', near( $r['price_margin'], 51.31 ), (string) $r['price_margin'] );
check( 'exemplul 1: preț final 51,90', near( $r['price'], 51.9 ), (string) $r['price'] );
check( 'exemplul 1: contribuție 10,83', near( $r['contribution'], 10.83 ), (string) $r['contribution'] );
check( 'exemplul 1: marjă 20,87%', near( $r['margin'], 0.20867052, 0.00001 ) );
check( 'exemplul 1: timbru din preț 0,15', near( $r['stamp_in_price'], 0.15 ) );
check( 'exemplul 1: peste reper (47)', 'above' === $r['verdict'] );

// Toate cele 25 de rânduri din tabelul automat (achiziție, timbru, ambalaj => preț final, contribuție).
$cases = array(
	array( 29.03, 0, 2, 48.9, 9.81 ), array( 48.06, 0, 2, 79.9, 16.55 ), array( 43.38, 0, 2, 71.9, 14.53 ),
	array( 29.62, 0.12, 3, 51.9, 10.83 ), array( 52.14, 0.12, 3, 87.9, 18.15 ), array( 51.13, 0.6, 3, 86.9, 17.83 ),
	array( 37.67, 0.12, 3, 64.9, 13.57 ), array( 35.78, 0.12, 3, 61.9, 12.98 ), array( 28.77, 0.12, 3, 50.9, 10.9 ),
	array( 32.05, 0.07, 2, 53.9, 10.87 ), array( 30.16, 0.07, 2, 50.9, 10.28 ), array( 91.04, 0.6, 4, 151.9, 30.94 ),
	array( 103.49, 0.6, 4, 171.9, 35.07 ), array( 77.08, 0.07, 3, 126.9, 25.47 ), array( 24.82, 0, 2, 42.9, 9.15 ),
	array( 79.09, 0, 2, 128.9, 26.04 ), array( 30.5, 0, 2, 51.9, 10.91 ), array( 11.06, 0, 2, 20.9, 4.68 ),
	array( 101.52, 0.07, 3, 165.9, 33.34 ), array( 303.42, 0.6, 4, 489.9, 98.44 ), array( 145.96, 0, 3, 236.9, 47.81 ),
);
$bad = array();
foreach ( $cases as $c ) {
	$x = techstore_price_calc( array( 'buy' => $c[0], 'stamp' => $c[1], 'packaging' => $c[2] ) );
	if ( ! near( $x['price'], $c[3] ) || ! near( $x['contribution'], $c[4] ) ) {
		$bad[] = $c[0] . ' => ' . $x['price'] . '/' . $x['contribution'] . ' (aștept ' . $c[3] . '/' . $c[4] . ')';
	}
}
check( count( $cases ) . ' rânduri din Excel dau același preț și aceeași contribuție', ! $bad, implode( '; ', $bad ) );

// Discount, transport și marjă diferită.
$r = techstore_price_calc( array( 'buy' => 100, 'discount' => 0.1, 'stamp' => 0, 'packaging' => 2, 'transport' => 5, 'margin' => 0.15, 'ending' => 'none' ) );
check( 'discount: cost = 100 × 0,9 × 1,21 = 108,90', near( $r['cost'], 108.9 ), (string) $r['cost'] );
check( 'fără ,90: prețul e cel calculat', near( $r['price'], techstore_roundup2( ( 108.9 + 7 ) / ( 1 - 0.04 - 0.15 ) ) ), (string) $r['price'] );

// Mod adaos (× 1,5).
$r = techstore_price_calc( array( 'buy' => 29.03, 'packaging' => 2, 'mode' => 'markup', 'markup' => 1.5 ) );
check( 'mod adaos 50%: 35,13 × 1,5 = 52,70 → 52,90', near( $r['price'], 52.9 ), (string) $r['price'] );

// Erori.
check( 'fără preț de achiziție: nu calculează', ! techstore_price_calc( array( 'buy' => 0 ) )['ok'] );
check( 'comision + rezervă ≥ 100%: eroare', 'rates_too_high' === techstore_price_calc( array( 'buy' => 10, 'commission' => 0.6, 'reserve' => 0.5 ) )['error'] );
check( 'marjă prea mare: eroare', 'margin_too_high' === techstore_price_calc( array( 'buy' => 10, 'margin' => 0.97 ) )['error'] );

// ROUNDUP fără zgomot de virgulă mobilă.
check( 'roundup2(1.1) = 1,10', near( techstore_roundup2( 1.1 ), 1.1 ) );
check( 'roundup2(48.851) = 48,86', near( techstore_roundup2( 48.851 ), 48.86 ) );

// Marja la un preț dat (pagina Produse).
$m = techstore_price_margin_at( 47.9, array( 'buy' => 29.03, 'packaging' => 2 ) );
check( 'marjă la 47,90: contribuție 8,85 (ca în Excel)', near( $m['contribution'], 8.85 ), (string) $m['contribution'] );

echo $failures ? "\n$failures EȘECURI\n" : "\nALL PASSED\n";
exit( $failures ? 1 : 0 );
