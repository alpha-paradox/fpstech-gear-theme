<?php
/**
 * Traducerea conținutului: texte din baza de date, titluri, meniuri, categorii, setări.
 *
 * Sursa tuturor traducerilor este catalogul temei (languages/techstore-*.mo), în care cheia
 * este textul românesc. Același catalog servește:
 *  - textele din cod (apelurile __() cu textul românesc drept cheie);
 *  - valorile din Tech Store → Setări (ex. „Livrare în 24–48h”);
 *  - textele din paginile create de temă (pagina principală, Contact, întrebări frecvente);
 *  - titlurile paginilor, etichetele din meniuri, numele categoriilor și ale atributelor.
 *
 * Ce nu e în catalog (texte scrise de dumneavoastră) se adaugă în Tech Store → Setări → Limbi → „Traduceri proprii”,
 * câte una pe rând, în forma:  text românesc => traducere
 *
 * Paginile legale (Termeni, Confidențialitate…) cât timp sunt needitate se regenerează în limba aleasă
 * din șabloanele traduse (inc/i18n/legal-hu.php, legal-en.php).
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Traducerile proprii din setări, pentru o limbă: text românesc => traducere.
 *
 * @param string $lang Limba (en, hu).
 * @return array<string, string>
 */
function techstore_i18n_custom( $lang ) {
	static $cache = array();
	$raw = (string) techstore_opt( 'lang_custom_' . $lang );
	$key = $lang . ':' . md5( $raw );
	if ( ! isset( $cache[ $key ] ) ) {
		$cache[ $key ] = techstore_i18n_parse_custom( $raw );
	}
	return $cache[ $key ];
}

/**
 * Citește lista „text românesc => traducere” (un rând pe pereche; rândurile cu # sunt comentarii).
 *
 * @param string $raw Textul din setări.
 * @return array<string, string>
 */
function techstore_i18n_parse_custom( $raw ) {
	$map = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $raw ) as $line ) {
		$line = trim( $line );
		if ( '' === $line || '#' === $line[0] ) {
			continue;
		}
		$pos = strpos( $line, '=>' );
		if ( false === $pos ) {
			continue;
		}
		$from = trim( substr( $line, 0, $pos ) );
		$to   = trim( substr( $line, $pos + 2 ) );
		if ( '' !== $from && '' !== $to ) {
			$map[ $from ] = $to;
		}
	}
	return $map;
}

/**
 * Traduce un text românesc în limba curentă (sau în $lang). Ce nu are traducere rămâne neschimbat.
 *
 * @param string      $text Textul în română.
 * @param string|null $lang Limba țintă (implicit: limba cererii).
 * @return string
 */
function techstore_t( $text, $lang = null ) {
	$lang = null === $lang ? techstore_lang() : $lang;
	if ( TECHSTORE_LANG_DEFAULT === $lang || ! is_string( $text ) || '' === trim( $text ) ) {
		return $text;
	}
	$custom = techstore_i18n_custom( $lang );
	if ( isset( $custom[ $text ] ) ) {
		return $custom[ $text ];
	}
	$trimmed = trim( $text );
	if ( isset( $custom[ $trimmed ] ) ) {
		return $custom[ $trimmed ];
	}
	return __( $text, 'techstore' ); // phpcs:ignore WordPress.WP.I18n -- text dinamic, căutat în catalog.
}

/**
 * Valoare de setare (text) tradusă în limba curentă; adresele, emailurile și numerele rămân neschimbate.
 *
 * @param string $key   Cheia setării.
 * @param mixed  $value Valoarea.
 * @return mixed
 */
function techstore_i18n_translate_option( $key, $value ) {
	if ( ! techstore_is_translated_lang() || ! is_string( $value ) || '' === $value ) {
		return $value;
	}
	if ( false !== strpos( $value, '://' ) || false !== strpos( $value, '@' ) || '/' === $value[0] || preg_match( '/^[\d\s+().\-]+$/', $value ) ) {
		return $value;
	}
	return techstore_t( $value );
}

/**
 * Traduce nodurile de text dintr-un fragment HTML (nu atinge etichetele, atributele, scripturile).
 *
 * @param string      $html Fragmentul.
 * @param string|null $lang Limba țintă.
 * @return string
 */
function techstore_i18n_translate_html( $html, $lang = null ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}
	$parts = preg_split( '/(<!--.*?-->|<script\b.*?<\/script>|<style\b.*?<\/style>|<[^>]+>)/is', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( ! is_array( $parts ) ) {
		return $html;
	}
	foreach ( $parts as $i => $part ) {
		if ( 1 === $i % 2 || '' === trim( $part ) ) {
			continue; // etichete și comentarii (indici impari) sau spații.
		}
		if ( ! preg_match( '/^(\s*)(.*?)(\s*)$/su', $part, $m ) ) {
			continue;
		}
		$decoded = html_entity_decode( $m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$key     = (string) preg_replace( '/\s+/u', ' ', $decoded );
		$tr      = techstore_t( $key, $lang );
		if ( $tr !== $key ) {
			$parts[ $i ] = $m[1] . htmlspecialchars( $tr, ENT_NOQUOTES, 'UTF-8' ) . $m[3];
		}
	}
	return implode( '', $parts );
}

/**
 * Pune prefixul limbii în linkurile (href) din conținut care duc în interiorul site-ului.
 *
 * @param string      $html Fragmentul.
 * @param string|null $lang Limba țintă.
 * @return string
 */
function techstore_i18n_localize_links( $html, $lang = null ) {
	$lang = null === $lang ? techstore_lang() : $lang;
	if ( TECHSTORE_LANG_DEFAULT === $lang || ! is_string( $html ) || false === stripos( $html, 'href=' ) ) {
		return $html;
	}
	$home  = untrailingslashit( (string) get_option( 'home' ) );
	$known = array_keys( techstore_i18n_all_languages() );
	return (string) preg_replace_callback(
		'/(\bhref\s*=\s*)(["\'])(.*?)\2/is',
		function ( $m ) use ( $lang, $home, $known ) {
			$url = html_entity_decode( $m[3], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$new = techstore_i18n_prefix_url( $url, $lang, $home, $known );
			return $new === $url ? $m[0] : $m[1] . $m[2] . esc_url( $new ) . $m[2];
		},
		$html
	);
}

/* -------------------------------------------------------------------------
 * Filtrele de afișare
 * ---------------------------------------------------------------------- */

add_filter( 'the_content', 'techstore_i18n_content', 5 );
/**
 * Conținutul paginilor: pagini legale regenerate în limba aleasă, texte traduse, linkuri cu prefix.
 *
 * @param string $content Conținutul.
 * @return string
 */
function techstore_i18n_content( $content ) {
	if ( ! techstore_is_translated_lang() || ! is_string( $content ) || '' === $content ) {
		return $content;
	}
	$lang = techstore_lang();

	if ( false !== strpos( $content, TECHSTORE_LEGAL_MARKER ) ) {
		$slug  = (string) get_post_field( 'post_name', get_the_ID() );
		$pages = techstore_legal_pages( $lang );
		if ( isset( $pages[ $slug ] ) ) {
			$content = techstore_legal_to_blocks( $pages[ $slug ][1] );
		}
	}

	return techstore_i18n_localize_links( techstore_i18n_translate_html( $content, $lang ), $lang );
}

add_filter( 'the_title', 'techstore_i18n_title', 30 );
add_filter( 'woocommerce_page_title', 'techstore_i18n_title', 30 );
/**
 * Titlurile paginilor (Contact, Despre noi, Magazin, Coș…).
 *
 * @param string $title Titlul.
 * @return string
 */
function techstore_i18n_title( $title ) {
	return techstore_is_translated_lang() ? techstore_t( (string) $title ) : $title;
}

add_filter( 'document_title_parts', 'techstore_i18n_document_title', 30 );
/**
 * Titlul din <title>.
 *
 * @param array $parts Părțile titlului.
 * @return array
 */
function techstore_i18n_document_title( $parts ) {
	if ( techstore_is_translated_lang() && is_array( $parts ) ) {
		foreach ( array( 'title', 'tagline' ) as $key ) {
			if ( ! empty( $parts[ $key ] ) ) {
				$parts[ $key ] = techstore_t( (string) $parts[ $key ] );
			}
		}
	}
	return $parts;
}

add_filter( 'wp_nav_menu_objects', 'techstore_i18n_menu_items', 20 );
/**
 * Meniurile: etichete traduse și linkurile personalizate către site cu prefixul limbii.
 *
 * @param array $items Elementele de meniu.
 * @return array
 */
function techstore_i18n_menu_items( $items ) {
	if ( ! techstore_is_translated_lang() || ! is_array( $items ) ) {
		return $items;
	}
	$home  = untrailingslashit( (string) get_option( 'home' ) );
	$known = array_keys( techstore_i18n_all_languages() );
	foreach ( $items as $item ) {
		if ( isset( $item->title ) ) {
			$item->title = techstore_t( (string) $item->title );
		}
		if ( isset( $item->url, $item->type ) && 'custom' === $item->type ) {
			$item->url = techstore_i18n_prefix_url( (string) $item->url, techstore_lang(), $home, $known );
		}
	}
	return $items;
}

add_filter( 'get_term', 'techstore_i18n_term', 20, 2 );
/**
 * Numele categoriilor de produse și ale valorilor de atribute.
 *
 * @param WP_Term|mixed $term     Termenul.
 * @param string        $taxonomy Taxonomia.
 * @return WP_Term|mixed
 */
function techstore_i18n_term( $term, $taxonomy = '' ) {
	if ( ! techstore_is_translated_lang() || ! $term instanceof WP_Term ) {
		return $term;
	}
	if ( 'product_cat' === $taxonomy || 0 === strpos( (string) $taxonomy, 'pa_' ) ) {
		$term->name = techstore_t( $term->name );
	}
	return $term;
}

add_filter( 'woocommerce_attribute_label', 'techstore_i18n_attribute_label', 20 );
/**
 * Numele atributelor (Producător, Socket, Chipset…).
 *
 * @param string $label Eticheta.
 * @return string
 */
function techstore_i18n_attribute_label( $label ) {
	return techstore_is_translated_lang() ? techstore_t( (string) $label ) : $label;
}
