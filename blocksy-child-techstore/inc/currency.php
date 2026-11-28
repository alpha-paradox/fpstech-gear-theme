<?php
/**
 * Monedă și prețuri: simbol personalizat, „,00” ascuns, text după preț,
 * preț aproximativ într-o a doua monedă (curs BNR automat sau manual).
 *
 * Moneda, poziția, separatorii și zecimalele sunt opțiunile WooCommerce
 * (sincronizate din panou), deci se aplică peste tot: coș, checkout, emailuri, facturi.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

const TECHSTORE_FX_OPTION = 'techstore_fx';
const TECHSTORE_FX_HOOK   = 'techstore_fx_refresh';
const TECHSTORE_BNR_URL   = 'https://www.bnr.ro/nbrfxrates.xml';

/* -------------------------------------------------------------------------
 * Simbol, zerouri, sufix
 * ---------------------------------------------------------------------- */

add_filter( 'woocommerce_currency_symbol', 'techstore_currency_symbol', 20, 2 );
/**
 * Simbolul afișat pentru moneda magazinului (ex. „lei” în loc de „RON”).
 *
 * @param string $symbol   Simbol implicit.
 * @param string $currency Codul monedei.
 * @return string
 */
function techstore_currency_symbol( $symbol, $currency ) {
	$custom = trim( (string) techstore_opt( 'currency_symbol' ) );
	if ( '' === $custom || techstore_opt( 'safe_mode' ) ) {
		return $symbol;
	}
	return $currency === get_option( 'woocommerce_currency' ) ? esc_html( $custom ) : $symbol;
}

add_filter(
	'woocommerce_price_trim_zeros',
	function ( $trim ) {
		return techstore_opt( 'trim_zeros' ) ? true : $trim;
	}
);

add_filter( 'woocommerce_get_price_suffix', 'techstore_price_suffix', 20, 2 );
/**
 * Text după preț (ex. „TVA inclus”), dacă WooCommerce nu afișează deja unul.
 *
 * @param string     $html    Sufix existent.
 * @param WC_Product $product Produs.
 * @return string
 */
function techstore_price_suffix( $html, $product ) {
	$suffix = trim( (string) techstore_opt( 'price_suffix' ) );
	if ( '' !== $html || '' === $suffix || is_admin() ) {
		return $html;
	}
	return ' <small class="woocommerce-price-suffix ts-price-suffix">' . esc_html( $suffix ) . '</small>';
}

/* -------------------------------------------------------------------------
 * A doua monedă
 * ---------------------------------------------------------------------- */

/**
 * Cursul folosit: câte unități din moneda magazinului face 1 unitate din a doua monedă.
 *
 * @return float 0 dacă nu există un curs valid.
 */
function techstore_fx_rate() {
	if ( 'manual' === techstore_opt( 'alt_rate_source' ) ) {
		return (float) techstore_opt( 'alt_rate_manual' );
	}
	if ( 'RON' !== get_option( 'woocommerce_currency' ) ) {
		return 0.0;
	}
	$fx  = get_option( TECHSTORE_FX_OPTION, array() );
	$alt = (string) techstore_opt( 'alt_currency' );
	return isset( $fx['rates'][ $alt ] ) ? (float) $fx['rates'][ $alt ] : 0.0;
}

/**
 * Prețul formatat în a doua monedă.
 *
 * @param float $amount Suma în moneda magazinului.
 * @return string Gol dacă nu se poate calcula.
 */
function techstore_alt_price( $amount ) {
	$rate = techstore_fx_rate();
	if ( $rate <= 0 || $amount <= 0 ) {
		return '';
	}
	$value    = $amount / $rate;
	$decimals = (int) techstore_opt( 'alt_decimals' );
	$number   = number_format( $value, $decimals, (string) get_option( 'woocommerce_price_decimal_sep', ',' ), (string) get_option( 'woocommerce_price_thousand_sep', '.' ) );
	$symbol   = (string) techstore_opt( 'alt_symbol' );
	return '≈ ' . $number . ( $symbol ? ' ' . $symbol : '' );
}

add_filter( 'woocommerce_get_price_html', 'techstore_append_alt_price', 30, 2 );
/**
 * Adaugă „≈ 529 €” sub preț pe pagina de produs (și pe carduri, dacă e bifat).
 *
 * @param string     $html    Prețul.
 * @param WC_Product $product Produs.
 * @return string
 */
function techstore_append_alt_price( $html, $product ) {
	if ( '' === $html || is_admin() || ! techstore_module_on( 'alt_currency_enabled' ) || ! $product instanceof WC_Product ) {
		return $html;
	}

	$is_main_product = is_product() && get_queried_object_id() === $product->get_id() && ! did_action( 'woocommerce_after_single_product_summary' );
	if ( ! $is_main_product && ! techstore_opt( 'alt_on_cards' ) ) {
		return $html;
	}

	$amount = $product->is_type( 'variable' ) ? (float) $product->get_variation_price( 'min', true ) : (float) wc_get_price_to_display( $product );
	$alt    = techstore_alt_price( $amount );
	if ( '' === $alt ) {
		return $html;
	}
	$prefix = $product->is_type( 'variable' ) ? __( 'de la', 'techstore' ) . ' ' : '';
	return $html . ' <span class="ts-price-alt">' . esc_html( $prefix . $alt ) . '</span>';
}

/* -------------------------------------------------------------------------
 * Cursul BNR
 * ---------------------------------------------------------------------- */

/**
 * Descarcă și salvează cursurile BNR.
 *
 * @return true|WP_Error
 */
function techstore_fx_fetch() {
	$response = wp_remote_get(
		TECHSTORE_BNR_URL,
		array(
			'timeout'    => 12,
			'user-agent' => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . home_url( '/' ),
		)
	);

	$fx = get_option( TECHSTORE_FX_OPTION, array() );
	$fx = is_array( $fx ) ? $fx : array();

	if ( is_wp_error( $response ) ) {
		$error = $response;
	} else {
		$body = (string) wp_remote_retrieve_body( $response );
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code || false === strpos( $body, '<DataSet' ) ) {
			/* translators: %d: cod HTTP */
			$error = new WP_Error( 'bnr', sprintf( __( 'BNR nu a returnat cursul (răspuns HTTP %d). Se păstrează ultimul curs bun.', 'techstore' ), $code ) );
		} else {
			$rates = array();
			if ( preg_match_all( '#<Rate currency="([A-Z]{3})"(?:\s+multiplier="(\d+)")?\s*>([\d.]+)</Rate>#', $body, $matches, PREG_SET_ORDER ) ) {
				foreach ( $matches as $m ) {
					$multiplier      = $m[2] ? (int) $m[2] : 1;
					$rates[ $m[1] ] = (float) $m[3] / max( 1, $multiplier );
				}
			}
			preg_match( '#<Cube date="([\d-]+)"#', $body, $date );

			if ( empty( $rates['EUR'] ) ) {
				$error = new WP_Error( 'bnr', __( 'Răspunsul BNR nu conține cursul EUR. Se păstrează ultimul curs bun.', 'techstore' ) );
			} else {
				$fx = array(
					'rates'   => $rates,
					'date'    => $date[1] ?? '',
					'fetched' => time(),
					'error'   => '',
				);
				update_option( TECHSTORE_FX_OPTION, $fx, false );
				return true;
			}
		}
	}

	$fx['error']      = $error->get_error_message();
	$fx['last_error'] = time();
	update_option( TECHSTORE_FX_OPTION, $fx, false );
	return $error;
}

add_action( TECHSTORE_FX_HOOK, 'techstore_fx_fetch' );

add_action( 'init', 'techstore_fx_schedule' );
/**
 * Programează actualizarea zilnică doar când e nevoie de ea.
 */
function techstore_fx_schedule() {
	$needed    = techstore_opt( 'alt_currency_enabled' ) && 'bnr' === techstore_opt( 'alt_rate_source' );
	$scheduled = wp_next_scheduled( TECHSTORE_FX_HOOK );

	if ( $needed && ! $scheduled ) {
		// BNR publică cursul în jurul orei 13:00; verificăm după-amiaza.
		$next = strtotime( 'today 14:30', current_time( 'timestamp', true ) );
		wp_schedule_event( $next > time() ? $next : $next + DAY_IN_SECONDS, 'daily', TECHSTORE_FX_HOOK );
	} elseif ( ! $needed && $scheduled ) {
		wp_clear_scheduled_hook( TECHSTORE_FX_HOOK );
	}
}

add_action( 'techstore_settings_saved', 'techstore_fx_on_save' );
/**
 * La salvare: dacă e nevoie de cursul BNR și încă nu există, îl descărcăm imediat.
 *
 * @param array $settings Setări.
 */
function techstore_fx_on_save( $settings ) {
	if ( ! empty( $settings['alt_currency_enabled'] ) && 'bnr' === ( $settings['alt_rate_source'] ?? '' ) ) {
		$fx = get_option( TECHSTORE_FX_OPTION, array() );
		if ( empty( $fx['rates'] ) ) {
			techstore_fx_fetch();
		}
	}
}

add_action(
	'switch_theme',
	function () {
		wp_clear_scheduled_hook( TECHSTORE_FX_HOOK );
	}
);

/**
 * Valorile WooCommerce recomandate pentru România.
 */
function techstore_apply_romania_currency() {
	$values = array(
		'currency'        => 'RON',
		'currency_symbol' => 'lei',
		'currency_pos'    => 'right_space',
		'thousand_sep'    => '.',
		'decimal_sep'     => ',',
		'decimals'        => 2,
	);
	$settings = array_merge( techstore_settings(), $values );
	techstore_settings_save( $settings );
}
