<?php
/**
 * „Recomandate acum” de pe pagina principală: mereu același număr de produse (4 implicit),
 * alese din cele mai populare, cu posibilitatea să le alegeți dumneavoastră.
 *
 * Ordinea de alegere (primele N câștigă):
 *   1. produsele în stoc (un produs epuizat nu stă pe prima pagină cât există alternative);
 *   2. cele marcate de dumneavoastră („Pe prima pagină” în Tech Store → Produse sau steluța ★ din
 *      WooCommerce → Produse), doar în modul „Cele marcate de mine + completare automată”;
 *   3. cele cu poză;
 *   4. cele mai vândute (meta WooCommerce `total_sales`);
 *   5. cele mai noi.
 * Dacă sunt prea puține produse cu poză, se completează cu cele fără poză, ca să rămână mereu N.
 *
 * Rezultatul se păstrează o oră și se recalculează imediat când un produs se salvează sau când
 * se schimbă o comandă (popularitatea). Pagina principală se golește din cache-ul LiteSpeed.
 *
 * Shortcode: [techstore_featured columns="4" limit="4"]
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Alege produsele (funcție pură, fără WordPress, ca să poată fi testată).
 *
 * @param array<int, array{id:int, instock:bool, manual:bool, image:bool, sales:int, date:int}> $rows Candidații.
 * @param string $mode  „manual” (cele marcate + completare automată) sau „auto”.
 * @param int    $count Câte produse.
 * @return int[] ID-urile, în ordinea afișării.
 */
function techstore_featured_rank( $rows, $mode, $count ) {
	$count = max( 1, (int) $count );
	$use   = 'auto' !== $mode;
	usort(
		$rows,
		static function ( $a, $b ) use ( $use ) {
			foreach ( array( 'instock', 'manual', 'image' ) as $key ) {
				$x = ( 'manual' === $key && ! $use ) ? false : (bool) $a[ $key ];
				$y = ( 'manual' === $key && ! $use ) ? false : (bool) $b[ $key ];
				if ( $x !== $y ) {
					return $x ? -1 : 1;
				}
			}
			if ( $a['sales'] !== $b['sales'] ) {
				return $b['sales'] <=> $a['sales'];
			}
			if ( $a['date'] !== $b['date'] ) {
				return $b['date'] <=> $a['date'];
			}
			return $b['id'] <=> $a['id'];
		}
	);
	return array_map( 'intval', array_slice( array_column( $rows, 'id' ), 0, $count ) );
}

/**
 * Produsele de pe prima pagină.
 *
 * @param int|null $count Câte (implicit: setarea „home_featured_count”).
 * @return int[]
 */
function techstore_featured_ids( $count = null ) {
	if ( ! function_exists( 'wc_get_featured_product_ids' ) ) {
		return array();
	}
	$count = $count ? max( 1, min( 12, (int) $count ) ) : max( 1, min( 12, (int) techstore_opt( 'home_featured_count' ) ) );
	$mode  = 'auto' === techstore_opt( 'home_featured_mode' ) ? 'auto' : 'manual';
	$key   = 'techstore_featured_' . md5( $mode . '|' . $count . '|' . (string) get_option( 'techstore_featured_ver', '0' ) );
	$saved = get_transient( $key );
	if ( is_array( $saved ) ) {
		return $saved;
	}

	$ids = get_posts(
		array(
			'post_type'        => 'product',
			'post_status'      => 'publish',
			'posts_per_page'   => 400,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => false,
			'tax_query'        => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'taxonomy' => 'product_visibility',
					'field'    => 'name',
					'terms'    => array( 'exclude-from-catalog' ),
					'operator' => 'NOT IN',
				),
			),
		)
	);
	if ( ! $ids ) {
		return array();
	}
	update_meta_cache( 'post', $ids );
	$manual = array_map( 'intval', (array) wc_get_featured_product_ids() );
	$rows   = array();
	foreach ( $ids as $id ) {
		$id     = (int) $id;
		$rows[] = array(
			'id'      => $id,
			'instock' => 'outofstock' !== get_post_meta( $id, '_stock_status', true ),
			'manual'  => in_array( $id, $manual, true ),
			'image'   => (bool) get_post_meta( $id, '_thumbnail_id', true ),
			'sales'   => (int) get_post_meta( $id, 'total_sales', true ),
			'date'    => (int) get_post_time( 'U', true, $id ),
		);
	}
	$result = techstore_featured_rank( $rows, $mode, $count );
	set_transient( $key, $result, HOUR_IN_SECONDS );
	return $result;
}

/**
 * Blocul conține secțiunea „Recomandate acum” (shortcode-ul, oricât de adânc)?
 *
 * @param array $block Bloc analizat (ca în parse_blocks).
 * @return bool
 */
function techstore_featured_block_has( $block ) {
	if ( false !== strpos( (string) ( $block['innerHTML'] ?? '' ), '[techstore_featured' ) ) {
		return true;
	}
	foreach ( (array) ( $block['innerBlocks'] ?? array() ) as $inner ) {
		if ( techstore_featured_block_has( (array) $inner ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Mută „Recomandate acum” imediat sub prima secțiune (hero) a paginii principale (funcție pură).
 *
 * Blocurile fără nume (spațiile dintre ele) nu se numără. Dacă secțiunea e deja a doua sau lipsește
 * hero-ul ori „Recomandate acum”, nu se schimbă nimic.
 *
 * @param array[] $blocks Blocurile de pe primul nivel (ca în parse_blocks).
 * @return array{0:array[],1:bool} Blocurile și dacă s-a schimbat ceva.
 */
function techstore_featured_move_after_hero( $blocks ) {
	$blocks = array_values( $blocks );
	$real   = array();
	foreach ( $blocks as $i => $b ) {
		if ( ! empty( $b['blockName'] ) ) {
			$real[] = $i;
		}
	}
	$hero = null;
	$feat = null;
	foreach ( $real as $pos => $i ) {
		$class = (string) ( $blocks[ $i ]['attrs']['className'] ?? '' );
		if ( null === $hero && in_array( 'ts-hero', preg_split( '/\s+/', $class ), true ) ) {
			$hero = $pos;
		}
		if ( null === $feat && techstore_featured_block_has( $blocks[ $i ] ) ) {
			$feat = $pos;
		}
	}
	if ( null === $hero || null === $feat || $feat === $hero + 1 || $feat < $hero ) {
		return array( $blocks, false );
	}
	$space = array( 'blockName' => null, 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => "\n\n", 'innerContent' => array( "\n\n" ) );
	$move  = $blocks[ $real[ $feat ] ];
	$out   = array();
	foreach ( $blocks as $i => $b ) {
		if ( $i === $real[ $feat ] ) {
			continue;
		}
		$out[] = $b;
		if ( $i === $real[ $hero ] ) {
			$out[] = $space;
			$out[] = $move;
			$out[] = $space;
		}
	}
	return array( $out, true );
}

add_shortcode( 'techstore_featured', 'techstore_featured_shortcode' );
/**
 * Lista de produse recomandate, cu același aspect ca [products].
 *
 * @param array $atts Atribute: columns (implicit 4), limit.
 * @return string
 */
function techstore_featured_shortcode( $atts ) {
	if ( ! function_exists( 'woocommerce_product_loop_start' ) ) {
		return '';
	}
	$atts = shortcode_atts( array( 'columns' => 4, 'limit' => 0 ), (array) $atts, 'techstore_featured' );
	$ids  = techstore_featured_ids( (int) $atts['limit'] );
	if ( ! $ids ) {
		return '';
	}
	$columns = max( 1, min( 6, (int) $atts['columns'] ) );
	$query   = new WP_Query(
		array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'post__in'            => $ids,
			'orderby'             => 'post__in',
			'posts_per_page'      => count( $ids ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
	if ( ! $query->have_posts() ) {
		return '';
	}
	ob_start();
	wc_set_loop_prop( 'columns', $columns );
	wc_set_loop_prop( 'name', 'techstore_featured' );
	echo '<div class="woocommerce columns-' . (int) $columns . ' ts-featured">';
	woocommerce_product_loop_start();
	while ( $query->have_posts() ) {
		$query->the_post();
		wc_get_template_part( 'content', 'product' );
	}
	woocommerce_product_loop_end();
	echo '</div>';
	wp_reset_postdata();
	wc_reset_loop();
	return (string) ob_get_clean();
}

/**
 * Selecția se recalculează: un produs s-a schimbat, a fost marcat ★, i s-a schimbat stocul sau a
 * crescut numărul de vânzări. Golește și pagina principală din cache-ul LiteSpeed.
 */
function techstore_featured_bust() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	update_option( 'techstore_featured_ver', (string) microtime( true ), false );
	$front = (int) get_option( 'page_on_front' );
	if ( $front ) {
		do_action( 'litespeed_purge_post', $front );
	}
}
add_action( 'woocommerce_update_product', 'techstore_featured_bust', 99 );
add_action( 'woocommerce_new_product', 'techstore_featured_bust', 99 );
add_action( 'woocommerce_product_set_stock_status', 'techstore_featured_bust', 99 );
add_action( 'woocommerce_order_status_processing', 'techstore_featured_bust', 99 );
add_action( 'woocommerce_order_status_completed', 'techstore_featured_bust', 99 );
add_action( 'trashed_post', 'techstore_featured_bust', 99 );
add_action( 'untrashed_post', 'techstore_featured_bust', 99 );
