<?php
/**
 * Teste pentru inc/performance.php (font neblocant, cart-fragments doar cu produse în coș).
 * Fără WordPress, cu simulări minime.
 *
 * Rulare: php tests/test_performance.php
 */

define( 'ABSPATH', __DIR__ );
function add_action( $tag, $fn, $prio = 10, $args = 1 ) {}
function add_filter( $tag, $fn, $prio = 10, $args = 1 ) {}

require dirname( __DIR__ ) . '/blocksy-child-techstore/inc/performance.php';

$fail = 0;
function same( $name, $got, $want ) {
	global $fail;
	if ( $got === $want ) {
		echo "ok   $name\n";
	} else {
		$fail++;
		echo "FAIL $name [got=" . json_encode( $got ) . ' want=' . json_encode( $want ) . "]\n";
	}
}

$tag  = "<link rel='stylesheet' id='techstore-font-css' href='https://fonts.googleapis.com/css2?family=Inter' media='all' />\n";
$want = "<link rel='stylesheet' id='techstore-font-css' href='https://fonts.googleapis.com/css2?family=Inter' media=\"print\" onload=\"this.media='all';this.onload=null\"><noscript><link rel='stylesheet' id='techstore-font-css' href='https://fonts.googleapis.com/css2?family=Inter' media='all' /></noscript>\n";
same( 'font: neblocant + noscript', techstore_perf_async_style( $tag ), $want );
same( 'font: a doua trecere nu schimbă', techstore_perf_async_style( $want ), $want );
same( 'font: fără media', techstore_perf_async_style( '<link rel="stylesheet" href="a.css">' ), '<link rel="stylesheet" href="a.css" media="print" onload="this.media=\'all\';this.onload=null"><noscript><link rel="stylesheet" href="a.css"></noscript>' );
same( 'font: alt <link> neschimbat', techstore_perf_async_style( '<link rel="preload" href="a.css">' ), '<link rel="preload" href="a.css">' );

same( 'coș: gol, pagină obișnuită -> fără script', techstore_perf_needs_fragments( false, array() ), false );
same( 'coș: pagina Coș -> cu script', techstore_perf_needs_fragments( true, array() ), true );
same( 'coș: are produse -> cu script', techstore_perf_needs_fragments( false, array( 'woocommerce_items_in_cart' => '1' ) ), true );
same( 'coș: hash -> cu script', techstore_perf_needs_fragments( false, array( 'woocommerce_cart_hash' => 'abc' ) ), true );
same( 'coș: alte cookie-uri -> fără script', techstore_perf_needs_fragments( false, array( 'wp_lang' => 'ro' ) ), false );

echo $fail ? "\n$fail teste au eșuat\n" : "\nToate testele au trecut\n";
exit( $fail ? 1 : 0 );
