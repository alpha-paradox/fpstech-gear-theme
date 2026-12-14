<?php
/**
 * Teste pentru sistemul de limbi (inc/i18n.php, inc/i18n-content.php, inc/localization.php).
 * Fără WordPress: funcțiile necesare sunt simulate. Traducerile sunt cele REALE din languages/*.po.
 *
 * Rulare: php tests/test_i18n.php
 */

define( 'ABSPATH', __DIR__ );
define( 'TECHSTORE_DIR', dirname( __DIR__ ) . '/blocksy-child-techstore' );
define( 'TECHSTORE_OPTION', 'techstore_settings' );
define( 'TECHSTORE_URI', 'https://fpstech-gear.ro/wp-content/themes/blocksy-child-techstore' );

/* ---- simulări minime WordPress ---- */
$GLOBALS['filters']  = array();
$GLOBALS['opts']     = array( 'lang_enabled' => true, 'lang_en' => true, 'lang_hu' => true, 'safe_mode' => false, 'ro_fallback' => true );
$GLOBALS['catalog']  = array();   // limba curentă: ro => text => traducere
$GLOBALS['locale']   = 'en_US';
$GLOBALS['switched'] = array();
$GLOBALS['admin']    = false;
$GLOBALS['ajax']     = false;
$GLOBALS['home']     = 'https://fpstech-gear.ro';
$GLOBALS['wp_locale_switcher'] = new stdClass();

function add_filter( $tag, $fn, $prio = 10, $args = 1 ) { $GLOBALS['filters'][ $tag ][] = $fn; if ( 'locale' === $tag ) { $GLOBALS['switched'][] = $fn(); } } // filtrul „locale”: se înregistrează valoarea returnată
function add_action( $tag, $fn, $prio = 10, $args = 1 ) { $GLOBALS['filters'][ $tag ][] = $fn; }
function add_shortcode() {}
function apply_filters( $tag, $value ) { return $value; }
function is_admin() { return $GLOBALS['admin']; }
function wp_doing_ajax() { return $GLOBALS['ajax']; }
function wp_unslash( $v ) { return is_string( $v ) ? stripslashes( $v ) : $v; }
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
function get_option( $k, $d = false ) { if ( 'home' === $k ) { return $GLOBALS['home']; } return 'techstore_settings' === $k ? $GLOBALS['opts'] : $d; }
function untrailingslashit( $s ) { return rtrim( $s, '/\\' ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_attr__( $s ) { return esc_attr( __( $s ) ); }
function get_locale() { return $GLOBALS['locale']; }
function wp_strip_all_tags( $s ) { return strip_tags( (string) $s ); }
function is_404() { return false; }
function is_search() { return false; }
function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ); }
function __( $text, $domain = 'techstore' ) { return $GLOBALS['catalog'][ $text ] ?? $text; }
function techstore_opt( $k ) {
	$v = $GLOBALS['opts'][ $k ] ?? null;
	if ( is_string( $v ) && 0 !== strpos( (string) $k, 'lang_' ) && function_exists( 'techstore_i18n_translate_option' ) ) {
		return techstore_i18n_translate_option( $k, $v );
	}
	return $v;
}
function techstore_module_on( $k ) { return ! $GLOBALS['opts']['safe_mode'] && (bool) ( $GLOBALS['opts'][ $k ] ?? false ); }

class WP_Term { public $name = ''; }

/** Citește un fișier .po (formatul generat de tema aceasta: șiruri pe un rând). */
function load_po( $path ) {
	$cat = array();
	$id  = null;
	foreach ( file( $path, FILE_IGNORE_NEW_LINES ) as $line ) {
		if ( 0 === strpos( $line, 'msgid "' ) ) {
			$id = stripcslashes( substr( $line, 7, -1 ) );
		} elseif ( 0 === strpos( $line, 'msgstr "' ) && null !== $id ) {
			$str = stripcslashes( substr( $line, 8, -1 ) );
			if ( '' !== $id && '' !== $str ) {
				$cat[ $id ] = $str;
			}
			$id = null;
		}
	}
	return $cat;
}
$CATALOGS = array(
	'en' => load_po( TECHSTORE_DIR . '/languages/techstore-en_US.po' ),
	'hu' => load_po( TECHSTORE_DIR . '/languages/techstore-hu_HU.po' ),
);
function set_lang( $lang ) {
	global $CATALOGS;
	$GLOBALS['techstore_lang'] = $lang;
	$GLOBALS['catalog']        = $CATALOGS[ $lang ] ?? array();
}

require TECHSTORE_DIR . '/inc/i18n.php';
require TECHSTORE_DIR . '/inc/i18n-content.php';
require TECHSTORE_DIR . '/inc/localization.php';
require_once TECHSTORE_DIR . '/inc/legal-content.php';

$fail = 0;
function check( $name, $cond, $info = '' ) {
	global $fail;
	if ( $cond ) {
		echo "ok   $name\n";
	} else {
		$fail++;
		echo "FAIL $name " . ( '' !== $info ? "[$info]" : '' ) . "\n";
	}
}
function same( $name, $got, $want ) {
	check( $name, $got === $want, 'got=' . var_export( $got, true ) . ' want=' . var_export( $want, true ) );
}

$all   = array( 'ro', 'en', 'hu' );
$codes = array( 'ro', 'en', 'hu' );

/* ===== 1. Citirea limbii din adresă ===== */
$r = techstore_i18n_split_uri( '/hu/contact/', '', $codes );
same( 'split: /hu/contact/ -> hu, /contact/', array( $r['lang'], $r['uri'], $r['changed'] ), array( 'hu', '/contact/', true ) );
$r = techstore_i18n_split_uri( '/hu', '', $codes );
same( 'split: /hu -> hu, /', array( $r['lang'], $r['uri'] ), array( 'hu', '/' ) );
$r = techstore_i18n_split_uri( '/hu/', '', $codes );
same( 'split: /hu/ -> /', $r['uri'], '/' );
$r = techstore_i18n_split_uri( '/en/shop/page/2/?orderby=price', '', $codes );
same( 'split: păstrează parametrii', array( $r['lang'], $r['uri'] ), array( 'en', '/shop/page/2/?orderby=price' ) );
$r = techstore_i18n_split_uri( '/huge-page/', '', $codes );
same( 'split: /huge-page/ NU e prefix de limbă', array( $r['lang'], $r['uri'], $r['changed'] ), array( 'ro', '/huge-page/', false ) );
$r = techstore_i18n_split_uri( '/english-guide/', '', $codes );
same( 'split: /english-guide/ NU e prefix', $r['lang'], 'ro' );
$r = techstore_i18n_split_uri( '/contact/', '', $codes );
same( 'split: româna fără prefix neatinsă', array( $r['lang'], $r['uri'], $r['changed'] ), array( 'ro', '/contact/', false ) );
$r = techstore_i18n_split_uri( '/ro/contact/', '', $codes );
same( 'split: /ro/ nu se scoate (româna nu are prefix)', array( $r['lang'], $r['uri'] ), array( 'ro', '/ro/contact/' ) );
$r = techstore_i18n_split_uri( '/de/contact/', '', $codes );
same( 'split: limbă necunoscută neatinsă', $r['lang'], 'ro' );
$r = techstore_i18n_split_uri( '/hu/contact/', '', array( 'ro', 'en' ) );
same( 'split: maghiara oprită din setări => neatins', array( $r['lang'], $r['uri'] ), array( 'ro', '/hu/contact/' ) );
$r = techstore_i18n_split_uri( '/magazin/hu/x/', '/magazin', $codes );
same( 'split: site în subfolder, prefix după subfolder', array( $r['lang'], $r['uri'] ), array( 'hu', '/magazin/x/' ) );
$r = techstore_i18n_split_uri( '/altceva/hu/x/', '/magazin', $codes );
same( 'split: alt subfolder neatins', $r['lang'], 'ro' );
$r = techstore_i18n_split_uri( '/wp-json/techstore/v1/configurator/products?slot=cpu&ts_lang=hu', '', $codes );
same( 'split: REST cu ts_lang=hu', array( $r['lang'], $r['changed'] ), array( 'hu', false ) );
$r = techstore_i18n_split_uri( '/wp-json/techstore/v1/configurator/products?ts_lang=xx', '', $codes );
same( 'split: REST cu limbă necunoscută', $r['lang'], 'ro' );
$r = techstore_i18n_split_uri( '/contact/?ts_lang=hu', '', $codes );
same( 'split: ts_lang ignorat în afara REST', $r['lang'], 'ro' );
$r = techstore_i18n_split_uri( '/?rest_route=/techstore/v1/x&ts_lang=en', '', $codes );
same( 'split: rest_route cu ts_lang', $r['lang'], 'en' );

/* ===== 2. Prefixarea adreselor ===== */
$H = 'https://fpstech-gear.ro';
same( 'prefix: pagină', techstore_i18n_prefix_url( "$H/contact/", 'hu', $H ), "$H/hu/contact/" );
same( 'prefix: rădăcină fără slash', techstore_i18n_prefix_url( $H, 'hu', $H ), "$H/hu/" );
same( 'prefix: rădăcină cu slash', techstore_i18n_prefix_url( "$H/", 'en', $H ), "$H/en/" );
same( 'prefix: păstrează parametrii și ancora', techstore_i18n_prefix_url( "$H/shop/?a=1#x", 'hu', $H ), "$H/hu/shop/?a=1#x" );
same( 'prefix: doar parametri', techstore_i18n_prefix_url( "$H?add-to-cart=5", 'hu', $H ), "$H/hu/?add-to-cart=5" );
same( 'prefix: relativ', techstore_i18n_prefix_url( '/shop/', 'hu', $H ), '/hu/shop/' );
same( 'prefix: relativ rădăcină', techstore_i18n_prefix_url( '/', 'en', $H ), '/en/' );
same( 'prefix: româna neatinsă', techstore_i18n_prefix_url( "$H/contact/", 'ro', $H ), "$H/contact/" );
same( 'prefix: nu se dublează', techstore_i18n_prefix_url( "$H/hu/contact/", 'hu', $H ), "$H/hu/contact/" );
same( 'prefix: nu se pune peste alt prefix de limbă', techstore_i18n_prefix_url( "$H/en/contact/", 'hu', $H ), "$H/en/contact/" );
same( 'prefix: wp-admin neatins', techstore_i18n_prefix_url( "$H/wp-admin/admin-ajax.php", 'hu', $H ), "$H/wp-admin/admin-ajax.php" );
same( 'prefix: wp-login neatins', techstore_i18n_prefix_url( "$H/wp-login.php?x=1", 'hu', $H ), "$H/wp-login.php?x=1" );
same( 'prefix: wp-json neatins', techstore_i18n_prefix_url( "$H/wp-json/wc/v3/x", 'hu', $H ), "$H/wp-json/wc/v3/x" );
same( 'prefix: wp-content/uploads neatins', techstore_i18n_prefix_url( "$H/wp-content/uploads/2026/11/a.png", 'hu', $H ), "$H/wp-content/uploads/2026/11/a.png" );
same( 'prefix: fișier cu extensie neatins', techstore_i18n_prefix_url( "$H/sitemap.xml", 'hu', $H ), "$H/sitemap.xml" );
same( 'prefix: xmlrpc neatins', techstore_i18n_prefix_url( "$H/xmlrpc.php", 'hu', $H ), "$H/xmlrpc.php" );
same( 'prefix: wc-api neatins', techstore_i18n_prefix_url( "$H/wc-api/wc_gateway/", 'hu', $H ), "$H/wc-api/wc_gateway/" );
same( 'prefix: feed neatins', techstore_i18n_prefix_url( "$H/feed/", 'hu', $H ), "$H/feed/" );
same( 'prefix: site extern neatins', techstore_i18n_prefix_url( 'https://alt-site.ro/contact/', 'hu', $H ), 'https://alt-site.ro/contact/' );
same( 'prefix: domeniu care începe la fel NU e al nostru', techstore_i18n_prefix_url( 'https://fpstech-gear.ro.evil.com/x/', 'hu', $H ), 'https://fpstech-gear.ro.evil.com/x/' );
same( 'prefix: mailto neatins', techstore_i18n_prefix_url( 'mailto:a@b.ro', 'hu', $H ), 'mailto:a@b.ro' );
same( 'prefix: tel neatins', techstore_i18n_prefix_url( 'tel:0732', 'hu', $H ), 'tel:0732' );
same( 'prefix: ancoră neatinsă', techstore_i18n_prefix_url( '#sus', 'hu', $H ), '#sus' );
same( 'prefix: gol', techstore_i18n_prefix_url( '', 'hu', $H ), '' );
same( 'prefix: //protocol-relativ neatins', techstore_i18n_prefix_url( '//cdn.exemplu.ro/x', 'hu', $H ), '//cdn.exemplu.ro/x' );
same( 'prefix: subfolder, absolut', techstore_i18n_prefix_url( 'https://exemplu.ro/magazin/shop/', 'hu', 'https://exemplu.ro/magazin' ), 'https://exemplu.ro/magazin/hu/shop/' );
same( 'prefix: subfolder, relativ', techstore_i18n_prefix_url( '/magazin/shop/', 'hu', 'https://exemplu.ro/magazin' ), '/magazin/hu/shop/' );
same( 'prefix: categorie de produs', techstore_i18n_prefix_url( "$H/product-category/componente-pc/procesoare/", 'en', $H ), "$H/en/product-category/componente-pc/procesoare/" );

/* ===== 3. Adresa paginii curente în altă limbă (comutator) ===== */
$_SERVER['REQUEST_URI'] = '/contact/?utm=1';
unset( $GLOBALS['techstore_orig_uri'] );
same( 'comutator: din română în maghiară', techstore_i18n_url_for_lang( 'hu' ), "$H/hu/contact/?utm=1" );
same( 'comutator: română rămâne română', techstore_i18n_url_for_lang( 'ro' ), "$H/contact/?utm=1" );
$GLOBALS['techstore_orig_uri'] = '/hu/shop/page/2/';
same( 'comutator: din maghiară în engleză', techstore_i18n_url_for_lang( 'en' ), "$H/en/shop/page/2/" );
same( 'comutator: din maghiară în română', techstore_i18n_url_for_lang( 'ro' ), "$H/shop/page/2/" );
$GLOBALS['techstore_orig_uri'] = '/hu/';
same( 'comutator: pagina principală HU -> RO', techstore_i18n_url_for_lang( 'ro' ), "$H/" );
$GLOBALS['techstore_orig_uri'] = '/';
same( 'comutator: pagina principală RO -> EN', techstore_i18n_url_for_lang( 'en' ), "$H/en/" );
$GLOBALS['techstore_orig_uri'] = '/hu/shop/?filter_socket=am5&ts_lang=hu';
same( 'comutator: scoate ts_lang', techstore_i18n_url_for_lang( 'en' ), "$H/en/shop/?filter_socket=am5" );
unset( $GLOBALS['techstore_orig_uri'] );

/* ===== 4. Pornirea completă (boot) ===== */
$GLOBALS['switched'] = array();
$GLOBALS['locale']   = 'en_US';
$_SERVER['REQUEST_URI'] = '/hu/contact/?x=1';
unset( $_SERVER['PATH_INFO'], $GLOBALS['techstore_orig_uri'] );
techstore_i18n_boot();
same( 'boot: limba = hu', techstore_lang(), 'hu' );
same( 'boot: REQUEST_URI fără prefix pentru WordPress', $_SERVER['REQUEST_URI'], '/contact/?x=1' );
same( 'boot: adresa originală păstrată', $GLOBALS['techstore_orig_uri'], '/hu/contact/?x=1' );
same( 'boot: filtrul locale = hu_HU', $GLOBALS['switched'], array( 'hu_HU' ) );
// după parse_request adresa originală revine
foreach ( $GLOBALS['filters']['parse_request'] as $cb ) {
	$cb();
}
same( 'boot: după parse_request REQUEST_URI e cea originală', $_SERVER['REQUEST_URI'], '/hu/contact/?x=1' );

$GLOBALS['switched'] = array();
$GLOBALS['locale']   = 'en_US';
$_SERVER['REQUEST_URI'] = '/contact/';
unset( $GLOBALS['techstore_orig_uri'] );
techstore_i18n_boot();
same( 'boot: româna fără prefix: limba ro', techstore_lang(), 'ro' );
same( 'boot: româna: REQUEST_URI neschimbat', $_SERVER['REQUEST_URI'], '/contact/' );
same( 'boot: româna: filtrul locale = ro_RO (WooCommerce în română dacă pachetul e instalat)', $GLOBALS['switched'], array( 'ro_RO' ) );

$GLOBALS['locale'] = 'hu_HU';
$GLOBALS['switched'] = array();
$_SERVER['REQUEST_URI'] = '/hu/x/';
techstore_i18n_boot();
same( 'boot: /hu/ => filtrul locale hu_HU (fără switch_to_locale, care refuză limbile neinstalate)', $GLOBALS['switched'], array( 'hu_HU' ) );

$GLOBALS['admin'] = true;
$_SERVER['REQUEST_URI'] = '/hu/wp-admin/';
$GLOBALS['locale'] = 'en_US';
$GLOBALS['switched'] = array();
techstore_i18n_boot();
same( 'boot: administrarea nu e atinsă', array( techstore_lang(), $_SERVER['REQUEST_URI'], $GLOBALS['switched'] ), array( 'ro', '/hu/wp-admin/', array() ) );

// AJAX din pagina maghiară
$GLOBALS['ajax'] = true;
$_SERVER['REQUEST_URI']  = '/wp-admin/admin-ajax.php';
$_SERVER['HTTP_REFERER'] = 'https://fpstech-gear.ro/hu/shop/';
techstore_i18n_boot();
same( 'boot: AJAX cu referer /hu/ => hu (REQUEST_URI neatins)', array( techstore_lang(), $_SERVER['REQUEST_URI'] ), array( 'hu', '/wp-admin/admin-ajax.php' ) );
$_SERVER['HTTP_REFERER'] = 'https://fpstech-gear.ro/wp-admin/edit.php';
$GLOBALS['switched'] = array();
techstore_i18n_boot();
same( 'boot: AJAX din administrare => nimic', array( techstore_lang(), $GLOBALS['switched'] ), array( 'ro', array() ) );
$_SERVER['HTTP_REFERER'] = 'https://alt-site.ro/hu/shop/';
techstore_i18n_boot();
same( 'boot: AJAX cu referer extern => ignorat', techstore_lang(), 'ro' );
$GLOBALS['admin'] = false;
$GLOBALS['ajax']  = false;
unset( $_SERVER['HTTP_REFERER'] );

$GLOBALS['opts']['lang_enabled'] = false;
$_SERVER['REQUEST_URI'] = '/hu/contact/';
techstore_i18n_boot();
same( 'boot: sistem oprit din setări => totul rămâne ca înainte', array( techstore_lang(), $_SERVER['REQUEST_URI'] ), array( 'ro', '/hu/contact/' ) );
$GLOBALS['opts']['lang_enabled'] = true;
$GLOBALS['opts']['safe_mode']    = true;
techstore_i18n_boot();
same( 'boot: Modul sigur oprește sistemul', techstore_lang(), 'ro' );
$GLOBALS['opts']['safe_mode'] = false;
$GLOBALS['opts']['lang_en']   = false;
$GLOBALS['opts']['lang_hu']   = false;
techstore_i18n_boot();
same( 'boot: fără nicio limbă suplimentară => oprit', techstore_lang(), 'ro' );
$GLOBALS['opts']['lang_en'] = true;
$GLOBALS['opts']['lang_hu'] = true;

/* ===== 5. Filtrul home_url ===== */
set_lang( 'hu' );
$GLOBALS['techstore_parsing_request'] = false;
same( 'home_url: pagină în HU', techstore_i18n_filter_home_url( "$H/shop/", '/shop/', null ), "$H/hu/shop/" );
same( 'home_url: rădăcina în HU', techstore_i18n_filter_home_url( $H, '', null ), "$H/hu/" );
same( 'home_url: relativ', techstore_i18n_filter_home_url( '/', '/', 'relative' ), '/hu/' );
same( 'home_url: REST neatins', techstore_i18n_filter_home_url( "$H/wp-json/", '/wp-json/', 'rest' ), "$H/wp-json/" );
$GLOBALS['techstore_parsing_request'] = true;
same( 'home_url: neatins în timp ce WordPress parsează cererea', techstore_i18n_filter_home_url( $H, '', null ), $H );
$GLOBALS['techstore_parsing_request'] = false;
$GLOBALS['admin'] = true;
same( 'home_url: neatins în administrare', techstore_i18n_filter_home_url( "$H/shop/", '/shop/', null ), "$H/shop/" );
$GLOBALS['ajax'] = true;
same( 'home_url: prefixat în AJAX public', techstore_i18n_filter_home_url( "$H/shop/", '/shop/', null ), "$H/hu/shop/" );
$GLOBALS['admin'] = false;
$GLOBALS['ajax']  = false;
set_lang( 'ro' );
same( 'home_url: româna neatinsă', techstore_i18n_filter_home_url( "$H/shop/", '/shop/', null ), "$H/shop/" );

/* ===== 6. Traducerea textelor (catalog real) ===== */
set_lang( 'hu' );
same( 't: maghiară', techstore_t( 'Adaugă în coș' ), 'Kosárba' );
set_lang( 'en' );
same( 't: engleză', techstore_t( 'Adaugă în coș' ), 'Add to cart' );
same( 't: text necunoscut rămâne neschimbat', techstore_t( 'Un text scris de client' ), 'Un text scris de client' );
same( 't: gol', techstore_t( '' ), '' );
set_lang( 'ro' );
same( 't: româna rămâne neschimbată', techstore_t( 'Adaugă în coș' ), 'Adaugă în coș' );
set_lang( 'hu' );
$GLOBALS['opts']['lang_custom_hu'] = "# comentariu\nText scris de client => Ügyfél által írt szöveg\nAdaugă în coș => Egyedi kosár\nrând fără separator\n  Spații  =>  Szóközök  ";
same( 't: traducere proprie', techstore_t( 'Text scris de client' ), 'Ügyfél által írt szöveg' );
same( 't: traducerea proprie are prioritate față de catalog', techstore_t( 'Adaugă în coș' ), 'Egyedi kosár' );
same( 't: perechea cu spații se curăță', techstore_t( 'Spații' ), 'Szóközök' );
same( 'parse_custom: 3 perechi valide', count( techstore_i18n_parse_custom( $GLOBALS['opts']['lang_custom_hu'] ) ), 3 );
$GLOBALS['opts']['lang_custom_hu'] = '';

// valori de setări
same( 'opțiune: text tradus', techstore_i18n_translate_option( 'own_stock_delivery', 'Livrare în 24–48h' ), 'Szállítás 24–48 órán belül' );
same( 'opțiune: adresa neatinsă', techstore_i18n_translate_option( 'x', 'https://exemplu.ro/Adaugă în coș' ), 'https://exemplu.ro/Adaugă în coș' );
same( 'opțiune: email neatins', techstore_i18n_translate_option( 'email', 'a@b.ro' ), 'a@b.ro' );
same( 'opțiune: telefon neatins', techstore_i18n_translate_option( 'phone', '0732 679 120' ), '0732 679 120' );
same( 'opțiune: calea neatinsă', techstore_i18n_translate_option( 'u', '/contact/' ), '/contact/' );
$GLOBALS['opts']['own_stock_label'] = 'În stoc';
same( 'techstore_opt: tradus în HU', techstore_opt( 'own_stock_label' ), 'Raktáron' );
set_lang( 'ro' );
same( 'techstore_opt: românește neatins', techstore_opt( 'own_stock_label' ), 'În stoc' );
$GLOBALS['opts']['lang_custom_en'] = 'x => y';
set_lang( 'en' );
same( 'techstore_opt(lang_custom_*) nu intră în ciclu', techstore_opt( 'lang_custom_en' ), 'x => y' );

/* ===== 7. Traducerea HTML-ului: pagina principală reală ===== */
$hero = file_get_contents( TECHSTORE_DIR . '/patterns/hero.php' );
$hero = preg_replace( '/<\?php.*?\?>/s', '', $hero );
set_lang( 'hu' );
$out = techstore_i18n_translate_html( $hero );
check( 'html: titlul hero tradus în HU', str_contains( $out, 'Számítógép-alkatrészek, helyesen kiválasztva.' ) && str_contains( $out, 'Gyorsan szállítva.' ) );
check( 'html: butoanele traduse', str_contains( $out, '>Termékek megtekintése<' ) && str_contains( $out, '>Állítsa össze a PC-jét<' ) );
check( 'html: structura, clasele și linkurile neatinse', str_contains( $out, 'class="wp-block-button__link wp-element-button" href="/magazin/"' ) && str_contains( $out, '<span class="ts-muted">' ) );
check( 'html: comentariile de bloc neatinse', str_contains( $out, '<!-- wp:heading {"level":1,"className":"ts-hero__title"} -->' ) );
check( 'html: nicio frază românească rămasă din hero', ! str_contains( $out, 'Verificare compatibilitate gratuită' ) && ! str_contains( $out, 'Vezi produsele' ) );
set_lang( 'en' );
$out_en = techstore_i18n_translate_html( $hero );
check( 'html: engleză', str_contains( $out_en, 'Computer parts, chosen right.' ) && str_contains( $out_en, 'Delivered fast.' ) );
set_lang( 'ro' );
same( 'html: româna returnează exact aceeași pagină', techstore_i18n_translate_html( $hero ), $hero );

set_lang( 'hu' );
same( 'html: entități (&amp;) decodate la căutare', techstore_i18n_translate_html( '<span>SSD &amp; stocare</span>' ), '<span>SSD és tárhely</span>' );
same( 'html: caractere speciale din traducere sunt scăpate', techstore_i18n_translate_html( '<p>Cere o ofertă</p>' ), '<p>Árajánlatot kérek</p>' );
same( 'html: spațiile din jur se păstrează', techstore_i18n_translate_html( "<p>\n  Cere o ofertă \n</p>" ), "<p>\n  Árajánlatot kérek \n</p>" );
same( 'html: script și style neatinse', techstore_i18n_translate_html( '<script>var a="Cere o ofertă";</script><style>.x::after{content:"Cere o ofertă"}</style>' ), '<script>var a="Cere o ofertă";</script><style>.x::after{content:"Cere o ofertă"}</style>' );
same( 'html: atributele neatinse', techstore_i18n_translate_html( '<a title="Cere o ofertă" href="/x/">Cere o ofertă</a>' ), '<a title="Cere o ofertă" href="/x/">Árajánlatot kérek</a>' );
same( 'html: text necunoscut neatins', techstore_i18n_translate_html( '<p>Ceva scris de client.</p>' ), '<p>Ceva scris de client.</p>' );
same( 'html: șir gol', techstore_i18n_translate_html( '' ), '' );
same( 'html: text simplu fără etichete', techstore_i18n_translate_html( 'Cere o ofertă' ), 'Árajánlatot kérek' );

/* ===== 8. Linkurile din conținut ===== */
set_lang( 'hu' );
$html = '<a href="https://fpstech-gear.ro/shop/">Shop</a> <a href=\'/contact/\'>C</a> <a href="https://altsite.ro/">E</a> <a href="mailto:a@b.ro">M</a> <img src="https://fpstech-gear.ro/wp-content/uploads/a.png"> <a href="https://fpstech-gear.ro/wp-content/uploads/a.pdf">P</a> <a href="#x">A</a> <a href="https://fpstech-gear.ro/hu/deja/">D</a>';
$out  = techstore_i18n_localize_links( $html );
check( 'linkuri: absolut intern prefixat', str_contains( $out, 'href="https://fpstech-gear.ro/hu/shop/"' ) );
check( 'linkuri: relativ intern prefixat (ghilimele simple)', str_contains( $out, "href='/hu/contact/'" ) );
check( 'linkuri: extern, mailto, ancoră, fișier, src, deja prefixat neatinse', str_contains( $out, 'href="https://altsite.ro/"' ) && str_contains( $out, 'href="mailto:a@b.ro"' ) && str_contains( $out, 'href="#x"' ) && str_contains( $out, 'wp-content/uploads/a.pdf"' ) && str_contains( $out, 'src="https://fpstech-gear.ro/wp-content/uploads/a.png"' ) && substr_count( $out, '/hu/deja/' ) === 1 && ! str_contains( $out, '/hu/hu/' ) );
set_lang( 'ro' );
same( 'linkuri: româna neatinsă', techstore_i18n_localize_links( $html ), $html );

/* ===== 9. Filtre de afișare ===== */
set_lang( 'hu' );
same( 'titlu: Contact', techstore_i18n_title( 'Contact' ), 'Kapcsolat' );
same( 'titlu: Termeni și Condiții', techstore_i18n_title( 'Termeni și Condiții' ), 'Általános szerződési feltételek' );
same( 'titlu: pagina WooCommerce în engleză (Cart)', techstore_i18n_title( 'Cart' ), 'Kosár' );
same( 'titlu: necunoscut neatins', techstore_i18n_title( 'Oferta mea' ), 'Oferta mea' );
$parts = techstore_i18n_document_title( array( 'title' => 'Despre noi', 'site' => 'FPSGEAR' ) );
same( 'document_title: titlul tradus, numele site-ului neatins', $parts, array( 'title' => 'Rólunk', 'site' => 'FPSGEAR' ) );
$items = array( (object) array( 'title' => 'Periferice', 'url' => "$H/despre/", 'type' => 'custom' ), (object) array( 'title' => 'Contact', 'url' => "$H/contact/", 'type' => 'post_type' ) );
$items = techstore_i18n_menu_items( $items );
same( 'meniu: etichete traduse', array( $items[0]->title, $items[1]->title ), array( 'Perifériák', 'Kapcsolat' ) );
same( 'meniu: link personalizat prefixat, link de pagină neatins (vine deja prefixat din permalink)', array( $items[0]->url, $items[1]->url ), array( "$H/hu/despre/", "$H/contact/" ) );
$term = new WP_Term();
$term->name = 'Plăci video';
same( 'categorie: nume tradus', techstore_i18n_term( $term, 'product_cat' )->name, 'Videókártyák' );
$term->name = 'Socket';
same( 'atribut (valoare pa_*): necunoscut rămâne', techstore_i18n_term( $term, 'pa_socket' )->name, 'Foglalat' );
$term->name = 'Plăci video';
same( 'alte taxonomii neatinse', techstore_i18n_term( $term, 'category' )->name, 'Plăci video' );
same( 'atribut: eticheta tradusă', techstore_i18n_attribute_label( 'Tip memorie' ), 'Memóriatípus' );
set_lang( 'ro' );
same( 'titlu: româna neatinsă', techstore_i18n_title( 'Contact' ), 'Contact' );

/* ===== 10. Comutatorul de limbă ===== */
set_lang( 'hu' );
$GLOBALS['techstore_orig_uri'] = '/hu/contact/';
$sw = techstore_language_switcher_html();
check( 'comutator: 3 linkuri RO EN HU', 3 === substr_count( $sw, 'class="ts-lang__item' ) && str_contains( $sw, '>RO<' ) && str_contains( $sw, '>EN<' ) && str_contains( $sw, '>HU<' ) );
check( 'comutator: limba curentă marcată (HU) și aria-current', preg_match( '/is-current" href="[^"]*\/hu\/contact\/" hreflang="hu" lang="hu" title="Magyar" aria-current="true">HU</', $sw ) === 1, $sw );
check( 'comutator: link spre română fără prefix', str_contains( $sw, 'href="https://fpstech-gear.ro/contact/" hreflang="ro"' ) );
check( 'comutator: link spre engleză', str_contains( $sw, 'href="https://fpstech-gear.ro/en/contact/" hreflang="en"' ) );
check( 'comutator: o singură limbă curentă', 1 === substr_count( $sw, 'aria-current' ) );
$GLOBALS['opts']['lang_en'] = false;
$sw = techstore_language_switcher_html();
check( 'comutator: engleza oprită din setări nu apare', ! str_contains( $sw, '>EN<' ) && str_contains( $sw, '>HU<' ) );
$GLOBALS['opts']['lang_en'] = true;
$GLOBALS['opts']['lang_enabled'] = false;
same( 'comutator: sistem oprit => nimic', techstore_language_switcher_html(), '' );
$GLOBALS['opts']['lang_enabled'] = true;
unset( $GLOBALS['techstore_orig_uri'] );

ob_start();
techstore_i18n_hreflang();
$hl = ob_get_clean();
check( 'hreflang: ro, en, hu și x-default', 4 === substr_count( $hl, '<link rel="alternate"' ) && str_contains( $hl, 'hreflang="x-default"' ) );

/* ===== 11. Prețuri ===== */
set_lang( 'ro' );
same( 'preț: RO zecimal', techstore_i18n_decimal_sep( ',' ), ',' );
same( 'preț: RO mii', techstore_i18n_thousand_sep( '.' ), '.' );
same( 'preț: RO simbol', techstore_i18n_currency_symbol( 'lei', 'RON' ), 'lei' );
set_lang( 'hu' );
same( 'preț: HU zecimal', techstore_i18n_decimal_sep( ',' ), ',' );
same( 'preț: HU mii = spațiu fix', techstore_i18n_thousand_sep( '.' ), "\xC2\xA0" );
same( 'preț: HU simbol', techstore_i18n_currency_symbol( 'lei', 'RON' ), 'lej' );
set_lang( 'en' );
same( 'preț: EN zecimal', techstore_i18n_decimal_sep( ',' ), '.' );
same( 'preț: EN mii', techstore_i18n_thousand_sep( '.' ), ',' );
same( 'preț: EN simbol', techstore_i18n_currency_symbol( 'lei', 'RON' ), 'RON' );
same( 'preț: altă monedă neatinsă', techstore_i18n_currency_symbol( '€', 'EUR' ), '€' );

/* ===== 12. Traduceri de rezervă WooCommerce / WordPress ===== */
set_lang( 'ro' );
same( 'rezervă RO: Add to cart', techstore_fallback_gettext( 'Add to cart', 'Add to cart', 'woocommerce' ), 'Adaugă în coș' );
same( 'rezervă RO: deja tradus => neatins', techstore_fallback_gettext( 'Adaugă', 'Add to cart', 'woocommerce' ), 'Adaugă' );
same( 'rezervă RO: domeniu străin neatins', techstore_fallback_gettext( 'Add to cart', 'Add to cart', 'alt-plugin' ), 'Add to cart' );
same( 'rezervă RO: WordPress (default) – Cancel Reply', techstore_fallback_gettext( 'Cancel Reply', 'Cancel Reply', 'default' ), 'Anulează răspunsul' );
same( 'rezervă RO: formular de plată', techstore_fallback_gettext( 'First name', 'First name', 'woocommerce' ), 'Prenume' );
set_lang( 'hu' );
same( 'rezervă HU: Add to cart', techstore_fallback_gettext( 'Add to cart', 'Add to cart', 'woocommerce' ), 'Kosárba' );
same( 'rezervă HU: Login (Blocksy)', techstore_fallback_gettext( 'Login', 'Login', 'blocksy' ), 'Bejelentkezés' );
same( 'rezervă HU: formular de plată', techstore_fallback_gettext( 'Postcode / ZIP', 'Postcode / ZIP', 'woocommerce' ), 'Irányítószám' );
set_lang( 'en' );
same( 'rezervă EN: nu schimbă nimic (textele sunt deja în engleză)', techstore_fallback_gettext( 'Add to cart', 'Add to cart', 'woocommerce' ), 'Add to cart' );
set_lang( 'ro' );
same( 'rezervă RO: contor WC10 (plural)', techstore_fallback_ngettext( 'Showing all %1$d results', 'Showing all %1$d result', 'Showing all %1$d results', 4, 'woocommerce' ), 'Se afișează toate cele %1$d rezultate' );
set_lang( 'hu' );
same( 'rezervă HU: contor WC10 (plural)', techstore_fallback_ngettext( 'Showing all %1$d results', 'Showing all %1$d result', 'Showing all %1$d results', 4, 'woocommerce' ), 'Összesen %1$d találat' );
same( 'rezervă HU: contor ca sprintf', sprintf( techstore_fallback_ngettext( 'Showing all %1$d results', 'Showing all %1$d result', 'Showing all %1$d results', 4, 'woocommerce' ) . '%2$s', 4, '' ), 'Összesen 4 találat' );
same( 'rezervă HU: paginat (context)', techstore_fallback_ngettext_context( 'x', 'Showing %1$d&ndash;%2$d of %3$d result', 'Showing %1$d&ndash;%2$d of %3$d results', 40, 'ctx', 'woocommerce' ), 'x' );
same( 'rezervă: titlu metodă de plată RO/HU', array( ( function () { set_lang( 'ro' ); return techstore_fallback_text( 'Cash on delivery' ); } )(), ( function () { set_lang( 'hu' ); return techstore_fallback_text( 'Cash on delivery' ); } )() ), array( 'Ramburs la livrare', 'Utánvét' ) );
set_lang( 'hu' );
same( 'rezervă: eticheta livrării „Free shipping: 0 lei”', techstore_fallback_shipping_label( 'Free shipping: 0 lej' ), 'Ingyenes szállítás: 0 lej' );
same( 'rezervă: text necunoscut neatins', techstore_fallback_text( 'Altceva' ), 'Altceva' );
// Titluri pagini WooCommerce pe site-ul în română.
set_lang( 'ro' );
function wc_get_page_id( $p ) { return array( 'cart' => 11, 'checkout' => 12, 'myaccount' => 13, 'shop' => 10 )[ $p ] ?? 0; }
same( 'titlu RO: Cart -> Coș', techstore_wc_page_title( 'Cart', 11 ), 'Coș' );
same( 'titlu RO: Checkout -> Finalizare comandă', techstore_wc_page_title( 'Checkout', 12 ), 'Finalizare comandă' );
same( 'titlu RO: My account -> Contul meu', techstore_wc_page_title( 'My account', 13 ), 'Contul meu' );
same( 'titlu RO: titlu deja schimbat de administrator rămâne', techstore_wc_page_title( 'Coșul meu', 11 ), 'Coșul meu' );
same( 'titlu RO: altă pagină neatinsă', techstore_wc_page_title( 'Cart', 99 ), 'Cart' );
set_lang( 'hu' );
same( 'titlu HU: nu se atinge (traduce catalogul)', techstore_wc_page_title( 'Cart', 11 ), 'Cart' );

/* ===== 13. Textele JavaScript ale configuratorului ===== */
set_lang( 'ro' );
require_once TECHSTORE_DIR . '/inc/i18n/../../inc/helpers.php';
$cfg = file_get_contents( TECHSTORE_DIR . '/inc/configurator.php' );
preg_match( '/function techstore_configurator_js_strings\(\).*?\n}\n/s', $cfg, $m1 );
preg_match( '/function techstore_configurator_i18n\(\).*?\n}\n/s', $cfg, $m2 );
eval( $m1[0] . $m2[0] );
same( 'configurator JS: în română nu se trimite nimic', techstore_configurator_i18n(), array() );
set_lang( 'hu' );
$map = techstore_configurator_i18n();
check( 'configurator JS: toate cele ' . count( techstore_configurator_js_strings() ) . ' texte sunt traduse în HU', count( $map ) === count( techstore_configurator_js_strings() ) && ! array_filter( $map, fn( $v, $k ) => $v === $k && preg_match( '/[ăâîșț]/u', $k ), ARRAY_FILTER_USE_BOTH ) );
same( 'configurator JS: exemplu HU', $map['Elimină tot'], 'Összes eltávolítása' );
set_lang( 'en' );
$map = techstore_configurator_i18n();
same( 'configurator JS: exemplu EN', $map['Socket diferit: procesorul e %1$s, placa de bază e %2$s.'], 'Socket mismatch: the processor is %1$s, the motherboard is %2$s.' );

/* ===== 14. Conținutul paginii: legal + traduceri ===== */
require_once TECHSTORE_DIR . '/inc/legal-content.php';
function esc_html_x( $s ) { return $s; }
function sanitize_title( $s ) { return $s; }
function get_post_field() { return 'garantie'; }
function get_the_ID() { return 5; }
set_lang( 'hu' );
$pages = techstore_legal_pages( 'hu' );
check( 'legal HU: 10 pagini, titlurile în maghiară', count( $pages ) === 10 && 'Garancia' === $pages['garantie'][0] && 'Süti-szabályzat' === $pages['politica-de-cookies'][0] );
$pages_en = techstore_legal_pages( 'en' );
check( 'legal EN: 10 pagini', count( $pages_en ) === 10 && 'Warranty' === $pages_en['garantie'][0] );
$ro_pages = techstore_legal_pages();
check( 'legal RO: șabloanele românești neatinse', 'Garanție' === $ro_pages['garantie'][0] );
$blocks = techstore_legal_to_blocks( $pages['garantie'][1] );
// v3.2.0 – NETOPIA: pagina de retragere și politica de anulare.
check( 'legal: paginile noi există în RO/EN/HU', isset( $ro_pages['retragere-din-contract'], $ro_pages['politica-de-anulare'], $pages['retragere-din-contract'], $pages_en['politica-de-anulare'] ) );
$wd_blocks = techstore_legal_to_blocks( $ro_pages['retragere-din-contract'][1] );
check( 'retragere: formularul e bloc shortcode separat (nu în <p>)', str_contains( $wd_blocks, '<!-- wp:shortcode -->[techstore_retragere]<!-- /wp:shortcode -->' ) && ! str_contains( $wd_blocks, '<p>[techstore_retragere]' ) );
check( 'termeni: rolul de comerciant și emitentul facturii', str_contains( $ro_pages['termeni-si-conditii'][1], '## 2. Rolul nostru în vânzare' ) && str_contains( $ro_pages['termeni-si-conditii'][1], 'emitentul facturii' ) && str_contains( $ro_pages['termeni-si-conditii'][1], '## 5. Anularea comenzii' ) );
check( 'termeni EN/HU: aceleași secțiuni noi', str_contains( $pages_en['termeni-si-conditii'][1], '## 2. Our role in the sale' ) && str_contains( $pages['termeni-si-conditii'][1], '## 2. Szerepünk az értékesítésben' ) );
$note_blocks = techstore_legal_to_blocks( $ro_pages['garantie'][1] );
$hidden      = techstore_legal_hide_note( $note_blocks );
check( 'nota de început: nu se afișează niciodată, restul neatins', ! str_contains( $hidden, 'ts-legal-note' ) && ! str_contains( $hidden, 'Text de început' ) && str_contains( $hidden, 'Garanția legală de conformitate' ) );
$rendered = '<p class="ts-legal-note wp-block-paragraph">Text de început generat de tema Tech Store. <span hidden>techstore-legal-template</span></p>' . "\n" . '<p class="wp-block-paragraph">Acești termeni</p>';
same( 'nota de început: scoasă și din HTML deja randat (termenii de la checkout)', techstore_legal_hide_note( $rendered ), '<p class="wp-block-paragraph">Acești termeni</p>' );
check( 'GDPR: pagina există în RO/EN/HU, cu drepturile și ANSPDCP', isset( $ro_pages['politica-gdpr'], $pages['politica-gdpr'], $pages_en['politica-gdpr'] ) && str_contains( $ro_pages['politica-gdpr'][1], 'Dreptul la portabilitate' ) && str_contains( $ro_pages['politica-gdpr'][1], 'ANSPDCP' ) );
$tc_blocks = techstore_legal_to_blocks( $ro_pages['termeni-si-conditii'][1] );
check( 'link automat: paranteza de după adresă nu intră în link', str_contains( $tc_blocks, 'href="https://anpc.ro/sal/"' ) && ! str_contains( $tc_blocks, 'sal/)"' ) && str_contains( $tc_blocks, 'href="https://reclamatiisal.anpc.ro"' ) );
$ro_note = 'Text de început generat de tema Tech Store.';
$stored  = techstore_legal_to_blocks( $ro_pages['garantie'][1] ); // pagina salvată în baza de date (română)
$content = techstore_i18n_content( $stored );
check( 'pagină legală salvată în română: la /hu/ se regenerează din șablonul maghiar', str_contains( $content, 'Jogszabályi megfelelőségi garancia' ) && ! str_contains( $content, 'Garanția legală de conformitate' ) );
check( 'pagină legală HU: nota de început tradusă', str_contains( $content, 'kiinduló szöveg' ) && ! str_contains( $content, $ro_note ) );
check( 'pagină legală HU: shortcode-urile păstrate (datele firmei se completează la afișare)', str_contains( $content, '[techstore_firma camp="email"]' ) );
set_lang( 'en' );
$content = techstore_i18n_content( $stored );
check( 'pagină legală EN regenerată', str_contains( $content, 'Legal guarantee of conformity' ) && str_contains( $content, 'Starting text generated' ) );
set_lang( 'ro' );
same( 'pagină legală RO: conținutul neatins', techstore_i18n_content( $stored ), $stored );
set_lang( 'hu' );
$edited = '<!-- wp:paragraph --><p>Garanție scrisă de mine.</p><!-- /wp:paragraph -->';
same( 'pagină editată manual (fără marcaj): nu se regenerează', techstore_i18n_content( $edited ), $edited );
$home_html = '<!-- wp:paragraph {"className":"ts-eyebrow"} --><p class="ts-eyebrow">Asamblare PC</p><!-- /wp:paragraph --><a href="https://fpstech-gear.ro/contact/">Cere o ofertă</a>';
same( 'conținut: text tradus și link cu prefix', techstore_i18n_content( $home_html ), '<!-- wp:paragraph {"className":"ts-eyebrow"} --><p class="ts-eyebrow">PC-összeszerelés</p><!-- /wp:paragraph --><a href="https://fpstech-gear.ro/hu/contact/">Árajánlatot kérek</a>' );

echo $fail ? "\n$fail FAILED\n" : "\nALL PASSED\n";
exit( $fail ? 1 : 0 );
