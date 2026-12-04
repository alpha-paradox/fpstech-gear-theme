<?php
/**
 * Limbi: română (implicit), engleză și maghiară, cu comutator.
 *
 * Cum funcționează:
 *  - Româna rămâne pe adresele de acum (fără prefix). Engleza și maghiara au prefix în adresă:
 *    /en/… și /hu/… . Adrese separate înseamnă că fiecare limbă are propriul cache (LiteSpeed)
 *    și propriul link, care se poate trimite.
 *  - La încărcarea temei se citește prefixul din adresa cererii, se scoate din REQUEST_URI
 *    (ca WordPress să găsească pagina obișnuită) și se schimbă limba prin filtrul „locale”:
 *    WooCommerce, Blocksy și WordPress își afișează textele în limba aleasă, dacă pachetul de limbă
 *    e instalat (Tech Store → Instrumente → „Instalează limbile”); altfel acționează traducerile
 *    de rezervă (inc/localization.php). Textele temei vin din catalogul propriu, încărcat explicit.
 *  - Linkurile site-ului primesc automat prefixul limbii curente (filtrul home_url), inclusiv
 *    linkurile din conținutul paginilor și din meniuri.
 *  - Româna nu e atinsă deloc: fără prefix, nicio funcție de aici nu schimbă nimic.
 *
 * Textele: toate sunt scrise în română în cod, iar traducerile sunt în languages/*.po (.mo).
 * Vezi inc/i18n-content.php pentru traducerea conținutului din baza de date.
 *
 * Oprire de urgență: în wp-config.php, define( 'TECHSTORE_DISABLE_I18N', true );
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Limba implicită (fără prefix în adresă).
 */
const TECHSTORE_LANG_DEFAULT = 'ro';

/**
 * Toate limbile cunoscute de temă.
 *
 * @return array<string, array{locale:string,label:string,short:string,hreflang:string}>
 */
function techstore_i18n_all_languages() {
	return array(
		'ro' => array( 'locale' => 'ro_RO', 'label' => 'Română', 'short' => 'RO', 'hreflang' => 'ro' ),
		'en' => array( 'locale' => 'en_US', 'label' => 'English', 'short' => 'EN', 'hreflang' => 'en' ),
		'hu' => array( 'locale' => 'hu_HU', 'label' => 'Magyar', 'short' => 'HU', 'hreflang' => 'hu' ),
	);
}

/**
 * O setare de tip da/nu, citită direct din baza de date.
 *
 * Nu folosim techstore_opt(): schema setărilor își traduce etichetele cu __(), iar sistemul de limbi
 * rulează la încărcarea temei, ÎNAINTE de schimbarea limbii cererii. Schema construită prea devreme ar rămâne
 * în cache cu limba greșită (ex. valori implicite în engleză pe paginile românești).
 *
 * @param string $key     Cheia setării.
 * @param bool   $default Valoarea când nu e salvată.
 * @return bool
 */
function techstore_i18n_flag( $key, $default ) {
	$saved = get_option( TECHSTORE_OPTION, null );
	if ( is_array( $saved ) && array_key_exists( $key, $saved ) ) {
		return (bool) $saved[ $key ];
	}
	return (bool) $default;
}

/**
 * Codurile limbilor active, în ordinea de afișare (româna e mereu prima).
 *
 * @return string[]
 */
function techstore_i18n_enabled_codes() {
	$codes = array( TECHSTORE_LANG_DEFAULT );
	if ( techstore_i18n_flag( 'lang_en', true ) ) {
		$codes[] = 'en';
	}
	if ( techstore_i18n_flag( 'lang_hu', true ) ) {
		$codes[] = 'hu';
	}
	return $codes;
}

/**
 * Sistemul de limbi e pornit? (setare, fără Modul sigur, fără oprire de urgență, cel puțin două limbi)
 *
 * @return bool
 */
function techstore_i18n_active() {
	if ( defined( 'TECHSTORE_DISABLE_I18N' ) && TECHSTORE_DISABLE_I18N ) {
		return false;
	}
	if ( techstore_i18n_flag( 'safe_mode', false ) || ! techstore_i18n_flag( 'lang_enabled', true ) ) {
		return false;
	}
	return count( techstore_i18n_enabled_codes() ) > 1;
}

/**
 * Limba cererii curente (cod: ro, en, hu).
 *
 * @return string
 */
function techstore_lang() {
	return isset( $GLOBALS['techstore_lang'] ) ? (string) $GLOBALS['techstore_lang'] : TECHSTORE_LANG_DEFAULT;
}

/**
 * Altă limbă decât româna?
 *
 * @return bool
 */
function techstore_is_translated_lang() {
	return TECHSTORE_LANG_DEFAULT !== techstore_lang();
}

/* -------------------------------------------------------------------------
 * Adrese: citirea și scrierea prefixului
 * ---------------------------------------------------------------------- */

/**
 * Scoate prefixul de limbă dintr-o adresă a cererii (cale + parametri).
 *
 * Funcție pură (fără WordPress), ca să poată fi testată.
 *
 * @param string   $uri       Adresa cererii, ex. „/hu/contact/?a=1”.
 * @param string   $home_path Calea site-ului („” sau „/subfolder”).
 * @param string[] $codes     Limbile active.
 * @return array{lang:string,uri:string,changed:bool} Limba găsită, adresa fără prefix și dacă s-a schimbat ceva.
 */
function techstore_i18n_split_uri( $uri, $home_path, $codes ) {
	$out  = array( 'lang' => TECHSTORE_LANG_DEFAULT, 'uri' => $uri, 'changed' => false );
	$qpos = strpos( $uri, '?' );
	$path = false === $qpos ? $uri : substr( $uri, 0, $qpos );
	$qs   = false === $qpos ? '' : substr( $uri, $qpos );

	$home_path = rtrim( $home_path, '/' );
	$rel       = $path;
	if ( '' !== $home_path ) {
		if ( 0 !== strpos( $path, $home_path ) ) {
			return $out;
		}
		$rel = substr( $path, strlen( $home_path ) );
	}

	// Prefix în cale: /hu/…
	if ( preg_match( '#^/([a-z]{2})(?=/|$)#', $rel, $m ) && TECHSTORE_LANG_DEFAULT !== $m[1] && in_array( $m[1], $codes, true ) ) {
		$rest = substr( $rel, 3 );
		return array(
			'lang'    => $m[1],
			'uri'     => $home_path . ( '' === $rest ? '/' : $rest ) . $qs,
			'changed' => true,
		);
	}

	// API REST (nu primește prefix în adresă): limba vine în parametrul ts_lang.
	if ( '' !== $qs && ( preg_match( '#^/(index\.php/)?wp-json(/|$)#', $rel ) || false !== strpos( $qs, 'rest_route=' ) ) ) {
		parse_str( substr( $qs, 1 ), $args );
		if ( isset( $args['ts_lang'] ) && is_string( $args['ts_lang'] ) && TECHSTORE_LANG_DEFAULT !== $args['ts_lang'] && in_array( $args['ts_lang'], $codes, true ) ) {
			$out['lang'] = $args['ts_lang'];
		}
	}
	return $out;
}

/**
 * Pune prefixul limbii într-o adresă a site-ului (absolută sau relativă).
 *
 * Nu atinge: adrese din afara site-ului, WordPress (wp-admin, wp-json…), fișiere,
 * apeluri externe (wc-api) și adresele care au deja un prefix de limbă.
 * Funcție pură: primește adresa site-ului ca parametru.
 *
 * @param string   $url   Adresa.
 * @param string   $lang  Limba țintă.
 * @param string   $home  Adresa site-ului, fără „/” la final (ex. https://exemplu.ro).
 * @param string[] $known Toate codurile de limbă (pentru a nu dubla prefixul).
 * @return string
 */
function techstore_i18n_prefix_url( $url, $lang, $home, $known = array( 'ro', 'en', 'hu' ) ) {
	if ( TECHSTORE_LANG_DEFAULT === $lang || '' === $url ) {
		return $url;
	}
	$home      = rtrim( $home, '/' );
	$home_path = (string) wp_parse_url( $home, PHP_URL_PATH );
	$home_path = rtrim( $home_path, '/' );

	if ( preg_match( '#^https?://#i', $url ) ) {
		if ( 0 !== strpos( $url, $home ) ) {
			return $url;
		}
		$base = $home;
		$rest = substr( $url, strlen( $home ) );
	} elseif ( '/' === $url[0] && ( ! isset( $url[1] ) || '/' !== $url[1] ) ) {
		$base = $home_path;
		$rest = ( '' !== $home_path && 0 === strpos( $url, $home_path ) ) ? substr( $url, strlen( $home_path ) ) : $url;
	} else {
		return $url;
	}

	if ( ! preg_match( '/^([^?#]*)(.*)$/s', $rest, $m ) ) {
		return $url;
	}
	$path   = $m[1];
	$suffix = $m[2];

	if ( '' !== $path && '/' !== $path[0] ) {
		return $url; // ex. „https://exemplu.ro.altsite.com”.
	}
	if ( preg_match( '#^/(wp-|xmlrpc\.php|wc-api(/|$)|feed(/|$))#i', $path ) ) {
		return $url;
	}
	if ( preg_match( '#\.[a-z0-9]{2,5}$#i', $path ) ) {
		return $url; // fișier (imagine, css, xml…).
	}
	foreach ( $known as $code ) {
		if ( TECHSTORE_LANG_DEFAULT !== $code && preg_match( '#^/' . preg_quote( $code, '#' ) . '(/|$)#', $path ) ) {
			return $url;
		}
	}

	return $base . '/' . $lang . ( '' === $path ? '/' : $path ) . $suffix;
}

/**
 * Adresa curentă, în altă limbă (pentru comutator și hreflang).
 *
 * @param string $lang Limba țintă.
 * @return string
 */
function techstore_i18n_url_for_lang( $lang ) {
	$home     = untrailingslashit( (string) get_option( 'home' ) );
	$orig     = isset( $GLOBALS['techstore_orig_uri'] ) ? (string) $GLOBALS['techstore_orig_uri'] : ( isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- doar parsat, apoi trecut prin esc_url la afișare.
	$split    = techstore_i18n_split_uri( $orig, techstore_i18n_home_path(), techstore_i18n_enabled_codes() );
	$stripped = $split['uri'];
	// Fără parametrul intern ts_lang.
	$stripped = (string) preg_replace( '/([?&])ts_lang=[^&]*(&|$)/', '$1', $stripped );
	$stripped = rtrim( $stripped, '?&' );

	$home_path = techstore_i18n_home_path();
	$tail      = ( '' !== $home_path && 0 === strpos( $stripped, $home_path ) ) ? substr( $stripped, strlen( $home_path ) ) : $stripped;
	if ( '' === $tail || '?' === $tail[0] ) {
		$tail = '/' . $tail;
	}
	return techstore_i18n_prefix_url( $home . $tail, $lang, $home, array_keys( techstore_i18n_all_languages() ) );
}

/**
 * Calea site-ului („” pentru domeniu fără subfolder).
 *
 * @return string
 */
function techstore_i18n_home_path() {
	return rtrim( (string) wp_parse_url( (string) get_option( 'home' ), PHP_URL_PATH ), '/' );
}

/* -------------------------------------------------------------------------
 * Pornirea: citește limba, scoate prefixul, schimbă locale-ul
 * ---------------------------------------------------------------------- */

/**
 * Se rulează o singură dată, la încărcarea temei (înainte de parsarea cererii de către WordPress).
 */
function techstore_i18n_boot() {
	$GLOBALS['techstore_lang'] = TECHSTORE_LANG_DEFAULT;

	if ( ! techstore_i18n_active() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return;
	}

	$ajax = function_exists( 'wp_doing_ajax' ) && wp_doing_ajax();
	if ( is_admin() && ! $ajax ) {
		return;
	}

	$codes     = techstore_i18n_enabled_codes();
	$home_path = techstore_i18n_home_path();
	$lang      = TECHSTORE_LANG_DEFAULT;

	if ( $ajax ) {
		// admin-ajax.php folosit de pagini: limba vine din pagina de unde pleacă cererea.
		$referer = isset( $_SERVER['HTTP_REFERER'] ) ? (string) wp_unslash( $_SERVER['HTTP_REFERER'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- doar parsat.
		$parts   = '' !== $referer ? wp_parse_url( $referer ) : array();
		$home    = wp_parse_url( (string) get_option( 'home' ) );
		if ( empty( $parts['host'] ) || empty( $home['host'] ) || strtolower( $parts['host'] ) !== strtolower( $home['host'] ) ) {
			return;
		}
		$ref_uri = ( $parts['path'] ?? '/' ) . ( isset( $parts['query'] ) ? '?' . $parts['query'] : '' );
		if ( 0 === strpos( $ref_uri, $home_path . '/wp-admin' ) ) {
			return; // administrare, nu pagină publică.
		}
		$split = techstore_i18n_split_uri( $ref_uri, $home_path, $codes );
		$lang  = $split['lang'];
	} else {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- doar parsat.
		if ( '' === $uri ) {
			return;
		}
		$split = techstore_i18n_split_uri( $uri, $home_path, $codes );
		$lang  = $split['lang'];
		if ( $split['changed'] ) {
			$GLOBALS['techstore_orig_uri'] = $uri;
			$_SERVER['REQUEST_URI']        = $split['uri'];
			if ( isset( $_SERVER['PATH_INFO'] ) ) {
				$info = techstore_i18n_split_uri( (string) $_SERVER['PATH_INFO'], '', $codes ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				if ( $info['changed'] ) {
					$_SERVER['PATH_INFO'] = $info['uri'];
				}
			}
		}
	}

	$GLOBALS['techstore_lang'] = $lang;

	// Limba cererii pentru WordPress, WooCommerce și Blocksy: filtrul „locale”. Nu folosim switch_to_locale():
	// acesta refuză orice limbă fără pachet instalat pe site (ex. maghiara), iar textele temei
	// trebuie să funcționeze și fără pachet. Fără pachet, textele WooCommerce vin din traducerile de rezervă.
	$languages = techstore_i18n_all_languages();
	if ( isset( $languages[ $lang ] ) ) {
		$locale = $languages[ $lang ]['locale'];
		add_filter(
			'locale',
			function () use ( $locale ) {
				return $locale;
			},
			20
		);
	}
}

add_action( 'after_setup_theme', 'techstore_i18n_load_catalog', 30 );
/**
 * Catalogul temei (languages/techstore-*.mo) în limba cererii, încărcat explicit.
 * Nu depinde de limba site-ului sau a administratorului: cererile AJAX ale unui utilizator
 * autentificat altfel ar primi limba lui, nu a paginii.
 */
function techstore_i18n_load_catalog() {
	$languages = techstore_i18n_all_languages();
	$lang      = techstore_lang();
	if ( ! techstore_i18n_active() || ! isset( $languages[ $lang ] ) ) {
		return;
	}
	unload_textdomain( 'techstore', true );
	$mo = TECHSTORE_DIR . '/languages/techstore-' . $languages[ $lang ]['locale'] . '.mo';
	if ( TECHSTORE_LANG_DEFAULT !== $lang && is_readable( $mo ) && load_textdomain( 'techstore', $mo, $languages[ $lang ]['locale'] ) ) {
		return;
	}
	// Româna: textele din cod sunt deja în română, deci fără catalog (și fără încărcare automată a altuia).
	$GLOBALS['l10n']['techstore'] = new NOOP_Translations();
}

add_filter(
	'do_parse_request',
	function ( $do ) {
		// Cât timp WordPress parsează cererea, home_url() nu trebuie să primească prefix
		// (WordPress îl scoate din adresă și ar tăia începutul unor pagini, ex. „huge-page”).
		$GLOBALS['techstore_parsing_request'] = true;
		return $do;
	},
	0
);

add_action(
	'parse_request',
	function () {
		$GLOBALS['techstore_parsing_request'] = false;
		// După ce WordPress a găsit pagina, redăm adresa originală (cu prefix): redirect_canonical,
		// add_query_arg() și pluginurile văd adresa reală a vizitatorului.
		if ( ! empty( $GLOBALS['techstore_orig_uri'] ) ) {
			$_SERVER['REQUEST_URI'] = $GLOBALS['techstore_orig_uri'];
		}
	},
	0
);

add_filter( 'home_url', 'techstore_i18n_filter_home_url', 20, 3 );
/**
 * Linkurile site-ului primesc prefixul limbii curente.
 *
 * @param string      $url    Adresa.
 * @param string      $path   Calea cerută.
 * @param string|null $scheme Schema.
 * @return string
 */
function techstore_i18n_filter_home_url( $url, $path = '', $scheme = null ) {
	if ( TECHSTORE_LANG_DEFAULT === techstore_lang() || ! empty( $GLOBALS['techstore_parsing_request'] ) || 'rest' === $scheme ) {
		return $url;
	}
	if ( is_admin() && ! ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) ) {
		return $url;
	}
	return techstore_i18n_prefix_url( $url, techstore_lang(), untrailingslashit( (string) get_option( 'home' ) ), array_keys( techstore_i18n_all_languages() ) );
}

techstore_i18n_boot();

/* -------------------------------------------------------------------------
 * Pagina: limba documentului, hreflang, comutator
 * ---------------------------------------------------------------------- */

add_action( 'wp_head', 'techstore_i18n_hreflang', 2 );
/**
 * Adresele alternative pentru motoarele de căutare (hreflang + x-default).
 */
function techstore_i18n_hreflang() {
	if ( ! techstore_i18n_active() || is_404() || is_search() ) {
		return;
	}
	$languages = techstore_i18n_all_languages();
	foreach ( techstore_i18n_enabled_codes() as $code ) {
		echo '<link rel="alternate" hreflang="' . esc_attr( $languages[ $code ]['hreflang'] ) . '" href="' . esc_url( techstore_i18n_url_for_lang( $code ) ) . '">' . "\n";
	}
	echo '<link rel="alternate" hreflang="x-default" href="' . esc_url( techstore_i18n_url_for_lang( TECHSTORE_LANG_DEFAULT ) ) . '">' . "\n";
	$GLOBALS['techstore_hreflang_printed'] = true;
}

/**
 * Comutatorul de limbă (RO · EN · HU).
 *
 * @return string
 */
function techstore_language_switcher_html() {
	if ( ! techstore_i18n_active() ) {
		return '';
	}
	$languages = techstore_i18n_all_languages();
	$current   = techstore_lang();

	$html = '<nav class="ts-lang" aria-label="' . esc_attr__( 'Limba site-ului', 'techstore' ) . '">';
	foreach ( techstore_i18n_enabled_codes() as $code ) {
		$is_current = $code === $current;
		$html      .= sprintf(
			'<a class="ts-lang__item%1$s" href="%2$s" hreflang="%3$s" lang="%3$s" title="%4$s"%5$s>%6$s</a>',
			$is_current ? ' is-current' : '',
			esc_url( techstore_i18n_url_for_lang( $code ) ),
			esc_attr( $languages[ $code ]['hreflang'] ),
			esc_attr( $languages[ $code ]['label'] ),
			$is_current ? ' aria-current="true"' : '',
			esc_html( $languages[ $code ]['short'] )
		);
	}
	return $html . '</nav>';
}

add_shortcode( 'techstore_lang_switcher', 'techstore_language_switcher_html' );

/* -------------------------------------------------------------------------
 * Prețuri: formatul fiecărei limbi
 * ---------------------------------------------------------------------- */

add_filter( 'wc_get_price_decimal_separator', 'techstore_i18n_decimal_sep', 30 );
/**
 * Separatorul zecimal: virgulă în română și maghiară, punct în engleză.
 *
 * @param string $sep Separatorul din WooCommerce.
 * @return string
 */
function techstore_i18n_decimal_sep( $sep ) {
	return 'en' === techstore_lang() ? '.' : $sep;
}

add_filter( 'wc_get_price_thousand_separator', 'techstore_i18n_thousand_sep', 30 );
/**
 * Separatorul de mii: punct în română, spațiu în maghiară, virgulă în engleză.
 *
 * @param string $sep Separatorul din WooCommerce.
 * @return string
 */
function techstore_i18n_thousand_sep( $sep ) {
	switch ( techstore_lang() ) {
		case 'hu':
			return "\xC2\xA0"; // spațiu fix.
		case 'en':
			return ',';
		default:
			return $sep;
	}
}

add_filter( 'woocommerce_currency_symbol', 'techstore_i18n_currency_symbol', 30, 2 );
/**
 * Simbolul monedei: „lei” în română, „lej” în maghiară, „RON” în engleză.
 *
 * @param string $symbol   Simbolul.
 * @param string $currency Moneda.
 * @return string
 */
function techstore_i18n_currency_symbol( $symbol, $currency ) {
	if ( 'RON' !== $currency ) {
		return $symbol;
	}
	switch ( techstore_lang() ) {
		case 'hu':
			return 'lej';
		case 'en':
			return 'RON';
		default:
			return $symbol;
	}
}
