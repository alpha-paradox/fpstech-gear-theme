<?php
/**
 * Verificări automate pentru „Instrumente și status” și raportul pentru suport.
 *
 * Fiecare verificare întoarce: status (ok / warn / error / info), etichetă,
 * detaliu și, unde se poate, un link direct spre rezolvare.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pluginurile active, ca listă de căi „folder/fisier.php”.
 *
 * @return string[]
 */
function techstore_active_plugins() {
	$plugins = (array) get_option( 'active_plugins', array() );
	if ( is_multisite() ) {
		$plugins = array_merge( $plugins, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
	}
	return $plugins;
}

/**
 * Primul plugin activ al cărui folder conține unul dintre fragmente.
 *
 * @param string[] $needles Fragmente de căutat.
 * @return string Calea pluginului sau șir gol.
 */
function techstore_find_plugin( $needles ) {
	foreach ( techstore_active_plugins() as $plugin ) {
		$folder = strtolower( dirname( $plugin ) );
		foreach ( $needles as $needle ) {
			if ( false !== strpos( $folder, $needle ) ) {
				return $plugin;
			}
		}
	}
	return '';
}

/**
 * Numele afișat al unui plugin.
 *
 * @param string $plugin Calea pluginului.
 * @return string
 */
function techstore_plugin_name( $plugin ) {
	if ( ! function_exists( 'get_plugin_data' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	$file = WP_PLUGIN_DIR . '/' . $plugin;
	if ( ! file_exists( $file ) ) {
		return dirname( $plugin );
	}
	$data = get_plugin_data( $file, false, false );
	return trim( $data['Name'] . ' ' . $data['Version'] );
}

/**
 * Toate verificările.
 *
 * @return array<int, array<string, string>>
 */
function techstore_system_checks() {
	global $wp_version;

	$checks = array();
	$add    = function ( $status, $label, $detail, $fix_url = '', $fix_label = '' ) use ( &$checks ) {
		$checks[] = compact( 'status', 'label', 'detail', 'fix_url', 'fix_label' );
	};

	// Tema părinte.
	$parent = wp_get_theme()->parent();
	if ( $parent && false !== stripos( $parent->get( 'Name' ), 'blocksy' ) ) {
		$add( 'ok', __( 'Tema părinte Blocksy', 'techstore' ), $parent->get( 'Name' ) . ' ' . $parent->get( 'Version' ) );
	} else {
		$add( 'error', __( 'Tema părinte Blocksy', 'techstore' ), __( 'Blocksy nu este instalată. Tema copil are nevoie de ea.', 'techstore' ), admin_url( 'theme-install.php?search=blocksy' ), __( 'Instalează Blocksy', 'techstore' ) );
	}

	// Limbile vitrinei: tema trece singură pe româna / maghiara / engleza în funcție de adresă;
	// pachetele de limbă ale WooCommerce și Blocksy trebuie instalate, altfel acționează traducerile de rezervă.
	$needed    = array( 'ro_RO' => 'română' );
	$installed = (array) get_available_languages();
	if ( function_exists( 'techstore_i18n_active' ) && techstore_i18n_active() && in_array( 'hu', techstore_i18n_enabled_codes(), true ) ) {
		$needed['hu_HU'] = 'maghiară';
	}
	$lacking = array();
	foreach ( $needed as $loc => $name ) {
		if ( ! in_array( $loc, $installed, true ) ) {
			$lacking[] = $name . ' (' . $loc . ')';
		}
	}
	if ( ! $lacking ) {
		$add( 'ok', __( 'Pachete de limbă', 'techstore' ), implode( ', ', array_keys( $needed ) ) . ' – ' . __( 'instalate', 'techstore' ) );
	} else {
		$add(
			'warn',
			__( 'Pachete de limbă', 'techstore' ),
			sprintf(
				/* translators: %s: limbile lipsă */
				__( 'Lipsesc pachetele pentru: %s. Până se instalează, „Traduceri de rezervă” din Magazin acoperă textele principale ale WooCommerce și Blocksy. Instrumente → „Instalează limbile” le descarcă.', 'techstore' ),
				implode( ', ', $lacking )
			),
			admin_url( 'admin.php?page=techstore&tab=tools' ),
			__( 'Instrumente', 'techstore' )
		);
	}

	// Blocksy Companion.
	$companion = techstore_find_plugin( array( 'blocksy-companion' ) );
	if ( $companion ) {
		$add( 'ok', __( 'Blocksy Companion', 'techstore' ), techstore_plugin_name( $companion ) );
	} else {
		$add( 'warn', __( 'Blocksy Companion', 'techstore' ), __( 'Nu este activ. Fără el lipsesc mega-meniul, compararea, wishlist-ul și filtrele off-canvas.', 'techstore' ), admin_url( 'plugin-install.php?s=blocksy+companion&tab=search' ), __( 'Instalează', 'techstore' ) );
	}

	// WooCommerce.
	if ( techstore_woo_active() ) {
		$add( 'ok', 'WooCommerce', 'WooCommerce ' . ( defined( 'WC_VERSION' ) ? WC_VERSION : '' ) );
	} else {
		$add( 'error', 'WooCommerce', __( 'Nu este activ. Magazinul, moneda și funcțiile de produs nu merg fără el.', 'techstore' ), admin_url( 'plugin-install.php?s=woocommerce&tab=search' ), __( 'Instalează', 'techstore' ) );
	}

	// PHP și WordPress.
	$add( version_compare( PHP_VERSION, '8.1', '>=' ) ? 'ok' : 'error', 'PHP', PHP_VERSION . ( version_compare( PHP_VERSION, '8.1', '>=' ) ? '' : ' – ' . __( 'cereți hostingului PHP 8.2 sau 8.3.', 'techstore' ) ) );
	$add( version_compare( $wp_version, '6.5', '>=' ) ? 'ok' : 'warn', 'WordPress', $wp_version );

	// Mod sigur.
	if ( techstore_opt( 'safe_mode' ) ) {
		$add( 'warn', __( 'Mod sigur', 'techstore' ), __( 'Activ: designul temei copil este oprit.', 'techstore' ), admin_url( 'admin.php?page=techstore&tab=modules' ), __( 'Setări module', 'techstore' ) );
	}

	// Link-uri.
	if ( '' === (string) get_option( 'permalink_structure' ) ) {
		$add( 'warn', __( 'Structura link-urilor', 'techstore' ), __( 'Link-uri simple (?p=123). Recomandat: „Nume articol”, mai bine pentru SEO.', 'techstore' ), admin_url( 'options-permalink.php' ), __( 'Setează', 'techstore' ) );
	} else {
		$add( 'ok', __( 'Structura link-urilor', 'techstore' ), (string) get_option( 'permalink_structure' ) );
	}

	// Pagina principală.
	$front_id = (int) get_option( 'page_on_front' );
	if ( 'page' !== get_option( 'show_on_front' ) || ! $front_id || 'publish' !== get_post_status( $front_id ) ) {
		$add( 'warn', __( 'Pagina principală', 'techstore' ), __( 'Nu este setată o pagină statică. Pagina principală arată ultimele articole.', 'techstore' ), admin_url( 'admin.php?page=techstore-setup' ), __( 'Configurare inițială', 'techstore' ) );
	} else {
		$template = (string) get_page_template_slug( $front_id );
		if ( 'template-landing.php' === $template ) {
			$add( 'ok', __( 'Pagina principală', 'techstore' ), get_the_title( $front_id ) . ' – ' . __( 'șablon Tech Store, pe toată lățimea', 'techstore' ) );
		} else {
			$add( 'warn', __( 'Pagina principală', 'techstore' ), get_the_title( $front_id ) . ' – ' . __( 'nu folosește șablonul „Tech Store – pagină completă”: poate avea titlu, sidebar sau lățime îngustă.', 'techstore' ), get_edit_post_link( $front_id, 'raw' ), __( 'Editează', 'techstore' ) );
		}
	}

	// Paginile WooCommerce.
	if ( techstore_woo_active() ) {
		$missing = array();
		foreach ( array( 'shop' => __( 'Magazin', 'techstore' ), 'cart' => __( 'Coș', 'techstore' ), 'checkout' => __( 'Finalizare comandă', 'techstore' ), 'myaccount' => __( 'Contul meu', 'techstore' ) ) as $page => $label ) {
			$id = wc_get_page_id( $page );
			if ( $id <= 0 || 'publish' !== get_post_status( $id ) ) {
				$missing[] = $label;
			}
		}
		if ( $missing ) {
			$add( 'error', __( 'Pagini WooCommerce', 'techstore' ), __( 'Lipsesc: ', 'techstore' ) . implode( ', ', $missing ), admin_url( 'admin.php?page=techstore-setup' ), __( 'Creează', 'techstore' ) );
		} else {
			$add( 'ok', __( 'Pagini WooCommerce', 'techstore' ), __( 'Magazin, Coș, Finalizare comandă, Contul meu', 'techstore' ) );
		}

		$currency = (string) get_option( 'woocommerce_currency' );
		$add( 'RON' === $currency ? 'ok' : 'info', __( 'Moneda magazinului', 'techstore' ), $currency . ' – ' . wp_strip_all_tags( wc_price( 1299 ) ), admin_url( 'admin.php?page=techstore&tab=currency' ), __( 'Setări monedă', 'techstore' ) );

		if ( techstore_opt( 'alt_currency_enabled' ) ) {
			$rate = techstore_fx_rate();
			$fx   = get_option( TECHSTORE_FX_OPTION, array() );
			if ( $rate > 0 ) {
				$detail = '1 ' . techstore_opt( 'alt_currency' ) . ' = ' . number_format( $rate, 4, ',', '.' ) . ( 'bnr' === techstore_opt( 'alt_rate_source' ) ? ' (BNR ' . ( $fx['date'] ?? '' ) . ')' : ' (manual)' );
				$add( empty( $fx['error'] ) || 'manual' === techstore_opt( 'alt_rate_source' ) ? 'ok' : 'warn', __( 'Curs a doua monedă', 'techstore' ), $detail . ( ! empty( $fx['error'] ) && 'bnr' === techstore_opt( 'alt_rate_source' ) ? ' – ' . $fx['error'] : '' ) );
			} else {
				$add( 'warn', __( 'Curs a doua monedă', 'techstore' ), __( 'Lipsește cursul: prețul în a doua monedă nu se afișează.', 'techstore' ), admin_url( 'admin.php?page=techstore&tab=currency' ), __( 'Verifică', 'techstore' ) );
			}
		}

		$cfg_page = get_page_by_path( 'configurator-pc' );
		if ( $cfg_page && 'publish' === $cfg_page->post_status && has_shortcode( (string) $cfg_page->post_content, 'techstore_configurator' ) ) {
			$add( 'ok', __( 'Configurator PC', 'techstore' ), get_permalink( $cfg_page ) );
		} else {
			$add( 'warn', __( 'Configurator PC', 'techstore' ), __( 'Pagina configuratorului lipsește sau nu conține [techstore_configurator].', 'techstore' ), admin_url( 'admin.php?page=techstore-setup' ), __( 'Creează', 'techstore' ) );
		}

		$products = wp_count_posts( 'product' );
		$add( ! empty( $products->publish ) ? 'ok' : 'info', __( 'Produse publicate', 'techstore' ), (string) (int) ( $products->publish ?? 0 ) );
	}

	// NETOPIA: plata cu cardul și cerințele de pe site.
	$compliance_url = admin_url( 'admin.php?page=techstore&tab=compliance' );
	if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
		$netopia_on = false;
		foreach ( WC()->payment_gateways()->payment_gateways() as $gateway_id => $gateway ) {
			if ( false !== stripos( (string) $gateway_id, 'netopia' ) && 'yes' === $gateway->enabled ) {
				$netopia_on = true;
			}
		}
		if ( $netopia_on ) {
			$add( 'ok', __( 'Plata cu cardul NETOPIA', 'techstore' ), __( 'Metoda de plată NETOPIA este activă la finalizarea comenzii.', 'techstore' ) );
		} elseif ( techstore_find_plugin( array( 'netopia' ) ) ) {
			$add( 'warn', __( 'Plata cu cardul NETOPIA', 'techstore' ), __( 'Pluginul NETOPIA este activ, dar metoda de plată nu e pornită. Completați cheile (întâi în modul sandbox) în WooCommerce → Setări → Plăți.', 'techstore' ), admin_url( 'admin.php?page=wc-settings&tab=checkout' ), __( 'Plăți', 'techstore' ) );
		} else {
			$add( 'warn', __( 'Plata cu cardul NETOPIA', 'techstore' ), __( 'Pluginul oficial „NETOPIA Payments” nu este instalat. Până atunci, plata cu cardul nu e disponibilă prin NETOPIA.', 'techstore' ), admin_url( 'plugin-install.php?s=netopia+payments&tab=search' ), __( 'Instalează', 'techstore' ) );
		}
	}
	$netopia_set = techstore_opt( 'netopia_badge' ) || techstore_opt( 'netopia_logo' );
	$add( $netopia_set ? 'ok' : 'warn', __( 'Sigla NETOPIA în footer', 'techstore' ), $netopia_set ? ( techstore_opt( 'netopia_badge' ) ? __( 'Insigna oficială NETOPIA (iframe) este setată.', 'techstore' ) : __( 'Setată (imagine).', 'techstore' ) ) : __( 'Lipsește insigna oficială. Lipiți codul <iframe> din contul NETOPIA în Tech Store → NETOPIA și ANPC.', 'techstore' ), $compliance_url, __( 'Setează', 'techstore' ) );
	$add( techstore_opt( 'anpc_sal_img' ) ? 'ok' : 'warn', __( 'Pictograma ANPC SAL', 'techstore' ), techstore_opt( 'anpc_sal_img' ) ? __( 'Setată, cu link către reclamatiisal.anpc.ro.', 'techstore' ) : __( 'Se afișează insigna text. Pentru verificarea NETOPIA, puneți pictograma oficială de pe anpc.ro (250 × 50 px).', 'techstore' ), $compliance_url, __( 'Setează', 'techstore' ) );
	$legal_missing = array();
	foreach ( array( 'termeni-si-conditii', 'politica-de-confidentialitate', 'politica-gdpr', 'politica-de-retur', 'retragere-din-contract', 'politica-de-anulare', 'livrare-si-plata' ) as $slug ) {
		$page_id = function_exists( 'techstore_find_page' ) ? techstore_find_page( $slug ) : 0;
		if ( ! $page_id || 'publish' !== get_post_status( $page_id ) ) {
			$legal_missing[] = $slug;
		}
	}
	$withdraw_page = get_page_by_path( 'retragere-din-contract' );
	if ( $withdraw_page && ! has_shortcode( (string) $withdraw_page->post_content, 'techstore_retragere' ) ) {
		$legal_missing[] = 'retragere-din-contract: [techstore_retragere]';
	}
	if ( ! techstore_opt( 'withdraw_enabled' ) ) {
		$legal_missing[] = __( 'formularul online de retragere este oprit', 'techstore' );
	}
	$add( $legal_missing ? 'warn' : 'ok', __( 'Pagini legale cerute de NETOPIA', 'techstore' ), $legal_missing ? __( 'Lipsesc: ', 'techstore' ) . implode( ', ', $legal_missing ) : __( 'Termeni, Confidențialitate, GDPR, Retur, Retragere din contract (formular online), Anulare, Livrare și plată – publicate.', 'techstore' ), admin_url( 'admin.php?page=techstore-setup' ), __( 'Configurare inițială', 'techstore' ) );
	if ( ! is_ssl() && 0 !== strpos( (string) get_option( 'home' ), 'https://' ) ) {
		$add( 'error', __( 'Certificat SSL (HTTPS)', 'techstore' ), __( 'Adresa site-ului nu începe cu https://. NETOPIA cere HTTPS.', 'techstore' ), admin_url( 'options-general.php' ), __( 'Setări generale', 'techstore' ) );
	}

	// Mentenanță.
	$maintenance = techstore_find_plugin( array( 'under-construction', 'maintenance', 'coming-soon', 'seedprod' ) );
	if ( $maintenance ) {
		$add( 'warn', __( 'Mod mentenanță', 'techstore' ), techstore_plugin_name( $maintenance ) . ' – ' . __( 'vizitatorii nu văd site-ul (dumneavoastră, logat, îl vedeți).', 'techstore' ), admin_url( 'plugins.php' ), __( 'Pluginuri', 'techstore' ) );
	}

	// Cache.
	$cache = techstore_find_plugin( array( 'litespeed-cache', 'wp-rocket', 'w3-total-cache', 'wp-super-cache', 'wp-fastest-cache', 'autoptimize', 'sg-cachepress', 'breeze', 'hummingbird' ) );
	if ( $cache ) {
		$add( 'info', __( 'Plugin de cache', 'techstore' ), techstore_plugin_name( $cache ) . ' – ' . __( 'după modificări de design, goliți cache-ul, altfel vedeți versiunea veche.', 'techstore' ) );
	}

	// Afișarea erorilor.
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ( ! defined( 'WP_DEBUG_DISPLAY' ) || WP_DEBUG_DISPLAY ) ) {
		$add( 'warn', __( 'Afișare erori PHP', 'techstore' ), __( 'WP_DEBUG afișează erorile pe site. Pe un magazin live, setați WP_DEBUG_DISPLAY la false în wp-config.php.', 'techstore' ) );
	}

	// Fișiere WordPress de informare, publice pe server (arată versiunea și ajută pe cei care scanează site-uri).
	$leftover = array();
	foreach ( array( 'readme.html', 'license.txt', 'wp-config-sample.php' ) as $leftover_file ) {
		if ( file_exists( ABSPATH . $leftover_file ) ) {
			$leftover[] = $leftover_file;
		}
	}
	$add(
		$leftover ? 'warn' : 'ok',
		__( 'Fișiere vechi WordPress pe server', 'techstore' ),
		$leftover
			? __( 'Se pot deschide public: ', 'techstore' ) . implode( ', ', $leftover ) . ' – ' . __( 'se șterg din Manager de fișiere (hosting), folderul rădăcină al site-ului. WordPress le recreează la fiecare actualizare majoră; ștergeți-le din nou.', 'techstore' )
			: __( 'readme.html, license.txt și wp-config-sample.php nu există pe server.', 'techstore' )
	);

	// Fișierele temei.
	$required = array( 'functions.php', 'style.css', 'template-landing.php', 'assets/css/tokens.css', 'assets/css/main.css', 'assets/css/woocommerce.css', 'inc/settings.php', 'inc/woocommerce.php' );
	$missing  = array_filter(
		$required,
		function ( $file ) {
			return ! file_exists( TECHSTORE_DIR . '/' . $file );
		}
	);
	$add( $missing ? 'error' : 'ok', __( 'Fișierele temei copil', 'techstore' ), $missing ? __( 'Lipsesc: ', 'techstore' ) . implode( ', ', $missing ) . ' – ' . __( 'reîncărcați zip-ul temei.', 'techstore' ) : sprintf( __( 'Complete (folder: %s)', 'techstore' ), basename( TECHSTORE_DIR ) ) );

	return $checks;
}

/**
 * Raportul text pentru suport.
 *
 * @param array $checks Verificările.
 * @return string
 */
function techstore_support_report( $checks ) {
	$icons = array( 'ok' => '[OK]  ', 'warn' => '[!]   ', 'error' => '[X]   ', 'info' => '[i]   ' );
	$lines = array(
		'Tech Store ' . TECHSTORE_VERSION . ' – raport ' . wp_date( 'Y-m-d H:i' ),
		'Site: ' . home_url( '/' ),
		'',
	);
	foreach ( $checks as $check ) {
		$lines[] = ( $icons[ $check['status'] ] ?? '' ) . $check['label'] . ': ' . $check['detail'];
	}

	$lines[] = '';
	$lines[] = 'Setări (fără date de contact):';
	$private = array( 'phone', 'email', 'whatsapp' );
	foreach ( techstore_settings() as $key => $value ) {
		if ( in_array( $key, $private, true ) ) {
			continue;
		}
		$lines[] = '  ' . $key . ' = ' . ( is_bool( $value ) ? ( $value ? 'da' : 'nu' ) : (string) $value );
	}

	$lines[] = '';
	$lines[] = 'Pluginuri active:';
	foreach ( techstore_active_plugins() as $plugin ) {
		$lines[] = '  ' . techstore_plugin_name( $plugin );
	}
	return implode( "\n", $lines );
}
