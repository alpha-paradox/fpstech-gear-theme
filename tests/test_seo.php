<?php
/**
 * Teste pentru inc/seo.php și inc/admin/seo-panel.php (fără WordPress, cu simulări minime).
 * Traducerile sunt cele REALE din languages/*.po.
 *
 * Rulare: php tests/test_seo.php
 */

define( 'ABSPATH', __DIR__ );
define( 'TECHSTORE_DIR', dirname( __DIR__ ) . '/blocksy-child-techstore' );
define( 'RANK_MATH_VERSION', '1.0.283' );

$GLOBALS['opts']      = array(
	'seo_translate' => true, 'seo_fallback' => true, 'seo_auto_meta' => true, 'seo_faceted' => true, 'seo_robots_txt' => true,
	'phone' => '0732 123 456', 'email' => 'contact@fpstech-gear.ro', 'footer_about' => 'Componente PC, periferice și sisteme gaming.',
);
$GLOBALS['lang']      = 'ro';
$GLOBALS['hooks']     = array();
$GLOBALS['options']   = array();
$GLOBALS['postmeta']  = array();
$GLOBALS['query']     = array();
$GLOBALS['conditions'] = array();
$GLOBALS['pages']     = array( 'contact' => 12, 'configurator-pc' => 13, 'termeni-si-conditii' => 14 );

function add_filter( $tag, $fn, $prio = 10, $args = 1 ) { $GLOBALS['hooks'][ $tag ][] = $fn; }
function add_action( $tag, $fn, $prio = 10, $args = 1 ) { $GLOBALS['hooks'][ $tag ][] = $fn; }
function do_action( $tag ) {}
function apply_filters( $tag, $v ) { return $v; }
function techstore_opt( $k ) { return $GLOBALS['opts'][ $k ] ?? null; }
function techstore_settings() { return $GLOBALS['opts']; }
function techstore_lang() { return $GLOBALS['lang']; }
function techstore_is_translated_lang() { return 'ro' !== $GLOBALS['lang']; }
function wp_strip_all_tags( $s ) { return strip_tags( (string) $s ); }
function get_bloginfo( $k ) { return 'FpsTech Gear'; }
function post_password_required() { return false; }
function get_the_title() { return $GLOBALS['conditions']['title'] ?? ''; }
function get_queried_object() { return $GLOBALS['conditions']['term'] ?? null; }
function is_shop() { return ! empty( $GLOBALS['conditions']['shop'] ); }
function is_product_category() { return ! empty( $GLOBALS['conditions']['cat'] ); }
function is_search() { return ! empty( $GLOBALS['conditions']['search'] ); }
function is_paged() { return ! empty( $GLOBALS['conditions']['paged'] ); }
function get_query_var( $k ) { return $GLOBALS['conditions']['paged'] ?? 0; }
function get_post_field( $f, $id ) { return $GLOBALS['conditions']['slug'] ?? ''; }
function get_the_terms( $id, $tax ) { return $GLOBALS['conditions']['terms'] ?? false; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function is_404() { return ! empty( $GLOBALS['conditions']['404'] ); }
function is_singular() { return ! empty( $GLOBALS['conditions']['singular'] ); }
function is_front_page() { return ! empty( $GLOBALS['conditions']['front'] ); }
function is_tax() { return ! empty( $GLOBALS['conditions']['tax'] ); }
function is_category() { return false; }
function is_tag() { return false; }
function is_cart() { return ! empty( $GLOBALS['conditions']['cart'] ); }
function get_queried_object_id() { return $GLOBALS['conditions']['id'] ?? 0; }
function get_post_status( $id ) { return $GLOBALS['conditions']['status'] ?? 'publish'; }
function get_term_meta( $id, $k, $single = false ) { return $GLOBALS['conditions']['term_meta'] ?? ''; }
function absint( $v ) { return abs( (int) $v ); }
function is_product() { return ! empty( $GLOBALS['conditions']['product'] ); }
function wp_json_encode( $v, $f = 0 ) { return json_encode( $v, $f ); }
function home_url( $p = '' ) { return 'https://fpstech-gear.ro' . $p; }
function admin_url( $p = '' ) { return 'https://fpstech-gear.ro/wp-admin/' . $p; }
function get_theme_mod( $k ) { return 'custom_logo' === $k ? 55 : 0; }
function wp_get_attachment_image_url( $id, $size ) { return $id ? 'https://fpstech-gear.ro/wp-content/uploads/logo.png' : ''; }
function get_option( $k, $d = false ) {
	if ( 'show_on_front' === $k ) { return 'page'; }
	if ( 'page_on_front' === $k ) { return 29; }
	return array_key_exists( $k, $GLOBALS['options'] ) ? $GLOBALS['options'][ $k ] : $d;
}
function update_option( $k, $v, $autoload = null ) { $GLOBALS['options'][ $k ] = $v; return true; }
function delete_option( $k ) { unset( $GLOBALS['options'][ $k ] ); return true; }
function get_post_meta( $id, $k, $single = false ) { return $GLOBALS['postmeta'][ $id ][ $k ] ?? ''; }
function update_post_meta( $id, $k, $v ) { $GLOBALS['postmeta'][ $id ][ $k ] = $v; return true; }
function delete_post_meta( $id, $k ) { unset( $GLOBALS['postmeta'][ $id ][ $k ] ); return true; }
function metadata_exists( $type, $id, $k ) { return isset( $GLOBALS['postmeta'][ $id ] ) && array_key_exists( $k, $GLOBALS['postmeta'][ $id ] ); }
function techstore_find_page( $slug ) { return $GLOBALS['pages'][ $slug ] ?? 0; }
function wc_get_page_id( $k ) { return 'shop' === $k ? 20 : -1; }
function rank_math() { return null; }

class WP_Term { public $name = ''; public $term_id = 0; }

// Rank Math\Helper::update_modules() simulat: adaugă modulele în opțiunea rank_math_modules.
eval( 'namespace RankMath; class Helper { public static function update_modules( $m ) { $s = (array) get_option( "rank_math_modules", array() ); foreach ( $m as $k => $v ) { if ( "on" === $v ) { $s[] = $k; } } update_option( "rank_math_modules", array_values( array_unique( $s ) ) ); } }' );

// WordPress aduce mb_strlen() și mb_substr() chiar și fără extensia mbstring; mb_strrpos() NU, deci codul temei nu-l folosește.
if ( ! function_exists( 'mb_strlen' ) ) {
	function mb_strlen( $s ) { return preg_match_all( '/./us', (string) $s ); }
	function mb_substr( $s, $start, $len = null ) { preg_match_all( '/./us', (string) $s, $m ); return implode( '', array_slice( $m[0], $start, $len ) ); }
}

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

/** Ca în temă: româna rămâne neschimbată, restul din catalog. */
function __( $text, $domain = 'techstore' ) { global $CATALOGS; return $CATALOGS[ $GLOBALS['lang'] ][ $text ] ?? $text; }
function techstore_t( $text, $lang = null ) {
	global $CATALOGS;
	$lang = null === $lang ? $GLOBALS['lang'] : $lang;
	if ( 'ro' === $lang || '' === trim( (string) $text ) ) { return $text; }
	return $CATALOGS[ $lang ][ trim( $text ) ] ?? $text;
}

require TECHSTORE_DIR . '/inc/seo.php';
require TECHSTORE_DIR . '/inc/admin/seo-panel.php';

$fail = 0;
function same( $name, $got, $want ) {
	global $fail;
	if ( $got === $want ) {
		echo "ok   $name\n";
	} else {
		$fail++;
		echo "FAIL $name [got=" . var_export( $got, true ) . ' want=' . var_export( $want, true ) . "]\n";
	}
}
function check( $name, $cond ) { same( $name, (bool) $cond, true ); }

/* ===== 1. Traducerea titlului ===== */
$GLOBALS['lang'] = 'hu';
same( 'titlu: pagina + magazin, pe bucăți', techstore_seo_filter_title( 'Contact - FpsTech Gear' ), $CATALOGS['hu']['Contact'] . ' - FpsTech Gear' );
same( 'titlu: sloganul vechi cu „·” se traduce întreg', techstore_seo_filter_title( 'FpsTech Gear - Componente PC · Periferice · Sisteme gaming' ), 'FpsTech Gear - ' . $CATALOGS['hu']['Componente PC · Periferice · Sisteme gaming'] );
same( 'titlu: sloganul nou', techstore_seo_filter_title( 'FpsTech Gear - Componente PC, periferice și sisteme gaming' ), 'FpsTech Gear - PC-alkatrészek, perifériák és gamer gépek' );
same( 'titlu: produs cu liniuță rămâne neatins', techstore_seo_filter_title( 'Procesor Intel Core i5 - 12400F - FpsTech Gear' ), 'Procesor Intel Core i5 - 12400F - FpsTech Gear' );
same( 'titlu: separator „|” și „–”', techstore_seo_filter_title( 'Contact | FpsTech Gear' ), $CATALOGS['hu']['Contact'] . ' | FpsTech Gear' );
$GLOBALS['lang'] = 'en';
same( 'titlu en: slogan nou', techstore_seo_filter_title( 'FpsTech Gear - Componente PC, periferice și sisteme gaming' ), 'FpsTech Gear - PC components, peripherals and gaming systems' );
$GLOBALS['lang'] = 'ro';
same( 'titlu ro: neatins', techstore_seo_filter_title( 'Contact - FpsTech Gear' ), 'Contact - FpsTech Gear' );
$GLOBALS['lang'] = 'hu';
$GLOBALS['opts']['seo_translate'] = false;
same( 'titlu: setarea oprită => neatins', techstore_seo_filter_title( 'Contact - FpsTech Gear' ), 'Contact - FpsTech Gear' );
$GLOBALS['opts']['seo_translate'] = true;
same( 'titlu: gol rămâne gol', techstore_seo_filter_title( '' ), '' );

/* ===== 2. Descrierea ===== */
$GLOBALS['lang'] = 'ro';
$texts           = techstore_seo_page_texts(); // textele românești (sursa), înainte de traducere.
foreach ( array( 'en', 'hu' ) as $code ) { // atenție: $lang ar fi aceeași variabilă cu $GLOBALS['lang'].
	foreach ( $texts as $key => $t ) {
		$GLOBALS['lang'] = $code;
		$tr              = techstore_seo_filter_description( $t['desc'] );
		check( "descriere $code tradusă: $key", $tr !== $t['desc'] && '' !== $tr );
	}
}
$GLOBALS['lang'] = 'ro';
foreach ( $texts as $key => $t ) {
	check( "descriere ro ≤ 160 caractere: $key (" . mb_strlen( $t['desc'] ) . ')', mb_strlen( $t['desc'] ) <= 160 && mb_strlen( $t['desc'] ) >= 70 );
}
$GLOBALS['lang'] = 'hu';
same( 'descriere necunoscută rămâne neschimbată', techstore_seo_filter_description( 'Text scris de client' ), 'Text scris de client' );

/* ===== 3. Schema ===== */
$GLOBALS['lang'] = 'hu';
$schema = array(
	'@graph' => array(
		'WebPage' => array( '@type' => 'WebPage', '@id' => 'https://fpstech-gear.ro/contact/#webpage', 'url' => 'https://fpstech-gear.ro/contact/', 'name' => 'Contact - FpsTech Gear', 'inLanguage' => 'ro-RO', 'description' => $texts['contact']['desc'] ),
		'Org'     => array( '@type' => 'Organization', 'name' => 'FpsTech Gear', 'sku' => 'Contact' ),
	),
);
$out = techstore_seo_filter_json_ld( $schema );
same( 'schema: nume tradus pe bucăți', $out['@graph']['WebPage']['name'], $CATALOGS['hu']['Contact'] . ' - FpsTech Gear' );
same( 'schema: descriere tradusă', $out['@graph']['WebPage']['description'], $CATALOGS['hu'][ $texts['contact']['desc'] ] );
same( 'schema: limba paginii', $out['@graph']['WebPage']['inLanguage'], 'hu-HU' );
same( 'schema: @id și url neatinse', array( $out['@graph']['WebPage']['@id'], $out['@graph']['WebPage']['url'] ), array( 'https://fpstech-gear.ro/contact/#webpage', 'https://fpstech-gear.ro/contact/' ) );
same( 'schema: alte chei (sku) neatinse', $out['@graph']['Org']['sku'], 'Contact' );
$GLOBALS['lang'] = 'ro';
same( 'schema ro: neatinsă', techstore_seo_filter_json_ld( $schema ), $schema );

/* ===== 4. Descriere de rezervă ===== */
$GLOBALS['lang'] = 'ro';
$GLOBALS['conditions'] = array( 'cat' => true, 'term' => new WP_Term() );
$GLOBALS['conditions']['term']->name = 'Plăci video';
same( 'rezervă categorie ro', techstore_seo_fallback_description( '' ), 'Plăci video la FpsTech Gear: specificații, prețuri și stoc actualizate. Filtrează după caracteristici și alege piese compatibile.' );
$GLOBALS['lang'] = 'hu';
check( 'rezervă categorie hu e în maghiară', false !== strpos( techstore_seo_fallback_description( '' ), 'specifikációk' ) );
$GLOBALS['lang'] = 'ro';
same( 'rezervă: descriere existentă are prioritate', techstore_seo_fallback_description( 'Descriere scrisă de client' ), 'Descriere scrisă de client' );
$GLOBALS['opts']['seo_fallback'] = false;
same( 'rezervă: setarea oprită', techstore_seo_fallback_description( '' ), '' );
$GLOBALS['opts']['seo_fallback'] = true;
$GLOBALS['conditions'] = array( 'shop' => true );
check( 'rezervă magazin', false !== strpos( techstore_seo_fallback_description( '' ), 'Magazinul FpsTech Gear' ) );
$GLOBALS['conditions'] = array( 'product' => true, 'title' => 'Sursă 850W 80+ Gold' );
check( 'rezervă produs', 0 === strpos( techstore_seo_fallback_description( '' ), 'Sursă 850W 80+ Gold la FpsTech Gear.' ) );
$GLOBALS['conditions'] = array( 'product' => true, 'title' => str_repeat( 'Placă video foarte lungă ', 12 ) );
check( 'rezervă: maxim ~155 de caractere', mb_strlen( techstore_seo_fallback_description( '' ) ) <= 156 );
$GLOBALS['conditions'] = array();
same( 'rezervă: pagină obișnuită rămâne goală', techstore_seo_fallback_description( '' ), '' );
same( 'trim: la cuvânt', techstore_seo_trim( 'unu doi trei patru cinci', 10 ), 'unu doi…' );
same( 'trim: text scurt neatins', techstore_seo_trim( 'unu doi', 10 ), 'unu doi' );

/* ===== 5. Filtre și sortare ===== */
check( 'faceted: orderby', techstore_seo_is_faceted( array( 'orderby' => 'price' ) ) );
check( 'faceted: filter_socket', techstore_seo_is_faceted( array( 'filter_socket' => 'am5' ) ) );
check( 'faceted: query_type_', techstore_seo_is_faceted( array( 'query_type_socket' => 'or' ) ) );
check( 'faceted: ts_stock', techstore_seo_is_faceted( array( 'ts_stock' => 'own' ) ) );
check( 'faceted: min_price', techstore_seo_is_faceted( array( 'min_price' => '100' ) ) );
check( 'nu e faceted: paginare', ! techstore_seo_is_faceted( array( 'paged' => '2' ) ) );
check( 'nu e faceted: utm', ! techstore_seo_is_faceted( array( 'utm_source' => 'facebook' ) ) );
check( 'nu e faceted: gol', ! techstore_seo_is_faceted( array() ) );
$_GET = array( 'orderby' => 'price' );
$robots = techstore_seo_robots( array( 'index' => 'index', 'follow' => 'follow', 'max-snippet' => 'max-snippet:-1' ) );
same( 'robots: noindex,follow pe sortare', array( $robots['index'], $robots['follow'], $robots['max-snippet'] ), array( 'noindex', 'follow', 'max-snippet:-1' ) );
$_GET = array();
same( 'robots: pagina curată neatinsă', techstore_seo_robots( array( 'index' => 'index', 'follow' => 'follow' ) ), array( 'index' => 'index', 'follow' => 'follow' ) );
$_GET = array( 'orderby' => 'price' );
$GLOBALS['opts']['seo_faceted'] = false;
same( 'robots: setarea oprită', techstore_seo_robots( array( 'index' => 'index' ) ), array( 'index' => 'index' ) );
$GLOBALS['opts']['seo_faceted'] = true;
$_GET = array();

$base = "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n\nSitemap: https://fpstech-gear.ro/sitemap_index.xml\n";
$txt  = techstore_seo_robots_txt( $base, true );
check( 'robots.txt: regulile sunt în blocul User-agent', 0 === strpos( $txt, "User-agent: *\nDisallow: /*?orderby=\n" ) );
check( 'robots.txt: Disallow: /wp-admin/ păstrat', false !== strpos( $txt, "Disallow: /wp-admin/\n" ) );
check( 'robots.txt: Sitemap păstrat', false !== strpos( $txt, 'Sitemap: https://fpstech-gear.ro/sitemap_index.xml' ) );
same( 'robots.txt: a doua trecere nu dublează', techstore_seo_robots_txt( $txt, true ), $txt );
same( 'robots.txt: site privat neatins', techstore_seo_robots_txt( "User-agent: *\nDisallow: /\n", false ), "User-agent: *\nDisallow: /\n" );
check( 'robots.txt: fără User-agent => se creează blocul', 0 === strpos( techstore_seo_robots_txt( "Sitemap: x\n", true ), "User-agent: *\nDisallow:" ) );
$GLOBALS['opts']['seo_robots_txt'] = false;
same( 'robots.txt: setarea oprită', techstore_seo_robots_txt( $base, true ), $base );
$GLOBALS['opts']['seo_robots_txt'] = true;
check( 'robots.txt: nu blochează /wp-content sau /product/', false === strpos( $txt, 'Disallow: /wp-content' ) && false === strpos( $txt, 'Disallow: /product' ) );

/* ===== 6. Telefon ===== */
same( 'telefon 07xx', techstore_seo_phone_e164( '0732 123 456' ), '+40732123456' );
same( 'telefon +40', techstore_seo_phone_e164( '+40 732 123 456' ), '+40732123456' );
same( 'telefon 0040', techstore_seo_phone_e164( '0040732123456' ), '+40732123456' );
same( 'telefon 40…', techstore_seo_phone_e164( '40732123456' ), '+40732123456' );
same( 'telefon fix cu paranteze', techstore_seo_phone_e164( '(0264) 123 456' ), '+40264123456' );
same( 'telefon invalid', techstore_seo_phone_e164( 'abc' ), '' );
same( 'telefon gol', techstore_seo_phone_e164( '' ), '' );
same( 'telefon prea scurt', techstore_seo_phone_e164( '0732' ), '' );

/* ===== 7. Aplicare și restaurare ===== */
$GLOBALS['options'] = array(
	'rank_math_modules'        => array( 'sitemap', 'rich-snippet' ),
	'rank-math-options-general' => array( 'breadcrumbs' => 'off', 'add_img_alt' => 'off', 'img_alt_format' => ' %filename%', 'nofollow_external_links' => 'off' ),
	'rank-math-options-titles'  => array(
		'knowledgegraph_type' => 'person', 'local_business_type' => 'Organization', 'pt_page_default_rich_snippet' => 'article',
		'disable_author_archives' => 'off', 'organization_description' => 'Textul meu', 'title_separator' => '-',
	),
	'rank-math-options-sitemap' => array( 'authors_sitemap' => 'on', 'tax_product_cat_sitemap' => 'off' ),
);
$GLOBALS['postmeta'] = array( 12 => array( 'rank_math_description' => 'Descrierea mea pentru contact' ) );

$state = array();
foreach ( techstore_seo_items() as $item ) {
	$state[ $item['id'] ] = techstore_seo_item_status( $item, techstore_seo_item_current( $item ) );
}
same( 'stare: knowledgegraph_type de schimbat', $state['kg_type'], 'todo' );
same( 'stare: modul sitemap deja pornit', $state['mod_sitemap'], 'ok' );
same( 'stare: modul local-seo oprit', $state['mod_local-seo'], 'todo' );
same( 'stare: fără WooCommerce nu cerem modulul woocommerce', isset( $state['mod_woocommerce'] ), false );
same( 'stare: descrierea org. există (fill) => ok', $state['org_desc'], 'ok' );
same( 'stare: tipul afacerii „Organization” e considerat gol', $state['biz_type'], 'todo' );
same( 'stare: descrierea paginii Contact scrisă de client => ok', $state['page_contact_rank_math_description'], 'ok' );
same( 'stare: titlul paginii Contact lipsește', isset( $state['page_contact_rank_math_title'] ), false );
same( 'stare: descrierea paginii Configurator de completat', $state['page_configurator-pc_rank_math_description'], 'todo' );
check( 'pagini inexistente (despre-noi) nu apar', ! isset( $state['page_despre-noi_rank_math_description'] ) );
check( 'pagina principală (ID 29) are descriere și cuvânt-cheie; titlul îl pune tema singură', isset( $state['page_front_rank_math_description'], $state['page_front_rank_math_focus_keyword'] ) && ! isset( $state['page_front_rank_math_title'] ) );
check( 'magazinul (ID 20) are descriere', isset( $state['page_shop_rank_math_description'] ) );

$res = techstore_seo_apply();
check( 'apply: ok și a schimbat ceva', $res['ok'] && $res['changed'] > 5 );
$titles = $GLOBALS['options']['rank-math-options-titles'];
same( 'apply: tip firmă', $titles['knowledgegraph_type'], 'company' );
same( 'apply: tip afacere', $titles['local_business_type'], 'ComputerStore' );
same( 'apply: schema paginilor oprită', $titles['pt_page_default_rich_snippet'], 'off' );
same( 'apply: autori dezactivați', $titles['disable_author_archives'], 'on' );
same( 'apply: descrierea scrisă de client NU e atinsă', $titles['organization_description'], 'Textul meu' );
same( 'apply: setare nelistată neatinsă', $titles['title_separator'], '-' );
same( 'apply: telefon în format +40', $titles['phone_numbers'][0]['number'], '+40732123456' );
same( 'apply: email', $titles['email'], 'contact@fpstech-gear.ro' );
same( 'apply: logo', $titles['knowledgegraph_logo_id'], '55' );
same( 'apply: breadcrumbs', $GLOBALS['options']['rank-math-options-general']['breadcrumbs'], 'on' );
same( 'apply: setare generală nelistată neatinsă', $GLOBALS['options']['rank-math-options-general']['nofollow_external_links'], 'off' );
same( 'apply: sitemap autori oprit', $GLOBALS['options']['rank-math-options-sitemap']['authors_sitemap'], 'off' );
same( 'apply: sitemap categorii pornit', $GLOBALS['options']['rank-math-options-sitemap']['tax_product_cat_sitemap'], 'on' );
same( 'apply: meta Contact a clientului neatins', $GLOBALS['postmeta'][12]['rank_math_description'], 'Descrierea mea pentru contact' );
check( 'apply: meta Configurator completat', '' !== ( $GLOBALS['postmeta'][13]['rank_math_description'] ?? '' ) );
check( 'apply: titlul paginii principale nu se scrie în meta (îl pune tema, titlul automat)', ! isset( $GLOBALS['postmeta'][29]['rank_math_title'] ) );
$mods = $GLOBALS['options']['rank_math_modules'];
check( 'apply: pornește local-seo, 404-monitor, redirections', in_array( 'local-seo', $mods, true ) && in_array( '404-monitor', $mods, true ) && in_array( 'redirections', $mods, true ) );
same( 'apply: modulele existente păstrate fără dubluri', count( array_keys( $mods, 'sitemap', true ) ), 1 );
check( 'apply: copie de siguranță creată', isset( $GLOBALS['options'][ TECHSTORE_SEO_BACKUP ]['time'] ) );

$backup_before = $GLOBALS['options'][ TECHSTORE_SEO_BACKUP ];
$res2 = techstore_seo_apply();
same( 'apply a doua oară: nimic de schimbat', $res2['changed'], 0 );
same( 'apply a doua oară: copia rămâne aceeași', $GLOBALS['options'][ TECHSTORE_SEO_BACKUP ], $backup_before );

// Clientul modifică în Rank Math, apoi aplică din nou: valorile „fill” nu se calcă, cele „set” revin la recomandare.
$GLOBALS['options']['rank-math-options-titles']['email'] = 'altul@exemplu.ro';
$GLOBALS['options']['rank-math-options-titles']['disable_author_archives'] = 'off';
$res3 = techstore_seo_apply();
same( 'reaplicare: „fill” nu calcă valoarea clientului', $GLOBALS['options']['rank-math-options-titles']['email'], 'altul@exemplu.ro' );
same( 'reaplicare: „set” revine la recomandare', $GLOBALS['options']['rank-math-options-titles']['disable_author_archives'], 'on' );
same( 'reaplicare: copia originală păstrată (nu e suprascrisă cu starea de după)', $GLOBALS['options'][ TECHSTORE_SEO_BACKUP ]['options']['titles']['knowledgegraph_type']['value'], 'person' );

check( 'restore: reușește', techstore_seo_restore() );
$titles = $GLOBALS['options']['rank-math-options-titles'];
same( 'restore: tip firmă înapoi', $titles['knowledgegraph_type'], 'person' );
same( 'restore: schema paginilor înapoi', $titles['pt_page_default_rich_snippet'], 'article' );
same( 'restore: cheia care nu exista dispare (telefon)', array_key_exists( 'phone_numbers', $titles ), false );
same( 'restore: cheia care nu exista dispare (logo)', array_key_exists( 'knowledgegraph_logo', $titles ), false );
same( 'restore: descrierea clientului păstrată', $titles['organization_description'], 'Textul meu' );
same( 'restore: sitemap autori înapoi', $GLOBALS['options']['rank-math-options-sitemap']['authors_sitemap'], 'on' );
same( 'restore: breadcrumbs înapoi', $GLOBALS['options']['rank-math-options-general']['breadcrumbs'], 'off' );
same( 'restore: meta creat de temă dispare', isset( $GLOBALS['postmeta'][13]['rank_math_description'] ), false );
same( 'restore: meta al clientului rămâne', $GLOBALS['postmeta'][12]['rank_math_description'], 'Descrierea mea pentru contact' );
same( 'restore: modulele înapoi la lista de dinainte', $GLOBALS['options']['rank_math_modules'], array( 'sitemap', 'rich-snippet' ) );
same( 'restore: copia ștearsă', isset( $GLOBALS['options'][ TECHSTORE_SEO_BACKUP ] ), false );
same( 'restore fără copie: fals', techstore_seo_restore(), false );

// Rank Math neconfigurat: nu scriem opțiuni parțiale.
$GLOBALS['options'] = array();
$res4 = techstore_seo_apply();
same( 'apply fără opțiuni Rank Math: refuzat', array( $res4['ok'], $res4['error'] ), array( false, 'rank_math' ) );
same( 'apply refuzat: nu s-a scris nimic', $GLOBALS['options'], array() );

/* ===== 7b. Limbi: indexare forțată + hreflang + diagnostic (v2.9.1) ===== */
$GLOBALS['opts']['seo_lang_index'] = true;
$GLOBALS['opts']['seo_hreflang']   = true;
$GLOBALS['options']                = array();
$GLOBALS['postmeta']               = array();
$GLOBALS['conditions']             = array( 'singular' => true, 'id' => 12 );
$noindex                           = array( 'index' => 'noindex', 'follow' => 'follow' );

$GLOBALS['lang'] = 'en';
same( 'limbă: /en/ cu pagina RO indexabilă => index', techstore_seo_lang_robots( $noindex )['index'], 'index' );
same( 'limbă: semnalat ca „forțat”', $GLOBALS['techstore_seo_forced_index'], true );
$GLOBALS['lang'] = 'hu';
same( 'limbă: /hu/ la fel', techstore_seo_lang_robots( $noindex )['index'], 'index' );
$GLOBALS['lang'] = 'ro';
same( 'limbă: româna neatinsă', techstore_seo_lang_robots( $noindex )['index'], 'noindex' );
same( 'limbă: româna nu e „forțată”', $GLOBALS['techstore_seo_forced_index'], false );
$GLOBALS['lang'] = 'en';
same( 'limbă: deja index rămâne index', techstore_seo_lang_robots( array( 'index' => 'index' ) )['index'], 'index' );
$GLOBALS['postmeta'][12]['rank_math_robots'] = array( 'noindex' );
same( 'limbă: clientul a pus noindex pe pagină => respectat', techstore_seo_lang_robots( $noindex )['index'], 'noindex' );
$GLOBALS['postmeta'][12]['rank_math_robots'] = array( 'index' );
same( 'limbă: meta fără noindex => index', techstore_seo_lang_robots( $noindex )['index'], 'index' );
$GLOBALS['conditions']['status'] = 'draft';
same( 'limbă: pagină nepublicată => rămâne noindex', techstore_seo_lang_robots( $noindex )['index'], 'noindex' );
$GLOBALS['conditions']['status'] = 'publish';
$_GET = array( 'filter_culoare' => 'negru' );
same( 'limbă: adresă cu filtre => rămâne noindex', techstore_seo_lang_robots( $noindex )['index'], 'noindex' );
$_GET = array();
$GLOBALS['conditions']['search'] = true;
same( 'limbă: căutare => rămâne noindex', techstore_seo_lang_robots( $noindex )['index'], 'noindex' );
$GLOBALS['conditions']['search'] = false;
$GLOBALS['conditions']['cart'] = true;
same( 'limbă: coș => rămâne noindex', techstore_seo_lang_robots( $noindex )['index'], 'noindex' );
$GLOBALS['conditions']['cart'] = false;
$GLOBALS['options']['blog_public'] = 0;
same( 'limbă: site ascuns de motoare => rămâne noindex', techstore_seo_lang_robots( $noindex )['index'], 'noindex' );
unset( $GLOBALS['options']['blog_public'] );
$GLOBALS['conditions'] = array();
same( 'limbă: obiect necunoscut => rămâne noindex', techstore_seo_lang_robots( $noindex )['index'], 'noindex' );
$GLOBALS['conditions'] = array( 'singular' => true, 'id' => 12 );
$GLOBALS['opts']['seo_lang_index'] = false;
same( 'limbă: setarea oprită => neatins', techstore_seo_lang_robots( $noindex )['index'], 'noindex' );
$GLOBALS['opts']['seo_lang_index'] = true;
same( 'limbă: valoare non-array trece neschimbată', techstore_seo_lang_robots( 'x' ), 'x' );

// hreflang de rezervă: nu dublează etichetele deja scrise.
$GLOBALS['opts']['seo_hreflang'] = true;
unset( $GLOBALS['techstore_hreflang_printed'] );
function techstore_i18n_hreflang() { echo '<link rel="alternate" hreflang="en">'; $GLOBALS['techstore_hreflang_printed'] = true; }
ob_start();
techstore_seo_hreflang_fallback();
$out = ob_get_clean();
check( 'hreflang: rezerva scrie etichetele când lipsesc', false !== strpos( $out, 'hreflang' ) );
ob_start();
techstore_seo_hreflang_fallback();
same( 'hreflang: a doua oară nu mai scrie nimic', ob_get_clean(), '' );
unset( $GLOBALS['techstore_hreflang_printed'] );
$GLOBALS['opts']['seo_hreflang'] = false;
ob_start();
techstore_seo_hreflang_fallback();
same( 'hreflang: setarea oprită => nimic', ob_get_clean(), '' );

// diagnostic: doar dacă e pornit.
ob_start();
techstore_seo_debug_comment();
same( 'diagnostic: oprit => nimic', ob_get_clean(), '' );
$GLOBALS['opts']['seo_debug'] = true;
$GLOBALS['lang']              = 'en';
ob_start();
techstore_seo_debug_comment();
$dbg = ob_get_clean();
check( 'diagnostic: pornit => comentariu HTML', 0 === strpos( trim( $dbg ), '<!-- techstore-seo' ) && '-->' === substr( trim( $dbg ), -3 ) );
check( 'diagnostic: conține limba', false !== strpos( $dbg, 'lang=en' ) );
check( 'diagnostic: nu poate închide comentariul înainte de sfârșit', 1 === substr_count( $dbg, '-->' ) );
$GLOBALS['opts']['seo_debug'] = false;
$GLOBALS['lang']              = 'ro';
$GLOBALS['conditions']        = array();

/* ===== 8. Hook-uri ===== */
foreach ( array( 'rank_math/frontend/title', 'rank_math/frontend/description', 'rank_math/frontend/robots', 'rank_math/json_ld', 'robots_txt' ) as $hook ) {
	check( "hook înregistrat: $hook", ! empty( $GLOBALS['hooks'][ $hook ] ) );
}
check( 'robots: captare (1) + limbi (30) = două filtre', 2 === count( $GLOBALS['hooks']['rank_math/frontend/robots'] ) || 3 === count( $GLOBALS['hooks']['rank_math/frontend/robots'] ) );
check( 'hreflang de rezervă + diagnostic în wp_head', ! empty( $GLOBALS['hooks']['wp_head'] ) );
check( 'descrierea: recomandată (prio 12), rezerva (20), nota legală (25) și traducerea (30) sunt patru filtre', 4 === count( $GLOBALS['hooks']['rank_math/frontend/description'] ) );

// v3.4.1: nota „Text de început…” nu ajunge în descrierea pentru Google.
$GLOBALS['conditions'] = array();
$note = 'Text de început generat de tema Tech Store. Verificați-l cu un jurist și adaptați-l la modul real de lucru al firmei. techstore-legal-template';
check( 'nota legală: recunoscută', techstore_seo_has_legal_note( $note ) && ! techstore_seo_has_legal_note( 'Termenii și condițiile magazinului' ) );
same( 'nota legală: scoasă din descriere, restul păstrat', techstore_seo_strip_legal_note( $note . ' Această pagină explică drepturile.' ), 'Această pagină explică drepturile.' );
same( 'nota legală: descriere fără notă neatinsă', techstore_seo_legal_note_description( 'Descriere scrisă manual.' ), 'Descriere scrisă manual.' );
$schema = techstore_seo_legal_note_schema( array( '@graph' => array( array( '@type' => 'WebPage', 'description' => $note ) ) ) );
check( 'nota legală: scoasă și din schema', ! techstore_seo_has_legal_note( (string) $schema['@graph'][0]['description'] ) );
foreach ( array( 'politica-gdpr', 'retragere-din-contract', 'politica-de-anulare' ) as $slug ) {
	check( "descriere SEO proprie: $slug", ! empty( techstore_seo_page_texts()[ $slug ]['desc'] ) );
}


/* ===== 9. v3.5.0: titluri, descrieri și brand recomandate ===== */
$GLOBALS['lang'] = 'ro';
$site            = 'FpsTech Gear';
$GLOBALS['conditions'] = array( 'cart' => true );
same( 'titlu auto: coș', techstore_seo_auto_title( 'Cart - ' . $site ), 'Coș de cumpărături - ' . $site );
$GLOBALS['conditions'] = array( '404' => true );
same( 'titlu auto: 404', techstore_seo_auto_title( 'Page Not Found - ' . $site ), 'Pagina nu a fost găsită - ' . $site );
$GLOBALS['conditions'] = array( 'shop' => true, 'id' => 20 );
same( 'titlu auto: magazin (în loc de „Shop”)', techstore_seo_auto_title( 'Shop - ' . $site ), 'Magazin de componente PC și periferice - ' . $site );
$GLOBALS['postmeta'][20]['rank_math_title'] = 'Titlul meu pentru magazin';
same( 'titlu auto: titlul scris de client rămâne', techstore_seo_auto_title( 'Titlul meu pentru magazin' ), 'Titlul meu pentru magazin' );
unset( $GLOBALS['postmeta'][20]['rank_math_title'] );
$GLOBALS['conditions'] = array( 'shop' => true, 'id' => 20, 'paged' => 3 );
same( 'titlu auto: magazin, pagina 3', techstore_seo_auto_title( 'Shop' ), 'Magazin de componente PC și periferice - pagina 3 - ' . $site );
$term       = new WP_Term();
$term->name = 'Ventilatoare';
$term->term_id = 7;
$GLOBALS['conditions'] = array( 'cat' => true, 'term' => $term );
same( 'titlu auto: categorie', techstore_seo_auto_title( 'Ventilatoare Archives - ' . $site ), 'Ventilatoare: prețuri și stoc - ' . $site );
$GLOBALS['conditions'] = array( 'cat' => true, 'term' => $term, 'paged' => 2 );
same( 'titlu auto: categorie, pagina 2', techstore_seo_auto_title( 'x' ), 'Ventilatoare: prețuri și stoc - pagina 2 - ' . $site );
$GLOBALS['conditions'] = array( 'cat' => true, 'term' => $term, 'term_meta' => 'Titlu categorie scris de client' );
same( 'titlu auto: categorie cu titlu de la client', techstore_seo_auto_title( 'Titlu categorie scris de client' ), 'Titlu categorie scris de client' );
$GLOBALS['conditions'] = array( 'singular' => true, 'slug' => 'contact', 'id' => 12 );
same( 'titlu auto: pagina Contact', techstore_seo_auto_title( 'Contact - ' . $site ), 'Contact: telefon, email și WhatsApp - ' . $site );
$GLOBALS['conditions'] = array( 'front' => true, 'id' => 29 );
same( 'titlu auto: pagina principală', techstore_seo_auto_title( $site . ' - slogan' ), 'Componente PC, periferice și sisteme gaming - ' . $site );
$GLOBALS['conditions'] = array( 'singular' => true, 'slug' => 'o-pagina-noua', 'id' => 99 );
same( 'titlu auto: pagină necunoscută rămâne', techstore_seo_auto_title( 'O pagină - ' . $site ), 'O pagină - ' . $site );
$GLOBALS['conditions'] = array( 'singular' => true, 'product' => true, 'id' => 140 );
same( 'titlu auto: produsul rămâne neatins', techstore_seo_auto_title( 'Noctua NT-H1 - ' . $site ), 'Noctua NT-H1 - ' . $site );
$GLOBALS['opts']['seo_auto_meta'] = false;
$GLOBALS['conditions']            = array( 'cart' => true );
same( 'titlu auto: setarea oprită => neatins', techstore_seo_auto_title( 'Cart - ' . $site ), 'Cart - ' . $site );
$GLOBALS['opts']['seo_auto_meta'] = true;
$GLOBALS['lang']                  = 'en';
$GLOBALS['conditions']            = array( 'cart' => true );
same( 'titlu auto en: coș', techstore_seo_filter_title( techstore_seo_auto_title( 'Cart - ' . $site ) ), 'Shopping cart - ' . $site );
$GLOBALS['lang'] = 'hu';
same( 'titlu auto hu: coș', techstore_seo_filter_title( techstore_seo_auto_title( 'Cart - ' . $site ) ), 'Kosár - ' . $site );
$GLOBALS['lang'] = 'ro';

foreach ( techstore_seo_title_segments() as $key => $segment ) {
	check( "titlu: $key are sub 63 de caractere cu numele magazinului (" . mb_strlen( $segment . ' - ' . $site ) . ')', mb_strlen( $segment . ' - ' . $site ) <= 62 );
	check( "titlu: $key nu conține separatorul ' - ' (altfel traducerea pe bucăți îl rupe)", false === strpos( $segment, ' - ' ) );
	foreach ( array( 'en', 'hu' ) as $code ) {
		check( "titlu $code tradus: $key", isset( $CATALOGS[ $code ][ $segment ] ) || preg_match( '/^[\x20-\x7E]+$/', $segment ) );
	}
}
foreach ( techstore_seo_page_texts() as $key => $t ) {
	check( "descriere: $key are 100–160 de caractere (" . mb_strlen( $t['desc'] ) . ')', mb_strlen( $t['desc'] ) >= 100 && mb_strlen( $t['desc'] ) <= 160 );
}
$legacy = techstore_seo_legacy_descriptions();
foreach ( techstore_seo_page_texts() as $key => $t ) {
	check( "descriere veche cunoscută: $key", ! empty( $legacy[ $key ] ) );
}

// Descrieri: goală și veche => cea nouă; scrisă de client => rămâne.
$texts = techstore_seo_page_texts();
$GLOBALS['conditions'] = array( 'singular' => true, 'slug' => 'contact', 'id' => 12 );
same( 'descriere auto: goală => cea recomandată', techstore_seo_auto_description( '' ), $texts['contact']['desc'] );
same( 'descriere auto: cea veche a temei => cea nouă', techstore_seo_auto_description( $legacy['contact'][0] ), $texts['contact']['desc'] );
same( 'descriere auto: scrisă de client rămâne', techstore_seo_auto_description( 'Descrierea mea pentru contact' ), 'Descrierea mea pentru contact' );
$GLOBALS['conditions'] = array( 'shop' => true, 'id' => 20 );
same( 'descriere auto: magazin gol => cea recomandată', techstore_seo_auto_description( '' ), $texts['shop']['desc'] );
$GLOBALS['conditions'] = array( 'singular' => true, 'slug' => 'o-pagina-noua', 'id' => 99 );
same( 'descriere auto: pagină necunoscută neatinsă', techstore_seo_auto_description( 'Ceva' ), 'Ceva' );
$GLOBALS['lang']       = 'en';
$GLOBALS['conditions'] = array( 'singular' => true, 'slug' => 'contact', 'id' => 12 );
same( 'descriere auto en: cea veche (română) => cea nouă, în engleză', techstore_seo_auto_description( $legacy['contact'][0] ), $CATALOGS['en'][ $texts['contact']['desc'] ] );
$GLOBALS['lang'] = 'ro';

// Schema produsului: brand din atributul „Producător”, numele fără numele magazinului.
$brand_term       = new WP_Term();
$brand_term->name = 'Noctua';
$GLOBALS['conditions'] = array( 'singular' => true, 'product' => true, 'id' => 116, 'terms' => array( $brand_term ) );
$ld  = array(
	'WebSite'     => array( '@type' => 'WebSite', 'name' => $site ),
	'richSnippet' => array( '@type' => 'Product', 'name' => 'Noctua NT-H1 - ' . $site, 'sku' => 'PTNTH1' ),
);
$out = techstore_seo_product_schema( $ld );
same( 'schema produs: brand adăugat', $out['richSnippet']['brand'], array( '@type' => 'Brand', 'name' => 'Noctua' ) );
same( 'schema produs: numele fără numele magazinului', $out['richSnippet']['name'], 'Noctua NT-H1' );
same( 'schema produs: alte entități neatinse', $out['WebSite'], $ld['WebSite'] );
$ld['richSnippet']['brand'] = array( '@type' => 'Brand', 'name' => 'Alt brand' );
same( 'schema produs: brandul existent rămâne', techstore_seo_product_schema( $ld )['richSnippet']['brand']['name'], 'Alt brand' );
$GLOBALS['conditions']['terms'] = false;
check( 'schema produs: fără atribut „Producător” nu se inventează brand', ! isset( techstore_seo_product_schema( array( 'richSnippet' => array( '@type' => 'Product', 'name' => 'X' ) ) )['richSnippet']['brand'] ) );
$GLOBALS['conditions'] = array( 'singular' => true, 'id' => 12 );
check( 'schema produs: pe alte pagini nu se schimbă nimic', techstore_seo_product_schema( $ld ) === $ld );
$GLOBALS['conditions'] = array();
check( 'hook-uri noi: titlu auto, descriere auto (3) și schema produsului', 2 === count( $GLOBALS['hooks']['rank_math/frontend/title'] ) && ! empty( $GLOBALS['hooks']['rank_math/opengraph/facebook/og_description'] ) && 3 === count( $GLOBALS['hooks']['rank_math/json_ld'] ) );

echo $fail ? "\n$fail TESTE ESUATE\n" : "\nALL PASSED\n";
exit( $fail ? 1 : 0 );
