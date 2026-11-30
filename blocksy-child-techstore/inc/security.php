<?php
/**
 * Securitate: antete HTTP, XML-RPC, lista de utilizatori, mesajul de autentificare, versiunea
 * WordPress, editorul de fișiere și limitarea încercărilor de autentificare.
 *
 * Fiecare măsură se oprește din Tech Store → Securitate. Modulul rămâne activ și în „Modul sigur”
 * (securitatea nu trebuie să dispară la depanare); se oprește complet doar cu
 * define( 'TECHSTORE_DISABLE_SECURITY', true ); în wp-config.php.
 *
 * Ce NU poate face o temă (se face la hosting / în pluginuri): vezi raportul de securitate din README.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Măsura de securitate e activă?
 *
 * @param string $key Cheia setării (sec_*).
 * @return bool
 */
function techstore_sec_on( $key ) {
	return ! ( defined( 'TECHSTORE_DISABLE_SECURITY' ) && TECHSTORE_DISABLE_SECURITY ) && (bool) techstore_opt( $key );
}

/* -------------------------------------------------------------------------
 * Antete HTTP
 * ---------------------------------------------------------------------- */

/**
 * Antetele de trimis.
 *
 * @param bool $is_ssl Cererea e pe HTTPS.
 * @param bool $hsts   HSTS cerut din setări.
 * @return array<string, string>
 */
function techstore_sec_header_list( $is_ssl, $hsts ) {
	$headers = array(
		'X-Content-Type-Options' => 'nosniff',
		'X-Frame-Options'        => 'SAMEORIGIN',
		'Referrer-Policy'        => 'strict-origin-when-cross-origin',
		'Permissions-Policy'     => 'camera=(), microphone=(), geolocation=(), usb=(), payment=(self)',
	);
	if ( $is_ssl && $hsts ) {
		// Un an, fără includeSubDomains și fără preload: nu atinge alte subdomenii și se poate retrage.
		$headers['Strict-Transport-Security'] = 'max-age=31536000';
	}
	return $headers;
}

add_action( 'send_headers', 'techstore_sec_send_headers' );
add_action( 'login_init', 'techstore_sec_send_headers' );
add_action( 'admin_init', 'techstore_sec_send_headers' );
/**
 * Trimite antetele de securitate.
 */
function techstore_sec_send_headers() {
	if ( ! techstore_sec_on( 'sec_headers' ) || headers_sent() ) {
		return;
	}
	foreach ( techstore_sec_header_list( is_ssl(), techstore_sec_on( 'sec_hsts' ) ) as $name => $value ) {
		header( $name . ': ' . $value );
	}
}

/* -------------------------------------------------------------------------
 * XML-RPC
 * ---------------------------------------------------------------------- */

/**
 * Din lista de metode XML-RPC rămân doar cele ale Jetpack (conectarea lui folosește xmlrpc.php).
 * Metodele WordPress (wp.*, system.multicall…) dispar: nu se mai pot încerca parole prin ele.
 *
 * @param array $methods Metodele.
 * @return array
 */
function techstore_sec_xmlrpc_methods( $methods ) {
	if ( ! is_array( $methods ) ) {
		return array();
	}
	return array_filter(
		$methods,
		function ( $name ) {
			return 0 === strpos( (string) $name, 'jetpack.' );
		},
		ARRAY_FILTER_USE_KEY
	);
}

add_action( 'init', 'techstore_sec_xmlrpc_init', 1 );
/**
 * Oprește XML-RPC și scoate trimiterile către el.
 */
function techstore_sec_xmlrpc_init() {
	if ( ! techstore_sec_on( 'sec_xmlrpc' ) ) {
		return;
	}
	add_filter( 'xmlrpc_enabled', '__return_false' );
	add_filter( 'xmlrpc_methods', 'techstore_sec_xmlrpc_methods', 99 );
	add_filter(
		'wp_headers',
		function ( $headers ) {
			unset( $headers['X-Pingback'] );
			return $headers;
		}
	);
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
}

/* -------------------------------------------------------------------------
 * Utilizatori (aflarea numelor de autentificare)
 * ---------------------------------------------------------------------- */

add_filter( 'rest_endpoints', 'techstore_sec_rest_endpoints' );
/**
 * Vizitatorii nu pot lista utilizatorii prin REST (/wp-json/wp/v2/users).
 *
 * @param array $endpoints Rutele.
 * @return array
 */
function techstore_sec_rest_endpoints( $endpoints ) {
	if ( ! techstore_sec_on( 'sec_users' ) || is_user_logged_in() || ! is_array( $endpoints ) ) {
		return $endpoints;
	}
	foreach ( array_keys( $endpoints ) as $route ) {
		if ( 0 === strpos( (string) $route, '/wp/v2/users' ) ) {
			unset( $endpoints[ $route ] );
		}
	}
	return $endpoints;
}

add_filter( 'oembed_response_data', 'techstore_sec_oembed_data' );
/**
 * oEmbed nu mai dezvăluie numele autorului.
 *
 * @param array $data Datele.
 * @return array
 */
function techstore_sec_oembed_data( $data ) {
	if ( techstore_sec_on( 'sec_users' ) && is_array( $data ) ) {
		unset( $data['author_name'], $data['author_url'] );
	}
	return $data;
}

add_filter( 'wp_sitemaps_add_provider', 'techstore_sec_sitemap_provider', 10, 2 );
/**
 * Harta site-ului WordPress nu mai include pagina cu utilizatori.
 *
 * @param object|false $provider Furnizorul.
 * @param string       $name     Numele.
 * @return object|false
 */
function techstore_sec_sitemap_provider( $provider, $name ) {
	return ( 'users' === $name && techstore_sec_on( 'sec_users' ) ) ? false : $provider;
}

add_action( 'template_redirect', 'techstore_sec_author_redirect', 1 );
/**
 * ?author=1 și /author/nume/ duc la prima pagină (altfel arată numele de autentificare).
 */
function techstore_sec_author_redirect() {
	if ( ! techstore_sec_on( 'sec_users' ) || is_user_logged_in() || is_admin() ) {
		return;
	}
	if ( is_author() || isset( $_GET['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- doar se verifică prezența.
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}

/* -------------------------------------------------------------------------
 * Autentificare
 * ---------------------------------------------------------------------- */

add_filter( 'wp_login_errors', 'techstore_sec_login_errors' );
/**
 * Același mesaj, indiferent dacă utilizatorul există sau nu. Se schimbă doar erorile care dezvăluie
 * existența contului; restul (ex. cererea codului 2FA de la Wordfence) rămân cum sunt.
 *
 * @param WP_Error $errors Erorile paginii de autentificare.
 * @return WP_Error
 */
function techstore_sec_login_errors( $errors ) {
	if ( ! techstore_sec_on( 'sec_login_msg' ) || ! $errors instanceof WP_Error ) {
		return $errors;
	}
	$leaky = array( 'invalid_username', 'incorrect_password', 'invalid_email', 'invalidcombo' );
	$found = false;
	foreach ( $leaky as $code ) {
		if ( $errors->get_error_message( $code ) ) {
			$errors->remove( $code );
			$found = true;
		}
	}
	if ( $found ) {
		$errors->add( 'ts_generic', esc_html__( 'Date de autentificare incorecte.', 'techstore' ) );
	}
	return $errors;
}

add_filter( 'login_errors', 'techstore_sec_login_errors_text' );
/**
 * „Parolă uitată”: WordPress întoarce eroarea doar ca text („nu există cont cu acest email”), fără cod,
 * deci o recunoaștem după mesajul din WordPress (în limba curentă și în engleză).
 *
 * @param string $error Mesajul.
 * @return string
 */
function techstore_sec_login_errors_text( $error ) {
	if ( ! techstore_sec_on( 'sec_login_msg' ) || ! is_string( $error ) || '' === $error ) {
		return $error;
	}
	$core    = '<strong>Error:</strong> There is no account with that username or email address.';
	$plain   = trim( wp_strip_all_tags( $error ) );
	$matches = array( trim( wp_strip_all_tags( $core ) ), trim( wp_strip_all_tags( __( $core ) ) ) ); // phpcs:ignore WordPress.WP.I18n -- textul din WordPress, ca să-l recunoaștem tradus.
	return in_array( $plain, $matches, true ) ? esc_html__( 'Date de autentificare incorecte.', 'techstore' ) : $error;
}

/**
 * Adresa clientului. Doar REMOTE_ADDR: antetele X-Forwarded-For pot fi falsificate.
 * Dacă site-ul e în spatele unui proxy de încredere (ex. Cloudflare), filtrul permite alt mod de citire.
 *
 * @return string
 */
function techstore_sec_client_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- validat cu filter_var.
	$ip = apply_filters( 'techstore_client_ip', $ip );
	return false !== filter_var( $ip, FILTER_VALIDATE_IP ) ? (string) $ip : '0.0.0.0';
}

/**
 * Cheile contoarelor: unul pentru adresă + utilizator, unul pentru adresă în general.
 *
 * @param string $ip       Adresa.
 * @param string $username Numele introdus.
 * @return array{user:string, ip:string}
 */
function techstore_sec_login_keys( $ip, $username ) {
	return array(
		'user' => 'ts_ll_u_' . md5( $ip . '|' . strtolower( trim( (string) $username ) ) ),
		'ip'   => 'ts_ll_i_' . md5( $ip ),
	);
}

/**
 * Setările de limitare.
 *
 * @return array{max:int, ttl:int}
 */
function techstore_sec_login_limits() {
	$max = (int) techstore_opt( 'sec_login_max' );
	$min = (int) techstore_opt( 'sec_login_min' );
	return array(
		'max' => max( 3, min( 50, $max ? $max : 8 ) ),
		'ttl' => max( 1, min( 1440, $min ? $min : 15 ) ) * MINUTE_IN_SECONDS,
	);
}

/**
 * Adresa e blocată acum?
 *
 * @param string $username Numele introdus.
 * @return bool
 */
function techstore_sec_login_locked( $username ) {
	$limits = techstore_sec_login_limits();
	$keys   = techstore_sec_login_keys( techstore_sec_client_ip(), $username );
	// Pe adresă în general permitem de 3 ori mai multe încercări (mai mulți utilizatori în spatele aceluiași IP).
	return (int) get_transient( $keys['user'] ) >= $limits['max'] || (int) get_transient( $keys['ip'] ) >= $limits['max'] * 3;
}

add_filter( 'authenticate', 'techstore_sec_authenticate', 100, 2 );
/**
 * Cât timp adresa e blocată, orice autentificare e refuzată, chiar dacă parola e corectă
 * (altfel un atacator ar putea continua să încerce parole).
 *
 * @param WP_User|WP_Error|null $user     Rezultatul de până acum.
 * @param string                $username Numele introdus.
 * @return WP_User|WP_Error|null
 */
function techstore_sec_authenticate( $user, $username ) {
	if ( ! techstore_sec_on( 'sec_login_limit' ) || '' === (string) $username || ! techstore_sec_login_locked( $username ) ) {
		return $user;
	}
	$limits = techstore_sec_login_limits();
	return new WP_Error(
		'ts_locked',
		sprintf(
			/* translators: %d: minute */
			esc_html__( 'Prea multe încercări greșite. Reîncercați peste %d minute.', 'techstore' ),
			(int) ceil( $limits['ttl'] / MINUTE_IN_SECONDS )
		)
	);
}

add_action( 'wp_login_failed', 'techstore_sec_login_failed', 10, 2 );
/**
 * Numără încercarea greșită.
 *
 * @param string        $username Numele introdus.
 * @param WP_Error|null $error    Eroarea.
 */
function techstore_sec_login_failed( $username, $error = null ) {
	if ( ! techstore_sec_on( 'sec_login_limit' ) || '' === (string) $username ) {
		return;
	}
	if ( $error instanceof WP_Error && 'ts_locked' === $error->get_error_code() ) {
		return; // încercarea respinsă de blocare nu prelungește blocarea.
	}
	$limits = techstore_sec_login_limits();
	$keys   = techstore_sec_login_keys( techstore_sec_client_ip(), $username );
	foreach ( $keys as $key ) {
		set_transient( $key, (int) get_transient( $key ) + 1, $limits['ttl'] );
	}
}

add_action( 'wp_login', 'techstore_sec_login_ok', 10, 1 );
/**
 * O autentificare reușită șterge contorul acelui utilizator.
 *
 * @param string $username Numele.
 */
function techstore_sec_login_ok( $username ) {
	$keys = techstore_sec_login_keys( techstore_sec_client_ip(), $username );
	delete_transient( $keys['user'] );
}

/* -------------------------------------------------------------------------
 * Fișiere și versiune
 * ---------------------------------------------------------------------- */

add_filter( 'map_meta_cap', 'techstore_sec_no_file_edit', 10, 2 );
/**
 * Fără editor de teme și pluginuri în administrare: un cont furat nu poate injecta cod PHP.
 *
 * @param string[] $caps Capabilitățile cerute.
 * @param string   $cap  Capabilitatea verificată.
 * @return string[]
 */
function techstore_sec_no_file_edit( $caps, $cap ) {
	if ( techstore_sec_on( 'sec_file_edit' ) && in_array( $cap, array( 'edit_themes', 'edit_plugins', 'edit_files' ), true ) ) {
		return array( 'do_not_allow' );
	}
	return $caps;
}

add_action( 'init', 'techstore_sec_version_init', 1 );
/**
 * Scoate versiunea WordPress din pagini (eticheta generator și ?ver= la fișierele WordPress).
 */
function techstore_sec_version_init() {
	if ( ! techstore_sec_on( 'sec_version' ) ) {
		return;
	}
	remove_action( 'wp_head', 'wp_generator' );
	add_filter( 'the_generator', '__return_empty_string' );
	add_filter( 'script_loader_src', 'techstore_sec_strip_wp_version', 20 );
	add_filter( 'style_loader_src', 'techstore_sec_strip_wp_version', 20 );
}

/**
 * Elimină ?ver=<versiunea WordPress> din adresa unui fișier (versiunile pluginurilor rămân, pentru cache).
 *
 * @param string $src Adresa.
 * @return string
 */
function techstore_sec_strip_wp_version( $src ) {
	global $wp_version;
	if ( ! is_string( $src ) || false === strpos( $src, 'ver=' ) ) {
		return $src;
	}
	$parts = wp_parse_url( $src );
	if ( empty( $parts['query'] ) ) {
		return $src;
	}
	parse_str( $parts['query'], $query );
	if ( isset( $query['ver'] ) && (string) $query['ver'] === (string) $wp_version ) {
		return remove_query_arg( 'ver', $src );
	}
	return $src;
}
