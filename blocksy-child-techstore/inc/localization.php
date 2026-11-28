<?php
/**
 * Limba română pe front-end, chiar dacă site-ul e setat pe engleză.
 *
 * Dacă limba site-ului nu e română (Setări → General → Limba site-ului),
 * WooCommerce și Blocksy afișează „Add to cart”, „Default sorting”,
 * „Showing all 8 results” etc. Soluția corectă e instalarea limbii române.
 * Până atunci, acest modul traduce doar textele vizibile cele mai importante,
 * și numai pe cele rămase netraduse. Cu limba română instalată nu face nimic.
 *
 * Modulul se oprește din Tech Store → Magazin → „Traduceri de rezervă”.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Site-ul rulează deja în română?
 *
 * @return bool
 */
function techstore_site_is_romanian() {
	return 0 === strpos( (string) determine_locale(), 'ro' );
}

/**
 * Modulul de rezervă e activ pe cererea curentă?
 *
 * @return bool
 */
function techstore_ro_fallback_active() {
	if ( ! techstore_module_on( 'ro_fallback' ) || techstore_site_is_romanian() ) {
		return false;
	}
	// Administrarea rămâne în limba aleasă de utilizator; AJAX-ul (coș, filtre) trebuie tradus.
	return ! is_admin() || wp_doing_ajax();
}

/**
 * Textele traduse: original (engleză) → română.
 *
 * @return array<string, string>
 */
function techstore_ro_strings() {
	return apply_filters(
		'techstore_ro_strings',
		array(
			// Carduri și listări.
			'Add to cart'                    => 'Adaugă în coș',
			'Read more'                      => 'Vezi detalii',
			'Select options'                 => 'Alege opțiunile',
			'View cart'                      => 'Vezi coșul',
			'View Cart'                      => 'Vezi coșul',
			'Sale!'                          => 'Reducere!',
			'Out of stock'                   => 'Stoc epuizat',
			'In stock'                       => 'În stoc',
			'Home'                           => 'Acasă',
			'Shop'                           => 'Magazin',
			'Default sorting'                => 'Sortare implicită',
			'Sort by popularity'             => 'Sortează după popularitate',
			'Sort by average rating'         => 'Sortează după evaluare',
			'Sort by latest'                 => 'Sortează după cele mai noi',
			'Sort by price: low to high'     => 'Preț: de la mic la mare',
			'Sort by price: high to low'     => 'Preț: de la mare la mic',
			'Original price was: %s.'        => 'Prețul inițial a fost: %s.',
			'Current price is: %s.'          => 'Prețul curent este: %s.',
			'No products were found matching your selection.' => 'Nu am găsit produse care să corespundă selecției tale.',
			// Pagina de produs.
			'Description'                    => 'Descriere',
			'Additional information'         => 'Informații suplimentare',
			'Related products'               => 'Produse similare',
			'Choose an option'               => 'Alege o opțiune',
			'Clear'                          => 'Șterge',
			'Quantity'                       => 'Cantitate',
			'SKU:'                           => 'Cod produs:',
			// Coș și checkout.
			'Cart'                           => 'Coș',
			'Checkout'                       => 'Finalizare comandă',
			'My account'                     => 'Contul meu',
			'Your cart is currently empty.'  => 'Coșul tău este gol.',
			'Return to shop'                 => 'Înapoi la magazin',
			'Update cart'                    => 'Actualizează coșul',
			'Apply coupon'                   => 'Aplică cuponul',
			'Coupon code'                    => 'Cod cupon',
			'Cart totals'                    => 'Total coș',
			'Subtotal'                       => 'Subtotal',
			'Total'                          => 'Total',
			'Proceed to checkout'            => 'Finalizează comanda',
			'Billing details'                => 'Detalii de facturare',
			'Your order'                     => 'Comanda ta',
			'Place order'                    => 'Plasează comanda',
			'Product'                        => 'Produs',
			'Price'                          => 'Preț',
			'Shipping'                       => 'Livrare',
			'Remove this item'               => 'Șterge acest produs',
			// Contorul de rezultate (cazul cu un singur rezultat; restul e în techstore_ro_ngettext).
			'Showing the single result'      => 'Se afișează singurul rezultat',
			// Textele Blocksy din header, carduri și pagina de produs.
			'Login'                          => 'Autentificare',
			'Shopping cart'                  => 'Coș de cumpărături',
			'Search for...'                  => 'Caută...',
			'Search button'                  => 'Buton căutare',
			'Add to wishlist'                => 'Adaugă la favorite',
			'Add to compare'                 => 'Adaugă la comparare',
			'Quick view'                     => 'Previzualizare',
			'Quick view icon'                => 'Previzualizare',
			'Quick view toggle'              => 'Previzualizare rapidă',
			'Wishlist'                       => 'Favorite',
			'Compare'                        => 'Compară',
			'Share your love'                => 'Distribuie produsul',
			'Product quantity'               => 'Cantitatea produsului',
			'%s quantity'                    => 'Cantitate %s',
			'Add to cart: &ldquo;%s&rdquo;'  => 'Adaugă în coș: &ldquo;%s&rdquo;',
			// Recenzii.
			'Reviews'                        => 'Recenzii',
			'Reviews (%d)'                   => 'Recenzii (%d)',
			'There are no reviews yet.'      => 'Nu există recenzii încă.',
			'Be the first to review &ldquo;%s&rdquo;' => 'Fii primul care evaluează &ldquo;%s&rdquo;',
			'Your rating'                    => 'Evaluarea ta',
			'Your review'                    => 'Recenzia ta',
			'Your email address will not be published.' => 'Adresa ta de email nu va fi publicată.',
			'Save my name, email, and website in this browser for the next time I comment.' => 'Salvează numele, emailul și site-ul în acest browser pentru data viitoare.',
		)
	);
}

/**
 * Domeniile de traducere în care înlocuim textele.
 *
 * @return string[]
 */
function techstore_ro_domains() {
	return array( 'woocommerce', 'blocksy', 'blocksy-companion' );
}

add_action( 'after_setup_theme', 'techstore_ro_fallback_init', 40 );
/**
 * Atașează filtrele de traducere, doar dacă sunt necesare.
 */
function techstore_ro_fallback_init() {
	if ( ! techstore_ro_fallback_active() ) {
		return;
	}

	add_filter( 'gettext', 'techstore_ro_gettext', 20, 3 );
	add_filter( 'gettext_with_context', 'techstore_ro_gettext_context', 20, 4 );
	add_filter( 'ngettext', 'techstore_ro_ngettext', 20, 5 );
	add_filter( 'ngettext_with_context', 'techstore_ro_ngettext_context', 20, 6 );
}

/**
 * Înlocuiește un text rămas netradus.
 *
 * @param string $translation Textul curent.
 * @param string $text        Originalul.
 * @param string $domain      Domeniul.
 * @return string
 */
function techstore_ro_gettext( $translation, $text, $domain ) {
	if ( $translation !== $text || ! in_array( $domain, techstore_ro_domains(), true ) ) {
		return $translation;
	}
	static $map = null;
	if ( null === $map ) {
		$map = techstore_ro_strings();
	}
	return $map[ $text ] ?? $translation;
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
function techstore_ro_gettext_context( $translation, $text, $context, $domain ) {
	unset( $context );
	return techstore_ro_gettext( $translation, $text, $domain );
}

/**
 * Textele cu singular/plural: contorul de rezultate și etichetele de categorii.
 *
 * @param string $translation Textul curent.
 * @param string $single      Singularul original.
 * @param string $plural      Pluralul original.
 * @param int    $number      Numărul.
 * @param string $domain      Domeniul.
 * @return string
 */
function techstore_ro_ngettext( $translation, $single, $plural, $number, $domain ) {
	if ( ! in_array( $domain, techstore_ro_domains(), true ) ) {
		return $translation;
	}
	$map = array(
		// WooCommerce 10: _n( 'Showing all %1$d result', 'Showing all %1$d results', $total ) (formă veche: %d).
		'Showing all %1$d result'                            => array( 'Se afișează singurul rezultat', 'Se afișează toate cele %1$d rezultate' ),
		'Showing all %d result'                              => array( 'Se afișează singurul rezultat', 'Se afișează toate cele %d rezultate' ),
		'Showing %1$d&ndash;%2$d of %3$d result'             => array( 'Se afișează %1$d–%2$d din %3$d rezultat', 'Se afișează %1$d–%2$d din %3$d rezultate' ),
		'Category:'                                          => array( 'Categorie:', 'Categorii:' ),
		'Tag:'                                               => array( 'Etichetă:', 'Etichete:' ),
		'%s item'                                            => array( '%s produs', '%s produse' ),
		'%d item'                                            => array( '%d produs', '%d produse' ),
	);
	if ( ! isset( $map[ $single ] ) || $translation !== ( 1 === (int) $number ? $single : $plural ) ) {
		return $translation;
	}
	return 1 === (int) $number ? $map[ $single ][0] : $map[ $single ][1];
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
function techstore_ro_ngettext_context( $translation, $single, $plural, $number, $context, $domain ) {
	unset( $context );
	return techstore_ro_ngettext( $translation, $single, $plural, $number, $domain );
}

/* -------------------------------------------------------------------------
 * Titlul paginii de magazin: „Shop” → „Magazin”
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

add_filter(
	'the_title',
	function ( $title, $post_id = 0 ) {
		// În administrare (lista de pagini) titlul real rămâne vizibil.
		if ( ( is_admin() && ! wp_doing_ajax() ) || ! function_exists( 'wc_get_page_id' ) || (int) $post_id !== (int) wc_get_page_id( 'shop' ) ) {
			return $title;
		}
		return techstore_shop_title( $title );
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
