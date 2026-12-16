<?php
/**
 * Teste pentru filtrele din magazin (inc/filters.php): lista de categorii și filtrul „Doar produse în stoc”.
 * Fără WordPress, cu simulări minime.
 *
 * Rulare: php tests/test_filters.php
 */

define( 'ABSPATH', __DIR__ );

$GLOBALS['conditions'] = array();
$GLOBALS['terms']      = array();
$GLOBALS['get']        = array();

class WP_Term {
	public $term_id = 0;
	public $parent  = 0;
	public $name    = '';
	public $count   = 0;
	public function __construct( $id, $name, $parent = 0, $count = 0 ) {
		$this->term_id = $id;
		$this->name    = $name;
		$this->parent  = $parent;
		$this->count   = $count;
	}
}
class WP_Error {}

function add_action( $tag, $fn, $prio = 10, $args = 1 ) {}
function add_filter( $tag, $fn, $prio = 10, $args = 1 ) {}
function techstore_module_on( $k ) { return true; }
function techstore_t( $s ) { return $s; }
function taxonomy_exists( $t ) { return 'product_cat' === $t; }
function get_option( $k, $d = false ) { return 'default_product_cat' === $k ? 15 : $d; }
function is_wp_error( $v ) { return $v instanceof WP_Error; }
function is_product_category() { return ! empty( $GLOBALS['conditions']['cat'] ); }
function get_queried_object() { return $GLOBALS['conditions']['cat'] ?? null; }
function get_term_link( $t ) { return 'https://example.test/product-category/' . $t->term_id . '/'; }
function get_term_meta( $id, $k, $single = false ) { return $GLOBALS['conditions']['counts'][ $id ] ?? ''; }
function get_terms( $args ) {
	$out = array();
	foreach ( $GLOBALS['terms'] as $t ) {
		if ( in_array( $t->term_id, (array) ( $args['exclude'] ?? array() ), true ) ) {
			continue;
		}
		if ( isset( $args['parent'] ) && (int) $args['parent'] !== (int) $t->parent ) {
			continue;
		}
		if ( ! empty( $args['hide_empty'] ) && 0 === $t->count ) {
			continue;
		}
		$out[] = $t;
	}
	return $out;
}
function wc_get_product_ids_on_sale() { return array( 5, 6 ); }
function sanitize_key( $s ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $s ) ); }
function wp_unslash( $v ) { return $v; }

class FakeQuery {
	public $vars = array();
	public function get( $k ) { return $this->vars[ $k ] ?? array(); }
	public function set( $k, $v ) { $this->vars[ $k ] = $v; }
}

require dirname( __DIR__ ) . '/blocksy-child-techstore/inc/filters.php';

$fail = 0;
function same( $name, $got, $want ) {
	global $fail;
	if ( $got === $want ) {
		echo "ok   $name\n";
	} else {
		$fail++;
		echo "FAIL $name [got=" . var_export( $got, true ) . ' want=' . var_export( $want, true ) . "]\n";
	}
}
function check( $name, $cond ) { same( $name, (bool) $cond, true ); }

// Categorii: Componente PC (id 1) cu Ventilatoare (2) și Coolere (3); Periferice (4) cu Mouse (5);
// „Necategorizat” (15) e exclus; o categorie goală (6) nu apare.
$GLOBALS['terms'] = array(
	new WP_Term( 15, 'Necategorizat', 0, 4 ),
	new WP_Term( 1, 'Componente PC', 0, 21 ),
	new WP_Term( 2, 'Ventilatoare', 1, 9 ),
	new WP_Term( 3, 'Coolere', 1, 3 ),
	new WP_Term( 4, 'Periferice', 0, 4 ),
	new WP_Term( 5, 'Mouse', 4, 2 ),
	new WP_Term( 6, 'Goală', 1, 0 ),
);
$GLOBALS['conditions']['counts'] = array( 1 => '21' );

$opts = techstore_filter_category_options();
same( 'magazin: toate categoriile, subcategoriile după părinte', array_column( $opts, 'label' ), array( 'Componente PC', '– Ventilatoare', '– Coolere', 'Periferice', '– Mouse' ) );
same( 'magazin: „Necategorizat” și categoria goală nu apar', in_array( 'Necategorizat', array_column( $opts, 'label' ), true ) || in_array( '– Goală', array_column( $opts, 'label' ), true ), false );
same( 'magazin: numărul vine din numărătoarea WooCommerce, altfel din termen', array( $opts[0]['count'], $opts[1]['count'] ), array( 21, 9 ) );
check( 'magazin: nicio categorie nu e „activă”', ! in_array( true, array_column( $opts, 'on' ), true ) );
check( 'categoriile se pot urma (fără nofollow)', ! in_array( false, array_column( $opts, 'follow' ), true ) );
same( 'adresa e cea a categoriei', $opts[1]['url'], 'https://example.test/product-category/2/' );

$GLOBALS['conditions']['cat'] = $GLOBALS['terms'][1]; // Componente PC.
$opts = techstore_filter_category_options();
same( 'categorie cu subcategorii: doar subcategoriile', array_column( $opts, 'label' ), array( 'Ventilatoare', 'Coolere' ) );

$GLOBALS['conditions']['cat'] = $GLOBALS['terms'][2]; // Ventilatoare, fără subcategorii: surorile.
$opts = techstore_filter_category_options();
same( 'categorie fără subcategorii: categoriile surori', array_column( $opts, 'label' ), array( 'Ventilatoare', 'Coolere' ) );
same( 'categoria curentă e marcată', array_column( $opts, 'on' ), array( true, false ) );

$GLOBALS['conditions']['cat'] = $GLOBALS['terms'][5]; // Mouse: singura din Periferice.
check( 'categorie fără surori: o singură opțiune (filtrul nu se afișează, cere cel puțin 2)', 1 === count( techstore_filter_category_options() ) );

// „Doar produse în stoc”.
$_GET = array( 'ts_instock' => '1' );
$q    = new FakeQuery();
techstore_filters_query( $q );
same( 'în stoc: condiție pe _stock_status', $q->vars['meta_query'], array( array( 'key' => '_stock_status', 'value' => 'instock' ) ) );
$_GET = array();
$q    = new FakeQuery();
techstore_filters_query( $q );
same( 'fără parametru: interogarea nu se schimbă', $q->vars, array() );
$_GET = array( 'ts_instock' => '1', 'ts_stock' => 'supplier' );
$q    = new FakeQuery();
techstore_filters_query( $q );
same( 'în stoc + stoc furnizor: ambele condiții', count( $q->vars['meta_query'] ), 2 );
$_GET = array( 'ts_sale' => '1', 'ts_instock' => '1' );
$q    = new FakeQuery();
techstore_filters_query( $q );
same( 'în stoc + reduceri: ambele aplicate', array( count( $q->vars['meta_query'] ), $q->vars['post__in'] ), array( 1, array( 5, 6 ) ) );

echo $fail ? "\n$fail TESTE ESUATE\n" : "\nALL PASSED\n";
exit( $fail ? 1 : 0 );
