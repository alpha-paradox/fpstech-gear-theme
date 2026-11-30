<?php
/**
 * Texte de rezervă pentru WooCommerce, Blocksy și WordPress, în română și maghiară.
 *
 * Când pachetul de limbă al unui plugin lipsește (ex. site-ul e setat pe engleză și limba
 * română sau maghiară nu e instalată), WooCommerce afișează „Add to cart”, „Default sorting”,
 * „Showing all 8 results”, formularul de plată în engleză etc. Soluția completă e instalarea
 * pachetelor de limbă (Tech Store → Instrumente → „Instalează limbile”). Până atunci, acest
 * modul traduce textele vizibile, doar pe cele rămase netraduse. Cu pachetul instalat nu face nimic.
 *
 * Limba vine din inc/i18n.php (română fără prefix, maghiara pe /hu/). Engleza nu are nevoie de
 * rezervă (textele originale sunt în engleză). Listele sunt în inc/i18n/fallback.php.
 *
 * Modulul se oprește din Tech Store → Magazin → „Traduceri de rezervă”.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lista [română, maghiară] pentru fiecare text în engleză.
 *
 * @return array<string, array{0:string,1:string}>
 */
function techstore_fallback_map() {
	static $map = null;
	if ( null === $map ) {
		$file = TECHSTORE_DIR . '/inc/i18n/fallback.php';
		$map  = is_readable( $file ) ? include $file : array();
		$map  = apply_filters( 'techstore_fallback_strings', is_array( $map ) ? $map : array() );
	}
	return $map;
}

/**
 * Coloana din listă pentru limba curentă: 0 = română, 1 = maghiară, null = fără rezervă (engleză).
 *
 * @return int|null
 */
function techstore_fallback_index() {
	switch ( techstore_lang() ) {
		case 'ro':
			return 0;
		case 'hu':
			return 1;
		default:
			return null;
	}
}

/**
 * Modulul de rezervă e activ pe cererea curentă?
 *
 * @return bool
 */
function techstore_ro_fallback_active() {
	if ( ! techstore_module_on( 'ro_fallback' ) ) {
		return false;
	}
	// Administrarea rămâne în limba aleasă de utilizator; AJAX-ul (coș, filtre) trebuie tradus.
	return ! is_admin() || wp_doing_ajax();
}

/**
 * Domeniile de traducere în care înlocuim textele (WordPress = „default”).
 *
 * @return string[]
 */
function techstore_fallback_domains() {
	return array( 'woocommerce', 'blocksy', 'blocksy-companion', 'default' );
}

add_action( 'after_setup_theme', 'techstore_fallback_init', 40 );
/**
 * Atașează filtrele de traducere, doar dacă sunt necesare.
 */
function techstore_fallback_init() {
	if ( ! techstore_ro_fallback_active() ) {
		return;
	}

	add_filter( 'gettext', 'techstore_fallback_gettext', 20, 3 );
	add_filter( 'gettext_with_context', 'techstore_fallback_gettext_context', 20, 4 );
	add_filter( 'ngettext', 'techstore_fallback_ngettext', 20, 5 );
	add_filter( 'ngettext_with_context', 'techstore_fallback_ngettext_context', 20, 6 );

	// Titluri și descrieri salvate în baza de date de WooCommerce (nu trec prin gettext).
	add_filter( 'woocommerce_gateway_title', 'techstore_fallback_text', 20 );
	add_filter( 'woocommerce_gateway_description', 'techstore_fallback_text', 20 );
	add_filter( 'woocommerce_cart_shipping_method_full_label', 'techstore_fallback_shipping_label', 20 );
	add_filter( 'woocommerce_get_terms_and_conditions_checkbox_text', 'techstore_fallback_text', 20 );
}

/**
 * Înlocuiește un text rămas netradus.
 *
 * @param string $translation Textul curent.
 * @param string $text        Originalul.
 * @param string $domain      Domeniul.
 * @return string
 */
function techstore_fallback_gettext( $translation, $text, $domain ) {
	if ( $translation !== $text || ! in_array( $domain, techstore_fallback_domains(), true ) ) {
		return $translation;
	}
	$idx = techstore_fallback_index();
	if ( null === $idx ) {
		return $translation;
	}
	$map = techstore_fallback_map();
	return $map[ $text ][ $idx ] ?? $translation;
}

/**
 * La fel, pentru texte cu context.
 *
 * @param string $translation Textul curent.
 * @param string $text        Originalul.
 * @param string $context     Contextul (nefolosit).
 * @param string $domain      Domeniul.
 * @return string
 */
function techstore_fallback_gettext_context( $translation, $text, $context, $domain ) {
	unset( $context );
	return techstore_fallback_gettext( $translation, $text, $domain );
}

/**
 * Un text salvat în baza de date (ex. titlul metodei de plată).
 *
 * @param string $text Textul.
 * @return string
 */
function techstore_fallback_text( $text ) {
	$idx = techstore_fallback_index();
	if ( null === $idx || ! is_string( $text ) ) {
		return $text;
	}
	$map = techstore_fallback_map();
	return $map[ $text ][ $idx ] ?? $text;
}

/**
 * Eticheta metodei de livrare din coș („Free shipping: 0 lei”): se traduce doar numele metodei.
 *
 * @param string $label Eticheta completă.
 * @return string
 */
function techstore_fallback_shipping_label( $label ) {
	$idx = techstore_fallback_index();
	if ( null === $idx || ! is_string( $label ) ) {
		return $label;
	}
	$map = techstore_fallback_map();
	foreach ( array( 'Free shipping', 'Flat rate', 'Local pickup' ) as $name ) {
		if ( false !== strpos( $label, $name ) && isset( $map[ $name ][ $idx ] ) ) {
			return str_replace( $name, $map[ $name ][ $idx ], $label );
		}
	}
	return $label;
}

/**
 * Textele cu singular/plural: contorul de rezultate și etichetele de categorii.
 * Cheia = singularul original; valoarea = [ română [singular, plural], maghiară [singular, plural] ].
 *
 * @return array<string, array<int, array{0:string,1:string}>>
 */
function techstore_fallback_plurals() {
	return array(
		// WooCommerce 10: _n( 'Showing all %1$d result', 'Showing all %1$d results', $total ) (forma veche: %d).
		'Showing all %1$d result'                => array(
			array( 'Se afișează singurul rezultat', 'Se afișează toate cele %1$d rezultate' ),
			array( 'Egyetlen találat', 'Összesen %1$d találat' ),
		),
		'Showing all %d result'                  => array(
			array( 'Se afișează singurul rezultat', 'Se afișează toate cele %d rezultate' ),
			array( 'Egyetlen találat', 'Összesen %d találat' ),
		),
		'Showing %1$d&ndash;%2$d of %3$d result' => array(
			array( 'Se afișează %1$d–%2$d din %3$d rezultat', 'Se afișează %1$d–%2$d din %3$d rezultate' ),
			array( '%1$d–%2$d / %3$d találat', '%1$d–%2$d / %3$d találat' ),
		),
		'Category:'                              => array(
			array( 'Categorie:', 'Categorii:' ),
			array( 'Kategória:', 'Kategóriák:' ),
		),
		'Tag:'                                   => array(
			array( 'Etichetă:', 'Etichete:' ),
			array( 'Címke:', 'Címkék:' ),
		),
		'%s item'                                => array(
			array( '%s produs', '%s produse' ),
			array( '%s termék', '%s termék' ),
		),
		'%d item'                                => array(
			array( '%d produs', '%d produse' ),
			array( '%d termék', '%d termék' ),
		),
	);
}

/**
 * Singular/plural netradus → traducere.
 *
 * @param string $translation Textul curent.
 * @param string $single      Singularul original.
 * @param string $plural      Pluralul original.
 * @param int    $number      Numărul.
 * @param string $domain      Domeniul.
 * @return string
 */
function techstore_fallback_ngettext( $translation, $single, $plural, $number, $domain ) {
	$idx = techstore_fallback_index();
	if ( null === $idx || ! in_array( $domain, techstore_fallback_domains(), true ) ) {
		return $translation;
	}
	$map = techstore_fallback_plurals();
	if ( ! isset( $map[ $single ][ $idx ] ) || $translation !== ( 1 === (int) $number ? $single : $plural ) ) {
		return $translation;
	}
	return 1 === (int) $number ? $map[ $single ][ $idx ][0] : $map[ $single ][ $idx ][1];
}

/**
 * La fel, pentru singular/plural cu context.
 *
 * @param string $translation Textul curent.
 * @param string $single      Singularul original.
 * @param string $plural      Pluralul original.
 * @param int    $number      Numărul.
 * @param string $context     Contextul (nefolosit).
 * @param string $domain      Domeniul.
 * @return string
 */
function techstore_fallback_ngettext_context( $translation, $single, $plural, $number, $context, $domain ) {
	unset( $context );
	return techstore_fallback_ngettext( $translation, $single, $plural, $number, $domain );
}

/* -------------------------------------------------------------------------
 * Titlurile paginilor WooCommerce
 * ---------------------------------------------------------------------- */

/**
 * Titlul în română, dacă pagina de magazin încă are titlul implicit „Shop”.
 * Un titlu schimbat de administrator nu se atinge.
 *
 * @param string $title Titlul curent.
 * @return string
 */
function techstore_shop_title( $title ) {
	if ( ! techstore_module_on( 'ro_fallback' ) || 'shop' !== strtolower( trim( wp_strip_all_tags( (string) $title ) ) ) ) {
		return $title;
	}
	$custom = trim( (string) techstore_opt( 'shop_title' ) );
	return '' === $custom ? $title : $custom;
}

/**
 * Paginile Coș, Finalizare comandă și Contul meu: dacă au încă titlul implicit în engleză,
 * pe site-ul în română se afișează în română (în engleză și maghiară traduce catalogul temei).
 *
 * @param string $title   Titlul.
 * @param int    $post_id Pagina.
 * @return string
 */
function techstore_wc_page_title( $title, $post_id ) {
	if ( ! techstore_module_on( 'ro_fallback' ) || TECHSTORE_LANG_DEFAULT !== techstore_lang() || ! function_exists( 'wc_get_page_id' ) ) {
		return $title;
	}
	$map = array(
		'cart'      => array( 'Cart', 'Coș' ),
		'checkout'  => array( 'Checkout', 'Finalizare comandă' ),
		'myaccount' => array( 'My account', 'Contul meu' ),
	);
	foreach ( $map as $page => $names ) {
		if ( (int) $post_id === (int) wc_get_page_id( $page ) && trim( wp_strip_all_tags( (string) $title ) ) === $names[0] ) {
			return $names[1];
		}
	}
	return $title;
}

add_filter(
	'the_title',
	function ( $title, $post_id = 0 ) {
		// În administrare (lista de pagini) titlul real rămâne vizibil.
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $title;
		}
		if ( function_exists( 'wc_get_page_id' ) && (int) $post_id === (int) wc_get_page_id( 'shop' ) ) {
			return techstore_shop_title( $title );
		}
		return techstore_wc_page_title( $title, (int) $post_id );
	},
	20,
	2
);

add_filter( 'woocommerce_page_title', 'techstore_shop_title', 20 );

add_filter(
	'post_type_archive_title',
	function ( $title, $post_type = '' ) {
		return 'product' === $post_type ? techstore_shop_title( $title ) : $title;
	},
	20,
	2
);
