<?php
/**
 * Viteză (din 3.10.0).
 *
 *  - fontul Inter de la Google se încarcă fără să blocheze afișarea paginii (perf_font_async);
 *  - scriptul WooCommerce „cart-fragments” (o cerere /?wc-ajax=get_refreshed_fragments la fiecare pagină,
 *    care ocolește cache-ul LiteSpeed) se încarcă doar când coșul are produse (perf_cart_fragments).
 *
 * Ambele se opresc din Tech Store → Setări → Module și depanare.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'style_loader_tag', 'techstore_perf_font_tag', 10, 2 );
/**
 * Foaia de stil a fontului devine neblocantă: media="print" până se încarcă, apoi „all”.
 *
 * @param string $tag    Eticheta <link>.
 * @param string $handle Numele stilului.
 * @return string
 */
function techstore_perf_font_tag( $tag, $handle ) {
	if ( 'techstore-font' !== $handle || ! techstore_module_on( 'perf_font_async' ) || techstore_local_font_active() ) {
		return $tag;
	}
	return techstore_perf_async_style( $tag );
}

/**
 * Transformă un <link rel="stylesheet"> în varianta neblocantă (funcție pură, testabilă).
 *
 * @param string $tag Eticheta <link>.
 * @return string
 */
function techstore_perf_async_style( $tag ) {
	if ( false !== strpos( $tag, 'onload=' ) || ! preg_match( '/<link\b[^>]*rel=[\'"]stylesheet[\'"][^>]*>/', $tag, $link ) ) {
		return $tag;
	}
	$async = preg_replace( '/\smedia=([\'"])[^\'"]*\1/', '', $link[0] );
	$async = preg_replace( '/\s*\/?>$/', ' media="print" onload="this.media=\'all\';this.onload=null">', $async );
	return str_replace( $link[0], $async . '<noscript>' . $link[0] . '</noscript>', $tag );
}

add_filter( 'wp_resource_hints', 'techstore_perf_font_hints', 20, 2 );
/**
 * Conexiunea la fonts.googleapis.com se deschide din timp (cea la fonts.gstatic.com e în setup.php).
 *
 * @param array  $urls          Adrese.
 * @param string $relation_type Tipul.
 * @return array
 */
function techstore_perf_font_hints( $urls, $relation_type ) {
	if ( 'preconnect' === $relation_type && techstore_module_on( 'google_font' ) && techstore_module_on( 'perf_font_async' ) && ! techstore_local_font_active() ) {
		$urls[] = 'https://fonts.googleapis.com';
	}
	return $urls;
}

/**
 * E nevoie de „cart-fragments” pe pagina curentă? (funcție pură, testabilă)
 *
 * @param bool  $cart_page Pagina Coș sau Finalizare comandă.
 * @param array $cookies   Cookie-urile vizitatorului.
 * @return bool
 */
function techstore_perf_needs_fragments( $cart_page, $cookies ) {
	if ( $cart_page ) {
		return true;
	}
	return ! empty( $cookies['woocommerce_items_in_cart'] ) || ! empty( $cookies['woocommerce_cart_hash'] );
}

add_action( 'wp_enqueue_scripts', 'techstore_perf_cart_fragments', 99 );
/**
 * Coșul gol: fără scriptul care reîncarcă coșul la fiecare pagină.
 * La „Adaugă în coș” WooCommerce actualizează headerul din răspunsul aceleiași cereri (add-to-cart.js).
 * LiteSpeed poate servi însă paginile următoare din cache, cu headerul gol: pentru ele assets/js/main.js
 * (initCartRefresh) cere coșul o dată, doar dacă vizitatorul are produse (cookie-ul woocommerce_items_in_cart).
 */
function techstore_perf_cart_fragments() {
	if ( ! techstore_module_on( 'perf_cart_fragments' ) || ! function_exists( 'is_cart' ) ) {
		return;
	}
	if ( techstore_perf_needs_fragments( is_cart() || is_checkout(), $_COOKIE ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		return;
	}
	wp_dequeue_script( 'wc-cart-fragments' );
}
