<?php
/**
 * SEO: completează ce face Rank Math, fără să-l înlocuiască.
 *
 * Rank Math rămâne „sursa” pentru titluri, descrieri, sitemap și schema. Tema doar:
 *  1. traduce în engleză și maghiară titlul, descrierea și schema generate de Rank Math
 *     (altfel pe /en/ și /hu/ ar rămâne în română);
 *  2. completează o meta descriere când Rank Math nu are una (categorii, magazin, produse fără descriere);
 *  3. marchează „noindex” paginile create de filtre și sortare și le blochează în robots.txt
 *     (altfel Google indexează mii de variante ale aceleiași liste de produse);
 *  4. pune la dispoziția panoului „Tech Store → SEO” textele recomandate pentru paginile principale.
 *
 * Valorile din Rank Math (identitate, șabloane, schema, sitemap) se aplică din panoul „Tech Store → SEO”,
 * cu copie de siguranță și restaurare, și rămân editabile în Rank Math → Titluri și meta.
 *
 * Se oprește din Tech Store → SEO sau cu define( 'TECHSTORE_DISABLE_SEO', true ); în wp-config.php.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Măsura SEO e activă?
 *
 * @param string $key Cheia setării (seo_*).
 * @return bool
 */
function techstore_seo_on( $key ) {
	return ! ( defined( 'TECHSTORE_DISABLE_SEO' ) && TECHSTORE_DISABLE_SEO ) && (bool) techstore_opt( $key );
}

/**
 * Rank Math e activ?
 *
 * @return bool
 */
function techstore_seo_rank_math_active() {
	return defined( 'RANK_MATH_VERSION' ) || class_exists( '\RankMath\Helper' );
}

/* -------------------------------------------------------------------------
 * 1. Traducere: titlu, descriere, schema
 * ---------------------------------------------------------------------- */

/**
 * Traduce un text din SEO (titlu sau descriere). Mai întâi tot textul; dacă nu e în catalog,
 * pe bucăți despărțite de separatori („Contact - FpsTech Gear”, „Acasă | Magazin”), ca să se traducă
 * ce se poate (numele paginii) și să rămână neschimbat restul (numele magazinului).
 *
 * @param string      $text  Textul.
 * @param bool        $split Dacă se încearcă și pe bucăți.
 * @param string|null $lang  Limba țintă (implicit: limba cererii).
 * @return string
 */
function techstore_seo_translate_text( $text, $split = true, $lang = null ) {
	if ( ! is_string( $text ) || '' === trim( $text ) ) {
		return $text;
	}
	$whole = techstore_t( $text, $lang );
	if ( $whole !== $text || ! $split ) {
		return $whole;
	}
	// Doar liniuțe și bara verticală: „·” apare în interiorul sloganului („Componente PC · Periferice”).
	$parts = preg_split( '/(\s+(?:-|–|—|\|)\s+)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( ! is_array( $parts ) || count( $parts ) < 3 ) {
		return $text;
	}
	foreach ( $parts as $i => $part ) {
		if ( 0 === $i % 2 ) {
			$parts[ $i ] = techstore_t( $part, $lang );
		}
	}
	return implode( '', $parts );
}

add_filter( 'rank_math/frontend/title', 'techstore_seo_filter_title', 30 );
/**
 * Titlul din <title>, Open Graph și Twitter, în limba paginii.
 *
 * @param string $title Titlul.
 * @return string
 */
function techstore_seo_filter_title( $title ) {
	if ( ! techstore_seo_on( 'seo_translate' ) || ! techstore_is_translated_lang() ) {
		return $title;
	}
	return techstore_seo_translate_text( $title, true );
}

add_filter( 'rank_math/frontend/description', 'techstore_seo_legal_note_description', 25 );
add_filter( 'rank_math/opengraph/facebook/og_description', 'techstore_seo_legal_note_description', 25 );
add_filter( 'rank_math/opengraph/twitter/twitter_description', 'techstore_seo_legal_note_description', 25 );
/**
 * Descrierea generată automat de Rank Math din primul paragraf al unei pagini legale ar fi
 * nota „Text de început generat de tema…” (ascunsă pe pagină, dar prezentă în conținutul salvat).
 * O înlocuim cu descrierea paginii din techstore_seo_page_texts() sau, dacă nu există, o scoatem
 * (Rank Math folosește atunci textul următor sau nimic). O descriere scrisă manual nu are nota.
 *
 * @param string $description Descrierea.
 * @return string
 */
function techstore_seo_legal_note_description( $description ) {
	if ( ! is_string( $description ) || ! techstore_seo_has_legal_note( $description ) ) {
		return $description;
	}
	if ( is_singular( 'page' ) ) {
		$slug  = (string) get_post_field( 'post_name', get_queried_object_id() );
		$texts = techstore_seo_page_texts();
		if ( ! empty( $texts[ $slug ]['desc'] ) ) {
			return $texts[ $slug ]['desc'];
		}
	}
	return techstore_seo_strip_legal_note( $description );
}

/**
 * Textul conține nota paginilor legale (în orice limbă) sau marcajul ei?
 *
 * @param string $text Text.
 * @return bool
 */
function techstore_seo_has_legal_note( $text ) {
	return false !== strpos( $text, 'techstore-legal-template' ) || false !== strpos( $text, 'Text de început generat' );
}

/**
 * Scoate nota și marcajul dintr-un text simplu.
 *
 * @param string $text Text.
 * @return string
 */
function techstore_seo_strip_legal_note( $text ) {
	$text = (string) preg_replace( '/Text de început generat de tema[^.]*\.(?:\s*Verificați-l[^.]*\.)?/u', '', $text );
	$text = str_replace( 'techstore-legal-template', '', $text );
	return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
}

add_filter( 'rank_math/json_ld', 'techstore_seo_legal_note_schema', 98 );
/**
 * Același lucru în schema (JSON-LD): nicio descriere cu nota paginilor legale.
 *
 * @param array $data Datele schemei.
 * @return array
 */
function techstore_seo_legal_note_schema( $data ) {
	if ( ! is_array( $data ) ) {
		return $data;
	}
	array_walk_recursive(
		$data,
		function ( &$value ) {
			if ( is_string( $value ) && techstore_seo_has_legal_note( $value ) ) {
				$value = techstore_seo_legal_note_description( $value );
			}
		}
	);
	return $data;
}

add_filter( 'rank_math/frontend/description', 'techstore_seo_filter_description', 30 );
/**
 * Descrierea meta, în limba paginii.
 *
 * @param string $description Descrierea.
 * @return string
 */
function techstore_seo_filter_description( $description ) {
	if ( ! techstore_seo_on( 'seo_translate' ) || ! techstore_is_translated_lang() ) {
		return $description;
	}
	return techstore_seo_translate_text( $description, false );
}

add_filter( 'rank_math/json_ld', 'techstore_seo_filter_json_ld', 99 );
/**
 * Schema (JSON-LD): numele și descrierile traduse, limba paginii marcată corect.
 *
 * @param array $data Datele schemei (entități).
 * @return array
 */
function techstore_seo_filter_json_ld( $data ) {
	if ( ! techstore_seo_on( 'seo_translate' ) || ! techstore_is_translated_lang() || ! is_array( $data ) ) {
		return $data;
	}
	return techstore_seo_translate_schema( $data, techstore_lang() );
}

/**
 * Parcurge schema și traduce cheile cu text vizibil (name, description, headline, alternateName).
 *
 * @param mixed  $node Nodul.
 * @param string $lang Limba (en, hu).
 * @return mixed
 */
function techstore_seo_translate_schema( $node, $lang ) {
	if ( ! is_array( $node ) ) {
		return $node;
	}
	static $text_keys = array( 'name', 'description', 'headline', 'alternateName' );
	$locales          = array(
		'en' => 'en-US',
		'hu' => 'hu-HU',
	);
	foreach ( $node as $key => $value ) {
		if ( is_array( $value ) ) {
			$node[ $key ] = techstore_seo_translate_schema( $value, $lang );
		} elseif ( is_string( $value ) && in_array( $key, $text_keys, true ) ) {
			$node[ $key ] = techstore_seo_translate_text( $value, 'description' !== $key, $lang );
		} elseif ( 'inLanguage' === $key && is_string( $value ) && isset( $locales[ $lang ] ) ) {
			$node[ $key ] = $locales[ $lang ];
		}
	}
	return $node;
}

/* -------------------------------------------------------------------------
 * 2. Meta descriere când Rank Math nu are una
 * ---------------------------------------------------------------------- */

/**
 * Taie un text la lungimea potrivită pentru Google (aprox. 155 de caractere), la limita unui cuvânt.
 *
 * @param string $text Textul.
 * @param int    $max  Lungimea maximă.
 * @return string
 */
function techstore_seo_trim( $text, $max = 155 ) {
	$text = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $text ) ) );
	if ( mb_strlen( $text ) <= $max ) {
		return $text;
	}
	$cut = mb_substr( $text, 0, $max );
	// Se taie la ultimul spațiu, dacă nu pierdem prea mult (mb_strrpos() nu există fără extensia mbstring).
	if ( preg_match( '/^(.+)\s+\S*$/us', $cut, $m ) && mb_strlen( $m[1] ) > $max * 0.6 ) {
		$cut = $m[1];
	}
	return rtrim( $cut, " ,;:-–—" ) . '…';
}

/**
 * Descrierea de rezervă pentru pagina curentă (goală dacă nu avem nimic util de spus).
 *
 * @param string $kind  categorie | magazin | produs.
 * @param string $name  Numele categoriei sau al produsului.
 * @param string $site  Numele magazinului.
 * @return string
 */
function techstore_seo_fallback_text( $kind, $name, $site ) {
	switch ( $kind ) {
		case 'categorie':
			/* translators: 1: numele categoriei, 2: numele magazinului */
			$text = sprintf( __( '%1$s la %2$s: specificații, prețuri și stoc actualizate. Filtrează după caracteristici și alege piese compatibile.', 'techstore' ), $name, $site );
			break;
		case 'magazin':
			/* translators: %s: numele magazinului */
			$text = sprintf( __( 'Magazinul %s: plăci video, procesoare, memorii, periferice și sisteme gaming. Filtrează după specificații și alege piese compatibile.', 'techstore' ), $site );
			break;
		case 'produs':
			/* translators: 1: numele produsului, 2: numele magazinului */
			$text = sprintf( __( '%1$s la %2$s. Consultanță tehnică înainte de comandă și verificare de compatibilitate.', 'techstore' ), $name, $site );
			break;
		default:
			return '';
	}
	return techstore_seo_trim( $text );
}

add_filter( 'rank_math/frontend/description', 'techstore_seo_fallback_description', 20 );
/**
 * Completează descrierea doar când e goală: categorii, magazin, produse fără nicio descriere.
 *
 * @param string $description Descrierea de la Rank Math.
 * @return string
 */
function techstore_seo_fallback_description( $description ) {
	if ( '' !== trim( (string) $description ) || ! techstore_seo_on( 'seo_fallback' ) ) {
		return $description;
	}
	$site = (string) get_bloginfo( 'name' );

	if ( function_exists( 'is_shop' ) && is_shop() ) {
		return techstore_seo_fallback_text( 'magazin', '', $site );
	}
	if ( function_exists( 'is_product_category' ) && is_product_category() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term && $term->name ) {
			return techstore_seo_fallback_text( 'categorie', $term->name, $site );
		}
	}
	if ( function_exists( 'is_product' ) && is_product() && ! post_password_required() ) {
		return techstore_seo_fallback_text( 'produs', get_the_title(), $site );
	}
	return $description;
}

/* -------------------------------------------------------------------------
 * 3. Filtre și sortare: noindex + robots.txt
 * ---------------------------------------------------------------------- */

/**
 * Parametrii de adresă care creează variante ale aceleiași liste de produse.
 *
 * @return string[] Nume exacte; cele care încep cu „filter_” / „query_type_” se tratează separat.
 */
function techstore_seo_faceted_params() {
	return array( 'orderby', 'min_price', 'max_price', 'ts_stock', 'ts_sale', 'ts_instock', 'rating_filter', 'product_count' );
}

/**
 * Adresa conține parametri de filtrare sau sortare?
 *
 * @param array $query Parametrii (implicit $_GET).
 * @return bool
 */
function techstore_seo_is_faceted( $query = null ) {
	$query = null === $query ? $_GET : $query; // phpcs:ignore WordPress.Security.NonceVerification -- doar citim numele parametrilor.
	if ( ! is_array( $query ) ) {
		return false;
	}
	foreach ( array_keys( $query ) as $key ) {
		$key = (string) $key;
		if ( in_array( $key, techstore_seo_faceted_params(), true ) || 0 === strpos( $key, 'filter_' ) || 0 === strpos( $key, 'query_type_' ) ) {
			return true;
		}
	}
	return false;
}

add_filter( 'rank_math/frontend/robots', 'techstore_seo_robots', 20 );
/**
 * Paginile de filtre/sortare: noindex, follow (linkurile către produse rămân urmărite).
 *
 * @param array $robots Directivele Rank Math.
 * @return array
 */
function techstore_seo_robots( $robots ) {
	if ( ! techstore_seo_on( 'seo_faceted' ) || ! is_array( $robots ) || ! techstore_seo_is_faceted() ) {
		return $robots;
	}
	$robots['index']  = 'noindex';
	$robots['follow'] = 'follow';
	return $robots;
}

/**
 * Liniile de adăugat în robots.txt.
 *
 * @return string[]
 */
function techstore_seo_robots_lines() {
	$lines = array();
	foreach ( array( 'orderby', 'min_price', 'max_price', 'ts_stock', 'ts_sale', 'ts_instock', 'rating_filter' ) as $param ) {
		$lines[] = 'Disallow: /*?' . $param . '=';
		$lines[] = 'Disallow: /*&' . $param . '=';
	}
	$lines[] = 'Disallow: /*?filter_';
	$lines[] = 'Disallow: /*&filter_';
	$lines[] = 'Disallow: /*?s=';
	$lines[] = 'Disallow: /*&s=';
	return $lines;
}

add_filter( 'robots_txt', 'techstore_seo_robots_txt', 20, 2 );
/**
 * robots.txt: nu pierde Google timp pe variantele de filtrare/sortare și pe rezultatele căutării interne.
 * Liniile se pun în blocul „User-agent: *”, o singură dată.
 *
 * @param string $output Conținutul robots.txt.
 * @param bool   $public Site vizibil motoarelor de căutare.
 * @return string
 */
function techstore_seo_robots_txt( $output, $public = true ) {
	if ( ! techstore_seo_on( 'seo_robots_txt' ) || ! $public || ! is_string( $output ) || false !== strpos( $output, 'Disallow: /*?orderby=' ) ) {
		return $output;
	}
	$block = implode( "\n", techstore_seo_robots_lines() );
	$pattern = '/^(User-agent:[ \t]*\*[ \t]*)\r?$/mi';
	if ( preg_match( $pattern, $output ) ) {
		return (string) preg_replace_callback(
			$pattern,
			function ( $m ) use ( $block ) {
				return $m[1] . "\n" . $block;
			},
			$output,
			1
		);
	}
	return "User-agent: *\n" . $block . "\n\n" . $output;
}

/* -------------------------------------------------------------------------
 * 4. Textele recomandate pentru paginile principale (folosite din Tech Store → SEO)
 * ---------------------------------------------------------------------- */

/**
 * Titlul și descrierea recomandate pentru fiecare pagină principală, în română.
 * Se scriu în Rank Math (meta paginii) doar acolo unde pagina nu are deja ceva. Traducerile
 * în engleză și maghiară vin din catalogul temei, la afișare.
 *
 * Cheia „page” = slug-ul paginii (sau „front” / „shop” pentru pagina principală și magazin).
 *
 * @return array<string, array{title:string, desc:string, keyword:string}>
 */
function techstore_seo_page_texts() {
	return array(
		'front'                        => array(
			'title'   => '%sitename% %sep% ' . __( 'Componente PC, periferice și sisteme gaming', 'techstore' ),
			'desc'    => __( 'Componente PC, periferice și sisteme gaming, cu verificare de compatibilitate înainte de livrare. Configurator PC online și consultanță tehnică.', 'techstore' ),
			'keyword' => __( 'componente pc', 'techstore' ),
		),
		'shop'                         => array(
			'title'   => '',
			'desc'    => __( 'Magazin online de componente PC, periferice și accesorii gaming. Filtrează după specificații și vezi stocul și termenul de livrare la fiecare produs.', 'techstore' ),
			'keyword' => __( 'magazin componente pc', 'techstore' ),
		),
		'contact'                      => array(
			'title'   => '',
			'desc'    => __( 'Scrie-ne, sună-ne sau trimite un mesaj pe WhatsApp pentru întrebări despre produse, comenzi sau compatibilitate. Îți răspundem în aceeași zi lucrătoare.', 'techstore' ),
			'keyword' => '',
		),
		'configurator-pc'              => array(
			'title'   => '',
			'desc'    => __( 'Configurator PC online: alegi procesorul, placa de bază, memoria și restul pieselor, iar îți arătăm doar componentele compatibile, cu prețul total pe loc.', 'techstore' ),
			'keyword' => __( 'configurator pc', 'techstore' ),
		),
		'despre-noi'                   => array(
			'title'   => '',
			'desc'    => __( 'Echipă pasionată de hardware, cu experiență în service și în configurarea de sisteme pentru gaming și birou. Produse noi, cu factură și garanție.', 'techstore' ),
			'keyword' => '',
		),
		'termeni-si-conditii'          => array(
			'title'   => '',
			'desc'    => __( 'Termenii și condițiile magazinului online: cum se plasează o comandă, plata, livrarea, returul și garanția, explicate într-un singur loc.', 'techstore' ),
			'keyword' => '',
		),
		'politica-de-confidentialitate' => array(
			'title'   => '',
			'desc'    => __( 'Cum prelucrăm datele personale ale clienților și ale vizitatorilor: ce date colectăm, de ce le folosim și ce drepturi aveți conform GDPR.', 'techstore' ),
			'keyword' => '',
		),
		'politica-de-retur'            => array(
			'title'   => '',
			'desc'    => __( 'Condițiile de retur și de renunțare la comandă: termenul de 14 zile, cum trimiteți produsul înapoi și cum se face rambursarea banilor.', 'techstore' ),
			'keyword' => '',
		),
		'livrare-si-plata'             => array(
			'title'   => '',
			'desc'    => __( 'Livrare prin curier în toată România, termene pentru produsele din stoc și de la furnizor, plata cu cardul, ramburs sau transfer bancar.', 'techstore' ),
			'keyword' => '',
		),
		'garantie'                     => array(
			'title'   => '',
			'desc'    => __( 'Garanția produselor: 2 ani garanție legală pentru persoane fizice, cum trimiteți un produs în garanție și ce nu acoperă garanția.', 'techstore' ),
			'keyword' => '',
		),
		'politica-de-cookies'          => array(
			'title'   => '',
			'desc'    => __( 'Ce cookie-uri folosește site-ul, la ce servesc și cum le puteți controla sau șterge din setările browserului dumneavoastră.', 'techstore' ),
			'keyword' => '',
		),
		'politica-gdpr'                => array(
			'title'   => '',
			'desc'    => __( 'Drepturile dumneavoastră privind datele personale (GDPR) și cum le exercitați: acces, rectificare, ștergere, portabilitate, opoziție.', 'techstore' ),
			'keyword' => '',
		),
		'retragere-din-contract'       => array(
			'title'   => '',
			'desc'    => __( 'Retrageți-vă online din contract în 14 zile de la primirea produselor: completați formularul de retragere și primiți confirmarea pe email.', 'techstore' ),
			'keyword' => '',
		),
		'politica-de-anulare'          => array(
			'title'   => '',
			'desc'    => __( 'Cum anulați o comandă înainte sau după expediere, ce se întâmplă cu produsul și cum se rambursează sumele plătite, pas cu pas.', 'techstore' ),
			'keyword' => '',
		),
	);
}

/**
 * Descrierile din versiunile anterioare ale temei (în română), pe pagină. Dacă pagina are încă una
 * dintre ele în Rank Math (adică n-a fost scrisă de dumneavoastră), tema o înlocuiește cu cea nouă.
 *
 * @return array<string, string[]>
 */
function techstore_seo_legacy_descriptions() {
	return array(
		'front'                         => array( 'Componente PC, periferice și sisteme gaming cu verificare de compatibilitate. Configurator PC online și consultanță tehnică înainte de comandă.' ),
		'shop'                          => array( 'Plăci video, procesoare, memorii RAM, periferice și sisteme gaming. Filtrează după specificații și alege piese compatibile între ele.' ),
		'contact'                       => array( 'Scrie-ne sau sună-ne pentru întrebări despre produse, comenzi sau compatibilitatea componentelor. Telefon, email și WhatsApp.' ),
		'configurator-pc'               => array( 'Configurator PC online: alege procesorul, placa de bază, memoria și restul pieselor, iar compatibilitatea se verifică automat.' ),
		'despre-noi'                    => array( 'Cine suntem și cum lucrăm: componente PC, periferice și sisteme gaming, cu consultanță tehnică înainte de comandă.' ),
		'termeni-si-conditii'           => array( 'Termenii și condițiile magazinului: comenzi, plată, livrare, retur și garanție, într-un singur loc.' ),
		'politica-de-confidentialitate' => array( 'Cum prelucrăm datele personale ale clienților: ce date colectăm, de ce le folosim și ce drepturi aveți.' ),
		'politica-de-retur'             => array( 'Condițiile de retur și de renunțare la comandă: termene, cum trimiteți produsul și cum se face rambursarea.' ),
		'livrare-si-plata'              => array( 'Modalități de livrare și de plată disponibile în magazin, termene și costuri.' ),
		'garantie'                      => array( 'Cum funcționează garanția produselor: durată, ce acoperă și cum se face o reclamație.' ),
		'politica-de-cookies'           => array( 'Ce cookie-uri folosește site-ul, la ce servesc și cum le puteți controla.' ),
		'politica-gdpr'                 => array( 'Drepturile dumneavoastră privind datele personale (GDPR) și cum le exercitați: acces, rectificare, ștergere, portabilitate, opoziție.' ),
		'retragere-din-contract'        => array( 'Retrageți-vă online din contract în 14 zile de la primirea produselor: formularul de retragere și confirmarea pe email.' ),
		'politica-de-anulare'           => array( 'Cum anulați o comandă înainte și după expediere și cum se rambursează sumele plătite.' ),
	);
}

/**
 * Titlurile din Google (fără numele magazinului), în română, pentru paginile principale și cele
 * ale magazinului. Rank Math le-ar lua din numele paginii din baza de date, care la WooCommerce
 * e în engleză („Shop”, „Cart”, „My account”).
 *
 * @return array<string, string>
 */
function techstore_seo_title_segments() {
	return array(
		'front'                         => __( 'Componente PC, periferice și sisteme gaming', 'techstore' ),
		'shop'                          => __( 'Magazin de componente PC și periferice', 'techstore' ),
		'cart'                          => __( 'Coș de cumpărături', 'techstore' ),
		'checkout'                      => __( 'Finalizare comandă', 'techstore' ),
		'account'                       => __( 'Contul meu', 'techstore' ),
		'404'                           => __( 'Pagina nu a fost găsită', 'techstore' ),
		'contact'                       => __( 'Contact: telefon, email și WhatsApp', 'techstore' ),
		'configurator-pc'               => __( 'Configurator PC online: piese compatibile', 'techstore' ),
		'despre-noi'                    => __( 'Despre noi: magazin de componente PC', 'techstore' ),
		'livrare-si-plata'              => __( 'Livrare și metode de plată', 'techstore' ),
		'garantie'                      => __( 'Garanția produselor', 'techstore' ),
		'termeni-si-conditii'           => __( 'Termeni și condiții', 'techstore' ),
		'politica-de-confidentialitate' => __( 'Politica de confidențialitate', 'techstore' ),
		'politica-de-retur'             => __( 'Politica de retur', 'techstore' ),
		'politica-de-cookies'           => __( 'Politica de cookies', 'techstore' ),
		'politica-gdpr'                 => __( 'Politica GDPR', 'techstore' ),
		'retragere-din-contract'        => __( 'Retragere din contract: formular online', 'techstore' ),
		'politica-de-anulare'           => __( 'Politica de anulare a comenzii', 'techstore' ),
	);
}

/* -------------------------------------------------------------------------
 * 4b. Titluri și descrieri recomandate, aplicate automat (v3.5.0)
 * ---------------------------------------------------------------------- */

/**
 * Ce fel de pagină e cea curentă, ca cheie din techstore_seo_title_segments().
 *
 * @return string Cheia, sau gol pentru produse, articole și altele.
 */
function techstore_seo_context_key() {
	if ( is_404() ) {
		return '404';
	}
	if ( function_exists( 'is_shop' ) && is_shop() ) {
		return 'shop';
	}
	foreach ( array( 'is_cart' => 'cart', 'is_checkout' => 'checkout', 'is_account_page' => 'account' ) as $fn => $key ) {
		if ( function_exists( $fn ) && $fn() ) {
			return $key;
		}
	}
	if ( is_front_page() ) {
		return 'front';
	}
	if ( is_singular( 'page' ) ) {
		return (string) get_post_field( 'post_name', get_queried_object_id() );
	}
	return '';
}

/**
 * Pagina din baza de date care ține setările Rank Math pentru cheia dată.
 *
 * @param string $key Cheia paginii.
 * @return int ID sau 0.
 */
function techstore_seo_context_post_id( $key ) {
	$woo = array( 'shop' => 'shop', 'cart' => 'cart', 'checkout' => 'checkout', 'account' => 'myaccount' );
	if ( isset( $woo[ $key ] ) ) {
		$id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( $woo[ $key ] ) : 0;
		return $id > 0 ? $id : 0;
	}
	if ( '404' === $key ) {
		return 0;
	}
	return (int) get_queried_object_id();
}

add_filter( 'rank_math/frontend/title', 'techstore_seo_auto_title', 10 );
/**
 * Titlul în română pentru paginile principale, magazin, coș, cont, 404 și categorii de produse.
 * Un titlu scris în Rank Math pentru pagina respectivă are prioritate.
 *
 * @param string $title Titlul de la Rank Math.
 * @return string
 */
function techstore_seo_auto_title( $title ) {
	if ( ! techstore_seo_on( 'seo_auto_meta' ) ) {
		return $title;
	}
	$site     = (string) get_bloginfo( 'name' );
	$segments = techstore_seo_title_segments();
	$paged    = is_paged() ? max( 2, (int) get_query_var( 'paged' ) ) : 0;
	$suffix   = $paged ? ' - ' . sprintf( __( 'pagina %d', 'techstore' ), $paged ) : '';

	// Categorii de produse: „Ventilatoare: prețuri și stoc”.
	if ( function_exists( 'is_product_category' ) && is_product_category() ) {
		$term = get_queried_object();
		if ( ! $term instanceof WP_Term || '' === (string) $term->name ) {
			return $title;
		}
		if ( '' !== trim( (string) get_term_meta( (int) $term->term_id, 'rank_math_title', true ) ) ) {
			return $title;
		}
		/* translators: %s: numele categoriei */
		$segment = sprintf( __( '%s: prețuri și stoc', 'techstore' ), techstore_t( (string) $term->name ) );
		return $segment . $suffix . ' - ' . $site;
	}

	$key = techstore_seo_context_key();
	if ( '' === $key || empty( $segments[ $key ] ) ) {
		return $title;
	}
	$post_id = techstore_seo_context_post_id( $key );
	if ( $post_id && '' !== trim( (string) get_post_meta( $post_id, 'rank_math_title', true ) ) ) {
		return $title;
	}
	return $segments[ $key ] . ( 'shop' === $key ? $suffix : '' ) . ' - ' . $site;
}

add_filter( 'rank_math/frontend/description', 'techstore_seo_auto_description', 12 );
add_filter( 'rank_math/opengraph/facebook/og_description', 'techstore_seo_auto_description', 12 );
add_filter( 'rank_math/opengraph/twitter/twitter_description', 'techstore_seo_auto_description', 12 );
/**
 * Descrierea recomandată pentru paginile principale, dacă Rank Math nu are una sau are încă
 * una dintre cele puse de versiunile anterioare ale temei. O descriere scrisă de dumneavoastră rămâne.
 *
 * @param string $description Descrierea de la Rank Math.
 * @return string
 */
function techstore_seo_auto_description( $description ) {
	if ( ! techstore_seo_on( 'seo_auto_meta' ) ) {
		return $description;
	}
	$key   = techstore_seo_context_key();
	$texts = techstore_seo_page_texts();
	if ( '' === $key || empty( $texts[ $key ]['desc'] ) ) {
		return $description;
	}
	$current = trim( (string) $description );
	$legacy  = techstore_seo_legacy_descriptions();
	if ( '' === $current || in_array( $current, $legacy[ $key ] ?? array(), true ) ) {
		return $texts[ $key ]['desc'];
	}
	return $description;
}

add_filter( 'rank_math/json_ld', 'techstore_seo_product_schema', 90 );
/**
 * Schema produsului: adaugă brandul (atributul „Producător”) și scoate numele magazinului din
 * numele produsului („Noctua NT-H1 - FpsTech Gear” → „Noctua NT-H1”). Fără brand, Google nu
 * poate afișa produsul cu preț și producător.
 *
 * @param array $data Entitățile schemei.
 * @return array
 */
function techstore_seo_product_schema( $data ) {
	if ( ! techstore_seo_on( 'seo_auto_meta' ) || ! is_array( $data ) || ! function_exists( 'is_product' ) || ! is_product() ) {
		return $data;
	}
	$brand = '';
	$terms = get_the_terms( get_queried_object_id(), 'pa_producator' );
	if ( is_array( $terms ) && ! empty( $terms[0]->name ) ) {
		$brand = trim( (string) $terms[0]->name );
	}
	$site   = ' - ' . (string) get_bloginfo( 'name' );
	$length = strlen( $site );
	foreach ( $data as $key => $node ) {
		if ( ! is_array( $node ) || ! isset( $node['@type'] ) || ! in_array( 'Product', (array) $node['@type'], true ) ) {
			continue;
		}
		if ( '' !== $brand && empty( $node['brand'] ) ) {
			$node['brand'] = array( '@type' => 'Brand', 'name' => $brand );
		}
		if ( ! empty( $node['name'] ) && is_string( $node['name'] ) && $length > 3 && substr( $node['name'], -$length ) === $site ) {
			$node['name'] = substr( $node['name'], 0, -$length );
		}
		$data[ $key ] = $node;
	}
	return $data;
}

/* -------------------------------------------------------------------------
 * 5. Limbile: indexare, hreflang, diagnostic (din 3.0.0, ex-„2.9.1”)
 * ---------------------------------------------------------------------- */

add_filter( 'rank_math/frontend/robots', 'techstore_seo_robots_capture_in', 1 );
/**
 * Păstrează directivele robots așa cum le-a calculat Rank Math (pentru diagnostic).
 *
 * @param array $robots Directivele.
 * @return array
 */
function techstore_seo_robots_capture_in( $robots ) {
	$GLOBALS['techstore_seo_robots_in'] = is_array( $robots ) ? $robots : array();
	return $robots;
}

/**
 * Meta „robots” din Rank Math pentru obiectul interogat (pagina, produsul, magazinul, categoria).
 *
 * @return array{known:bool, noindex:bool}
 */
function techstore_seo_object_robots() {
	$meta = null;
	if ( function_exists( 'is_shop' ) && is_shop() && function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) > 0 ) {
		$meta = get_post_meta( wc_get_page_id( 'shop' ), 'rank_math_robots', true );
	} elseif ( is_singular() || is_front_page() ) {
		$id = (int) get_queried_object_id();
		if ( ! $id ) {
			return array( 'known' => false, 'noindex' => true );
		}
		if ( 'publish' !== get_post_status( $id ) || post_password_required( $id ) ) {
			return array( 'known' => true, 'noindex' => true );
		}
		$meta = get_post_meta( $id, 'rank_math_robots', true );
	} elseif ( is_tax() || is_category() || is_tag() ) {
		$term = get_queried_object();
		if ( ! $term || empty( $term->term_id ) ) {
			return array( 'known' => false, 'noindex' => true );
		}
		$meta = get_term_meta( $term->term_id, 'rank_math_robots', true );
	} else {
		return array( 'known' => false, 'noindex' => true );
	}
	return array( 'known' => true, 'noindex' => is_array( $meta ) && in_array( 'noindex', $meta, true ) );
}

add_filter( 'rank_math/frontend/robots', 'techstore_seo_lang_robots', 30 );
/**
 * Pagina în engleză/maghiară nu poate fi „noindex” doar pentru că e într-o altă limbă.
 * Dacă pagina în română e indexabilă (Rank Math nu are „noindex” pe obiectul ei) și adresa nu e
 * una de filtrare, coș, finalizare comandă sau cont, o facem indexabilă; canonical-ul revine singur.
 *
 * @param array $robots Directivele Rank Math.
 * @return array
 */
function techstore_seo_lang_robots( $robots ) {
	$GLOBALS['techstore_seo_forced_index'] = false;
	if ( ! techstore_seo_on( 'seo_lang_index' ) || ! is_array( $robots ) || ! techstore_is_translated_lang() ) {
		return $robots;
	}
	if ( 'noindex' !== ( $robots['index'] ?? '' ) || techstore_seo_is_faceted() || is_search() || is_404() ) {
		return $robots;
	}
	if ( 0 === absint( get_option( 'blog_public', 1 ) ) ) {
		return $robots;
	}
	foreach ( array( 'is_cart', 'is_checkout', 'is_account_page' ) as $fn ) {
		if ( function_exists( $fn ) && $fn() ) {
			return $robots;
		}
	}
	$object = techstore_seo_object_robots();
	if ( ! $object['known'] || $object['noindex'] ) {
		return $robots;
	}
	$robots['index']  = 'index';
	$robots['follow'] = 'follow';
	$GLOBALS['techstore_seo_forced_index'] = true;
	return $robots;
}

add_action( 'wp_head', 'techstore_seo_hreflang_fallback', 99 );
/**
 * Dacă etichetele hreflang nu au fost scrise mai devreme în antet, le scriem acum.
 */
function techstore_seo_hreflang_fallback() {
	if ( ! techstore_seo_on( 'seo_hreflang' ) || ! function_exists( 'techstore_i18n_hreflang' ) || ! empty( $GLOBALS['techstore_hreflang_printed'] ) ) {
		return;
	}
	techstore_i18n_hreflang();
}

add_action( 'wp_head', 'techstore_seo_debug_comment', 100 );
/**
 * Comentariu de diagnostic în antet (doar dacă „Diagnostic SEO” e pornit).
 */
function techstore_seo_debug_comment() {
	if ( ! techstore_seo_on( 'seo_debug' ) ) {
		return;
	}
	$join = static function ( $robots ) {
		return is_array( $robots ) ? implode( ',', array_map( 'strval', $robots ) ) : '-';
	};
	$object = function_exists( 'techstore_seo_object_robots' ) ? techstore_seo_object_robots() : array( 'known' => false, 'noindex' => false );
	$parts  = array(
		'v=' . ( defined( 'TECHSTORE_VERSION' ) ? TECHSTORE_VERSION : '?' ),
		'lang=' . techstore_lang(),
		'i18n_active=' . ( function_exists( 'techstore_i18n_active' ) && techstore_i18n_active() ? 1 : 0 ),
		'hreflang_printed=' . ( ! empty( $GLOBALS['techstore_hreflang_printed'] ) ? 1 : 0 ),
		'rank_math=' . ( techstore_seo_rank_math_active() ? 1 : 0 ),
		'is_404=' . ( is_404() ? 1 : 0 ),
		'is_search=' . ( is_search() ? 1 : 0 ),
		'is_paged=' . ( is_paged() ? 1 : 0 ),
		'is_front=' . ( is_front_page() ? 1 : 0 ),
		'is_singular=' . ( is_singular() ? 1 : 0 ),
		'queried_id=' . (int) get_queried_object_id(),
		'faceted=' . ( techstore_seo_is_faceted() ? 1 : 0 ),
		'blog_public=' . (int) get_option( 'blog_public', 1 ),
		'object_known=' . ( $object['known'] ? 1 : 0 ),
		'object_noindex=' . ( $object['noindex'] ? 1 : 0 ),
		'robots_in=' . $join( $GLOBALS['techstore_seo_robots_in'] ?? null ),
		'forced_index=' . ( ! empty( $GLOBALS['techstore_seo_forced_index'] ) ? 1 : 0 ),
	);
	echo "\n<!-- techstore-seo " . esc_html( str_replace( '--', '- -', implode( ' ', $parts ) ) ) . " -->\n";
}
