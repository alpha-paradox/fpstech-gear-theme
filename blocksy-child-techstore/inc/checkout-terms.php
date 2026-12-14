<?php
/**
 * Finalizarea comenzii: căsuța „Am citit și sunt de acord cu Termenii și condițiile”.
 *
 * WooCommerce afișează căsuța (obligatorie) cât timp pagina de termeni e setată în
 * WooCommerce → Setări → Avansat (Configurarea inițială o setează). Tema:
 *  - pune un text corect în română (textul tradus al WooCommerce era „cu termeni și condiții site-ului web”),
 *    doar dacă textul din WooCommerce → Personalizare → Finalizare comandă nu a fost schimbat;
 *  - nu lasă căsuța bifată din oficiu;
 *  - la „Plasează comanda” fără bifă: mesaj vizibil chiar sub căsuță, căsuța evidențiată în roșu și
 *    pagina derulată până la ea (assets/js/checkout.js); mesajele de eroare au contrast puternic (woocommerce.css).
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'woocommerce_terms_is_checked_default', '__return_false', 99 );

add_filter( 'woocommerce_get_terms_and_conditions_checkbox_text', 'techstore_checkout_terms_text', 20 );
/**
 * Textul căsuței de termeni.
 *
 * @param string $text Textul curent (cu [terms]).
 * @return string
 */
function techstore_checkout_terms_text( $text ) {
	$saved = trim( (string) get_option( 'woocommerce_checkout_terms_and_conditions_checkbox_text', '' ) );
	if ( '' !== $saved && 'I have read and agree to the website [terms]' !== $saved ) {
		return $text; // Text personalizat de proprietar: îl lăsăm așa.
	}
	$page_id = function_exists( 'wc_terms_and_conditions_page_id' ) ? wc_terms_and_conditions_page_id() : 0;
	if ( ! $page_id ) {
		return $text;
	}
	$link = '<a href="' . esc_url( get_permalink( $page_id ) ) . '" class="woocommerce-terms-and-conditions-link" target="_blank">' . esc_html__( 'Termenii și condițiile', 'techstore' ) . '</a>';
	/* translators: %s: linkul „Termenii și condițiile” */
	return sprintf( __( 'Am citit și sunt de acord cu %s site-ului.', 'techstore' ), $link );
}

add_action( 'wp_enqueue_scripts', 'techstore_checkout_terms_assets', 40 );
/**
 * Scriptul pentru mesajul de lângă căsuță, doar pe pagina de finalizare a comenzii.
 */
function techstore_checkout_terms_assets() {
	if ( techstore_opt( 'safe_mode' ) || ! function_exists( 'is_checkout' ) || ! is_checkout() || is_order_received_page() ) {
		return;
	}
	wp_enqueue_script( 'techstore-checkout', TECHSTORE_URI . '/assets/js/checkout.js', array( 'jquery' ), TECHSTORE_VERSION, true );
	wp_localize_script(
		'techstore-checkout',
		'tsCheckout',
		array(
			'termsError' => __( 'Bifați căsuța de mai sus: pentru a plasa comanda trebuie să fiți de acord cu Termenii și condițiile.', 'techstore' ),
		)
	);
}
