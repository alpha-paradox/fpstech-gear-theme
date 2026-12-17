<?php
/**
 * Teste pentru „Recomandate acum” (inc/featured.php): alegerea produselor de pe prima pagină.
 * Fără WordPress, cu simulări minime.
 *
 * Rulare: php tests/test_featured.php
 */

define( 'ABSPATH', __DIR__ );
$GLOBALS['hooks'] = array();
function add_action( $tag, $fn, $prio = 10, $args = 1 ) { $GLOBALS['hooks'][ $tag ][] = $fn; }
function add_shortcode( $tag, $fn ) { $GLOBALS['hooks']['shortcode:' . $tag][] = $fn; }

require dirname( __DIR__ ) . '/blocksy-child-techstore/inc/featured.php';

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
function row( $id, $o = array() ) {
	return array_merge( array( 'id' => $id, 'instock' => true, 'manual' => false, 'image' => true, 'sales' => 0, 'date' => 1000 + $id ), $o );
}

// Cele mai vândute, cu poză, în stoc.
$rows = array( row( 1, array( 'sales' => 5 ) ), row( 2, array( 'sales' => 9 ) ), row( 3, array( 'sales' => 1 ) ), row( 4, array( 'sales' => 7 ) ), row( 5, array( 'sales' => 3 ) ) );
same( 'cele mai vândute primele', techstore_featured_rank( $rows, 'auto', 4 ), array( 2, 4, 1, 5 ) );
same( 'mereu exact N produse', count( techstore_featured_rank( $rows, 'auto', 4 ) ), 4 );

// Fără vânzări: cele mai noi.
$rows = array( row( 1 ), row( 2 ), row( 3 ), row( 4 ), row( 5 ) );
same( 'fără vânzări: cele mai noi', techstore_featured_rank( $rows, 'auto', 4 ), array( 5, 4, 3, 2 ) );

// Poza contează mai mult decât vânzările; cele fără poză completează doar la nevoie.
$rows = array( row( 1, array( 'image' => false, 'sales' => 99 ) ), row( 2, array( 'sales' => 1 ) ), row( 3, array( 'sales' => 2 ) ), row( 4, array( 'image' => false ) ) );
same( 'cu poză înaintea celor fără, chiar dacă se vând mai puțin', techstore_featured_rank( $rows, 'auto', 3 ), array( 3, 2, 1 ) );
same( 'puține cu poză: se completează până la N', techstore_featured_rank( $rows, 'auto', 4 ), array( 3, 2, 1, 4 ) );

// Epuizatele sunt ultimele.
$rows = array( row( 1, array( 'instock' => false, 'sales' => 50 ) ), row( 2, array( 'sales' => 1 ) ), row( 3 ), row( 4 ), row( 5 ) );
same( 'epuizatele nu intră cât există alternative', in_array( 1, techstore_featured_rank( $rows, 'auto', 4 ), true ), false );
same( 'dacă sunt prea puține în stoc, epuizatele completează', count( techstore_featured_rank( array( row( 1, array( 'instock' => false ) ), row( 2 ) ), 'auto', 4 ) ), 2 );

// Marcate de proprietar.
$rows = array( row( 1, array( 'sales' => 9 ) ), row( 2, array( 'sales' => 8 ) ), row( 3, array( 'manual' => true ) ), row( 4, array( 'manual' => true, 'image' => false ) ), row( 5, array( 'sales' => 7 ) ) );
same( 'mod manual: cele marcate (în stoc) primele, restul după popularitate', techstore_featured_rank( $rows, 'manual', 4 ), array( 3, 4, 1, 2 ) );
same( 'mod automat ignoră marcajele', techstore_featured_rank( $rows, 'auto', 4 ), array( 1, 2, 5, 3 ) );
$rows = array( row( 1, array( 'manual' => true, 'instock' => false ) ), row( 2, array( 'sales' => 4 ) ), row( 3, array( 'sales' => 2 ) ) );
same( 'marcat dar epuizat nu trece înaintea celor în stoc', techstore_featured_rank( $rows, 'manual', 2 ), array( 2, 3 ) );

// Mutarea „Recomandate acum” sub hero.
function blk( $name, $class = '', $html = '', $inner = array() ) {
	return array( 'blockName' => $name, 'attrs' => $class ? array( 'className' => $class ) : array(), 'innerBlocks' => $inner, 'innerHTML' => $html, 'innerContent' => array( $html ) );
}
function gap() { return blk( null, '', "\n\n" ); }
function names( $blocks ) {
	return array_values( array_filter( array_map( static function ( $b ) {
		if ( empty( $b['blockName'] ) ) {
			return null;
		}
		return $b['attrs']['className'] ?? $b['blockName'];
	}, $blocks ) ) );
}
$feat  = blk( 'core/group', 'ts-section', '<div></div>', array( blk( 'core/group', 'ts-section__head' ), blk( 'core/shortcode', '', "\n[techstore_featured columns=\"4\"]\n" ) ) );
$page  = array( blk( 'core/group', 'ts-hero' ), gap(), blk( 'core/group', 'ts-trust-strip' ), gap(), blk( 'core/group', 'ts-cat' ), gap(), $feat, gap(), blk( 'core/group', 'ts-banner' ) );
list( $moved, $changed ) = techstore_featured_move_after_hero( $page );
same( 'recomandate se mută imediat sub hero', names( $moved ), array( 'ts-hero', 'ts-section', 'ts-trust-strip', 'ts-cat', 'ts-banner' ) );
same( 'mutarea se raportează', $changed, true );
same( 'între secțiuni rămân spații (conținut valid)', array_slice( array_map( static function ( $b ) { return $b['blockName']; }, $moved ), 0, 4 ), array( 'core/group', null, 'core/group', null ) );
list( $again, $changed2 ) = techstore_featured_move_after_hero( $moved );
same( 'a doua rulare nu mai schimbă nimic', array( $changed2, names( $again ) ), array( false, names( $moved ) ) );
list( , $c3 ) = techstore_featured_move_after_hero( array( blk( 'core/group', 'ts-trust-strip' ), $feat ) );
same( 'fără hero: neschimbat', $c3, false );
list( , $c4 ) = techstore_featured_move_after_hero( array( blk( 'core/group', 'ts-hero' ), blk( 'core/group', 'ts-cat' ) ) );
same( 'fără recomandate: neschimbat', $c4, false );
list( $before, $c5 ) = techstore_featured_move_after_hero( array( $feat, gap(), blk( 'core/group', 'ts-hero' ) ) );
same( 'recomandate deja înaintea hero-ului (alegerea clientului): neschimbat', array( $c5, names( $before ) ), array( false, array( 'ts-section', 'ts-hero' ) ) );
list( , $c6 ) = techstore_featured_move_after_hero( array( blk( 'core/group', 'ts-hero ts-hero--x' ), gap(), $feat ) );
same( 'recomandate deja a doua (cu spații între): neschimbat', $c6, false );

same( 'N minim 1', count( techstore_featured_rank( array( row( 1 ), row( 2 ) ), 'auto', 0 ) ), 1 );
same( 'listă goală', techstore_featured_rank( array(), 'auto', 4 ), array() );
same( 'shortcode înregistrat', isset( $GLOBALS['hooks']['shortcode:techstore_featured'] ), true );
same( 'golire la salvarea produsului și la comenzi', isset( $GLOBALS['hooks']['woocommerce_update_product'], $GLOBALS['hooks']['woocommerce_order_status_processing'], $GLOBALS['hooks']['woocommerce_product_set_stock_status'] ), true );

echo $fail ? "\n$fail TESTE ESUATE\n" : "\nALL PASSED\n";
exit( $fail ? 1 : 0 );
