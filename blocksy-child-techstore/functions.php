<?php
/**
 * Tech Store – temă copil pentru Blocksy.
 *
 * Panoul de setări: meniul „Tech Store” din admin.
 *
 * Tema se ocupă de aspect și afișare. Logica de business (import feed-uri,
 * prețuri, sincronizare stoc, legătura cu dashboard-ul) stă în pluginuri separate.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

define( 'TECHSTORE_VERSION', '2.9.0' );
define( 'TECHSTORE_DIR', get_stylesheet_directory() );
define( 'TECHSTORE_URI', get_stylesheet_directory_uri() );

// Setări (încărcate primele: tot restul depinde de ele).
require_once TECHSTORE_DIR . '/inc/settings-schema.php';
require_once TECHSTORE_DIR . '/inc/settings.php';

// Front-end.
require_once TECHSTORE_DIR . '/inc/helpers.php';
require_once TECHSTORE_DIR . '/inc/i18n.php';         // Limbile (RO/EN/HU): adrese, locale, comutator. Rulează înaintea restului.
require_once TECHSTORE_DIR . '/inc/i18n-content.php'; // Traducerea conținutului.
require_once TECHSTORE_DIR . '/inc/security.php';     // Securitate: antete, XML-RPC, utilizatori, autentificare.
require_once TECHSTORE_DIR . '/inc/seo.php';          // SEO: completează Rank Math (traduceri, descrieri, filtre noindex, robots.txt).
require_once TECHSTORE_DIR . '/inc/design.php';
require_once TECHSTORE_DIR . '/inc/setup.php';
require_once TECHSTORE_DIR . '/inc/header.php';
require_once TECHSTORE_DIR . '/inc/patterns.php';
require_once TECHSTORE_DIR . '/inc/currency.php'; // Filtrele se aplică doar când WooCommerce le apelează.
require_once TECHSTORE_DIR . '/inc/localization.php';
require_once TECHSTORE_DIR . '/inc/legal-content.php';
require_once TECHSTORE_DIR . '/inc/footer.php';
require_once TECHSTORE_DIR . '/inc/brands.php';
require_once TECHSTORE_DIR . '/inc/contact.php';

if ( class_exists( 'WooCommerce' ) ) {
	require_once TECHSTORE_DIR . '/inc/woocommerce.php';
	require_once TECHSTORE_DIR . '/inc/configurator.php';
	require_once TECHSTORE_DIR . '/inc/filters.php';
}

// Admin.
if ( is_admin() ) {
	require_once TECHSTORE_DIR . '/inc/admin/system-status.php';
	require_once TECHSTORE_DIR . '/inc/admin/settings-page.php';
	require_once TECHSTORE_DIR . '/inc/admin/setup-wizard.php';
	require_once TECHSTORE_DIR . '/inc/admin/migrations.php';
	require_once TECHSTORE_DIR . '/inc/admin/seo-panel.php';
	if ( class_exists( 'WooCommerce' ) ) {
		require_once TECHSTORE_DIR . '/inc/admin/product-stock.php';
	}
}
