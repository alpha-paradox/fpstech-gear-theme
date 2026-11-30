<?php
/**
 * Teste pentru inc/security.php (fără WordPress, cu simulări minime).
 * Rulare: php tests/test_security.php
 */

define( 'ABSPATH', __DIR__ );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'TECHSTORE_DIR', dirname( __DIR__ ) . '/blocksy-child-techstore' );

$GLOBALS['opts']       = array(
	'sec_headers' => true, 'sec_hsts' => true, 'sec_xmlrpc' => true, 'sec_users' => true, 'sec_login_msg' => true,
	'sec_file_edit' => true, 'sec_version' => true, 'sec_login_limit' => true, 'sec_login_max' => 5, 'sec_login_min' => 10,
);
$GLOBALS['transients'] = array();
$GLOBALS['logged_in']  = false;
$GLOBALS['wp_version'] = '7.1.5';
$GLOBALS['hooks']      = array();

class WP_Error {
	private $errors = array();
	public function __construct( $code = '', $message = '' ) { if ( $code ) { $this->errors[ $code ][] = $message; } }
	public function add( $code, $message ) { $this->errors[ $code ][] = $message; }
	public function remove( $code ) { unset( $this->errors[ $code ] ); }
	public function get_error_code() { return array_key_first( $this->errors ) ?? ''; }
	public function get_error_message( $code = '' ) { $code = $code ?: $this->get_error_code(); return $this->errors[ $code ][0] ?? ''; }
	public function get_error_codes() { return array_keys( $this->errors ); }
}
function is_wp_error( $x ) { return $x instanceof WP_Error; }

function add_filter( $tag, $fn, $prio = 10, $args = 1 ) { $GLOBALS['hooks'][ $tag ][] = $fn; }
function add_action( $tag, $fn, $prio = 10, $args = 1 ) { $GLOBALS['hooks'][ $tag ][] = $fn; }
function techstore_opt( $k ) { return $GLOBALS['opts'][ $k ] ?? null; }
function is_user_logged_in() { return $GLOBALS['logged_in']; }
function wp_unslash( $v ) { return $v; }
function esc_html__( $s ) { return $s; }
function is_ssl() { return true; }
function get_transient( $k ) { return $GLOBALS['transients'][ $k ] ?? false; }
function set_transient( $k, $v, $ttl ) { $GLOBALS['transients'][ $k ] = $v; return true; }
function delete_transient( $k ) { unset( $GLOBALS['transients'][ $k ] ); return true; }
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
function remove_query_arg( $k, $url ) { return preg_replace( '/([?&])' . $k . '=[^&]*(&|$)/', '$1', rtrim( preg_replace( '/([?&])' . $k . '=[^&]*(&|$)/', '$1', $url ), '?&' ) ); }
function __( $s ) { return $s; }
function wp_strip_all_tags( $s ) { return strip_tags( (string) $s ); }
function apply_filters( $tag, $v ) { return $v; }

require TECHSTORE_DIR . '/inc/security.php';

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

/* --- antete --- */
$h = techstore_sec_header_list( true, true );
same( 'antete: nosniff', $h['X-Content-Type-Options'], 'nosniff' );
same( 'antete: X-Frame-Options', $h['X-Frame-Options'], 'SAMEORIGIN' );
same( 'antete: Referrer-Policy', $h['Referrer-Policy'], 'strict-origin-when-cross-origin' );
same( 'antete: HSTS pe HTTPS, un an, fără includeSubDomains/preload', $h['Strict-Transport-Security'], 'max-age=31536000' );
same( 'antete: Permissions-Policy păstrează plata proprie', strpos( $h['Permissions-Policy'], 'payment=(self)' ) !== false, true );
same( 'antete: fără HSTS pe HTTP', isset( techstore_sec_header_list( false, true )['Strict-Transport-Security'] ), false );
same( 'antete: fără HSTS dacă e oprit din setări', isset( techstore_sec_header_list( true, false )['Strict-Transport-Security'] ), false );

/* --- XML-RPC --- */
$methods = array( 'wp.getUsersBlogs' => 'x', 'system.multicall' => 'x', 'system.listMethods' => 'x', 'jetpack.remoteAuthorize' => 'x', 'pingback.ping' => 'x' );
same( 'xmlrpc: rămân doar metodele Jetpack', array_keys( techstore_sec_xmlrpc_methods( $methods ) ), array( 'jetpack.remoteAuthorize' ) );
same( 'xmlrpc: valoare ciudată => listă goală', techstore_sec_xmlrpc_methods( null ), array() );

/* --- utilizatori REST --- */
$eps = array( '/wp/v2/users' => 1, '/wp/v2/users/(?P<id>[\d]+)' => 1, '/wp/v2/users/me' => 1, '/wp/v2/posts' => 1, '/wc/store/v1/cart' => 1, '/wp/v2/usersx' => 1 );
$out = techstore_sec_rest_endpoints( $eps );
same( 'users REST: vizitatorul pierde rutele de utilizatori', array_keys( $out ), array( '/wp/v2/posts', '/wc/store/v1/cart' ) );
$GLOBALS['logged_in'] = true;
same( 'users REST: utilizatorul autentificat le păstrează (editorul de articole)', count( techstore_sec_rest_endpoints( $eps ) ), 6 );
$GLOBALS['logged_in'] = false;
$GLOBALS['opts']['sec_users'] = false;
same( 'users REST: oprit din setări => neatins', count( techstore_sec_rest_endpoints( $eps ) ), 6 );
$GLOBALS['opts']['sec_users'] = true;
same( 'oEmbed: fără numele autorului', techstore_sec_oembed_data( array( 'title' => 'T', 'author_name' => 'admin', 'author_url' => 'u' ) ), array( 'title' => 'T' ) );
same( 'sitemap: furnizorul de utilizatori dispare', techstore_sec_sitemap_provider( new stdClass(), 'users' ), false );
same( 'sitemap: celelalte rămân', techstore_sec_sitemap_provider( 'p', 'posts' ), 'p' );

/* --- mesaj de autentificare --- */
$e = new WP_Error( 'invalid_username', 'Eroare: Numele de utilizator nu există.' );
$r = techstore_sec_login_errors( $e );
same( 'login: eroarea „utilizator inexistent” devine generică', array( $r->get_error_codes(), $r->get_error_message() ), array( array( 'ts_generic' ), 'Date de autentificare incorecte.' ) );
$e = new WP_Error( 'incorrect_password', 'Parola e greșită pentru admin.' );
same( 'login: parolă greșită => același mesaj', techstore_sec_login_errors( $e )->get_error_message(), 'Date de autentificare incorecte.' );
$e = new WP_Error( 'invalidcombo', 'Nu există cont cu acest email.' );
same( 'login: parolă uitată => nu dezvăluie dacă emailul există', techstore_sec_login_errors( $e )->get_error_message(), 'Date de autentificare incorecte.' );
$e = new WP_Error( 'wfls_twofactor_required', 'Introduceți codul 2FA' );
$r = techstore_sec_login_errors( $e );
same( 'login: cererea codului 2FA (Wordfence) NU se atinge', array( $r->get_error_codes(), $r->get_error_message() ), array( array( 'wfls_twofactor_required' ), 'Introduceți codul 2FA' ) );
$e = new WP_Error( 'ts_locked', 'Prea multe încercări' );
same( 'login: mesajul de blocare nu se atinge', techstore_sec_login_errors( $e )->get_error_message(), 'Prea multe încercări' );
$GLOBALS['opts']['sec_login_msg'] = false;
$e = new WP_Error( 'invalid_username', 'x' );
same( 'login: oprit din setări => neatins', techstore_sec_login_errors( $e )->get_error_code(), 'invalid_username' );
$GLOBALS['opts']['sec_login_msg'] = true;

/* --- parolă uitată (eroare doar text) --- */
same( 'parolă uitată: „nu există cont” devine generic', techstore_sec_login_errors_text( '<strong>Error:</strong> There is no account with that username or email address.' ), 'Date de autentificare incorecte.' );
same( 'parolă uitată: alte mesaje neatinse', techstore_sec_login_errors_text( 'Codul 2FA este necesar.' ), 'Codul 2FA este necesar.' );
same( 'parolă uitată: mesajul de blocare neatins', techstore_sec_login_errors_text( 'Prea multe încercări greșite.' ), 'Prea multe încercări greșite.' );

/* --- limitarea încercărilor --- */
$_SERVER['REMOTE_ADDR'] = '203.0.113.7';
$keys = techstore_sec_login_keys( '203.0.113.7', ' Admin ' );
same( 'chei: numele nu ține cont de majuscule/spații', $keys, techstore_sec_login_keys( '203.0.113.7', 'admin' ) );
same( 'chei: altă adresă => altă cheie', $keys['user'] !== techstore_sec_login_keys( '203.0.113.8', 'admin' )['user'], true );
same( 'limite din setări', techstore_sec_login_limits(), array( 'max' => 5, 'ttl' => 600 ) );
$GLOBALS['opts']['sec_login_max'] = 1;
$GLOBALS['opts']['sec_login_min'] = 99999;
same( 'limite: valori extreme se încadrează (3 / 1440 min)', techstore_sec_login_limits(), array( 'max' => 3, 'ttl' => 86400 ) );
$GLOBALS['opts']['sec_login_max'] = 5;
$GLOBALS['opts']['sec_login_min'] = 10;

same( 'nicio încercare => neblocat', techstore_sec_login_locked( 'client' ), false );
for ( $i = 1; $i <= 4; $i++ ) {
	techstore_sec_login_failed( 'client', new WP_Error( 'incorrect_password', 'x' ) );
}
same( '4 greșeli din 5 permise => încă permis', techstore_sec_login_locked( 'client' ), false );
$user = new WP_Error( 'incorrect_password', 'x' );
same( 'authenticate: sub limită nu schimbă rezultatul', techstore_sec_authenticate( $user, 'client' ), $user );
techstore_sec_login_failed( 'client', new WP_Error( 'incorrect_password', 'x' ) );
same( 'a 5-a greșeală => blocat', techstore_sec_login_locked( 'client' ), true );
$ok_user = new stdClass();
$res     = techstore_sec_authenticate( $ok_user, 'client' );
same( 'authenticate: blocat => refuzat chiar cu parola corectă', array( $res instanceof WP_Error, $res->get_error_code() ), array( true, 'ts_locked' ) );
same( 'mesajul de blocare spune câte minute', strpos( $res->get_error_message(), '10' ) !== false, true );
$before = $GLOBALS['transients'];
techstore_sec_login_failed( 'client', $res );
same( 'încercarea respinsă de blocare nu prelungește blocarea', $GLOBALS['transients'], $before );
same( 'alt utilizator de pe aceeași adresă nu e blocat', techstore_sec_login_locked( 'alt-client' ), false );
$_SERVER['REMOTE_ADDR'] = '203.0.113.99';
same( 'altă adresă nu e blocată', techstore_sec_login_locked( 'client' ), false );
$_SERVER['REMOTE_ADDR'] = '203.0.113.7';
techstore_sec_login_ok( 'client' );
same( 'autentificare reușită (după expirare) șterge contorul utilizatorului', techstore_sec_login_locked( 'client' ), false );

// aceeași adresă încearcă mulți utilizatori: la 3 x limită (15) se blochează adresa întreagă
$GLOBALS['transients'] = array();
for ( $i = 1; $i <= 15; $i++ ) {
	techstore_sec_login_failed( 'user' . $i, new WP_Error( 'invalid_username', 'x' ) );
}
same( 'pulverizare de utilizatori: adresa se blochează la 15', techstore_sec_login_locked( 'oricine-nou' ), true );
$GLOBALS['transients'] = array();
$GLOBALS['opts']['sec_login_limit'] = false;
for ( $i = 1; $i <= 30; $i++ ) {
	techstore_sec_login_failed( 'client', new WP_Error( 'incorrect_password', 'x' ) );
}
same( 'oprit din setări: nu se numără și nu se blochează', array( $GLOBALS['transients'], techstore_sec_authenticate( 'u', 'client' ) ), array( array(), 'u' ) );
$GLOBALS['opts']['sec_login_limit'] = true;

same( 'IP: adresa invalidă => 0.0.0.0', ( function () { $_SERVER['REMOTE_ADDR'] = 'nu-e-ip'; return techstore_sec_client_ip(); } )(), '0.0.0.0' );
same( 'IP: IPv6 acceptat', ( function () { $_SERVER['REMOTE_ADDR'] = '2001:db8::1'; return techstore_sec_client_ip(); } )(), '2001:db8::1' );
$_SERVER['HTTP_X_FORWARDED_FOR'] = '1.2.3.4';
$_SERVER['REMOTE_ADDR']          = '203.0.113.7';
same( 'IP: X-Forwarded-For (falsificabil) este ignorat', techstore_sec_client_ip(), '203.0.113.7' );

/* --- editor de fișiere --- */
same( 'fișiere: edit_themes interzis', techstore_sec_no_file_edit( array( 'edit_themes' ), 'edit_themes' ), array( 'do_not_allow' ) );
same( 'fișiere: edit_plugins interzis', techstore_sec_no_file_edit( array( 'edit_plugins' ), 'edit_plugins' ), array( 'do_not_allow' ) );
same( 'fișiere: alte drepturi neatinse', techstore_sec_no_file_edit( array( 'manage_options' ), 'manage_options' ), array( 'manage_options' ) );
same( 'fișiere: actualizarea pluginurilor neatinsă', techstore_sec_no_file_edit( array( 'update_plugins' ), 'update_plugins' ), array( 'update_plugins' ) );
$GLOBALS['opts']['sec_file_edit'] = false;
same( 'fișiere: oprit din setări => neatins', techstore_sec_no_file_edit( array( 'edit_themes' ), 'edit_themes' ), array( 'edit_themes' ) );
$GLOBALS['opts']['sec_file_edit'] = true;

/* --- versiunea WordPress --- */
same( 'versiune: ?ver= egal cu versiunea WP dispare', techstore_sec_strip_wp_version( 'https://s.ro/wp-includes/js/jquery.js?ver=7.1.5' ), 'https://s.ro/wp-includes/js/jquery.js' );
same( 'versiune: celelalte parametri rămân', techstore_sec_strip_wp_version( 'https://s.ro/a.css?x=1&ver=7.1.5' ), 'https://s.ro/a.css?x=1' );
same( 'versiune: ver= al pluginurilor rămâne (cache)', techstore_sec_strip_wp_version( 'https://s.ro/a.css?ver=2.7.1' ), 'https://s.ro/a.css?ver=2.7.1' );
same( 'versiune: fără ver neatins', techstore_sec_strip_wp_version( 'https://s.ro/a.css' ), 'https://s.ro/a.css' );

/* --- constanta de oprire --- */
define( 'TECHSTORE_DISABLE_SECURITY', true );
same( 'TECHSTORE_DISABLE_SECURITY oprește tot', array( techstore_sec_on( 'sec_headers' ), techstore_sec_on( 'sec_login_limit' ) ), array( false, false ) );

echo $fail ? "\n$fail FAILED\n" : "\nALL PASSED\n";
exit( $fail ? 1 : 0 );
